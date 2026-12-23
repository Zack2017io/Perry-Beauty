import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { MediaInput } from '@/components/Media';
import StarInput from '@/components/reviews/StarInput';
import type { ShopProps } from '@/components/shop/types';
import { Button, Checkbox, Field, FormError, TextArea } from '@/components/ui';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';
import { listError } from '@/lib/forms';

type Props = { action: string; product: string; variant: string | null; isReviewed: boolean; aspects: { value: string; label: string }[] };

export default function ReviewForm({ action, product, variant, isReviewed, aspects }: Props) {
    return (
        <ShopLayout title={`Review ${product}`}>
            <ShopSection heading={`Review ${product}`} level="h1">
                {variant && <p className="-mt-4 mb-8">You bought: {variant}</p>}
                {isReviewed ? <p>You have already reviewed this product. Thank you.</p> : <ReviewFields action={action} aspects={aspects} />}
            </ShopSection>
        </ShopLayout>
    );
}

function ReviewFields({ action, aspects }: Pick<Props, 'action' | 'aspects'>) {
    const { customer } = usePage<ShopProps>().props;
    const form = useForm({
        name: customer?.name ?? '',
        rating: null as number | null,
        aspects: {} as Record<string, number>,
        body: '',
        media: [] as File[],
        consent: false,
    });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string>;

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(action);
    }

    return (
        <form onSubmit={submit} className="max-w-xl space-y-8">
            <StarInput label="Your rating" name="rating" value={data.rating} onChange={(rating) => setData('rating', rating)} error={errors.rating} />
            <TextArea label="Your review" value={data.body} onChange={(e) => setData('body', e.target.value)} required error={errors.body} />
            <MediaInput label="Photos and videos" files={data.media} onChange={(files) => setData('media', files)} error={listError(errors, 'media')} />
            <fieldset>
                <legend className="mb-3 text-sm">If you like, rate these too:</legend>
                <div className="grid gap-4 sm:grid-cols-2">
                    {aspects.map(({ value, label }) => (
                        <StarInput key={value} label={label} name={value} value={data.aspects[value] ?? null} onChange={(rating) => setData('aspects', { ...data.aspects, [value]: rating })} />
                    ))}
                </div>
            </fieldset>
            <Field label="Name to show" value={data.name} onChange={(e) => setData('name', e.target.value)} required hint="A first name or nickname is fine." error={errors.name} />
            <div>
                <Checkbox label="You may show my review, photos and videos in the shop." checked={data.consent} onChange={(e) => setData('consent', e.target.checked)} required />
                <FormError>{errors.consent}</FormError>
            </div>
            <Button disabled={form.processing}>{form.progress ? `Uploading ${form.progress.percentage ?? 0}%` : 'Send review'}</Button>
        </form>
    );
}
