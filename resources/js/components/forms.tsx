import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Button, ButtonLink, Checkbox, Field, FormError } from '@/components/ui';

type CheckboxListProps<T> = {
    legend: string;
    options: { value: T; label: string; disabled?: boolean }[];
    selected: T[];
    onChange: (selected: T[]) => void;
    error?: string;
};

export function CheckboxList<T extends string | number>({ legend, options, selected, onChange, error }: CheckboxListProps<T>) {
    const toggle = (value: T) => onChange(selected.includes(value) ? selected.filter((item) => item !== value) : [...selected, value]);

    return (
        <fieldset>
            <legend className="text-sm font-medium capitalize">{legend}</legend>
            {options.map(({ value, label, disabled }) => (
                <Checkbox key={value} label={label} disabled={disabled} checked={selected.includes(value)} onChange={() => toggle(value)} />
            ))}
            <FormError>{error}</FormError>
        </fieldset>
    );
}

export function FormActions({ label, processing, cancelHref }: { label: string; processing: boolean; cancelHref: string }) {
    return (
        <div className="flex gap-3">
            <Button disabled={processing}>{label}</Button>
            <ButtonLink variant="secondary" href={cancelHref}>
                Cancel
            </ButtonLink>
        </div>
    );
}

export function NewPasswordFields({ error }: { error?: string }) {
    return (
        <>
            <Field
                label="New password"
                name="password"
                type="password"
                autoComplete="new-password"
                required
                hint="At least 12 characters, with letters and numbers."
                error={error}
            />
            <Field label="Repeat new password" name="password_confirmation" type="password" autoComplete="new-password" required />
        </>
    );
}

/** Filters a list page through its address, so results can be bookmarked. */
export function SearchForm({ action, search, label, children }: { action: string; search: string; label: string; children?: ReactNode }) {
    return (
        <Form action={action} method="get" className="mb-4 flex flex-wrap items-end gap-3" role="search">
            <div className="min-w-60 grow sm:max-w-xs">
                <Field label={label} name="search" type="search" defaultValue={search} />
            </div>
            {children}
            <Button variant="secondary">Search</Button>
        </Form>
    );
}
