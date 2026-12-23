import { router } from '@inertiajs/react';
import { useState, type KeyboardEvent } from 'react';
import { Button, Field } from '@/components/ui';
import { useMoney } from '@/lib/money';
import type { BagContents } from '@/pages/shop/Bag';

const options = { preserveScroll: true, preserveState: true };

/** The discount code and the gift card of a bag. Not a form of its own, because it is also shown inside the checkout form. */
export default function BagCodes({ contents: { discount, giftCard } }: { contents: BagContents }) {
    const money = useMoney();

    return (
        <div className="space-y-3">
            {discount.code && <UsedCode name={`Code ${discount.code}`} problem={discount.problem} url="/bag/discount" />}
            {giftCard && <UsedCode name={`Gift card ending in ${giftCard.lastFour}`} detail={giftCard.problem ? undefined : `${money(giftCard.available)} available`} problem={giftCard.problem} url="/bag/gift-card" />}
            {!(discount.code && giftCard) && (
                <CodeField key={`${discount.code}-${giftCard?.lastFour}`} label={discount.code ? 'Gift card' : giftCard ? 'Discount code' : 'Discount code or gift card'} />
            )}
        </div>
    );
}

function UsedCode({ name, detail, problem, url }: { name: string; detail?: string; problem: string | null; url: string }) {
    return (
        <div className="text-sm">
            <p>
                {name}{' '}
                <button type="button" className="min-h-11 cursor-pointer px-2 underline" onClick={() => router.delete(url, options)}>
                    Remove<span className="sr-only"> {name}</span>
                </button>
            </p>
            {detail && <p>{detail}</p>}
            {problem && <p className="text-red-800">{problem}</p>}
        </div>
    );
}

function CodeField({ label }: { label: string }) {
    const [typed, setTyped] = useState('');
    const [error, setError] = useState<string>();
    const apply = () => router.post('/bag/discount', { code: typed }, { ...options, onError: (errors) => setError(errors.code) });

    function applyOnEnter(event: KeyboardEvent) {
        if (event.key === 'Enter') {
            event.preventDefault();
            apply();
        }
    }

    return (
        <div className="flex items-start gap-3">
            <div className="grow">
                <Field label={label} hideLabel placeholder={label} autoComplete="off" value={typed} onChange={(e) => setTyped(e.target.value)} onKeyDown={applyOnEnter} error={error} />
            </div>
            <Button type="button" variant="secondary" disabled={!typed} onClick={apply}>
                Apply
            </Button>
        </div>
    );
}
