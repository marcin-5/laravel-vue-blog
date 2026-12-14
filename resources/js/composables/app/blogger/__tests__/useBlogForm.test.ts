import { describe, expect, it, vi } from 'vitest';
import { useBlogForm } from '../useBlogForm';

const routeMocks = vi.hoisted(() => ({
    store: vi.fn(() => '/blogs'),
    update: vi.fn((id: number) => `/blogs/${id}`),
}));

vi.mock('@/actions/App/Http/Controllers/Blogger/BlogsController', () => ({
    store: { url: routeMocks.store },
    update: { url: routeMocks.update },
}));

// Mock useI18n
vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        locale: { value: 'en' },
    }),
}));

// Mock @inertiajs/vue3
const postMock = vi.fn();
const patchMock = vi.fn();

vi.mock('@inertiajs/vue3', () => ({
    useForm: vi.fn((data) => ({
        ...data,
        post: postMock,
        patch: patchMock,
        reset: vi.fn(),
        processing: false,
        errors: {},
    })),
}));

describe('useBlogForm', () => {
    it('initializes with blog form specifics', () => {
        const { createForm, submitCreate, submitEdit } = useBlogForm();

        expect(createForm.sidebar).toBe(0);
        expect(createForm.page_size).toBe(10);

        submitCreate();
        expect(routeMocks.store).toHaveBeenCalledOnce();
        expect(postMock).toHaveBeenCalledWith('/blogs', expect.any(Object));

        submitEdit({ id: 1 } as any);
        expect(routeMocks.update).toHaveBeenCalledWith(1);
        expect(patchMock).toHaveBeenCalledWith('/blogs/1', expect.any(Object));
    });
});
