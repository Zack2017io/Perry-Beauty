export type SharedProps = {
    store: { name: string; logoUrl: string | null; currency: string };
    auth: { name: string; permissions: string[] } | null;
};

export type Paginated<T> = {
    data: T[];
    prev_page_url: string | null;
    next_page_url: string | null;
};
