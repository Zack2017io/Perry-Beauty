import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import DeleteButton from '@/components/DeleteButton';
import { FormActions } from '@/components/forms';
import { Card, Checkbox, Field, Select, TextArea } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { saveRecord } from '@/lib/forms';

type Section = {
    id: number;
    type: string;
    heading: string;
    body: string | null;
    button_label: string | null;
    button_url: string | null;
    collection_id: number | null;
    position: number;
    is_visible: boolean;
    photoUrl: string | null;
};
type Props = { section: Section | null; nextPosition: number; types: { value: string; label: string }[]; collections: { id: number; name: string }[] };

export default function SectionForm({ section, nextPosition, types, collections }: Props) {
    const form = useForm({
        type: section?.type ?? types[0].value,
        heading: section?.heading ?? '',
        body: section?.body ?? '',
        button_label: section?.button_label ?? '',
        button_url: section?.button_url ?? '',
        collection_id: section?.collection_id ?? null,
        position: section?.position ?? nextPosition,
        is_visible: section?.is_visible ?? true,
        photo: null as File | null,
    });
    const { data, setData, errors } = form;
    const hasPhoto = data.type === 'hero' || data.type === 'campaign';

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/content/sections', section?.id);
    }

    return (
        <AdminLayout
            title={section ? 'Edit section' : 'Add section'}
            action={section && <DeleteButton action={`/admin/content/sections/${section.id}`} label="Delete section" />}
        >
            <Card>
                <form onSubmit={submit} className="max-w-xl space-y-5">
                    <Select label="Kind" value={data.type} onChange={(e) => setData('type', e.target.value)} error={errors.type}>
                        {types.map((type) => (
                            <option key={type.value} value={type.value}>
                                {type.label}
                            </option>
                        ))}
                    </Select>
                    <Field label="Heading" value={data.heading} onChange={(e) => setData('heading', e.target.value)} required error={errors.heading} />
                    <TextArea label="Text" value={data.body} onChange={(e) => setData('body', e.target.value)} error={errors.body} />
                    {data.type === 'products' && (
                        <Select
                            label="Products from"
                            value={data.collection_id ?? ''}
                            onChange={(e) => setData('collection_id', Number(e.target.value) || null)}
                            hint="The newest 8 are shown."
                            error={errors.collection_id}
                        >
                            <option value="">The whole shop</option>
                            {collections.map((collection) => (
                                <option key={collection.id} value={collection.id}>
                                    {collection.name}
                                </option>
                            ))}
                        </Select>
                    )}
                    {hasPhoto && section?.photoUrl && <img src={section.photoUrl} alt="Current section photo" className="max-h-48 rounded-md" />}
                    {hasPhoto && (
                        <Field
                            label={section?.photoUrl ? 'Replace photo' : 'Photo'}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(e) => setData('photo', e.target.files?.[0] ?? null)}
                            hint="JPG, PNG or WebP, up to 5 MB."
                            error={errors.photo}
                        />
                    )}
                    <Field label="Button text" value={data.button_label} onChange={(e) => setData('button_label', e.target.value)} hint="Leave empty for no button." error={errors.button_label} />
                    <Field label="Button address" value={data.button_url} onChange={(e) => setData('button_url', e.target.value)} hint="Such as /products" error={errors.button_url} />
                    <Field label="Order on the page" type="number" min={1} value={data.position} onChange={(e) => setData('position', Number(e.target.value))} required error={errors.position} />
                    <Checkbox label="Show in the shop" checked={data.is_visible} onChange={(e) => setData('is_visible', e.target.checked)} />
                    <FormActions label={section ? 'Save' : 'Add section'} processing={form.processing} cancelHref="/admin/content" />
                </form>
            </Card>
        </AdminLayout>
    );
}
