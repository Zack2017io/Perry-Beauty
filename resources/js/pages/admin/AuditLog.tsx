import { Pagination, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated } from '@/types';

type AuditRow = {
    id: number;
    event: string;
    user: string | null;
    subject: string | null;
    changes: Record<string, unknown> | null;
    ipAddress: string | null;
    createdAt: string;
};

export default function AuditLog({ events }: { events: Paginated<AuditRow> }) {
    return (
        <AdminLayout title="Audit log">
            <Table headings={['When', 'Who', 'Event', 'Affected', 'IP address', 'Details']}>
                {events.data.map((event) => (
                    <tr key={event.id} className="align-top">
                        <td className="whitespace-nowrap">{new Date(event.createdAt).toLocaleString()}</td>
                        <td>{event.user ?? 'System or guest'}</td>
                        <td>{event.event}</td>
                        <td>{event.subject}</td>
                        <td>{event.ipAddress}</td>
                        <td>
                            {event.changes && (
                                <details>
                                    <summary className="cursor-pointer underline">View</summary>
                                    <pre className="mt-2 max-w-sm text-xs break-words whitespace-pre-wrap">{JSON.stringify(event.changes, null, 2)}</pre>
                                </details>
                            )}
                        </td>
                    </tr>
                ))}
            </Table>
            <Pagination previous={events.prev_page_url} next={events.next_page_url} />
        </AdminLayout>
    );
}
