import NewsletterMailView from '@/components/app/admin/logs/NewsletterMailView.vue';
import { Select, SelectItem } from '@/components/ui/select';
import type { FailedMailJobsSource, MailLogFilters, NewsletterMailSource } from '@/types/admin.types';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/vue3', async () => {
    const { defineComponent } = await import('vue');

    return {
        Link: defineComponent({
            props: ['href'],
            template: '<a :href="href"><slot /></a>',
        }),
    };
});

vi.mock('@/components/ui/select', async () => {
    const { defineComponent } = await import('vue');

    return {
        Select: defineComponent({
            props: ['modelValue'],
            emits: ['update:modelValue'],
            template: '<div><slot /></div>',
        }),
        SelectContent: defineComponent({ template: '<div><slot /></div>' }),
        SelectItem: defineComponent({
            props: ['value'],
            template: '<div><slot /></div>',
        }),
        SelectTrigger: defineComponent({ template: '<button><slot /></button>' }),
        SelectValue: defineComponent({ template: '<span><slot /></span>' }),
    };
});

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string, values?: Record<string, string>) => {
            const translations: Record<string, string> = {
                'admin.logs.mail_title': 'Newsletter and mail job history',
                'admin.logs.mail_scope': 'Only recorded calls and terminal job failures are shown.',
                'admin.logs.mail_from': 'From date',
                'admin.logs.mail_to': 'To date',
                'admin.logs.mail_job_type': 'Mail job type',
                'admin.logs.mail_job_type_all': 'All mail job types',
                'admin.logs.mail_job_types.newsletter': 'Newsletter send',
                'admin.logs.mail_job_types.private_message': 'Private message notification',
                'admin.logs.mail_apply_filters': 'Apply filters',
                'admin.logs.mail_clear_filters': 'Clear filters',
                'admin.logs.mail_private_gap': 'Successful private-message notification sends are not logged.',
                'admin.logs.mail_unknown_exception': 'Unknown exception',
                'admin.logs.mail_diagnostics': 'SSH → failed_jobs, UUID {uuid}, or Sentry if configured.',
                'admin.logs.mail_pagination_label': 'Mail history pages',
                'admin.logs.newsletter_title': 'Newsletter send history',
                'admin.logs.newsletter_call_completed': 'The app-side send call completed; this does not confirm delivery.',
                'admin.logs.newsletter_blog': 'Blog',
                'admin.logs.newsletter_post': 'Post',
                'admin.logs.newsletter_sent_at': 'Send call completed',
                'admin.logs.newsletter_unavailable': 'Newsletter history is unavailable.',
                'admin.logs.newsletter_empty': 'No newsletter send records are available.',
                'admin.logs.mail_failed_title': 'Terminal failed mail jobs',
                'admin.logs.mail_failed_unavailable': 'Failed mail jobs are unavailable.',
                'admin.logs.mail_failed_empty': 'No terminal failed mail jobs are recorded.',
                'admin.logs.mail_failed_scope': 'Only terminal mail jobs in failed_jobs are listed.',
                'admin.logs.mail_uuid': 'UUID',
                'admin.logs.mail_job': 'Job type',
                'admin.logs.mail_queue': 'Queue',
                'admin.logs.mail_connection': 'Connection',
                'admin.logs.mail_failed_at': 'Failed at',
                'admin.logs.mail_exception_class': 'Exception class',
                'admin.logs.mail_exception_preview': 'Redacted first line',
                'pagination.previous': 'Previous',
                'pagination.next': 'Next',
            };
            const translation = translations[key] ?? key;

            return values ? translation.replace('{uuid}', values.uuid ?? '') : translation;
        },
    }),
}));

const newsletterPage: NewsletterMailSource = {
    available: true,
    logs: {
        data: [{ sent_at: '2026-12-11 13:15:00', blogName: 'Example blog', postTitle: 'Newsletter issue' }],
        current_page: 1,
        last_page: 2,
        total: 11,
        prev_page_url: null,
        next_page_url: '/admin/logs?type=mail&newsletter_page=2&failed_mail_page=1',
    },
};

const failedMailJobsPage: FailedMailJobsSource = {
    available: true,
    logs: {
        data: [
            {
                uuid: 'failed-mail-uuid',
                jobType: 'App\\Jobs\\SendNewsletterNotification',
                failed_at: '2026-12-11 13:20:00',
                queue: 'mail',
                connection: 'redis',
                exceptionClass: 'Symfony\\Component\\Mailer\\Exception\\TransportException',
                exceptionPreview: 'TransportException: SMTP timeout',
            },
        ],
        current_page: 1,
        last_page: 2,
        total: 11,
        prev_page_url: null,
        next_page_url: '/admin/logs?type=mail&newsletter_page=1&failed_mail_page=2',
    },
};

