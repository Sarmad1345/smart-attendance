export interface LogRow {
    id: number;
    time: string | null;
    employee: string | null;
    employee_code: string | null;
    device: string | null;
    ssid: string | null;
    bssid: string | null;
    ip_address: string | null;
    status: number;
    result: string;
    message: string | null;
}

export interface LogFiltersData {
    result: string | null;
    only_errors: boolean;
}
