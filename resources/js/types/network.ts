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
