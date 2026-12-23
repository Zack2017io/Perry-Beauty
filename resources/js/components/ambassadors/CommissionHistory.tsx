import { Pagination, Table } from '@/components/ui';
import type { Paginated } from '@/types';

export type Balances = { payable: string; waiting: string; paid: string; currency: string };
export type History = {
    balances: Balances;
    entries: Paginated<{ id: number; amount: string; currency: string; created_at: string; orderId: number; via: 'code' | 'link'; isPaid: boolean }>;
    payouts: { id: number; amount: string; currency: string; reference: string | null; created_at: string }[];
};

const day = (moment: string) => new Date(moment).toLocaleDateString();

/** What an ambassador earned and was paid, for themselves and for the admin. */
export default function CommissionHistory({ balances, entries, payouts }: History) {
    return (
        <div className="space-y-8">
            <dl className="grid gap-4 text-sm sm:grid-cols-3">
                {(['payable', 'waiting', 'paid'] as const).map((part) => (
                    <div key={part}>
                        <dt>{{ payable: 'Ready to be paid', waiting: 'Still waiting', paid: 'Paid so far' }[part]}</dt>
                        <dd className="text-lg font-semibold">
                            {balances.currency} {balances[part]}
                        </dd>
                    </div>
                ))}
            </dl>
            {entries.data.length === 0 ? (
                <p>No commission yet.</p>
            ) : (
                <section>
                    <h3 className="mb-2 font-semibold">Commission</h3>
                    <Table headings={['Date', 'Order', 'By', 'Amount', 'Paid']}>
                        {entries.data.map((entry) => (
                            <tr key={entry.id}>
                                <td>{day(entry.created_at)}</td>
                                <td>{entry.orderId}</td>
                                <td>{entry.via === 'code' ? 'Code' : 'Link'}</td>
                                <td>
                                    {entry.currency} {entry.amount}
                                    {Number(entry.amount) < 0 && ' (refund)'}
                                </td>
                                <td>{entry.isPaid ? 'Yes' : 'No'}</td>
                            </tr>
                        ))}
                    </Table>
                    <Pagination page={entries} />
                </section>
            )}
            {payouts.length > 0 && (
                <section>
                    <h3 className="mb-2 font-semibold">Payouts</h3>
                    <Table headings={['Date', 'Amount', 'Reference']}>
                        {payouts.map((payout) => (
                            <tr key={payout.id}>
                                <td>{day(payout.created_at)}</td>
                                <td>
                                    {payout.currency} {payout.amount}
                                </td>
                                <td>{payout.reference}</td>
                            </tr>
                        ))}
                    </Table>
                </section>
            )}
        </div>
    );
}
