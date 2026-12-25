export type Branding = {
    name: string;
    subtitle: string | null;
    logo: string | null;
};

/** The companies the user can open here; `current` is null while showing all. */
export type CompanyView = {
    current: number | null;
    options: { id: number; name: string }[];
    /** Whether the user has access to every company in the group. */
    coversGroup: boolean;
};

export type Appearance = 'light' | 'dark' | 'system';
export type ResolvedAppearance = 'light' | 'dark';

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

export type Filters = {
    search: string;
};

export type ReminderNotification = {
    id: number;
    title: string;
    remind_at: string;
    url: string | null;
    subject: string | null;
};

export type Notifications = {
    items: ReminderNotification[];
    total: number;
};
