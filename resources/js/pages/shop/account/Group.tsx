import { Link, usePage } from '@inertiajs/react';
import { shopButtonClass } from '@/components/shop/ShopLink';
import TermsText, { type Tier } from '@/components/shop/TermsText';
import type { ShopProps } from '@/components/shop/types';
import AccountLayout from '@/layouts/AccountLayout';
import type { ApplicationStatus } from '@/lib/applications';
import { useMoney } from '@/lib/money';

type Terms = { tiers: Tier[]; minimum_quantity: number | null; minimum_subtotal: string | null };

const statusTexts: Record<ApplicationStatus, string> = {
    applied: 'We have your application and will email you our answer.',
    approved: 'You see your own prices in the shop while you are signed in.',
    declined: 'We could not accept your application.',
    ended: 'Your membership has ended.',
};

export default function Group({ status, terms }: { status: ApplicationStatus; terms: Terms | null }) {
    const { membership, store } = usePage<ShopProps>().props;
    const money = useMoney(store.currency);
    const name = membership?.name ?? '';

    return (
        <AccountLayout title={name}>
            <div className="max-w-2xl space-y-6">
                <p>{statusTexts[status]}</p>
                {terms && (
                    <>
                        <TermsText terms={{ name, tiers: terms.tiers, minimum: terms.minimum_quantity ?? 1 }} />
                        <p className="text-sm">
                            Counted per product. Some products have other prices, shown on their page.
                            {terms.minimum_subtotal && ` An order must be at least ${money(terms.minimum_subtotal)} before delivery.`}
                        </p>
                        <Link href="/account/order-form" className={shopButtonClass}>
                            Order form
                        </Link>
                    </>
                )}
            </div>
        </AccountLayout>
    );
}
