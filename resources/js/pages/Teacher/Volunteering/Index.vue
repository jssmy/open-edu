<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Alert from '@/design-system/Alert.vue';
import Badge from '@/design-system/Badge.vue';
import Card from '@/design-system/Card.vue';
import EmptyState from '@/design-system/EmptyState.vue';

interface FinishedOfferingItem {
    offering_id: number;
    course_id: number;
    course_name: string;
    group_code: string;
    starts_on: string | null;
    ends_on: string | null;
    effective_status: string;
    total_hours?: number;
    total_lessons?: number;
    completed_lessons?: number;
    latest_request: {
        id: number;
        status: 'pending' | 'approved' | 'rejected';
        rejection_reason: string | null;
        submitted_at: string;
        reviewed_at: string | null;
        constancy: {
            id: number;
            code: string;
            issued_at: string;
            download_url: string;
        } | null;
    } | null;
}

defineProps<{
    offerings: FinishedOfferingItem[];
}>();

const page = usePage<{ flash?: { survey_notice?: boolean } }>();
const showSurveyNotice = computed(() => Boolean(page.props.flash?.survey_notice));

function statusLabel(status: string): string {
    return (
        {
            pending: 'Pendiente de aprobación',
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
</script>

<template>
    <AppLayout>
        <Head title="Constancias de Voluntariado" />
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Constancias de Voluntariado</h1>
                <p class="mt-1 text-sm text-text-muted">
                    Al finalizar el dictado de un curso programado, completa la encuesta de experiencia con la ONG para
                    solicitar tu constancia de voluntariado.
                </p>
            </div>

            <Alert v-if="showSurveyNotice" variant="info" title="Encuesta anónima — Tu solicitud fue registrada">
                La encuesta que acabas de responder para la ONG es completamente anónima y no influye en la emisión
                ni aprobación de tu certificado o constancia de voluntariado.
            </Alert>

            <EmptyState
                v-if="offerings.length === 0"
                title="Aún no tienes cursos programados finalizados"
                description="Cuando culmines un curso programado asignado como docente, aparecerá aquí para que puedas completar la encuesta y solicitar tu constancia."
            />

            <div v-else class="grid grid-cols-1 gap-4">
                <Card v-for="item in offerings" :key="item.offering_id" class="w-full p-6 flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold text-text">{{ item.course_name }}</h2>
                                <p class="text-xs text-text-muted">Grupo {{ item.group_code }}</p>
                            </div>
                            <Badge v-if="item.latest_request" :variant="statusVariant(item.latest_request.status)">
                                {{ statusLabel(item.latest_request.status) }}
                            </Badge>
                            <Badge v-else variant="neutral">Encuesta pendiente</Badge>
                        </div>

                        <p class="text-sm text-text-muted">
                            Período dictado: {{ item.starts_on ?? '—' }} al {{ item.ends_on ?? '—' }}
                            <span v-if="(item.total_hours ?? 0) > 0" class="ml-2 font-medium text-text">
                                · {{ item.total_hours }} h
                            </span>
                            <span v-if="(item.total_lessons ?? 0) > 0" class="ml-2 font-medium text-success">
                                · {{ item.completed_lessons }}/{{ item.total_lessons }} lecciones dictadas (100%)
                            </span>
                        </p>

                        <div
                            v-if="item.latest_request?.status === 'rejected' && item.latest_request.rejection_reason"
                            class="rounded-control border border-danger/30 bg-danger-soft p-3 text-xs text-text"
                        >
                            <span class="font-semibold text-danger">Motivo de rechazo:</span>
                            {{ item.latest_request.rejection_reason }}
                        </div>
                    </div>

                    <div class="pt-2">
                        <a
                            v-if="item.latest_request?.status === 'approved' && item.latest_request.constancy"
                            :href="item.latest_request.constancy.download_url"
                            class="inline-flex items-center justify-center rounded-control bg-primary px-4 py-2 text-sm font-medium text-white hover:opacity-95"
                        >
                            Descargar Constancia PDF ({{ item.latest_request.constancy.code }})
                        </a>

                        <span
                            v-else-if="item.latest_request?.status === 'pending'"
                            class="text-sm text-text-muted"
                        >
                            Tu solicitud está siendo revisada por administración.
                        </span>

                        <Link
                            v-else
                            :href="`/teacher/volunteering/offerings/${item.offering_id}/survey`"
                            class="inline-flex items-center justify-center rounded-control bg-primary px-4 py-2 text-sm font-medium text-white hover:opacity-95"
                        >
                            {{
                                item.latest_request?.status === 'rejected'
                                    ? 'Responder encuesta nuevamente'
                                    : 'Responder encuesta y solicitar constancia'
                            }}
                        </Link>
                    </div>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
