<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import StarRating from '@/Components/UI/StarRating.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { CommentView, ModerationStatus } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Check, Trash2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface AdminCommentRow extends CommentView {
    placeId: string;
}

const props = defineProps<{
    comments: AdminCommentRow[];
    status: ModerationStatus;
}>();

const { tenantUrl } = useTenantUrl();
const { t, locale } = useI18n();

const tabs = computed<Array<{ value: ModerationStatus; label: string }>>(() => [
    { value: 'pending', label: t('adminPages.pending') },
    { value: 'approved', label: t('adminPages.approved') },
    { value: 'rejected', label: t('adminPages.rejected') },
]);

const deletingComment = ref<AdminCommentRow | null>(null);
const processing = ref(false);

function switchTab(status: ModerationStatus): void {
    router.get(tenantUrl('/admin/comentarios'), { status }, { preserveState: true, preserveScroll: true });
}

function moderate(comment: AdminCommentRow, decision: 'approved' | 'rejected'): void {
    router.patch(
        tenantUrl(`/admin/comentarios/${comment.id}/moderar`),
        { status: decision },
        { preserveScroll: true },
    );
}

function confirmDelete(): void {
    if (!deletingComment.value) {
        return;
    }
    processing.value = true;
    router.delete(tenantUrl(`/admin/comentarios/${deletingComment.value.id}`), {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
            deletingComment.value = null;
        },
    });
}

function formatDate(iso: string): string {
    const lang = locale.value === 'ar' ? 'ar-SA' : locale.value === 'en' ? 'en-GB' : 'es-ES';
    return new Intl.DateTimeFormat(lang, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso));
}
</script>

<template>
    <Head title="Moderación de comentarios · Admin" />

    <AdminLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">{{ t('admin.comments') }}</h1>
                <p class="mt-1 text-sm text-[var(--cc-muted)]">
                    Aprueba, rechaza o elimina las reseñas enviadas por los visitantes.
                </p>
            </div>

            <div role="tablist" aria-label="Estado de moderación" class="flex flex-wrap gap-2 border-b border-[var(--cc-border)] pb-3">
                <button
                    v-for="tab in tabs"
                    :key="tab.value"
                    type="button"
                    role="tab"
                    :aria-selected="props.status === tab.value"
                    class="rounded-[var(--cc-radius)] px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="
                        props.status === tab.value
                            ? 'bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                            : 'bg-[var(--cc-surface-muted)] text-[var(--cc-ink)] hover:opacity-85'
                    "
                    @click="switchTab(tab.value)"
                >
                    {{ tab.label }}
                </button>
            </div>

            <div v-if="comments.length === 0" class="rounded-[var(--cc-radius)] border border-dashed border-[var(--cc-border)] p-10 text-center text-sm text-[var(--cc-muted)]">
                No hay comentarios en esta bandeja.
            </div>

            <div v-else class="space-y-4">
                <AppCard v-for="comment in comments" :key="comment.id">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold">{{ comment.author.name }}</span>
                                <StarRating :model-value="comment.rating" size="sm" />
                                <AppBadge
                                    :tone="comment.status === 'approved' ? 'success' : comment.status === 'rejected' ? 'danger' : 'warning'"
                                >
                                    {{ comment.status === 'approved' ? 'Aprobado' : comment.status === 'rejected' ? 'Rechazado' : 'Pendiente' }}
                                </AppBadge>
                            </div>
                            <p class="whitespace-pre-line text-sm text-[var(--cc-ink)]">{{ comment.body }}</p>
                            <p class="font-mono text-xs text-[var(--cc-muted)]">{{ formatDate(comment.createdAt) }}</p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <AppButton
                                v-if="comment.status !== 'approved'"
                                size="sm"
                                variant="primary"
                                @click="moderate(comment, 'approved')"
                            >
                                <Check class="size-3.5" aria-hidden="true" />
                                {{ t('adminPages.approve') }}
                            </AppButton>
                            <AppButton
                                v-if="comment.status !== 'rejected'"
                                size="sm"
                                variant="secondary"
                                @click="moderate(comment, 'rejected')"
                            >
                                <X class="size-3.5" aria-hidden="true" />
                                {{ t('adminPages.reject') }}
                            </AppButton>
                            <AppButton size="sm" variant="danger" @click="deletingComment = comment">
                                <Trash2 class="size-3.5" aria-hidden="true" />
                                Eliminar
                            </AppButton>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>

        <AppModal
            :open="deletingComment !== null"
            :title="t('tenant.deleteComment')"
            @close="deletingComment = null"
        >
            <p class="text-sm text-[var(--cc-muted)]">
                ¿Eliminar permanentemente el comentario de
                <strong class="text-[var(--cc-ink)]">{{ deletingComment?.author.name }}</strong>?
            </p>
            <div class="mt-6 flex justify-end gap-2">
                <AppButton type="button" variant="secondary" autofocus @click="deletingComment = null">
                    Cancelar
                </AppButton>
                <AppButton type="button" variant="danger" :loading="processing" @click="confirmDelete">
                    Eliminar
                </AppButton>
            </div>
        </AppModal>
    </AdminLayout>
</template>
