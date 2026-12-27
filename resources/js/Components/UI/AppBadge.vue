<script setup lang="ts">
import { computed } from 'vue';

export type BadgeVariant = 'neutral' | 'accent' | 'success' | 'warning' | 'danger';

export interface AppBadgeProps {
    variant?: BadgeVariant;
}

const props = withDefaults(defineProps<AppBadgeProps>(), {
    variant: 'neutral',
});

const style = computed(() => {
    const colorMap: Record<BadgeVariant, string> = {
        neutral: 'var(--cc-muted)',
        accent: 'var(--cc-accent)',
        success: 'var(--cc-success)',
        warning: 'var(--cc-warning)',
        danger: 'var(--cc-danger)',
    };

    const color = colorMap[props.variant];

    return {
        color,
        borderColor: `color-mix(in srgb, ${color} 32%, transparent)`,
        backgroundColor: `color-mix(in srgb, ${color} 12%, transparent)`,
    };
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-[var(--cc-radius)] border px-2 py-0.5 text-xs font-medium whitespace-nowrap"
        :style="style"
    >
        <slot />
    </span>
</template>
