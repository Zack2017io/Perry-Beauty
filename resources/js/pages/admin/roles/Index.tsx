import { Link } from '@inertiajs/react';
import { ButtonLink, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type RoleRow = { id: number; name: string; fullAccess: boolean; permissionCount: number; userCount: number; canUpdate: boolean };

export default function RolesIndex({ roles }: { roles: RoleRow[] }) {
    return (
        <AdminLayout title="Roles" action={<ButtonLink href="/admin/roles/create">Add role</ButtonLink>}>
            <Table headings={['Name', 'Permissions', 'Users']}>
                {roles.map((role) => (
                    <tr key={role.id}>
                        <td className="font-medium">
                            {role.canUpdate ? (
                                <Link href={`/admin/roles/${role.id}/edit`} className="underline">
                                    {role.name}
                                </Link>
                            ) : (
                                role.name
                            )}
                        </td>
                        <td>{role.fullAccess ? 'Everything' : role.permissionCount}</td>
                        <td>{role.userCount}</td>
                    </tr>
                ))}
            </Table>
        </AdminLayout>
    );
}
