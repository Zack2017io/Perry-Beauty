import { Form } from '@inertiajs/react';
import PointsHistory, { type PointEntry } from '@/components/PointsHistory';
import { Button, Card, Field } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated } from '@/types';

type Props = { customer: { id: number; name: string; email: string }; balance: number; entries: Paginated<PointEntry> };

export default function CustomerPoints({ customer, balance, entries }: Props) {
    return (
        <AdminLayout title={`Points of ${customer.name}`}>
            <div className="grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
                <Card title={`${balance} points`}>
                    <PointsHistory entries={entries} />
                </Card>
                <Card title="Give or take points">
                    <Form action={`/admin/customers/${customer.id}/points`} method="post" resetOnSuccess className="space-y-4">
                        {({ errors, processing }) => (
                            <>
                                <Field label="Points" name="points" type="number" required hint="Type a minus to take points, such as -50." error={errors.points} />
                                <Field label="Reason" name="note" required hint="The customer sees this." error={errors.note} />
                                <Button disabled={processing}>Save</Button>
                            </>
                        )}
                    </Form>
                </Card>
            </div>
        </AdminLayout>
    );
}
