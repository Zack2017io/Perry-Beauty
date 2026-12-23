import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import DeleteButton from '@/components/DeleteButton';
import { FormActions } from '@/components/forms';
import { Button, Card, Field, FormError } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { listError, saveRecord } from '@/lib/forms';
import { removeAt, replaceAt } from '@/lib/lists';
import type { SharedProps } from '@/types';

type Rate = { name: string; price: string; free_from: string | null; delivery_estimate: string | null };
type Zone = { id: number; name: string; countries: string[]; rates: Rate[] };

const newRate: Rate = { name: '', price: '', free_from: null, delivery_estimate: null };

export default function ShippingForm({ zone }: { zone: Zone | null }) {
    const form = useForm({ name: zone?.name ?? '', countries: zone?.countries.join(', ') ?? '', rates: zone?.rates ?? [newRate] });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string>;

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
                            errorFor={(field) => errors[`rates.${index}.${field}`]}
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

type RateFieldsProps = { rate: Rate; number: number; errorFor: (field: keyof Rate) => string | undefined; onChange: (change: Partial<Rate>) => void; onRemove: () => void };

function RateFields({ rate, number, errorFor, onChange, onRemove }: RateFieldsProps) {
    const { currency } = usePage<SharedProps>().props.store;

    return (
        <fieldset className="rounded-md border border-primary/20 p-4">
            <legend className="px-1 text-sm font-medium">Delivery method {number}</legend>
            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Name shoppers see" value={rate.name} onChange={(e) => onChange({ name: e.target.value })} required error={errorFor('name')} />
                <Field label="Delivery time" value={rate.delivery_estimate ?? ''} onChange={(e) => onChange({ delivery_estimate: e.target.value || null })} hint="Optional" error={errorFor('delivery_estimate')} />
                <Field label={`Price (${currency})`} inputMode="decimal" value={rate.price} onChange={(e) => onChange({ price: e.target.value })} required error={errorFor('price')} />
                <Field label={`Free for orders from (${currency})`} inputMode="decimal" value={rate.free_from ?? ''} onChange={(e) => onChange({ free_from: e.target.value || null })} hint="Optional" error={errorFor('free_from')} />
            </div>
            <Button type="button" variant="secondary" className="mt-4" onClick={onRemove}>
                Remove
            </Button>
        </fieldset>
    );
}
