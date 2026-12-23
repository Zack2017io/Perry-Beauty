import { Form, usePage } from '@inertiajs/react';
import { MediaList, type Media } from '@/components/Media';
import { Button, TextArea } from '@/components/ui';
import type { SharedProps } from '@/types';

export type TicketStatus = 'open' | 'in_progress' | 'resolved';

export const ticketStatusLabels: Record<TicketStatus, string> = { open: 'Open', in_progress: 'In progress', resolved: 'Resolved' };

export type TicketDetails = {
    id: number;
    status: TicketStatus;
    name: string;
    category: string;
    messages: { id: number; body: string; isFromStore: boolean; createdAt: string }[];
    files: Media[];
};

type Props = { ticket: TicketDetails; answeredBy?: Record<string, string> };

/** The messages of a help request, for the customer and for the admin. */
export default function Conversation({ ticket, answeredBy = {} }: Props) {
    const { store } = usePage<SharedProps>().props;

    return (
        <div className="space-y-6">
            <MediaList media={ticket.files} from={ticket.name} />
            <ol className="space-y-5">
                {ticket.messages.map((message) => (
                    <li key={message.id} className={`rounded-md border border-primary/15 p-4 ${message.isFromStore ? 'ml-6 bg-background' : 'mr-6 bg-surface'}`}>
                        <p className="text-sm">
                            <span className="font-medium">{message.isFromStore ? (answeredBy[message.id] ?? store.name) : ticket.name}</span> · {new Date(message.createdAt).toLocaleString()}
                        </p>
                        <p className="mt-2 whitespace-pre-line">{message.body}</p>
                    </li>
                ))}
            </ol>
        </div>
    );
}

export function MessageForm({ action, label }: { action: string; label: string }) {
    return (
        <Form action={action} method="post" options={{ preserveScroll: true }} resetOnSuccess className="space-y-4">
            {({ errors, processing }) => (
                <>
                    <TextArea label={label} name="message" required error={errors.message} />
                    <Button disabled={processing}>Send</Button>
                </>
            )}
        </Form>
    );
}
