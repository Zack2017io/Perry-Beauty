import { useForm, usePage } from '@inertiajs/react';
import { Button, Field } from '@/components/ui';
import type { ShopProps } from './types';

export default function AddToBag({ variantId }: { variantId: number }) {
    const { canCheckout } = usePage<ShopProps>().props.bag;
    const form = useForm({ quantity: 1 });

    function add(buyNow: boolean) {
        form.transform((data) => ({ ...data, buy_now: buyNow }));
        form.post(`/bag/${variantId}`, { preserveScroll: true });
    }

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                add(false);
            }}
            className="space-y-4"
        >
            <div className="w-28">
                <Field label="Quantity" type="number" min={1} value={form.data.quantity} onChange={(e) => form.setData('quantity', Number(e.target.value))} required />
            </div>
            {form.errors.quantity && (
                <p role="alert" className="text-sm text-red-800">
                    {form.errors.quantity}
                </p>
            )}
            <div className="flex flex-wrap gap-3">
                <Button disabled={form.processing} className="min-w-40">
                    Add to Bag
                </Button>
                {canCheckout && (
                    <Button type="button" variant="secondary" disabled={form.processing} onClick={() => add(true)} className="min-w-40">
                        Buy Now
                    </Button>
                )}
            </div>
        </form>
    );
}
