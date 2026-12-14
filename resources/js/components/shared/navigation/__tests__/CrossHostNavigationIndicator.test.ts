import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import CrossHostNavigationIndicator from '../CrossHostNavigationIndicator.vue';

const mocks = vi.hoisted(() => ({
    page: {
        props: {
            mainDomain: 'localhost',
            locale: 'en',
        },
    },
    translate: vi.fn((key: string) => (key === 'common.nav.loading' ? 'Loading page' : key)),
}));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => mocks.page,
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: mocks.translate }),
}));

describe('CrossHostNavigationIndicator', () => {
    let wrapper: ReturnType<typeof mount> | undefined;
    let anchor: HTMLAnchorElement | undefined;

    beforeEach(() => {
        mocks.page.props.mainDomain = new URL(window.location.href).hostname;
        mocks.page.props.locale = 'en';
        document.body.innerHTML = '';
    });

    afterEach(() => {
        wrapper?.unmount();
        wrapper = undefined;
        anchor?.remove();
        anchor = undefined;
    });

    it('shows a small accessible status for a same-site cross-host click', async () => {
        wrapper = mount(CrossHostNavigationIndicator);

        expect(wrapper.find('[role="status"]').exists()).toBe(false);

        anchor = document.createElement('a');
        anchor.href = `http://blog.${mocks.page.props.mainDomain}/posts`;
        let clickWasPreventedBeforeTheAnchorHandler = true;
        anchor.addEventListener('click', (event) => {
            clickWasPreventedBeforeTheAnchorHandler = event.defaultPrevented;
            event.preventDefault();
        });
        document.body.append(anchor);
        anchor.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, button: 0 }));

        await wrapper.vm.$nextTick();

        const status = wrapper.get('[role="status"]');

        expect(clickWasPreventedBeforeTheAnchorHandler).toBe(false);
        expect(status.text()).toBe('Loading page');
        expect(status.attributes('aria-live')).toBe('polite');
        expect(status.classes()).toContain('pointer-events-none');
        expect(status.find('svg').attributes('aria-hidden')).toBe('true');
    });

    it('hides the indicator when the document is restored from the back-forward cache', async () => {
        wrapper = mount(CrossHostNavigationIndicator);
        anchor = document.createElement('a');
        anchor.href = `http://blog.${mocks.page.props.mainDomain}/posts`;
        anchor.addEventListener('click', (event) => event.preventDefault());
        document.body.append(anchor);
        anchor.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, button: 0 }));
        await wrapper.vm.$nextTick();

        window.dispatchEvent(new Event('pageshow'));
        await wrapper.vm.$nextTick();

        expect(wrapper.find('[role="status"]').exists()).toBe(false);
    });
});
