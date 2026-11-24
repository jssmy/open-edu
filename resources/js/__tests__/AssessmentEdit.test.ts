import { beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import AssessmentEdit from '@/pages/Assessments/Edit.vue';
import type { RichTextDocument } from '@/types/richText';

const deleteMock = vi.fn();
const requestAlertDialogMock = vi.fn();
const notifySuccessMock = vi.fn().mockResolvedValue(true);
const notifyErrorMock = vi.fn().mockResolvedValue(true);

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<div><slot /></div>' },
    Link: {
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
    router: {
        visit: vi.fn(),
        patch: vi.fn(),
        delete: (url: string, options?: { onSuccess?: () => void; onFinish?: () => void }) => {
            deleteMock(url, options);
            options?.onSuccess?.();
            options?.onFinish?.();
        },
    },
    useForm: (initial: Record<string, unknown>) => ({
        ...initial,
        errors: {},
        processing: false,
        isDirty: false,
        transform: vi.fn(),
        post: vi.fn(),
        put: vi.fn(),
        defaults: vi.fn(),
    }),
}));

vi.mock('@/layouts/AppLayout.vue', () => ({
    default: { template: '<div><slot /></div>' },
}));

vi.mock('@/components/editor/RichTextEditor.vue', () => ({
    default: {
        props: ['id', 'label', 'modelValue'],
        template: '<div data-testid="rich-text-editor-stub" />',
    },
}));

vi.mock('@/components/editor/RichTextContent.vue', () => ({
    default: {
        props: ['content', 'label'],
        template: '<div data-testid="rich-text-content-stub" />',
    },
}));

vi.mock('@/composables/useUnsavedChangesGuard', () => ({
    useUnsavedChangesGuard: vi.fn(),
}));

vi.mock('@/composables/useAlertDialog', () => ({
    requestAlertDialog: (...args: unknown[]) => requestAlertDialogMock(...args),
    notifySuccess: (...args: unknown[]) => notifySuccessMock(...args),
    notifyError: (...args: unknown[]) => notifyErrorMock(...args),
}));

const sampleDoc: RichTextDocument = {
    type: 'doc',
    content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Texto' }] }],
};

function createAssessment(isPublished: boolean) {
    return {
        id: 12,
        title: 'Evaluación Final',
        instructions: sampleDoc,
        max_attempts: 2,
        passing_score: 14,
        is_published: isPublished,
        lock_version: 1,
        questions: [
            {
                id: 101,
                statement: sampleDoc,
                points: 20,
                choices: [
                    { id: 1, text: 'Opción A', is_correct: true },
                    { id: 2, text: 'Opción B', is_correct: false },
                ],
            },
        ],
    };
}

describe('Assessments/Edit.vue', () => {
    beforeEach(() => {
        deleteMock.mockClear();
        requestAlertDialogMock.mockReset();
        notifySuccessMock.mockClear();
        notifyErrorMock.mockClear();
    });

    it('muestra campos en solo lectura y mensaje informativo cuando la evaluación está publicada', () => {
        const wrapper = mount(AssessmentEdit, {
            props: {
                course: { id: 5, name: 'Matemática' },
                assessment: createAssessment(true),
            },
        });

        expect(wrapper.find('[data-testid="published-readonly-notice"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Publicada');
        expect(wrapper.find('[data-testid="rich-text-editor-stub"]').exists()).toBe(false);
        expect(wrapper.findAll('[data-testid="rich-text-content-stub"]').length).toBeGreaterThan(0);

        const titleInput = wrapper.find('#assessment-title').element as HTMLInputElement;
        expect(titleInput.readOnly).toBe(true);

        const radioInput = wrapper.find('#question-0-choice-0-correct').element as HTMLInputElement;
        expect(radioInput.disabled).toBe(true);

        expect(wrapper.text()).not.toContain('Guardar cambios');
        expect(wrapper.text()).not.toContain('Publicar evaluación');
        expect(wrapper.text()).not.toContain('Agregar pregunta');
    });

    it('muestra alerta de riesgo antes de eliminar y solo elimina tras confirmar', async () => {
        requestAlertDialogMock.mockResolvedValueOnce(false);

        const wrapper = mount(AssessmentEdit, {
            props: {
                course: { id: 5, name: 'Matemática' },
                assessment: createAssessment(true),
            },
        });

        await wrapper.find('[data-testid="delete-assessment-button"]').trigger('click');
        expect(requestAlertDialogMock).toHaveBeenCalledWith(
            expect.objectContaining({
                variant: 'danger',
                message: expect.stringContaining('intentos'),
            }),
        );
        expect(deleteMock).not.toHaveBeenCalled();

        requestAlertDialogMock.mockResolvedValueOnce(true);
        await wrapper.find('[data-testid="delete-assessment-button"]').trigger('click');
        await Promise.resolve();
        expect(deleteMock).toHaveBeenCalledWith('/assessments/12', expect.any(Object));
        expect(notifySuccessMock).toHaveBeenCalledWith('Evaluación eliminada.');
    });
});
