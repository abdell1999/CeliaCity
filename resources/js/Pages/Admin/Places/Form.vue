<script setup lang="ts">
import RichTextEditor from '@/Components/Editor/RichTextEditor.vue';
import LeafletMap from '@/Components/Map/LeafletMap.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import PlaceStatusBadge from '@/Components/UI/PlaceStatusBadge.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { Category, ContentLocale, MediaAsset, PlaceDetail, PlaceTranslation, SharedPageProps } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import {
    AlertCircle,
    ArrowLeft,
    ArrowUpRight,
    Images,
    MapPin,
    Save,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        place: PlaceDetail | null;
        categories: Category[];
        mediaAssets?: MediaAsset[];
    }>(),
    {
        mediaAssets: () => [],
    },
);

const page = usePage<SharedPageProps>();
const { t } = useI18n();
const { tenantUrl } = useTenantUrl();

const tenant = computed(() => page.props.tenant);
const tenantName = computed(() => tenant.value?.name ?? 'CeliaCity');
const isEditing = computed(() => props.place !== null);

const defaultLocale = computed<ContentLocale>(() => tenant.value?.settings.defaultLocale ?? 'es');
const enabledLocales = computed<ContentLocale[]>(() => {
    const list = tenant.value?.settings.enabledLocales ?? ['es', 'en', 'ar'];
    return list.length > 0 ? list : ['es'];
});
const activeLocale = ref<ContentLocale>(tenant.value?.settings.defaultLocale ?? 'es');
const isDefaultLocaleTab = computed(() => activeLocale.value === defaultLocale.value);

const localeLabels: Record<ContentLocale, string> = {
    es: 'Español',
    en: 'English',
    ar: 'العربية',
};

function initialPlaceTranslations(): Record<ContentLocale, PlaceTranslation> {
    const tMap = props.place?.translations ?? {};
    return {
        es: {
            name: tMap.es?.name ?? '',
            summary: tMap.es?.summary ?? '',
            descriptionHtml: tMap.es?.descriptionHtml ?? '',
        },
        en: {
            name: tMap.en?.name ?? '',
            summary: tMap.en?.summary ?? '',
            descriptionHtml: tMap.en?.descriptionHtml ?? '',
        },
        ar: {
            name: tMap.ar?.name ?? '',
            summary: tMap.ar?.summary ?? '',
            descriptionHtml: tMap.ar?.descriptionHtml ?? '',
        },
    };
}

const defaultLat = tenant.value?.settings.mapCenterLat ?? 40.4168;
const defaultLng = tenant.value?.settings.mapCenterLng ?? -3.7038;
const defaultZoom = tenant.value?.settings.mapZoom ?? 14;

const form = useForm({
    name: props.place?.name ?? '',
    slug: props.place?.slug ?? '',
    summary: props.place?.summary ?? '',
    descriptionHtml: props.place?.descriptionHtml ?? '',
    latitude: props.place?.latitude ?? defaultLat,
    longitude: props.place?.longitude ?? defaultLng,
    phone: props.place?.phone ?? '',
    address: props.place?.address ?? '',
    website: props.place?.website ?? '',
    openingHours: props.place?.openingHours ?? '',
    admissionInfo: props.place?.admissionInfo ?? '',
    wheelchairAccessible: props.place?.wheelchairAccessible ?? false,
    hasParking: props.place?.hasParking ?? false,
    hasAudioGuide: props.place?.hasAudioGuide ?? false,
    isFeatured: props.place?.isFeatured ?? false,
    sortOrder: props.place?.sortOrder ?? 0,
    categoryIds: props.place ? [...props.place.categoryIds] : ([] as string[]),
    translations: initialPlaceTranslations(),
});

function hasTranslation(locale: ContentLocale): boolean {
    if (locale === defaultLocale.value) {
        return form.name.trim() !== '';
    }
    const entry = form.translations[locale];
    return entry.name.trim() !== '' || entry.summary.trim() !== '';
}

const domainError = computed(() => {
    const errors = form.errors as Record<string, string | undefined>;
    return errors.domain ?? null;
});

