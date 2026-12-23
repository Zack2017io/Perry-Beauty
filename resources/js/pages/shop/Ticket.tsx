import { Head } from '@inertiajs/react';
import Conversation, { MessageForm, type TicketDetails } from '@/components/support/Conversation';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

export default function Ticket({ ticket, token }: { ticket: TicketDetails; token: string }) {
    return (
        <ShopLayout title={`Help request ${ticket.id}`}>
            <Head>
                <meta head-key="robots" name="robots" content="noindex" />
            </Head>
            <ShopSection heading={`Help request ${ticket.id}`} level="h1">
                <div className="max-w-2xl space-y-8">
                    <p>
                        {ticket.category}.{' '}
                        {ticket.status === 'resolved' ? 'This request is resolved. Write again if you still need help.' : 'We will email you when we answer.'}
                    </p>
                    <Conversation ticket={ticket} />
                    <MessageForm action={`/help/${token}`} label="Add a message" />
                </div>
            </ShopSection>
        </ShopLayout>
    );
}
