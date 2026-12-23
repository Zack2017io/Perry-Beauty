import { Link } from '@inertiajs/react';
import { shopButtonClass } from '@/components/shop/ShopLink';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

export default function Ambassadors({ intro }: { intro: string | null }) {
    return (
        <ShopLayout title="Ambassador program">
            <ShopSection heading="Ambassador program" level="h1">
                <div className="max-w-2xl space-y-8">
                    {intro && <p className="whitespace-pre-line">{intro}</p>}
                    <Link href="/account/ambassador" className={shopButtonClass}>
                        Apply
                    </Link>
                </div>
            </ShopSection>
        </ShopLayout>
    );
}
