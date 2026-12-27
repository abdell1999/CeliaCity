<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { MediaAsset, PlaceSummary } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ImagePlus, Link2, Trash2 } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps<{
    mediaAssets: MediaAsset[];
    places: PlaceSummary[];
}>();

const { tenantUrl } = useTenantUrl();

const previewUrl = ref<string | null>(null);
const deletingAsset = ref<MediaAsset | null>(null);
const deleteProcessing = ref(false);
const fileInputRef = ref<HTMLInputElement | null>(null);

const uploadForm = useForm<{
    image: File | null;
    altText: string;
    placeId: string;
}>({
    image: null,
    altText: '',
    placeId: '',
});

const placesById = computed(() => new Map(props.places.map((p) => [p.id, p])));

function revokePreview(): void {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
}

function onFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    revokePreview();
    uploadForm.image = file;
    if (file) {
        previewUrl.value = URL.createObjectURL(file);
    }
}

function submitUpload(): void {
    uploadForm.post(tenantUrl('/admin/recursos'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uploadForm.reset();
            revokePreview();
            if (fileInputRef.value) {
                fileInputRef.value.value = '';
            }
        },
    });
}

function attachToPlace(asset: MediaAsset, event: Event): void {
    const placeId = (event.target as HTMLSelectElement).value;
    if (!placeId) {
        return;
    }
    router.patch(
        tenantUrl(`/admin/recursos/${asset.id}/lugar`),
        { placeId, sortOrder: asset.sortOrder },
        { preserveScroll: true },
    );
}

function confirmDelete(): void {
    if (!deletingAsset.value) {
        return;
    }
    deleteProcessing.value = true;
    router.delete(tenantUrl(`/admin/recursos/${deletingAsset.value.id}`), {
        preserveScroll: true,
        onFinish: () => {
            deleteProcessing.value = false;
            deletingAsset.value = null;
        },
    });
}

onBeforeUnmount(revokePreview);
const { t } = useI18n();
</script>

