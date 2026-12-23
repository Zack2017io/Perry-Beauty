import { Form, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Select } from '@/components/ui';
import { listError } from '@/lib/forms';
import { moveUp, replaceAt } from '@/lib/lists';
import type { Option, Photo } from './types';

type Props = { productId: number; photos: Photo[]; options: Option[] };

export default function PhotosForm({ productId, photos, options }: Props) {
    const form = useForm({ photos });
    const rows = form.data.photos;
    const errors = form.errors as Record<string, string>;
    const url = `/admin/products/${productId}/photos`;

    // The address is only shown here and cannot be changed.
    form.transform((data) => ({ photos: data.photos.map(({ url: _, ...photo }) => photo) }) as never);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(url, { preserveScroll: true });
    }

    return (
        <div className="space-y-6">
            <UploadForm url={url} />
            {rows.length > 0 && (
                <form onSubmit={submit} className="space-y-5">
                    <p className="text-sm">The first photo is the main one. Link a photo to a shade to show it when customers pick that shade.</p>
                    <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {rows.map((photo, index) => (
                            <li key={photo.id}>
                                <PhotoFields
                                    photo={photo}
                                    options={options}
                                    error={errors[`photos.${index}.alt`]}
                                    onChange={(change) => form.setData('photos', replaceAt(rows, index, change))}
                                    onMoveEarlier={index > 0 ? () => form.setData('photos', moveUp(rows, index)) : undefined}
                                    onDelete={() => router.delete(`${url}/${photo.id}`, { preserveScroll: true })}
                                />
                            </li>
                        ))}
                    </ul>
                    <Button disabled={form.processing}>Save photos</Button>
                </form>
            )}
        </div>
    );
}

function UploadForm({ url }: { url: string }) {
    return (
        <Form action={url} method="post" options={{ preserveScroll: true }} resetOnSuccess className="flex flex-wrap items-start gap-3">
            {({ errors, processing }) => (
                <>
                    <div className="min-w-60 grow sm:max-w-md">
                        <Field
                            label="Add photos"
                            name="photos[]"
                            type="file"
                            multiple
                            required
                            accept="image/jpeg,image/png,image/webp"
                            hint="JPG, PNG or WebP, up to 5 MB each and 10 at a time."
                            error={listError(errors, 'photos')}
                        />
                    </div>
                    <Button disabled={processing} className="sm:mt-6.5">
                        {processing ? 'Uploading…' : 'Upload'}
                    </Button>
                </>
            )}
        </Form>
    );
}

type PhotoFieldsProps = {
    photo: Photo;
    options: Option[];
    error?: string;
    onChange: (change: Partial<Photo>) => void;
    onMoveEarlier?: () => void;
    onDelete: () => void;
};

function PhotoFields({ photo, options, error, onChange, onMoveEarlier, onDelete }: PhotoFieldsProps) {
    return (
        <div className="space-y-3">
            <img src={photo.url} alt={photo.alt} loading="lazy" className="aspect-square w-full rounded-md bg-background object-cover" />
            <Field label="Description" value={photo.alt} onChange={(e) => onChange({ alt: e.target.value })} required error={error} />
            {options.length > 0 && (
                <Select
                    label="Shows"
                    value={photo.product_option_value_id ?? ''}
                    onChange={(e) => onChange({ product_option_value_id: Number(e.target.value) || null })}
                >
                    <option value="">The product in general</option>
                    {options.map((option) => (
                        <optgroup key={option.id} label={option.name}>
                            {option.values.map((value) => (
                                <option key={value.id} value={value.id ?? ''}>
                                    {value.name}
                                </option>
                            ))}
                        </optgroup>
                    ))}
                </Select>
            )}
            <div className="flex gap-3">
                {onMoveEarlier && (
                    <Button type="button" variant="secondary" onClick={onMoveEarlier}>
                        Move earlier
                    </Button>
                )}
                <Button type="button" variant="danger" onClick={onDelete}>
                    Delete
                </Button>
            </div>
        </div>
    );
}