const defaultFilters: MailLogFilters = { jobType: null, from: null, to: null };

function mountMailView(
    newsletter: NewsletterMailSource = newsletterPage,
    failedMailJobs: FailedMailJobsSource = failedMailJobsPage,
    filters: MailLogFilters = defaultFilters,
) {
    return mount(NewsletterMailView, { props: { newsletter, failedMailJobs, filters } });
}

describe('NewsletterMailView.vue', () => {
    it('labels newsletter send-call completion without claiming message delivery', () => {
        const wrapper = mountMailView();

        expect(wrapper.get('[data-testid="newsletter-send-history"]').text()).toContain(
            'The app-side send call completed; this does not confirm delivery.',
        );
        expect(wrapper.get('[data-testid="newsletter-send-history"]').text()).toContain('Example blog');
        expect(wrapper.get('[data-testid="newsletter-send-history"]').text()).toContain('Newsletter issue');
        expect(wrapper.get('[data-testid="newsletter-mail-view"]').text()).toContain('Successful private-message notification sends are not logged.');
    });

    it('shows translated mail job labels and UUID-based diagnostic guidance', () => {
        const wrapper = mountMailView();

        expect(wrapper.findAllComponents(SelectItem).map((item) => item.text())).toEqual([
            'All mail job types',
            'Newsletter send',
            'Private message notification',
        ]);
        expect(wrapper.get('[data-testid="failed-mail-history"]').text()).toContain('Newsletter send');
        expect(wrapper.get('[data-testid="failed-mail-history"]').text()).toContain('failed-mail-uuid');
        expect(wrapper.get('[data-testid="failed-mail-history"]').text()).toContain('SSH → failed_jobs');
        expect(wrapper.get('[data-testid="failed-mail-history"]').text()).toContain('Symfony\\Component\\Mailer\\Exception\\TransportException');
        expect(wrapper.get('[data-testid="failed-mail-history"]').text()).not.toContain('App\\Jobs\\SendNewsletterNotification');
    });

    it('emits selected filters and clears them without adding a default date range', async () => {
        const wrapper = mountMailView();

        expect((wrapper.get('[data-testid="mail-from-filter"]').element as HTMLInputElement).value).toBe('');
        expect((wrapper.get('[data-testid="mail-to-filter"]').element as HTMLInputElement).value).toBe('');

        await wrapper.get('[data-testid="mail-from-filter"]').setValue('2026-12-01');
        await wrapper.get('[data-testid="mail-to-filter"]').setValue('2026-12-11');
        wrapper.findComponent(Select).vm.$emit('update:modelValue', 'App\\Jobs\\SendPrivateMessageNotification');
        await wrapper.get('[data-testid="mail-filter-form"]').trigger('submit');

        expect(wrapper.emitted('filtersChanged')?.[0]).toEqual([
            {
                jobType: 'App\\Jobs\\SendPrivateMessageNotification',
                from: '2026-12-01',
                to: '2026-12-11',
            },
        ]);

        await wrapper.get('[data-testid="mail-clear-filters"]').trigger('click');

        expect(wrapper.emitted('filtersChanged')?.[1]).toEqual([{ jobType: null, from: null, to: null }]);
    });

    it('distinguishes unavailable sources from available empty histories', () => {
        const unavailable = mountMailView(
            { available: false, logs: { ...newsletterPage.logs, data: [], total: 0 } },
            { available: false, logs: { ...failedMailJobsPage.logs, data: [], total: 0 } },
        );

        expect(unavailable.findAll('[role="status"]').map((status) => status.text())).toEqual([
            'Newsletter history is unavailable.',
            'Failed mail jobs are unavailable.',
        ]);
        expect(unavailable.text()).not.toContain('No newsletter send records are available.');

        const empty = mountMailView(
            { available: true, logs: { ...newsletterPage.logs, data: [], total: 0 } },
            { available: true, logs: { ...failedMailJobsPage.logs, data: [], total: 0 } },
        );

        expect(empty.text()).toContain('No newsletter send records are available.');
        expect(empty.text()).toContain('No terminal failed mail jobs are recorded.');
        expect(empty.findAll('[role="status"]')).toHaveLength(0);
    });

    it('keeps newsletter and failed-mail pagination URLs independent', () => {
        const wrapper = mountMailView();

        expect(wrapper.get('[data-testid="newsletter-send-history"] a').attributes('href')).toContain('newsletter_page=2');
        expect(wrapper.get('[data-testid="newsletter-send-history"] a').attributes('href')).toContain('failed_mail_page=1');
        expect(wrapper.get('[data-testid="failed-mail-history"] a').attributes('href')).toContain('newsletter_page=1');
        expect(wrapper.get('[data-testid="failed-mail-history"] a').attributes('href')).toContain('failed_mail_page=2');
    });
});
