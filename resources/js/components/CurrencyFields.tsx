import { useState } from 'react';
import { Checkbox, Field, FormError, Select } from '@/components/ui';
import { listError } from '@/lib/forms';

type Settings = { currencies: string[]; default_currency: string; exchange_rates: Record<string, string>; automatic_rates: string[]; rates_updated_at: string | null };
type Props = { settings: Settings; errors: Record<string, string> };

const toCodes = (text: string) => [...new Set(text.toUpperCase().split(/[\s,]+/).filter((code) => /^[A-Z]{3}$/.test(code)))];

/** The store's currencies, the one its prices are typed in, and what the others cost. */
export default function CurrencyFields({ settings, errors }: Props) {
    const [text, setText] = useState(settings.currencies.join(', '));
    const [main, setMain] = useState(settings.default_currency);
    const codes = toCodes(text);
    const others = codes.filter((code) => code !== main);

    return (
        <div className="max-w-md space-y-5">
            <Field
                label="Store currencies"
                name="currencies"
                value={text}
                onChange={(e) => setText(e.target.value)}
                required
                hint="Three-letter codes, separated by commas."
                error={listError(errors, 'currencies')}
            />
            <Select
                label="Default currency"
                name="default_currency"
                value={main}
                onChange={(e) => setMain(e.target.value)}
                hint="Product and delivery prices are typed in this currency. Changing it does not convert them."
                error={errors.default_currency}
            >
                {(codes.includes(main) ? codes : [main, ...codes]).map((code) => (
                    <option key={code}>{code}</option>
                ))}
            </Select>
            {others.length > 0 && (
                <fieldset className="space-y-3">
                    <legend className="mb-1.5 text-sm font-medium">Exchange rates</legend>
                    <p className="text-sm">
                        Shoppers can choose a currency once it has a rate. Type it, or let it follow official central bank rates every day. You can also set a fixed price per currency on each product.
                    </p>
                    {others.map((code) => {
                        // Rates belong to one default currency, so they start empty when it changes.
                        const rate = main === settings.default_currency ? (settings.exchange_rates[code] ?? '') : '';

                        return <RateField key={`${main}-${code}-${rate}`} main={main} code={code} rate={rate} startsAutomatic={settings.automatic_rates.includes(code)} error={errors[`exchange_rates.${code}`]} />;
                    })}
                    <FormError>{listError(errors, 'automatic_rates')}</FormError>
                    {settings.rates_updated_at && <p className="text-sm">Automatic rates last updated on {new Date(settings.rates_updated_at).toLocaleDateString()}.</p>}
                </fieldset>
            )}
        </div>
    );
}

type RateFieldProps = { main: string; code: string; rate: string; startsAutomatic: boolean; error?: string };

function RateField({ main, code, rate, startsAutomatic, error }: RateFieldProps) {
    const [isAutomatic, setIsAutomatic] = useState(startsAutomatic);

    return (
        <div className="flex flex-wrap items-end gap-x-5">
            <div className="grow">
                <Field label={`1 ${main} in ${code}`} name={`exchange_rates[${code}]`} inputMode="decimal" readOnly={isAutomatic} defaultValue={rate} error={error} />
            </div>
            <Checkbox label={`Update ${code} automatically`} name="automatic_rates[]" value={code} checked={isAutomatic} onChange={(e) => setIsAutomatic(e.target.checked)} />
        </div>
    );
}
