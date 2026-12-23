import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { MediaInput } from '@/components/Media';
import StarInput from '@/components/reviews/StarInput';
import type { ShopProps } from '@/components/shop/types';
import { Button, Field, Select, TextArea } from '@/components/ui';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';
import { listError } from '@/lib/forms';

export default function Help({ categories }: { categories: { value: string; label: string }[] }) {
    const { customer } = usePage<ShopProps>().props;
    const form = useForm({
        name: customer?.name ?? '',
        email: customer?.email ?? '',
        order_number: '',
        category: '',
        satisfaction: null as number | null,
        message: '',
        media: [] as File[],
    });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string>;

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/help');
    }

    return (
        <ShopLayout title="Help & Feedback">
            <ShopSection heading="Help & Feedback" level="h1">
                <p className="-mt-3 mb-8 max-w-prose">Your message is private. Only our team reads it, and we answer by email.</p>
                <form onSubmit={submit} className="max-w-xl space-y-5">
                    <Field label="Name" autoComplete="name" value={data.name} onChange={(e) => setData('name', e.target.value)} required error={errors.name} />
                    <Field label="Email" type="email" autoComplete="email" value={data.email} onChange={(e) => setData('email', e.target.value)} required error={errors.email} />
                    <Field label="Order number (optional)" value={data.order_number} onChange={(e) => setData('order_number', e.target.value)} error={errors.order_number} />
                    <Select label="What is it about?" value={data.category} onChange={(e) => setData('category', e.target.value)} required error={errors.category}>
                        <option value="">Choose a subject</option>
                        {categories.map(({ value, label }) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </Select>
                    <TextArea label="Message" value={data.message} onChange={(e) => setData('message', e.target.value)} required error={errors.message} />
                    <StarInput label="How satisfied are you? (optional)" name="satisfaction" value={data.satisfaction} onChange={(rating) => setData('satisfaction', rating)} error={errors.satisfaction} />
                    <MediaInput label="Photos and videos" files={data.media} onChange={(files) => setData('media', files)} error={listError(errors, 'media')} />
                    <Button disabled={form.processing}>{form.progress ? `Uploading ${form.progress.percentage ?? 0}%` : 'Send'}</Button>
                </form>
            </ShopSection>
        </ShopLayout>
    );
}
