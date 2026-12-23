import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormActions } from '@/components/forms';
import { Card, Field } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { saveRecord } from '@/lib/forms';
import type { SharedProps } from '@/types';

export default function GiftCardCreate() {
    const { currency } = usePage<SharedProps>().props.store;
    const form = useForm({ value: '', email: '' });

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/gift-cards');
    }

    return (
        <AdminLayout title="Give a gift card">
            <Card>
                <form onSubmit={submit} className="max-w-xl space-y-5">
                    <Field label={`Value (${currency})`} inputMode="decimal" value={form.data.value} onChange={(e) => form.setData('value', e.target.value)} required error={form.errors.value} />
                    <Field label="Email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} required hint="The code goes to this address. It is not shown here." error={form.errors.email} />
                    <FormActions label="Send gift card" processing={form.processing} cancelHref="/admin/gift-cards" />
                </form>
            </Card>
        </AdminLayout>
    );
}
