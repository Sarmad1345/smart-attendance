export interface AttendanceRow {
    id: number;
    date: string;
    employee: string;
    employee_code: string | null;
    check_in: string;
    late_minutes: number;
    check_out: string | null;
    in_office: boolean;
    early_minutes: number;
    manual: boolean;
    note: string | null;
    day: string;
    check_in_value: string;
    check_out_value: string;
}

export interface AttendanceSummaryRow {
    id: number;
    name: string;
    employee_code: string | null;
    present_days: number;
    late_days: number;
}

export type CalendarStatus = 'present' | 'late' | 'holiday' | 'leave' | 'off' | 'absent';

export interface CalendarDay {
    date: string;
    day: number;
    status: CalendarStatus | null;
    label: string | null;
    check_in: string | null;
    check_out: string | null;
}

export interface AttendanceFilters {
    month: string;
    date: string | null;
    user_id: number | null;
}
