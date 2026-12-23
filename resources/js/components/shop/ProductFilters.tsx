import { Form, Link, usePage } from '@inertiajs/react';
import { Button, Checkbox, Field, Select } from '@/components/ui';
import type { SharedProps } from '@/types';
import type { Option } from './types';

export type Filters = { search: string; options: string[]; minPrice: number | null; maxPrice: number | null; inStock: boolean; sort: string };

const sorts = { newest: 'Newest', 'price-lowest': 'Price, lowest first', 'price-highest': 'Price, highest first', name: 'Name' };

type Props = { action: string; filters: Filters; options: Option[] };

export default function ProductFilters({ action, filters, options }: Props) {
    const { currency } = usePage<SharedProps>().props.store;
    const isFiltered = filters.options.length > 0 || filters.minPrice !== null || filters.maxPrice !== null || filters.inStock;

    // The key restarts the form when the address changes, for example with the Back button.
    return (
        <details key={JSON.stringify(filters)} open={isFiltered} className="group mb-10 rounded-md bg-surface">
            <summary className="flex min-h-12 cursor-pointer items-center justify-between px-6 text-sm font-medium">
                Filter and sort
                <span aria-hidden className="text-xl group-open:rotate-45">
                    +
                </span>
            </summary>
            <Form action={action} method="get" className="space-y-6 px-6 pb-6">
                {filters.search && <input type="hidden" name="search" value={filters.search} />}
                <div className="grid gap-x-10 gap-y-6 md:grid-cols-3">
                    {options.map((option) => (
                        <fieldset key={option.name}>
                            <legend className="mb-1 text-sm font-medium">{option.name}</legend>
                            <div className="max-h-64 overflow-y-auto">
                                {option.values.map((value) => (
                                    <Checkbox
                                        key={value.id}
                                        label={value.name}
                                        name="options[]"
                                        value={`${option.name}:${value.name}`}
                                        defaultChecked={filters.options.includes(`${option.name}:${value.name}`)}
                                    />
                                ))}
                            </div>
                        </fieldset>
                    ))}
                    <div className="space-y-4">
                        <div className="grid grid-cols-2 gap-3">
                            <Field label={`From (${currency})`} name="min_price" type="number" min={0} step="any" defaultValue={filters.minPrice ?? ''} />
                            <Field label={`To (${currency})`} name="max_price" type="number" min={0} step="any" defaultValue={filters.maxPrice ?? ''} />
                        </div>
                        <Checkbox label="In stock only" name="in_stock" value="1" defaultChecked={filters.inStock} />
                        <Select label="Sort by" name="sort" defaultValue={filters.sort}>
                            {Object.entries(sorts).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </Select>
                    </div>
                </div>
                <div className="flex flex-wrap items-center gap-6">
                    <Button>Show products</Button>
                    {isFiltered && (
                        <Link href={action} className="text-sm underline">
                            Clear filters
                        </Link>
                    )}
                </div>
            </Form>
        </details>
    );
}
