<script setup lang="ts">
import { useTheme } from '@/composables/useTheme';
import { Moon, Sun } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { preference, resolvedScheme, toggleScheme } = useTheme();
const { t } = useI18n();

const label = computed(() => {
    const nextAction = resolvedScheme.value === 'dark' ? t('theme.toLight') : t('theme.toDark');
    const currentMode = preference.value === 'system' ? t('theme.systemSuffix') : '';
    return `${nextAction}${currentMode}`;
});
</script>

<template>
    <button
        type="button"
        class="inline-flex h-9 w-9 items-center justify-center rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)] cursor-pointer"
        :aria-label="label"
        :title="label"
        :aria-pressed="resolvedScheme === 'dark'"
        @click="toggleScheme"
    >
        <Sun v-if="resolvedScheme === 'dark'" class="h-4 w-4" aria-hidden="true" />
        <Moon v-else class="h-4 w-4" aria-hidden="true" />
    </button>
</template>
