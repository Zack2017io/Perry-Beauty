import CollectionGrid from '@/components/shop/CollectionGrid';
import type { CollectionData } from '@/components/shop/types';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

export default function Collections({ collections }: { collections: CollectionData[] }) {
    return (
        <ShopLayout title="Collections">
            <ShopSection heading="Collections" level="h1">
                {collections.length > 0 ? <CollectionGrid collections={collections} /> : <p>There are no collections yet.</p>}
            </ShopSection>
        </ShopLayout>
    );
}
