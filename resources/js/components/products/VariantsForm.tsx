import { useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button, Field, FormError, Table } from '@/components/ui';
import { replaceAt } from '@/lib/lists';
import type { SharedProps } from '@/types';
import type { Variant } from './types';

export default function VariantsForm({ productId, variants }: { productId: number; variants: Variant[] }) {
    const { currency } = usePage<SharedProps>().props.store;
    const [priceForAll, setPriceForAll] = useState('');
    const form = useForm({ variants });
    const rows = form.data.variants;
    const errors = form.errors as Record<string, string>;
    const setRow = (index: number, change: Partial<Variant>) => form.setData('variants', replaceAt(rows, index, change));

    // The title is only shown here; the server works it out from the options.
    form.transform((data) => ({ variants: data.variants.map(({ id, sku, price }) => ({ id, sku, price: price || null })) }) as never);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(`/admin/products/${productId}/variants`, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="space-y-5">
            <p className="text-sm">Leave a price empty if you do not sell that combination.</p>
            {rows.length > 1 && (
                <div className="flex flex-wrap items-end gap-3">
                    <div className="w-40">
                        <Field label={`One price for all (${currency})`} inputMode="decimal" value={priceForAll} onChange={(e) => setPriceForAll(e.target.value)} />
                    </div>
                    <Button type="button" variant="secondary" onClick={() => form.setData('variants', rows.map((row) => ({ ...row, price: priceForAll })))}>
                        Fill in
                    </Button>
                </div>
            )}
            <Table headings={['Variant', 'SKU', `Price (${currency})`]}>
                {rows.map((row, index) => (
                    <tr key={row.id} className="align-top">
                        <td className="font-medium">{row.title}</td>
                        <td className="min-w-52">
                            <Field
                                label={`SKU for ${row.title}`}
                                hideLabel
                                value={row.sku}
                                onChange={(e) => setRow(index, { sku: e.target.value })}
                                error={errors[`variants.${index}.sku`]}
                            />
                        </td>
                        <td className="min-w-32">
                            <Field
                                label={`Price for ${row.title}`}
                                hideLabel
                                inputMode="decimal"
                                value={row.price ?? ''}
                                onChange={(e) => setRow(index, { price: e.target.value })}
                                error={errors[`variants.${index}.price`]}
                            />
                        </td>
                    </tr>
                ))}
            </Table>
            <FormError>{errors.variants}</FormError>
            <Button disabled={form.processing}>Save prices and SKUs</Button>
        </form>
    );
}
