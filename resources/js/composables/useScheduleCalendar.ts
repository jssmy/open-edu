import { computed, ref } from 'vue';

export interface CalendarScheduleBlock {
    id?: number;
    scheduleId: number;
    enrollmentId?: number;
    sessionId?: number;
    blockIndex: number;
    title?: string;
    groupCode?: string;
    courseId?: number;
    courseName: string;
    teacherId?: number;
    teacherName: string;
    modality: 'in_person' | 'virtual' | 'hybrid';
    classroomName: string | null;
    meetingUrl?: string | null;
    sessionDate?: string; // YYYY-MM-DD
    dayOfWeek: number; // 1 = Lunes .. 7 = Domingo
    startsAt: string; // HH:MM
    endsAt: string; // HH:MM
    status?: string;
    readOnly?: boolean;
}

export interface CourseColorLegendItem {
    key: string;
    courseName: string;
    backgroundColor: string;
    borderColor: string;
}

export type TeacherColorLegendItem = CourseColorLegendItem;

const COURSE_COLOR_PALETTE: ReadonlyArray<{ backgroundColor: string; borderColor: string }> = [
    { backgroundColor: '#1d4ed8', borderColor: '#1e40af' }, // Blue
    { backgroundColor: '#047857', borderColor: '#065f46' }, // Emerald
    { backgroundColor: '#b45309', borderColor: '#92400e' }, // Amber
    { backgroundColor: '#7c3aed', borderColor: '#6d28d9' }, // Violet
    { backgroundColor: '#be123c', borderColor: '#9f1239' }, // Rose
    { backgroundColor: '#0e7490', borderColor: '#155e75' }, // Cyan
    { backgroundColor: '#4338ca', borderColor: '#3730a3' }, // Indigo
    { backgroundColor: '#a21caf', borderColor: '#86198f' }, // Fuchsia
    { backgroundColor: '#c2410c', borderColor: '#9a3412' }, // Orange
    { backgroundColor: '#15803d', borderColor: '#166534' }, // Green
];

const TEACHER_COLOR_PALETTE: ReadonlyArray<{ backgroundColor: string; borderColor: string }> = [
    ...COURSE_COLOR_PALETTE,
    { backgroundColor: '#0f766e', borderColor: '#115e59' }, // Teal
    { backgroundColor: '#6b21a8', borderColor: '#581c87' }, // Purple
];

const NEUTRAL_TEACHER_COLOR = { backgroundColor: '#475569', borderColor: '#334155' };

function teacherPaletteColor(teacherId?: number, teacherName?: string): { backgroundColor: string; borderColor: string } {
    if (teacherId && teacherId > 0) {
        return TEACHER_COLOR_PALETTE[Math.abs(teacherId) % TEACHER_COLOR_PALETTE.length];
    }

    const normalized = (teacherName ?? '').trim();
    if (normalized === '' || normalized === 'Sin docente') {
        return NEUTRAL_TEACHER_COLOR;
    }

    let hash = 0;
    for (let i = 0; i < normalized.length; i += 1) {
        hash = (hash * 31 + normalized.charCodeAt(i)) >>> 0;
    }
    return TEACHER_COLOR_PALETTE[hash % TEACHER_COLOR_PALETTE.length];
}

export interface CalendarSelection {
    dayOfWeek: number;
    startsAt: string;
    endsAt: string;
}

export interface CalendarBlockMove {
    scheduleId: number;
    blockIndex: number;
    dayOfWeek: number;
    startsAt: string;
    endsAt: string;
    revert: () => void;
}

const REFERENCE_MONDAY = '2026-11-02'; // 2026-11-02 es lunes

export function dateForIsoDay(dayOfWeek: number): string {
    const day = Math.min(7, Math.max(1, dayOfWeek));
    const dateNumber = 1 + day;
    return `2026-11-${String(dateNumber).padStart(2, '0')}`;
}

export function isoDayFromDate(date: Date): number {
    const jsDay = date.getDay();
    return jsDay === 0 ? 7 : jsDay;
}

