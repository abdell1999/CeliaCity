<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import LeafletMap from '@/Components/Map/LeafletMap.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import { applyDocumentTheme } from '@/composables/useTheme';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { ContentLocale, PlaceSummary, Tenant, ThemeKey } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Save } from 'lucide-vue-next';

const props = defineProps<{
    tenant: Omit<Tenant, 'slug'> & { slug: string };
    themes: ThemeKey[];
    places: PlaceSummary[];
}>();

const { tenantUrl } = useTenantUrl();

const themeMeta: Record<ThemeKey, { label: string; description: string }> = {
    editorial: {
        label: 'Editorial',
        description: 'Sobrio, tipográfico y de alto contraste (estilo abdell.dev).',
    },
    patrimonio: {
        label: 'Patrimonio',
        description: 'Tonos cálidos, títulos serif y enfoque histórico.',
    },
    atlas: {
        label: 'Atlas',
        description: 'Cartográfico y mineral, ideal para rutas y mapas.',
    },
};

const form = useForm({
    name: props.tenant.name,
    tagline: props.tenant.tagline ?? '',
    theme: props.tenant.theme,
    shortDescription: props.tenant.settings.shortDescription,
    longDescription: props.tenant.settings.longDescription,
    history: props.tenant.settings.history,
    contactEmail: props.tenant.settings.contactEmail,
    mapCenterLat: props.tenant.settings.mapCenterLat,
    mapCenterLng: props.tenant.settings.mapCenterLng,
    mapZoom: props.tenant.settings.mapZoom,
    commentModeration: props.tenant.settings.commentModeration,
    seoTitle: props.tenant.settings.seoTitle ?? '',
    seoDescription: props.tenant.settings.seoDescription ?? '',
    ownerName: props.tenant.settings.ownerName ?? '',
    featuredPlaceIds: [...props.tenant.settings.featuredPlaceIds],
    defaultLocale: props.tenant.settings.defaultLocale ?? 'es',
    enabledLocales: [...(props.tenant.settings.enabledLocales ?? ['es', 'en', 'ar'])] as ContentLocale[],
});

const localeOptions: Array<{ code: ContentLocale; label: string }> = [
    { code: 'es', label: 'Español (es)' },
    { code: 'en', label: 'English (en)' },
    { code: 'ar', label: 'العربية (ar)' },
];

function toggleEnabledLocale(code: ContentLocale): void {
    if (code === form.defaultLocale) {
        return;
    }
    if (form.enabledLocales.includes(code)) {
        form.enabledLocales = form.enabledLocales.filter((item) => item !== code);
    } else {
        form.enabledLocales = [...form.enabledLocales, code];
    }
}

function handleDefaultLocaleChange(): void {
    if (!form.enabledLocales.includes(form.defaultLocale)) {
        form.enabledLocales = [form.defaultLocale, ...form.enabledLocales];
    }
}

function previewTheme(theme: ThemeKey): void {
    form.theme = theme;
    applyDocumentTheme(theme);
}

function onMapPick(coords: { lat: number; lng: number }): void {
    form.mapCenterLat = coords.lat;
    form.mapCenterLng = coords.lng;
}

function submit(): void {
    form.put(tenantUrl('/admin/ajustes'), { preserveScroll: true });
}
const { t } = useI18n();
</script>

