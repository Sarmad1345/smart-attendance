export interface DeviceRow {
    id: number;
    name: string;
    is_active: boolean;
    employee: string;
    employee_code: string | null;
    last_seen: string | null;
    error: string | null;
    error_at: string | null;
}
