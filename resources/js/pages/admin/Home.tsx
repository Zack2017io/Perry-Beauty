import { Link, usePage } from '@inertiajs/react';
import { Card } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { SharedProps } from '@/types';

export default function Home({ alerts }: { alerts: { message: string; href: string }[] }) {
    const { store, auth } = usePage<SharedProps>().props;

    return (
        <AdminLayout title={`Welcome, ${auth?.name}`}>
            <div className="space-y-6">
                {alerts.length > 0 && (
                    <Card title="Needs attention">
                        {alerts.map((alert) => (
                            <Link key={alert.href} href={alert.href} className="block underline">
                                {alert.message}
                            </Link>
                        ))}
                    </Card>
                )}
                <Card>Choose a section from the menu to manage {store.name}.</Card>
            </div>
        </AdminLayout>
    );
}
