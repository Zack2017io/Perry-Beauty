import { Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { discountRow, Totals } from '@/components/orders';
import AddressFields, { emptyAddress, toFormAddress, type Address, type SavedAddress } from '@/components/shop/AddressFields';
import BagCodes from '@/components/shop/BagCodes';
import type { ShopProps } from '@/components/shop/types';
import { Button, Field, FormError, Select } from '@/components/ui';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';
import { useMoney } from '@/lib/money';
import type { BagContents } from './Bag';

type Rate = { id: number; name: string; price: string; delivery_estimate: string | null };
type Destination = { code: string; name: string; rates: Rate[] };
type Props = { contents: BagContents; destinations: Destination[]; addresses: SavedAddress[]; collectsTax: boolean; left: { email: string; address: Omit<SavedAddress, 'id'> } | null };

export default function Checkout({ contents, destinations, addresses, collectsTax, left }: Props) {
    const { customer, shop } = usePage<ShopProps>().props;
    const money = useMoney();
    const form = useForm({
        // What they typed before leaving the payment page, so they need not type it again.
        email: left?.email ?? customer?.email ?? '',
        address: left || addresses[0] ? toFormAddress(left?.address ?? addresses[0]) : emptyAddress,
        shipping_rate_id: null as number | null,
    });
    const errors = form.errors as Record<string, string>;
    const { address } = form.data;
    const rates = destinations.find((destination) => destination.code === address.country)?.rates ?? [];
    const rate = rates.find((item) => item.id === form.data.shipping_rate_id) ?? rates[0];
    const total = (Number(contents.subtotal) - Number(contents.discount.amount) + Number(rate?.price ?? 0)).toFixed(2);

    const { giftCard } = contents;
    const byGiftCard = giftCard && !giftCard.problem ? Math.min(Number(giftCard.available), Number(total) - Number(contents.giftCardsTotal)) : 0;
    const due = (Number(total) - byGiftCard).toFixed(2);

    // The server works the total out again and refuses the order if it differs from the one shown.
    form.transform((data) => ({ ...data, shipping_rate_id: rate?.id, expected_total: total, expected_currency: shop.currency }) as never);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/checkout', { preserveScroll: 'errors' });
    }

    return (
        <ShopLayout title="Checkout">
            <ShopSection heading="Checkout" level="h1">
                {destinations.length === 0 ? (
                    <p>We cannot deliver anywhere yet. Please come back later.</p>
                ) : (
                    <form onSubmit={submit} className="grid gap-10 lg:grid-cols-[1fr_22rem] lg:gap-16">
                        <div className="max-w-2xl space-y-10">
                            <fieldset className="space-y-5">
                                <legend className="mb-4 text-lg font-semibold">Contact</legend>
                                {!customer && (
                                    <p className="text-sm">
                                        Have an account?{' '}
                                        <Link href="/account/login?to=checkout" className="underline">
                                            Sign in
                                        </Link>
                                    </p>
                                )}
                                <Field label="Email" type="email" autoComplete="email" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={errors.email} />
                            </fieldset>
                            <fieldset className="space-y-5">
                                <legend className="mb-4 text-lg font-semibold">{contents.isByEmail ? 'Your address' : 'Delivery address'}</legend>
                                {addresses.length > 1 && <SavedAddresses addresses={addresses} onChoose={(chosen) => form.setData('address', chosen)} />}
                                <AddressFields
                                    address={address}
                                    countries={destinations}
                                    onChange={(change) => form.setData('address', { ...address, ...change })}
                                    errorFor={(part) => errors[`address.${part}`]}
                                />
                            </fieldset>
                            {address.country && <DeliveryMethods rates={rates} selected={rate} onSelect={(id) => form.setData('shipping_rate_id', id)} />}
                            <FormError>{errors.shipping_rate_id}</FormError>
                        </div>
                        <div>
                            <h2 className="mb-2 text-lg font-semibold">Your order</h2>
                            <ul>
                                {contents.lines.map((line) => (
                                    <li key={line.variantId} className="flex justify-between gap-6 border-b border-primary/15 py-3 text-sm">
                                        <span>
                                            {line.quantity} × {line.name}, {line.title}
                                        </span>
                                        {money(line.total)}
                                    </li>
                                ))}
                            </ul>
                            <Totals
                                rows={[
                                    ['Subtotal', money(contents.subtotal)],
                                    ...discountRow(contents.discount.label, contents.discount.amount, money),
                                    ['Delivery', rate ? money(rate.price) : 'Choose a country'],
                                    ...(byGiftCard > 0 ? [['Gift card', `−${money(byGiftCard.toFixed(2))}`] as [string, string]] : []),
                                ]}
                                total={money(due)}
                                totalLabel={`${byGiftCard > 0 ? 'Left to pay' : 'Total'}${collectsTax ? ' before tax' : ''}`}
                            />
                            <div className="mt-6 space-y-4">
                                <BagCodes contents={contents} />
                                <FormError>{errors.bag}</FormError>
                                <Button disabled={form.processing || !rate} className="w-full">
                                    {Number(due) > 0 ? 'Continue to payment' : 'Place order'}
                                </Button>
                                <p className="text-sm" hidden={Number(due) === 0}>
                                    You pay on the secure page of Stripe, our payment provider.
                                    {collectsTax && ' It shows any sales tax for your address before you pay.'}
                                </p>
                                {collectsTax && byGiftCard > 0 && <p className="text-sm">Your gift card also pays any sales tax for your address, as far as its balance goes.</p>}
                                <Link href="/bag" className="block text-center text-sm underline">
                                    Back to your bag
                                </Link>
                            </div>
                        </div>
                    </form>
                )}
            </ShopSection>
        </ShopLayout>
    );
}

function SavedAddresses({ addresses, onChoose }: { addresses: SavedAddress[]; onChoose: (address: Address) => void }) {
    return (
        <Select label="Use a saved address" onChange={(e) => onChoose(toFormAddress(addresses[Number(e.target.value)]))}>
            {addresses.map((address, index) => (
                <option key={address.id} value={index}>
                    {address.name}, {address.line1}, {address.city}
                </option>
            ))}
        </Select>
    );
}

function DeliveryMethods({ rates, selected, onSelect }: { rates: Rate[]; selected?: Rate; onSelect: (id: number) => void }) {
    const money = useMoney();

    return (
        <fieldset>
            <legend className="mb-4 text-lg font-semibold">Delivery method</legend>
            {rates.length === 0 && <p>We do not deliver to this country.</p>}
            {rates.map((rate) => (
                <label key={rate.id} className="flex min-h-14 cursor-pointer items-center gap-4 border-b border-primary/15 py-3 text-sm">
                    <input type="radio" name="shipping_rate_id" checked={rate === selected} onChange={() => onSelect(rate.id)} className="size-5 accent-primary" />
                    <span className="grow">
                        {rate.name}
                        {rate.delivery_estimate && <span className="block">{rate.delivery_estimate}</span>}
                    </span>
                    {Number(rate.price) === 0 ? 'Free' : money(rate.price)}
                </label>
            ))}
        </fieldset>
    );
}
