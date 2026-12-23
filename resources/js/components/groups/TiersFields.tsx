import type { Tier } from '@/components/shop/TermsText';
import { Button, Field } from '@/components/ui';
import { removeAt, replaceAt } from '@/lib/lists';

type Props = {
    tiers: Tier[];
    minimum: string | number;
    minimumHint: string;
    onTiers: (tiers: Tier[]) => void;
    onMinimum: (minimum: string) => void;
    errors: Record<string, string>;
};

/** What comes off from each quantity, and the least someone may buy. */
export default function TiersFields({ tiers, minimum, minimumHint, onTiers, onMinimum, errors }: Props) {
    return (
        <div className="space-y-5">
            {tiers.map((tier, index) => (
                <div key={index} className="flex flex-wrap items-start gap-3">
                    <div className="w-36">
                        <Field label="From this many" type="number" min={1} required value={tier.quantity} onChange={(e) => onTiers(replaceAt(tiers, index, { quantity: Number(e.target.value) }))} error={errors[`tiers.${index}.quantity`]} />
                    </div>
                    <div className="w-36">
                        <Field label="Percent off" inputMode="decimal" required value={tier.percentage} onChange={(e) => onTiers(replaceAt(tiers, index, { percentage: e.target.value }))} error={errors[`tiers.${index}.percentage`]} />
                    </div>
                    <Button type="button" variant="secondary" className="mt-6.5" onClick={() => onTiers(removeAt(tiers, index))}>
                        Remove<span className="sr-only"> step {index + 1}</span>
                    </Button>
                </div>
            ))}
            <Button type="button" variant="secondary" onClick={() => onTiers([...tiers, { quantity: tiers.length ? Number(tiers[tiers.length - 1].quantity) + 1 : 1, percentage: '' }])}>
                Add a step
            </Button>
            <div className="max-w-xs">
                <Field label="Buy at least" type="number" min={1} value={minimum} onChange={(e) => onMinimum(e.target.value)} hint={minimumHint} error={errors.minimum_quantity} />
            </div>
        </div>
    );
}
