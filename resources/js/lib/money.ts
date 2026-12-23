import { usePage } from '@inertiajs/react';
import type { SharedProps } from '@/types';

/** Returns a function that writes an amount in the given currency, or else the store's default. */
export function useMoney(currency?: string) {
    const { store } = usePage<SharedProps>().props;
    const format = new Intl.NumberFormat(undefined, { style: 'currency', currency: currency ?? store.currency });

    return (amount: string) => format.format(Number(amount));
}
