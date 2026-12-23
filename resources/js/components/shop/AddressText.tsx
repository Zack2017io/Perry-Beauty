import type { Address } from './AddressFields';

type Props = { address: { [Part in keyof Address]: string | null } & { countryName: string } };

export default function AddressText({ address }: Props) {
    const town = [address.city, address.region, address.postal_code].filter(Boolean).join(', ');

    return (
        <address className="text-sm not-italic">
            {[address.name, address.line1, address.line2, town, address.countryName, address.phone].filter(Boolean).map((line, index) => (
                <span key={index} className="block">
                    {line}
                </span>
            ))}
        </address>
    );
}
