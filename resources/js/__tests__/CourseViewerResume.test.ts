import { describe, expect, it, vi, beforeEach, afterEach } from 'vitest';
import { mount } from '@vue/test-utils';
import CourseViewer from '@/pages/Study/CourseViewer.vue';

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<div><slot /></div>' },
    Link: {
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
    router: { post: vi.fn(), get: vi.fn() },
    usePage: () => ({ props: { errors: {} } }),
}));

vi.mock('@/layouts/AppLayout.vue', () => ({
    default: { template: '<div><slot /></div>' },
}));

vi.mock('@/components/editor/RichTextContent.vue', () => ({
    default: {
        props: ['content', 'label'],
        template: '<div :aria-label="label">{{ JSON.stringify(content) }}</div>',
    },
}));

describe('CourseViewer Resume and Completion Controls', () => {
    const originalFindLastIndex = Array.prototype.findLastIndex;

    afterEach(() => {
        Array.prototype.findLastIndex = originalFindLastIndex;
    });

    const createCourse = (
        lesson1Completed: boolean,
        lesson2Completed: boolean,
        lesson3Completed: boolean,
        courseId = 10,
    ) => ({
        id: courseId,
        name: 'Curso de Arquitectura',
        description: null,
        intro_video_embed_url: null,
        units: [
            {
                id: 1,
                title: 'Unidad 1: Fundamentos',
                position: 1,
                lessons: [
                    {
                        id: 101,
                        title: 'Lección 1: Introducción',
                        position: 1,
                        content_type: 'text' as const,
                        content: null,
                        is_completed: lesson1Completed,
                    },
                    {
                        id: 102,
                        title: 'Lección 2: Conceptos Clave',
                        position: 2,
                        content_type: 'text' as const,
                        content: null,
                        is_completed: lesson2Completed,
                    },
                    {
                        id: 103,
                        title: 'Lección 3: Práctica Avanzada',
                        position: 3,
                        content_type: 'text' as const,
                        content: null,
                        is_completed: lesson3Completed,
                    },
                ],
            },
        ],
        progress: {
            completed_lessons: (lesson1Completed ? 1 : 0) + (lesson2Completed ? 1 : 0) + (lesson3Completed ? 1 : 0),
            total_lessons: 3,
            percentage: Math.round(
                (((lesson1Completed ? 1 : 0) + (lesson2Completed ? 1 : 0) + (lesson3Completed ? 1 : 0)) / 3) * 100,
            ),
        },
        assessments: [],
    });

    it('resumes at the last completed lesson (slide 2) when lessons 1 and 2 are completed for teacher', () => {
        const wrapper = mount(CourseViewer, {
            props: {
                course: createCourse(true, true, false),
                isTeacherView: true,
                canMarkComplete: true,
            },
        });

        // Debe posicionarse en la lección 2 (la última completada)
        expect(wrapper.text()).toContain('Lección 2: Conceptos Clave');
        expect(wrapper.text()).toContain('Diapositiva 2 / 3');
        expect(wrapper.text()).toContain('Dictada');
        expect(wrapper.text()).toContain('Lección dictada');
        expect(wrapper.text()).toContain('Desmarcar');
    });

    it('resumes at the last completed lesson (slide 2) when lessons 1 and 2 are completed for student', () => {
        const wrapper = mount(CourseViewer, {
            props: {
                course: createCourse(true, true, false),
                isTeacherView: false,
                canMarkComplete: true,
            },
        });

        // Debe posicionarse en la lección 2
        expect(wrapper.text()).toContain('Lección 2: Conceptos Clave');
        expect(wrapper.text()).toContain('Diapositiva 2 / 3');
        expect(wrapper.text()).toContain('Completada');
        expect(wrapper.text()).toContain('Lección completada');
    });

    it('starts at slide 1 when no lessons have been completed', () => {
        const wrapper = mount(CourseViewer, {
            props: {
                course: createCourse(false, false, false),
                isTeacherView: true,
                canMarkComplete: true,
            },
        });

        expect(wrapper.text()).toContain('Lección 1: Introducción');
        expect(wrapper.text()).toContain('Diapositiva 1 / 3');
        expect(wrapper.text()).toContain('Marcar completada');
    });

    it('resumes at the final slide when course is 100% completed', () => {
        const wrapper = mount(CourseViewer, {
            props: {
                course: createCourse(true, true, true),
                isTeacherView: false,
                canMarkComplete: true,
            },
        });

        expect(wrapper.text()).toContain('Lección 3: Práctica Avanzada');
        expect(wrapper.text()).toContain('Diapositiva 3 / 3');
        expect(wrapper.text()).toContain('Completada');
    });

    it('resumes at the highest completed lesson index when lessons are completed non-linearly (e.g. 1 and 3)', () => {
        const wrapper = mount(CourseViewer, {
            props: {
                course: createCourse(true, false, true),
                isTeacherView: false,
                canMarkComplete: true,
            },
        });

        expect(wrapper.text()).toContain('Lección 3: Práctica Avanzada');
        expect(wrapper.text()).toContain('Diapositiva 3 / 3');
    });

    it('works safely even if Array.prototype.findLastIndex is undefined in older browsers', () => {
        // @ts-expect-error simulating older environment
        delete Array.prototype.findLastIndex;

        const wrapper = mount(CourseViewer, {
            props: {
                course: createCourse(true, true, false),
                isTeacherView: false,
                canMarkComplete: true,
            },
        });

        expect(wrapper.text()).toContain('Lección 2: Conceptos Clave');
        expect(wrapper.text()).toContain('Diapositiva 2 / 3');
    });

    it('recalculates active lesson index reactively when course prop changes with different progress', async () => {
        const wrapper = mount(CourseViewer, {
            props: {
                course: createCourse(true, true, false, 10),
                isTeacherView: false,
                canMarkComplete: true,
            },
        });

        expect(wrapper.text()).toContain('Lección 2: Conceptos Clave');
        expect(wrapper.text()).toContain('Diapositiva 2 / 3');

        // Navegación Inertia SPA a otro curso sin progreso
        await wrapper.setProps({
            course: createCourse(false, false, false, 20),
        });

        expect(wrapper.text()).toContain('Lección 1: Introducción');
        expect(wrapper.text()).toContain('Diapositiva 1 / 3');
    });

    it('shows guided progress notice when student is in scheduled class (canMarkComplete = false)', () => {
        const wrapper = mount(CourseViewer, {
            props: {
                course: createCourse(false, false, false),
                isTeacherView: false,
                canMarkComplete: false,
            },
        });

        expect(wrapper.text()).toContain('Avance guiado por el docente');
        expect(wrapper.text()).not.toContain('Marcar completada');
    });

    const richDoc = (text: string) => ({
        type: 'doc' as const,
        content: [{ type: 'paragraph', content: [{ type: 'text', text }] }],
    });

    it('starts at presentation step for student with no progress when presentation is configured', async () => {
        const course = {
            ...createCourse(false, false, false),
            description: richDoc('Descripción general del curso'),
            objectives: richDoc('Aprender arquitectura limpia'),
            intro_video_embed_url: 'https://www.youtube.com/embed/dQw4w9WgXcQ',
        };

        const wrapper = mount(CourseViewer, {
            props: {
                course,
                isTeacherView: false,
                canMarkComplete: true,
            },
        });

        expect(wrapper.find('[data-testid="course-presentation-step"]').exists()).toBe(true);
        expect(wrapper.find('iframe[src="https://www.youtube.com/embed/dQw4w9WgXcQ"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Descripción general del curso');
        expect(wrapper.text()).toContain('Aprender arquitectura limpia');

        // Siguiente → avanza a la lección 1
        const nextBtn = wrapper.findAll('button').find((b) => b.text().includes('Siguiente'));
        expect(nextBtn).toBeDefined();
        await nextBtn!.trigger('click');

        expect(wrapper.find('[data-testid="course-presentation-step"]').exists()).toBe(false);
        expect(wrapper.text()).toContain('Lección 1: Introducción');
        expect(wrapper.text()).toContain('Diapositiva 1 / 3');
    });

    it('shows presentation step in teacher projection mode and preserves lesson completion controls', async () => {
        const course = {
            ...createCourse(false, false, false),
            description: richDoc('Guía para el docente'),
            objectives: null,
            intro_video_embed_url: 'https://www.youtube.com/embed/dQw4w9WgXcQ',
        };

        const wrapper = mount(CourseViewer, {
            props: {
                course,
                isTeacherView: true,
                canMarkComplete: true,
                course_offering_id: 55,
            },
        });

        expect(wrapper.text()).toContain('Modo Docente / Proyección');
        expect(wrapper.find('[data-testid="course-presentation-step"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Guía para el docente');
        expect(wrapper.text()).not.toContain('Objetivos del curso');

        const nextBtn = wrapper.findAll('button').find((b) => b.text().includes('Siguiente'));
        await nextBtn!.trigger('click');

        expect(wrapper.text()).toContain('Lección 1: Introducción');
        expect(wrapper.text()).toContain('Marcar completada');
    });

    it('resumes at last completed lesson when progress exists and allows 1-click access to presentation', async () => {
        const course = {
            ...createCourse(true, false, false),
            description: richDoc('Bienvenida al curso'),
            objectives: richDoc('Dominar el temario'),
            intro_video_embed_url: 'https://www.youtube.com/embed/dQw4w9WgXcQ',
        };

        const wrapper = mount(CourseViewer, {
            props: {
                course,
                isTeacherView: false,
                canMarkComplete: true,
            },
        });

        // Reanuda en Lección 1 (última completada)
        expect(wrapper.find('[data-testid="course-presentation-step"]').exists()).toBe(false);
        expect(wrapper.text()).toContain('Lección 1: Introducción');

        // 1 clic en el temario abre la presentación
        await wrapper.get('[data-testid="temario-presentation-btn"]').trigger('click');
        expect(wrapper.find('[data-testid="course-presentation-step"]').exists()).toBe(true);

        // Navegar con teclado ArrowRight vuelve a Lección 1 y ArrowLeft regresa a Presentación
        window.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight' }));
        await wrapper.vm.$nextTick();
        expect(wrapper.find('[data-testid="course-presentation-step"]').exists()).toBe(false);
        expect(wrapper.text()).toContain('Lección 1: Introducción');

        window.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowLeft' }));
        await wrapper.vm.$nextTick();
        expect(wrapper.find('[data-testid="course-presentation-step"]').exists()).toBe(true);
    });

    it('displays presentation step when course has zero lessons and presentation is configured', () => {
        const course = {
            ...createCourse(false, false, false),
            units: [],
            progress: { completed_lessons: 0, total_lessons: 0, percentage: 0 },
            description: richDoc('Curso próximo a iniciar'),
            objectives: null,
            intro_video_embed_url: null,
        };

        const wrapper = mount(CourseViewer, {
            props: {
                course,
                isTeacherView: false,
                canMarkComplete: true,
            },
        });

        expect(wrapper.find('[data-testid="course-presentation-step"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Curso próximo a iniciar');
        expect(wrapper.text()).not.toContain('Este curso aún no tiene lecciones disponibles');
    });

    it('keeps presentation step accessible in read-only finished course mode', () => {
        const course = {
            ...createCourse(false, false, false),
            is_finished: true,
            ends_on: '2026-10-01',
            description: richDoc('Resumen del curso finalizado'),
            objectives: null,
            intro_video_embed_url: null,
        };

        const wrapper = mount(CourseViewer, {
            props: {
                course,
                isTeacherView: false,
                isReadOnly: true,
                canMarkComplete: false,
            },
        });

        expect(wrapper.find('[data-testid="course-presentation-step"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('modo de consulta');
        expect(wrapper.text()).toContain('Resumen del curso finalizado');
    });
});
