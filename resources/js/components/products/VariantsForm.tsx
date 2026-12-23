import { useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button, Field, FormError, Select, Table } from '@/components/ui';
import { replaceAt } from '@/lib/lists';
import type { SharedProps } from '@/types';
import type { Variant } from './types';

type Props = { productId: number; variants: Variant[]; exchangeRates: Record<string, number> };

export default function VariantsForm({ productId, variants, exchangeRates }: Props) {
    const { currency } = usePage<SharedProps>().props.store;
    const others = Object.keys(exchangeRates);
    const currencies = [currency, ...others];
    const form = useForm({ variants });
    const rows = form.data.variants;
    const errors = form.errors as Record<string, string>;
    const setRow = (index: number, change: Partial<Variant>) => form.setData('variants', replaceAt(rows, index, change));

    const priceIn = (row: Variant, code: string) => (code === currency ? row.price : row.prices[code]) ?? '';
    const withPrice = (row: Variant, code: string, price: string) => (code === currency ? { ...row, price } : { ...row, prices: { ...row.prices, [code]: price } });
    const converted = (row: Variant, code: string) => (code !== currency && Number(row.price) ? (Number(row.price) * exchangeRates[code]).toFixed(2) : undefined);

    // The title is only shown here; the server works it out from the options.
    form.transform(
        (data) =>
            ({
                variants: data.variants.map(({ id, sku, price, prices }) => ({
                    id,
                    sku,
                    price: price || null,
                    ...(others.length > 0 && { prices: Object.fromEntries(others.map((code) => [code, prices[code] || null])) }),
                })),
            }) as never,
    );

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(`/admin/products/${productId}/variants`, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="space-y-5">
            <p className="text-sm">Leave the {currency} price empty if you do not sell that combination.</p>
            {others.length > 0 && <p className="text-sm">Other currencies are converted with your exchange rate, shown in grey. Type a price to use that instead.</p>}
            {rows.length > 1 && (
                <PriceForAll currencies={currencies} onFill={(code, price) => form.setData('variants', rows.map((row) => withPrice(row, code, price)))} />
            )}
            <Table headings={['Variant', 'SKU', ...currencies.map((code) => `Price (${code})`)]}>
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
                        {currencies.map((code) => (
                            <td key={code} className="min-w-32">
                                <Field
                                    label={`${code} price for ${row.title}`}
                                    hideLabel
                                    inputMode="decimal"
                                    placeholder={converted(row, code)}
                                    value={priceIn(row, code)}
                                    onChange={(e) => setRow(index, withPrice(row, code, e.target.value))}
                                    error={errors[code === currency ? `variants.${index}.price` : `variants.${index}.prices.${code}`]}
                                />
                            </td>
                        ))}
                    </tr>
                ))}
            </Table>
            <FormError>{errors.variants}</FormError>
            <Button disabled={form.processing}>Save prices and SKUs</Button>
        </form>
    );
}

/** Fills in one price for every variant. */
function PriceForAll({ currencies, onFill }: { currencies: string[]; onFill: (currency: string, price: string) => void }) {
    const [currency, setCurrency] = useState(currencies[0]);
    const [price, setPrice] = useState('');

    return (
        <div className="flex flex-wrap items-end gap-3">
            <div className="w-40">
                <Field label={`One price for all (${currency})`} inputMode="decimal" value={price} onChange={(e) => setPrice(e.target.value)} />
            </div>
            {currencies.length > 1 && (
                <Select label="Currency" value={currency} onChange={(e) => setCurrency(e.target.value)}>
                    {currencies.map((code) => (
                        <option key={code}>{code}</option>
                    ))}
                </Select>
            )}
            <Button type="button" variant="secondary" onClick={() => onFill(currency, price)}>
                Fill in
            </Button>
        </div>
    );
}
