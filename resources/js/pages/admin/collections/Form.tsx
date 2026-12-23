import { Form, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormActions } from '@/components/forms';
import { Button, Card, Checkbox, Field, TextArea } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { saveRecord } from '@/lib/forms';

type Props = { collection: { id: number; name: string; description: string | null; is_visible: boolean; photoUrl: string | null } | null };

export default function CollectionForm({ collection }: Props) {
    const form = useForm({
        name: collection?.name ?? '',
        description: collection?.description ?? '',
        is_visible: collection?.is_visible ?? true,
        photo: null as File | null,
    });
    const { data, setData, errors } = form;

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/collections', collection?.id);
    }

    return (
        <AdminLayout
            title={collection ? `Edit ${collection.name}` : 'Add collection'}
            action={
                collection && (
                    <Form action={`/admin/collections/${collection.id}`} method="delete">
                        <Button variant="danger">Delete collection</Button>
                    </Form>
                )
            }
        >
            <Card>
                <form onSubmit={submit} className="max-w-xl space-y-5">
                    <Field label="Name" value={data.name} onChange={(e) => setData('name', e.target.value)} required error={errors.name} />
                    <TextArea label="Description" value={data.description} onChange={(e) => setData('description', e.target.value)} error={errors.description} />
                    {collection?.photoUrl && <img src={collection.photoUrl} alt="Current collection photo" className="max-h-48 rounded-md" />}
                    <Field
                        label={collection?.photoUrl ? 'Replace photo' : 'Photo'}
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        onChange={(e) => setData('photo', e.target.files?.[0] ?? null)}
                        hint="JPG, PNG or WebP, up to 5 MB."
                        error={errors.photo}
                    />
                    <Checkbox label="Show in the shop" checked={data.is_visible} onChange={(e) => setData('is_visible', e.target.checked)} />
                    <FormActions label={collection ? 'Save' : 'Add collection'} processing={form.processing} cancelHref="/admin/collections" />
                </form>
            </Card>
        </AdminLayout>
    );
}
