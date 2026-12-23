import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { SearchForm } from '@/components/forms';
import TermsText, { type ProductTerms } from '@/components/shop/TermsText';
import { Button, Field, FormError, Pagination, Table } from '@/components/ui';
import AccountLayout from '@/layouts/AccountLayout';
import { listError } from '@/lib/forms';
import { useMoney } from '@/lib/money';
import type { Paginated } from '@/types';

type Product = {
    id: number;
    name: string;
    slug: string;
    terms: ProductTerms | null;
    variants: { id: number; title: string; sku: string; price: string; isAvailable: boolean }[];
};

export default function OrderForm({ products, search }: { products: Paginated<Product>; search: string }) {
    const money = useMoney();
    const form = useForm<{ quantities: Record<number, string> }>({ quantities: {} });
    const { quantities } = form.data;
    const count = Object.values(quantities).reduce((sum, quantity) => sum + Number(quantity), 0);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/bag/items');
    }

    return (
        <AccountLayout title="Order form">
            <SearchForm action="/account/order-form" search={search} label="Product, SKU or shade" />
            <p className="mb-6 text-sm">Type how many you want and add them to your bag before you search or open another page. Prices are for one; your bag shows the lower price for larger quantities.</p>
            {products.data.length === 0 && <p>No products found.</p>}
            <form onSubmit={submit} className="space-y-10">
                {products.data.map((product) => (
                    <section key={product.id} className="space-y-3">
                        <h2 className="text-lg font-semibold">
                            <Link href={`/products/${product.slug}`} className="hover:underline">
                                {product.name}
                            </Link>
                        </h2>
                        {product.terms && <TermsText terms={product.terms} />}
                        <Table headings={['Option', 'SKU', 'Price', 'Quantity']}>
                            {product.variants.map((variant) => (
                                <tr key={variant.id}>
                                    <td>{variant.title}</td>
                                    <td>{variant.sku}</td>
                                    <td>{money(variant.price)}</td>
                                    <td className="w-32">
                                        {variant.isAvailable ? (
                                            <Field
                                                label={`Quantity of ${product.name}, ${variant.title}`}
                                                hideLabel
                                                type="number"
                                                min={0}
                                                value={quantities[variant.id] ?? ''}
                                                onChange={(e) => form.setData('quantities', { ...quantities, [variant.id]: e.target.value })}
                                            />
                                        ) : (
                                            'Sold out'
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </Table>
                    </section>
                ))}
                <FormError>{listError(form.errors as Record<string, string>, 'quantities')}</FormError>
                {products.data.length > 0 && (
                    <Button disabled={form.processing || count === 0}>
                        Add {count > 0 && `${count} `}to Bag
                    </Button>
                )}
            </form>
            <Pagination page={products} />
        </AccountLayout>
    );
}
