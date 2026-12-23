import { Link } from '@inertiajs/react';
import Stars from '@/components/reviews/Stars';
import { Pagination, RecordLink, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated } from '@/types';

export type ReviewStatus = 'pending' | 'published' | 'rejected';

export const reviewStatusLabels: Record<ReviewStatus, string> = { pending: 'To check', published: 'In the shop', rejected: 'Not shown' };

type ReviewRow = { id: number; name: string; rating: number; product: string; createdAt: string };

export default function ReviewsIndex({ reviews, status }: { reviews: Paginated<ReviewRow>; status: ReviewStatus }) {
    return (
        <AdminLayout title="Reviews">
            <nav aria-label="Review status" className="mb-6 flex flex-wrap gap-6 text-sm">
                {Object.entries(reviewStatusLabels).map(([value, label]) => (
                    <Link
                        key={value}
                        href={`/admin/reviews?status=${value}`}
                        aria-current={value === status ? 'page' : undefined}
                        className="flex min-h-11 items-center border-b-2 border-transparent hover:underline aria-[current=page]:border-primary aria-[current=page]:font-medium"
                    >
                        {label}
                    </Link>
                ))}
            </nav>
            {reviews.data.length === 0 ? (
                <p>No reviews here.</p>
            ) : (
                <Table headings={['Product', 'Rating', 'By', 'Date']}>
                    {reviews.data.map((review) => (
                        <tr key={review.id}>
                            <td>
                                <RecordLink href={`/admin/reviews/${review.id}`} enabled>
                                    {review.product}
                                </RecordLink>
                            </td>
                            <td>
                                <Stars rating={review.rating} />
                            </td>
                            <td>{review.name}</td>
                            <td>{new Date(review.createdAt).toLocaleDateString()}</td>
                        </tr>
                    ))}
                </Table>
            )}
            <Pagination page={reviews} />
        </AdminLayout>
    );
}
