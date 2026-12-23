import { Form, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormActions } from '@/components/forms';
import { orderStatusLabels, type OrderStatus } from '@/components/orders';
import { Button, Card, Checkbox, Field, RecordLink, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { saveRecord } from '@/lib/forms';
import type { SharedProps } from '@/types';
import type { GiftCard } from './Index';

type Payment = { id: number; status: OrderStatus; currency: string; gift_card_total: string; gift_card_refunded: string };

export default function GiftCardEdit({ card, payments }: { card: GiftCard; payments: Payment[] }) {
    const canViewOrders = usePage<SharedProps>().props.auth?.permissions.includes('sales::orders::view') ?? false;
    const form = useForm({ email: card.email, is_active: card.is_active, expires_on: card.expires_on ?? '' });
    const { data, setData, errors } = form;

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/gift-cards', card.id);
    }

    return (
        <AdminLayout title={`Gift card ending in ${card.last_four}`}>
            <div className="space-y-6">
                <Card title={`${card.currency} ${card.balance} left of ${card.initial_value}`}>
                    {card.order_id && (
                        <p className="mb-4 text-sm">
                            Bought in order{' '}
                            <RecordLink href={`/admin/orders/${card.order_id}`} enabled={canViewOrders}>
                                {card.order_id}
                            </RecordLink>
                        </p>
                    )}
                    <form onSubmit={submit} className="max-w-xl space-y-5">
                        <Field label="Email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} required error={errors.email} />
                        <Field label="Last day it works" type="date" value={data.expires_on} onChange={(e) => setData('expires_on', e.target.value)} hint="Leave empty for no end." error={errors.expires_on} />
                        <Checkbox label="Active" checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                        <FormActions label="Save" processing={form.processing} cancelHref="/admin/gift-cards" />
                    </form>
                </Card>
                <Card title="Send it again">
                    <p className="mb-4 text-sm">Emails the same code to {card.email}. Save first if you changed the address.</p>
                    <Form action={`/admin/gift-cards/${card.id}/send`} method="post">
                        {({ processing }) => (
                            <Button variant="secondary" disabled={processing}>
                                Send email
                            </Button>
                        )}
                    </Form>
                </Card>
                {payments.length > 0 && (
                    <Card title="Spent on">
                        <Table headings={['Order', 'Status', 'Paid', 'Put back']}>
                            {payments.map((order) => (
                                <tr key={order.id}>
                                    <td>
                                        <RecordLink href={`/admin/orders/${order.id}`} enabled={canViewOrders}>
                                            {order.id}
                                        </RecordLink>
                                    </td>
                                    <td>{orderStatusLabels[order.status]}</td>
                                    <td>
                                        {order.currency} {order.gift_card_total}
                                    </td>
                                    <td>
                                        {order.currency} {order.gift_card_refunded}
                                    </td>
                                </tr>
                            ))}
                        </Table>
                    </Card>
                )}
            </div>
        </AdminLayout>
    );
}
