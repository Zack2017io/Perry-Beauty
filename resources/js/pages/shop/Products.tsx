import ProductFilters, { type Filters } from '@/components/shop/ProductFilters';
import ProductGrid from '@/components/shop/ProductGrid';
import type { CollectionData, Option, ProductCardData } from '@/components/shop/types';
import { Pagination } from '@/components/ui';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';
import type { Paginated } from '@/types';

type Props = { collection: CollectionData | null; products: Paginated<ProductCardData>; total: number; filters: Filters; options: Option[] };

export default function Products({ collection, products, total, filters, options }: Props) {
    const title = collection?.name ?? (filters.search ? `Results for “${filters.search}”` : 'Shop All');

    return (
        <ShopLayout title={title} description={collection?.description}>
            <ShopSection heading={title} level="h1">
                {collection?.description && <p className="-mt-3 mb-8 max-w-prose whitespace-pre-line">{collection.description}</p>}
                <ProductFilters action={collection ? `/collections/${collection.slug}` : '/products'} filters={filters} options={options} />
                <p role="status" className="mb-6 text-sm">
                    {total === 0 ? 'No products found.' : `${total} ${total === 1 ? 'product' : 'products'}`}
                </p>
                <ProductGrid products={products.data} />
                <Pagination page={products} />
            </ShopSection>
        </ShopLayout>
    );
}
