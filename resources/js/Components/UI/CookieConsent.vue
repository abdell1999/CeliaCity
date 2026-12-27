<script setup lang="ts">
import AppButton from '@/Components/UI/AppButton.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import { useCookieConsent } from '@/composables/useCookieConsent';
import { Link } from '@inertiajs/vue3';
import { Cookie } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const {
    hasDecided,
    allowsExternalMaps,
    settingsOpen,
    acceptAll,
    acceptNecessary,
    setExternalMaps,
    openSettings,
    closeSettings,
} = useCookieConsent();

const draftExternalMaps = ref(false);

watch(settingsOpen, (isOpen) => {
    if (isOpen) {
        draftExternalMaps.value = allowsExternalMaps.value;
    }
});

function handleModalUpdate(isOpen: boolean): void {
    if (!isOpen) {
        closeSettings();
    }
}

function savePreferences(): void {
    setExternalMaps(draftExternalMaps.value);
}
</script>

<template>
    <div
        v-if="!hasDecided"
        role="region"
        :aria-label="t('legal.bannerTitle')"
        class="fixed inset-x-0 bottom-0 z-50 border-t border-[var(--cc-border)] bg-[var(--cc-surface)]/98 shadow-lg backdrop-blur-sm"
    >
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-start gap-3">
                <Cookie class="mt-0.5 h-5 w-5 shrink-0 text-[var(--cc-accent)]" aria-hidden="true" />
                <div class="space-y-1 text-sm">
                    <p class="font-semibold text-[var(--cc-ink)]">
                        {{ t('legal.bannerTitle') }}
                    </p>
                    <p class="max-w-3xl text-[var(--cc-muted)]">
                        {{ t('legal.bannerBody') }}
                        <Link
                            href="/legal/cookies"
                            class="font-medium text-[var(--cc-accent)] underline underline-offset-4 hover:text-[var(--cc-accent-hover)]"
                        >
                            {{ t('legal.cookiesLink') }}
                        </Link>
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <AppButton variant="ghost" size="sm" @click="openSettings">
                    {{ t('legal.configure') }}
                </AppButton>
                <AppButton variant="secondary" size="sm" @click="acceptNecessary">
                    {{ t('legal.rejectOptional') }}
                </AppButton>
                <AppButton variant="secondary" size="sm" @click="acceptAll">
                    {{ t('legal.acceptAll') }}
                </AppButton>
            </div>
        </div>
    </div>

    <AppModal
        :open="settingsOpen"
        :title="t('legal.modalTitle')"
        max-width="lg"
        @update:open="handleModalUpdate"
    >
        <div class="space-y-4 text-sm">
            <p class="text-[var(--cc-muted)]">
                {{ t('legal.modalIntro') }}
            </p>

            <div class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] p-4">
                <label class="flex items-start justify-between gap-4">
                    <span class="space-y-1">
                        <span class="block font-semibold text-[var(--cc-ink)]">
                            {{ t('legal.catNecessaryTitle') }}
                        </span>
                        <span class="block text-[var(--cc-muted)]">
                            {{ t('legal.catNecessaryBody') }}
                        </span>
                    </span>
                    <input
                        type="checkbox"
                        checked
                        disabled
                        class="mt-1 h-4 w-4 shrink-0 rounded accent-[var(--cc-accent)]"
                        :aria-label="t('legal.catNecessaryTitle')"
                    />
                </label>
                <p class="mt-2 font-mono text-xs text-[var(--cc-muted)]">
                    {{ t('legal.alwaysOn') }}
                </p>
            </div>

            <div class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] p-4">
                <label class="flex cursor-pointer items-start justify-between gap-4">
                    <span class="space-y-1">
                        <span class="block font-semibold text-[var(--cc-ink)]">
                            {{ t('legal.catMapsTitle') }}
                        </span>
                        <span class="block text-[var(--cc-muted)]">
                            {{ t('legal.catMapsBody') }}
                        </span>
                    </span>
                    <input
                        v-model="draftExternalMaps"
                        type="checkbox"
                        class="mt-1 h-4 w-4 shrink-0 cursor-pointer rounded accent-[var(--cc-accent)]"
                    />
                </label>
            </div>
        </div>

        <template #footer>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <AppButton variant="secondary" size="sm" @click="acceptNecessary">
                    {{ t('legal.rejectOptional') }}
                </AppButton>
                <AppButton variant="secondary" size="sm" @click="acceptAll">
                    {{ t('legal.acceptAll') }}
                </AppButton>
                <AppButton variant="primary" size="sm" @click="savePreferences">
                    {{ t('legal.savePreferences') }}
                </AppButton>
            </div>
        </template>
    </AppModal>
</template>
