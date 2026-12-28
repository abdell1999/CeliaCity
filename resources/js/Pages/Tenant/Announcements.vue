<script setup lang="ts">
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { SharedPageProps } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { Megaphone, Pin } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

interface AnnouncementItem {
    id: string;
    title: string;
    body: string;
    severity: 'info' | 'warning' | 'urgent';
    isPinned: boolean;
    expiresAt: string | null;
    createdAt: string;
}

const props = defineProps<{ announcements: AnnouncementItem[] }>();
const { t } = useI18n();
const page = usePage<SharedPageProps>();
const tenantName = computed(() => page.props.tenant?.name ?? 'CeliaCity');

function severityTone(sev: string): 'neutral' | 'warning' | 'danger' {
    if (sev === 'urgent') return 'danger';
    if (sev === 'warning') return 'warning';
    return 'neutral';
}
</script>

<template>
    <Head :title="`${t('civic.announcementsTitle')} · ${tenantName}`" />
    <TenantLayout>
        <div class="mx-auto max-w-4xl space-y-6">
            <header class="space-y-2 border-b border-[var(--cc-border)] pb-5">
                <p class="font-mono text-xs uppercase tracking-wider text-[var(--cc-muted)]">{{ tenantName }}</p>
                <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                    {{ t('civic.announcementsTitle') }}
                </h1>
                <p class="text-sm text-[var(--cc-muted)]">{{ t('civic.announcementsSubtitle') }}</p>
            </header>

            <AppCard v-if="props.announcements.length === 0" class="py-12 text-center">
                <Megaphone class="mx-auto mb-3 h-8 w-8 text-[var(--cc-muted)]" aria-hidden="true" />
                <p class="text-sm text-[var(--cc-muted)]">{{ t('civic.announcementsEmpty') }}</p>
            </AppCard>

            <div v-else class="space-y-4">
                <AppCard v-for="item in props.announcements" :key="item.id" class="space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <AppBadge :tone="severityTone(item.severity)">
                            {{ t(`civic.severity.${item.severity}`) }}
                        </AppBadge>
                        <AppBadge v-if="item.isPinned" tone="neutral" class="inline-flex items-center gap-1">
                            <Pin class="h-3 w-3" aria-hidden="true" />
                            <span>{{ t('civic.pinned') }}</span>
                        </AppBadge>
                    </div>
                    <h2 class="font-display text-xl font-semibold text-[var(--cc-ink)]">{{ item.title }}</h2>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--cc-muted)]">{{ item.body }}</p>
                </AppCard>
            </div>
        </div>
    </TenantLayout>
</template>
