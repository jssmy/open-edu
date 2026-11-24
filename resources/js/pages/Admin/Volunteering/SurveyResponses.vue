<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Alert from '@/design-system/Alert.vue';
import Card from '@/design-system/Card.vue';
import EmptyState from '@/design-system/EmptyState.vue';
import Pagination from '@/design-system/Pagination.vue';

interface AnonymousAnswer {
    id: number;
    question_prompt: string;
    question_type: string;
    answer_value: string | number | string[];
}

interface AnonymousSubmission {
    survey_version?: string;
    submitted_at: string;
    answers: AnonymousAnswer[];
}

interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

defineProps<{
    submissions: AnonymousSubmission[];
    meta: PaginationMeta;
}>();

function formatAnswer(answer: AnonymousAnswer): string {
    if (Array.isArray(answer.answer_value)) {
        return answer.answer_value.join(', ');
    }
    if (answer.question_type === 'rating') {
        return `${answer.answer_value} / 5`;
    }
    return String(answer.answer_value || '—');
}

function goToPage(page: number): void {
    router.get('/admin/volunteering/responses', { page }, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <AppLayout>
        <Head title="Respuestas Anónimas de Encuesta ONG" />
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link
                        href="/admin/volunteering/questions"
                        class="text-sm font-medium text-primary hover:underline"
                    >
                        ← Volver a preguntas de encuesta
                    </Link>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight">Respuestas Anónimas de Encuesta ONG</h1>
                </div>
                <a
                    href="/admin/volunteering/responses/export"
                    class="inline-flex items-center justify-center rounded-control bg-primary px-4 py-2 text-sm font-medium text-white hover:opacity-95"
                >
                    Exportar CSV
                </a>
            </div>

            <Alert variant="info" title="Confidencialidad">
                Las respuestas se muestran de forma anónima y desvinculada de la identidad de los docentes y de sus
                solicitudes de constancia.
            </Alert>

            <EmptyState
                v-if="submissions.length === 0"
                title="Aún no hay respuestas registradas"
                description="Cuando los docentes completen la encuesta de experiencia ONG aparecerán aquí de forma anónima."
            />

            <div v-else class="space-y-4">
                <Card v-for="(submission, idx) in submissions" :key="idx" class="p-6 space-y-3">
                    <p class="text-xs text-text-muted">
                        Participación anónima ·
                        <span v-if="submission.survey_version" class="font-semibold text-text">
                            Versión {{ submission.survey_version }}
                        </span>
                        · Enviada el
                        {{ submission.submitted_at ? new Date(submission.submitted_at).toLocaleDateString('es-PE') : '—' }}
                    </p>
                    <div class="space-y-3">
                        <div
                            v-for="(ans, aIdx) in submission.answers"
                            :key="ans.id"
                            class="rounded-card border border-border bg-surface/40 p-4"
                        >
                            <p class="text-sm font-medium text-text">{{ aIdx + 1 }}. {{ ans.question_prompt }}</p>
                            <p class="mt-1.5 text-sm font-medium text-primary">{{ formatAnswer(ans) }}</p>
                        </div>
                    </div>
                </Card>

                <Pagination
                    :page="meta.current_page"
                    :last-page="meta.last_page"
                    :total="meta.total"
                    :from="meta.from ?? 0"
                    :to="meta.to ?? 0"
                    @change="goToPage"
                />
            </div>
        </div>
    </AppLayout>
</template>
