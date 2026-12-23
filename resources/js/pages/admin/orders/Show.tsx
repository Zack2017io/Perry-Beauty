import { Form, usePage } from '@inertiajs/react';
import { OrderContents, orderStatusLabels, Tracking, type OrderDetails, type OrderStatus } from '@/components/orders';
import AddressText from '@/components/shop/AddressText';
import { Button, Card, Field, FormError } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { SharedProps } from '@/types';

export default function OrderShow({ order, nextStatuses }: { order: OrderDetails; nextStatuses: OrderStatus[] }) {
    const canManage = usePage<SharedProps>().props.auth?.permissions.includes('sales::orders::manage');

    return (
        <AdminLayout title={`Order ${order.id}`}>
            <div className="grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
                <Card title="Items">
                    <OrderContents order={order} />
                </Card>
                <div className="space-y-6">
                    <Card title={orderStatusLabels[order.status]}>
                        <p className="mb-2 text-sm">Ordered {new Date(order.createdAt).toLocaleString()}</p>
                        <Tracking order={order} />
                        {canManage && nextStatuses.map((status) => <StatusForm key={status} orderId={order.id} status={status} />)}
                    </Card>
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

function StatusForm({ orderId, status }: { orderId: number; status: OrderStatus }) {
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
                    {status === 'cancelled' && <p className="text-sm">Puts the items back in stock and emails the customer.</p>}
                    <FormError>{errors.status}</FormError>
                    <Button variant={status === 'cancelled' ? 'danger' : 'primary'} disabled={processing}>
                        {actions[status]}
                    </Button>
                </>
            )}
        </Form>
    );
}
