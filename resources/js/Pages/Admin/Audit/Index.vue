<script setup lang="ts">
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { History } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

interface AuditEntry {
    id: string;
    action: string;
    subjectType: string;
    subjectId: string | null;
    subjectLabel: string;
    actorName: string | null;
    metadata: Record<string, unknown>;
    createdAt: string;
}

const props = defineProps<{
    entries: AuditEntry[];
    activeType: string | null;
}>();

const { t } = useI18n();
const { tenantUrl } = useTenantUrl();

const filters = computed(() => [
    { key: null, label: t('audit.filterAll'), href: tenantUrl('/admin/actividad') },
    { key: 'place', label: t('admin.places'), href: tenantUrl('/admin/actividad?type=place') },
    { key: 'category', label: t('admin.categories'), href: tenantUrl('/admin/actividad?type=category') },
    { key: 'itinerary', label: t('admin.routes'), href: tenantUrl('/admin/actividad?type=itinerary') },
    { key: 'media', label: t('admin.media'), href: tenantUrl('/admin/actividad?type=media') },
    { key: 'comment', label: t('admin.comments'), href: tenantUrl('/admin/actividad?type=comment') },
    { key: 'member', label: t('admin.members'), href: tenantUrl('/admin/actividad?type=member') },
    { key: 'settings', label: t('admin.settings'), href: tenantUrl('/admin/actividad?type=settings') },
]);

function actionTone(action: string): 'success' | 'warning' | 'danger' | 'neutral' {
    if (action.endsWith('.created')) return 'success';
    if (action.endsWith('.deleted')) return 'danger';
    if (action.endsWith('.status_changed')) return 'warning';
    return 'neutral';
}

function formatMeta(meta: Record<string, unknown>): string {
    const parts: string[] = [];
    for (const [k, v] of Object.entries(meta)) {
        if (Array.isArray(v) && v.length > 0) {
            parts.push(`${k}: ${v.join(', ')}`);
        } else if (typeof v === 'string' || typeof v === 'number' || typeof v === 'boolean') {
            parts.push(`${k}: ${String(v)}`);
        }
    }
    return parts.join(' · ');
}
</script>

<template>
    <Head :title="`${t('admin.audit')} · Admin`" />

    <AdminLayout>
        <div class="space-y-6">
            <header class="space-y-1">
                <h1 class="text-2xl font-bold tracking-tight">{{ t('audit.title') }}</h1>
                <p class="text-sm text-[var(--cc-muted)]">{{ t('audit.subtitle') }}</p>
            </header>

            <nav class="flex flex-wrap gap-2" :aria-label="t('audit.title')">
                <Link
                    v-for="f in filters"
                    :key="f.key ?? 'all'"
                    :href="f.href"
                    class="rounded-[var(--cc-radius)] border px-3 py-1.5 text-xs font-medium transition-colors"
                    :class="
                        props.activeType === f.key
                            ? 'border-[var(--cc-accent)] bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                            : 'border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                    "
                >
                    {{ f.label }}
                </Link>
            </nav>

            <AppCard :padded="false">
                <div v-if="props.entries.length === 0" class="p-8 text-center">
                    <History class="mx-auto mb-2 h-7 w-7 text-[var(--cc-muted)]" aria-hidden="true" />
                    <p class="text-sm text-[var(--cc-muted)]">{{ t('audit.empty') }}</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-start text-sm">
                        <thead class="border-b border-[var(--cc-border)] bg-[var(--cc-surface-muted)] text-xs font-semibold uppercase tracking-wider text-[var(--cc-muted)]">
                            <tr>
                                <th class="px-4 py-3 text-start">{{ t('audit.colDate') }}</th>
                                <th class="px-4 py-3 text-start">{{ t('audit.colActor') }}</th>
                                <th class="px-4 py-3 text-start">{{ t('audit.colAction') }}</th>
                                <th class="px-4 py-3 text-start">{{ t('audit.colSubject') }}</th>
                                <th class="px-4 py-3 text-start">{{ t('audit.colDetails') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cc-border)]">
                            <tr v-for="entry in props.entries" :key="entry.id">
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-[var(--cc-muted)]">
                                    {{ entry.createdAt }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs font-medium">
                                    {{ entry.actorName ?? t('audit.system') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <AppBadge :tone="actionTone(entry.action)" class="font-mono text-xs">
                                        {{ entry.action }}
                                    </AppBadge>
                                </td>
                                <td class="px-4 py-3 text-xs font-medium">
                                    {{ entry.subjectLabel }}
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-[var(--cc-muted)]">
                                    {{ formatMeta(entry.metadata) || '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </AppCard>
        </div>
    </AdminLayout>
</template>
