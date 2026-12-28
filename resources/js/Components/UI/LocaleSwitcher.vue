<script setup lang="ts">
import { useLocale } from 'locale-flow/vue';
import { Globe } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';

const { preference, options, systemValue, setLocale } = useLocale();
const { t } = useI18n();

function onChange(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    void setLocale(value);
}
</script>

<template>
    <div class="relative inline-flex items-center">
        <Globe class="pointer-events-none absolute left-2.5 h-3.5 w-3.5 text-[var(--cc-muted)]" aria-hidden="true" />
        <select
            :value="preference"
            :aria-label="t('nav.language')"
            class="h-9 cursor-pointer appearance-none rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] ps-8 pe-3 text-xs font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
            @change="onChange"
        >
            <option :value="systemValue">{{ t('nav.systemLanguage') }}</option>
            <option v-for="option in options" :key="option.code" :value="option.code">
                {{ option.name }}
            </option>
        </select>
    </div>
</template>
