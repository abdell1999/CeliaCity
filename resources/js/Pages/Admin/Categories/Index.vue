<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { Category, ContentLocale, SharedPageProps } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps<{
    categories: Category[];
}>();

const page = usePage<SharedPageProps>();
const { tenantUrl } = useTenantUrl();

const defaultLocale = computed<ContentLocale>(() => page.props.tenant?.settings.defaultLocale ?? 'es');
const secondaryLocales = computed<ContentLocale[]>(() => {
    const enabled = page.props.tenant?.settings.enabledLocales ?? ['es', 'en', 'ar'];
    return enabled.filter((code) => code !== defaultLocale.value);
});

const localeLabels: Record<ContentLocale, string> = {
    es: 'Español',
    en: 'English',
    ar: 'العربية',
};

function emptyTranslations(): Record<ContentLocale, { name: string }> {
    return {
        es: { name: '' },
        en: { name: '' },
        ar: { name: '' },
    };
}

const formModalOpen = ref(false);
const editingCategory = ref<Category | null>(null);
const deletingCategory = ref<Category | null>(null);
const deleteProcessing = ref(false);

const form = useForm({
    name: '',
    slug: '',
    icon: '',
    sortOrder: 0,
    translations: emptyTranslations(),
});

function openCreate(): void {
    editingCategory.value = null;
    form.reset();
    form.translations = emptyTranslations();
    form.clearErrors();
    formModalOpen.value = true;
}

function openEdit(category: Category): void {
    editingCategory.value = category;
    form.clearErrors();
    form.name = category.name;
    form.slug = category.slug;
    form.icon = category.icon ?? '';
    form.sortOrder = category.sortOrder;
    form.translations = {
        es: { name: category.translations?.es?.name ?? '' },
        en: { name: category.translations?.en?.name ?? '' },
        ar: { name: category.translations?.ar?.name ?? '' },
    };
    formModalOpen.value = true;
}

function submitForm(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            formModalOpen.value = false;
            editingCategory.value = null;
            form.reset();
        },
    };

    if (editingCategory.value) {
        form.put(tenantUrl(`/admin/categorias/${editingCategory.value.id}`), options);
    } else {
        form.post(tenantUrl('/admin/categorias'), options);
    }
}

function confirmDelete(): void {
    if (!deletingCategory.value) {
        return;
    }

    deleteProcessing.value = true;
    router.delete(tenantUrl(`/admin/categorias/${deletingCategory.value.id}`), {
        preserveScroll: true,
        onFinish: () => {
            deleteProcessing.value = false;
            deletingCategory.value = null;
        },
    });
}
const { t } = useI18n();
</script>

