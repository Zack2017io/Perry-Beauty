import { Form, usePage } from '@inertiajs/react';
import { OrderContents, orderStatusLabels, Tracking, type OrderDetails, type OrderStatus } from '@/components/orders';
import AddressText from '@/components/shop/AddressText';
import { Button, Card, Field, FormError } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { SharedProps } from '@/types';

type Props = { order: OrderDetails; exchange: { base_currency: string; exchange_rate: string }; nextStatuses: OrderStatus[]; customerGroup: string | null };

export default function OrderShow({ order, exchange, nextStatuses, customerGroup }: Props) {
    const permissions = usePage<SharedProps>().props.auth?.permissions ?? [];
    const canManage = permissions.includes('sales::orders::manage');
    const left = (Number(order.total) - Number(order.refunded_total)).toFixed(2);

    return (
        <AdminLayout title={`Order ${order.id}`}>
            <div className="grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
                <Card title="Items">
                    <OrderContents order={order} />
                </Card>
                <div className="space-y-6">
                    <Card title={orderStatusLabels[order.status]}>
                        <p className="mb-2 text-sm">Ordered {new Date(order.createdAt).toLocaleString()}</p>
                        {customerGroup && <p className="mb-2 text-sm">Customer group: {customerGroup}</p>}
                        {exchange.base_currency !== order.currency && (
                            <p className="mb-2 text-sm">
                                Exchange rate used: 1 {exchange.base_currency} = {Number(exchange.exchange_rate)} {order.currency}
                            </p>
                        )}
                        <Tracking order={order} />
                        {canManage && nextStatuses.map((status) => <StatusForm key={status} orderId={order.id} status={status} isPaid={order.isPaid} />)}
                    </Card>
                    {order.isPaid && Number(left) > 0 && permissions.includes('sales::orders::refund') && (
                        <Card title="Refund">
                            <RefundForm key={left} orderId={order.id} left={left} currency={order.currency} usedGiftCard={Number(order.gift_card_total) > 0} />
                        </Card>
                    )}
                    <Card title="Deliver to">
                        <AddressText address={order.address} />
                        <a href={`mailto:${order.email}`} className="mt-3 block text-sm break-all underline">
                            {order.email}
                        </a>
                    </Card>
                </div>
            </div>
        </AdminLayout>
    );
}

const actions: Partial<Record<OrderStatus, string>> = { shipped: 'Mark as shipped', delivered: 'Mark as delivered', cancelled: 'Cancel order' };

function RefundForm({ orderId, left, currency, usedGiftCard }: { orderId: number; left: string; currency: string; usedGiftCard: boolean }) {
    return (
        <Form action={`/admin/orders/${orderId}/refund`} method="post" className="space-y-4">
            {({ errors, processing }) => (
                <>
                    <Field
                        label={`Amount in ${currency}`}
                        name="amount"
                        type="number"
                        step="0.01"
                        min="0.01"
                        max={left}
                        defaultValue={left}
                        required
                        hint={`Goes back to the card or account they paid with${usedGiftCard ? ', and then to their gift card' : ''}. The stock does not change.`}
                        error={errors.amount ?? errors.refund}
                    />
                    <Button variant="danger" disabled={processing}>
                        Send refund
                    </Button>
                </>
            )}
        </Form>
    );
}

function StatusForm({ orderId, status, isPaid }: { orderId: number; status: OrderStatus; isPaid: boolean }) {
    return (
        <Form action={`/admin/orders/${orderId}`} method="put" transform={(data) => ({ ...data, status })} className="mt-5 space-y-4 border-t border-primary/15 pt-5">
            {({ errors, processing }) => (
                <>
                    {status === 'shipped' && (
                        <>
                            <Field label="Tracking number" name="tracking_number" hint="Optional. The customer gets it by email." error={errors.tracking_number} />
                            <Field label="Tracking link" name="tracking_url" type="url" error={errors.tracking_url} />
                        </>
                    )}
                    {status === 'cancelled' && <p className="text-sm">Puts the items back in stock{isPaid && ', refunds everything'} and emails the customer.</p>}
                    <FormError>{errors.status ?? errors.refund}</FormError>
                    <Button variant={status === 'cancelled' ? 'danger' : 'primary'} disabled={processing}>
                        {actions[status]}
                    </Button>
                </>
            )}
        </Form>
    );
}
