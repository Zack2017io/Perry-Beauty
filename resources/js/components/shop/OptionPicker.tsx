import Swatch from './Swatch';
import type { Option } from './types';

type Props = { option: Option; selectedId?: number; onSelect: (valueId: number) => void };

export default function OptionPicker({ option, selectedId, onSelect }: Props) {
    const selected = option.values.find((value) => value.id === selectedId);

    return (
        <fieldset>
            <legend className="mb-3 text-sm">
                <span className="font-medium">{option.name}:</span> {selected?.name}
                {option.hasSwatches && selected?.code && ` (${selected.code})`}
            </legend>
            <div className="flex flex-wrap gap-3">
                {option.values.map((value) => (
                    <label
                        key={value.id}
                        title={value.name}
                        className={`flex min-h-11 min-w-11 cursor-pointer items-center justify-center border border-primary/40 has-checked:border-primary has-checked:ring-1 has-checked:ring-primary has-focus-visible:outline-2 has-focus-visible:outline-offset-2 ${option.hasSwatches ? 'rounded-full' : 'rounded-md bg-surface px-4 text-sm'}`}
                    >
                        <input type="radio" name={option.name} checked={value.id === selectedId} onChange={() => onSelect(value.id)} className="sr-only" />
                        {option.hasSwatches ? <Swatch value={value} className="size-9" /> : null}
                        <span className={option.hasSwatches ? 'sr-only' : ''}>{value.name}</span>
                    </label>
                ))}
            </div>
        </fieldset>
    );
}
