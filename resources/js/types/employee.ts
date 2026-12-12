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
