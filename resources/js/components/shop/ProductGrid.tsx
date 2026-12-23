import { Link } from '@inertiajs/react';
import { useMoney } from '@/lib/money';
import Stars from '@/components/reviews/Stars';
import Swatch from './Swatch';
import type { ProductCardData } from './types';

const shownSwatches = 6;

export default function ProductGrid({ products }: { products: ProductCardData[] }) {
    return (
        <ul className="grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4 lg:gap-x-6">
            {products.map((product) => (
                <li key={product.id}>
                    <ProductCard product={product} />
                </li>
            ))}
        </ul>
    );
}

function ProductCard({ product }: { product: ProductCardData }) {
    const money = useMoney();
    const { photo, swatches } = product;

    return (
        <Link href={`/products/${product.slug}`} className="group block">
            <div className="aspect-[4/5] overflow-hidden rounded-md bg-surface">
                {photo && (
                    <img src={photo.url} alt={photo.alt} loading="lazy" className="size-full object-cover transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none" />
                )}
            </div>
            <h3 className="mt-4 font-medium group-hover:underline">{product.name}</h3>
            <p className="mt-1 text-sm">
                {product.hasPriceRange && 'From '}
                {money(product.price)}
                {!product.isAvailable && ' · Sold out'}
            </p>
            {product.rating_count > 0 && (
                <p className="mt-1 text-sm">
                    <Stars rating={Number(product.rating_average)} /> <span className="sr-only">from</span> ({product.rating_count})
                </p>
            )}
            {swatches.length > 0 && (
                <p className="mt-3 flex items-center gap-1.5 text-xs">
                    <span className="sr-only">{swatches.length} shades</span>
                    {swatches.slice(0, shownSwatches).map((value) => (
                        <Swatch key={value.id} value={value} className="size-4" />
                    ))}
                    {swatches.length > shownSwatches && <span aria-hidden>+{swatches.length - shownSwatches}</span>}
                </p>
            )}
        </Link>
    );
}
