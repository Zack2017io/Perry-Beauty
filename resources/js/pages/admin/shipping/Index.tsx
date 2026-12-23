import { ButtonLink, RecordLink, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type Zone = { id: number; name: string; countries: string[]; rates: string[] };

export default function ShippingIndex({ zones }: { zones: Zone[] }) {
    return (
        <AdminLayout title="Shipping" action={<ButtonLink href="/admin/shipping/create">Add zone</ButtonLink>}>
            {zones.length === 0 ? (
                <p>Add a zone to say where you deliver and what it costs. Nobody can order until there is one.</p>
            ) : (
                <Table headings={['Zone', 'Countries', 'Delivery methods']}>
                    {zones.map((zone) => (
                        <tr key={zone.id}>
                            <td>
                                <RecordLink href={`/admin/shipping/${zone.id}/edit`} enabled>
                                    {zone.name}
                                </RecordLink>
                            </td>
                            <td>{zone.countries.join(', ')}</td>
                            <td>{zone.rates.join(', ')}</td>
                        </tr>
                    ))}
                </Table>
            )}
        </AdminLayout>
    );
}
