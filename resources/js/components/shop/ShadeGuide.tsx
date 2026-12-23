import { Link } from '@inertiajs/react';
import Swatch from './Swatch';
import type { Option } from './types';

/** Every shade on sale, each leading to the products that come in it. */
export default function ShadeGuide({ options }: { options: Option[] }) {
    return options.map((option) => (
        <ul key={option.name} className="flex flex-wrap gap-x-6 gap-y-8">
            {option.values.map((value) => (
                <li key={value.id} className="w-24">
                    <Link href="/products" data={{ options: [`${option.name}:${value.name}`] }} className="group block text-center text-sm">
                        <Swatch value={value} className="size-20" />
                        <span className="mt-2 block group-hover:underline">{value.name}</span>
                        {value.code && <span className="block text-xs">{value.code}</span>}
                    </Link>
                </li>
            ))}
        </ul>
    ));
}
