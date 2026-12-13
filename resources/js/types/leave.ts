export interface LeaveRow {
    id: number;
    user_id: number;
    employee: string;
    employee_code: string | null;
    from: string;
    to: string;
    days: number;
    note: string | null;
    start_date: string;
    end_date: string;
}
