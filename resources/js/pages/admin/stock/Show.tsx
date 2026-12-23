import { Form, usePage } from '@inertiajs/react';
import { Button, Card, Field, Pagination, Select, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated, SharedProps } from '@/types';

type Location = { id: number; name: string };
type Reason = { value: string; label: string };
type Movement = {
    id: number;
    createdAt: string;
    user: string | null;
    location: string;
    reason: string;
    change: number;
    onHandAfter: number;
    note: string | null;
};
type Props = {
    variant: { id: number; title: string; sku: string; product: string };
    locations: Location[];
    onHand: Record<string, number>;
    reasons: Reason[];
    movements: Paginated<Movement>;
};

export default function StockShow({ variant, locations, onHand, reasons, movements }: Props) {
    const canAdjust = usePage<SharedProps>().props.auth?.permissions.includes('inventory::stock::adjust');

    return (
        <AdminLayout title={`${variant.product}: ${variant.title}`}>
            <div className="space-y-6">
                <Card title={variant.sku}>
                    {locations.length === 0 && <p>Add a location under Stock before entering quantities.</p>}
                    <dl className="flex flex-wrap gap-x-10 gap-y-4">
                        {locations.map((location) => (
                            <div key={location.id}>
                                <dt className="text-sm">{location.name}</dt>
                                <dd className="text-2xl font-semibold">{onHand[location.id] ?? 0}</dd>
                            </div>
                        ))}
                    </dl>
                </Card>
                {canAdjust && locations.length > 0 && (
                    <Card title="Change stock">
                        <AdjustForm variantId={variant.id} locations={locations} reasons={reasons} />
                    </Card>
                )}
                <History movements={movements} />
            </div>
        </AdminLayout>
    );
}

function AdjustForm({ variantId, locations, reasons }: { variantId: number; locations: Location[]; reasons: Reason[] }) {
    return (
        <Form action={`/admin/stock/${variantId}`} method="put" options={{ preserveScroll: true }} resetOnSuccess={['quantity', 'note']} className="max-w-md space-y-5">
            {({ errors, processing }) => (
                <>
                    <Select label="Location" name="stock_location_id" error={errors.stock_location_id}>
                        {locations.map((location) => (
                            <option key={location.id} value={location.id}>
                                {location.name}
                            </option>
                        ))}
                    </Select>
                    <Select label="What happened" name="reason" error={errors.reason}>
                        {reasons.map((reason) => (
                            <option key={reason.value} value={reason.value}>
                                {reason.label}
                            </option>
                        ))}
                    </Select>
                    <Field label="Quantity" name="quantity" type="number" min={0} required error={errors.quantity} />
                    <Field label="Note" name="note" hint="Optional, such as a delivery number." error={errors.note} />
                    <Button disabled={processing}>Save</Button>
                </>
            )}
        </Form>
    );
}

function History({ movements }: { movements: Paginated<Movement> }) {
    return (
        <section>
            <h2 className="mb-4 text-lg font-semibold">History</h2>
            {movements.data.length === 0 ? (
                <p>No changes yet.</p>
            ) : (
                <Table headings={['When', 'Who', 'Location', 'Reason', 'Change', 'After', 'Note']}>
                    {movements.data.map((movement) => (
                        <tr key={movement.id}>
                            <td className="whitespace-nowrap">{new Date(movement.createdAt).toLocaleString()}</td>
                            <td>{movement.user ?? 'System'}</td>
                            <td>{movement.location}</td>
                            <td className="capitalize">{movement.reason}</td>
                            <td>{movement.change > 0 ? `+${movement.change}` : movement.change}</td>
                            <td>{movement.onHandAfter}</td>
                            <td>{movement.note}</td>
                        </tr>
                    ))}
                </Table>
            )}
            <Pagination page={movements} />
        </section>
    );
}
