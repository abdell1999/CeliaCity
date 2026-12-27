<script setup lang="ts">
import { Star } from 'lucide-vue-next';
import { computed, ref, useId } from 'vue';

export interface StarRatingProps {
    modelValue?: number;
    interactive?: boolean;
    name?: string;
    label?: string;
    size?: 'sm' | 'md';
}

const props = withDefaults(defineProps<StarRatingProps>(), {
    modelValue: 0,
    interactive: false,
    name: undefined,
    label: 'Valoración',
    size: 'md',
});

const emit = defineEmits<{
    'update:modelValue': [value: number];
}>();

const groupName = props.name ?? `rating-${useId()}`;
const hoveredValue = ref<number | null>(null);
const stars = [1, 2, 3, 4, 5] as const;

const clampedValue = computed(() => Math.min(5, Math.max(0, props.modelValue)));

const iconClass = computed(() => (props.size === 'sm' ? 'h-4 w-4' : 'h-5 w-5'));

const displayValue = computed(() =>
    props.interactive && hoveredValue.value !== null ? hoveredValue.value : clampedValue.value,
);

const readonlyAriaLabel = computed(() => {
    const rounded = Number.isInteger(clampedValue.value)
        ? clampedValue.value
        : clampedValue.value.toFixed(1);
    return `${props.label}: ${rounded} de 5 estrellas`;
});

function selectRating(value: number): void {
    emit('update:modelValue', value);
}

function isStarFilled(star: number): boolean {
    return star <= Math.round(displayValue.value);
}
</script>

<template>
    <fieldset
        v-if="props.interactive"
        class="inline-flex items-center gap-1 border-0 p-0 m-0"
        @mouseleave="hoveredValue = null"
    >
        <legend class="sr-only">{{ props.label }}</legend>
        <label
            v-for="star in stars"
            :key="star"
            class="inline-flex cursor-pointer items-center justify-center rounded-[var(--cc-radius)] p-0.5 transition-transform hover:scale-110 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-[var(--cc-accent)] has-[:focus-visible]:outline-offset-2"
            @mouseenter="hoveredValue = star"
        >
            <input
                type="radio"
                :name="groupName"
                :value="star"
                :checked="Math.round(clampedValue) === star"
                :aria-label="`${star} ${star === 1 ? 'estrella' : 'estrellas'}`"
                class="sr-only"
                @change="selectRating(star)"
            />
            <Star
                :class="iconClass"
                :style="{
                    color: isStarFilled(star) ? 'var(--cc-warning)' : 'var(--cc-border)',
                    fill: isStarFilled(star) ? 'var(--cc-warning)' : 'transparent',
                }"
                aria-hidden="true"
            />
        </label>
    </fieldset>

    <span
        v-else
        role="img"
        :aria-label="readonlyAriaLabel"
        class="inline-flex items-center gap-0.5"
    >
        <Star
            v-for="star in stars"
            :key="star"
            :class="iconClass"
            :style="{
                color: isStarFilled(star) ? 'var(--cc-warning)' : 'var(--cc-border)',
                fill: isStarFilled(star) ? 'var(--cc-warning)' : 'transparent',
            }"
            aria-hidden="true"
        />
    </span>
</template>
