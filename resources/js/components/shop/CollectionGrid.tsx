import { Link } from '@inertiajs/react';
import type { CollectionData } from './types';

export default function CollectionGrid({ collections }: { collections: CollectionData[] }) {
    return (
        <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {collections.map(({ id, name, slug, description, photoUrl }) => (
                <li key={id}>
                    <Link href={`/collections/${slug}`} className="group block h-full overflow-hidden rounded-md bg-surface">
                        {photoUrl && <img src={photoUrl} alt="" loading="lazy" className="aspect-[4/5] w-full object-cover" />}
                        <div className="p-6">
                            <h3 className="font-display text-3xl group-hover:underline">{name}</h3>
                            {description && <p className="mt-2 text-sm">{description}</p>}
                        </div>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
