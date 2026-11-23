import { beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import MyClasses from '@/pages/Student/MyClasses.vue';
import type { AvailableCourseItem, StudentClassItem } from '@/pages/Student/MyClasses.vue';

const postMock = vi.fn();
const deleteMock = vi.fn();
const requestAlertDialogMock = vi.fn().mockResolvedValue(true);

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<div><slot /></div>' },
    Link: {
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
    router: {
        get: vi.fn(),
        post: (url: string, data: unknown, options?: { onFinish?: () => void }) => {
            postMock(url, data, options);
            options?.onFinish?.();
        },
        delete: (url: string, options?: { onFinish?: () => void }) => {
            deleteMock(url, options);
            options?.onFinish?.();
        },
    },
    usePage: () => ({ props: { errors: {} } }),
}));

vi.mock('@/layouts/AppLayout.vue', () => ({
    default: { template: '<div><slot /></div>' },
}));

vi.mock('@/design-system/ScheduleCalendar.vue', () => ({
    default: {
        props: ['blocks', 'editable', 'title'],
        template: '<div data-testid="schedule-calendar-stub">{{ blocks.length }}</div>',
    },
}));

vi.mock('@/composables/useAlertDialog', () => ({
    requestAlertDialog: (...args: unknown[]) => requestAlertDialogMock(...args),
}));

describe('Student/MyClasses.vue', () => {
    beforeEach(() => {
        postMock.mockClear();
        deleteMock.mockClear();
        requestAlertDialogMock.mockClear();
        requestAlertDialogMock.mockResolvedValue(true);
    });

    const mockClasses: StudentClassItem[] = [
        {
            id: 1,
            enrollment_id: 1,
            offering_id: 10,
            course_id: 100,
            name: 'Clase en Curso',
            excerpt: 'Descripción de clase activa',
            cover_url: '/courses/100/cover',
            units_count: 4,
            group_code: 'GRP-01',
            modality: 'virtual',
            starts_on: '2026-11-01',
            ends_on: '2026-12-01',
            teachers: [{ id: 1, name: 'Profesor Uno' }],
            status: 'in_progress',
            can_access: true,
            is_finished: false,
            sessions: [],
            progress: {
                completed_lessons: 2,
                total_lessons: 4,
                percentage: 50,
            },
        },
        {
            id: 2,
            enrollment_id: 2,
            offering_id: 20,
            course_id: 200,
            name: 'Clase Próxima a Empezar',
            excerpt: 'Descripción de clase futura',
            cover_url: '/courses/200/cover',
            units_count: 2,
            group_code: 'GRP-02',
            modality: 'in_person',
            starts_on: '2026-12-15',
            ends_on: '2027-01-15',
            teachers: [{ id: 2, name: 'Profesor Dos' }],
            status: 'scheduled',
            can_access: false,
            is_finished: false,
            sessions: [],
            progress: {
                completed_lessons: 0,
                total_lessons: 6,
                percentage: 0,
            },
        },
        {
            id: 3,
            enrollment_id: 3,
            offering_id: 30,
            course_id: 300,
            name: 'Clase Finalizada',
            excerpt: 'Descripción de clase culminada',
            cover_url: '/courses/300/cover',
            units_count: 5,
            group_code: 'GRP-03',
            modality: 'hybrid',
            starts_on: '2026-09-01',
            ends_on: '2026-10-01',
            teachers: [{ id: 3, name: 'Profesor Tres' }],
            status: 'finished',
            can_access: true,
            is_finished: true,
            sessions: [],
            progress: {
                completed_lessons: 5,
                total_lessons: 5,
                percentage: 100,
            },
        },
    ];

    const mockAvailableCourses: AvailableCourseItem[] = [
        {
            id: 400,
            name: 'Algoritmos Aplicados',
            excerpt: 'Curso publicado en programación académica.',
            cover_url: '/courses/400/cover',
            units_count: 3,
            teachers: [{ id: 4, name: 'Prof. Ana' }],
            enrolled_offering_id: null,
            offerings: [
                {
                    id: 50,
                    group_code: 'GRP-01',
                    starts_on: '2026-11-25',
                    ends_on: '2026-12-20',
                    modality: 'virtual',
                    status: 'published',
                    teacher_name: 'Prof. Ana',
                    is_enrolled: false,
                    sessions: [
                        {
                            id: 501,
                            session_date: '2026-11-26',
                            starts_at: '09:00',
                            ends_at: '11:00',
                            classroom_name: null,
                        },
                    ],
                },
            ],
        },
    ];

    function createWrapper(
        classes = mockClasses,
        availableCourses = mockAvailableCourses,
        filters = { status: 'in_progress' },
    ) {
        return mount(MyClasses, {
            props: {
                classes,
                availableCourses,
                filters,
            },
        });
    }

    it('renderiza por defecto clases en curso sin bloques de avisos superiores', () => {
        const wrapper = createWrapper();

        expect(wrapper.find('#heading-upcoming-classes').exists()).toBe(false);
        expect(wrapper.find('#heading-started-classes').exists()).toBe(false);

        expect(wrapper.text()).toContain('Clase en Curso');
        expect(wrapper.text()).toContain('Entrar a Clase');
        expect(wrapper.text()).not.toContain('Clase Finalizada');
        expect(wrapper.find('[data-testid="schedule-calendar-stub"]').exists()).toBe(true);
    });

    it('inhabilita el botón de acción con fecha de inicio cuando can_access es falso', async () => {
        const wrapper = createWrapper();

        const select = wrapper.find('#filter-status');
        await select.setValue('scheduled');

        expect(wrapper.text()).toContain('Clase Próxima a Empezar');
        expect(wrapper.text()).toContain('Inicia el 15/12/2026');
        expect(wrapper.text()).not.toContain('Entrar a Clase');
    });

    it('permite elegir un curso disponible publicado y desinscribirse con confirmación', async () => {
        const wrapper = createWrapper();

        expect(wrapper.text()).toContain('Algoritmos Aplicados');
        await wrapper.find('[data-testid="enroll-offering-50"]').trigger('click');
        expect(postMock).toHaveBeenCalledWith('/my/classes/50/enroll', {}, expect.any(Object));

        await wrapper.find('[data-testid="unenroll-offering-10"]').trigger('click');
        await Promise.resolve();
        expect(requestAlertDialogMock).toHaveBeenCalled();
        expect(deleteMock).toHaveBeenCalledWith('/my/classes/10/unenroll', expect.any(Object));
    });
});
