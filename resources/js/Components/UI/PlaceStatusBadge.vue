<script setup lang="ts">
import type { PlaceStatus } from '@/types';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppBadge, { type BadgeVariant } from './AppBadge.vue';

export interface PlaceStatusBadgeProps {
    status: PlaceStatus;
}

const props = defineProps<PlaceStatusBadgeProps>();
const { t } = useI18n();

const meta = computed<{ label: string; variant: BadgeVariant }>(() => {
    const map: Record<PlaceStatus, { label: string; variant: BadgeVariant }> = {
        draft: { label: t('status.draft'), variant: 'warning' },
        published: { label: t('status.published'), variant: 'success' },
        archived: { label: t('status.archived'), variant: 'neutral' },
    };

    return map[props.status];
});
</script>

<template>
    <AppBadge :variant="meta.variant">
        {{ meta.label }}
    </AppBadge>
</template>
