import { router, usePage } from '@inertiajs/react';
import { Select } from '@/components/ui';
import type { ShopProps } from './types';

export default function CurrencySelect() {
    const { currency, currencies } = usePage<ShopProps>().props.shop;

    return currencies.length > 1 ? (
        <Select label="Currency" hideLabel value={currency} onChange={(e) => router.post('/currency', { currency: e.target.value }, { preserveScroll: true, preserveState: true })}>
            {currencies.map((code) => (
                <option key={code}>{code}</option>
            ))}
        </Select>
    ) : null;
}
