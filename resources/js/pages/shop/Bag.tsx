import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { discountRow, Totals } from '@/components/orders';
import BagCodes from '@/components/shop/BagCodes';
import { shopButtonClass } from '@/components/shop/ShopLink';
import type { ShopProps } from '@/components/shop/types';
import { Button, Field } from '@/components/ui';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';
import { useMoney } from '@/lib/money';

export type BagLine = {
    variantId: number;
    name: string;
    slug: string;
    title: string;
    photoUrl: string | null;
    quantity: number;
    total: string;
    problem: string | null;
};
export type BagContents = {
    lines: BagLine[];
    subtotal: string;
    discount: { label: string | null; amount: string; freesDelivery: boolean; code: string | null; problem: string | null };
    giftCard: { lastFour: string; available: string; problem: string | null } | null;
    /** What the gift cards in this bag cost. Another gift card cannot pay for them. */
    giftCardsTotal: string;
    isByEmail: boolean;
    problem: string | null;
    isReady: boolean;
};

export default function Bag({ contents }: { contents: BagContents }) {
    const { lines, subtotal, discount, isReady } = contents;
    const { canCheckout } = usePage<ShopProps>().props.bag;
    const money = useMoney();

    return (
        <ShopLayout title="Your bag">
            <ShopSection heading="Your bag" level="h1">
                {lines.length === 0 ? (
                    <div className="space-y-6">
                        <p>Your bag is empty.</p>
                        <Link href="/products" className={shopButtonClass}>
                            Shop All
                        </Link>
                    </div>
                ) : (
                    <div className="grid gap-10 lg:grid-cols-[1fr_20rem] lg:gap-16">
                        <ul>
                            {lines.map((line) => (
                                <Line key={`${line.variantId}-${line.quantity}`} line={line} />
                            ))}
                        </ul>
                        <div className="space-y-5">
                            <Totals
                                rows={discount.label ? [['Subtotal', money(subtotal)], ...discountRow(discount.label, discount.amount, money)] : []}
                                total={money((Number(subtotal) - Number(discount.amount)).toFixed(2))}
                                totalLabel={contents.isByEmail ? 'Total' : 'Total before delivery'}
                            />
                            <BagCodes contents={contents} />
                            <p className="text-sm">{contents.isByEmail ? 'Gift cards are sent by email.' : 'Delivery is added at checkout.'}</p>
                            {contents.problem && <p className="text-sm text-red-800">{contents.problem}</p>}
                            {lines.some((line) => line.problem) && <p className="text-sm text-red-800">Change or remove the items marked above to continue.</p>}
                            {!canCheckout && <p className="text-sm font-medium">We are not taking orders online yet.</p>}
                            {canCheckout && isReady && (
                                <Link href="/checkout" className={`${shopButtonClass} w-full`}>
                                    Checkout
                                </Link>
                            )}
                        </div>
                    </div>
                )}
            </ShopSection>
        </ShopLayout>
    );
}

function Line({ line }: { line: BagLine }) {
    const money = useMoney();
    const [quantity, setQuantity] = useState(line.quantity);
    const [error, setError] = useState<string>();
    const url = `/bag/${line.variantId}`;
    const save = () => router.put(url, { quantity }, { preserveScroll: true, onError: (errors) => setError(errors.quantity) });

    return (
        <li className="flex gap-5 border-b border-primary/15 py-6 first:pt-0">
            {line.photoUrl && <img src={line.photoUrl} alt="" className="h-32 w-24 rounded-md object-cover" />}
            <div className="grow space-y-3">
                <div className="flex justify-between gap-6">
                    <div>
                        <Link href={`/products/${line.slug}`} className="font-medium hover:underline">
                            {line.name}
                        </Link>
                        <p className="text-sm">{line.title}</p>
                    </div>
                    {!line.problem && <p>{money(line.total)}</p>}
                </div>
                {line.problem && <p className="text-sm font-medium text-red-800">{line.problem}</p>}
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        save();
                    }}
                    className="flex flex-wrap items-start gap-3"
                >
                    <div className="w-24">
                        <Field label={`Quantity of ${line.name}, ${line.title}`} hideLabel type="number" min={1} value={quantity} onChange={(e) => setQuantity(Number(e.target.value))} required error={error} />
                    </div>
                    {quantity !== line.quantity && <Button variant="secondary">Update</Button>}
                    <button type="button" className="min-h-11 cursor-pointer px-2 text-sm underline" onClick={() => router.delete(url, { preserveScroll: true })}>
                        Remove<span className="sr-only"> {line.name}</span>
                    </button>
                </form>
            </div>
        </li>
    );
}
