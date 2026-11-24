<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Alert from '@/design-system/Alert.vue';
import Badge from '@/design-system/Badge.vue';
import Card from '@/design-system/Card.vue';
import EmptyState from '@/design-system/EmptyState.vue';
import Pagination from '@/design-system/Pagination.vue';
import ProgressBar from '@/components/progress/ProgressBar.vue';

interface StudentResult {
    assessment_id: number;
    assessment_title: string;
    attempt_number: number;
    score: number;
    total_score: number;
    passed: boolean;
    submitted_at: string;
}

interface CourseProgress {
    course_id: number;
    course_name: string;
    course_status: string;
    course_deleted: boolean;
    enrollment_status: 'active' | 'suspended' | 'cancelled';
    completed_lessons: number;
    total_lessons: number;
    percentage: number;
    can_study: boolean;
    results: StudentResult[];
}

defineProps<{
    courses: CourseProgress[];
    meta?: {
        page: number;
        last_page: number;
        total: number;
        from: number;
        to: number;
    };
}>();

function goToPage(page: number): void {
    router.get('/my/progress', { page: String(page) }, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head title="Mi progreso" />
    <AppLayout>
        <main class="flex flex-col gap-6">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-semibold">Mi progreso</h1>
                <Link href="/my/classes" class="text-sm text-primary hover:underline">Mis clases</Link>
            </header>

            <EmptyState
                v-if="courses.length === 0"
                title="Aún no tienes cursos"
                description="Tus inscripciones y avances aparecerán aquí."
            />
            <div v-else class="space-y-5">
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <Card v-for="course in courses" :key="course.course_id" class="flex flex-col gap-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="truncate text-sm font-semibold text-text">{{ course.course_name }}</h2>
                                    <Badge
                                        :variant="
                                            course.enrollment_status === 'active'
                                                ? 'success'
                                                : course.enrollment_status === 'suspended'
                                                  ? 'warning'
                                                  : 'neutral'
                                        "
                                    >
                                        {{ course.enrollment_status }}
                                    </Badge>
                                </div>
                            </div>
                            <Link
                                v-if="course.can_study"
                                :href="`/my/courses/${course.course_id}`"
                                class="shrink-0 text-xs font-medium text-primary hover:underline"
                            >
                                Continuar →
                            </Link>
                        </div>

                        <Alert v-if="course.course_deleted" variant="warning">
                            Este curso ya no está disponible; se conserva el historial.
                        </Alert>

                        <div class="space-y-1.5">
                            <div class="flex justify-between gap-2 text-xs text-text-muted">
                                <span>{{ course.completed_lessons }} de {{ course.total_lessons }} lecciones</span>
                                <span class="font-semibold text-text">{{ course.percentage }}%</span>
                            </div>
                            <ProgressBar :percentage="course.percentage" />
                        </div>

                        <div v-if="course.results.length > 0" class="space-y-1.5 border-t border-border pt-2.5">
                            <h3 class="text-xs font-semibold text-text-muted">Evaluaciones</h3>
                            <ul class="space-y-1">
                                <li
                                    v-for="result in course.results"
                                    :key="`${result.assessment_id}-${result.attempt_number}`"
                                    class="flex items-center justify-between gap-2 rounded-control bg-surface/60 px-2.5 py-1.5 text-xs"
                                >
                                    <span class="min-w-0 flex-1 truncate font-medium text-text">
                                        {{ result.assessment_title }}
                                    </span>
                                    <span class="shrink-0 text-text-muted">
                                        {{ result.score }}/{{ result.total_score }}
                                    </span>
                                    <Badge :variant="result.passed ? 'success' : 'danger'">
                                        {{ result.passed ? 'Aprobado' : 'No aprobado' }}
                                    </Badge>
                                </li>
                            </ul>
                        </div>
                    </Card>
                </div>

                <Pagination
                    v-if="meta"
                    :page="meta.page"
                    :last-page="meta.last_page"
                    :total="meta.total"
                    :from="meta.from"
                    :to="meta.to"
                    @change="goToPage"
                />
            </div>
        </main>
    </AppLayout>
</template>
