<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Alert from '@/design-system/Alert.vue';
import Badge from '@/design-system/Badge.vue';
import Button from '@/design-system/Button.vue';
import FormField from '@/design-system/FormField.vue';
import Input from '@/design-system/Input.vue';
import RichTextContent from '@/components/editor/RichTextContent.vue';
import RichTextEditor from '@/components/editor/RichTextEditor.vue';
import { notifyError, notifySuccess, requestAlertDialog } from '@/composables/useAlertDialog';
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard';
import { emptyRichTextDocument, type RichTextDocument } from '@/types/richText';

interface Choice {
    id?: number;
    text: string;
    is_correct: boolean;
}

interface Question {
    id?: number;
    statement: RichTextDocument;
    points: number;
    choices: Choice[];
}

interface Assessment {
    id: number;
    title: string;
    instructions: RichTextDocument | null;
    max_attempts: number;
    passing_score: number;
    is_published: boolean;
    lock_version: number;
    questions: Question[];
}

const props = defineProps<{
    course: { id: number; name: string };
    assessment: Assessment | null;
}>();

function emptyQuestion(): Question {
    return {
        statement: emptyRichTextDocument(),
        points: 1,
        choices: [
            { text: '', is_correct: true },
            { text: '', is_correct: false },
        ],
    };
}

const form = useForm({
    title: props.assessment?.title ?? '',
    instructions: props.assessment?.instructions ?? null,
    max_attempts: props.assessment?.max_attempts ?? 1,
    passing_score: props.assessment?.passing_score ?? 0,
    lock_version: props.assessment?.lock_version ?? null,
    questions: props.assessment?.questions.map((question) => ({
        statement: question.statement,
        points: question.points,
        choices: question.choices.map((choice) => ({
            text: choice.text,
            is_correct: choice.is_correct,
        })),
    })) ?? [emptyQuestion()],
});
const isSubmitting = ref(false);
const publishedLocally = ref(false);
const isReadOnly = computed(() => Boolean(props.assessment?.is_published) || publishedLocally.value);

useUnsavedChangesGuard(() => form.isDirty && !isSubmitting.value && !isReadOnly.value);

function currentAssessmentVersion(): number | null {
    return props.assessment?.lock_version ?? null;
}

function fieldError(path: string): string | undefined {
    return Object.entries(form.errors).find(([key]) => key === path)?.[1];
}

function addQuestion() {
    form.questions.push(emptyQuestion());
}

function removeQuestion(questionIndex: number) {
    if (form.questions.length > 1) {
        form.questions.splice(questionIndex, 1);
    }
}

function addChoice(question: Question) {
    question.choices.push({ text: '', is_correct: false });
}

function removeChoice(question: Question, choiceIndex: number) {
    if (question.choices.length > 2) {
        question.choices.splice(choiceIndex, 1);
    }
}

function chooseCorrect(question: Question, choiceIndex: number) {
    question.choices.forEach((choice, index) => {
        choice.is_correct = index === choiceIndex;
    });
}

function saveAssessment() {
    if (isReadOnly.value) {
        return;
    }

    isSubmitting.value = true;
    const isCreatingAssessment = props.assessment === null;
    const options = {
        preserveScroll: true,
        onFinish: () => {
            isSubmitting.value = false;
        },
        onSuccess: () => {
            if (isCreatingAssessment) {
                form.lock_version = currentAssessmentVersion();
            }

            form.defaults();
            void notifySuccess(isCreatingAssessment ? 'Evaluación guardada.' : 'Evaluación actualizada.');
        },
        onError: (errors: Record<string, string>) => {
            void notifyError(
                errors.assessment ?? errors.questions ?? errors.general ?? 'Revisa los datos de la evaluación.',
                'No se pudo guardar la evaluación',
            );
        },
        onHttpException: (response: { status: number }) => {
            if (response.status !== 409) {
                return;
            }

            void notifyError(
                'Esta evaluación fue actualizada por otra persona. Tus cambios siguen aquí; copia tu contenido y recarga para revisar la versión más reciente.',
                'Conflicto al guardar',
            );

            return false;
        },
    };

    if (props.assessment) {
        form.transform(({ lock_version, ...data }) => ({
            ...data,
            lock_version: lock_version ?? 0,
        }));
        form.put(`/assessments/${props.assessment.id}`, options);
    } else {
        form.transform((data) => {
            const payload = { ...data };
            Reflect.deleteProperty(payload, 'lock_version');

            return payload;
        });
        form.post(`/courses/${props.course.id}/assessments`, options);
    }
}

function publishAssessment() {
    if (!props.assessment || isReadOnly.value) {
        return;
    }

    router.patch(
        `/assessments/${props.assessment.id}/publish`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                publishedLocally.value = true;
                form.lock_version = currentAssessmentVersion() ?? form.lock_version;
                form.defaults();
                void notifySuccess('Evaluación publicada.');
            },
            onError: (errors) => {
                void notifyError(
                    errors.questions ?? errors.passing_score ?? 'No se pudo publicar la evaluación.',
                    'No se pudo publicar',
                );
            },
        },
    );
}