const summaryLength = computed(() => isDefaultLocaleTab.value ? form.summary.length : form.translations[activeLocale.value].summary.length);

const mapCenter = computed<[number, number]>(() => {
    const lat = Number(form.latitude);
    const lng = Number(form.longitude);
    return [
        Number.isFinite(lat) ? lat : defaultLat,
        Number.isFinite(lng) ? lng : defaultLng,
    ];
});

function handleMapPositionUpdate(coords: { lat: number; lng: number }): void {
    form.latitude = coords.lat;
    form.longitude = coords.lng;
}

const associatedImages = computed(() =>
    props.mediaAssets.filter((asset) => asset.kind === 'image'),
);

function submit(): void {
    if (isEditing.value && props.place) {
        form.put(tenantUrl(`/admin/lugares/${props.place.id}`), {
            preserveScroll: true,
        });
        return;
    }

    form.post(tenantUrl('/admin/lugares'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="`${isEditing ? 'Editar lugar' : 'Nuevo lugar'} · Panel · ${tenantName}`" />

    <AdminLayout>
        <div class="space-y-6">
            <header class="flex flex-col gap-4 border-b border-[var(--cc-border)] pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="space-y-2">
                    <Link
                        :href="tenantUrl('/admin/lugares')"
                        class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--cc-muted)] transition-colors hover:text-[var(--cc-accent)]"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Volver a lugares</span>
                    </Link>

                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                            {{ isEditing ? 'Editar lugar' : 'Nuevo lugar' }}
                        </h1>
                        <PlaceStatusBadge v-if="props.place" :status="props.place.status" />
                    </div>

                    <p class="text-sm text-[var(--cc-muted)]">
                        {{
                            isEditing
                                ? 'Modifica la información, la ubicación o las categorías del lugar.'
                                : 'El lugar se creará como borrador para que puedas revisarlo antes de publicarlo.'
                        }}
                    </p>
                </div>

                <Link
                    v-if="props.place && props.place.status === 'published'"
                    :href="tenantUrl(`/lugares/${props.place.slug}`)"
                    class="inline-flex items-center justify-center gap-1.5 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3.5 py-2 text-sm font-medium whitespace-nowrap text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                >
                    <span>Ver ficha pública</span>
                    <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                </Link>
            </header>

            <div
                v-if="domainError"
                role="alert"
                class="flex items-start gap-2.5 rounded-[var(--cc-radius)] border px-4 py-3 text-sm font-medium text-[var(--cc-danger)]"
                style="
                    border-color: color-mix(in srgb, var(--cc-danger) 35%, transparent);
                    background-color: color-mix(in srgb, var(--cc-danger) 10%, transparent);
                "
            >
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                <span>{{ domainError }}</span>
            </div>

            <form class="space-y-6" novalidate @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start">
                    <div class="space-y-6">
                        <AppCard class="space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                                    Información básica
                                </h2>

                                <div
                                    v-if="enabledLocales.length > 1"
                                    role="tablist"
                                    :aria-label="t('adminPages.contentLanguages')"
                                    class="flex flex-wrap gap-1.5"
                                >
                                    <button
                                        v-for="loc in enabledLocales"
                                        :key="loc"
                                        type="button"
                                        role="tab"
                                        :aria-selected="activeLocale === loc"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[var(--cc-radius)] border px-2.5 py-1 text-xs font-medium transition-colors"
                                        :class="
                                            activeLocale === loc
                                                ? 'border-[var(--cc-accent)] bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                                                : 'border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                                        "
                                        @click="activeLocale = loc"
                                    >
                                        <span class="uppercase">{{ loc }}</span>
                                        <span class="hidden sm:inline">· {{ localeLabels[loc] }}</span>
                                        <span
                                            v-if="loc !== defaultLocale && hasTranslation(loc)"
                                            class="inline-block h-1.5 w-1.5 rounded-full bg-current opacity-80"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                            </div>

                            <div v-if="!isDefaultLocaleTab" :dir="activeLocale === 'ar' ? 'rtl' : 'ltr'" class="space-y-5">
                                <p class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] px-3.5 py-2.5 text-xs text-[var(--cc-muted)]">
                                    {{ t('adminPages.translationFallbackHint', { lang: localeLabels[activeLocale], base: localeLabels[defaultLocale] }) }}
                                </p>

                                <div class="space-y-1.5">
                                    <label :for="`place-name-${activeLocale}`" class="block text-sm font-medium text-[var(--cc-ink)]">
                                        {{ t('adminPages.name') }} ({{ localeLabels[activeLocale] }})
                                    </label>
                                    <input
                                        :id="`place-name-${activeLocale}`"
                                        v-model="form.translations[activeLocale].name"
                                        type="text"
                                        maxlength="180"
                                        class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <label :for="`place-summary-${activeLocale}`" class="block text-sm font-medium text-[var(--cc-ink)]">
                                            {{ t('adminPages.summary') }} ({{ localeLabels[activeLocale] }})
                                        </label>
                                        <span class="font-mono text-xs tabular-nums text-[var(--cc-muted)]">
                                            {{ summaryLength }}/320
                                        </span>
                                    </div>
                                    <textarea
                                        :id="`place-summary-${activeLocale}`"
                                        v-model="form.translations[activeLocale].summary"
                                        rows="3"
                                        maxlength="320"
                                        class="w-full resize-y rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3.5 py-2 text-sm leading-relaxed text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                    />
                                </div>

                                <div class="space-y-1.5">
                                    <label :for="`place-description-${activeLocale}`" class="block text-sm font-medium text-[var(--cc-ink)]">
                                        {{ t('editor.defaultAriaLabel') }} ({{ localeLabels[activeLocale] }})
                                    </label>
                                    <RichTextEditor
                                        :id="`place-description-${activeLocale}`"
                                        :key="`editor-${activeLocale}`"
                                        v-model="form.translations[activeLocale].descriptionHtml"
                                        :dir="activeLocale === 'ar' ? 'rtl' : 'ltr'"
                                        :aria-label="`${t('editor.defaultAriaLabel')} (${localeLabels[activeLocale]})`"
                                    />
                                </div>
                            </div>

                            <div v-else class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div class="space-y-1.5 sm:col-span-2">
                                    <label
                                        for="place-name"
                                        class="block text-sm font-medium text-[var(--cc-ink)]"
                                    >
                                        Nombre <span class="text-[var(--cc-danger)]" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        id="place-name"
                                        v-model="form.name"
                                        type="text"
                                        name="name"
                                        required
                                        maxlength="180"
                                        :aria-invalid="form.errors.name ? 'true' : undefined"
                                        :aria-describedby="form.errors.name ? 'place-name-error' : undefined"
                                        placeholder="Ej. Plaza Mayor"
                                        class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                        :class="
                                            form.errors.name
                                                ? 'border-[var(--cc-danger)]'
                                                : 'border-[var(--cc-border)]'
                                        "
                                    />
                                    <p
                                        v-if="form.errors.name"
                                        id="place-name-error"
                                        role="alert"
                                        class="text-xs font-medium text-[var(--cc-danger)]"
                                    >
                                        {{ form.errors.name }}
                                    </p>
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <label
                                        for="place-slug"
                                        class="block text-sm font-medium text-[var(--cc-ink)]"
                                    >
                                        Slug (opcional)
                                    </label>
                                    <input
                                        id="place-slug"
                                        v-model="form.slug"
                                        type="text"
                                        name="slug"
                                        maxlength="180"
                                        :aria-invalid="form.errors.slug ? 'true' : undefined"
                                        :aria-describedby="
                                            form.errors.slug ? 'place-slug-error place-slug-hint' : 'place-slug-hint'
                                        "
                                        placeholder="plaza-mayor"
                                        class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 font-mono text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                        :class="
                                            form.errors.slug
                                                ? 'border-[var(--cc-danger)]'
                                                : 'border-[var(--cc-border)]'
                                        "
                                    />
                                    <p id="place-slug-hint" class="text-xs text-[var(--cc-muted)]">
                                        Si se deja vacío, se generará automáticamente a partir del nombre.
                                    </p>
                                    <p
                                        v-if="form.errors.slug"
                                        id="place-slug-error"
                                        role="alert"
                                        class="text-xs font-medium text-[var(--cc-danger)]"
                                    >
                                        {{ form.errors.slug }}
                                    </p>
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <label
                                            for="place-summary"
                                            class="block text-sm font-medium text-[var(--cc-ink)]"
                                        >
                                            Resumen <span class="text-[var(--cc-danger)]" aria-hidden="true">*</span>
                                        </label>
                                        <span
                                            class="font-mono text-xs tabular-nums"
                                            :class="
                                                summaryLength > 320
                                                    ? 'text-[var(--cc-danger)]'
                                                    : 'text-[var(--cc-muted)]'
                                            "
                                        >
                                            {{ summaryLength }}/320
                                        </span>
                                    </div>
                                    <textarea
                                        id="place-summary"
                                        v-model="form.summary"
                                        name="summary"
                                        rows="3"
                                        required
                                        maxlength="320"
                                        :aria-invalid="form.errors.summary ? 'true' : undefined"
                                        :aria-describedby="form.errors.summary ? 'place-summary-error' : undefined"
                                        placeholder="Breve descripción para tarjetas, listados y buscadores."
                                        class="w-full resize-y rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm leading-relaxed text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                        :class="
                                            form.errors.summary
                                                ? 'border-[var(--cc-danger)]'
                                                : 'border-[var(--cc-border)]'
                                        "
                                    />
                                    <p
                                        v-if="form.errors.summary"
                                        id="place-summary-error"
                                        role="alert"
                                        class="text-xs font-medium text-[var(--cc-danger)]"
                                    >
                                        {{ form.errors.summary }}
                                    </p>
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <label
                                        for="place-description"
                                        class="block text-sm font-medium text-[var(--cc-ink)]"
                                    >
                                        Descripción detallada
                                    </label>
                                    <RichTextEditor
                                        id="place-description"
                                        :key="`editor-${defaultLocale}`"
                                        v-model="form.descriptionHtml"
                                        aria-label="Descripción detallada del lugar"
                                        :aria-invalid="Boolean(form.errors.descriptionHtml)"
                                        :aria-describedby="
                                            form.errors.descriptionHtml
                                                ? 'place-description-error'
                                                : undefined
                                        "
                                        placeholder="Escribe la historia, horarios, recomendaciones o curiosidades…"
                                    />
                                    <p
                                        v-if="form.errors.descriptionHtml"
                                        id="place-description-error"
                                        role="alert"
                                        class="text-xs font-medium text-[var(--cc-danger)]"
                                    >
                                        {{ form.errors.descriptionHtml }}
                                    </p>
                                </div>
                            </div>
                        </AppCard>

                        <AppCard class="space-y-5">
                            <div class="flex items-start gap-2.5">
                                <MapPin class="mt-0.5 h-5 w-5 shrink-0 text-[var(--cc-accent)]" aria-hidden="true" />
                                <div class="space-y-0.5">
                                    <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                                        Ubicación en el mapa
                                    </h2>
                                    <p class="text-xs text-[var(--cc-muted)]">
                                        Haz clic en el mapa o arrastra el marcador para actualizar las coordenadas, o escríbelas manualmente.
                                    </p>
                                </div>
                            </div>

                            <div class="overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)]">
                                <LeafletMap
                                    :center="mapCenter"
                                    :zoom="defaultZoom"
                                    :picker="true"
                                    height-class="h-[340px]"
                                    aria-label="Selector de ubicación del lugar"
                                    @update:position="handleMapPositionUpdate"
                                />
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div class="space-y-1.5">
                                    <label
                                        for="place-latitude"
                                        class="block text-sm font-medium text-[var(--cc-ink)]"
                                    >
                                        Latitud <span class="text-[var(--cc-danger)]" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        id="place-latitude"
                                        v-model.number="form.latitude"
                                        type="number"
                                        name="latitude"
                                        step="0.000001"
                                        min="-90"
                                        max="90"
                                        required
                                        :aria-invalid="form.errors.latitude ? 'true' : undefined"
                                        :aria-describedby="form.errors.latitude ? 'place-latitude-error' : undefined"
                                        class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 font-mono text-sm text-[var(--cc-ink)] focus:border-[var(--cc-accent)]"
                                        :class="
                                            form.errors.latitude
                                                ? 'border-[var(--cc-danger)]'
                                                : 'border-[var(--cc-border)]'
                                        "
                                    />
                                    <p
                                        v-if="form.errors.latitude"
                                        id="place-latitude-error"
                                        role="alert"
                                        class="text-xs font-medium text-[var(--cc-danger)]"
                                    >
                                        {{ form.errors.latitude }}
                                    </p>
                                </div>

                                <div class="space-y-1.5">
                                    <label
                                        for="place-longitude"
                                        class="block text-sm font-medium text-[var(--cc-ink)]"
                                    >
                                        Longitud <span class="text-[var(--cc-danger)]" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        id="place-longitude"
                                        v-model.number="form.longitude"
                                        type="number"
                                        name="longitude"
                                        step="0.000001"
                                        min="-180"
                                        max="180"
                                        required
                                        :aria-invalid="form.errors.longitude ? 'true' : undefined"
                                        :aria-describedby="form.errors.longitude ? 'place-longitude-error' : undefined"
                                        class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 font-mono text-sm text-[var(--cc-ink)] focus:border-[var(--cc-accent)]"
                                        :class="
                                            form.errors.longitude
                                                ? 'border-[var(--cc-danger)]'
                                                : 'border-[var(--cc-border)]'
                                        "
                                    />
                                    <p
                                        v-if="form.errors.longitude"
                                        id="place-longitude-error"
                                        role="alert"
                                        class="text-xs font-medium text-[var(--cc-danger)]"
                                    >
                                        {{ form.errors.longitude }}
                                    </p>
                                </div>
                            </div>
                        </AppCard>

                        <AppCard class="space-y-5">
                            <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                                Datos de contacto
                            </h2>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div class="space-y-1.5 sm:col-span-2">
                                    <label
                                        for="place-address"
                                        class="block text-sm font-medium text-[var(--cc-ink)]"
                                    >
                                        Dirección
                                    </label>
                                    <input
                                        id="place-address"
                                        v-model="form.address"
                                        type="text"
                                        name="address"
                                        maxlength="255"
                                        :aria-invalid="form.errors.address ? 'true' : undefined"
                                        :aria-describedby="form.errors.address ? 'place-address-error' : undefined"
                                        placeholder="Calle, número y localidad"
                                        class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                        :class="
                                            form.errors.address
                                                ? 'border-[var(--cc-danger)]'
                                                : 'border-[var(--cc-border)]'
                                        "
                                    />
                                    <p
                                        v-if="form.errors.address"
                                        id="place-address-error"
                                        role="alert"
                                        class="text-xs font-medium text-[var(--cc-danger)]"
                                    >
                                        {{ form.errors.address }}
                                    </p>
                                </div>

                                <div class="space-y-1.5">
                                    <label
                                        for="place-phone"
                                        class="block text-sm font-medium text-[var(--cc-ink)]"
                                    >
                                        Teléfono
                                    </label>
                                    <input
                                        id="place-phone"
                                        v-model="form.phone"
                                        type="tel"
                                        name="phone"
                                        maxlength="32"
                                        :aria-invalid="form.errors.phone ? 'true' : undefined"
                                        :aria-describedby="form.errors.phone ? 'place-phone-error' : undefined"
                                        placeholder="+34 900 000 000"
                                        class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                        :class="
                                            form.errors.phone
                                                ? 'border-[var(--cc-danger)]'
                                                : 'border-[var(--cc-border)]'
                                        "
                                    />
                                    <p
                                        v-if="form.errors.phone"
                                        id="place-phone-error"
                                        role="alert"
                                        class="text-xs font-medium text-[var(--cc-danger)]"
                                    >
                                        {{ form.errors.phone }}
                                    </p>
                                </div>

                                <div class="space-y-1.5">
                                    <label
                                        for="place-website"
                                        class="block text-sm font-medium text-[var(--cc-ink)]"
                                    >
                                        Sitio web
                                    </label>
                                    <input
                                        id="place-website"
                                        v-model="form.website"
                                        type="url"
                                        name="website"
                                        maxlength="512"
                                        :aria-invalid="form.errors.website ? 'true' : undefined"
                                        :aria-describedby="form.errors.website ? 'place-website-error' : undefined"
                                        placeholder="https://ejemplo.es"
                                        class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                        :class="
                                            form.errors.website
                                                ? 'border-[var(--cc-danger)]'
                                                : 'border-[var(--cc-border)]'
                                        "
                                    />
                                    <p
                                        v-if="form.errors.website"
                                        id="place-website-error"
                                        role="alert"
                                        class="text-xs font-medium text-[var(--cc-danger)]"
                                    >
                                        {{ form.errors.website }}
                                    </p>
                                </div>
                            </div>
                        </AppCard>
                    </div>

                    <aside class="space-y-6">
                        <AppCard class="space-y-5">
                            <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                                Publicación y orden
                            </h2>

                            <label class="flex cursor-pointer items-start gap-2.5 text-sm text-[var(--cc-ink)]">
                                <input
                                    v-model="form.isFeatured"
                                    type="checkbox"
                                    name="isFeatured"
                                    class="mt-0.5 h-4 w-4 rounded-[var(--cc-radius)] border border-[var(--cc-border)] accent-[var(--cc-accent)]"
                                />
                                <span>
                                    <span class="block font-medium">Lugar destacado</span>
                                    <span class="block text-xs text-[var(--cc-muted)]">
                                        Se prioriza en la portada del municipio.
                                    </span>
                                </span>
                            </label>

                            <div class="space-y-1.5">
                                <label
                                    for="place-sort-order"
                                    class="block text-sm font-medium text-[var(--cc-ink)]"
                                >
                                    Orden de aparición
                                </label>
                                <input
                                    id="place-sort-order"
                                    v-model.number="form.sortOrder"
                                    type="number"
                                    name="sortOrder"
                                    min="0"
                                    step="1"
                                    :aria-invalid="form.errors.sortOrder ? 'true' : undefined"
                                    :aria-describedby="form.errors.sortOrder ? 'place-sort-order-error' : undefined"
                                    class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 font-mono text-sm text-[var(--cc-ink)] focus:border-[var(--cc-accent)]"
                                    :class="
                                        form.errors.sortOrder
                                            ? 'border-[var(--cc-danger)]'
                                            : 'border-[var(--cc-border)]'
                                    "
                                />
                                <p
                                    v-if="form.errors.sortOrder"
                                    id="place-sort-order-error"
                                    role="alert"
                                    class="text-xs font-medium text-[var(--cc-danger)]"
                                >
                                    {{ form.errors.sortOrder }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-2 border-t border-[var(--cc-border)] pt-4">
                                <AppButton
                                    type="submit"
                                    class="w-full"
                                    :loading="form.processing"
                                    :disabled="form.processing"
                                >
                                    <Save v-if="!form.processing" class="h-4 w-4" aria-hidden="true" />
                                    <span>
                                        {{
                                            form.processing
                                                ? 'Guardando…'
                                                : isEditing
                                                  ? 'Guardar cambios'
                                                  : 'Crear lugar'
                                        }}
                                    </span>
                                </AppButton>

                                <Link
                                    :href="tenantUrl('/admin/lugares')"
                                    class="inline-flex items-center justify-center rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                                >
                                    Cancelar
                                </Link>
                            </div>
                        </AppCard>

                        <AppCard class="space-y-4">
                            <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                                {{ t('practical.title') }}
                            </h2>

                            <div class="space-y-1.5">
                                <label for="place-hours" class="block text-sm font-medium text-[var(--cc-ink)]">
                                    {{ t('practical.openingHours') }}
                                </label>
                                <input
                                    id="place-hours"
                                    v-model="form.openingHours"
                                    type="text"
                                    maxlength="255"
                                    :placeholder="t('practical.openingHoursPlaceholder')"
                                    class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                />
                            </div>

                            <div class="space-y-1.5">
                                <label for="place-admission" class="block text-sm font-medium text-[var(--cc-ink)]">
                                    {{ t('practical.admission') }}
                                </label>
                                <input
                                    id="place-admission"
                                    v-model="form.admissionInfo"
                                    type="text"
                                    maxlength="160"
                                    :placeholder="t('practical.admissionPlaceholder')"
                                    class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                />
                            </div>

                            <fieldset class="space-y-2 pt-1">
                                <legend class="text-xs font-semibold uppercase tracking-wider text-[var(--cc-muted)]">
                                    {{ t('practical.accessibility') }}
                                </legend>
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-[var(--cc-ink)]">
                                    <input v-model="form.wheelchairAccessible" type="checkbox" class="h-4 w-4 accent-[var(--cc-accent)]" />
                                    <span>{{ t('practical.wheelchair') }}</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-[var(--cc-ink)]">
                                    <input v-model="form.hasParking" type="checkbox" class="h-4 w-4 accent-[var(--cc-accent)]" />
                                    <span>{{ t('practical.parking') }}</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-[var(--cc-ink)]">
                                    <input v-model="form.hasAudioGuide" type="checkbox" class="h-4 w-4 accent-[var(--cc-accent)]" />
                                    <span>{{ t('practical.audioGuide') }}</span>
                                </label>
                            </fieldset>
                        </AppCard>

                        <AppCard class="space-y-4">
                            <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                                Categorías
                            </h2>

                            <div v-if="props.categories.length === 0" class="text-xs text-[var(--cc-muted)]">
                                Aún no hay categorías creadas.
                                <Link
                                    :href="tenantUrl('/admin/categorias')"
                                    class="font-medium text-[var(--cc-accent)] hover:underline"
                                >
                                    Crear categoría
                                </Link>
                            </div>

                            <fieldset v-else class="space-y-2">
                                <legend class="sr-only">Categorías del lugar</legend>
                                <label
                                    v-for="category in props.categories"
                                    :key="category.id"
                                    class="flex cursor-pointer items-center gap-2.5 rounded-[var(--cc-radius)] px-2 py-1.5 text-sm text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                                >
                                    <input
                                        v-model="form.categoryIds"
                                        type="checkbox"
                                        :value="category.id"
                                        name="categoryIds[]"
                                        class="h-4 w-4 rounded-[var(--cc-radius)] border border-[var(--cc-border)] accent-[var(--cc-accent)]"
                                    />
                                    <span>{{ category.name }}</span>
                                </label>
                            </fieldset>

                            <p
                                v-if="form.errors.categoryIds"
                                role="alert"
                                class="text-xs font-medium text-[var(--cc-danger)]"
                            >
                                {{ form.errors.categoryIds }}
                            </p>
                        </AppCard>

                        <AppCard v-if="isEditing" class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                                    Galería asociada
                                </h2>
                                <Images class="h-4 w-4 text-[var(--cc-muted)]" aria-hidden="true" />
                            </div>

                            <div
                                v-if="associatedImages.length === 0"
                                class="rounded-[var(--cc-radius)] border border-dashed border-[var(--cc-border)] p-4 text-center text-xs text-[var(--cc-muted)]"
                            >
                                Este lugar todavía no tiene imágenes asociadas.
                            </div>

                            <div v-else class="grid grid-cols-2 gap-2">
                                <div
                                    v-for="asset in associatedImages"
                                    :key="asset.id"
                                    class="aspect-square overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)]"
                                >
                                    <img
                                        :src="asset.thumbnailUrl ?? asset.url"
                                        :alt="asset.altText || props.place?.name || 'Imagen del lugar'"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    />
                                </div>
                            </div>

                            <Link
                                :href="tenantUrl('/admin/recursos')"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-xs font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                            >
                                <span>Gestionar en Recursos</span>
                                <ArrowUpRight class="h-3.5 w-3.5" aria-hidden="true" />
                            </Link>
                        </AppCard>
                    </aside>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
