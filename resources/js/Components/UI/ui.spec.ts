import PlaceStatusBadge from '@/Components/UI/PlaceStatusBadge.vue';
import StarRating from '@/Components/UI/StarRating.vue';
import { buildTenantUrl } from '@/composables/useTenantUrl';
import { mount } from '@vue/test-utils';
import { createAppI18n } from '@/i18n';
import { describe, expect, it } from 'vitest';

describe('buildTenantUrl', () => {
    it('prefixes slug in path mode without double slashes', () => {
        expect(buildTenantUrl('path', 'purullena', '/guia')).toBe('/t/purullena/guia');
        expect(buildTenantUrl('path', 'purullena', 'guia')).toBe('/t/purullena/guia');
        expect(buildTenantUrl('path', 'purullena', '/')).toBe('/t/purullena');
    });

    it('omits prefix in subdomain and single modes', () => {
        expect(buildTenantUrl('subdomain', 'macael', '/lugares/las-canteras')).toBe('/lugares/las-canteras');
        expect(buildTenantUrl('single', 'macael', '/contacto')).toBe('/contacto');
        expect(buildTenantUrl('single', 'macael', '')).toBe('/');
    });
});

describe('PlaceStatusBadge', () => {
    it('renders Spanish labels for all place statuses', () => {
        expect(mount(PlaceStatusBadge, { props: { status: 'draft' }, global: { plugins: [createAppI18n('es')] } }).text()).toBe('Borrador');
        expect(mount(PlaceStatusBadge, { props: { status: 'published' }, global: { plugins: [createAppI18n('es')] } }).text()).toBe('Publicado');
        expect(mount(PlaceStatusBadge, { props: { status: 'archived' }, global: { plugins: [createAppI18n('es')] } }).text()).toBe('Archivado');
    });
});

describe('StarRating', () => {
    it('renders readonly accessible label with current rating', () => {
        const wrapper = mount(StarRating, { props: { modelValue: 4 } });
        expect(wrapper.attributes('role')).toBe('img');
        expect(wrapper.attributes('aria-label')).toContain('4');
    });

    it('emits selected rating in interactive mode', async () => {
        const wrapper = mount(StarRating, { props: { modelValue: 2, interactive: true } });
        const radios = wrapper.findAll('input[type="radio"]');
        expect(radios).toHaveLength(5);
        await radios[4].setValue();
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([5]);
    });
});
