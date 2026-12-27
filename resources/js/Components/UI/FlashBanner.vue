<script setup lang="ts">
import type { SharedPageProps } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const page = usePage<SharedPageProps>();

const dismissedSuccess = ref<string | null>(null);
const dismissedError = ref<string | null>(null);

watch(
    () => page.props.flash?.success,
    () => {
        dismissedSuccess.value = null;
    },
);

watch(
    () => page.props.flash?.error,
    () => {
        dismissedError.value = null;
    },
);

function dismissSuccess(): void {
    dismissedSuccess.value = page.props.flash?.success ?? null;
}

function dismissError(): void {
    dismissedError.value = page.props.flash?.error ?? null;
}
</script>

<template>
    <div
        v-if="
            (page.props.flash?.success && page.props.flash.success !== dismissedSuccess) ||
            (page.props.flash?.error && page.props.flash.error !== dismissedError)
        "
        class="space-y-2"
    >
        <div
            v-if="page.props.flash?.success && page.props.flash.success !== dismissedSuccess"
            role="status"
            aria-live="polite"
            class="flex items-start gap-3 rounded-[var(--cc-radius)] border px-4 py-3 text-sm"
            :style="{
                borderColor: 'color-mix(in srgb, var(--cc-success) 35%, transparent)',
                backgroundColor: 'color-mix(in srgb, var(--cc-success) 10%, var(--cc-surface))',
                color: 'var(--cc-ink)',
            }"
        >
            <CheckCircle2
                class="mt-0.5 h-4 w-4 shrink-0"
                :style="{ color: 'var(--cc-success)' }"
                aria-hidden="true"
            />
            <p class="flex-1">{{ page.props.flash.success }}</p>
            <button
                type="button"
                class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-[var(--cc-radius)] text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)] cursor-pointer"
                aria-label="Cerrar notificación"
                @click="dismissSuccess"
            >
                <X class="h-3.5 w-3.5" aria-hidden="true" />
            </button>
        </div>

        <div
            v-if="page.props.flash?.error && page.props.flash.error !== dismissedError"
            role="alert"
            aria-live="assertive"
            class="flex items-start gap-3 rounded-[var(--cc-radius)] border px-4 py-3 text-sm"
            :style="{
                borderColor: 'color-mix(in srgb, var(--cc-danger) 35%, transparent)',
                backgroundColor: 'color-mix(in srgb, var(--cc-danger) 10%, var(--cc-surface))',
                color: 'var(--cc-ink)',
            }"
        >
            <AlertCircle
                class="mt-0.5 h-4 w-4 shrink-0"
                :style="{ color: 'var(--cc-danger)' }"
                aria-hidden="true"
            />
            <p class="flex-1">{{ page.props.flash.error }}</p>
            <button
                type="button"
                class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-[var(--cc-radius)] text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)] cursor-pointer"
                aria-label="Cerrar alerta"
                @click="dismissError"
            >
                <X class="h-3.5 w-3.5" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>
