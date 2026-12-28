<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import LeafletMap, { type MapMarker } from '@/Components/Map/LeafletMap.vue';
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import StarRating from '@/Components/UI/StarRating.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { CommentView, MediaAsset, PlaceDetail, SharedPageProps } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Accessibility,
    Car,
    ChevronLeft,
    ChevronRight,
    Clock,
    Download,
    Headphones,
    Navigation,
    Ticket,
    ExternalLink,
    Globe,
    ImageIcon,
    Info,
    MapPin,
    MessageSquare,
    Pencil,
    Phone,
    Sparkles,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const { t, locale } = useI18n();
export interface PlaceShowProps {
    place: PlaceDetail;
    comments: CommentView[];
}

const props = defineProps<PlaceShowProps>();

const page = usePage<SharedPageProps>();
const { tenantUrl } = useTenantUrl();

const tenant = computed(() => page.props.tenant);
const tenantName = computed(() => tenant.value?.name ?? 'CeliaCity');
const currentUser = computed(() => page.props.auth.user);

const canModerate = computed(() => {
    const user = currentUser.value;
    if (!user) {
        return false;
    }

    return (
        user.isSuperAdmin ||
        user.tenantRole === 'tenant_admin' ||
        user.tenantRole === 'editor'
    );
});

const commentModerationEnabled = computed(() => tenant.value?.settings.commentModeration ?? false);

// Image gallery state
const images = computed<MediaAsset[]>(() =>
    props.place.media.filter((item) => item.kind === 'image'),
);
const activeImageIndex = ref(0);

watch(
    () => props.place.id,
    () => {
        activeImageIndex.value = 0;
    },
);

const activeImage = computed<MediaAsset | null>(() => {
    if (images.value.length === 0) {
        return null;
    }

    const safeIndex = Math.min(Math.max(activeImageIndex.value, 0), images.value.length - 1);
    return images.value[safeIndex] ?? null;
});

function selectImage(index: number): void {
    if (index >= 0 && index < images.value.length) {
        activeImageIndex.value = index;
    }
}

function showPrevImage(): void {
    if (images.value.length <= 1) {
        return;
    }

    activeImageIndex.value =
        (activeImageIndex.value - 1 + images.value.length) % images.value.length;
}

function showNextImage(): void {
    if (images.value.length <= 1) {
        return;
    }

    activeImageIndex.value = (activeImageIndex.value + 1) % images.value.length;
}

function handleGalleryKeydown(event: KeyboardEvent): void {
    if (images.value.length <= 1) {
        return;
    }

    if (event.key === 'ArrowLeft') {
        event.preventDefault();
        showPrevImage();
    } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        showNextImage();
    }
}

// Map & safe external links
const mapCenter = computed<[number, number]>(() => [props.place.latitude, props.place.longitude]);
const mapMarkers = computed<MapMarker[]>(() => [
    {
        id: props.place.id,
        lat: props.place.latitude,
        lng: props.place.longitude,
        title: props.place.name,
        subtitle: props.place.address ?? props.place.summary,
    },
]);

const openStreetMapUrl = computed(() => {
    const lat = encodeURIComponent(String(props.place.latitude));
    const lng = encodeURIComponent(String(props.place.longitude));
    return `https://www.openstreetmap.org/?mlat=${lat}&mlon=${lng}#map=16/${lat}/${lng}`;
});

const directionsUrl = computed(() => {
    const lat = encodeURIComponent(String(props.place.latitude));
    const lng = encodeURIComponent(String(props.place.longitude));
    return `https://www.openstreetmap.org/directions?to=${lat},${lng}`;
});

const hasPracticalDetails = computed(
    () =>
        Boolean(props.place.openingHours) ||
        Boolean(props.place.admissionInfo) ||
        Boolean(props.place.wheelchairAccessible) ||
        Boolean(props.place.hasParking) ||
        Boolean(props.place.hasAudioGuide),
);

const safeWebsiteUrl = computed<string | null>(() => {
    const raw = props.place.website?.trim();
    if (!raw) {
        return null;
    }

    try {
        const parsed = new URL(raw);
        if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
            return parsed.href;
        }
        return null;
    } catch {
        return null;
    }
});

const telHref = computed<string | null>(() => {
    const phone = props.place.phone?.trim();
    if (!phone) {
        return null;
    }

    const cleaned = phone.replace(/[^\d+]/g, '');
    return cleaned !== '' ? `tel:${cleaned}` : null;
});

