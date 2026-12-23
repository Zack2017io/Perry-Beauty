import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Checkbox, Field, FormError } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { removeAt, replaceAt } from '@/lib/lists';
import type { SharedProps } from '@/types';

type Reward = { points: number | string; amount: string };
type Program = { is_on: boolean; points_per_unit: number | string; rewards: Reward[] };

export default function LoyaltyProgram({ program }: { program: Program }) {
    const { currency } = usePage<SharedProps>().props.store;
    const form = useForm(program);
    const { data, setData } = form;
    const errors = form.errors as Record<string, string>;
    const setRewards = (rewards: Reward[]) => setData('rewards', rewards);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put('/admin/loyalty', { preserveScroll: true });
    }

    return (
        <AdminLayout title="Loyalty">
            <form onSubmit={submit} className="space-y-6">
                <Card title="Earning points">
                    <div className="max-w-xl space-y-5">
                        <Checkbox label="Customers earn points" checked={data.is_on} onChange={(e) => setData('is_on', e.target.checked)} />
                        <Field
                            label={`Points for each ${currency} spent`}
                            inputMode="decimal"
                            value={data.points_per_unit}
                            onChange={(e) => setData('points_per_unit', e.target.value)}
                            required
                            hint="Given when an order is shipped, to customers who were signed in. Delivery, tax and bought gift cards do not count. A refund takes points back."
                            error={errors.points_per_unit}
                        />
                    </div>
                </Card>
                <Card title="Rewards">
                    <p className="mb-4 text-sm">Customers swap points for a discount code that works once, on an order of at least that amount.</p>
                    <div className="space-y-4">
                        {data.rewards.map((reward, index) => (
                            <div key={index} className="flex flex-wrap items-start gap-3">
                                <div className="w-40">
                                    <Field label="Points" type="number" min={1} value={reward.points} onChange={(e) => setRewards(replaceAt(data.rewards, index, { points: e.target.value }))} required error={errors[`rewards.${index}.points`]} />
                                </div>
                                <div className="w-40">
                                    <Field label={`Discount (${currency})`} inputMode="decimal" value={reward.amount} onChange={(e) => setRewards(replaceAt(data.rewards, index, { amount: e.target.value }))} required error={errors[`rewards.${index}.amount`]} />
                                </div>
                                <Button type="button" variant="secondary" className="mt-7" aria-label={`Remove reward ${index + 1}`} onClick={() => setRewards(removeAt(data.rewards, index))}>
                                    Remove
                                </Button>
                            </div>
                        ))}
                        <FormError>{errors.rewards}</FormError>
                        <Button type="button" variant="secondary" onClick={() => setRewards([...data.rewards, { points: '', amount: '' }])}>
                            Add reward
                        </Button>
                    </div>
                </Card>
                <Button disabled={form.processing}>Save</Button>
            </form>
        </AdminLayout>
    );
}
