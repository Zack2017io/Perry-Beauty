import { usePage } from '@inertiajs/react';
import { Card } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { SharedProps } from '@/types';

export default function Home() {
    const { store, auth } = usePage<SharedProps>().props;

    return (
        <AdminLayout title={`Welcome, ${auth?.name}`}>
            <Card>Choose a section from the menu to manage {store.name}.</Card>
        </AdminLayout>
    );
}
