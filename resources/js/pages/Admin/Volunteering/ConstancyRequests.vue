<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/design-system/Badge.vue';
import Button from '@/design-system/Button.vue';
import Card from '@/design-system/Card.vue';
import EmptyState from '@/design-system/EmptyState.vue';
import Input from '@/design-system/Input.vue';
import Pagination from '@/design-system/Pagination.vue';
import Select from '@/design-system/Select.vue';
import Table, { type Column } from '@/design-system/Table.vue';
import IconButton from '@/design-system/IconButton.vue';
import { useListFilters } from '@/services/listFilters';

interface ConstancyRequestRow {
    id: number;
    status: 'pending' | 'approved' | 'rejected';
    teacher_id: number;
    teacher_name: string;
    teacher_email: string;
    course_offering_id: number;
    course_name: string;
    group_code: string;
    starts_on: string | null;
    ends_on: string | null;
    submitted_at: string;
    reviewed_at: string | null;
    constancy_id: number | null;
    constancy_code: string | null;
}

interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

const props = defineProps<{
    requests: ConstancyRequestRow[];
    meta: PaginationMeta;
    filters: { q: string; status: string };
}>();

const { filters, goToPage, reset } = useListFilters('/admin/volunteering/requests', {
    q: props.filters.q ?? '',
    status: props.filters.status ?? '',
});

const statusOptions = [
    { value: '', label: 'Todos los estados' },
    { value: 'pending', label: 'Pendiente' },
    { value: 'approved', label: 'Aprobada' },
    { value: 'rejected', label: 'Rechazada' },
];

const hasActiveFilters = computed(() => Boolean(filters.q.trim() || filters.status));

const columns: Column[] = [
    { key: 'teacher', label: 'Docente' },
    { key: 'course', label: 'Curso programado' },
    { key: 'period', label: 'Período' },
    { key: 'submitted_at', label: 'Fecha solicitud' },
    { key: 'status', label: 'Estado' },
    { key: 'actions', label: 'Acciones' },
];

function statusLabel(status: string): string {
    return (
        {
            pending: 'Pendiente',
            approved: 'Aprobada',
            rejected: 'Rechazada',
        }[status] ?? status
    );
}

function statusVariant(status: string): 'warning' | 'success' | 'danger' | 'neutral' {
    if (status === 'pending') return 'warning';
    if (status === 'approved') return 'success';
    if (status === 'rejected') return 'danger';
    return 'neutral';
}

function formatDate(iso: string | null): string {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('es-PE', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Solicitudes de Constancia" />
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Solicitudes de Constancia de Voluntariado</h1>
                <p class="mt-1 text-sm text-text-muted">
                    Revisa las encuestas respondidas por los docentes al culminar un curso programado y aprueba o
                    rechaza la emisión de su constancia de voluntariado.
                </p>
            </div>

            <Card class="p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="min-w-[240px] flex-1">
                        <Input
                            id="requests-search"
                            v-model="filters.q"
                            placeholder="Buscar por docente, correo, curso o grupo..."
                        />
                    </div>
                    <div class="w-48">
                        <Select id="requests-status" v-model="filters.status" :options="statusOptions" />
                    </div>
                    <Button v-if="hasActiveFilters" variant="secondary" @click="reset">Limpiar filtros</Button>
                </div>
            </Card>

            <Table :columns="columns" :rows="requests as unknown as Record<string, unknown>[]">
                <template #cell-teacher="{ row }">
                    <div class="font-medium text-text">{{ row.teacher_name }}</div>
                    <div class="text-xs text-text-muted">{{ row.teacher_email }}</div>
                </template>

                <template #cell-course="{ row }">
                    <div class="font-medium text-text">{{ row.course_name }}</div>
                    <div class="text-xs text-text-muted">{{ row.group_code }}</div>
                </template>

                <template #cell-period="{ row }">
                    <span class="text-xs text-text-muted">
                        {{ row.starts_on ?? '—' }} al {{ row.ends_on ?? '—' }}
                    </span>
                </template>

                <template #cell-submitted_at="{ row }">
                    {{ formatDate(row.submitted_at as string) }}
                </template>

                <template #cell-status="{ row }">
                    <Badge :variant="statusVariant(row.status as string)">
                        {{ statusLabel(row.status as string) }}
                    </Badge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex items-center gap-1.5">
                        <IconButton
                            icon="view"
                            label="Revisar solicitud y encuesta"
                            variant="primary"
                            :href="`/admin/volunteering/requests/${row.id}`"
                        />
                    </div>
                </template>

                <template #empty>
                    <EmptyState
                        class="m-4"
                        :title="hasActiveFilters ? 'Sin resultados para los filtros' : 'Sin solicitudes registradas'"
                        :description="
                            hasActiveFilters
                                ? 'Prueba cambiando los criterios de búsqueda o el filtro de estado.'
                                : 'Aún no hay docentes que hayan enviado solicitudes de constancia de voluntariado.'
                        "
                    />
                </template>
            </Table>

            <Pagination
                :page="meta.current_page"
                :last-page="meta.last_page"
                :total="meta.total"
                :from="meta.from ?? 0"
                :to="meta.to ?? 0"
                @change="goToPage"
            />
        </div>
    </AppLayout>
</template>
