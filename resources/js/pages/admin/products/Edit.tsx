import DetailsForm from '@/components/products/DetailsForm';
import OptionsForm from '@/components/products/OptionsForm';
import PhotosForm from '@/components/products/PhotosForm';
import VariantsForm from '@/components/products/VariantsForm';
import type { CollectionChoice, Product } from '@/components/products/types';
import { Card } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';

type Props = { product: Product; collections: CollectionChoice[]; exchangeRates: Record<string, number> };

export default function EditProduct({ product, collections, exchangeRates }: Props) {
    const { id, options, variants, photos } = product;

    // Each key restarts its form when the saved data changes, so new records get their ids.
    return (
        <AdminLayout title={product.name}>
            <div className="space-y-6">
                <Card title="Details">
                    <DetailsForm product={product} collections={collections} />
                </Card>
                <Card title="Options">
                    <OptionsForm key={JSON.stringify(options)} productId={id} options={options} />
                </Card>
                <Card title="Prices and SKUs">
                    <VariantsForm key={JSON.stringify(variants)} productId={id} variants={variants} exchangeRates={exchangeRates} />
                </Card>
                <Card title="Photos">
                    <PhotosForm key={JSON.stringify(photos)} productId={id} photos={photos} options={options} />
                </Card>
            </div>
        </AdminLayout>
    );
}
