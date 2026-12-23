import { usePage } from '@inertiajs/react';
import type { ShopProps } from '@/components/shop/types';

/** Returns a function that writes an amount in the given currency, or else the one the shopper chose. */
export function useMoney(currency?: string) {
    const { shop } = usePage<ShopProps>().props;
    const format = new Intl.NumberFormat(undefined, { style: 'currency', currency: currency ?? shop.currency });

    return (amount: string) => format.format(Number(amount));
}