<template>
    <Head title="Ajustes · Admin" />

    <AdminLayout>
        <form class="space-y-6" @submit.prevent="submit">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ t('adminPages.settingsTitle') }}</h1>
                    <p class="mt-1 text-sm text-[var(--cc-muted)]">
                        Configura la identidad visual, el centro del mapa, la moderación y los metadatos SEO.
                    </p>
                </div>

                <AppButton type="submit" variant="primary" :loading="form.processing">
                    <Save class="size-4" aria-hidden="true" />
                    {{ t('adminPages.saveSettings') }}
                </AppButton>
            </div>

            <AppCard>
                <h2 class="text-base font-semibold">{{ t('adminPages.visualTheme') }}</h2>
                <fieldset class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                    <legend class="sr-only">Selecciona el tema visual</legend>
                    <label
                        v-for="theme in themes"
                        :key="theme"
                        class="cursor-pointer rounded-[var(--cc-radius)] border p-4 transition-colors"
                        :class="
                            form.theme === theme
                                ? 'border-[var(--cc-accent)] bg-[var(--cc-surface-muted)]'
                                : 'border-[var(--cc-border)] bg-[var(--cc-surface)] hover:bg-[var(--cc-surface-muted)]/60'
                        "
                    >
                        <input
                            type="radio"
                            name="theme"
                            :value="theme"
                            :checked="form.theme === theme"
                            class="sr-only"
                            @change="previewTheme(theme)"
                        >
                        <span class="block text-sm font-semibold">{{ themeMeta[theme].label }}</span>
                        <span class="mt-1 block text-xs text-[var(--cc-muted)]">{{ themeMeta[theme].description }}</span>
                    </label>
                </fieldset>
            </AppCard>

            <AppCard class="space-y-4">
                <h2 class="text-base font-semibold">Identidad y contenidos</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="s-name" class="block text-sm font-medium">Nombre</label>
                        <input id="s-name" v-model="form.name" type="text" required maxlength="120" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="s-email" class="block text-sm font-medium">Email de contacto (recibe formularios)</label>
                        <input id="s-email" v-model="form.contactEmail" type="email" required maxlength="255" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label for="s-tagline" class="block text-sm font-medium">Subtítulo / lema</label>
                    <input id="s-tagline" v-model="form.tagline" type="text" maxlength="255" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="s-short" class="block text-sm font-medium">Descripción corta</label>
                    <textarea id="s-short" v-model="form.shortDescription" rows="2" maxlength="500" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm" />
                </div>

                <div>
                    <label for="s-long" class="block text-sm font-medium">Descripción extensa</label>
                    <textarea id="s-long" v-model="form.longDescription" rows="4" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm" />
                </div>

                <div>
                    <label for="s-history" class="block text-sm font-medium">Historia</label>
                    <textarea id="s-history" v-model="form.history" rows="4" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm" />
                </div>
            </AppCard>

            <AppCard class="space-y-4">
                <h2 class="text-base font-semibold">{{ t('adminPages.languagesTitle') }}</h2>
                <p class="text-sm text-[var(--cc-muted)]">
                    {{ t('adminPages.languagesHint') }}
                </p>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="s-default-locale" class="block text-sm font-medium">{{ t('adminPages.defaultLocale') }}</label>
                        <select
                            id="s-default-locale"
                            v-model="form.defaultLocale"
                            class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm"
                            @change="handleDefaultLocaleChange"
                        >
                            <option v-for="loc in localeOptions" :key="loc.code" :value="loc.code">
                                {{ loc.label }}
                            </option>
                        </select>
                    </div>
                    <fieldset>
                        <legend class="text-sm font-medium">{{ t('adminPages.enabledLocales') }}</legend>
                        <div class="mt-2 flex flex-wrap gap-3">
                            <label
                                v-for="loc in localeOptions"
                                :key="loc.code"
                                class="flex items-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] px-3 py-1.5 text-sm"
                                :class="loc.code === form.defaultLocale ? 'bg-[var(--cc-surface-muted)] opacity-80' : 'cursor-pointer'"
                            >
                                <input
                                    type="checkbox"
                                    :checked="form.enabledLocales.includes(loc.code)"
                                    :disabled="loc.code === form.defaultLocale"
                                    class="size-4 accent-[var(--cc-accent)]"
                                    @change="toggleEnabledLocale(loc.code)"
                                >
                                <span>{{ loc.label }}</span>
                            </label>
                        </div>
                    </fieldset>
                </div>
            </AppCard>

            <AppCard class="space-y-4">
                <h2 class="text-base font-semibold">{{ t('adminPages.mapCenter') }}</h2>
                <LeafletMap
                    :center="[form.mapCenterLat, form.mapCenterLng]"
                    :zoom="form.mapZoom"
                    picker
                    height-class="h-[320px]"
                    aria-label="Seleccionar centro del mapa del municipio"
                    @update:position="onMapPick"
                />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="s-lat" class="block text-sm font-medium">{{ t('adminPages.latitude') }}</label>
                        <input id="s-lat" v-model.number="form.mapCenterLat" type="number" step="any" min="-90" max="90" required class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm">
                    </div>
                    <div>
                        <label for="s-lng" class="block text-sm font-medium">{{ t('adminPages.longitude') }}</label>
                        <input id="s-lng" v-model.number="form.mapCenterLng" type="number" step="any" min="-180" max="180" required class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm">
                    </div>
                    <div>
                        <label for="s-zoom" class="block text-sm font-medium">Zoom (1–20)</label>
                        <input id="s-zoom" v-model.number="form.mapZoom" type="number" min="1" max="20" required class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm">
                    </div>
                </div>
            </AppCard>

            <AppCard class="space-y-4">
                <h2 class="text-base font-semibold">{{ t('adminPages.moderationAndSeo') }}</h2>
                <label class="flex items-center gap-3 text-sm">
                    <input v-model="form.commentModeration" type="checkbox" class="size-4 accent-[var(--cc-accent)]">
                    <span>Requerir aprobación antes de publicar nuevos comentarios</span>
                </label>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="s-seo-title" class="block text-sm font-medium">Título SEO</label>
                        <input id="s-seo-title" v-model="form.seoTitle" type="text" maxlength="255" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="s-owner" class="block text-sm font-medium">Entidad / responsable</label>
                        <input id="s-owner" v-model="form.ownerName" type="text" maxlength="180" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label for="s-seo-desc" class="block text-sm font-medium">Meta descripción SEO</label>
                    <textarea id="s-seo-desc" v-model="form.seoDescription" rows="2" maxlength="500" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm" />
                </div>

                <fieldset v-if="places.length > 0">
                    <legend class="text-sm font-medium">{{ t('adminPages.featuredPlaces') }}</legend>
                    <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        <label v-for="place in places" :key="place.id" class="flex items-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] px-3 py-2 text-sm">
                            <input v-model="form.featuredPlaceIds" type="checkbox" :value="place.id" class="size-4 accent-[var(--cc-accent)]">
                            <span class="truncate">{{ place.name }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.featuredPlaceIds" role="alert" class="mt-1 text-xs text-[var(--cc-danger)]">
                        {{ form.errors.featuredPlaceIds }}
                    </p>
                </fieldset>
            </AppCard>
        </form>
    </AdminLayout>
</template>
