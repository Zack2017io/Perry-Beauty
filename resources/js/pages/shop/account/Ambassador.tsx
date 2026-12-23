import { Form } from '@inertiajs/react';
import CommissionHistory, { type History } from '@/components/ambassadors/CommissionHistory';
import { Button, Field, TextArea } from '@/components/ui';
import AccountLayout from '@/layouts/AccountLayout';
import type { ApplicationStatus } from '@/lib/applications';

type Work = History & { code: string; hasDiscount: boolean; link: string; percentage: string; minimumPayout: string; daysToWait: number; payoutDetails: string | null };
type Props = { status: ApplicationStatus | null; work: Work | null; assets: { id: number; name: string }[] };

const statusTexts: Partial<Record<ApplicationStatus, string>> = {
    applied: 'We have your application and will email you our answer.',
    declined: 'We could not accept your application.',
    ended: 'You are no longer an ambassador. Commission you have earned is still paid.',
};

export default function Ambassador({ status, work, assets }: Props) {
    return (
        <AccountLayout title="Ambassador">
            <div className="max-w-2xl space-y-10">
                {!status && <ApplicationForm />}
                {status && statusTexts[status] && <p>{statusTexts[status]}</p>}
                {work && status === 'approved' && <Sharing work={work} />}
                {assets.length > 0 && (
                    <section>
                        <h2 className="mb-2 text-lg font-semibold">Files you can use</h2>
                        <ul>
                            {assets.map(({ id, name }) => (
                                <li key={id}>
                                    <a href={`/account/ambassador/assets/${id}`} className="flex min-h-11 items-center underline">
                                        {name}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
                {work && (
                    <>
                        <section>
                            <h2 className="mb-4 text-lg font-semibold">Your earnings</h2>
                            <CommissionHistory {...work} />
                        </section>
                        <PayoutDetailsForm details={work.payoutDetails} />
                    </>
                )}
            </div>
        </AccountLayout>
    );
}

function ApplicationForm() {
    return (
        <Form action="/account/ambassador" method="post" className="space-y-5">
            {({ errors, processing }) => (
                <>
                    <TextArea label="Your social media pages" name="profiles" rows={3} required hint="One link per line." error={errors.profiles} />
                    <TextArea label="About you, and why you want to be an ambassador" name="about" rows={5} required error={errors.about} />
                    <Button disabled={processing}>Send application</Button>
                </>
            )}
        </Form>
    );
}

function Sharing({ work }: { work: Work }) {
    return (
        <section className="space-y-4">
            <h2 className="text-lg font-semibold">Your link{work.hasDiscount && ' and code'}</h2>
            <Field label="Link to share" readOnly value={work.link} onFocus={(e) => e.target.select()} hint="To open a page of the shop instead of the home page, add its address, such as ?to=/products" />
            {work.hasDiscount && <Field label="Discount code to share" readOnly value={work.code} onFocus={(e) => e.target.select()} />}
            <p className="text-sm">
                You earn {Number(work.percentage)}% of the items in each order made with {work.hasDiscount ? 'your link or code' : 'your link'}, without delivery and tax. Your own orders do not count. Commission appears when the order is
                shipped{work.daysToWait > 0 && ` and is ready to be paid ${work.daysToWait} days later`}
                {Number(work.minimumPayout) > 0 && `, from ${work.balances.currency} ${work.minimumPayout}`}. A refund takes it back.
            </p>
        </section>
    );
}

function PayoutDetailsForm({ details }: { details: string | null }) {
    return (
        <Form action="/account/ambassador" method="put" options={{ preserveScroll: true }} className="space-y-4">
            {({ errors, processing }) => (
                <>
                    <h2 className="text-lg font-semibold">How we pay you</h2>
                    <TextArea label="Payout details" name="payout_details" rows={2} defaultValue={details ?? ''} hint="Such as the email address of your PayPal account. Never type a password or card number." error={errors.payout_details} />
                    <Button disabled={processing}>Save</Button>
                </>
            )}
        </Form>
    );
}
