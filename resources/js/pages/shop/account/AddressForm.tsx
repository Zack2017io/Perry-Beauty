import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormActions } from '@/components/forms';
import AddressFields, { emptyAddress, toFormAddress, type Country, type SavedAddress } from '@/components/shop/AddressFields';
import AccountLayout from '@/layouts/AccountLayout';
import { saveRecord } from '@/lib/forms';

export default function AddressForm({ address, countries }: { address: SavedAddress | null; countries: Country[] }) {
    const form = useForm(address ? toFormAddress(address) : emptyAddress);

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/account/addresses', address?.id);
    }

    return (
        <AccountLayout title={address ? 'Edit address' : 'Add address'}>
            <form onSubmit={submit} className="max-w-xl space-y-6">
                <AddressFields address={form.data} countries={countries} onChange={(change) => form.setData({ ...form.data, ...change })} errorFor={(part) => form.errors[part]} />
                <FormActions label="Save address" processing={form.processing} cancelHref="/account" />
            </form>
        </AccountLayout>
    );
}
