import { ButtonLink, RecordLink, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type Group = { id: number; name: string; slug: string; is_open: boolean; members_count: number };

export default function GroupIndex({ groups }: { groups: Group[] }) {
    return (
        <AdminLayout title="Customer groups" action={<ButtonLink href="/admin/groups/create">Add group</ButtonLink>}>
            <p className="mb-4 max-w-prose text-sm">Give customers such as salons or resellers their own prices.</p>
            {groups.length > 0 && (
                <Table headings={['Name', 'Members', 'Applications', 'Address']}>
                    {groups.map((group) => (
                        <tr key={group.id}>
                            <td>
                                <RecordLink href={`/admin/groups/${group.id}/edit`} enabled>
                                    {group.name}
                                </RecordLink>
                            </td>
                            <td>{group.members_count}</td>
                            <td>{group.is_open ? 'Open' : 'Closed'}</td>
                            <td>/groups/{group.slug}</td>
                        </tr>
                    ))}
                </Table>
            )}
        </AdminLayout>
    );
}
