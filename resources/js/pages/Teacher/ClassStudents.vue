<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/design-system/Badge.vue';
import Button from '@/design-system/Button.vue';
import EmptyState from '@/design-system/EmptyState.vue';
import IconButton from '@/design-system/IconButton.vue';
import Input from '@/design-system/Input.vue';
import Pagination from '@/design-system/Pagination.vue';
import Table from '@/design-system/Table.vue';
import { useListFilters } from '@/services/listFilters';

interface ClassStudentRow {
    student_id: number;
    name: string;
    email: string;
    document_number: string | null;
    enrolled_at: string | null;
    progress_percentage: number;
    completed_assessments_count: number;
    published_assessments_count: number;
}

interface PageMeta {
    page: number;
    last_page: number;
    total: number;
    from: number;
    to: number;
}

const props = defineProps<{
    offering: {
        id: number;
        group_code: string;
        modality: string;
        starts_on: string | null;
        ends_on: string | null;
        course: {
            id: number;
            name: string;
        };
    };
    students: {
        data: ClassStudentRow[];
        meta: PageMeta;
    };
    filters: {
        q: string;
    };
    publishedAssessmentsCount: number;
}>();

const { filters, goToPage, reset } = useListFilters(`/my/classes/${props.offering.id}/students`, {
    q: props.filters.q ?? '',
});

const hasFilters = computed(() => filters.q !== '');

const columns = [
    { key: 'name', label: 'Estudiante' },
    { key: 'document_number', label: 'Documento' },
    { key: 'enrolled_at', label: 'Fecha de inscripción' },
    { key: 'progress_percentage', label: 'Avance del curso' },
    { key: 'assessments_summary', label: 'Exámenes rendidos' },
    { key: 'actions', label: 'Acciones' },
];

function formatDate(dateString: string | null): string {
    if (!dateString) {
        return '—';
    }
    return new Date(dateString).toLocaleDateString();
}
</script>

<template>
    <Head :title="`Alumnos · ${offering.course.name}`" />
    <AppLayout>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs text-text-muted">
                    <Link href="/my/classes" class="hover:text-text hover:underline">Mis Clases</Link>
                    <span>/</span>
                    <Link :href="`/my/classes/${offering.id}/viewer`" class="hover:text-text hover:underline">
                        {{ offering.course.name }} ({{ offering.group_code }})
                    </Link>
                    <span>/</span>
                    <span>Alumnos</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-text sm:text-3xl">Alumnos Inscritos</h1>
                <p class="mt-1 text-sm text-text-muted">
                    {{ offering.course.name }} · Grupo {{ offering.group_code }} · {{ offering.modality }}
                </p>
            </div>
            <Link :href="`/my/classes/${offering.id}/viewer`">
                <Button variant="secondary" size="sm">Volver a la clase</Button>
            </Link>
        </div>

        <form class="mb-4 flex flex-wrap items-end gap-3" role="search" @submit.prevent="goToPage(1)">
            <div class="min-w-56 flex-1">
                <label for="filter-q" class="mb-1 block text-xs text-text-muted">Buscar estudiante</label>
                <Input id="filter-q" v-model="filters.q" placeholder="Nombre, correo o documento" />
            </div>
            <IconButton icon="search" label="Buscar" type="submit" variant="primary" />
            <IconButton v-if="hasFilters" icon="clear" label="Limpiar búsqueda" @click="reset" />
        </form>

        <div v-if="students.data.length === 0" class="rounded-card border border-border bg-panel">
            <EmptyState
                :title="hasFilters ? 'Sin resultados para tu búsqueda' : 'Aún no hay alumnos inscritos en esta clase'"
                :description="
                    hasFilters
                        ? 'Intenta con otro nombre, correo o número de documento.'
                        : 'Cuando los estudiantes se inscriban en esta clase aparecerán aquí.'
                "
            >
                <template v-if="hasFilters" #action>
                    <Button variant="secondary" size="sm" @click="reset">Limpiar filtros</Button>
                </template>
            </EmptyState>
        </div>

        <template v-else>
            <Table :columns="columns" :rows="students.data as unknown as Record<string, unknown>[]">
                <template #cell-name="{ row }">
                    <div>
                        <div class="font-medium text-text">{{ row.name }}</div>
                        <div class="text-xs text-text-muted">{{ row.email }}</div>
                    </div>
                </template>

                <template #cell-document_number="{ row }">
                    <span class="text-sm text-text">{{ row.document_number ?? '—' }}</span>
                </template>

                <template #cell-enrolled_at="{ row }">
                    <span class="text-sm text-text-muted">{{ formatDate(row.enrolled_at as string | null) }}</span>
                </template>

                <template #cell-progress_percentage="{ row }">
                    <div class="flex items-center gap-2">
                        <div class="h-2 w-24 overflow-hidden rounded-full bg-surface">
                            <div
                                class="h-full rounded-full bg-primary transition-all"
                                :style="{ width: `${row.progress_percentage}%` }"
                            />
                        </div>
                        <span class="text-xs font-medium text-text">{{ row.progress_percentage }}%</span>
                    </div>
                </template>

                <template #cell-assessments_summary="{ row }">
                    <Badge
                        v-if="publishedAssessmentsCount > 0"
                        :variant="
                            Number(row.completed_assessments_count) >= Number(row.published_assessments_count)
                                ? 'success'
                                : 'neutral'
                        "
                    >
                        {{ row.completed_assessments_count }} / {{ row.published_assessments_count }} rendidos
                    </Badge>
                    <span v-else class="text-xs text-text-muted">Sin evaluaciones</span>
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex items-center gap-2">
                        <IconButton
                            icon="view"
                            label="Ver exámenes"
                            variant="primary"
                            :href="`/my/classes/${offering.id}/students/${row.student_id}/assessments`"
                        />
                    </div>
                </template>
            </Table>

            <div class="mt-4">
                <Pagination
                    :page="students.meta.page"
                    :last-page="students.meta.last_page"
                    :total="students.meta.total"
                    :from="students.meta.from"
                    :to="students.meta.to"
                    @change="goToPage"
                />
            </div>
        </template>
    </AppLayout>
</template>
