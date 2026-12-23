import { Form, usePage } from '@inertiajs/react';
import DeleteButton from '@/components/DeleteButton';
import { Button, Card, Checkbox, Field, TextArea } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { SharedProps } from '@/types';

type Program = {
    is_on: boolean;
    intro: string | null;
    commission_percentage: string | null;
    discount_percentage: string | null;
    link_days: number;
    days_to_wait: number;
    minimum_payout: string;
};

export default function AmbassadorProgram({ program, assets }: { program: Program; assets: { id: number; name: string }[] }) {
    const { currency } = usePage<SharedProps>().props.store;

    return (
        <AdminLayout title="Ambassador program">
            <div className="space-y-6">
                <Card title="Rules">
                    <Form action="/admin/ambassadors/program" method="put" options={{ preserveScroll: true }} transform={(data) => ({ ...data, is_on: data.is_on === 'on' })} className="max-w-2xl space-y-5">
                        {({ errors, processing }) => (
                            <>
                                <Checkbox label="The program is open" name="is_on" defaultChecked={program.is_on} />
                                <TextArea label="What to tell people before they apply" name="intro" rows={5} defaultValue={program.intro ?? ''} hint="Shown at /ambassadors. Add that address to a menu under Shop content." error={errors.intro} />
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field label="Commission (%)" name="commission_percentage" inputMode="decimal" required defaultValue={program.commission_percentage ?? ''} hint="Of the items in an order, without delivery, tax and gift cards. Only for new orders." error={errors.commission_percentage} />
                                    <Field label="Discount for shoppers (%)" name="discount_percentage" inputMode="decimal" defaultValue={program.discount_percentage ?? ''} hint="What a new ambassador's code gives. Leave empty for no discount." error={errors.discount_percentage} />
                                    <Field label="Days a link counts" name="link_days" type="number" min={1} max={365} required defaultValue={program.link_days} hint="A shopper who orders later than this brings no commission." error={errors.link_days} />
                                    <Field label="Days before commission is paid" name="days_to_wait" type="number" min={0} max={365} required defaultValue={program.days_to_wait} hint="Counted from shipping. Choose at least your time for returns." error={errors.days_to_wait} />
                                    <Field label={`Pay out from (${currency})`} name="minimum_payout" inputMode="decimal" required defaultValue={program.minimum_payout} hint="The list marks who has reached this." error={errors.minimum_payout} />
                                </div>
                                <Button disabled={processing}>Save</Button>
                            </>
                        )}
                    </Form>
                </Card>
                <Card title="Files for ambassadors">
                    {assets.map(({ id, name }) => (
                        <div key={id} className="flex items-center justify-between gap-6 border-b border-primary/15 py-3 text-sm">
                            {name}
                            <DeleteButton action={`/admin/ambassadors/assets/${id}`} label="Delete" />
                        </div>
                    ))}
                    <Form action="/admin/ambassadors/assets" method="post" resetOnSuccess options={{ preserveScroll: true }} className="mt-4 max-w-xl space-y-5">
                        {({ errors, processing }) => (
                            <>
                                <Field label="Name" name="name" required error={errors.name} />
                                <Field label="File" name="file" type="file" required hint="JPG, PNG, WebP, MP4, MOV, PDF or ZIP, up to 20 MB." error={errors.file} />
                                <Button disabled={processing}>Add file</Button>
                            </>
                        )}
                    </Form>
                </Card>
            </div>
        </AdminLayout>
    );
}
