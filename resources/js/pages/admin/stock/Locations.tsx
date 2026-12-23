import { Form, router } from '@inertiajs/react';
import { Button, Card, Field } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type Location = { id: number; name: string; isUsed: boolean };

const url = '/admin/stock/locations';

export default function StockLocations({ locations }: { locations: Location[] }) {
    return (
        <AdminLayout title="Stock locations">
            <div className="space-y-6">
                {locations.map((location) => (
                    <Card key={location.id}>
                        <NameForm action={`${url}/${location.id}`} method="put" label={`Name of ${location.name}`} name={location.name}>
                            {!location.isUsed && (
                                <Button type="button" variant="danger" onClick={() => router.delete(`${url}/${location.id}`)}>
                                    Delete
                                </Button>
                            )}
                        </NameForm>
                    </Card>
                ))}
                <Card title="Add a location">
                    <NameForm action={url} method="post" label="Name" name="" />
                </Card>
            </div>
        </AdminLayout>
    );
}

type NameFormProps = { action: string; method: 'post' | 'put'; label: string; name: string; children?: React.ReactNode };

function NameForm({ action, method, label, name, children }: NameFormProps) {
    return (
        <Form action={action} method={method} resetOnSuccess={method === 'post'} className="flex flex-wrap items-end gap-3">
            {({ errors, processing }) => (
                <>
                    <div className="min-w-60 grow sm:max-w-md">
                        <Field label={label} name="name" defaultValue={name} required error={errors.name} />
                    </div>
                    <Button disabled={processing}>{method === 'post' ? 'Add' : 'Save'}</Button>
                    {children}
                </>
            )}
        </Form>
    );
}
