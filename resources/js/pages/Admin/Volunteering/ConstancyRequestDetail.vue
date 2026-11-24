<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/design-system/Badge.vue';
import Button from '@/design-system/Button.vue';
import Card from '@/design-system/Card.vue';
import FormField from '@/design-system/FormField.vue';
import Modal from '@/design-system/Modal.vue';
import Textarea from '@/design-system/Textarea.vue';
import { requestAlertDialog } from '@/composables/useAlertDialog';

interface RequestDetail {
    id: number;
    status: 'pending' | 'approved' | 'rejected';
    rejection_reason: string | null;
    submitted_at: string;
    reviewed_at: string | null;
    reviewer_name: string | null;
    teacher: { id: number; name: string; email: string };
    offering: {
        id: number;
        course_name: string;
        group_code: string;
        starts_on: string | null;
        ends_on: string | null;
        total_hours?: number;
    };
    constancy: { id: number; code: string; total_hours?: number; file_url: string; issued_at: string } | null;
}

const props = defineProps<{
    requestDetail: RequestDetail;
}>();

const rejectModalOpen = ref(false);
const approving = ref(false);

const rejectForm = useForm({
    rejection_reason: '',
});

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

async function approveRequest(): Promise<void> {
    const confirmed = await requestAlertDialog({
        variant: 'success',
        title: 'Aprobar solicitud y emitir constancia',
        message: `¿Confirmas la aprobación de la constancia de voluntariado para ${props.requestDetail.teacher.name} por el curso "${props.requestDetail.offering.course_name}"?`,
        confirmLabel: 'Aprobar y emitir PDF',
        cancelLabel: 'Cancelar',
    });

    if (!confirmed) {
        return;
    }

    approving.value = true;
    router.post(
        `/admin/volunteering/requests/${props.requestDetail.id}/approve`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                approving.value = false;
            },
        },
    );
}

function submitReject(): void {
    rejectForm.post(`/admin/volunteering/requests/${props.requestDetail.id}/reject`, {
        preserveScroll: true,
        onSuccess: () => {
            rejectModalOpen.value = false;
            rejectForm.reset();
        },
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Detalle de Solicitud de Constancia" />
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <Link
                        href="/admin/volunteering/requests"
                        class="text-sm font-medium text-primary hover:underline"
                    >
                        ← Volver a solicitudes
                    </Link>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight">
                        Solicitud #{{ requestDetail.id }} — {{ requestDetail.teacher.name }}
                    </h1>
                </div>

                <Badge :variant="statusVariant(requestDetail.status)">
                    {{ statusLabel(requestDetail.status) }}
                </Badge>
            </div>

            <Card class="w-full p-5 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                    <h2 class="text-base font-semibold text-text">Resumen de la Solicitud</h2>
                    <span class="text-xs text-text-muted">
                        Enviada el {{ new Date(requestDetail.submitted_at).toLocaleDateString('es-PE') }}
                    </span>
                </div>

                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 text-sm">
                    <div class="rounded-control bg-surface/60 p-3">
                        <dt class="text-xs text-text-muted">Docente voluntario</dt>
                        <dd class="mt-1 font-medium text-text">{{ requestDetail.teacher.name }}</dd>
                        <dd class="text-xs text-text-muted truncate">{{ requestDetail.teacher.email }}</dd>
                    </div>
                    <div class="rounded-control bg-surface/60 p-3">
                        <dt class="text-xs text-text-muted">Curso dictado</dt>
                        <dd class="mt-1 font-medium text-text">{{ requestDetail.offering.course_name }}</dd>
                        <dd class="text-xs text-text-muted">Grupo {{ requestDetail.offering.group_code }}</dd>
                    </div>
                    <div class="rounded-control bg-surface/60 p-3">
                        <dt class="text-xs text-text-muted">Período programado</dt>
                        <dd class="mt-1 font-medium text-text">
                            {{ requestDetail.offering.starts_on ?? '—' }} al {{ requestDetail.offering.ends_on ?? '—' }}
                        </dd>
                    </div>
                    <div class="rounded-control bg-surface/60 p-3">
                        <dt class="text-xs text-text-muted">Horas dictadas</dt>
                        <dd class="mt-1 text-base font-semibold text-primary">
                            {{ requestDetail.constancy?.total_hours ?? requestDetail.offering.total_hours ?? 0 }} horas
                        </dd>
                    </div>
                </dl>

                <div
                    v-if="requestDetail.status === 'pending'"
                    class="flex flex-wrap items-center justify-end gap-2 border-t border-border pt-4"
                >
                    <Button variant="danger" @click="rejectModalOpen = true">Rechazar solicitud</Button>
                    <Button :disabled="approving" @click="approveRequest">
                        {{ approving ? 'Emitiendo...' : 'Aprobar y emitir constancia' }}
                    </Button>
                </div>

                <div
                    v-else-if="requestDetail.status === 'approved' && requestDetail.constancy"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-control border border-border bg-surface/60 p-3.5 text-sm"
                >
                    <div>
                        <p class="font-medium text-success">Constancia emitida</p>
                        <p class="text-xs text-text-muted">Código: {{ requestDetail.constancy.code }}</p>
                    </div>
                    <a
                        :href="`/volunteering/constancies/${requestDetail.constancy.id}/download`"
                        class="inline-flex items-center justify-center rounded-control bg-primary px-4 py-2 text-sm font-medium text-white hover:opacity-95"
                    >
                        Descargar Constancia PDF
                    </a>
                </div>

                <div
                    v-else-if="requestDetail.status === 'rejected'"
                    class="space-y-1 rounded-control border border-danger/30 bg-danger-soft p-3.5 text-sm"
                >
                    <p class="font-medium text-danger">Motivo de rechazo</p>
                    <p class="text-text">{{ requestDetail.rejection_reason }}</p>
                </div>
            </Card>
        </div>

        <Modal :open="rejectModalOpen" title="Rechazar solicitud de constancia" @close="rejectModalOpen = false">
            <form class="space-y-4" @submit.prevent="submitReject">
                <FormField id="rejection_reason" label="Motivo del rechazo" :error="rejectForm.errors.rejection_reason">
                    <Textarea
                        id="rejection_reason"
                        v-model="rejectForm.rejection_reason"
                        :rows="4"
                        placeholder="Indica el motivo por el cual se rechaza la solicitud..."
                    />
                </FormField>
                <div class="flex justify-end gap-2">
                    <Button type="button" variant="secondary" @click="rejectModalOpen = false">Cancelar</Button>
                    <Button type="submit" variant="danger" :disabled="rejectForm.processing">Confirmar rechazo</Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
