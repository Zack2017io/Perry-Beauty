import { SearchForm } from '@/components/forms';
import { ticketStatusLabels, type TicketStatus } from '@/components/support/Conversation';
import { Checkbox, Pagination, RecordLink, Select, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated } from '@/types';

type TicketRow = { id: number; name: string; status: TicketStatus; category: string; assignee: string | null; createdAt: string };
type Props = { tickets: Paginated<TicketRow>; filters: { search: string; status: TicketStatus | null; mine: boolean } };

export default function TicketsIndex({ tickets, filters }: Props) {
    return (
        <AdminLayout
            title="Support"
            action={
                <a href="/admin/tickets/export" className="text-sm underline">
                    Download all as CSV
                </a>
            }
        >
            <SearchForm action="/admin/tickets" search={filters.search} label="Number, name, email or order">
                <div className="w-40">
                    <Select label="Status" name="status" defaultValue={filters.status ?? ''}>
                        <option value="">All</option>
                        {Object.entries(ticketStatusLabels).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </Select>
                </div>
                <Checkbox label="Assigned to me" name="mine" value="1" defaultChecked={filters.mine} />
            </SearchForm>
            {tickets.data.length === 0 ? (
                <p>No help requests found.</p>
            ) : (
                <Table headings={['Number', 'About', 'From', 'Status', 'Assigned to', 'Date']}>
                    {tickets.data.map((ticket) => (
                        <tr key={ticket.id}>
                            <td>
                                <RecordLink href={`/admin/tickets/${ticket.id}`} enabled>
                                    {ticket.id}
                                </RecordLink>
                            </td>
                            <td>{ticket.category}</td>
                            <td>{ticket.name}</td>
                            <td>{ticketStatusLabels[ticket.status]}</td>
                            <td>{ticket.assignee ?? 'Nobody'}</td>
                            <td>{new Date(ticket.createdAt).toLocaleDateString()}</td>
                        </tr>
                    ))}
                </Table>
            )}
            <Pagination page={tickets} />
        </AdminLayout>
    );
}