const hasContactDetails = computed(
    () =>
        Boolean(props.place.phone) ||
        Boolean(props.place.address) ||
        Boolean(safeWebsiteUrl.value),
);

// Ratings & comments
const averageRating = computed(() => {
    if (props.comments.length === 0) {
        return 0;
    }

    const total = props.comments.reduce((sum, comment) => sum + comment.rating, 0);
    return total / props.comments.length;
});

const dateFormatter = computed(() => {
    const lang = locale.value === 'ar' ? 'ar-SA' : locale.value === 'en' ? 'en-GB' : 'es-ES';
    return new Intl.DateTimeFormat(lang, { dateStyle: 'medium' });
});

function formatDate(isoDate: string): string {
    const parsed = new Date(isoDate);
    if (Number.isNaN(parsed.getTime())) {
        return isoDate;
    }

    return dateFormatter.value.format(parsed);
}

function isCommentOwner(comment: CommentView): boolean {
    return currentUser.value !== null && comment.author.id === currentUser.value.id;
}

function canDeleteComment(comment: CommentView): boolean {
    return isCommentOwner(comment) || canModerate.value;
}

// Create comment form
const commentForm = useForm({
    rating: 5,
    body: '',
});

function submitComment(): void {
    commentForm.post(tenantUrl(`/lugares/${props.place.slug}/comentarios`), {
        preserveScroll: true,
        onSuccess: () => {
            commentForm.reset('body');
            commentForm.rating = 5;
        },
    });
}

// Inline edit comment form
const editingCommentId = ref<string | null>(null);
const editForm = useForm({
    rating: 5,
    body: '',
});

function startEditing(comment: CommentView): void {
    editingCommentId.value = comment.id;
    editForm.clearErrors();
    editForm.rating = comment.rating;
    editForm.body = comment.body;
}

function cancelEditing(): void {
    editingCommentId.value = null;
    editForm.clearErrors();
    editForm.reset();
}

function submitEdit(commentId: string): void {
    editForm.patch(tenantUrl(`/comentarios/${commentId}`), {
        preserveScroll: true,
        onSuccess: () => {
            editingCommentId.value = null;
            editForm.reset();
        },
    });
}

// Delete comment modal
const commentPendingDelete = ref<CommentView | null>(null);
const deleteProcessing = ref(false);

const deleteModalOpen = computed({
    get: () => commentPendingDelete.value !== null,
    set: (value: boolean) => {
        if (!value && !deleteProcessing.value) {
            commentPendingDelete.value = null;
        }
    },
});

function requestDeleteComment(comment: CommentView): void {
    commentPendingDelete.value = comment;
}

function confirmDeleteComment(): void {
    const target = commentPendingDelete.value;
    if (!target) {
        return;
    }

    deleteProcessing.value = true;
    router.delete(tenantUrl(`/comentarios/${target.id}`), {
        preserveScroll: true,
        onFinish: () => {
            deleteProcessing.value = false;
            commentPendingDelete.value = null;
        },
    });
}
</script>

