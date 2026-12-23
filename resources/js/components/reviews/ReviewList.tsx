import { Link, useHttp, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { ShopProps } from '@/components/shop/types';
import { Button, ButtonLink, Checkbox, Select } from '@/components/ui';
import ReviewCard, { type Review } from './ReviewCard';
import Stars from './Stars';

type ShopReview = Review & { helpfulCount: number; isVoted: boolean };
type Summary = { count: number; average: number; distribution: Record<string, number>; variants: string[] };
type Results = { summary: Summary; reviews: ShopReview[]; hasMore: boolean };

const noFilters = { rating: '', variant: '', media: '', sort: 'newest' };

/** Loads after the page around it, so reviews never slow a product page down. */
export default function ReviewList({ productSlug }: { productSlug?: string }) {
    const [filters, setFilters] = useState(noFilters);
    const [page, setPage] = useState(1);
    const { results, hasFailed } = useReviews({ ...filters, product: productSlug ?? '', page: String(page) });

    function filter(change: Partial<typeof noFilters>) {
        setFilters({ ...filters, ...change });
        setPage(1);
    }

    if (hasFailed) {
        return <p>Reviews could not be loaded. Please try again later.</p>;
    }

    if (!results) {
        return <p>Loading reviews…</p>;
    }

    const writeLink = productSlug && (
        <ButtonLink variant="secondary" href={`/products/${productSlug}/review`}>
            Write a review
        </ButtonLink>
    );

    if (results.summary.count === 0) {
        return (
            <div className="space-y-6">
                <p>There are no reviews yet.</p>
                {writeLink}
            </div>
        );
    }

    return (
        <div className="grid items-start gap-10 lg:grid-cols-[18rem_1fr] lg:gap-16">
            <div className="space-y-6">
                <RatingSummary summary={results.summary} />
                {writeLink}
            </div>
            <div>
                <Filters filters={filters} variants={results.summary.variants} onChange={filter} />
                {results.reviews.length === 0 && <p>No reviews match.</p>}
                <ul>
                    {results.reviews.map((review) => (
                        <li key={review.id} className="border-b border-primary/15 py-8 first:pt-0">
                            <ReviewCard review={review} showProduct={!productSlug}>
                                <HelpfulButton review={review} />
                            </ReviewCard>
                        </li>
                    ))}
                </ul>
                <div className="mt-6 flex gap-3">
                    {page > 1 && (
                        <Button variant="secondary" onClick={() => setPage(page - 1)}>
                            Previous
                        </Button>
                    )}
                    {results.hasMore && (
                        <Button variant="secondary" onClick={() => setPage(page + 1)}>
                            Next
                        </Button>
                    )}
                </div>
            </div>
        </div>
    );
}

function useReviews(query: Record<string, string>) {
    const [results, setResults] = useState<Results>();
    const [hasFailed, setHasFailed] = useState(false);
    const address = `/reviews/search?${new URLSearchParams(query)}`;

    useEffect(() => {
        const request = new AbortController();

        fetch(address, { signal: request.signal })
            .then((response) => (response.ok ? response.json() : Promise.reject(response)))
            .then(setResults)
            .catch(() => request.signal.aborted || setHasFailed(true));

        return () => request.abort();
    }, [address]);

    return { results, hasFailed };
}

function RatingSummary({ summary }: { summary: Summary }) {
    return (
        <div>
            <p className="font-display text-5xl">{summary.average.toFixed(1)}</p>
            <p className="mt-1">
                <Stars rating={summary.average} />
            </p>
            <p className="mt-1 text-sm">
                {summary.count} {summary.count === 1 ? 'review' : 'reviews'}
            </p>
            <ul className="mt-4 space-y-1 text-sm">
                {[5, 4, 3, 2, 1].map((rating) => (
                    <li key={rating} className="flex items-center gap-3">
                        <span className="w-12">
                            {rating} {rating === 1 ? 'star' : 'stars'}
                        </span>
                        <span aria-hidden className="h-2 grow overflow-hidden rounded-full bg-primary/15">
                            <span className="block h-full bg-primary" style={{ width: `${(summary.distribution[rating] / summary.count) * 100}%` }} />
                        </span>
                        <span className="w-8 text-right">{summary.distribution[rating]}</span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

type FiltersProps = { filters: typeof noFilters; variants: string[]; onChange: (change: Partial<typeof noFilters>) => void };

function Filters({ filters, variants, onChange }: FiltersProps) {
    return (
        <div className="mb-8 flex flex-wrap items-end gap-4">
            <Select label="Rating" value={filters.rating} onChange={(e) => onChange({ rating: e.target.value })}>
                <option value="">All</option>
                {[5, 4, 3, 2, 1].map((rating) => (
                    <option key={rating} value={rating}>
                        {rating} {rating === 1 ? 'star' : 'stars'}
                    </option>
                ))}
            </Select>
            {variants.length > 0 && (
                <Select label="Bought" value={filters.variant} onChange={(e) => onChange({ variant: e.target.value })}>
                    <option value="">Anything</option>
                    {variants.map((variant) => (
                        <option key={variant}>{variant}</option>
                    ))}
                </Select>
            )}
            <Select label="Sort by" value={filters.sort} onChange={(e) => onChange({ sort: e.target.value })}>
                <option value="newest">Newest</option>
                <option value="helpful">Most helpful</option>
            </Select>
            <Checkbox label="With photos or videos" checked={filters.media === '1'} onChange={(e) => onChange({ media: e.target.checked ? '1' : '' })} />
        </div>
    );
}

function HelpfulButton({ review }: { review: ShopReview }) {
    const { customer } = usePage<ShopProps>().props;
    const [isVoted, setIsVoted] = useState(review.isVoted);
    const http = useHttp({});
    const count = review.helpfulCount - Number(review.isVoted) + Number(isVoted);
    const label = `Helpful${count > 0 ? ` (${count})` : ''}`;

    if (!customer) {
        return (
            <p className="text-sm">
                {count > 0 && `${count} found this helpful. `}
                <Link href="/account/login" className="underline">
                    Sign in
                </Link>{' '}
                to say this helped you.
            </p>
        );
    }

    return (
        <Button variant="secondary" aria-pressed={isVoted} disabled={http.processing} onClick={() => http.post(`/reviews/${review.id}/vote`, { onSuccess: () => setIsVoted(!isVoted) })}>
            {isVoted ? `✓ ${label}` : label}
        </Button>
    );
}
