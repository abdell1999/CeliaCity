<script setup lang="ts">
export interface AppCardProps {
    padded?: boolean;
}

const props = withDefaults(defineProps<AppCardProps>(), {
    padded: true,
});
</script>

<template>
    <div
        class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-ink)]"
        :class="props.padded ? 'p-5 sm:p-6' : ''"
    >
        <slot />
    </div>
</template>
