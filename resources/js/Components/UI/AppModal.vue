<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { computed, onMounted, ref, useId, watch } from 'vue';

export interface AppModalProps {
    open: boolean;
    title: string;
    maxWidth?: 'sm' | 'md' | 'lg' | 'xl';
}

const props = withDefaults(defineProps<AppModalProps>(), {
    maxWidth: 'md',
});

const emit = defineEmits<{
    close: [];
    'update:open': [value: boolean];
}>();

const dialogRef = ref<HTMLDialogElement | null>(null);
const titleId = useId();
const supportsClosedBy = ref(true);
let pointerDownOutside = false;

const maxWidthClass = computed(() => {
    const map: Record<NonNullable<AppModalProps['maxWidth']>, string> = {
        sm: 'max-w-sm',
        md: 'max-w-lg',
        lg: 'max-w-2xl',
        xl: 'max-w-4xl',
    };
    return map[props.maxWidth];
});

function syncOpenState(isOpen: boolean): void {
    const dialog = dialogRef.value;
    if (!dialog) {
        return;
    }

    if (isOpen && !dialog.open) {
        dialog.showModal();
    } else if (!isOpen && dialog.open) {
        dialog.close();
    }
}

function requestClose(): void {
    const dialog = dialogRef.value;
    if (dialog?.open) {
        dialog.close();
    } else {
        emit('update:open', false);
        emit('close');
    }
}

function handleNativeClose(): void {
    const dialog = dialogRef.value;
    if (dialog) {
        dialog.returnValue = '';
    }
    pointerDownOutside = false;
    emit('update:open', false);
    emit('close');
}

function isOutsideDialog(event: PointerEvent): boolean {
    const dialog = dialogRef.value;
    if (!dialog) {
        return false;
    }

    const rect = dialog.getBoundingClientRect();
    return (
        event.clientX < rect.left ||
        event.clientX > rect.right ||
        event.clientY < rect.top ||
        event.clientY > rect.bottom
    );
}

function handlePointerDown(event: PointerEvent): void {
    if (supportsClosedBy.value || event.target !== dialogRef.value) {
        pointerDownOutside = false;
        return;
    }

    pointerDownOutside = isOutsideDialog(event);
}

function handlePointerUp(event: PointerEvent): void {
    if (supportsClosedBy.value || !pointerDownOutside) {
        return;
    }

    pointerDownOutside = false;
    if (event.target === dialogRef.value && isOutsideDialog(event)) {
        requestClose();
    }
}

onMounted(() => {
    supportsClosedBy.value =
        typeof HTMLDialogElement !== 'undefined' && 'closedBy' in HTMLDialogElement.prototype;
    syncOpenState(props.open);
});

watch(
    () => props.open,
    (isOpen) => {
        syncOpenState(isOpen);
    },
);
</script>

<template>
    <dialog
        ref="dialogRef"
        closedby="any"
        :aria-labelledby="titleId"
        class="m-auto w-[calc(100%-2rem)] rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] p-0 text-[var(--cc-ink)] shadow-xl"
        :class="maxWidthClass"
        @close="handleNativeClose"
        @pointerdown="handlePointerDown"
        @pointerup="handlePointerUp"
    >
        <div class="flex items-start justify-between gap-4 border-b border-[var(--cc-border)] px-5 py-4">
            <h2 :id="titleId" class="text-lg font-semibold leading-snug text-[var(--cc-ink)]">
                {{ props.title }}
            </h2>
            <button
                type="button"
                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[var(--cc-radius)] text-[var(--cc-muted)] transition-colors hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)] cursor-pointer"
                aria-label="Cerrar"
                @click="requestClose"
            >
                <X class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>

        <div class="px-5 py-4">
            <slot />
        </div>

        <div
            v-if="$slots.footer"
            class="flex items-center justify-end gap-2 border-t border-[var(--cc-border)] bg-[var(--cc-surface-muted)] px-5 py-3"
        >
            <slot name="footer" />
        </div>
    </dialog>
</template>
