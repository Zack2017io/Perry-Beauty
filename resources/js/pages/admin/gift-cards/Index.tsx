import { SearchForm } from '@/components/forms';
import { ButtonLink, Pagination, RecordLink, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated } from '@/types';

export type GiftCard = {
    id: number;
    last_four: string;
    currency: string;
    initial_value: string;
    balance: string;
    email: string;
    order_id: number | null;
    is_active: boolean;
    expires_on: string | null;
    isExpired: boolean;
};

function status({ is_active, isExpired, balance }: GiftCard) {
    if (!is_active) return 'Off';
    if (isExpired) return 'Expired';
    return Number(balance) > 0 ? 'Active' : 'Empty';
}

export default function GiftCardIndex({ cards, search }: { cards: Paginated<GiftCard>; search: string }) {
    return (
        <AdminLayout title="Gift cards" action={<ButtonLink href="/admin/gift-cards/create">Give a gift card</ButtonLink>}>
            <SearchForm action="/admin/gift-cards" search={search} label="Email or last 4 characters" />
            {cards.data.length === 0 ? (
                <p>No gift cards found. To sell them, add a product and tick "This is a gift card".</p>
            ) : (
                <Table headings={['Ends in', 'Email', 'Left', 'Order', 'Status']}>
                    {cards.data.map((card) => (
                        <tr key={card.id}>
                            <td>
                                <RecordLink href={`/admin/gift-cards/${card.id}/edit`} enabled>
                                    {card.last_four}
                                </RecordLink>
                            </td>
                            <td>{card.email}</td>
                            <td>
                                {card.currency} {card.balance} of {card.initial_value}
                            </td>
                            <td>{card.order_id ?? 'Given by the store'}</td>
                            <td>{status(card)}</td>
                        </tr>
                    ))}
                </Table>
            )}
            <Pagination page={cards} />
        </AdminLayout>
    );
}
