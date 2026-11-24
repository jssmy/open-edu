<script setup lang="ts">
import { reactive } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Alert from '@/design-system/Alert.vue';
import Badge from '@/design-system/Badge.vue';
import Button from '@/design-system/Button.vue';
import Card from '@/design-system/Card.vue';
import EmptyState from '@/design-system/EmptyState.vue';
import Textarea from '@/design-system/Textarea.vue';

interface SurveyQuestion {
    id: number;
    prompt: string;
    type: 'text' | 'rating' | 'single_choice' | 'multiple_choice';
    options: string[];
    is_required: boolean;
}

const props = defineProps<{
    offering: {
        id: number;
        course_name: string;
        group_code: string;
        starts_on: string | null;
        ends_on: string | null;
    };
    questions: SurveyQuestion[];
}>();

const initialAnswers: Record<number, string | number | string[]> = {};
for (const q of props.questions) {
    initialAnswers[q.id] = q.type === 'multiple_choice' ? [] : '';
}

const answersState = reactive<Record<number, string | number | string[]>>(initialAnswers);

const form = useForm<{ answers: Record<number, string | number | string[]> }>({
    answers: answersState,
});

function toggleMultipleChoice(questionId: number, option: string): void {
    const current = Array.isArray(answersState[questionId]) ? [...(answersState[questionId] as string[])] : [];
    const index = current.indexOf(option);
    if (index >= 0) {
        current.splice(index, 1);
    } else {
        current.push(option);
    }
    answersState[questionId] = current;
}

function submitSurvey(): void {
    form.answers = { ...answersState };
    form.post(`/teacher/volunteering/offerings/${props.offering.id}/survey`);
}
</script>

<template>
    <AppLayout>
        <Head title="Encuesta de Experiencia ONG" />
        <div class="mx-auto max-w-3xl space-y-6">
            <div>
                <Link href="/teacher/volunteering" class="text-sm font-medium text-primary hover:underline">
                    ← Volver a Constancias de Voluntariado
                </Link>
                <h1 class="mt-2 text-2xl font-bold tracking-tight">Encuesta de Experiencia con la ONG</h1>
                <p class="mt-1 text-sm text-text-muted">
                    Curso: <strong>{{ offering.course_name }}</strong> ({{ offering.group_code }}) · Período
                    {{ offering.starts_on ?? '—' }} al {{ offering.ends_on ?? '—' }}
                </p>
            </div>

            <EmptyState
                v-if="questions.length === 0"
                title="Encuesta aún no disponible"
                description="No hay preguntas activas configuradas por administración en este momento. Por favor contacta al equipo administrador."
            />

            <form v-else class="space-y-4" @submit.prevent="submitSurvey">
                <Alert variant="info" title="Encuesta anónima y confidencial">
                    Tus respuestas en esta encuesta para la ONG son completamente anónimas y no influyen en la
                    aprobación ni en la emisión de tu constancia o certificado de voluntariado.
                </Alert>

                <p v-if="form.errors.answers" class="rounded-control bg-danger-soft p-3 text-sm text-danger">
                    {{ form.errors.answers }}
                </p>

                <Card v-for="(question, idx) in questions" :key="question.id" class="p-6 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <label class="text-sm font-semibold text-text">
                            {{ idx + 1 }}. {{ question.prompt }}
                        </label>
                        <Badge v-if="question.is_required" variant="danger">Obligatoria</Badge>
                    </div>

                    <div v-if="question.type === 'text'">
                        <Textarea
                            :id="`q-${question.id}`"
                            v-model="answersState[question.id] as string"
                            :rows="3"
                            placeholder="Escribe tu respuesta..."
                        />
                    </div>

                    <div v-else-if="question.type === 'rating'" class="flex flex-wrap gap-2">
                        <button
                            v-for="score in [1, 2, 3, 4, 5]"
                            :key="score"
                            type="button"
                            class="min-h-11 min-w-11 rounded-control border px-4 py-2 text-sm font-semibold transition"
                            :class="
                                answersState[question.id] === score
                                    ? 'border-primary bg-primary text-white'
                                    : 'border-border bg-panel text-text hover:bg-surface'
                            "
                            @click="answersState[question.id] = score"
                        >
                            {{ score }}
                        </button>
                    </div>

                    <div v-else-if="question.type === 'single_choice'" class="space-y-2">
                        <label
                            v-for="opt in question.options"
                            :key="opt"
                            class="flex min-h-11 cursor-pointer items-center gap-3 rounded-control border border-border px-3 py-2 text-sm hover:bg-surface"
                        >
                            <input
                                v-model="answersState[question.id]"
                                type="radio"
                                :name="`q-${question.id}`"
                                :value="opt"
                                class="size-4 accent-primary"
                            />
                            <span>{{ opt }}</span>
                        </label>
                    </div>

                    <div v-else-if="question.type === 'multiple_choice'" class="space-y-2">
                        <label
                            v-for="opt in question.options"
                            :key="opt"
                            class="flex min-h-11 cursor-pointer items-center gap-3 rounded-control border border-border px-3 py-2 text-sm hover:bg-surface"
                        >
                            <input
                                type="checkbox"
                                :checked="
                                    Array.isArray(answersState[question.id]) &&
                                    (answersState[question.id] as string[]).includes(opt)
                                "
                                class="size-4 accent-primary"
                                @change="toggleMultipleChoice(question.id, opt)"
                            />
                            <span>{{ opt }}</span>
                        </label>
                    </div>
                </Card>

                <div class="flex justify-end gap-3 pt-2">
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Enviando...' : 'Enviar encuesta y solicitar constancia' }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