<template>
    <Head :title="`${props.place.name} · ${tenantName}`">
        <meta name="description" :content="props.place.summary" />
    </Head>

    <TenantLayout>
        <div class="space-y-8">
            <nav aria-label="Ruta de navegación" class="text-sm text-[var(--cc-muted)]">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li>
                        <Link
                            :href="tenantUrl('/')"
                            class="transition-colors hover:text-[var(--cc-accent)]"
                        >
                            Inicio
                        </Link>
                    </li>
                    <li aria-hidden="true">
                        <ChevronRight class="h-3.5 w-3.5" />
                    </li>
                    <li>
                        <Link
                            :href="tenantUrl('/guia')"
                            class="transition-colors hover:text-[var(--cc-accent)]"
                        >
                            Guía
                        </Link>
                    </li>
                    <li aria-hidden="true">
                        <ChevronRight class="h-3.5 w-3.5" />
                    </li>
                    <li aria-current="page" class="truncate font-medium text-[var(--cc-ink)]">
                        {{ props.place.name }}
                    </li>
                </ol>
            </nav>

            <header class="space-y-4 border-b border-[var(--cc-border)] pb-6">
                <div
                    v-if="props.place.isFeatured || props.place.categories.length > 0"
                    class="flex flex-wrap items-center gap-2"
                >
                    <AppBadge v-if="props.place.isFeatured" variant="accent">
                        <Sparkles class="h-3 w-3" aria-hidden="true" />
                        <span>Destacado</span>
                    </AppBadge>
                    <Link
                        v-for="cat in props.place.categories"
                        :key="cat.id"
                        :href="tenantUrl(`/categorias/${cat.slug}`)"
                        class="rounded-[var(--cc-radius)] transition-opacity hover:opacity-85"
                    >
                        <AppBadge variant="neutral">
                            {{ cat.name }}
                        </AppBadge>
                    </Link>
                </div>

                <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)] sm:text-4xl">
                    {{ props.place.name }}
                </h1>

                <p class="max-w-3xl text-base leading-relaxed text-[var(--cc-muted)] sm:text-lg">
                    {{ props.place.summary }}
                </p>
            </header>

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
                <!-- MAIN COLUMN -->
                <div class="space-y-10">
                    <!-- ACCESSIBLE GALLERY -->
                    <section aria-label="Galería de imágenes">
                        <div
                            v-if="activeImage"
                            tabindex="0"
                            role="region"
                            aria-roledescription="carrusel"
                            :aria-label="`Galería de ${props.place.name}. Usa las flechas izquierda y derecha para cambiar de imagen.`"
                            class="space-y-3 rounded-[var(--cc-radius)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--cc-accent)]"
                            @keydown="handleGalleryKeydown"
                        >
                            <figure class="overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)]">
                                <div class="relative aspect-[16/10] bg-[var(--cc-surface-muted)]">
                                    <img
                                        :src="activeImage.url"
                                        :alt="activeImage.altText || props.place.name"
                                        class="h-full w-full object-cover"
                                    />

                                    <template v-if="images.length > 1">
                                        <button
                                            type="button"
                                            aria-label="Imagen anterior"
                                            class="absolute top-1/2 left-3 inline-flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-[var(--cc-border)] bg-[var(--cc-surface)]/92 text-[var(--cc-ink)] backdrop-blur-sm transition-colors hover:bg-[var(--cc-surface)] hover:text-[var(--cc-accent)]"
                                            @click="showPrevImage"
                                        >
                                            <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                        <button
                                            type="button"
                                            aria-label="Imagen siguiente"
                                            class="absolute top-1/2 right-3 inline-flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-[var(--cc-border)] bg-[var(--cc-surface)]/92 text-[var(--cc-ink)] backdrop-blur-sm transition-colors hover:bg-[var(--cc-surface)] hover:text-[var(--cc-accent)]"
                                            @click="showNextImage"
                                        >
                                            <ChevronRight class="h-4 w-4" aria-hidden="true" />
                                        </button>

                                        <span
                                            aria-live="polite"
                                            class="absolute right-3 bottom-3 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)]/92 px-2 py-0.5 font-mono text-xs text-[var(--cc-ink)] backdrop-blur-sm"
                                        >
                                            {{ activeImageIndex + 1 }} / {{ images.length }}
                                        </span>
                                    </template>
                                </div>

                                <figcaption
                                    v-if="activeImage.altText"
                                    class="border-t border-[var(--cc-border)] px-4 py-2.5 text-sm text-[var(--cc-muted)]"
                                >
                                    {{ activeImage.altText }}
                                </figcaption>
                            </figure>

                            <div
                                v-if="images.length > 1"
                                role="group"
                                aria-label="Miniaturas de la galería"
                                class="flex gap-2 overflow-x-auto pb-1"
                            >
                                <button
                                    v-for="(image, index) in images"
                                    :key="image.id"
                                    type="button"
                                    :aria-label="`Ver imagen ${index + 1}: ${image.altText || props.place.name}`"
                                    :aria-pressed="index === activeImageIndex"
                                    class="h-16 w-24 shrink-0 cursor-pointer overflow-hidden rounded-[var(--cc-radius)] border-2 bg-[var(--cc-surface-muted)] transition-all"
                                    :class="
                                        index === activeImageIndex
                                            ? 'border-[var(--cc-accent)] opacity-100'
                                            : 'border-[var(--cc-border)] opacity-70 hover:opacity-100'
                                    "
                                    @click="selectImage(index)"
                                >
                                    <img
                                        :src="image.thumbnailUrl || image.url"
                                        :alt="''"
                                        class="h-full w-full object-cover"
                                        loading="lazy"
                                    />
                                </button>
                            </div>
                        </div>

                        <div
                            v-else
                            class="flex aspect-[16/7] flex-col items-center justify-center gap-2 rounded-[var(--cc-radius)] border border-dashed border-[var(--cc-border)] bg-[var(--cc-surface-muted)] p-6 text-center"
                        >
                            <ImageIcon class="h-7 w-7 text-[var(--cc-muted)]" aria-hidden="true" />
                            <p class="text-sm text-[var(--cc-muted)]">
                                Este lugar todavía no cuenta con fotografías en su galería.
                            </p>
                        </div>
                    </section>

                    <!-- SANITIZED DESCRIPTION -->
                    <section
                        v-if="props.place.descriptionHtml"
                        aria-labelledby="description-heading"
                        class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] p-6 sm:p-8"
                    >
                        <h2 id="description-heading" class="sr-only">Descripción</h2>
                        <div class="cc-prose" v-html="props.place.descriptionHtml" />
                    </section>

                    <!-- REVIEWS & COMMENTS -->
                    <section aria-labelledby="comments-heading" class="space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[var(--cc-border)] pb-4">
                            <div class="flex items-center gap-2.5">
                                <MessageSquare class="h-5 w-5 text-[var(--cc-accent)]" aria-hidden="true" />
                                <h2
                                    id="comments-heading"
                                    class="font-display text-2xl font-bold tracking-tight text-[var(--cc-ink)]"
                                >
                                    Opiniones y comentarios
                                </h2>
                            </div>

                            <div
                                v-if="props.comments.length > 0"
                                class="flex items-center gap-2.5 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-1.5"
                            >
                                <StarRating
                                    :model-value="averageRating"
                                    label="Valoración media"
                                    size="sm"
                                />
                                <span class="font-mono text-sm font-semibold text-[var(--cc-ink)]">
                                    {{ averageRating.toFixed(1) }}
                                </span>
                                <span class="text-xs text-[var(--cc-muted)]">
                                    ({{ props.comments.length }}
                                    {{ props.comments.length === 1 ? 'opinión' : 'opiniones' }})
                                </span>
                            </div>
                        </div>

                        <!-- NEW COMMENT FORM (AUTH) -->
                        <AppCard v-if="currentUser">
                            <form class="space-y-4" novalidate @submit.prevent="submitComment">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <h3 class="font-display text-base font-semibold text-[var(--cc-ink)]">
                                        Comparte tu experiencia
                                    </h3>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-medium text-[var(--cc-muted)]">
                                            Tu valoración:
                                        </span>
                                        <StarRating
                                            v-model="commentForm.rating"
                                            interactive
                                            name="new-comment-rating"
                                            label="Tu valoración"
                                        />
                                    </div>
                                </div>

                                <p
                                    v-if="commentForm.errors.rating"
                                    role="alert"
                                    class="text-xs font-medium text-[var(--cc-danger)]"
                                >
                                    {{ commentForm.errors.rating }}
                                </p>

                                <div class="space-y-1.5">
                                    <label for="comment-body" class="sr-only">
                                        Escribe tu comentario
                                    </label>
                                    <textarea
                                        id="comment-body"
                                        v-model="commentForm.body"
                                        name="body"
                                        rows="4"
                                        required
                                        :aria-invalid="commentForm.errors.body ? 'true' : undefined"
                                        :aria-describedby="commentForm.errors.body ? 'comment-body-error' : undefined"
                                        placeholder="Cuéntanos qué te pareció este lugar, consejos prácticos o recomendaciones…"
                                        class="w-full resize-y rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2.5 text-sm leading-relaxed text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                        :class="
                                            commentForm.errors.body
                                                ? 'border-[var(--cc-danger)]'
                                                : 'border-[var(--cc-border)]'
                                        "
                                    />
                                    <p
                                        v-if="commentForm.errors.body"
                                        id="comment-body-error"
                                        role="alert"
                                        class="text-xs font-medium text-[var(--cc-danger)]"
                                    >
                                        {{ commentForm.errors.body }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <p
                                        v-if="commentModerationEnabled"
                                        class="inline-flex items-center gap-1.5 text-xs text-[var(--cc-muted)]"
                                    >
                                        <Info class="h-3.5 w-3.5 shrink-0 text-[var(--cc-accent)]" aria-hidden="true" />
                                        <span>Los comentarios se revisan antes de publicarse.</span>
                                    </p>
                                    <span v-else class="text-xs text-[var(--cc-muted)]">
                                        Publicando como {{ currentUser.name }}
                                    </span>

                                    <AppButton
                                        type="submit"
                                        :loading="commentForm.processing"
                                        :disabled="commentForm.processing"
                                    >
                                        {{ commentForm.processing ? 'Enviando…' : 'Publicar comentario' }}
                                    </AppButton>
                                </div>
                            </form>
                        </AppCard>

                        <!-- GUEST CTA -->
                        <AppCard v-else class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="space-y-1">
                                <h3 class="font-display text-base font-semibold text-[var(--cc-ink)]">
                                    ¿Has visitado {{ props.place.name }}?
                                </h3>
                                <p class="text-sm text-[var(--cc-muted)]">
                                    Inicia sesión o crea una cuenta para compartir tu valoración y ayudar a otros visitantes.
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-wrap gap-2">
                                <Link
                                    href="/login"
                                    class="inline-flex items-center justify-center rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-4 py-2 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                                >
                                    Iniciar sesión
                                </Link>
                                <Link
                                    href="/register"
                                    class="inline-flex items-center justify-center rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                                >
                                    Registrarse
                                </Link>
                                <a
                                    :href="tenantUrl(`/lugares/${place.slug}/qr?download=1`)"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] px-3 py-2 text-xs font-medium text-[var(--cc-ink)] transition-colors hover:border-[var(--cc-accent)]"
                                >
                                    {{ t('common.downloadQr') }}
                                </a>
                            </div>
                        </AppCard>

                        <!-- COMMENT LIST -->
                        <ul v-if="props.comments.length > 0" class="space-y-4">
                            <li v-for="comment in props.comments" :key="comment.id">
                                <AppCard>
                                    <div
                                        v-if="editingCommentId === comment.id"
                                        class="space-y-4"
                                    >
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-sm font-semibold text-[var(--cc-ink)]">
                                                {{ t('tenant.editComment') }}
                                            </span>
                                            <StarRating
                                                v-model="editForm.rating"
                                                interactive
                                                :name="`edit-rating-${comment.id}`"
                                                label="Valoración editada"
                                                size="sm"
                                            />
                                        </div>

                                        <div class="space-y-1.5">
                                            <label :for="`edit-body-${comment.id}`" class="sr-only">
                                                Texto del comentario
                                            </label>
                                            <textarea
                                                :id="`edit-body-${comment.id}`"
                                                v-model="editForm.body"
                                                rows="3"
                                                required
                                                :aria-invalid="editForm.errors.body ? 'true' : undefined"
                                                :aria-describedby="editForm.errors.body ? `edit-body-error-${comment.id}` : undefined"
                                                class="w-full resize-y rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3 py-2 text-sm leading-relaxed text-[var(--cc-ink)] focus:border-[var(--cc-accent)]"
                                                :class="
                                                    editForm.errors.body
                                                        ? 'border-[var(--cc-danger)]'
                                                        : 'border-[var(--cc-border)]'
                                                "
                                            />
                                            <p
                                                v-if="editForm.errors.body"
                                                :id="`edit-body-error-${comment.id}`"
                                                role="alert"
                                                class="text-xs font-medium text-[var(--cc-danger)]"
                                            >
                                                {{ editForm.errors.body }}
                                            </p>
                                        </div>

                                        <div class="flex items-center justify-end gap-2">
                                            <AppButton
                                                variant="secondary"
                                                size="sm"
                                                :disabled="editForm.processing"
                                                @click="cancelEditing"
                                            >
                                                Cancelar
                                            </AppButton>
                                            <AppButton
                                                size="sm"
                                                :loading="editForm.processing"
                                                :disabled="editForm.processing"
                                                @click="submitEdit(comment.id)"
                                            >
                                                Guardar cambios
                                            </AppButton>
                                        </div>
                                    </div>

                                    <div v-else class="space-y-3">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="space-y-1">
                                                <p class="text-sm font-semibold text-[var(--cc-ink)]">
                                                    {{ comment.author.name }}
                                                </p>
                                                <div class="flex flex-wrap items-center gap-2.5">
                                                    <StarRating
                                                        :model-value="comment.rating"
                                                        :label="`Valoración de ${comment.author.name}`"
                                                        size="sm"
                                                    />
                                                    <time
                                                        :datetime="comment.createdAt"
                                                        class="font-mono text-xs text-[var(--cc-muted)]"
                                                    >
                                                        {{ formatDate(comment.createdAt) }}
                                                    </time>
                                                </div>
                                            </div>

                                            <div
                                                v-if="isCommentOwner(comment) || canDeleteComment(comment)"
                                                class="flex items-center gap-1"
                                            >
                                                <button
                                                    v-if="isCommentOwner(comment)"
                                                    type="button"
                                                    :aria-label="`Editar comentario de ${comment.author.name}`"
                                                    class="inline-flex cursor-pointer items-center gap-1 rounded-[var(--cc-radius)] px-2.5 py-1 text-xs font-medium text-[var(--cc-muted)] transition-colors hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]"
                                                    @click="startEditing(comment)"
                                                >
                                                    <Pencil class="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>{{ t('common.edit') }}</span>
                                                </button>
                                                <button
                                                    v-if="canDeleteComment(comment)"
                                                    type="button"
                                                    :aria-label="`Eliminar comentario de ${comment.author.name}`"
                                                    class="inline-flex cursor-pointer items-center gap-1 rounded-[var(--cc-radius)] px-2.5 py-1 text-xs font-medium text-[var(--cc-danger)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                                                    @click="requestDeleteComment(comment)"
                                                >
                                                    <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>{{ t('common.delete') }}</span>
                                                </button>
                                            </div>
                                        </div>

                                        <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--cc-ink)]">
                                            {{ comment.body }}
                                        </p>
                                    </div>
                                </AppCard>
                            </li>
                        </ul>

                        <p
                            v-else
                            class="rounded-[var(--cc-radius)] border border-dashed border-[var(--cc-border)] bg-[var(--cc-surface)] px-5 py-6 text-center text-sm text-[var(--cc-muted)]"
                        >
                            Aún no hay comentarios publicados para este lugar. Sé el primero en dejar tu opinión.
                        </p>
                    </section>
                </div>

                <!-- RIGHT SIDEBAR -->
                <aside aria-label="Ubicación e información práctica" class="space-y-5 lg:sticky lg:top-20">
                    <AppCard class="space-y-4">
                        <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                            {{ t('practical.title') }}
                        </h2>

                        <dl v-if="props.place.openingHours || props.place.admissionInfo" class="space-y-2.5 text-sm">
                            <div v-if="props.place.openingHours" class="flex items-start gap-2.5">
                                <dt class="sr-only">{{ t('practical.openingHours') }}</dt>
                                <Clock class="mt-0.5 h-4 w-4 shrink-0 text-[var(--cc-accent)]" aria-hidden="true" />
                                <dd class="text-[var(--cc-ink)]">{{ props.place.openingHours }}</dd>
                            </div>
                            <div v-if="props.place.admissionInfo" class="flex items-start gap-2.5">
                                <dt class="sr-only">{{ t('practical.admission') }}</dt>
                                <Ticket class="mt-0.5 h-4 w-4 shrink-0 text-[var(--cc-accent)]" aria-hidden="true" />
                                <dd class="text-[var(--cc-ink)]">{{ props.place.admissionInfo }}</dd>
                            </div>
                        </dl>

                        <div
                            v-if="hasPracticalDetails && (props.place.wheelchairAccessible || props.place.hasParking || props.place.hasAudioGuide)"
                            class="flex flex-wrap gap-2"
                        >
                            <AppBadge v-if="props.place.wheelchairAccessible" tone="success" class="inline-flex items-center gap-1">
                                <Accessibility class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>{{ t('practical.wheelchair') }}</span>
                            </AppBadge>
                            <AppBadge v-if="props.place.hasParking" tone="neutral" class="inline-flex items-center gap-1">
                                <Car class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>{{ t('practical.parking') }}</span>
                            </AppBadge>
                            <AppBadge v-if="props.place.hasAudioGuide" tone="neutral" class="inline-flex items-center gap-1">
                                <Headphones class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>{{ t('practical.audioGuide') }}</span>
                            </AppBadge>
                        </div>

                        <div class="flex flex-col gap-2 pt-1">
                            <a
                                :href="directionsUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-[var(--cc-radius)] bg-[var(--cc-accent)] px-3 py-2 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                            >
                                <Navigation class="h-4 w-4" aria-hidden="true" />
                                <span>{{ t('practical.directions') }}</span>
                            </a>
                            <div class="grid grid-cols-2 gap-2">
                                <a
                                    :href="tenantUrl(`/lugares/${props.place.slug}/gpx`)"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] px-3 py-2 text-xs font-medium text-[var(--cc-ink)] transition-colors hover:border-[var(--cc-accent)]"
                                >
                                    <Download class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>{{ t('practical.downloadGpx') }}</span>
                                </a>
                                <a
                                    :href="tenantUrl(`/lugares/${props.place.slug}/qr?download=1`)"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] px-3 py-2 text-xs font-medium text-[var(--cc-ink)] transition-colors hover:border-[var(--cc-accent)]"
                                >
                                    <Download class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>QR (SVG)</span>
                                </a>
                            </div>
                        </div>
                    </AppCard>
                    <AppCard :padded="false" class="overflow-hidden">
                        <LeafletMap
                            :center="mapCenter"
                            :zoom="16"
                            :markers="mapMarkers"
                            :selected-id="props.place.id"
                            height-class="h-[280px]"
                            :aria-label="`Mapa de ubicación de ${props.place.name}`"
                            class="rounded-none"
                        />
                        <div class="flex items-center justify-between gap-3 border-t border-[var(--cc-border)] px-4 py-3 text-xs">
                            <span class="font-mono text-[var(--cc-muted)]">
                                {{ props.place.latitude.toFixed(5) }}, {{ props.place.longitude.toFixed(5) }}
                            </span>
                            <a
                                :href="openStreetMapUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex shrink-0 items-center gap-1 font-semibold text-[var(--cc-accent)] hover:text-[var(--cc-accent-hover)]"
                            >
                                <span>{{ t('common.openInOsm') }}</span>
                                <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
                            </a>
                        </div>
                    </AppCard>

                    <AppCard v-if="hasContactDetails" class="space-y-4">
                        <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                            Datos prácticos
                        </h2>

                        <dl class="space-y-3.5 text-sm">
                            <div v-if="props.place.address" class="flex items-start gap-2.5">
                                <dt class="sr-only">Dirección</dt>
                                <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-[var(--cc-accent)]" aria-hidden="true" />
                                <dd class="text-[var(--cc-ink)]">{{ props.place.address }}</dd>
                            </div>

                            <div v-if="props.place.phone" class="flex items-start gap-2.5">
                                <dt class="sr-only">Teléfono</dt>
                                <Phone class="mt-0.5 h-4 w-4 shrink-0 text-[var(--cc-accent)]" aria-hidden="true" />
                                <dd>
                                    <a
                                        v-if="telHref"
                                        :href="telHref"
                                        class="text-[var(--cc-accent)] underline-offset-4 hover:text-[var(--cc-accent-hover)] hover:underline"
                                    >
                                        {{ props.place.phone }}
                                    </a>
                                    <span v-else class="text-[var(--cc-ink)]">{{ props.place.phone }}</span>
                                </dd>
                            </div>

                            <div v-if="safeWebsiteUrl" class="flex items-start gap-2.5">
                                <dt class="sr-only">Sitio web</dt>
                                <Globe class="mt-0.5 h-4 w-4 shrink-0 text-[var(--cc-accent)]" aria-hidden="true" />
                                <dd class="min-w-0">
                                    <a
                                        :href="safeWebsiteUrl"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex max-w-full items-center gap-1 break-all text-[var(--cc-accent)] underline-offset-4 hover:text-[var(--cc-accent-hover)] hover:underline"
                                    >
                                        <span>Visitar sitio web</span>
                                        <ExternalLink class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                    </a>
                                </dd>
                            </div>
                        </dl>
                    </AppCard>
                </aside>
            </div>
        </div>

        <AppModal
            v-model:open="deleteModalOpen"
            :title="t('tenant.deleteComment')"
            max-width="sm"
        >
            <p class="text-sm leading-relaxed text-[var(--cc-muted)]">
                ¿Seguro que deseas eliminar este comentario? Esta acción no se puede deshacer.
            </p>
            <template #footer>
                <AppButton
                    variant="secondary"
                    size="sm"
                    :disabled="deleteProcessing"
                    @click="deleteModalOpen = false"
                >
                    Cancelar
                </AppButton>
                <AppButton
                    variant="danger"
                    size="sm"
                    :loading="deleteProcessing"
                    :disabled="deleteProcessing"
                    @click="confirmDeleteComment"
                >
                    {{ t('common.delete') }}
                </AppButton>
            </template>
        </AppModal>
    </TenantLayout>
</template>
