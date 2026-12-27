<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';

export interface AppButtonProps {
    variant?: 'primary' | 'secondary' | 'ghost' | 'danger';
    size?: 'sm' | 'md';
    type?: 'button' | 'submit' | 'reset';
    disabled?: boolean;
    loading?: boolean;
}

const props = withDefaults(defineProps<AppButtonProps>(), {
    variant: 'primary',
    size: 'md',
    type: 'button',
    disabled: false,
    loading: false,
});

const isDisabled = computed(() => props.disabled || props.loading);

const classes = computed(() => {
    const base =
        'inline-flex items-center justify-center gap-2 font-medium whitespace-nowrap rounded-[var(--cc-radius)] border transition-colors cursor-pointer disabled:opacity-55 disabled:cursor-not-allowed';

    const sizeClasses = props.size === 'sm' ? 'px-3 py-1.5 text-sm' : 'px-4 py-2 text-sm';

    const variantClasses: Record<NonNullable<AppButtonProps['variant']>, string> = {
        primary:
            'border-transparent bg-[var(--cc-accent)] text-[var(--cc-accent-ink)] hover:bg-[var(--cc-accent-hover)]',
        secondary:
            'border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-ink)] hover:bg-[var(--cc-surface-muted)]',
        ghost: 'border-transparent bg-transparent text-[var(--cc-ink)] hover:bg-[var(--cc-surface-muted)]',
        danger: 'border-transparent bg-[var(--cc-danger)] text-[var(--cc-accent-ink)] hover:opacity-90',
    };

    return [base, sizeClasses, variantClasses[props.variant]];
});
</script>

<template>
    <button
        :type="props.type"
        :disabled="isDisabled"
        :aria-busy="props.loading ? 'true' : undefined"
        :class="classes"
    >
        <Loader2 v-if="props.loading" class="h-4 w-4 animate-spin" aria-hidden="true" />
        <slot />
    </button>
</template>
