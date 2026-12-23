import { orderStatusLabels, type OrderSummary } from '@/components/orders';
import { Pagination, RecordLink, Table } from '@/components/ui';
import AccountLayout from '@/layouts/AccountLayout';
import { useMoney } from '@/lib/money';
import type { Paginated } from '@/types';

type CustomerOrder = OrderSummary & { token: string };

export default function Orders({ orders }: { orders: Paginated<CustomerOrder> }) {
    return (
        <AccountLayout title="Orders">
            {orders.data.length === 0 ? (
                <p>You have no orders yet.</p>
            ) : (
                <Table headings={['Order', 'Date', 'Status', 'Total']}>
                    {orders.data.map((order) => (
                        <Row key={order.id} order={order} />
                    ))}
                </Table>
            )}
            <Pagination page={orders} />
        </AccountLayout>
    );
}

function Row({ order }: { order: CustomerOrder }) {
    const money = useMoney(order.currency);

    return (
        <tr>
            <td>
                <RecordLink href={`/orders/${order.token}`} enabled>
                    {order.id}
                </RecordLink>
            </td>
            <td>{new Date(order.createdAt).toLocaleDateString()}</td>
            <td>{orderStatusLabels[order.status]}</td>
            <td>{money(order.total)}</td>
        </tr>
    );
}
