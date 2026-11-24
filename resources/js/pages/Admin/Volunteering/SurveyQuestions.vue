<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import draggable from 'vuedraggable';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/design-system/Badge.vue';
import Button from '@/design-system/Button.vue';
import Card from '@/design-system/Card.vue';
import Checkbox from '@/design-system/Checkbox.vue';
import EmptyState from '@/design-system/EmptyState.vue';
import FormField from '@/design-system/FormField.vue';
import IconButton from '@/design-system/IconButton.vue';
import Select from '@/design-system/Select.vue';
import Textarea from '@/design-system/Textarea.vue';
import Input from '@/design-system/Input.vue';
import { requestAlertDialog } from '@/composables/useAlertDialog';

interface SurveyQuestionItem {
    id: number;
    prompt: string;
    type: 'text' | 'rating' | 'single_choice' | 'multiple_choice';
    type_label: string;
    options: string[];
    is_required: boolean;
    is_active: boolean;
    sort_order: number;
}

interface QuestionTypeOption {
    value: 'text' | 'rating' | 'single_choice' | 'multiple_choice';
    label: string;
    requires_options: boolean;
}

const props = defineProps<{
    questions: SurveyQuestionItem[];
    questionTypes: QuestionTypeOption[];
}>();

const localQuestions = ref<SurveyQuestionItem[]>([...props.questions]);
watch(
    () => props.questions,
    (next) => {
        localQuestions.value = [...next];
    },
    { deep: true },
);

const editingId = ref<number | null>(null);
const optionDraft = ref('');

const form = useForm<{
    prompt: string;
    type: 'text' | 'rating' | 'single_choice' | 'multiple_choice';
    options: string[];
    is_required: boolean;
    is_active: boolean;
}>({
    prompt: '',
    type: 'text',
    options: [],
    is_required: true,
    is_active: true,
});

function requiresOptions(type: string): boolean {
    return type === 'single_choice' || type === 'multiple_choice';
}

function addOption(): void {
    const value = optionDraft.value.trim();
    if (!value) {
        return;
    }
    if (!form.options.includes(value)) {
        form.options.push(value);
    }
    optionDraft.value = '';
}

function removeOption(index: number): void {
    form.options.splice(index, 1);
}

function startEdit(question: SurveyQuestionItem): void {
    editingId.value = question.id;
    form.prompt = question.prompt;
    form.type = question.type;
    form.options = [...question.options];
    form.is_required = question.is_required;
    form.is_active = question.is_active;
    form.clearErrors();
}

function resetForm(): void {
    editingId.value = null;
    optionDraft.value = '';
    form.reset();
    form.clearErrors();
}

