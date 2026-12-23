import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Checkbox, Field, FormError } from '@/components/ui';
import { removeAt, replaceAt } from '@/lib/lists';
import type { Option, OptionValue } from './types';

const maxOptions = 3;
const newValue: OptionValue = { id: null, name: '', code: null, swatch: null };
const newOption: Option = { id: null, name: '', has_swatches: false, values: [newValue] };

export default function OptionsForm({ productId, options }: { productId: number; options: Option[] }) {
    const form = useForm({ options });
    const errors = form.errors as Record<string, string>;
    const setOptions = (next: Option[]) => form.setData('options', next);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(`/admin/products/${productId}/options`, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="space-y-6">
            <p className="text-sm">What customers choose, such as length and shade. Saving makes one variant for every combination.</p>
            {form.data.options.map((option, index) => (
                <OptionFields
                    key={index}
                    option={option}
                    number={index + 1}
                    errorFor={(field) => errors[`options.${index}.${field}`]}
                    onChange={(change) => setOptions(replaceAt(form.data.options, index, change))}
                    onRemove={() => setOptions(removeAt(form.data.options, index))}
                />
            ))}
            <FormError>{errors.options}</FormError>
            <div className="flex flex-wrap gap-3">
                <Button disabled={form.processing}>Save options</Button>
                {form.data.options.length < maxOptions && (
                    <Button type="button" variant="secondary" onClick={() => setOptions([...form.data.options, newOption])}>
                        Add option
                    </Button>
                )}
            </div>
        </form>
    );
}

type OptionFieldsProps = {
    option: Option;
    number: number;
    errorFor: (field: string) => string | undefined;
    onChange: (change: Partial<Option>) => void;
    onRemove: () => void;
};

function OptionFields({ option, number, errorFor, onChange, onRemove }: OptionFieldsProps) {
    return (
        <fieldset className="space-y-3 rounded-md border border-primary/20 p-4">
            <legend className="px-1 text-sm font-medium">Option {number}</legend>
            <div className="flex flex-wrap items-end gap-3">
                <div className="min-w-40 grow sm:max-w-xs">
                    <Field label="Option name" placeholder="Length" value={option.name} onChange={(e) => onChange({ name: e.target.value })} required error={errorFor('name')} />
                </div>
                <Button type="button" variant="secondary" onClick={onRemove}>
                    Remove option
                </Button>
            </div>
            <Checkbox label="Show as colour swatches" checked={option.has_swatches} onChange={(e) => onChange({ has_swatches: e.target.checked })} />
            {option.values.map((value, index) => (
                <ValueFields
                    key={index}
                    value={value}
                    number={index + 1}
                    hasSwatch={option.has_swatches}
                    errorFor={(field) => errorFor(`values.${index}.${field}`)}
                    onChange={(change) => onChange({ values: replaceAt(option.values, index, change) })}
                    onRemove={() => onChange({ values: removeAt(option.values, index) })}
                />
            ))}
            <FormError>{errorFor('values')}</FormError>
            <Button type="button" variant="secondary" onClick={() => onChange({ values: [...option.values, newValue] })}>
                Add value
            </Button>
        </fieldset>
    );
}

type ValueFieldsProps = {
    value: OptionValue;
    number: number;
    hasSwatch: boolean;
    errorFor: (field: string) => string | undefined;
    onChange: (change: Partial<OptionValue>) => void;
    onRemove: () => void;
};

function ValueFields({ value, number, hasSwatch, errorFor, onChange, onRemove }: ValueFieldsProps) {
    return (
        <div className="flex flex-wrap items-start gap-3">
            <div className="min-w-40 grow sm:max-w-xs">
                <Field
                    label={`Value ${number}`}
                    hideLabel
                    placeholder="28 inches"
                    value={value.name}
                    onChange={(e) => onChange({ name: e.target.value })}
                    required
                    error={errorFor('name')}
                />
            </div>
            <div className="w-32">
                <Field
                    label={`Value ${number} code for SKUs`}
                    hideLabel
                    placeholder="SKU code"
                    value={value.code ?? ''}
                    onChange={(e) => onChange({ code: e.target.value || null })}
                    error={errorFor('code')}
                />
            </div>
            {hasSwatch && (
                <div className="w-20">
                    <Field
                        label={`Value ${number} colour`}
                        hideLabel
                        type="color"
                        value={value.swatch ?? '#ffffff'}
                        onChange={(e) => onChange({ swatch: e.target.value })}
                        error={errorFor('swatch')}
                    />
                </div>
            )}
            <Button type="button" variant="secondary" aria-label={`Remove value ${number}`} onClick={onRemove}>
                Remove
            </Button>
        </div>
    );
}
