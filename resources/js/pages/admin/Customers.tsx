import { usePage } from '@inertiajs/react';
import { SearchForm } from '@/components/forms';
import { Pagination, RecordLink, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated, SharedProps } from '@/types';

type Customer = { id: number; name: string; email: string; created_at: string };

export default function Customers({ customers, search }: { customers: Paginated<Customer>; search: string }) {
    const permissions = usePage<SharedProps>().props.auth?.permissions ?? [];
    const canViewOrders = permissions.includes('sales::orders::view');
    const canManagePoints = permissions.includes('loyalty::points::manage');

    return (
        <AdminLayout title="Customers">
            <SearchForm action="/admin/customers" search={search} label="Name or email" />
            {customers.data.length === 0 ? (
                <p>No customers found.</p>
            ) : (
                <Table headings={['Name', 'Email', 'Joined', ...(canManagePoints ? ['Loyalty'] : [])]}>
                    {customers.data.map((customer) => (
                        <tr key={customer.id}>
                            <td>
                                <RecordLink href={`/admin/orders?search=${encodeURIComponent(customer.email)}`} enabled={canViewOrders}>
                                    {customer.name}
                                </RecordLink>
                            </td>
                            <td>{customer.email}</td>
                            <td>{new Date(customer.created_at).toLocaleDateString()}</td>
                            {canManagePoints && (
                                <td>
                                    <RecordLink href={`/admin/customers/${customer.id}/points`} enabled>
                                        Points<span className="sr-only"> of {customer.name}</span>
                                    </RecordLink>
                                </td>
                            )}
                        </tr>
                    ))}
                </Table>
            )}
            <Pagination page={customers} />
        </AdminLayout>
    );
}
