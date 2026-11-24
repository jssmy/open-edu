import { describe, it, expect, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import SchedulingIndex from '@/pages/Scheduling/Index.vue';

// Mock AppLayout, ScheduleCalendar, Head, Link to simplify rendering
vi.mock('@/layouts/AppLayout.vue', () => ({
    default: {
        name: 'AppLayout',
        template: '<div><slot /></div>',
    },
}));

vi.mock('@/design-system/ScheduleCalendar.vue', () => ({
    default: {
        name: 'ScheduleCalendar',
        props: ['blocks', 'editable', 'colorBy'],
        template: '<div data-testid="schedule-calendar" :data-color-by="colorBy"></div>',
    },
}));

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<div />' },
    Link: { template: '<a><slot /></a>' },
    router: { get: vi.fn(), delete: vi.fn(), post: vi.fn(), put: vi.fn() },
    useForm: () => ({
        processing: false,
        clearErrors: vi.fn(),
        reset: vi.fn(),
        post: vi.fn(),
        put: vi.fn(),
    }),
}));

describe('Scheduling Index Page', () => {
    const mockProps = {
        schedules: {
            data: [],
            meta: { page: 1, last_page: 1, total: 0, from: 0, to: 0 },
        },
        calendarBlocks: [],
        filters: {
            q: '',
            course: '',
            teacher: '',
            classroom: '',
            status: '',
        },
        courses: [{ id: 1, name: 'Matemática I' }],
        teachers: [
            { id: 10, name: 'Profesor Jirafales' },
            { id: 20, name: 'Doña Florinda' },
        ],
        classrooms: [{ id: 1, name: 'Aula 101' }],
        pendingCount: 0,
    };

    it('removes the top teacher banner, defaults to all teachers, and places teacher filter in the filter bar', () => {
        const wrapper = mount(SchedulingIndex, {
            props: mockProps,
            global: {
                stubs: {
                    Modal: true,
                },
            },
        });

        // The top teacher banner and its select must NOT exist
        expect(wrapper.text()).not.toContain('Gestión por docente');
        expect(wrapper.find('#schedule-teacher-select').exists()).toBe(false);

        // The "Nueva programación" trigger and teacher-colored calendar must exist
        expect(wrapper.text()).toContain('Nueva programación');
        expect(wrapper.get('[data-testid="schedule-calendar"]').attributes('data-color-by')).toBe('teacher');

        // The filter bar should include the teacher filter alongside course, classroom, status
        expect(wrapper.text()).toContain('Listado de ofertas y grupos programados');
        expect(wrapper.find('#filter-q').exists()).toBe(true);
        expect(wrapper.find('#filter-course').exists()).toBe(true);
        expect(wrapper.find('#filter-teacher').exists()).toBe(true);
        expect(wrapper.find('#filter-classroom').exists()).toBe(true);
        expect(wrapper.find('#filter-status').exists()).toBe(true);

        // The table and pagination appear before the calendar in the DOM
        const html = wrapper.html();
        expect(html.indexOf('Listado de ofertas y grupos programados')).toBeLessThan(
            html.indexOf('data-testid="schedule-calendar"'),
        );
    });
});

