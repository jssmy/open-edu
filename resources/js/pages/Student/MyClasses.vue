<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import CourseCard, { type CourseCardItem } from '@/components/courses/CourseCard.vue';
import Badge from '@/design-system/Badge.vue';
import Button from '@/design-system/Button.vue';
import EmptyState from '@/design-system/EmptyState.vue';
import Pagination from '@/design-system/Pagination.vue';
import ScheduleCalendar from '@/design-system/ScheduleCalendar.vue';
import Select from '@/design-system/Select.vue';
import ProgressBar from '@/components/progress/ProgressBar.vue';
import { notifyError, notifySuccess, requestAlertDialog } from '@/composables/useAlertDialog';
import type { CalendarScheduleBlock } from '@/composables/useScheduleCalendar';

export interface StudentClassItem {
    id: number;
    enrollment_id: number;
    offering_id: number | null;
    course_id: number;
    name: string;
    excerpt: string;
    cover_url: string;
    units_count: number;
    group_code: string;
    modality: string;
    starts_on: string | null;
    ends_on: string | null;
    teachers: { id: number; name: string }[];
    status: 'scheduled' | 'in_progress' | 'finished';
    can_access: boolean;
    is_finished: boolean;
    sessions?: CalendarScheduleBlock[];
    progress: {
        completed_lessons: number;
        total_lessons: number;
        percentage: number;
    };
}

export interface AvailableOfferingSession {
    id: number;
    session_date: string;
    starts_at: string;
    ends_at: string;
    classroom_name?: string | null;
}

export interface AvailableCourseOffering {
    id: number;
    group_code: string;
    starts_on: string | null;
    ends_on: string | null;
    modality: string;
    status: string;
    teacher_name: string;
    is_enrolled: boolean;
    sessions: AvailableOfferingSession[];
}

export interface AvailableCourseItem {
    id: number;
    name: string;
    excerpt: string;
    cover_url: string;
    units_count: number;
    issues_certificate?: boolean;
    teachers: { id: number; name: string }[];
    enrolled_offering_id: number | null;
    offerings: AvailableCourseOffering[];
}

const props = withDefaults(
    defineProps<{
        classes: StudentClassItem[];
        availableCourses?: AvailableCourseItem[];
        filters?: { status?: string };
    }>(),
    {
        availableCourses: () => [],
        filters: () => ({ status: 'in_progress' }),
    },
);

const selectedStatus = ref<string>(props.filters.status || 'in_progress');
const busyOfferingId = ref<number | null>(null);

const statusOptions = [
    { value: 'in_progress', label: 'En curso' },
    { value: 'scheduled', label: 'Próximas a empezar' },
    { value: 'finished', label: 'Finalizadas' },
    { value: 'all', label: 'Todas las clases' },
];

const modalityLabels: Record<string, string> = {
    in_person: 'Presencial',
    virtual: 'Virtual',
    hybrid: 'Híbrida',
};

const filteredClasses = computed(() => {
    if (selectedStatus.value === 'all' || selectedStatus.value === '') {
        return props.classes;
    }

    return props.classes.filter((item) => item.status === selectedStatus.value);
});

const CARDS_PER_PAGE = 10;
const classesPage = ref(1);
const availablePage = ref(1);

watch(selectedStatus, () => {
    classesPage.value = 1;
});

const classesLastPage = computed(() => Math.max(1, Math.ceil(filteredClasses.value.length / CARDS_PER_PAGE)));
const paginatedClasses = computed(() => {
    const start = (classesPage.value - 1) * CARDS_PER_PAGE;
    return filteredClasses.value.slice(start, start + CARDS_PER_PAGE);
});

const availableLastPage = computed(() => Math.max(1, Math.ceil(props.availableCourses.length / CARDS_PER_PAGE)));
const paginatedAvailableCourses = computed(() => {
    const start = (availablePage.value - 1) * CARDS_PER_PAGE;
    return props.availableCourses.slice(start, start + CARDS_PER_PAGE);
});

const calendarBlocks = computed<CalendarScheduleBlock[]>(() =>
    props.classes.flatMap((item) => item.sessions ?? []),
);

function toCourseCardItem(item: StudentClassItem): CourseCardItem {
    return {
        id: item.course_id,
        name: item.name,
        excerpt: item.excerpt,
        cover_url: item.cover_url,
        units_count: item.units_count,
        teachers: item.teachers,
    };
}

function formatDate(dateStr: string | null): string {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    if (parts.length === 3) {
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }
    return dateStr;
}

function enrollInOffering(offeringId: number): void {
    if (busyOfferingId.value !== null) {
        return;
    }

    busyOfferingId.value = offeringId;
    router.post(
        `/my/classes/${offeringId}/enroll`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                void notifySuccess(
                    'Te has inscrito en el curso y actualizado tu horario.',
                    'Inscripción exitosa',
                );
            },
            onError: (errors) => {
                const message =
                    errors.course_offering_id ??
                    errors.course ??
                    errors.general ??
                    'No se pudo completar la inscripción. Inténtalo nuevamente.';
                void notifyError(message, 'Inscripción fallida');
            },
            onFinish: () => {
                busyOfferingId.value = null;
            },
        },
    );
}

