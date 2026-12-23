import { Pagination, Table } from '@/components/ui';
import type { Paginated } from '@/types';

export type PointEntry = { id: number; points: number; reason: 'order' | 'refund' | 'reward' | 'adjusted'; note: string | null; order_id: number | null; created_at: string };

const describe = ({ reason, note, order_id }: PointEntry) =>
    ({ order: `Order ${order_id ?? ''}`, refund: `Refund of order ${order_id ?? ''}`, reward: 'Swapped for a reward', adjusted: note })[reason];

/** How a customer got and used points, for the customer and for the admin. */
export default function PointsHistory({ entries }: { entries: Paginated<PointEntry> }) {
    return entries.data.length === 0 ? (
        <p>No points yet.</p>
    ) : (
        <>
            <Table headings={['Date', 'What', 'Points']}>
                {entries.data.map((entry) => (
                    <tr key={entry.id}>
                        <td>{new Date(entry.created_at).toLocaleDateString()}</td>
                        <td>{describe(entry)}</td>
                        <td>{entry.points > 0 ? `+${entry.points}` : entry.points}</td>
                    </tr>
                ))}
            </Table>
            <Pagination page={entries} />
        </>
    );
}
