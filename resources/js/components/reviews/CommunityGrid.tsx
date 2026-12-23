import { Link } from '@inertiajs/react';
import Stars from './Stars';

export type CommunityPhoto = { id: number; url: string; name: string; rating: number; product: { name: string; slug: string } };

export default function CommunityGrid({ photos }: { photos: CommunityPhoto[] }) {
    return (
        <ul className="grid grid-cols-2 gap-4 md:grid-cols-4">
            {photos.map(({ id, url, name, rating, product }) => (
                <li key={id}>
                    <Link href={`/products/${product.slug}`} className="group block">
                        <img src={url} alt={`${product.name}, photo by ${name}`} loading="lazy" className="aspect-square w-full rounded-md object-cover" />
                        <p className="mt-2 text-sm">
                            <Stars rating={rating} /> {name}
                        </p>
                        <p className="text-sm group-hover:underline">{product.name}</p>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
