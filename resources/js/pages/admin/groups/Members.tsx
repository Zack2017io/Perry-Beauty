import { SearchForm } from '@/components/forms';
import { Pagination, RecordLink, Select, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { applicationStatusLabels, type ApplicationStatus } from '@/lib/applications';
import type { Paginated } from '@/types';

type Member = { id: number; name: string; email: string; group: string; status: ApplicationStatus };
type Props = { members: Paginated<Member>; filters: { search: string; status: ApplicationStatus | null } };

export default function GroupMembers({ members, filters }: Props) {
    return (
        <AdminLayout title="Group members">
            <SearchForm action="/admin/group-members" search={filters.search} label="Name or email">
                <div className="w-40">
                    <Select label="Status" name="status" defaultValue={filters.status ?? ''}>
                        <option value="">All</option>
                        {Object.entries(applicationStatusLabels).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </Select>
                </div>
            </SearchForm>
            {members.data.length === 0 ? (
                <p>No members found.</p>
            ) : (
                <Table headings={['Name', 'Email', 'Group', 'Status']}>
                    {members.data.map((member) => (
                        <tr key={member.id}>
                            <td>
                                <RecordLink href={`/admin/group-members/${member.id}`} enabled>
                                    {member.name}
                                </RecordLink>
                            </td>
                            <td>{member.email}</td>
                            <td>{member.group}</td>
                            <td>{applicationStatusLabels[member.status]}</td>
                        </tr>
                    ))}
                </Table>
            )}
            <Pagination page={members} />
        </AdminLayout>
    );
}
