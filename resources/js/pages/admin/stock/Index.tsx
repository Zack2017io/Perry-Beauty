import { usePage } from '@inertiajs/react';
import { SearchForm } from '@/components/forms';
import { ButtonLink, Checkbox, Pagination, RecordLink, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated, SharedProps } from '@/types';

type StockRow = { id: number; product: string; title: string; sku: string; total: number; onHand: Record<string, number> };
type Props = {
    variants: Paginated<StockRow>;
    locations: { id: number; name: string }[];
    lowStockThreshold: number;
    filters: { search: string; low: boolean };
};

export default function StockIndex({ variants, locations, lowStockThreshold, filters }: Props) {
    const canManageLocations = usePage<SharedProps>().props.auth?.permissions.includes('inventory::locations::manage');

    return (
        <AdminLayout
            title="Stock"
            action={
                canManageLocations && (
                    <ButtonLink variant="secondary" href="/admin/stock/locations">
                        Locations
                    </ButtonLink>
                )
            }
        >
            {locations.length === 0 && <p className="mb-4">Add a location before entering stock, such as your shop or storeroom.</p>}
            <SearchForm action="/admin/stock" search={filters.search} label="Product or SKU">
                <Checkbox label={`Only low stock (${lowStockThreshold} or fewer)`} name="low" value="1" defaultChecked={filters.low} />
            </SearchForm>
            {variants.data.length === 0 ? (
                <p>Nothing found.</p>
            ) : (
                <Table headings={['Product', 'SKU', ...locations.map((location) => location.name), 'Total']}>
                    {variants.data.map((variant) => (
                        <tr key={variant.id}>
                            <td>
                                <RecordLink href={`/admin/stock/${variant.id}`} enabled>
                                    {variant.product}
                                </RecordLink>
                                <span className="block">{variant.title}</span>
                            </td>
                            <td>{variant.sku}</td>
                            {locations.map((location) => (
                                <td key={location.id}>{variant.onHand[location.id] ?? 0}</td>
                            ))}
                            <td className="font-semibold">{variant.total}</td>
                        </tr>
                    ))}
                </Table>
            )}
            <Pagination page={variants} />
        </AdminLayout>
    );
}
