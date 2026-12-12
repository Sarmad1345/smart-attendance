import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash: {
        success: string | null;
        installCommand: string | null;
    };
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export type Role = 'admin' | 'employee';

export interface User {
    id: number;
    name: string;
    email: string;
    role: Role;
    employee_code: string | null;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface EmployeeOption {
    id: number;
    name: string;
    employee_code: string | null;
}

export interface EmployeeFormData {
    name: string;
    email: string;
    employee_code: string;
    shift_start: string;
    shift_end: string;
    works_saturday: boolean;
    password: string;
}

export interface EmployeeRow {
    id: number;
    name: string;
    email: string;
    employee_code: string | null;
    devices_count: number;
    timing: string;
    custom_timing: boolean;
}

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

export interface AttendanceFilters {
    month: string;
    user_id: number | null;
}

export type NetworkTypeValue = 'office' | 'office_secondary' | 'backup' | 'home';

export interface NetworkTypeOption {
    value: NetworkTypeValue;
    label: string;
}

export interface NetworkRow {
    id: number;
    name: string;
    type: NetworkTypeValue;
    type_label: string;
    user_id: number | null;
    employee: string | null;
    employee_code: string | null;
    ssid: string;
    bssid: string | null;
    public_ip: string | null;
    is_active: boolean;
}

export interface HolidayRow {
    id: number;
    name: string;
    date: string;
    day: string;
}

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

export interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    links: PaginatorLink[];
    from: number | null;
    to: number | null;
    total: number;
}

export interface AdminContact {
    name: string | null;
    email: string | null;
    phone: string | null;
    whatsapp: string | null;
    note: string | null;
}

export type BreadcrumbItemType = BreadcrumbItem;
