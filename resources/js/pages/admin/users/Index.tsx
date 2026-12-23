import { Link, usePage } from '@inertiajs/react';
import { ButtonLink, Pagination, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { Paginated, SharedProps } from '@/types';

type UserRow = { id: number; name: string; email: string; isActive: boolean; hasTwoFactor: boolean; roles: string[]; canUpdate: boolean };

export default function UsersIndex({ users }: { users: Paginated<UserRow> }) {
    const canManage = usePage<SharedProps>().props.auth?.permissions.includes('core::users::manage');

    return (
        <AdminLayout title="Users" action={canManage && <ButtonLink href="/admin/users/create">Add user</ButtonLink>}>
            <Table headings={['Name', 'Email', 'Roles', 'Two-factor', 'Status']}>
                {users.data.map((person) => (
                    <tr key={person.id}>
                        <td className="font-medium">
                            {person.canUpdate ? (
                                <Link href={`/admin/users/${person.id}/edit`} className="underline">
                                    {person.name}
                                </Link>
                            ) : (
                                person.name
                            )}
                        </td>
                        <td>{person.email}</td>
                        <td>{person.roles.join(', ') || 'None'}</td>
                        <td>{person.hasTwoFactor ? 'On' : 'Not set up'}</td>
                        <td>{person.isActive ? 'Active' : 'Deactivated'}</td>
                    </tr>
                ))}
            </Table>
            <Pagination previous={users.prev_page_url} next={users.next_page_url} />
        </AdminLayout>
    );
}