<template>
    <Head title="Recursos · Admin" />

    <AdminLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">{{ t('adminPages.mediaTitle') }}</h1>
                <p class="mt-1 text-sm text-[var(--cc-muted)]">
                    Las imágenes se validan por MIME real, se convierten a WebP en segundo plano y eliminan metadatos EXIF.
                </p>
            </div>

            <AppCard>
                <h2 class="text-base font-semibold">{{ t('adminPages.uploadImage') }}</h2>
                <form class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-12" @submit.prevent="submitUpload">
                    <div class="lg:col-span-4">
                        <label for="media-file" class="block text-sm font-medium">Archivo (JPEG, PNG, WebP)</label>
                        <input
                            id="media-file"
                            ref="fileInputRef"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,image/avif"
                            required
                            class="mt-1 block w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm file:mr-3 file:rounded file:border-0 file:bg-[var(--cc-surface-muted)] file:px-3 file:py-1 file:text-xs file:font-semibold"
                            @change="onFileChange"
                        >
                        <p v-if="uploadForm.errors.image" role="alert" class="mt-1 text-xs text-[var(--cc-danger)]">
                            {{ uploadForm.errors.image }}
                        </p>
                    </div>

                    <div class="lg:col-span-4">
                        <label for="media-alt" class="block text-sm font-medium">{{ t('adminPages.altText') }}</label>
                        <input
                            id="media-alt"
                            v-model="uploadForm.altText"
                            type="text"
                            required
                            maxlength="255"
                            placeholder="Fachada de la iglesia parroquial al atardecer"
                            class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm"
                        >
                        <p v-if="uploadForm.errors.altText" role="alert" class="mt-1 text-xs text-[var(--cc-danger)]">
                            {{ uploadForm.errors.altText }}
                        </p>
                    </div>

                    <div class="lg:col-span-4">
                        <label for="media-place" class="block text-sm font-medium">{{ t('adminPages.attachPlace') }}</label>
                        <select
                            id="media-place"
                            v-model="uploadForm.placeId"
                            class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm"
                        >
                            <option value="">Sin asociar</option>
                            <option v-for="place in places" :key="place.id" :value="place.id">
                                {{ place.name }}
                            </option>
                        </select>
                    </div>

                    <div v-if="previewUrl" class="lg:col-span-12">
                        <img
                            :src="previewUrl"
                            alt="Previsualización de la imagen seleccionada"
                            class="h-32 w-auto rounded-[var(--cc-radius)] border border-[var(--cc-border)] object-cover"
                        >
                    </div>

                    <div class="flex items-center justify-between gap-4 lg:col-span-12">
                        <p v-if="(uploadForm.errors as Record<string, string>).domain" role="alert" class="text-xs text-[var(--cc-danger)]">
                            {{ (uploadForm.errors as Record<string, string>).domain }}
                        </p>
                        <AppButton type="submit" variant="primary" :loading="uploadForm.processing" class="ml-auto">
                            <ImagePlus class="size-4" aria-hidden="true" />
                            {{ t('adminPages.uploadBtn') }}
                        </AppButton>
                    </div>
                </form>
            </AppCard>

            <div v-if="mediaAssets.length === 0" class="rounded-[var(--cc-radius)] border border-dashed border-[var(--cc-border)] p-10 text-center text-sm text-[var(--cc-muted)]">
                No hay recursos cargados en este municipio todavía.
            </div>

            <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <AppCard v-for="asset in mediaAssets" :key="asset.id" :padded="false" class="overflow-hidden">
                    <div class="aspect-video w-full overflow-hidden bg-[var(--cc-surface-muted)]">
                        <img
                            :src="asset.thumbnailUrl || asset.url"
                            :alt="asset.altText || 'Imagen del municipio'"
                            class="h-full w-full object-cover"
                            loading="lazy"
                        >
                    </div>
                    <div class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <p class="line-clamp-2 text-sm font-medium">{{ asset.altText || 'Sin descripción alternativa' }}</p>
                            <AppBadge tone="neutral" class="shrink-0 font-mono text-[10px]">{{ asset.kind }}</AppBadge>
                        </div>

                        <p v-if="asset.width && asset.height" class="font-mono text-xs text-[var(--cc-muted)]">
                            {{ asset.width }} × {{ asset.height }} px
                        </p>

                        <div class="flex items-center gap-2">
                            <Link2 class="size-3.5 shrink-0 text-[var(--cc-muted)]" aria-hidden="true" />
                            <select
                                :aria-label="`Asociar recurso ${asset.altText} a un lugar`"
                                :value="asset.placeId ?? ''"
                                class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-2 py-1 text-xs"
                                @change="attachToPlace(asset, $event)"
                            >
                                <option value="">Sin lugar asociado</option>
                                <option v-for="place in places" :key="place.id" :value="place.id">
                                    {{ place.name }}
                                </option>
                            </select>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span class="truncate text-xs text-[var(--cc-muted)]">
                                {{ asset.placeId ? (placesById.get(asset.placeId)?.name ?? 'Lugar') : 'Biblioteca general' }}
                            </span>
                            <AppButton size="sm" variant="danger" @click="deletingAsset = asset">
                                <Trash2 class="size-3.5" aria-hidden="true" />
                                Eliminar
                            </AppButton>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>

        <AppModal
            :open="deletingAsset !== null"
            :title="t('adminPages.deleteMedia')"
            @close="deletingAsset = null"
        >
            <p class="text-sm text-[var(--cc-muted)]">
                ¿Eliminar permanentemente esta imagen y su miniatura del almacenamiento?
            </p>
            <div class="mt-6 flex justify-end gap-2">
                <AppButton type="button" variant="secondary" autofocus @click="deletingAsset = null">
                    Cancelar
                </AppButton>
                <AppButton type="button" variant="danger" :loading="deleteProcessing" @click="confirmDelete">
                    Eliminar
                </AppButton>
            </div>
        </AppModal>
    </AdminLayout>
</template>
