import { Form, Link, router, usePage } from '@inertiajs/react';
import type { SavedAddress } from '@/components/shop/AddressFields';
import AddressText from '@/components/shop/AddressText';
import type { ShopProps } from '@/components/shop/types';
import { Button, ButtonLink, Card, Field } from '@/components/ui';
import AccountLayout from '@/layouts/AccountLayout';

type Props = { addresses: (SavedAddress & { countryName: string })[] };

export default function Account({ addresses }: Props) {
    return (
        <AccountLayout title="Your details">
            <div className="grid items-start gap-6 lg:grid-cols-2">
                <Card title="Sign-in details">
                    <DetailsForm />
                </Card>
                <Card title="Addresses">
                    <ul className="mb-6 space-y-6">
                        {addresses.map((address) => (
                            <li key={address.id}>
                                <AddressText address={address} />
                                <p className="flex gap-5 text-sm">
                                    <Link href={`/account/addresses/${address.id}/edit`} className="flex min-h-11 items-center underline">
                                        Edit
                                    </Link>
                                    <button type="button" className="min-h-11 cursor-pointer underline" onClick={() => router.delete(`/account/addresses/${address.id}`, { preserveScroll: true })}>
                                        Delete
                                    </button>
                                </p>
                            </li>
                        ))}
                    </ul>
                    <ButtonLink variant="secondary" href="/account/addresses/create">
                        Add address
                    </ButtonLink>
                </Card>
            </div>
        </AccountLayout>
    );
}

function DetailsForm() {
    const { customer } = usePage<ShopProps>().props;

    return (
        <Form action="/account" method="put" resetOnSuccess={['current_password', 'password', 'password_confirmation']} className="space-y-5">
            {({ errors, processing }) => (
                <>
                    <Field label="Name" name="name" autoComplete="name" defaultValue={customer?.name} required error={errors.name} />
                    <Field label="Email" name="email" type="email" autoComplete="email" defaultValue={customer?.email} required error={errors.email} />
                    <Field label="New password" name="password" type="password" autoComplete="new-password" hint="Leave empty to keep the one you have." error={errors.password} />
                    <Field label="New password again" name="password_confirmation" type="password" autoComplete="new-password" />
                    <Field
                        label="Current password"
                        name="current_password"
                        type="password"
                        autoComplete="current-password"
                        hint="Only needed to change your email or password."
                        error={errors.current_password}
                    />
                    <Button disabled={processing}>Save</Button>
                </>
            )}
        </Form>
    );
}
