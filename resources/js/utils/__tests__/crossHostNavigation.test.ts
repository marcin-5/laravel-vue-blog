import { describe, expect, it } from 'vitest';
import { isCrossHostNavigation } from '../crossHostNavigation';

const defaultClick = {
    href: 'http://blog.osobliwy.localhost/posts',
    currentUrl: 'http://osobliwy.localhost/',
    mainDomain: 'osobliwy.localhost',
    linkTarget: '',
    hasDownload: false,
    button: 0,
    altKey: false,
    ctrlKey: false,
    metaKey: false,
    shiftKey: false,
    defaultPrevented: false,
};

describe('isCrossHostNavigation', () => {
    it('recognizes navigation between the main host and a subdomain in either direction', () => {
        expect(isCrossHostNavigation(defaultClick)).toBe(true);
        expect(
            isCrossHostNavigation({
                ...defaultClick,
                href: 'http://osobliwy.localhost/',
                currentUrl: 'http://blog.osobliwy.localhost/posts',
            }),
        ).toBe(true);
    });

    it('ignores same-host, external, and lookalike hosts', () => {
        expect(isCrossHostNavigation({ ...defaultClick, href: 'http://osobliwy.localhost/about' })).toBe(false);
        expect(isCrossHostNavigation({ ...defaultClick, href: 'https://example.com/' })).toBe(false);
        expect(isCrossHostNavigation({ ...defaultClick, href: 'http://osobliwy.localhost.attacker.test/' })).toBe(false);
    });

    it.each([
        ['a new tab', { linkTarget: '_blank' }],
        ['a download', { hasDownload: true }],
        ['an Alt click', { altKey: true }],
        ['a Ctrl click', { ctrlKey: true }],
        ['a Meta click', { metaKey: true }],
        ['a Shift click', { shiftKey: true }],
        ['a non-primary click', { button: 1 }],
        ['a prevented click', { defaultPrevented: true }],
    ])('ignores %s', (_description, options) => {
        expect(isCrossHostNavigation({ ...defaultClick, ...options })).toBe(false);
    });

    it('ignores links that do not use HTTP or HTTPS', () => {
        expect(isCrossHostNavigation({ ...defaultClick, href: 'mailto:hello@osobliwy.localhost' })).toBe(false);
        expect(isCrossHostNavigation({ ...defaultClick, href: 'javascript:void(0)' })).toBe(false);
    });
});