async function unenrollFromOffering(item: StudentClassItem): Promise<void> {
    if (!item.offering_id || busyOfferingId.value !== null) {
        return;
    }

    const confirmed = await requestAlertDialog({
        title: 'Desinscribirse del grupo',
        message: `¿Deseas salir del grupo ${item.group_code} de «${item.name}»? Tus sesiones se quitarán del horario y tu avance previo se conservará.`,
        variant: 'warning',
        confirmLabel: 'Sí, desinscribirme',
        cancelLabel: 'Cancelar',
    });

    if (!confirmed) {
        return;
    }

    busyOfferingId.value = item.offering_id;
    router.delete(`/my/classes/${item.offering_id}/unenroll`, {
        preserveScroll: true,
        onFinish: () => {
            busyOfferingId.value = null;
        },
    });
}
</script>

<template>
    <Head title="Mis clases" />
    <AppLayout>
        <div class="space-y-8">
            <header class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold">Mis clases</h1>
                    <p class="mt-1 text-sm text-text-muted">
                        Elige los cursos publicados en Programación Académica sin cruces de horario, consulta tu calendario y estudia a tu ritmo.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <Link href="/my/progress" class="text-sm font-medium text-primary hover:underline">
                        Mi progreso
                    </Link>
                </div>
            </header>

            <section class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex w-full flex-col gap-1 sm:w-64">
                        <label for="filter-status" class="text-xs font-medium text-text-muted">Filtrar mis clases por estado</label>
                        <Select id="filter-status" v-model="selectedStatus" :options="statusOptions" />
                    </div>
                    <div class="text-xs text-text-muted">
                        Mostrando {{ filteredClasses.length }} de {{ classes.length }}
                        {{ classes.length === 1 ? 'clase' : 'clases' }}
                    </div>
                </div>

                <div v-if="classes.length === 0" class="rounded-card border border-border bg-panel">
                    <EmptyState
                        title="Aún no has elegido clases"
                        description="Explora los cursos publicados más abajo y elige un grupo según tu horario disponible."
                    />
                </div>
                <div v-else-if="filteredClasses.length === 0" class="rounded-card border border-border bg-panel">
                    <EmptyState
                        title="No hay clases en este estado"
                        description="Prueba seleccionando otro estado en el filtro superior."
                    />
                </div>
                <ul v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <li v-for="item in paginatedClasses" :key="item.id" class="flex flex-col">
                        <CourseCard :course="toCourseCardItem(item)">
                            <template #badges>
                                <Badge variant="neutral">
                                    Grupo {{ item.group_code }}
                                </Badge>
                                <Badge
                                    :variant="
                                        item.status === 'in_progress'
                                            ? 'success'
                                            : item.status === 'scheduled'
                                              ? 'warning'
                                              : 'neutral'
                                    "
                                >
                                    {{
                                        item.status === 'in_progress'
                                            ? 'En curso'
                                            : item.status === 'scheduled'
                                              ? `Inicia el ${formatDate(item.starts_on)}`
                                              : 'Finalizada'
                                    }}
                                </Badge>
                            </template>

                            <template #meta>
                                <div class="mt-2 space-y-1.5">
                                    <div class="flex items-center justify-between text-xs text-text-muted">
                                        <span>Avance</span>
                                        <span class="font-medium text-text">
                                            {{ item.progress.completed_lessons }} / {{ item.progress.total_lessons }} ({{ item.progress.percentage }}%)
                                        </span>
                                    </div>
                                    <ProgressBar :percentage="item.progress.percentage" />
                                    <div class="flex items-center justify-between pt-1 text-xs text-text-muted">
                                        <span v-if="item.starts_on">Inicio: {{ formatDate(item.starts_on) }}</span>
                                        <span v-if="item.ends_on">Fin: {{ formatDate(item.ends_on) }}</span>
                                    </div>
                                </div>
                            </template>

                            <template #footer>
                                <div class="flex w-full flex-wrap items-center justify-between gap-2">
                                    <Button
                                        v-if="item.offering_id && !item.is_finished"
                                        size="sm"
                                        variant="secondary"
                                        :loading="busyOfferingId === item.offering_id"
                                        :disabled="busyOfferingId !== null"
                                        :data-testid="`unenroll-offering-${item.offering_id}`"
                                        @click="unenrollFromOffering(item)"
                                    >
                                        Desinscribirme
                                    </Button>
                                    <span v-else class="text-xs font-semibold text-primary">
                                        {{ item.progress.percentage }}% de avance
                                    </span>

                                    <div v-if="!item.can_access" class="flex items-center gap-2">
                                        <Button size="sm" variant="secondary" disabled>
                                            Inicia el {{ formatDate(item.starts_on) }}
                                        </Button>
                                    </div>
                                    <Link v-else :href="`/my/courses/${item.course_id}`">
                                        <Button size="sm" :variant="item.is_finished ? 'secondary' : 'primary'">
                                            {{ item.is_finished ? 'Ver contenido (Consulta)' : 'Entrar a Clase' }}
                                        </Button>
                                    </Link>
                                </div>
                            </template>
                        </CourseCard>
                    </li>
                </ul>

                <Pagination
                    v-if="filteredClasses.length > CARDS_PER_PAGE"
                    :page="classesPage"
                    :last-page="classesLastPage"
                    :total="filteredClasses.length"
                    :from="(classesPage - 1) * CARDS_PER_PAGE + 1"
                    :to="Math.min(classesPage * CARDS_PER_PAGE, filteredClasses.length)"
                    @change="(p: number) => (classesPage = p)"
                />
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold">Mi horario</h2>
                <ScheduleCalendar :blocks="calendarBlocks" :editable="false" title="Calendario de mis clases" />
            </section>

            <section class="space-y-4" data-testid="available-scheduled-courses">
                <div>
                    <h2 class="text-lg font-semibold">Cursos publicados disponibles</h2>
                    <p class="text-sm text-text-muted">
                        Selecciona el grupo y horario que mejor se adapte a tu disponibilidad. El sistema valida automáticamente que no haya cruces.
                    </p>
                </div>

                <div v-if="availableCourses.length === 0" class="rounded-card border border-border bg-panel">
                    <EmptyState
                        title="No hay cursos publicados en programación académica"
                        description="Cuando se publique una programación académica para estudiantes, aparecerá aquí."
                    />
                </div>

                <div v-else class="grid gap-4 lg:grid-cols-2">
                    <article
                        v-for="course in paginatedAvailableCourses"
                        :key="course.id"
                        class="flex flex-col gap-4 rounded-card border border-border bg-panel p-5 shadow-card"
                        :data-testid="`available-course-${course.id}`"
                    >
                        <div class="flex items-start gap-4">
                            <img
                                :src="course.cover_url"
                                :alt="course.name"
                                class="h-16 w-24 shrink-0 rounded-control object-cover"
                            />
                            <div class="min-w-0 flex-1">
                                <h3 class="font-semibold text-text">{{ course.name }}</h3>
                                <p class="mt-1 line-clamp-2 text-xs text-text-muted">{{ course.excerpt }}</p>
                            </div>
                        </div>

                        <ul class="space-y-3">
                            <li
                                v-for="offering in course.offerings"
                                :key="offering.id"
                                class="rounded-control border border-border bg-surface/60 p-3"
                                :data-testid="`available-offering-${offering.id}`"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <Badge variant="neutral">Grupo {{ offering.group_code }}</Badge>
                                        <Badge variant="neutral">{{ modalityLabels[offering.modality] ?? offering.modality }}</Badge>
                                        <span class="text-xs text-text-muted">
                                            {{ offering.teacher_name || 'Docente asignado' }}
                                        </span>
                                    </div>
                                    <Badge v-if="offering.is_enrolled" variant="success">Inscrito</Badge>
                                    <Button
                                        v-else
                                        size="sm"
                                        variant="primary"
                                        :loading="busyOfferingId === offering.id"
                                        :disabled="busyOfferingId !== null || course.enrolled_offering_id !== null"
                                        :data-testid="`enroll-offering-${offering.id}`"
                                        @click="enrollInOffering(offering.id)"
                                    >
                                        {{ course.enrolled_offering_id !== null ? 'Ya inscrito en otro grupo' : 'Elegir grupo' }}
                                    </Button>
                                </div>
                                <div class="mt-2 text-xs text-text-muted">
                                    Vigencia: {{ formatDate(offering.starts_on) }} – {{ formatDate(offering.ends_on) }}
                                </div>
                                <ul v-if="offering.sessions.length > 0" class="mt-2 space-y-1 text-xs text-text-muted">
                                    <li v-for="session in offering.sessions" :key="session.id">
                                        {{ formatDate(session.session_date) }} · {{ session.starts_at }} – {{ session.ends_at }}
                                        <span v-if="session.classroom_name">[{{ session.classroom_name }}]</span>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </article>
                </div>

                <Pagination
                    v-if="availableCourses.length > CARDS_PER_PAGE"
                    :page="availablePage"
                    :last-page="availableLastPage"
                    :total="availableCourses.length"
                    :from="(availablePage - 1) * CARDS_PER_PAGE + 1"
                    :to="Math.min(availablePage * CARDS_PER_PAGE, availableCourses.length)"
                    @change="(p: number) => (availablePage = p)"
                />
            </section>
        </div>
    </AppLayout>
</template>
