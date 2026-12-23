import { Form as InertiaForm, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, ButtonLink, Card, Checkbox, Field, FormError } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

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
    const roleError = Object.entries(errors).find(([key]) => key.startsWith('role_ids'))?.[1];

    function submit(event: FormEvent) {
        event.preventDefault();
        if (user) {
            form.put(`/admin/users/${user.id}`);
        } else {
            form.post('/admin/users');
        }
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
                        <fieldset>
                            <legend className="text-sm font-medium">Roles</legend>
                            {roles.map((role) => (
                                <Checkbox
                                    key={role.id}
                                    label={role.name}
                                    checked={data.role_ids.includes(role.id)}
                                    onChange={(e) =>
                                        setData('role_ids', e.target.checked ? [...data.role_ids, role.id] : data.role_ids.filter((id) => id !== role.id))
                                    }
                                />
                            ))}
                            <FormError>{roleError}</FormError>
                        </fieldset>
                        <Checkbox label="Can sign in" checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                        <div className="flex gap-3">
                            <Button disabled={form.processing}>{user ? 'Save' : 'Add user'}</Button>
                            <ButtonLink variant="secondary" href="/admin/users">
                                Cancel
                            </ButtonLink>
                        </div>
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
