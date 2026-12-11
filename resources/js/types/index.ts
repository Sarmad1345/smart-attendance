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

export interface Paginated<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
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
