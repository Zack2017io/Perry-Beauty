import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { Address } from '@/components/shop/AddressFields';
import { useMoney } from '@/lib/money';

export type OrderStatus = 'unpaid' | 'placed' | 'shipped' | 'delivered' | 'cancelled';

export const orderStatusLabels: Record<OrderStatus, string> = {
    unpaid: 'Waiting for payment',
    placed: 'Placed',
    shipped: 'Shipped',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
};

export type OrderSummary = { id: number; status: OrderStatus; email: string; currency: string; total: string; createdAt: string };
export type OrderDetails = OrderSummary & {
    subtotal: string;
    shipping_name: string;
    shipping_price: string;
    tracking_number: string | null;
    tracking_url: string | null;
    refunded_total: string;
    tax_total: string;
    discount_name: string | null;
    discount_total: string;
    gift_card_total: string;
    giftCardLastFour: string | null;
    isPaid: boolean;
    address: { [Part in keyof Address]: string | null } & { countryName: string };
    items: { id: number; product_name: string; variant_title: string; sku: string; price: string; quantity: number; total: string }[];
};

/** What was ordered and what it cost, for the customer and for the admin. */
export function OrderContents({ order, reviewUrl }: { order: OrderDetails; reviewUrl?: string | null }) {
    const money = useMoney(order.currency);

    return (
        <div>
            <ul>
                {order.items.map((item) => (
                    <li key={item.id} className="flex justify-between gap-6 border-b border-primary/15 py-3 text-sm">
                        <div>
                            <p className="font-medium">{item.product_name}</p>
                            <p>
                                {item.variant_title} · {item.sku}
                            </p>
                            <p>
                                {item.quantity} × {money(item.price)}
                            </p>
                            {reviewUrl && (
                                <Link href={`${reviewUrl}/${item.id}`} className="flex min-h-11 items-center underline">
                                    Write a review
                                </Link>
                            )}
                        </div>
                        <p>{money(item.total)}</p>
                    </li>
                ))}
            </ul>
            <Totals
                rows={[
                    ['Subtotal', money(order.subtotal)],
                    ...discountRow(order.discount_name, order.discount_total, money),
                    [order.shipping_name, money(order.shipping_price)],
                    ...(Number(order.tax_total) > 0 ? [['Tax', money(order.tax_total)] as [string, string]] : []),
                ]}
                total={money(order.total)}
            />
            {Number(order.gift_card_total) > 0 && (
                <p className="mt-2 text-right text-sm">
                    Paid with gift card ending in {order.giftCardLastFour}: {money(order.gift_card_total)}
                </p>
            )}
            {Number(order.refunded_total) > 0 && <p className="mt-2 text-right text-sm">Refunded: {money(order.refunded_total)}</p>}
        </div>
    );
}

/** The discount as a line of the totals, or nothing. */
export const discountRow = (name: string | null, amount: string, money: (amount: string) => string): [string, string][] =>
    name ? [[name, Number(amount) > 0 ? `−${money(amount)}` : 'Free delivery']] : [];

export function Totals({ rows, total, totalLabel = 'Total' }: { rows: [string, ReactNode][]; total: string; totalLabel?: string }) {
    return (
        <dl className="mt-4 space-y-2 text-sm">
            {rows.map(([label, amount]) => (
                <div key={label} className="flex justify-between gap-6">
                    <dt>{label}</dt>
                    <dd>{amount}</dd>
                </div>
            ))}
            <div className="flex justify-between gap-6 border-t border-primary/30 pt-3 text-base font-semibold">
                <dt>{totalLabel}</dt>
                <dd>{total}</dd>
            </div>
        </dl>
    );
}

export function Tracking({ order }: { order: OrderDetails }) {
    const { tracking_number: number, tracking_url: url } = order;

    return number || url ? (
        <p className="text-sm">
            Tracking:{' '}
            {url ? (
                <a href={url} rel="noopener noreferrer" className="underline">
                    {number ?? 'Follow your parcel'}
                </a>
            ) : (
                number
            )}
        </p>
    ) : null;
}
