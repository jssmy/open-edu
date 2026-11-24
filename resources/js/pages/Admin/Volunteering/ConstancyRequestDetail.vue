<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Alert from '@/design-system/Alert.vue';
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
    };
    constancy: { id: number; code: string; file_url: string; issued_at: string } | null;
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

            <div class="grid gap-6 lg:grid-cols-3">
                <Card class="p-6 space-y-3">
                    <h2 class="text-base font-semibold">Datos del Curso y Docente</h2>
                    <dl class="space-y-2 text-sm">
                        <div>
                            <dt class="text-text-muted">Docente voluntario</dt>
                            <dd class="font-medium">{{ requestDetail.teacher.name }}</dd>
                            <dd class="text-xs text-text-muted">{{ requestDetail.teacher.email }}</dd>
                        </div>
                        <div>
                            <dt class="text-text-muted">Curso dictado</dt>
                            <dd class="font-medium">
                                {{ requestDetail.offering.course_name }} ({{ requestDetail.offering.group_code }})
                            </dd>
                        </div>
                        <div>
                            <dt class="text-text-muted">Período programado</dt>
                            <dd>
                                {{ requestDetail.offering.starts_on ?? '—' }} al
                                {{ requestDetail.offering.ends_on ?? '—' }}
                            </dd>
                        </div>
                    </dl>

                    <div v-if="requestDetail.status === 'pending'" class="flex flex-col gap-2 pt-3">
                        <Button :disabled="approving" @click="approveRequest">
                            {{ approving ? 'Emitiendo...' : 'Aprobar y emitir constancia' }}
                        </Button>
                        <Button variant="danger" @click="rejectModalOpen = true">Rechazar solicitud</Button>
                    </div>

                    <div
                        v-else-if="requestDetail.status === 'approved' && requestDetail.constancy"
                        class="space-y-2 rounded-control border border-border bg-surface p-3 text-sm"
                    >
                        <p class="font-medium text-success">Constancia emitida</p>
                        <p class="text-xs text-text-muted">Código: {{ requestDetail.constancy.code }}</p>
                        <a
                            :href="`/volunteering/constancies/${requestDetail.constancy.id}/download`"
                            class="inline-flex w-full items-center justify-center rounded-control bg-primary px-4 py-2 text-sm font-medium text-white hover:opacity-95"
                        >
                            Descargar Constancia PDF
                        </a>
                    </div>

                    <div
                        v-else-if="requestDetail.status === 'rejected'"
                        class="space-y-1 rounded-control border border-danger/30 bg-danger-soft p-3 text-sm"
                    >
                        <p class="font-medium text-danger">Motivo de rechazo</p>
                        <p class="text-text">{{ requestDetail.rejection_reason }}</p>
                    </div>
                </Card>

                <Card class="lg:col-span-2 p-6 space-y-4">
                    <h2 class="text-base font-semibold">Encuesta de Experiencia ONG</h2>
                    <Alert variant="info" title="Encuesta anónima">
                        Las respuestas de la encuesta sobre la ONG son anónimas y no se muestran vinculadas a la
                        identidad del docente ni influyen en la aprobación de la constancia.
                    </Alert>
                    <div>
                        <Link
                            href="/admin/volunteering/responses"
                            class="text-sm font-medium text-primary hover:underline"
                        >
                            Ver respuestas anónimas de la encuesta ONG →
                        </Link>
                    </div>
                </Card>
            </div>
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
