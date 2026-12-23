export type Tier = { quantity: number; percentage: string };
export type ProductTerms = { name: string; tiers: Tier[]; minimum: number };

/** What a member of a customer group gets on a product. */
export default function TermsText({ terms: { name, tiers, minimum } }: { terms: ProductTerms }) {
    const steps = tiers.filter((tier) => Number(tier.percentage) > 0);

    return (
        <div className="text-sm">
            <p className="font-medium">Your {name} price</p>
            <ul>
                {steps.map(({ quantity, percentage }) => (
                    <li key={quantity}>
                        {quantity > 1 && `From ${quantity}: `}
                        {Number(percentage)}% off
                    </li>
                ))}
            </ul>
            {minimum > 1 && <p>Buy at least {minimum}. You can mix the options.</p>}
        </div>
    );
}
