import { Form as InertiaForm, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, ButtonLink, Card, Checkbox, Field, FormError } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { SharedProps } from '@/types';

type Props = {
    role: { id: number; name: string; permissions: string[]; fullAccess: boolean } | null;
    permissionGroups: Record<string, { value: string; label: string }[]>;
};

export default function RoleForm({ role, permissionGroups }: Props) {
    const held = usePage<SharedProps>().props.auth?.permissions ?? [];
    const form = useForm({ name: role?.name ?? '', permissions: role?.permissions ?? [] });
    const { data, setData, errors } = form;
    const permissionError = Object.entries(errors).find(([key]) => key.startsWith('permissions'))?.[1];

    function submit(event: FormEvent) {
        event.preventDefault();
        if (role) {
            form.put(`/admin/roles/${role.id}`);
        } else {
            form.post('/admin/roles');
        }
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
                        <fieldset key={group}>
                            <legend className="text-sm font-medium capitalize">{group}</legend>
                            {permissions.map(({ value, label }) => (
                                <Checkbox
                                    key={value}
                                    label={label}
                                    disabled={!held.includes(value)}
                                    checked={data.permissions.includes(value)}
                                    onChange={(e) =>
                                        setData('permissions', e.target.checked ? [...data.permissions, value] : data.permissions.filter((held) => held !== value))
                                    }
                                />
                            ))}
                        </fieldset>
                    ))}
                    <FormError>{permissionError}</FormError>
                    <div className="flex gap-3">
                        <Button disabled={form.processing}>{role ? 'Save' : 'Add role'}</Button>
                        <ButtonLink variant="secondary" href="/admin/roles">
                            Cancel
                        </ButtonLink>
                    </div>
                </form>
            </Card>
        </AdminLayout>
    );
}
