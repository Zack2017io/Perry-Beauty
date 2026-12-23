import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import DeleteButton from '@/components/DeleteButton';
import { CheckboxList, FormActions } from '@/components/forms';
import { Card, Checkbox, Field, Select } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { listError, saveRecord } from '@/lib/forms';
import type { SharedProps } from '@/types';

export type DiscountKind = 'percentage' | 'amount' | 'free_delivery';

type Discount = {
    id: number;
    name: string;
    code: string | null;
    kind: DiscountKind;
    value: string | null;
    product_ids: number[];
    collection_ids: number[];
    minimum_subtotal: string | null;
    minimum_quantity: number | null;
    usage_limit: number | null;
    once_per_customer: boolean;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
};
type Choice = { id: number; name: string };
type Props = { discount: Discount | null; products: Choice[]; collections: Choice[] };

/** The date field works in the admin's own time; the server keeps the exact moment. */
const toLocal = (moment: string | null) => {
    const date = moment ? new Date(moment) : null;
    return date ? new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16) : '';
};
const toMoment = (local: string) => (local ? new Date(local).toISOString() : null);
const toOptions = (choices: Choice[]) => choices.map(({ id, name }) => ({ value: id, label: name }));

export default function DiscountForm({ discount, products, collections }: Props) {
    const { currency } = usePage<SharedProps>().props.store;
    const form = useForm({
        name: discount?.name ?? '',
        code: discount?.code ?? '',
        kind: discount?.kind ?? ('percentage' as DiscountKind),
        value: discount?.value ?? '',
        product_ids: discount?.product_ids ?? [],
        collection_ids: discount?.collection_ids ?? [],
        minimum_subtotal: discount?.minimum_subtotal ?? '',
        minimum_quantity: discount?.minimum_quantity ?? '',
        usage_limit: discount?.usage_limit ?? '',
        once_per_customer: discount?.once_per_customer ?? false,
        is_active: discount?.is_active ?? true,
        starts_at: toLocal(discount?.starts_at ?? null),
        ends_at: toLocal(discount?.ends_at ?? null),
    });
    const { data, setData, errors } = form;

    form.transform((values) => ({ ...values, starts_at: toMoment(values.starts_at), ends_at: toMoment(values.ends_at) }) as never);

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/discounts', discount?.id);
    }

    return (
        <AdminLayout title={discount ? `Edit ${discount.name}` : 'Add discount'} action={discount && <DeleteButton action={`/admin/discounts/${discount.id}`} label="Delete discount" />}>
            <form onSubmit={submit} className="space-y-6">
                <Card title="Discount">
                    <div className="max-w-xl space-y-5">
                        <Field label="Name" value={data.name} onChange={(e) => setData('name', e.target.value)} required hint="Shoppers see this in their bag." error={errors.name} />
                        <Field label="Code" value={data.code} onChange={(e) => setData('code', e.target.value)} hint="Leave empty to apply it automatically." autoComplete="off" error={errors.code} />
                        <Select label="Type" value={data.kind} onChange={(e) => setData('kind', e.target.value as DiscountKind)} error={errors.kind}>
                            <option value="percentage">Percentage</option>
                            <option value="amount">Fixed amount</option>
                            <option value="free_delivery">Free delivery</option>
                        </Select>
                        {data.kind !== 'free_delivery' && (
                            <Field label={data.kind === 'percentage' ? 'Percentage' : `Amount off the order (${currency})`} inputMode="decimal" value={data.value} onChange={(e) => setData('value', e.target.value)} required error={errors.value} />
                        )}
                        <Checkbox label="Active" checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                    </div>
                </Card>
                <Card title="Applies to">
                    <p className="mb-4 text-sm">Tick nothing to include every product.</p>
                    <div className="grid gap-6 sm:grid-cols-2 [&>div]:max-h-72 [&>div]:overflow-y-auto">
                        <div>
                            <CheckboxList legend="Collections" options={toOptions(collections)} selected={data.collection_ids} onChange={(ids) => setData('collection_ids', ids)} error={listError(errors, 'collection_ids')} />
                        </div>
                        <div>
                            <CheckboxList legend="Products" options={toOptions(products)} selected={data.product_ids} onChange={(ids) => setData('product_ids', ids)} error={listError(errors, 'product_ids')} />
                        </div>
                    </div>
                </Card>
                <Card title="Conditions">
                    <p className="mb-4 text-sm">All optional. Minimums count only the products above.</p>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field label={`Spend at least (${currency})`} inputMode="decimal" value={data.minimum_subtotal} onChange={(e) => setData('minimum_subtotal', e.target.value)} error={errors.minimum_subtotal} />
                        <Field label="Buy at least this many items" type="number" min={1} value={data.minimum_quantity} onChange={(e) => setData('minimum_quantity', e.target.value)} error={errors.minimum_quantity} />
                        <Field label="Starts" type="datetime-local" value={data.starts_at} onChange={(e) => setData('starts_at', e.target.value)} hint="In your own time zone." error={errors.starts_at} />
                        <Field label="Ends" type="datetime-local" value={data.ends_at} onChange={(e) => setData('ends_at', e.target.value)} error={errors.ends_at} />
                        <Field label="Total number of orders that can use it" type="number" min={1} value={data.usage_limit} onChange={(e) => setData('usage_limit', e.target.value)} error={errors.usage_limit} />
                        <div>
                            <Checkbox label="Once per customer" checked={data.once_per_customer} onChange={(e) => setData('once_per_customer', e.target.checked)} />
                            <p className="text-sm">{errors.once_per_customer ?? 'Checked by email address. Needs a code.'}</p>
                        </div>
                    </div>
                </Card>
                <FormActions label={discount ? 'Save' : 'Add discount'} processing={form.processing} cancelHref="/admin/discounts" />
            </form>
        </AdminLayout>
    );
}
