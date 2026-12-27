import type { SharedPageProps } from '@/types';
import { usePage } from '@inertiajs/vue3';

function normalizePath(path: string): string {
    const trimmed = path.trim();
    if (trimmed === '' || trimmed === '/') {
        return '/';
    }

    const withLeadingSlash = trimmed.startsWith('/') ? trimmed : `/${trimmed}`;
    return withLeadingSlash.replace(/\/{2,}/g, '/');
}

export function buildTenantUrl(
    mode: SharedPageProps['tenancyMode'],
    slug: string | null | undefined,
    path = '/',
): string {
    const normalized = normalizePath(path);

    if (mode === 'path' && slug) {
        if (normalized === '/') {
            return `/t/${slug}`;
        }

        return `/t/${slug}${normalized}`;
    }

    return normalized;
}

export function useTenantUrl() {
    const page = usePage<SharedPageProps>();

    function tenantUrl(path = '/'): string {
        return buildTenantUrl(page.props.tenancyMode, page.props.tenant?.slug, path);
    }

    return {
        tenantUrl,
    };
}
