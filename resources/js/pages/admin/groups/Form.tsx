import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import DeleteButton from '@/components/DeleteButton';
import { FormActions } from '@/components/forms';
import TiersFields from '@/components/groups/TiersFields';
import type { Tier } from '@/components/shop/TermsText';
import { Button, Card, Checkbox, Field, RecordLink, Select, Table, TextArea } from '@/components/ui';
import AdminLayout from '@/layouts/AdminLayout';
import { saveRecord } from '@/lib/forms';
import { removeAt, replaceAt } from '@/lib/lists';
import type { SharedProps } from '@/types';

type Question = { label: string; type: 'text' | 'file'; is_required: boolean };
type Group = {
    id: number;
    slug: string;
    name: string;
    intro: string | null;
    is_open: boolean;
    questions: Question[];
    tiers: Tier[];
    minimum_quantity: number | null;
    minimum_subtotal: string | null;
    allows_discounts: boolean;
};
type Props = { group: Group | null; products: { id: number; name: string; hasOwnRules: boolean }[]; canDelete: boolean };

export default function GroupForm({ group, products, canDelete }: Props) {
    const { currency } = usePage<SharedProps>().props.store;
    const form = useForm({
        name: group?.name ?? '',
        intro: group?.intro ?? '',
        is_open: group?.is_open ?? false,
        questions: group?.questions ?? [],
        tiers: group?.tiers ?? [],
        minimum_quantity: group?.minimum_quantity ?? '',
        minimum_subtotal: group?.minimum_subtotal ?? '',
        allows_discounts: group?.allows_discounts ?? false,
    });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string>;

    function submit(event: FormEvent) {
        event.preventDefault();
        saveRecord(form, '/admin/groups', group?.id);
    }

    return (
        <AdminLayout title={group ? `Edit ${group.name}` : 'Add group'} action={group && canDelete && <DeleteButton action={`/admin/groups/${group.id}`} label="Delete group" />}>
            <form onSubmit={submit} className="space-y-6">
                <Card title="Group">
                    <div className="max-w-xl space-y-5">
                        <Field label="Name" value={data.name} onChange={(e) => setData('name', e.target.value)} required hint="Shoppers see this." error={errors.name} />
                        <TextArea label="What to tell people before they apply" value={data.intro} onChange={(e) => setData('intro', e.target.value)} hint={group ? `Shown at /groups/${group.slug}. Add that address to a menu under Shop content.` : undefined} error={errors.intro} />
                        <Checkbox label="Customers can apply" checked={data.is_open} onChange={(e) => setData('is_open', e.target.checked)} />
                    </div>
                </Card>
                <Card title="Application form">
                    <Questions questions={data.questions} onChange={(questions) => setData('questions', questions)} errors={errors} />
                </Card>
                <Card title="Prices">
                    <p className="mb-4 max-w-prose text-sm">Counted per product, all its options together. For the same discount on any quantity, add one step from 1.</p>
                    <TiersFields
                        tiers={data.tiers}
                        minimum={data.minimum_quantity}
                        minimumHint="Of each product. Leave empty for no minimum."
                        onTiers={(tiers) => setData('tiers', tiers)}
                        onMinimum={(minimum) => setData('minimum_quantity', minimum)}
                        errors={errors}
                    />
                    <div className="mt-5 max-w-xs space-y-3">
                        <Field label={`Spend at least (${currency})`} inputMode="decimal" value={data.minimum_subtotal} onChange={(e) => setData('minimum_subtotal', e.target.value)} hint="Per order, before delivery." error={errors.minimum_subtotal} />
                        <Checkbox label="Discounts also work for this group" checked={data.allows_discounts} onChange={(e) => setData('allows_discounts', e.target.checked)} />
                    </div>
                </Card>
                <FormActions label={group ? 'Save' : 'Add group'} processing={form.processing} cancelHref="/admin/groups" />
            </form>
            {group && products.length > 0 && (
                <section className="mt-10">
                    <h2 className="mb-2 text-lg font-semibold">Products with other prices</h2>
                    <p className="mb-4 text-sm">Open a product to give this group fixed prices or other steps for it.</p>
                    <Table headings={['Product', 'Prices']}>
                        {products.map((product) => (
                            <tr key={product.id}>
                                <td>
                                    <RecordLink href={`/admin/groups/${group.id}/products/${product.id}`} enabled>
                                        {product.name}
                                    </RecordLink>
                                </td>
                                <td>{product.hasOwnRules ? 'Its own' : 'Same as the group'}</td>
                            </tr>
                        ))}
                    </Table>
                </section>
            )}
        </AdminLayout>
    );
}

function Questions({ questions, onChange, errors }: { questions: Question[]; onChange: (questions: Question[]) => void; errors: Record<string, string> }) {
    return (
        <div className="space-y-5">
            {questions.map((question, index) => {
                const set = (change: Partial<Question>) => onChange(replaceAt(questions, index, change));

                return (
                    <div key={index} className="flex flex-wrap items-start gap-3">
                        <div className="min-w-60 grow">
                            <Field label={`Question ${index + 1}`} required value={question.label} onChange={(e) => set({ label: e.target.value })} error={errors[`questions.${index}.label`]} />
                        </div>
                        <Select label="Answer" value={question.type} onChange={(e) => set({ type: e.target.value as Question['type'] })}>
                            <option value="text">Text</option>
                            <option value="file">Document</option>
                        </Select>
                        <div className="mt-6.5">
                            <Checkbox label="Required" checked={question.is_required} onChange={(e) => set({ is_required: e.target.checked })} />
                        </div>
                        <Button type="button" variant="secondary" className="mt-6.5" onClick={() => onChange(removeAt(questions, index))}>
                            Remove<span className="sr-only"> question {index + 1}</span>
                        </Button>
                    </div>
                );
            })}
            <Button type="button" variant="secondary" onClick={() => onChange([...questions, { label: '', type: 'text', is_required: true }])}>
                Add a question
            </Button>
        </div>
    );
}