async function deleteAssessment() {
    if (!props.assessment || isSubmitting.value) {
        return;
    }

    const confirmed = await requestAlertDialog({
        variant: 'danger',
        title: '¿Eliminar esta evaluación?',
        message:
            'Esta acción es irreversible y eliminará la evaluación junto con todas sus preguntas y todos los intentos y resultados registrados por los participantes.',
        confirmLabel: 'Sí, eliminar',
        cancelLabel: 'Cancelar',
    });

    if (!confirmed) {
        return;
    }

    isSubmitting.value = true;
    router.delete(`/assessments/${props.assessment.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            void notifySuccess('Evaluación eliminada.');
        },
        onError: (errors) => {
            void notifyError(
                errors.assessment ?? errors.general ?? 'No se pudo eliminar la evaluación.',
                'No se pudo eliminar',
            );
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
}
</script>

<template>
    <Head :title="assessment ? (isReadOnly ? 'Ver evaluación' : 'Editar evaluación') : 'Nueva evaluación'" />
    <AppLayout>
        <main class="mx-auto flex w-full max-w-4xl flex-col gap-6">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <Link :href="`/courses/${course.id}`" class="text-sm text-primary hover:underline">
                        Volver al curso
                    </Link>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-semibold">
                            {{ assessment ? (isReadOnly ? 'Detalle de evaluación' : 'Editar evaluación') : 'Nueva evaluación' }}
                        </h1>
                        <Badge v-if="assessment" :variant="isReadOnly ? 'success' : 'neutral'">
                            {{ isReadOnly ? 'Publicada' : 'Borrador' }}
                        </Badge>
                    </div>
                    <p class="text-sm text-text-muted">{{ course.name }}</p>
                </div>
                <div v-if="assessment" class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="!isReadOnly"
                        variant="secondary"
                        :disabled="form.processing || form.isDirty"
                        @click="publishAssessment"
                    >
                        Publicar evaluación
                    </Button>
                    <Button
                        type="button"
                        variant="danger"
                        :disabled="isSubmitting"
                        data-testid="delete-assessment-button"
                        @click="deleteAssessment"
                    >
                        Eliminar evaluación
                    </Button>
                </div>
                <p
                    v-if="assessment && !isReadOnly && form.isDirty"
                    class="basis-full text-sm text-text-muted"
                >
                    Guarda los cambios antes de publicar la evaluación.
                </p>
            </header>

            <Alert v-if="isReadOnly" variant="info" data-testid="published-readonly-notice">
                Esta evaluación ya fue publicada y no puede volver a editarse. Todos los campos se muestran en modo de solo lectura.
            </Alert>

            <form class="flex flex-col gap-6" @submit.prevent="saveAssessment">
                <section class="grid gap-4 rounded-card border border-border bg-panel p-5 md:grid-cols-3">
                    <FormField id="assessment-title" label="Título" :error="form.errors.title">
                        <Input id="assessment-title" v-model="form.title" :readonly="isReadOnly" :error="form.errors.title" />
                    </FormField>
                    <FormField
                        id="assessment-max-attempts"
                        label="Intentos permitidos"
                        :error="form.errors.max_attempts"
                    >
                        <Input
                            id="assessment-max-attempts"
                            v-model.number="form.max_attempts"
                            type="number"
                            :readonly="isReadOnly"
                            :error="form.errors.max_attempts"
                        />
                    </FormField>
                    <FormField
                        id="assessment-passing-score"
                        label="Puntaje mínimo"
                        :error="form.errors.passing_score"
                    >
                        <Input
                            id="assessment-passing-score"
                            v-model.number="form.passing_score"
                            type="number"
                            :readonly="isReadOnly"
                            :error="form.errors.passing_score"
                        />
                    </FormField>
                </section>

                <FormField id="assessment-instructions" label="Instrucciones">
                    <div
                        v-if="isReadOnly"
                        class="rounded-control border border-border bg-surface p-3"
                    >
                        <RichTextContent
                            v-if="form.instructions"
                            :content="form.instructions"
                            label="Instrucciones de la evaluación"
                        />
                        <p v-else class="text-sm text-text-muted">Sin instrucciones registradas.</p>
                    </div>
                    <RichTextEditor
                        v-else
                        id="assessment-instructions"
                        v-model="form.instructions"
                        label="Instrucciones de la evaluación"
                        :course-id="course.id"
                        :error="form.errors.instructions"
                    />
                </FormField>

                <section class="flex flex-col gap-4" aria-labelledby="questions-heading">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="questions-heading" class="text-xl font-semibold">Preguntas</h2>
                        <Button v-if="!isReadOnly" type="button" variant="secondary" @click="addQuestion">
                            Agregar pregunta
                        </Button>
                    </div>
                    <article
                        v-for="(question, questionIndex) in form.questions"
                        :key="questionIndex"
                        class="flex flex-col gap-4 rounded-card border border-border bg-panel p-5"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="font-semibold">Pregunta {{ questionIndex + 1 }}</h3>
                            <Button
                                v-if="!isReadOnly"
                                type="button"
                                variant="danger"
                                :disabled="form.questions.length === 1"
                                :aria-label="`Eliminar pregunta ${questionIndex + 1}`"
                                @click="removeQuestion(questionIndex)"
                            >
                                Eliminar
                            </Button>
                        </div>
                        <div class="grid gap-4 md:grid-cols-[1fr_10rem]">
                            <FormField :id="`question-${questionIndex}-statement`" label="Enunciado">
                                <div
                                    v-if="isReadOnly"
                                    class="rounded-control border border-border bg-surface p-3"
                                >
                                    <RichTextContent
                                        :content="question.statement"
                                        :label="`Enunciado de la pregunta ${questionIndex + 1}`"
                                    />
                                </div>
                                <RichTextEditor
                                    v-else
                                    :id="`question-${questionIndex}-statement`"
                                    v-model="question.statement"
                                    :label="`Enunciado de la pregunta ${questionIndex + 1}`"
                                    :course-id="course.id"
                                    :error="fieldError(`questions.${questionIndex}.statement`)"
                                />
                            </FormField>
                            <FormField
                                :id="`question-${questionIndex}-points`"
                                label="Puntaje"
                                :error="fieldError(`questions.${questionIndex}.points`)"
                            >
                                <Input
                                    :id="`question-${questionIndex}-points`"
                                    v-model.number="question.points"
                                    type="number"
                                    :readonly="isReadOnly"
                                    :error="fieldError(`questions.${questionIndex}.points`)"
                                />
                            </FormField>
                        </div>

                        <fieldset class="flex flex-col gap-3">
                            <legend class="text-sm font-medium">Alternativas (selecciona la correcta)</legend>
                            <div
                                v-for="(choice, choiceIndex) in question.choices"
                                :key="choiceIndex"
                                class="grid items-start gap-3 sm:grid-cols-[auto_1fr_auto]"
                            >
                                <input
                                    :id="`question-${questionIndex}-choice-${choiceIndex}-correct`"
                                    type="radio"
                                    :name="`question-${questionIndex}-correct`"
                                    :checked="choice.is_correct"
                                    :disabled="isReadOnly"
                                    :aria-label="`Alternativa ${choiceIndex + 1} correcta`"
                                    @change="chooseCorrect(question, choiceIndex)"
                                />
                                <div class="flex flex-col gap-1">
                                    <FormField
                                        :id="`question-${questionIndex}-choice-${choiceIndex}`"
                                        :label="`Alternativa ${choiceIndex + 1}`"
                                        :error="
                                            fieldError(
                                                `questions.${questionIndex}.choices.${choiceIndex}.text`,
                                            )
                                        "
                                    >
                                        <Input
                                            :id="`question-${questionIndex}-choice-${choiceIndex}`"
                                            v-model="choice.text"
                                            :readonly="isReadOnly"
                                            :error="
                                                fieldError(
                                                    `questions.${questionIndex}.choices.${choiceIndex}.text`,
                                                )
                                            "
                                        />
                                    </FormField>
                                </div>
                                <Button
                                    v-if="!isReadOnly"
                                    type="button"
                                    variant="secondary"
                                    :disabled="question.choices.length <= 2"
                                    :aria-label="`Eliminar alternativa ${choiceIndex + 1} de pregunta ${questionIndex + 1}`"
                                    @click="removeChoice(question, choiceIndex)"
                                >
                                    Quitar
                                </Button>
                            </div>
                            <p
                                v-if="fieldError(`questions.${questionIndex}.choices`)"
                                class="text-sm text-danger"
                                role="alert"
                            >
                                {{ fieldError(`questions.${questionIndex}.choices`) }}
                            </p>
                            <Button v-if="!isReadOnly" type="button" variant="secondary" @click="addChoice(question)">
                                Agregar alternativa
                            </Button>
                        </fieldset>
                    </article>
                </section>

                <div class="flex flex-wrap gap-3">
                    <Button v-if="!isReadOnly" type="submit" :loading="form.processing">
                        {{ assessment ? 'Guardar cambios' : 'Crear evaluación' }}
                    </Button>
                    <Button
                        v-if="assessment"
                        type="button"
                        variant="secondary"
                        @click="router.visit(`/assessments/${assessment.id}/results`)"
                    >
                        Ver resultados
                    </Button>
                </div>
            </form>
        </main>
    </AppLayout>
</template>
