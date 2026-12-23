import DetailsForm from '@/components/products/DetailsForm';
import type { CollectionChoice } from '@/components/products/types';
import { Card } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

export default function CreateProduct({ collections }: { collections: CollectionChoice[] }) {
    return (
        <AdminLayout title="Add product">
            <Card>
                <DetailsForm product={null} collections={collections} />
            </Card>
        </AdminLayout>
    );
}
