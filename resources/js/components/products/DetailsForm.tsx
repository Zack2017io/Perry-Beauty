import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { CheckboxList, FormActions } from '@/components/forms';
import { Button, Checkbox, Field, Select, TextArea } from '@/components/ui';
import { saveRecord } from '@/lib/forms';
import { removeAt, replaceAt } from '@/lib/lists';
import { statusLabels, type CollectionChoice, type Product, type ProductStatus } from './types';

type Specification = Product['specifications'][number];

export default function DetailsForm({ product, collections }: { product: Product | null; collections: CollectionChoice[] }) {
    const form = useForm({
        name: product?.name ?? '',
        description: product?.description ?? '',
        status: product?.status ?? ('draft' as ProductStatus),
        sku_prefix: product?.sku_prefix ?? '',
        is_gift_card: product?.is_gift_card ?? false,
        specifications: product?.specifications ?? [],
        collection_ids: product?.collection_ids ?? [],
    });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string>;

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/products', product?.id);
    }

    return (
        <form onSubmit={submit} className="max-w-xl space-y-5">
            <Field label="Name" value={data.name} onChange={(e) => setData('name', e.target.value)} required error={errors.name} />
            <TextArea label="Description" value={data.description} onChange={(e) => setData('description', e.target.value)} error={errors.description} />
            <Field
                label="SKU prefix"
                value={data.sku_prefix}
                onChange={(e) => setData('sku_prefix', e.target.value)}
                required
                hint="Starts the SKU of every new variant. PB-BS gives PB-BS-28-1B."
                error={errors.sku_prefix}
            />
            <div>
                <Checkbox label="This is a gift card" checked={data.is_gift_card} onChange={(e) => setData('is_gift_card', e.target.checked)} />
                <p className="text-sm">Buyers get a code by email, worth the price in your own currency. Add an option such as "Amount" to sell several values. It needs no stock or delivery.</p>
            </div>
            {product && (
                <Select
                    label="Status"
                    value={data.status}
                    onChange={(e) => setData('status', e.target.value as ProductStatus)}
                    hint="Only active products appear in the shop."
                    error={errors.status}
                >
                    {Object.entries(statusLabels).map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </Select>
            )}
            <SpecificationFields rows={data.specifications} onChange={(rows) => setData('specifications', rows)} errors={errors} />
            {collections.length > 0 && (
                <CheckboxList
                    legend="Collections"
                    options={collections.map(({ id, name }) => ({ value: id, label: name }))}
                    selected={data.collection_ids}
                    onChange={(ids) => setData('collection_ids', ids)}
                />
            )}
            <FormActions label={product ? 'Save details' : 'Add product'} processing={form.processing} cancelHref="/admin/products" />
        </form>
    );
}

type SpecificationFieldsProps = { rows: Specification[]; onChange: (rows: Specification[]) => void; errors: Record<string, string> };

function SpecificationFields({ rows, onChange, errors }: SpecificationFieldsProps) {
    return (
        <fieldset className="space-y-3">
            <legend className="text-sm font-medium">Specifications</legend>
            <p className="text-sm">Facts such as weight, material and care instructions.</p>
            {rows.map((row, index) => (
                <div key={index} className="flex flex-wrap items-start gap-3">
                    <div className="w-40">
                        <Field
                            label={`Specification ${index + 1} name`}
                            hideLabel
                            placeholder="Weight"
                            value={row.name}
                            onChange={(e) => onChange(replaceAt(rows, index, { name: e.target.value }))}
                            error={errors[`specifications.${index}.name`]}
                        />
                    </div>
                    <div className="min-w-40 grow">
                        <Field
                            label={`Specification ${index + 1} value`}
                            hideLabel
                            placeholder="150g"
                            value={row.value}
                            onChange={(e) => onChange(replaceAt(rows, index, { value: e.target.value }))}
                            error={errors[`specifications.${index}.value`]}
                        />
                    </div>
                    <Button type="button" variant="secondary" aria-label={`Remove specification ${index + 1}`} onClick={() => onChange(removeAt(rows, index))}>
                        Remove
                    </Button>
                </div>
            ))}
            <Button type="button" variant="secondary" onClick={() => onChange([...rows, { name: '', value: '' }])}>
                Add specification
            </Button>
        </fieldset>
    );
}