<template>
    <Head title="Categorías · Admin" />

    <AdminLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Categorías</h1>
                    <p class="mt-1 text-sm text-[var(--cc-muted)]">
                        Organiza los puntos de interés y los filtros de la guía interactiva.
                    </p>
                </div>

                <AppButton variant="primary" @click="openCreate">
                    <Plus class="size-4" aria-hidden="true" />
                    {{ t('adminPages.newCategory') }}
                </AppButton>
            </div>

            <AppCard :padded="false">
                <div v-if="categories.length === 0" class="p-8 text-center">
                    <p class="text-sm text-[var(--cc-muted)]">Todavía no hay categorías creadas.</p>
                    <AppButton class="mt-4" variant="secondary" @click="openCreate">
                        Crear la primera categoría
                    </AppButton>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[var(--cc-border)] bg-[var(--cc-surface-muted)] text-xs font-semibold uppercase tracking-wider text-[var(--cc-muted)]">
                            <tr>
                                <th scope="col" class="px-4 py-3">{{ t('adminPages.name') }}</th>
                                <th scope="col" class="px-4 py-3">Slug</th>
                                <th scope="col" class="px-4 py-3">Icono</th>
                                <th scope="col" class="px-4 py-3">{{ t('adminPages.order') }}</th>
                                <th scope="col" class="px-4 py-3 text-right">{{ t('adminPages.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cc-border)]">
                            <tr v-for="category in categories" :key="category.id" class="hover:bg-[var(--cc-surface-muted)]/50">
                                <td class="px-4 py-3 font-medium">{{ category.name }}</td>
                                <td class="px-4 py-3">
                                    <AppBadge tone="neutral" class="font-mono text-xs">{{ category.slug }}</AppBadge>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-[var(--cc-muted)]">
                                    {{ category.icon || '—' }}
                                </td>
                                <td class="px-4 py-3 tabular-nums text-[var(--cc-muted)]">{{ category.sortOrder }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <AppButton size="sm" variant="secondary" @click="openEdit(category)">
                                            <Pencil class="size-3.5" aria-hidden="true" />
                                            Editar
                                        </AppButton>
                                        <AppButton size="sm" variant="danger" @click="deletingCategory = category">
                                            <Trash2 class="size-3.5" aria-hidden="true" />
                                            Eliminar
                                        </AppButton>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </AppCard>
        </div>

        <AppModal
            :open="formModalOpen"
            :title="editingCategory ? t('adminPages.editCategory') : t('adminPages.newCategory')"
            @close="formModalOpen = false"
        >
            <form class="space-y-4" @submit.prevent="submitForm">
                <div>
                    <label for="cat-name" class="block text-sm font-medium">{{ t('adminPages.name') }}</label>
                    <input
                        id="cat-name"
                        v-model="form.name"
                        type="text"
                        required
                        maxlength="120"
                        class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm"
                        :aria-invalid="Boolean(form.errors.name)"
                    >
                    <p v-if="form.errors.name" role="alert" class="mt-1 text-xs text-[var(--cc-danger)]">
                        {{ form.errors.name }}
                    </p>
                </div>

                <div>
                    <label for="cat-slug" class="block text-sm font-medium">{{ t('adminPages.slugOptional') }}</label>
                    <input
                        id="cat-slug"
                        v-model="form.slug"
                        type="text"
                        maxlength="120"
                        placeholder="Se genera automáticamente si lo dejas vacío"
                        class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm"
                        :aria-invalid="Boolean(form.errors.slug)"
                    >
                    <p v-if="form.errors.slug" role="alert" class="mt-1 text-xs text-[var(--cc-danger)]">
                        {{ form.errors.slug }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="cat-icon" class="block text-sm font-medium">{{ t('adminPages.iconOptional') }}</label>
                        <input
                            id="cat-icon"
                            v-model="form.icon"
                            type="text"
                            maxlength="64"
                            placeholder="landmark"
                            class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm"
                        >
                    </div>
                    <div>
                        <label for="cat-order" class="block text-sm font-medium">{{ t('adminPages.order') }}</label>
                        <input
                            id="cat-order"
                            v-model.number="form.sortOrder"
                            type="number"
                            min="0"
                            class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm tabular-nums"
                        >
                    </div>
                </div>

                <div v-if="secondaryLocales.length > 0" class="space-y-3 border-t border-[var(--cc-border)] pt-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--cc-muted)]">
                        {{ t('adminPages.translationsOptional') }}
                    </p>
                    <div v-for="loc in secondaryLocales" :key="loc">
                        <label :for="`cat-name-${loc}`" class="block text-sm font-medium">
                            {{ t('adminPages.name') }} ({{ localeLabels[loc] }})
                        </label>
                        <input
                            :id="`cat-name-${loc}`"
                            v-model="form.translations[loc].name"
                            type="text"
                            maxlength="120"
                            :dir="loc === 'ar' ? 'rtl' : 'ltr'"
                            class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm"
                        >
                    </div>
                </div>

                <p v-if="(form.errors as Record<string, string>).domain" role="alert" class="text-xs text-[var(--cc-danger)]">
                    {{ (form.errors as Record<string, string>).domain }}
                </p>

                <div class="flex justify-end gap-2 pt-2">
                    <AppButton type="button" variant="secondary" @click="formModalOpen = false">
                        Cancelar
                    </AppButton>
                    <AppButton type="submit" variant="primary" :loading="form.processing">
                        {{ editingCategory ? t('adminPages.saveChanges') : t('adminPages.createCategory') }}
                    </AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal
            :open="deletingCategory !== null"
            :title="t('adminPages.deleteCategory')"
            @close="deletingCategory = null"
        >
            <p class="text-sm text-[var(--cc-muted)]">
                ¿Seguro que quieres eliminar la categoría
                <strong class="text-[var(--cc-ink)]">{{ deletingCategory?.name }}</strong>?
                Los lugares asociados no se eliminarán.
            </p>
            <div class="mt-6 flex justify-end gap-2">
                <AppButton type="button" variant="secondary" autofocus @click="deletingCategory = null">
                    Cancelar
                </AppButton>
                <AppButton type="button" variant="danger" :loading="deleteProcessing" @click="confirmDelete">
                    Eliminar
                </AppButton>
            </div>
        </AppModal>
    </AdminLayout>
</template>
