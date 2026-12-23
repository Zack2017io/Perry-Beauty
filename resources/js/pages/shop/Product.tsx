import { useState } from 'react';
import ReviewList from '@/components/reviews/ReviewList';
import AddToBag from '@/components/shop/AddToBag';
import OptionPicker from '@/components/shop/OptionPicker';
import PhotoGallery from '@/components/shop/PhotoGallery';
import ProductGrid from '@/components/shop/ProductGrid';
import TermsText, { type ProductTerms } from '@/components/shop/TermsText';
import type { Option, Photo, ProductCardData } from '@/components/shop/types';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';
import { useMoney } from '@/lib/money';

type Variant = { id: number; sku: string; price: string; valueIds: number[]; isAvailable: boolean };
type ProductDetails = {
    name: string;
    slug: string;
    description: string | null;
    specifications: { name: string; value: string }[];
    photos: Photo[];
    terms: ProductTerms | null;
    options: Option[];
    variants: Variant[];
};

export default function Product({ product, related }: { product: ProductDetails; related: ProductCardData[] }) {
    return (
        <ShopLayout title={product.name} description={product.description}>
            <ShopSection>
                <Details key={product.slug} product={product} />
            </ShopSection>
            <ShopSection heading="Reviews">
                <ReviewList key={product.slug} productSlug={product.slug} />
            </ShopSection>
            {related.length > 0 && (
                <ShopSection heading="You may also like">
                    <ProductGrid products={related} />
                </ShopSection>
            )}
        </ShopLayout>
    );
}

function Details({ product }: { product: ProductDetails }) {
    const { variants, options } = product;
    const [valueIds, setValueIds] = useState((variants.find((variant) => variant.isAvailable) ?? variants[0]).valueIds);
    const variant = variants.find((item) => item.valueIds.every((id) => valueIds.includes(id)));
    const photos = photosFor(product.photos, valueIds);

    function select(option: Option, valueId: number) {
        const others = valueIds.filter((id) => !option.values.some((value) => value.id === id));
        setValueIds([...others, valueId]);
    }

    return (
        <div className="grid gap-10 md:grid-cols-2 lg:gap-16">
            {photos.length > 0 && <PhotoGallery key={photos.map((photo) => photo.id).join()} photos={photos} />}
            <div className="space-y-8">
                <div>
                    <h1 className="font-display text-4xl sm:text-5xl">{product.name}</h1>
                    <VariantStatus variant={variant} />
                </div>
                {product.terms && <TermsText terms={product.terms} />}
                {options.map((option) => (
                    <OptionPicker
                        key={option.name}
                        option={option}
                        selectedId={option.values.find((value) => valueIds.includes(value.id))?.id}
                        onSelect={(valueId) => select(option, valueId)}
                    />
                ))}
                {variant?.isAvailable && <AddToBag key={variant.id} variantId={variant.id} />}
                {product.description && <p className="max-w-prose whitespace-pre-line">{product.description}</p>}
                <Specifications rows={product.specifications} />
            </div>
        </div>
    );
}

/** Photos of the chosen values first, then general ones; photos of other shades are left out. */
function photosFor(photos: Photo[], valueIds: number[]) {
    const chosen = photos.filter((photo) => photo.valueId !== null && valueIds.includes(photo.valueId));
    const matching = [...chosen, ...photos.filter((photo) => photo.valueId === null)];

    return matching.length > 0 ? matching : photos;
}

function VariantStatus({ variant }: { variant?: Variant }) {
    const money = useMoney();

    return (
        <div aria-live="polite" className="mt-4">
            {variant ? (
                <>
                    <p className="text-xl">{money(variant.price)}</p>
                    <p className="mt-1 text-sm">
                        {variant.isAvailable ? 'Available' : 'Sold out'} · {variant.sku}
                    </p>
                </>
            ) : (
                <p>This combination is not available.</p>
            )}
        </div>
    );
}

function Specifications({ rows }: { rows: ProductDetails['specifications'] }) {
    return rows.length > 0 ? (
        <dl className="max-w-prose text-sm">
            {rows.map((row, index) => (
                <div key={index} className="grid grid-cols-[10rem_1fr] gap-4 border-t border-primary/20 py-3">
                    <dt className="font-medium">{row.name}</dt>
                    <dd>{row.value}</dd>
                </div>
            ))}
        </dl>
    ) : null;
}
