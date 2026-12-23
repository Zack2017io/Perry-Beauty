import { Form as InertiaForm, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { CheckboxList, FormActions } from '@/components/forms';
import { Button, Card, Field, FormError } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { listError, saveRecord } from '@/lib/forms';
import type { SharedProps } from '@/types';

type Props = {
    role: { id: number; name: string; permissions: string[]; fullAccess: boolean } | null;
    permissionGroups: Record<string, { value: string; label: string }[]>;
};

export default function RoleForm({ role, permissionGroups }: Props) {
    const held = usePage<SharedProps>().props.auth?.permissions ?? [];
    const form = useForm({ name: role?.name ?? '', permissions: role?.permissions ?? [] });
    const { data, setData, errors } = form;

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/roles', role?.id);
    }

    return (
        <AdminLayout
            title={role ? `Edit ${role.name}` : 'Add role'}
            action={
                role &&
                !role.fullAccess && (
                    <InertiaForm action={`/admin/roles/${role.id}`} method="delete">
                        <Button variant="danger">Delete role</Button>
                    </InertiaForm>
                )
            }
        >
            <Card>
                <form onSubmit={submit} className="max-w-md space-y-5">
                    <Field label="Name" value={data.name} onChange={(e) => setData('name', e.target.value)} required error={errors.name} />
                    {role?.fullAccess && <p className="text-sm">This role has every permission, including ones added in future.</p>}
                    {!role?.fullAccess && Object.entries(permissionGroups).map(([group, permissions]) => (
                        <CheckboxList
                            key={group}
                            legend={group}
                            options={permissions.map((permission) => ({ ...permission, disabled: !held.includes(permission.value) }))}
                            selected={data.permissions}
                            onChange={(selected) => setData('permissions', selected)}
                        />
                    ))}
                    <FormError>{listError(errors, 'permissions')}</FormError>
                    <FormActions label={role ? 'Save' : 'Add role'} processing={form.processing} cancelHref="/admin/roles" />
                </form>
            </Card>
        </AdminLayout>
    );
}
