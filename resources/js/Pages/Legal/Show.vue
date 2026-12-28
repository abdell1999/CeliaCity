<script setup lang="ts">
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import { useCookieConsent } from '@/composables/useCookieConsent';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Cookie, FileText, Info, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

export type LegalDocument = 'notice' | 'privacy' | 'cookies';

const props = withDefaults(
    defineProps<{
        document: LegalDocument;
        photoCredits?: Array<{ tenant: string; credit: string }>;
    }>(),
    {
        photoCredits: () => [],
    },
);

const { t } = useI18n();
const { openSettings } = useCookieConsent();

const tabs = computed(() => [
    { key: 'notice' as const, href: '/legal/aviso-legal', label: t('legal.noticeTitle') },
    { key: 'privacy' as const, href: '/legal/privacidad', label: t('legal.privacyTitle') },
    { key: 'cookies' as const, href: '/legal/cookies', label: t('legal.cookiesTitle') },
]);

const pageTitle = computed(() => {
    if (props.document === 'privacy') return t('legal.privacyTitle');
    if (props.document === 'cookies') return t('legal.cookiesTitle');
    return t('legal.noticeTitle');
});

const storageInventory = computed(() => [
    {
        name: 'celiacity_session',
        type: t('legal.storageCookieHttpOnly'),
        purpose: t('legal.invSession'),
        duration: t('legal.durSession'),
        category: t('legal.catTechnicalBadge'),
    },
    {
        name: 'XSRF-TOKEN',
        type: t('legal.storageCookie'),
        purpose: t('legal.invXsrf'),
        duration: t('legal.durSession'),
        category: t('legal.catTechnicalBadge'),
    },
    {
        name: 'cc_locale',
        type: t('legal.storageCookie'),
        purpose: t('legal.invLocale'),
        duration: t('legal.durYear'),
        category: t('legal.catTechnicalBadge'),
    },
    {
        name: 'cc_consent',
        type: t('legal.storageCookie'),
        purpose: t('legal.invConsent'),
        duration: t('legal.durYear'),
        category: t('legal.catTechnicalBadge'),
    },
    {
        name: 'color-scheme',
        type: 'localStorage',
        purpose: t('legal.invTheme'),
        duration: t('legal.durPersistent'),
        category: t('legal.catTechnicalBadge'),
    },
]);
</script>