function submitForm(): void {
    if (!requiresOptions(form.type)) {
        form.options = [];
    }

    if (editingId.value !== null) {
        form.put(`/admin/volunteering/questions/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
        return;
    }

    form.post('/admin/volunteering/questions', {
        preserveScroll: true,
        onSuccess: () => resetForm(),
    });
}

function handleReorder(): void {
    router.patch(
        '/admin/volunteering/questions/reorder',
        { ordered_ids: localQuestions.value.map((q) => q.id) },
        { preserveScroll: true },
    );
}

function toggleQuestion(question: SurveyQuestionItem): void {
    router.patch(`/admin/volunteering/questions/${question.id}/toggle`, {}, { preserveScroll: true });
}

async function deleteQuestion(question: SurveyQuestionItem): Promise<void> {
    const confirmed = await requestAlertDialog({
        variant: 'danger',
        title: 'Eliminar pregunta de encuesta',
        message:
            '¿Seguro que deseas eliminar esta pregunta del catálogo? Las respuestas históricas enviadas por docentes conservarán su copia intacta.',
        confirmLabel: 'Eliminar',
        cancelLabel: 'Cancelar',
    });

    if (!confirmed) {
        return;
    }

    router.delete(`/admin/volunteering/questions/${question.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            if (editingId.value === question.id) {
                resetForm();
            }
        },
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Encuestas ONG" />
        <div class="space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Encuestas de Experiencia ONG</h1>
                    <p class="mt-1 text-sm text-text-muted">
                        Configura las preguntas que los docentes voluntarios responden al finalizar un curso programado.
                        Cada respuesta guarda una copia histórica inmutable de la pregunta.
                    </p>
                </div>
                <Link
                    href="/admin/volunteering/responses"
                    class="inline-flex items-center justify-center rounded-control border border-border bg-panel px-4 py-2 text-sm font-medium text-text hover:bg-surface"
                >
                    Ver respuestas anónimas
                </Link>
            </div>

            <div class="grid gap-6 lg:grid-cols-12">
                <Card class="lg:col-span-5 p-6">
                    <h2 class="text-lg font-semibold">
                        {{ editingId !== null ? 'Editar pregunta' : 'Nueva pregunta' }}
                    </h2>

                    <form class="mt-4 space-y-4" @submit.prevent="submitForm">
                        <FormField id="question-prompt" label="Enunciado de la pregunta" :error="form.errors.prompt">
                            <Textarea
                                id="question-prompt"
                                v-model="form.prompt"
                                :rows="3"
                                placeholder="Ej. ¿Cómo calificarías tu experiencia con la ONG?"
                            />
                        </FormField>

                        <FormField id="question-type" label="Tipo de respuesta" :error="form.errors.type">
                            <Select
                                id="question-type"
                                v-model="form.type"
                                :options="questionTypes.map((t) => ({ value: t.value, label: t.label }))"
                            />
                        </FormField>

                        <div v-if="requiresOptions(form.type)" class="space-y-2">
                            <FormField id="question-option-draft" label="Opciones de respuesta" :error="form.errors.options">
                                <div class="flex gap-2">
                                    <Input
                                        id="question-option-draft"
                                        v-model="optionDraft"
                                        placeholder="Escribe una opción"
                                        @keydown.enter.prevent="addOption"
                                    />
                                    <Button type="button" variant="secondary" @click="addOption">Agregar</Button>
                                </div>
                            </FormField>

                            <ul v-if="form.options.length > 0" class="space-y-1.5">
                                <li
                                    v-for="(opt, idx) in form.options"
                                    :key="idx"
                                    class="flex items-center justify-between rounded-control border border-border bg-surface px-3 py-1.5 text-sm"
                                >
                                    <span>{{ opt }}</span>
                                    <IconButton
                                        icon="clear"
                                        label="Quitar opción"
                                        variant="danger"
                                        @click="removeOption(idx)"
                                    />
                                </li>
                            </ul>
                        </div>

                        <div class="flex flex-wrap gap-4 pt-1">
                            <Checkbox id="question-required" v-model="form.is_required" label="Obligatoria" />
                            <Checkbox id="question-active" v-model="form.is_active" label="Activa en encuestas" />
                        </div>

                        <div class="flex items-center gap-2 pt-2">
                            <Button type="submit" :disabled="form.processing">
                                {{ editingId !== null ? 'Guardar cambios' : 'Crear pregunta' }}
                            </Button>
                            <Button v-if="editingId !== null" type="button" variant="secondary" @click="resetForm">
                                Cancelar
                            </Button>
                        </div>
                    </form>
                </Card>

                <Card class="lg:col-span-7 p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold">Preguntas configuradas ({{ localQuestions.length }})</h2>
                        <span class="text-xs text-text-muted">Arrastra para reordenar</span>
                    </div>

                    <EmptyState
                        v-if="localQuestions.length === 0"
                        class="mt-4"
                        title="Sin preguntas registradas"
                        description="Crea la primera pregunta para habilitar la encuesta de experiencia ONG a los docentes."
                    />

                    <draggable
                        v-else
                        v-model="localQuestions"
                        item-key="id"
                        handle=".drag-handle"
                        class="mt-4 space-y-3"
                        @end="handleReorder"
                    >
                        <template #item="{ element, index }">
                            <div
                                class="flex items-start gap-3 rounded-card border border-border bg-surface/50 p-4 transition"
                            >
                                <button
                                    type="button"
                                    class="drag-handle mt-1 cursor-grab rounded-control p-1.5 text-text-muted hover:bg-surface hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                    aria-label="Reordenar pregunta"
                                    title="Arrastrar para reordenar"
                                >
                                    <svg viewBox="0 0 24 24" class="size-4" fill="currentColor" aria-hidden="true">
                                        <circle cx="9" cy="6" r="1.5" />
                                        <circle cx="15" cy="6" r="1.5" />
                                        <circle cx="9" cy="12" r="1.5" />
                                        <circle cx="15" cy="12" r="1.5" />
                                        <circle cx="9" cy="18" r="1.5" />
                                        <circle cx="15" cy="18" r="1.5" />
                                    </svg>
                                </button>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-semibold text-text-muted">#{{ index + 1 }}</span>
                                        <Badge variant="neutral">{{ element.type_label }}</Badge>
                                        <Badge :variant="element.is_active ? 'success' : 'warning'">
                                            {{ element.is_active ? 'Activa' : 'Inactiva' }}
                                        </Badge>
                                        <Badge v-if="element.is_required" variant="danger">Obligatoria</Badge>
                                    </div>
                                    <p class="mt-2 text-sm font-medium text-text">{{ element.prompt }}</p>
                                    <div
                                        v-if="element.options.length > 0"
                                        class="mt-2 flex flex-wrap gap-1.5 text-xs text-text-muted"
                                    >
                                        <span
                                            v-for="(opt, i) in element.options"
                                            :key="i"
                                            class="rounded-full border border-border bg-panel px-2.5 py-0.5"
                                        >
                                            {{ opt }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-1.5">
                                    <IconButton
                                        icon="edit"
                                        label="Editar pregunta"
                                        @click="startEdit(element)"
                                    />
                                    <IconButton
                                        :icon="element.is_active ? 'deactivate' : 'activate'"
                                        :label="element.is_active ? 'Desactivar pregunta' : 'Activar pregunta'"
                                        :variant="element.is_active ? 'neutral' : 'success'"
                                        @click="toggleQuestion(element)"
                                    />
                                    <IconButton
                                        icon="delete"
                                        label="Eliminar pregunta"
                                        variant="danger"
                                        @click="deleteQuestion(element)"
                                    />
                                </div>
                            </div>
                        </template>
                    </draggable>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
