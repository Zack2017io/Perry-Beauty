import { useForm, usePage } from '@inertiajs/react';
import { Fragment, type FormEvent } from 'react';
import DeleteButton from '@/components/DeleteButton';
import { FormActions } from '@/components/forms';
import { Button, Card, Field, FormError } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { listError, saveRecord } from '@/lib/forms';
import { removeAt, replaceAt } from '@/lib/lists';
import type { SharedProps } from '@/types';

type Prices = Record<string, string | null>;
type Rate = { name: string; price: string; free_from: string | null; delivery_estimate: string | null; prices: Prices; free_from_prices: Prices };
type Zone = { id: number; name: string; countries: string[]; rates: Rate[] };

const newRate: Rate = { name: '', price: '', free_from: null, delivery_estimate: null, prices: {}, free_from_prices: {} };

export default function ShippingForm({ zone, exchangeRates }: { zone: Zone | null; exchangeRates: Record<string, number> }) {
    const form = useForm({ name: zone?.name ?? '', countries: zone?.countries.join(', ') ?? '', rates: zone?.rates ?? [newRate] });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string>;

    const others = Object.keys(exchangeRates);
    const offered = (prices: Prices) => Object.fromEntries(others.map((code) => [code, prices[code] || null]));

    form.transform(
        (values) =>
            ({
                ...values,
                rates: values.rates.map(({ prices, free_from_prices, ...rate }) => (others.length > 0 ? { ...rate, prices: offered(prices), free_from_prices: offered(free_from_prices) } : rate)),
            }) as never,
    );

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/shipping', zone?.id);
    }

    return (
        <AdminLayout title={zone ? `Edit ${zone.name}` : 'Add shipping zone'} action={zone && <DeleteButton action={`/admin/shipping/${zone.id}`} label="Delete zone" />}>
            <Card>
                <form onSubmit={submit} className="space-y-6">
                    <div className="max-w-xl space-y-5">
                        <Field label="Name" value={data.name} onChange={(e) => setData('name', e.target.value)} required hint="Only you see this." error={errors.name} />
                        <Field
                            label="Countries"
                            value={data.countries}
                            onChange={(e) => setData('countries', e.target.value)}
                            required
                            hint="Two-letter codes, separated by commas."
                            error={listError(errors, 'countries')}
                        />
                    </div>
                    {data.rates.map((rate, index) => (
                        <RateFields
                            key={index}
                            rate={rate}
                            number={index + 1}
                            exchangeRates={exchangeRates}
                            errorFor={(field: string) => errors[`rates.${index}.${field}`]}
                            onChange={(change) => setData('rates', replaceAt(data.rates, index, change))}
                            onRemove={() => setData('rates', removeAt(data.rates, index))}
                        />
                    ))}
                    <FormError>{errors.rates}</FormError>
                    <Button type="button" variant="secondary" onClick={() => setData('rates', [...data.rates, newRate])}>
                        Add delivery method
                    </Button>
                    <FormActions label={zone ? 'Save' : 'Add zone'} processing={form.processing} cancelHref="/admin/shipping" />
                </form>
            </Card>
        </AdminLayout>
    );
}

type RateFieldsProps = { rate: Rate; number: number; exchangeRates: Record<string, number>; errorFor: (field: string) => string | undefined; onChange: (change: Partial<Rate>) => void; onRemove: () => void };

function RateFields({ rate, number, exchangeRates, errorFor, onChange, onRemove }: RateFieldsProps) {
    const { currency } = usePage<SharedProps>().props.store;

    const converted = (amount: string | null, code: string) => (amount ? (Number(amount) * exchangeRates[code]).toFixed(2) : undefined);

    return (
        <fieldset className="rounded-md border border-primary/20 p-4">
            <legend className="px-1 text-sm font-medium">Delivery method {number}</legend>
            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Name shoppers see" value={rate.name} onChange={(e) => onChange({ name: e.target.value })} required error={errorFor('name')} />
                <Field label="Delivery time" value={rate.delivery_estimate ?? ''} onChange={(e) => onChange({ delivery_estimate: e.target.value || null })} hint="Optional" error={errorFor('delivery_estimate')} />
                <Field label={`Price (${currency})`} inputMode="decimal" value={rate.price} onChange={(e) => onChange({ price: e.target.value })} required error={errorFor('price')} />
                <Field label={`Free for orders from (${currency})`} inputMode="decimal" value={rate.free_from ?? ''} onChange={(e) => onChange({ free_from: e.target.value || null })} hint="Optional" error={errorFor('free_from')} />
                {Object.keys(exchangeRates).map((code) => (
                    <Fragment key={code}>
                        <Field label={`Price (${code})`} inputMode="decimal" placeholder={converted(rate.price, code)} value={rate.prices[code] ?? ''} onChange={(e) => onChange({ prices: { ...rate.prices, [code]: e.target.value } })} hint="Leave empty to convert" error={errorFor(`prices.${code}`)} />
                        <Field label={`Free for orders from (${code})`} inputMode="decimal" placeholder={converted(rate.free_from, code)} value={rate.free_from_prices[code] ?? ''} onChange={(e) => onChange({ free_from_prices: { ...rate.free_from_prices, [code]: e.target.value } })} hint="Leave empty to convert" error={errorFor(`free_from_prices.${code}`)} />
                    </Fragment>
                ))}
            </div>
            <Button type="button" variant="secondary" className="mt-4" onClick={onRemove}>
                Remove
            </Button>
        </fieldset>
    );
}
