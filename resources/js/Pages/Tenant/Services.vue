<script setup lang="ts">
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { SharedPageProps } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { Clock, MapPin, Phone } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

interface ServiceItem {
    id: string;
    name: string;
    category: 'emergency' | 'health' | 'municipal' | 'culture' | 'transport';
    phone: string | null;
    address: string | null;
    hours: string | null;
}

const props = defineProps<{ services: ServiceItem[] }>();
const { t } = useI18n();
const page = usePage<SharedPageProps>();
const tenantName = computed(() => page.props.tenant?.name ?? 'CeliaCity');

function telHref(phone: string): string {
    return `tel:${phone.replace(/[^\d+]/g, '')}`;
}
function catTone(cat: string): 'danger' | 'warning' | 'neutral' {
    if (cat === 'emergency') return 'danger';
    if (cat === 'health') return 'warning';
    return 'neutral';
}
</script>

<template>
    <Head :title="`${t('services.title')} · ${tenantName}`" />
    <TenantLayout>
        <div class="space-y-6">
            <header class="space-y-2 border-b border-[var(--cc-border)] pb-5">
                <p class="font-mono text-xs uppercase tracking-wider text-[var(--cc-muted)]">{{ tenantName }}</p>
                <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">{{ t('services.title') }}</h1>
                <p class="text-sm text-[var(--cc-muted)]">{{ t('services.subtitle') }}</p>
            </header>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <AppCard v-for="srv in props.services" :key="srv.id" class="flex flex-col justify-between gap-3">
                    <div class="space-y-2">
                        <AppBadge :tone="catTone(srv.category)">{{ t(`services.categories.${srv.category}`) }}</AppBadge>
                        <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">{{ srv.name }}</h2>
                        <p v-if="srv.address" class="flex items-start gap-1.5 text-xs text-[var(--cc-muted)]">
                            <MapPin class="mt-0.5 h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ srv.address }}</span>
                        </p>
                        <p v-if="srv.hours" class="flex items-start gap-1.5 text-xs text-[var(--cc-muted)]">
                            <Clock class="mt-0.5 h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ srv.hours }}</span>
                        </p>
                    </div>
                    <a
                        v-if="srv.phone"
                        :href="telHref(srv.phone)"
                        class="inline-flex items-center justify-center gap-2 rounded-[var(--cc-radius)] bg-[var(--cc-accent)] px-3 py-2 font-mono text-sm font-semibold text-[var(--cc-accent-ink)] hover:bg-[var(--cc-accent-hover)]"
                    >
                        <Phone class="h-4 w-4" aria-hidden="true" />
                        <span>{{ srv.phone }}</span>
                    </a>
                </AppCard>
            </div>
        </div>
    </TenantLayout>
</template>
