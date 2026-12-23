import { Field, Select } from '@/components/ui';

export type Address = Record<'name' | 'line1' | 'line2' | 'city' | 'region' | 'postal_code' | 'country' | 'phone', string>;
export type SavedAddress = { id: number } & { [Part in keyof Address]: string | null };
export type Country = { code: string; name: string };

export const emptyAddress: Address = { name: '', line1: '', line2: '', city: '', region: '', postal_code: '', country: '', phone: '' };

/** A saved address as form values: no empty parts, and nothing a form should not send back. */
export const toFormAddress = (saved: { [Part in keyof Address]: string | null }) =>
    Object.fromEntries(Object.keys(emptyAddress).map((part) => [part, saved[part as keyof Address] ?? ''])) as Address;

type Props = {
    address: Address;
    countries: Country[];
    onChange: (change: Partial<Address>) => void;
    errorFor: (part: keyof Address) => string | undefined;
};

export default function AddressFields({ address, countries, onChange, errorFor }: Props) {
    const field = (part: keyof Address, label: string, autoComplete: string, required = false) => (
        <Field label={label} autoComplete={autoComplete} required={required} value={address[part]} onChange={(e) => onChange({ [part]: e.target.value })} error={errorFor(part)} />
    );

    return (
        <div className="space-y-5">
            {field('name', 'Full name', 'name', true)}
            <Select label="Country" autoComplete="country" required value={address.country} onChange={(e) => onChange({ country: e.target.value })} error={errorFor('country')}>
                <option value="">Choose a country</option>
                {countries.map((country) => (
                    <option key={country.code} value={country.code}>
                        {country.name}
                    </option>
                ))}
            </Select>
            {field('line1', 'Address', 'address-line1', true)}
            {field('line2', 'Apartment, suite (optional)', 'address-line2')}
            <div className="grid gap-5 sm:grid-cols-2">
                {field('city', 'City', 'address-level2', true)}
                {field('region', 'State, province or county', 'address-level1')}
                {field('postal_code', 'ZIP or postal code', 'postal-code')}
                {field('phone', 'Phone (optional)', 'tel')}
            </div>
        </div>
    );
}
