import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormActions } from '@/components/forms';
import TiersFields from '@/components/groups/TiersFields';
import type { Tier } from '@/components/shop/TermsText';
import { Card, Field, Table } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import type { SharedProps } from '@/types';

type Props = {
    group: { id: number; name: string };
    product: { id: number; name: string; variants: { id: number; title: string; price: string | null }[] };
    rule: { tiers: Tier[]; minimum_quantity: number | null; prices: Record<number, string> } | null;
};

export default function GroupProduct({ group, product, rule }: Props) {
    const { currency } = usePage<SharedProps>().props.store;
    const form = useForm({
        tiers: rule?.tiers ?? [],
        minimum_quantity: rule?.minimum_quantity ?? '',
        prices: Object.fromEntries(product.variants.map(({ id }) => [id, rule?.prices[id] ?? ''])),
    });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string>;

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(`/admin/groups/${group.id}/products/${product.id}`);
    }

    return (
        <AdminLayout title={`${product.name} for ${group.name}`}>
            <form onSubmit={submit} className="space-y-6">
                <p className="max-w-prose text-sm">Leave everything empty to use the prices of the group.</p>
                <Card title="Steps for this product">
                    <TiersFields
                        tiers={data.tiers}
                        minimum={data.minimum_quantity}
                        minimumHint="Leave empty to use the minimum of the group."
                        onTiers={(tiers) => setData('tiers', tiers)}
                        onMinimum={(minimum) => setData('minimum_quantity', minimum)}
                        errors={errors}
                    />
                </Card>
                <Card title="Fixed prices">
                    <p className="mb-4 max-w-prose text-sm">Members pay this, or the price after the percentage off when that is lower. Other currencies are converted with your exchange rate.</p>
                    <Table headings={['Variant', `Normal price (${currency})`, `Fixed price (${currency})`]}>
                        {product.variants.map(({ id, title, price }) => (
                            <tr key={id} className="align-top">
                                <td className="font-medium">{title}</td>
                                <td>{price ?? 'Not for sale'}</td>
                                <td className="min-w-32">
                                    <Field label={`Fixed price for ${title}`} hideLabel inputMode="decimal" value={data.prices[id]} onChange={(e) => setData('prices', { ...data.prices, [id]: e.target.value })} error={errors[`prices.${id}`]} />
                                </td>
                            </tr>
                        ))}
                    </Table>
                </Card>
                <FormActions label="Save" processing={form.processing} cancelHref={`/admin/groups/${group.id}/edit`} />
            </form>
        </AdminLayout>
    );
}
