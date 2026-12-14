import type { LucideIcon } from 'lucide-vue-next';

interface Auth {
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
}

export interface SharedData {
    name: string;
    auth: Auth;
    flash: {
        success: string | null;
        installCommand: string | null;
    };
}

type Role = 'admin' | 'employee';

export interface User {
    id: number;
    name: string;
    email: string;
    role: Role;
    employee_code: string | null;
}

export interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    links: PaginatorLink[];
    total: number;
}

export interface AdminContact {
    name: string | null;
    email: string | null;
    phone: string | null;
    whatsapp: string | null;
    note: string | null;
}
