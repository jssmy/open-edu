<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/design-system/Badge.vue';
import Button from '@/design-system/Button.vue';
import Card from '@/design-system/Card.vue';
import EmptyState from '@/design-system/EmptyState.vue';
import IconButton from '@/design-system/IconButton.vue';

interface CompletedAttemptSummary {
    id: number;
    attempt_number: number;
    score: number;
    passed: boolean;
    submitted_at: string | null;
}

interface ClassStudentAssessmentRow {
    id: number;
    title: string;
    total_score: number;
    passing_score: number;
    status: 'completed' | 'in_progress' | 'pending';
    latest_completed_attempt: CompletedAttemptSummary | null;
    can_review: boolean;
}

defineProps<{
    offering: {
        id: number;
        group_code: string;
        modality: string;
        course: {
            id: number;
            name: string;
        };
    };
    student: {
        id: number;
        name: string;
        email: string;
        document_number: string | null;
        enrolled_at: string | null;
        progress_percentage: number;
    };
    assessments: ClassStudentAssessmentRow[];
}>();

function statusLabel(status: ClassStudentAssessmentRow['status']): string {
    if (status === 'completed') return 'Rendido';
    if (status === 'in_progress') return 'En curso';
    return 'Pendiente';
}

function statusVariant(status: ClassStudentAssessmentRow['status']): 'success' | 'warning' | 'neutral' {
    if (status === 'completed') return 'success';
    if (status === 'in_progress') return 'warning';
    return 'neutral';
}

function formatDateTime(value: string | null | undefined): string {
    if (!value) return '—';
    return new Date(value).toLocaleString();
}
</script>

<template>
    <Head :title="`Exámenes · ${student.name}`" />
    <AppLayout>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs text-text-muted">
                    <Link href="/my/classes" class="hover:text-text hover:underline">Mis Clases</Link>
                    <span>/</span>
                    <Link :href="`/my/classes/${offering.id}/students`" class="hover:text-text hover:underline">
                        {{ offering.course.name }} ({{ offering.group_code }})
                    </Link>
                    <span>/</span>
                    <span>{{ student.name }}</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-text sm:text-3xl">Exámenes del Estudiante</h1>
                <p class="mt-1 text-sm text-text-muted">
                    Evaluaciones de {{ offering.course.name }} · Grupo {{ offering.group_code }}
                </p>
            </div>
            <Link :href="`/my/classes/${offering.id}/students`">
                <Button variant="secondary" size="sm">Volver a Alumnos</Button>
            </Link>
        </div>

        <Card class="mb-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-text">{{ student.name }}</h2>
                    <p class="text-sm text-text-muted">
                        {{ student.email }}
                        <span v-if="student.document_number"> · Doc: {{ student.document_number }}</span>
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <Badge variant="neutral">Avance: {{ student.progress_percentage }}%</Badge>
                    <Badge v-if="student.enrolled_at" variant="neutral">
                        Inscrito: {{ student.enrolled_at }}
                    </Badge>
                </div>
            </div>
        </Card>

        <div v-if="assessments.length === 0" class="rounded-card border border-border bg-panel">
            <EmptyState
                title="Sin evaluaciones publicadas"
                description="Este curso aún no cuenta con evaluaciones publicadas para consultar."
            />
        </div>

        <div v-else class="grid gap-4">
            <Card v-for="item in assessments" :key="item.id">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-semibold text-text">{{ item.title }}</h3>
                            <Badge :variant="statusVariant(item.status)">{{ statusLabel(item.status) }}</Badge>
                            <Badge
                                v-if="item.latest_completed_attempt"
                                :variant="item.latest_completed_attempt.passed ? 'success' : 'danger'"
                            >
                                {{ item.latest_completed_attempt.passed ? 'Aprobado' : 'Desaprobado' }}
                            </Badge>
                        </div>

                        <p v-if="item.latest_completed_attempt" class="text-sm text-text-muted">
                            Último intento completado (#{{ item.latest_completed_attempt.attempt_number }}):
                            <strong class="text-text">
                                {{ item.latest_completed_attempt.score }} / {{ item.total_score }}
                            </strong>
                            · Enviado el {{ formatDateTime(item.latest_completed_attempt.submitted_at) }}
                        </p>
                        <p v-else-if="item.status === 'in_progress'" class="text-sm text-text-muted">
                            El estudiante tiene un intento en curso y aún no ha enviado sus respuestas.
                        </p>
                        <p v-else class="text-sm text-text-muted">
                            El estudiante aún no ha rendido esta evaluación (puntaje máximo: {{ item.total_score }}).
                        </p>
                    </div>

                    <div>
                        <IconButton
                            v-if="item.can_review"
                            icon="view"
                            label="Revisar examen"
                            text="Ver respuestas"
                            show-label
                            variant="primary"
                            :href="`/my/classes/${offering.id}/students/${student.id}/assessments/${item.id}/review`"
                        />
                    </div>
                </div>
            </Card>
        </div>
    </AppLayout>
</template>
