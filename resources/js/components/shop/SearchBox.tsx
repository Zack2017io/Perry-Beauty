import { Form, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useMoney } from '@/lib/money';
import type { ProductCardData } from './types';

const typingPause = 250;

/** Suggests products while the shopper types; Enter opens the full results. */
export default function SearchBox() {
    const [term, setTerm] = useState('');
    const suggestions = useSuggestions(term.trim());
    const close = () => setTerm('');

    return (
        <Form action="/products" method="get" role="search" className="relative w-full sm:w-64" onSuccess={close} onKeyDown={(event) => event.key === 'Escape' && close()}>
            <label htmlFor="shop-search" className="sr-only">
                Search products
            </label>
            <input
                id="shop-search"
                name="search"
                type="search"
                autoComplete="off"
                placeholder="Search"
                value={term}
                onChange={(event) => setTerm(event.target.value)}
                className="min-h-11 w-full rounded-md border border-primary/40 bg-surface px-3 text-contrast"
            />
            <p role="status" className="sr-only">
                {suggestions.length > 0 && `${suggestions.length} suggestions`}
            </p>
            {suggestions.length > 0 && <Suggestions products={suggestions} onChoose={close} />}
        </Form>
    );
}

function Suggestions({ products, onChoose }: { products: ProductCardData[]; onChoose: () => void }) {
    const money = useMoney();

    return (
        <ul className="absolute inset-x-0 top-full z-20 mt-1 overflow-hidden rounded-md bg-surface shadow-lg">
            {products.map((product) => (
                <li key={product.id}>
                    <Link href={`/products/${product.slug}`} onClick={onChoose} className="flex min-h-14 items-center gap-3 px-3 py-2 text-sm -outline-offset-2 hover:bg-background">
                        {product.photo && <img src={product.photo.url} alt="" className="size-10 rounded object-cover" />}
                        <span className="grow">{product.name}</span>
                        {money(product.price)}
                    </Link>
                </li>
            ))}
        </ul>
    );
}

function useSuggestions(term: string) {
    const [suggestions, setSuggestions] = useState<ProductCardData[]>([]);

    useEffect(() => {
        if (term.length < 2) {
            setSuggestions([]);
            return;
        }

        const request = new AbortController();
        const timer = setTimeout(async () => {
            try {
                const response = await fetch(`/search/suggestions?${new URLSearchParams({ term })}`, { signal: request.signal });
                setSuggestions(response.ok ? await response.json() : []);
            } catch {
                // A newer search replaced this one, or the connection dropped. Enter still works.
            }
        }, typingPause);

        return () => {
            clearTimeout(timer);
            request.abort();
        };
    }, [term]);

    return suggestions;
}
