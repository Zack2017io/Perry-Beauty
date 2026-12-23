import { Form, Head } from '@inertiajs/react';
import { OrderContents, Tracking, type OrderDetails } from '@/components/orders';
import AddressText from '@/components/shop/AddressText';
import { Button } from '@/components/ui';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

export default function Order({ order, message, reviewUrl }: { order: OrderDetails; message: string; reviewUrl: string | null }) {
    return (
        <ShopLayout title={`Order ${order.id}`}>
            <Head>
                <meta head-key="robots" name="robots" content="noindex" />
            </Head>
            <ShopSection heading={`Order ${order.id}`} level="h1">
                <div className="max-w-2xl space-y-10">
                    <div className="space-y-2">
                        <p>{message}</p>
                        <p className="text-sm">
                            Ordered on {new Date(order.createdAt).toLocaleDateString()}. We send updates to {order.email}.
                        </p>
                        <Tracking order={order} />
                    </div>
                    <OrderContents order={order} reviewUrl={reviewUrl} />
                    {order.status !== 'unpaid' && (
                        <Form action={`${window.location.pathname}/again`} method="post">
                            <Button variant="secondary">Order again</Button>
                        </Form>
                    )}
                    <div>
                        <h2 className="mb-2 font-semibold">Address</h2>
                        <AddressText address={order.address} />
                    </div>
                </div>
            </ShopSection>
        </ShopLayout>
    );
}
