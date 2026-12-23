import { Form } from '@inertiajs/react';
import PointsHistory, { type PointEntry } from '@/components/PointsHistory';
import { Button, FormError } from '@/components/ui';
import AccountLayout from '@/layouts/AccountLayout';
import { useMoney } from '@/lib/money';
import type { Paginated } from '@/types';

type Props = {
    balance: number;
    pointsPerUnit: number;
    currency: string;
    rewards: { points: number; amount: string }[];
    codes: { id: number; code: string; value: string }[];
    entries: Paginated<PointEntry>;
};

export default function Rewards({ balance, pointsPerUnit, currency, rewards, codes, entries }: Props) {
    const money = useMoney(currency);

    return (
        <AccountLayout title="Rewards">
            <div className="max-w-2xl space-y-10">
                <section>
                    <h2 className="text-lg font-semibold">You have {balance} points</h2>
                    <p className="mt-2 text-sm">
                        You earn {pointsPerUnit} for each {money('1')} you spend while signed in. Points arrive when your order is shipped.
                    </p>
                </section>
                <Form action="/account/rewards" method="post" options={{ preserveScroll: true }}>
                    {({ errors, processing }) => (
                        <fieldset>
                            <legend className="mb-2 text-lg font-semibold">Swap your points</legend>
                            <FormError>{errors.points}</FormError>
                            {rewards.map(({ points, amount }) => (
                                <div key={points} className="flex items-center justify-between gap-6 border-b border-primary/15 py-3 text-sm">
                                    <span>
                                        {money(amount)} off for {points} points
                                    </span>
                                    <Button name="points" value={points} variant="secondary" disabled={processing || balance < points}>
                                        Swap<span className="sr-only"> {points} points</span>
                                    </Button>
                                </div>
                            ))}
                        </fieldset>
                    )}
                </Form>
                {codes.length > 0 && (
                    <section>
                        <h2 className="mb-2 text-lg font-semibold">Your codes</h2>
                        <p className="mb-2 text-sm">Type one in your bag or at checkout. Each works once.</p>
                        <ul>
                            {codes.map(({ id, code, value }) => (
                                <li key={id} className="flex justify-between gap-6 border-b border-primary/15 py-3 text-sm">
                                    <span className="font-medium">{code}</span>
                                    {money(value)} off
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
                <section>
                    <h2 className="mb-2 text-lg font-semibold">History</h2>
                    <PointsHistory entries={entries} />
                </section>
            </div>
        </AccountLayout>
    );
}
