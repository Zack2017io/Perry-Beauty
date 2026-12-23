import { router } from '@inertiajs/react';
import { useState, type KeyboardEvent } from 'react';
import { Button, Field } from '@/components/ui';

/** Not a form of its own, because it is also shown inside the checkout form. */
export default function DiscountCode({ code, problem }: { code: string | null; problem: string | null }) {
    const [typed, setTyped] = useState('');
    const [error, setError] = useState<string>();
    const options = { preserveScroll: true, preserveState: true, onError: (errors: Record<string, string>) => setError(errors.code) };
    const apply = () => router.post('/bag/discount', { code: typed }, options);

    function applyOnEnter(event: KeyboardEvent) {
        if (event.key === 'Enter') {
            event.preventDefault();
            apply();
        }
    }

    return code ? (
        <div className="text-sm">
            <p>
                Code {code}{' '}
                <button type="button" className="min-h-11 cursor-pointer px-2 underline" onClick={() => router.delete('/bag/discount', options)}>
                    Remove<span className="sr-only"> code {code}</span>
                </button>
            </p>
            {problem && <p className="text-red-800">{problem}</p>}
        </div>
    ) : (
        <div className="flex items-start gap-3">
            <div className="grow">
                <Field label="Discount code" hideLabel placeholder="Discount code" autoComplete="off" value={typed} onChange={(e) => setTyped(e.target.value)} onKeyDown={applyOnEnter} error={error} />
            </div>
            <Button type="button" variant="secondary" disabled={!typed} onClick={apply}>
                Apply
            </Button>
        </div>
    );
}
