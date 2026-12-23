import { Form, usePage } from '@inertiajs/react';
import Conversation, { MessageForm, ticketStatusLabels, type TicketDetails } from '@/components/support/Conversation';
import { Button, Card, Select } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { SharedProps } from '@/types';

type AdminTicket = TicketDetails & {
    email: string;
    order_number: string | null;
    satisfaction: number | null;
    assigned_to: number | null;
    answeredBy: Record<string, string>;
};
type Assignee = { id: number; name: string };

export default function TicketShow({ ticket, assignees }: { ticket: AdminTicket; assignees: Assignee[] }) {
    const canManage = usePage<SharedProps>().props.auth?.permissions.includes('support::tickets::manage');
    const url = `/admin/tickets/${ticket.id}`;

    return (
        <AdminLayout title={`Help request ${ticket.id}`}>
            <div className="grid items-start gap-6 lg:grid-cols-[1fr_18rem]">
                <Card title={ticket.category}>
                    <div className="space-y-8">
                        <Conversation ticket={ticket} answeredBy={ticket.answeredBy} />
                        {canManage && <MessageForm action={`${url}/messages`} label="Answer" />}
                    </div>
                </Card>
                <Card title={ticketStatusLabels[ticket.status]}>
                    <dl className="space-y-3 text-sm">
                        <Fact label="From" value={ticket.name} />
                        <Fact label="Email" value={ticket.email} />
                        <Fact label="Order number" value={ticket.order_number} />
                        <Fact label="Satisfaction" value={ticket.satisfaction && `${ticket.satisfaction} out of 5`} />
                    </dl>
                    {canManage && <ManageForm key={ticket.status + ticket.assigned_to} url={url} ticket={ticket} assignees={assignees} />}
                </Card>
            </div>
        </AdminLayout>
    );
}

function Fact({ label, value }: { label: string; value: string | number | null }) {
    return value ? (
        <div>
            <dt>{label}</dt>
            <dd className="font-medium break-words">{value}</dd>
        </div>
    ) : null;
}

function ManageForm({ url, ticket, assignees }: { url: string; ticket: AdminTicket; assignees: Assignee[] }) {
    return (
        <Form action={url} method="put" options={{ preserveScroll: true }} className="mt-6 space-y-4 border-t border-primary/15 pt-6">
            {({ errors, processing }) => (
                <>
                    <Select label="Status" name="status" defaultValue={ticket.status} error={errors.status}>
                        {Object.entries(ticketStatusLabels).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </Select>
                    <Select label="Assigned to" name="assigned_to" defaultValue={ticket.assigned_to ?? ''} error={errors.assigned_to}>
                        <option value="">Nobody</option>
                        {assignees.map((user) => (
                            <option key={user.id} value={user.id}>
                                {user.name}
                            </option>
                        ))}
                    </Select>
                    <Button variant="secondary" disabled={processing}>
                        Save
                    </Button>
                </>
            )}
        </Form>
    );
}
