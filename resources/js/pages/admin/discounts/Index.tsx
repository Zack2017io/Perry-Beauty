import { usePage } from '@inertiajs/react';
import { ButtonLink, Pagination, RecordLink, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated, SharedProps } from '@/types';
import type { DiscountKind } from './Form';

type Discount = {
    id: number;
    name: string;
    code: string | null;
    kind: DiscountKind;
    value: string | null;
    usage_limit: number | null;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
    orders_count: number;
};

function status({ is_active, starts_at, ends_at, usage_limit, orders_count }: Discount) {
    if (!is_active) return 'Off';
    if (ends_at && new Date(ends_at) < new Date()) return 'Ended';
    if (starts_at && new Date(starts_at) > new Date()) return `Starts ${new Date(starts_at).toLocaleDateString()}`;
    return usage_limit !== null && orders_count >= usage_limit ? 'Used up' : 'Active';
}

export default function DiscountIndex({ discounts }: { discounts: Paginated<Discount> }) {
    const { currency } = usePage<SharedProps>().props.store;
    const amount = ({ kind, value }: Discount) => ({ percentage: `${Number(value)}%`, amount: `${currency} ${value}`, free_delivery: 'Free delivery' })[kind];

    return (
        <AdminLayout title="Discounts" action={<ButtonLink href="/admin/discounts/create">Add discount</ButtonLink>}>
            {discounts.data.length === 0 ? (
                <p>No discounts yet. Add a code to share, or a discount that is applied automatically.</p>
            ) : (
                <>
                    <Table headings={['Discount', 'Code', 'Saves', 'Orders', 'Status']}>
                        {discounts.data.map((discount) => (
                            <tr key={discount.id}>
                                <td>
                                    <RecordLink href={`/admin/discounts/${discount.id}/edit`} enabled>
                                        {discount.name}
                                    </RecordLink>
                                </td>
                                <td>{discount.code ?? 'Automatic'}</td>
                                <td>{amount(discount)}</td>
                                <td>
                                    {discount.orders_count}
                                    {discount.usage_limit !== null && ` of ${discount.usage_limit}`}
                                </td>
                                <td>{status(discount)}</td>
                            </tr>
                        ))}
                    </Table>
                    <Pagination page={discounts} />
                </>
            )}
        </AdminLayout>
    );
}