export function formatTimeFromDate(date: Date): string {
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${hours}:${minutes}`;
}

export function formatIsoDate(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

export function useScheduleCalendar(
    blocks: () => CalendarScheduleBlock[],
    editable = true,
    colorBy: 'course' | 'teacher' = 'course',
) {
    const currentView = ref<'timeGridWeek' | 'timeGridDay' | 'dayGridMonth'>('timeGridWeek');

    const courseColorMap = computed(() => {
        const map = new Map<string, CourseColorLegendItem>();
        for (const block of blocks()) {
            const key = block.courseId ? `id:${block.courseId}` : `name:${block.courseName || 'Curso'}`;
            if (!map.has(key)) {
                const paletteColor = COURSE_COLOR_PALETTE[map.size % COURSE_COLOR_PALETTE.length];
                map.set(key, {
                    key,
                    courseName: block.courseName || 'Curso general',
                    backgroundColor: paletteColor.backgroundColor,
                    borderColor: paletteColor.borderColor,
                });
            }
        }
        return map;
    });

    const teacherColorMap = computed(() => {
        const map = new Map<string, TeacherColorLegendItem>();
        for (const block of blocks()) {
            const teacherDisplay = block.teacherName || 'Sin docente';
            const key = block.teacherId ? `id:${block.teacherId}` : `name:${teacherDisplay}`;
            if (!map.has(key)) {
                const paletteColor = teacherPaletteColor(block.teacherId, teacherDisplay);
                map.set(key, {
                    key,
                    courseName: teacherDisplay,
                    backgroundColor: paletteColor.backgroundColor,
                    borderColor: paletteColor.borderColor,
                });
            }
        }
        return map;
    });
    const courseLegend = computed<CourseColorLegendItem[]>(() => Array.from(courseColorMap.value.values()));
    const teacherLegend = computed<TeacherColorLegendItem[]>(() => Array.from(teacherColorMap.value.values()));

    const calendarEvents = computed(() =>
        blocks().map((block) => {
            const dateStr = block.sessionDate ?? dateForIsoDay(block.dayOfWeek);
            const locationLabel =
                block.modality === 'virtual'
                    ? 'Aula: Virtual'
                    : block.modality === 'hybrid'
                      ? `Aula: Híbrido${block.classroomName ? ` · ${block.classroomName}` : ''}`
                      : block.classroomName
                        ? `Aula: ${block.classroomName}`
                        : 'Aula: Sin asignar';
            const groupLabel = block.groupCode ? ` (${block.groupCode})` : '';
            const courseLabel = `${block.courseName}${groupLabel}`;
            const teacherDisplay = block.teacherName || 'Sin docente';
            const teacherLabel = `Docente: ${teacherDisplay}`;
            const courseKey = block.courseId ? `id:${block.courseId}` : `name:${block.courseName || 'Curso'}`;
            const teacherKey = block.teacherId ? `id:${block.teacherId}` : `name:${teacherDisplay}`;
            const color =
                colorBy === 'teacher'
                    ? (teacherColorMap.value.get(teacherKey) ?? teacherPaletteColor(block.teacherId, teacherDisplay))
                    : (courseColorMap.value.get(courseKey) ?? COURSE_COLOR_PALETTE[0]);
            return {
                id: `${block.scheduleId}-${block.blockIndex}`,
                title: `${courseLabel}\n${teacherLabel}\n${locationLabel}`,
                start: `${dateStr}T${block.startsAt}:00`,
                end: `${dateStr}T${block.endsAt}:00`,
                editable: editable && !block.readOnly,
                color: color.backgroundColor,
                contrastColor: '#ffffff',
                backgroundColor: color.backgroundColor,
                borderColor: color.borderColor,
                textColor: '#ffffff',
                extendedProps: {
                    scheduleId: block.scheduleId,
                    enrollmentId: block.enrollmentId,
                    sessionId: block.sessionId,
                    blockIndex: block.blockIndex,
                    sessionDate: dateStr,
                    courseLabel,
                    teacherName: teacherDisplay,
                    teacherLabel,
                    classroomName: block.classroomName,
                    locationLabel,
                    readOnly: Boolean(block.readOnly),
                },
            };
        }),
    );

    const initialDate = computed(() => {
        const list = blocks();
        const firstDated = list.find((b) => Boolean(b.sessionDate));
        return firstDated?.sessionDate ?? REFERENCE_MONDAY;
    });

    return {
        currentView,
        referenceMonday: REFERENCE_MONDAY,
        initialDate,
        calendarEvents,
        courseLegend,
        teacherLegend,
    };
}
