import { SearchForm } from '@/components/forms';
import { orderStatusLabels, type OrderStatus, type OrderSummary } from '@/components/orders';
import { Pagination, RecordLink, Select, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { useMoney } from '@/lib/money';
import type { Paginated } from '@/types';

type Props = { orders: Paginated<OrderSummary>; filters: { search: string; status: OrderStatus | null } };

export default function OrdersIndex({ orders, filters }: Props) {
    return (
        <AdminLayout title="Orders">
            <SearchForm action="/admin/orders" search={filters.search} label="Order number or email">
                <div className="w-40">
                    <Select label="Status" name="status" defaultValue={filters.status ?? ''}>
                        <option value="">All</option>
                        {Object.entries(orderStatusLabels).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </Select>
                </div>
            </SearchForm>
            {orders.data.length === 0 ? (
                <p>No orders found.</p>
            ) : (
                <Table headings={['Order', 'Date', 'Email', 'Status', 'Total']}>
                    {orders.data.map((order) => (
                        <Row key={order.id} order={order} />
                    ))}
                </Table>
            )}
            <Pagination page={orders} />
        </AdminLayout>
    );
}

function Row({ order }: { order: OrderSummary }) {
    const money = useMoney(order.currency);

    return (
        <tr>
            <td>
                <RecordLink href={`/admin/orders/${order.id}`} enabled>
                    {order.id}
                </RecordLink>
            </td>
            <td>{new Date(order.createdAt).toLocaleString()}</td>
            <td>{order.email}</td>
            <td>{orderStatusLabels[order.status]}</td>
            <td>{money(order.total)}</td>
        </tr>
    );
}