<template>
    <Head :title="`${pageTitle} · CeliaCity`" />

    <PlatformLayout>
        <article class="mx-auto max-w-4xl space-y-6">
            <header class="space-y-3">
                <p class="font-mono text-xs uppercase tracking-wider text-[var(--cc-muted)]">
                    {{ t('legal.eyebrow') }}
                </p>
                <h1 class="font-display text-3xl font-semibold tracking-tight text-[var(--cc-ink)]">
                    {{ pageTitle }}
                </h1>
                <p class="text-sm text-[var(--cc-muted)]">
                    {{ t('legal.lastUpdated') }}
                </p>
            </header>

            <nav
                :aria-label="t('legal.navLabel')"
                class="flex flex-wrap gap-2 border-b border-[var(--cc-border)] pb-3"
            >
                <Link
                    v-for="tab in tabs"
                    :key="tab.key"
                    :href="tab.href"
                    :aria-current="props.document === tab.key ? 'page' : undefined"
                    class="rounded-[var(--cc-radius)] border px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="
                        props.document === tab.key
                            ? 'border-[var(--cc-accent)] bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                            : 'border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                    "
                >
                    {{ tab.label }}
                </Link>
            </nav>

            <aside
                class="flex items-start gap-3 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] p-4 text-sm text-[var(--cc-muted)]"
                role="note"
            >
                <Info class="mt-0.5 h-4 w-4 shrink-0 text-[var(--cc-accent)]" aria-hidden="true" />
                <p>{{ t('legal.templateDisclaimer') }}</p>
            </aside>

            <AppCard v-if="props.document === 'notice'">
                <div class="space-y-5 text-sm leading-relaxed text-[var(--cc-ink)]">
                    <section class="space-y-2">
                        <h2 class="flex items-center gap-2 text-lg font-semibold">
                            <FileText class="h-4 w-4 text-[var(--cc-accent)]" aria-hidden="true" />
                            <span>{{ t('legal.noticeOwnerTitle') }}</span>
                        </h2>
                        <p class="text-[var(--cc-muted)]">{{ t('legal.noticeOwnerBody') }}</p>
                    </section>
                    <section class="space-y-2">
                        <h2 class="text-lg font-semibold">{{ t('legal.noticeTermsTitle') }}</h2>
                        <p class="text-[var(--cc-muted)]">{{ t('legal.noticeTermsBody') }}</p>
                    </section>
                    <section class="space-y-2">
                        <h2 class="text-lg font-semibold">{{ t('legal.noticeIpTitle') }}</h2>
                        <p class="text-[var(--cc-muted)]">{{ t('legal.noticeIpBody') }}</p>
                    </section>
                    <section class="space-y-2">
                        <h2 class="text-lg font-semibold">{{ t('legal.noticeLawTitle') }}</h2>
                        <p class="text-[var(--cc-muted)]">{{ t('legal.noticeLawBody') }}</p>
                    </section>
                    <section v-if="props.photoCredits.length > 0" class="space-y-2 border-t border-[var(--cc-border)] pt-4">
                        <h2 class="text-lg font-semibold">{{ t('legal.photoCreditsTitle') }}</h2>
                        <ul class="space-y-1.5 text-xs text-[var(--cc-muted)]">
                            <li v-for="(item, idx) in props.photoCredits" :key="idx">
                                <strong class="text-[var(--cc-ink)]">{{ item.tenant }}:</strong> {{ item.credit }}
                            </li>
                        </ul>
                    </section>
                </div>
            </AppCard>

            <AppCard v-else-if="props.document === 'privacy'">
                <div class="space-y-5 text-sm leading-relaxed text-[var(--cc-ink)]">
                    <section class="space-y-2">
                        <h2 class="flex items-center gap-2 text-lg font-semibold">
                            <ShieldCheck class="h-4 w-4 text-[var(--cc-accent)]" aria-hidden="true" />
                            <span>{{ t('legal.privacyControllerTitle') }}</span>
                        </h2>
                        <p class="text-[var(--cc-muted)]">{{ t('legal.privacyControllerBody') }}</p>
                    </section>
                    <section class="space-y-2">
                        <h2 class="text-lg font-semibold">{{ t('legal.privacyDataTitle') }}</h2>
                        <ul class="list-disc space-y-1 ps-5 text-[var(--cc-muted)]">
                            <li>{{ t('legal.privacyDataAccount') }}</li>
                            <li>{{ t('legal.privacyDataComments') }}</li>
                            <li>{{ t('legal.privacyDataContact') }}</li>
                            <li>{{ t('legal.privacyDataLogs') }}</li>
                        </ul>
                    </section>
                    <section class="space-y-2">
                        <h2 class="text-lg font-semibold">{{ t('legal.privacyLegalBasisTitle') }}</h2>
                        <p class="text-[var(--cc-muted)]">{{ t('legal.privacyLegalBasisBody') }}</p>
                    </section>
                    <section class="space-y-2">
                        <h2 class="text-lg font-semibold">{{ t('legal.privacyRetentionTitle') }}</h2>
                        <p class="text-[var(--cc-muted)]">{{ t('legal.privacyRetentionBody') }}</p>
                    </section>
                    <section class="space-y-2">
                        <h2 class="text-lg font-semibold">{{ t('legal.privacyRightsTitle') }}</h2>
                        <p class="text-[var(--cc-muted)]">
                            {{ t('legal.privacyRightsBody') }}
                            <Link
                                href="/perfil"
                                class="font-medium text-[var(--cc-accent)] underline underline-offset-4 hover:text-[var(--cc-accent-hover)]"
                            >
                                {{ t('nav.profile') }}
                            </Link>
                        </p>
                    </section>
                </div>
            </AppCard>

            <AppCard v-else>
                <div class="space-y-6 text-sm leading-relaxed text-[var(--cc-ink)]">
                    <section class="space-y-2">
                        <h2 class="flex items-center gap-2 text-lg font-semibold">
                            <Cookie class="h-4 w-4 text-[var(--cc-accent)]" aria-hidden="true" />
                            <span>{{ t('legal.cookiesIntroTitle') }}</span>
                        </h2>
                        <p class="text-[var(--cc-muted)]">{{ t('legal.cookiesIntroBody') }}</p>
                    </section>

                    <div class="overflow-x-auto rounded-[var(--cc-radius)] border border-[var(--cc-border)]">
                        <table class="w-full border-collapse text-start text-xs sm:text-sm">
                            <thead class="bg-[var(--cc-surface-muted)] text-[var(--cc-ink)]">
                                <tr>
                                    <th scope="col" class="border-b border-[var(--cc-border)] px-3 py-2.5 text-start font-semibold">
                                        {{ t('legal.colName') }}
                                    </th>
                                    <th scope="col" class="border-b border-[var(--cc-border)] px-3 py-2.5 text-start font-semibold">
                                        {{ t('legal.colType') }}
                                    </th>
                                    <th scope="col" class="border-b border-[var(--cc-border)] px-3 py-2.5 text-start font-semibold">
                                        {{ t('legal.colPurpose') }}
                                    </th>
                                    <th scope="col" class="border-b border-[var(--cc-border)] px-3 py-2.5 text-start font-semibold">
                                        {{ t('legal.colDuration') }}
                                    </th>
                                    <th scope="col" class="border-b border-[var(--cc-border)] px-3 py-2.5 text-start font-semibold">
                                        {{ t('legal.colCategory') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in storageInventory"
                                    :key="item.name"
                                    class="border-b border-[var(--cc-border)] last:border-b-0"
                                >
                                    <td class="px-3 py-2.5 font-mono text-xs text-[var(--cc-ink)]">
                                        {{ item.name }}
                                    </td>
                                    <td class="px-3 py-2.5 text-[var(--cc-muted)]">
                                        {{ item.type }}
                                    </td>
                                    <td class="px-3 py-2.5 text-[var(--cc-muted)]">
                                        {{ item.purpose }}
                                    </td>
                                    <td class="px-3 py-2.5 text-[var(--cc-muted)]">
                                        {{ item.duration }}
                                    </td>
                                    <td class="px-3 py-2.5 text-[var(--cc-muted)]">
                                        {{ item.category }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <section class="space-y-2">
                        <h2 class="text-lg font-semibold">{{ t('legal.cookiesThirdPartyTitle') }}</h2>
                        <p class="text-[var(--cc-muted)]">{{ t('legal.cookiesThirdPartyBody') }}</p>
                    </section>

                    <div class="pt-1">
                        <AppButton variant="secondary" size="sm" @click="openSettings">
                            {{ t('legal.manageCookies') }}
                        </AppButton>
                    </div>
                </div>
            </AppCard>
        </article>
    </PlatformLayout>
</template>
