import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import DeleteButton from '@/components/DeleteButton';
import { FormActions } from '@/components/forms';
import { Card, Checkbox, Field, TextArea } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { saveRecord } from '@/lib/forms';

type Props = { page: { id: number; title: string; slug: string; body: string; is_visible: boolean } | null };

export default function PageForm({ page }: Props) {
    const form = useForm({ title: page?.title ?? '', body: page?.body ?? '', is_visible: page?.is_visible ?? true });
    const { data, setData, errors } = form;

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/content/pages', page?.id);
    }

    return (
        <AdminLayout title={page ? `Edit ${page.title}` : 'Add page'} action={page && <DeleteButton action={`/admin/content/pages/${page.id}`} label="Delete page" />}>
            <Card>
                <form onSubmit={submit} className="space-y-5">
                    <Field
                        label="Title"
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                        required
                        hint={page ? `The address stays /pages/${page.slug}` : undefined}
                        error={errors.title}
                    />
                    <TextArea
                        label="Text"
                        rows={16}
                        value={data.body}
                        onChange={(e) => setData('body', e.target.value)}
                        required
                        hint="Start a line with ## for a heading or - for a list. Write links as [text](https://address)."
                        error={errors.body}
                    />
                    <Checkbox label="Show in the shop" checked={data.is_visible} onChange={(e) => setData('is_visible', e.target.checked)} />
                    <FormActions label={page ? 'Save' : 'Add page'} processing={form.processing} cancelHref="/admin/content" />
                </form>
            </Card>
        </AdminLayout>
    );
}
