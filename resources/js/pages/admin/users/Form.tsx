import { Form as InertiaForm, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { CheckboxList, FormActions } from '@/components/forms';
import { Button, Card, Checkbox, Field } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { listError, saveRecord } from '@/lib/forms';

type Props = {
    user: { id: number; name: string; email: string; isActive: boolean; hasTwoFactor: boolean; roleIds: number[] } | null;
    roles: { id: number; name: string }[];
};

export default function UserForm({ user, roles }: Props) {
    const form = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        is_active: user?.isActive ?? true,
        role_ids: user?.roleIds ?? [],
    });
    const { data, setData, errors } = form;

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/users', user?.id);
    }

    return (
        <AdminLayout title={user ? `Edit ${user.name}` : 'Add user'}>
            <div className="space-y-6">
                <Card>
                    <form onSubmit={submit} className="max-w-md space-y-5">
                        <Field label="Name" value={data.name} onChange={(e) => setData('name', e.target.value)} required error={errors.name} />
                        <Field
                            label="Email"
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            required
                            hint={user ? undefined : 'We will email a link for choosing a password.'}
                            error={errors.email}
                        />
                        <CheckboxList
                            legend="Roles"
                            options={roles.map((role) => ({ value: role.id, label: role.name }))}
                            selected={data.role_ids}
                            onChange={(roleIds) => setData('role_ids', roleIds)}
                            error={listError(errors, 'role_ids')}
                        />
                        <Checkbox label="Can sign in" checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                        <FormActions label={user ? 'Save' : 'Add user'} processing={form.processing} cancelHref="/admin/users" />
                    </form>
                </Card>
                {user?.hasTwoFactor && (
                    <Card title="Lost phone">
                        <p className="mb-5 text-sm">Remove two-factor authentication so {user.name} can set it up on a new phone. Check that the request really came from them first.</p>
                        <InertiaForm action={`/admin/users/${user.id}/two-factor`} method="delete">
                            <Button variant="danger">Remove two-factor authentication</Button>
                        </InertiaForm>
                    </Card>
                )}
            </div>
        </AdminLayout>
    );
}
