import { usePage } from '@inertiajs/react';
import { SearchForm } from '@/components/forms';
import { ButtonLink, Pagination, RecordLink, Select, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated, SharedProps } from '@/types';

export type AmbassadorStatus = 'applied' | 'approved' | 'declined' | 'ended';
export const ambassadorStatusLabels: Record<AmbassadorStatus, string> = { applied: 'Applied', approved: 'Approved', declined: 'Declined', ended: 'Ended' };

type Row = { id: number; name: string; email: string; status: AmbassadorStatus; code: string | null; payable: string };
type Props = { ambassadors: Paginated<Row>; filters: { search: string; status: AmbassadorStatus | null }; currency: string; minimumPayout: string };

export default function AmbassadorIndex({ ambassadors, filters, currency, minimumPayout }: Props) {
    const canManageProgram = usePage<SharedProps>().props.auth?.permissions.includes('ambassadors::program::manage');
    const isDue = (payable: string) => Number(payable) > 0 && Number(payable) >= Number(minimumPayout);

    return (
        <AdminLayout title="Ambassadors" action={canManageProgram && <ButtonLink href="/admin/ambassadors/program">Rules and files</ButtonLink>}>
            <SearchForm action="/admin/ambassadors" search={filters.search} label="Name, email or code">
                <div className="w-40">
                    <Select label="Status" name="status" defaultValue={filters.status ?? ''}>
                        <option value="">All</option>
                        {Object.entries(ambassadorStatusLabels).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </Select>
                </div>
            </SearchForm>
            {ambassadors.data.length === 0 ? (
                <p>No ambassadors found.</p>
            ) : (
                <Table headings={['Name', 'Email', 'Code', 'Status', 'Ready to be paid']}>
                    {ambassadors.data.map((ambassador) => (
                        <tr key={ambassador.id}>
                            <td>
                                <RecordLink href={`/admin/ambassadors/${ambassador.id}`} enabled>
                                    {ambassador.name}
                                </RecordLink>
                            </td>
                            <td>{ambassador.email}</td>
                            <td>{ambassador.code}</td>
                            <td>{ambassadorStatusLabels[ambassador.status]}</td>
                            <td className={isDue(ambassador.payable) ? 'font-semibold' : ''}>
                                {currency} {ambassador.payable}
                                {isDue(ambassador.payable) && ' · pay now'}
                            </td>
                        </tr>
                    ))}
                </Table>
            )}
            <Pagination page={ambassadors} />
        </AdminLayout>
    );
}
