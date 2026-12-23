import { Link } from '@inertiajs/react';
import { useId, type ComponentProps, type ReactNode } from 'react';
import type { Paginated } from '@/types';

const buttonStyles = {
    primary: 'bg-primary text-surface hover:bg-contrast',
    secondary: 'border border-primary/30 bg-surface hover:border-primary',
    danger: 'bg-red-800 text-white hover:bg-red-900',
};

type Variant = keyof typeof buttonStyles;

const buttonClass = (variant: Variant) =>
    `inline-flex min-h-11 items-center justify-center rounded-md px-5 text-sm font-medium transition-colors disabled:opacity-60 ${buttonStyles[variant]}`;

export function Button({ variant = 'primary', className = '', ...props }: ComponentProps<'button'> & { variant?: Variant }) {
    return <button className={`${buttonClass(variant)} ${className}`} {...props} />;
}

export function ButtonLink({ variant = 'primary', ...props }: ComponentProps<typeof Link> & { variant?: Variant }) {
    return <Link className={buttonClass(variant)} {...props} />;
}

type FrameProps = { label: string; error?: string; hint?: string; hideLabel?: boolean };

const controlClass =
    'block min-h-11 w-full rounded-md border border-primary/40 bg-surface px-3 text-contrast aria-invalid:border-red-800 [&[type=file]]:py-2';

/** The label, hint and error around any form control. */
function FieldFrame({ label, error, hint, hideLabel, children }: FrameProps & { children: (props: ControlProps) => ReactNode }) {
    const id = useId();
    const note = error ?? hint;

    return (
        <div>
            <label htmlFor={id} className={hideLabel ? 'sr-only' : 'mb-1.5 block text-sm font-medium'}>
                {label}
            </label>
            {children({ id, className: controlClass, 'aria-invalid': !!error, 'aria-describedby': note ? `${id}-note` : undefined })}
            {note && (
                <p id={`${id}-note`} className={`mt-1.5 text-sm ${error ? 'text-red-800' : 'text-primary'}`}>
                    {note}
                </p>
            )}
        </div>
    );
}

type ControlProps = { id: string; className: string; 'aria-invalid': boolean; 'aria-describedby'?: string };

export function Field({ label, error, hint, hideLabel, ...props }: ComponentProps<'input'> & FrameProps) {
    return (
        <FieldFrame {...{ label, error, hint, hideLabel }}>{(control) => <input {...control} {...props} />}</FieldFrame>
    );
}

export function TextArea({ label, error, hint, hideLabel, ...props }: ComponentProps<'textarea'> & FrameProps) {
    return (
        <FieldFrame {...{ label, error, hint, hideLabel }}>
            {(control) => <textarea rows={5} {...control} className={`${control.className} py-2`} {...props} />}
        </FieldFrame>
    );
}

export function Select({ label, error, hint, hideLabel, ...props }: ComponentProps<'select'> & FrameProps) {
    return (
        <FieldFrame {...{ label, error, hint, hideLabel }}>{(control) => <select {...control} {...props} />}</FieldFrame>
    );
}

/** A small square picture for tables, or an empty square when there is none. */
export function Thumbnail({ url }: { url: string | null }) {
    return url ? <img src={url} alt="" loading="lazy" className="size-12 rounded object-cover" /> : <div className="size-12 rounded bg-background" />;
}

export function Checkbox({ label, ...props }: ComponentProps<'input'> & { label: string }) {
    return (
        <label className="flex min-h-11 items-center gap-3 text-sm">
            <input type="checkbox" className="size-5 accent-primary" {...props} />
            {label}
        </label>
    );
}

export function FormError({ children }: { children?: ReactNode }) {
    return children ? (
        <p role="alert" className="text-sm text-red-800">
            {children}
        </p>
    ) : null;
}

export function Card({ title, children }: { title?: string; children: ReactNode }) {
    return (
        <section className="rounded-lg bg-surface p-6">
            {title && <h2 className="mb-4 text-lg font-semibold">{title}</h2>}
            {children}
        </section>
    );
}

export function Table({ headings, children }: { headings: string[]; children: ReactNode }) {
    return (
        <div className="overflow-x-auto rounded-lg bg-surface">
            <table className="w-full text-left text-sm [&_td]:px-4 [&_td]:py-3 [&_th]:px-4 [&_th]:py-3 [&_tr]:border-b [&_tr]:border-primary/10">
                <thead>
                    <tr>
                        {headings.map((heading) => (
                            <th key={heading} scope="col" className="font-semibold">
                                {heading}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>{children}</tbody>
            </table>
        </div>
    );
}

/** The name of a record in a table, linked only when the user may open it. */
export function RecordLink({ href, enabled, children }: { href: string; enabled: boolean; children: ReactNode }) {
    return enabled ? (
        <Link href={href} className="font-medium underline">
            {children}
        </Link>
    ) : (
        <span className="font-medium">{children}</span>
    );
}

export function Pagination({ page: { prev_page_url: previous, next_page_url: next } }: { page: Paginated<unknown> }) {
    return previous || next ? (
        <nav aria-label="Pages" className="mt-4 flex gap-3">
            {previous && (
                <ButtonLink variant="secondary" href={previous}>
                    Previous
                </ButtonLink>
            )}
            {next && (
                <ButtonLink variant="secondary" href={next}>
                    Next
                </ButtonLink>
            )}
        </nav>
    ) : null;
}
