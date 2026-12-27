<script setup lang="ts">
import type { PlaceStatus } from '@/types';
import { computed } from 'vue';
import AppBadge, { type BadgeVariant } from './AppBadge.vue';

export interface PlaceStatusBadgeProps {
    status: PlaceStatus;
}

const props = defineProps<PlaceStatusBadgeProps>();

const meta = computed<{ label: string; variant: BadgeVariant }>(() => {
    const map: Record<PlaceStatus, { label: string; variant: BadgeVariant }> = {
        draft: { label: 'Borrador', variant: 'warning' },
        published: { label: 'Publicado', variant: 'success' },
        archived: { label: 'Archivado', variant: 'neutral' },
    };

    return map[props.status];
});
</script>

<template>
    <AppBadge :variant="meta.variant">
        {{ meta.label }}
    </AppBadge>
</template>
