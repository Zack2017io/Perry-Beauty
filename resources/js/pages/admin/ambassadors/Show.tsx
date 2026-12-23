import { Form, usePage } from '@inertiajs/react';
import CommissionHistory, { type Balances, type History } from '@/components/ambassadors/CommissionHistory';
import DeleteButton from '@/components/DeleteButton';
import { Button, Card, Field } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { applicationStatusLabels, type ApplicationStatus } from '@/lib/applications';
import type { SharedProps } from '@/types';

type Ambassador = {
    id: number;
    name: string;
    email: string;
    status: ApplicationStatus;
    profiles: string;
    about: string;
    code: string | null;
    commission_percentage: string | null;
    discount_id: number | null;
    payoutDetails: string | null;
};

export default function AmbassadorShow({ ambassador, usualPercentage, ...history }: { ambassador: Ambassador; usualPercentage: string | null } & History) {
    const permissions = usePage<SharedProps>().props.auth?.permissions ?? [];
    const { status } = ambassador;
    const url = `/admin/ambassadors/${ambassador.id}`;

    return (
        <AdminLayout
            title={ambassador.name}
            action={(status === 'applied' || status === 'approved') && <DeleteButton action={url} label={status === 'applied' ? 'Decline' : 'End'} />}
        >
            <div className="grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
                <div className="space-y-6">
                    <Card title="Application">
                        <a href={`mailto:${ambassador.email}`} className="text-sm break-all underline">
                            {ambassador.email}
                        </a>
                        <p className="mt-4 text-sm break-words whitespace-pre-line">{ambassador.profiles}</p>
                        <p className="mt-4 text-sm break-words whitespace-pre-line">{ambassador.about}</p>
                    </Card>
                    {ambassador.code && (
                        <Card title="Earnings">
                            <CommissionHistory {...history} />
                        </Card>
                    )}
                </div>
                <div className="space-y-6">
                    <Card title={applicationStatusLabels[status]}>
                        <Form action={url} method="put" className="space-y-4">
                            {({ errors, processing }) => (
                                <>
                                    <Field label="Code" name="code" defaultValue={ambassador.code ?? ''} required autoComplete="off" hint={status === 'approved' ? 'Changing it breaks the link they have shared.' : 'Such as ADA10. It is part of their link.'} error={errors.code} />
                                    <Field
                                        label="Commission (%)"
                                        name="commission_percentage"
                                        inputMode="decimal"
                                        defaultValue={ambassador.commission_percentage ?? ''}
                                        hint={usualPercentage ? `Leave empty for the usual ${Number(usualPercentage)}%.` : undefined}
                                        error={errors.commission_percentage}
                                    />
                                    <Button disabled={processing}>{status === 'approved' ? 'Save' : 'Approve'}</Button>
                                </>
                            )}
                        </Form>
                        {ambassador.discount_id && permissions.includes('sales::discounts::manage') && (
                            <a href={`/admin/discounts/${ambassador.discount_id}/edit`} className="mt-4 block text-sm underline">
                                Change what their code gives shoppers
                            </a>
                        )}
                    </Card>
                    {ambassador.code && permissions.includes('ambassadors::payouts::manage') && (
                        <Card title="Pay">
                            <p className="mb-4 text-sm break-words whitespace-pre-line">{ambassador.payoutDetails ?? 'They have not said yet how they want to be paid.'}</p>
                            {Number(history.balances.payable) > 0 ? <PayoutForm key={history.balances.payable} url={url} balances={history.balances} /> : <p className="text-sm">Nothing is ready to be paid.</p>}
                        </Card>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}

function PayoutForm({ url, balances }: { url: string; balances: Balances }) {
    return (
        <Form action={`${url}/payouts`} method="post" transform={(data) => ({ ...data, amount: balances.payable })} className="space-y-4">
            {({ errors, processing }) => (
                <>
                    <p className="text-sm">
                        Send {balances.currency} {balances.payable} yourself first, for example with PayPal or your bank. Then record it here.
                    </p>
                    <Field label="Reference" name="reference" hint="Optional. The ambassador sees it." error={errors.reference ?? errors.amount} />
                    <Button disabled={processing}>I have paid this</Button>
                </>
            )}
        </Form>
    );
}
