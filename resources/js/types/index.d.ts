import type { LucideIcon } from 'lucide-vue-next';
import type { Config } from 'ziggy-js';

export interface Auth {
    user: User;
    permissions?: string[];
    roles?: string[];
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
    children?: NavItem[];
}

export type AppPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    ziggy: Config & { location: string };
    sidebarOpen: boolean;
};

export interface User {
    id: number;
    // Optional legacy name to avoid breaking older components
    name?: string;
    first_name: string;
    last_name: string;
    username?: string | null;
    email: string;
    pending_email?: string | null;
    avatar?: string;
    email_verified_at: string | null;
    pending_email_verified_at?: string | null;
    phone?: string | null;
    date_of_birth?: string | null;
    gender: 'male' | 'female' | 'non_binary' | 'other' | 'prefer_not_to_say';
    address_line1?: string | null;
    address_line2?: string | null;
    city?: string | null;
    state?: string | null;
    postal_code?: string | null;
    country?: string | null;
    accepts_marketing?: boolean;
    // Security
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;
