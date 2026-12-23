import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { MediaList, type Media } from '@/components/Media';
import Stars from './Stars';

export type Review = {
    id: number;
    name: string;
    rating: number;
    body: string;
    reply: string | null;
    product: { name: string; slug: string };
    variant: string | null;
    isVerified: boolean;
    createdAt: string;
    aspects: { label: string; rating: number }[];
    media: Media[];
};

type Props = { review: Review; showProduct: boolean; children?: ReactNode };

export default function ReviewCard({ review, showProduct, children }: Props) {
    return (
        <article className="space-y-3">
            <Stars rating={review.rating} />
            <p className="text-sm">
                <span className="font-medium">{review.name}</span>
                {review.isVerified && ' · Verified purchase'} · {new Date(review.createdAt).toLocaleDateString()}
            </p>
            {showProduct && (
                <Link href={`/products/${review.product.slug}`} className="block text-sm underline">
                    {review.product.name}
                </Link>
            )}
            {review.variant && <p className="text-sm">Bought: {review.variant}</p>}
            <p className="max-w-prose whitespace-pre-line">{review.body}</p>
            {review.aspects.length > 0 && (
                <dl className="flex flex-wrap gap-x-6 gap-y-1 text-sm">
                    {review.aspects.map((aspect) => (
                        <div key={aspect.label} className="flex gap-2">
                            <dt>{aspect.label}</dt>
                            <dd className="font-medium">{aspect.rating}/5</dd>
                        </div>
                    ))}
                </dl>
            )}
            <MediaList media={review.media} from={review.name} />
            {review.reply && (
                <div className="max-w-prose rounded-md bg-surface p-4 text-sm">
                    <p className="font-medium">Our reply</p>
                    <p className="mt-1 whitespace-pre-line">{review.reply}</p>
                </div>
            )}
            {children}
        </article>
    );
}
