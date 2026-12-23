import { usePage } from '@inertiajs/react';
import { SearchForm } from '@/components/forms';
import { statusLabels, type ProductStatus } from '@/components/products/types';
import { ButtonLink, Pagination, RecordLink, Select, Table, Thumbnail } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated, SharedProps } from '@/types';

type ProductRow = { id: number; name: string; status: ProductStatus; variantCount: number; photoUrl: string | null; canUpdate: boolean };
type Props = { products: Paginated<ProductRow>; filters: { search: string; status: ProductStatus | null } };

export default function ProductsIndex({ products, filters }: Props) {
    const canManage = usePage<SharedProps>().props.auth?.permissions.includes('catalog::products::manage');

    return (
        <AdminLayout title="Products" action={canManage && <ButtonLink href="/admin/products/create">Add product</ButtonLink>}>
            <SearchForm action="/admin/products" search={filters.search} label="Name or SKU">
                <div className="w-40">
                    <Select label="Status" name="status" defaultValue={filters.status ?? ''}>
                        <option value="">All</option>
                        {Object.entries(statusLabels).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </Select>
                </div>
            </SearchForm>
            {products.data.length === 0 ? (
                <p>No products found.</p>
            ) : (
                <Table headings={['Photo', 'Name', 'Status', 'Variants']}>
                    {products.data.map((product) => (
                        <tr key={product.id}>
                            <td>
                                <Thumbnail url={product.photoUrl} />
                            </td>
                            <td>
                                <RecordLink href={`/admin/products/${product.id}/edit`} enabled={product.canUpdate}>
                                    {product.name}
                                </RecordLink>
                            </td>
                            <td>{statusLabels[product.status]}</td>
                            <td>{product.variantCount}</td>
                        </tr>
                    ))}
                </Table>
            )}
            <Pagination page={products} />
        </AdminLayout>
    );
}
