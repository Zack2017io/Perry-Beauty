import { Head } from '@inertiajs/react';
import { OrderContents, Tracking, type OrderDetails, type OrderStatus } from '@/components/orders';
import AddressText from '@/components/shop/AddressText';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

const messages: Record<OrderStatus, string> = {
    unpaid: 'We are waiting for your payment to be confirmed. If you have paid, look here again in a minute.',
    placed: 'Thank you. We have received your order.',
    shipped: 'Your order is on its way.',
    delivered: 'Your order was delivered.',
    cancelled: 'This order was cancelled.',
};

export default function Order({ order, reviewUrl }: { order: OrderDetails; reviewUrl: string | null }) {
    return (
        <ShopLayout title={`Order ${order.id}`}>
            <Head>
                <meta head-key="robots" name="robots" content="noindex" />
            </Head>
            <ShopSection heading={`Order ${order.id}`} level="h1">
                <div className="max-w-2xl space-y-10">
                    <div className="space-y-2">
                        <p>{messages[order.status]}</p>
                        <p className="text-sm">
                            Ordered on {new Date(order.createdAt).toLocaleDateString()}. We send updates to {order.email}.
                        </p>
                        <Tracking order={order} />
                    </div>
                    <OrderContents order={order} reviewUrl={reviewUrl} />
                    <div>
                        <h2 className="mb-2 font-semibold">Delivery address</h2>
                        <AddressText address={order.address} />
                    </div>
                </div>
            </ShopSection>
        </ShopLayout>
    );
}
