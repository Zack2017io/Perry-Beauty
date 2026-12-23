import { Form, router } from '@inertiajs/react';
import ReviewCard, { type Review } from '@/components/reviews/ReviewCard';
import { Button, Card, Select, TextArea } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { reviewStatusLabels, type ReviewStatus } from './Index';

type Props = { review: Review & { status: ReviewStatus; rejectReason: string | null }; reasons: { value: string; label: string }[] };

export default function ReviewShow({ review, reasons }: Props) {
    const url = `/admin/reviews/${review.id}`;

    return (
        <AdminLayout title={`Review of ${review.product.name}`}>
            <div className="space-y-6">
                <Card>
                    <ReviewCard review={review} showProduct={false} />
                </Card>
                <Card title={reviewStatusLabels[review.status]}>
                    {review.rejectReason && <p className="mb-4 text-sm">Reason: {review.rejectReason}</p>}
                    <p className="mb-5 text-sm">A low rating is not a reason to hide a review. Reply to it instead.</p>
                    <div className="flex flex-wrap items-end gap-x-10 gap-y-5">
                        {review.status !== 'published' && <Button onClick={() => router.put(url, { publish: true })}>Show in the shop</Button>}
                        {review.status !== 'rejected' && <RejectForm url={url} reasons={reasons} />}
                    </div>
                </Card>
                <Card title="Reply">
                    <Form action={`${url}/reply`} method="put" className="max-w-xl space-y-4">
                        {({ errors, processing }) => (
                            <>
                                <TextArea label="Your reply" name="reply" defaultValue={review.reply ?? ''} hint="Shown under the review. Leave empty to remove it." error={errors.reply} />
                                <Button disabled={processing}>Save reply</Button>
                            </>
                        )}
                    </Form>
                </Card>
            </div>
        </AdminLayout>
    );
}

function RejectForm({ url, reasons }: { url: string; reasons: Props['reasons'] }) {
    return (
        <Form action={url} method="put" transform={(data) => ({ ...data, publish: false })} className="flex flex-wrap items-end gap-3">
            {({ errors, processing }) => (
                <>
                    <Select label="Do not show, because it is" name="reason" error={errors.reason}>
                        {reasons.map((reason) => (
                            <option key={reason.value} value={reason.value}>
                                {reason.label}
                            </option>
                        ))}
                    </Select>
                    <Button variant="danger" disabled={processing}>
                        Do not show
                    </Button>
                </>
            )}
        </Form>
    );
}
