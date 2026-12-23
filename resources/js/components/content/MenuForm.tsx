import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Select } from '@/components/ui';
import { moveUp, removeAt, replaceAt } from '@/lib/lists';

export type EditableLink = { place: 'header' | 'footer'; label: string; url: string };

const newLink: EditableLink = { place: 'header', label: '', url: '' };

export default function MenuForm({ links }: { links: EditableLink[] }) {
    const form = useForm({ links });
    const rows = form.data.links;
    const errors = form.errors as Record<string, string>;
    const setRows = (next: EditableLink[]) => form.setData('links', next);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put('/admin/content/menu', { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="space-y-5">
            {rows.map((link, index) => (
                <fieldset key={index} className="flex flex-wrap items-start gap-3">
                    <legend className="sr-only">Link {index + 1}</legend>
                    <div className="w-28">
                        <Select label="Menu" value={link.place} onChange={(e) => setRows(replaceAt(rows, index, { place: e.target.value as EditableLink['place'] }))}>
                            <option value="header">Top</option>
                            <option value="footer">Footer</option>
                        </Select>
                    </div>
                    <div className="min-w-36 grow">
                        <Field label="Name" value={link.label} onChange={(e) => setRows(replaceAt(rows, index, { label: e.target.value }))} required error={errors[`links.${index}.label`]} />
                    </div>
                    <div className="min-w-48 grow">
                        <Field label="Address" value={link.url} onChange={(e) => setRows(replaceAt(rows, index, { url: e.target.value }))} required error={errors[`links.${index}.url`]} />
                    </div>
                    <div className="flex gap-3 sm:mt-6.5">
                        {index > 0 && (
                            <Button type="button" variant="secondary" onClick={() => setRows(moveUp(rows, index))}>
                                Move up
                            </Button>
                        )}
                        <Button type="button" variant="secondary" onClick={() => setRows(removeAt(rows, index))}>
                            Remove
                        </Button>
                    </div>
                </fieldset>
            ))}
            <p className="text-sm">An address is a page of this shop, such as /products, or another site starting with https://.</p>
            <div className="flex flex-wrap gap-3">
                <Button disabled={form.processing}>Save menus</Button>
                <Button type="button" variant="secondary" onClick={() => setRows([...rows, newLink])}>
                    Add link
                </Button>
            </div>
        </form>
    );
}
