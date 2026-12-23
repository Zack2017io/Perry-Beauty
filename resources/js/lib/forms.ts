import type { InertiaFormProps } from '@inertiajs/react';

/** Laravel reports list errors per item ("role_ids.0"); this returns the first one for the whole list. */
export const listError = (errors: Record<string, string>, field: string) =>
    errors[field] ?? Object.entries(errors).find(([key]) => key.startsWith(`${field}.`))?.[1];

/** Creates the record, or updates it when it already has an id. */
export function saveRecord<T extends object>(form: InertiaFormProps<T>, url: string, id?: number) {
    if (id) {
        form.put(`${url}/${id}`, { preserveScroll: true });
    } else {
        form.post(url);
    }
}
