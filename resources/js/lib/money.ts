import { usePage } from '@inertiajs/react';
import type { SharedProps } from '@/types';

/** Returns a function that writes an amount in the store's default currency. */
export function useMoney() {
    const { currency } = usePage<SharedProps>().props.store;
    const format = new Intl.NumberFormat(undefined, { style: 'currency', currency });

    return (amount: string) => format.format(Number(amount));
}
