import { Link } from '@inertiajs/react';
import { shopButtonClass } from '@/components/shop/ShopLink';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

export default function Group({ group: { name, slug, intro } }: { group: { name: string; slug: string; intro: string | null } }) {
    return (
        <ShopLayout title={name} description={intro}>
            <ShopSection heading={name} level="h1">
                <div className="max-w-2xl space-y-8">
                    {intro && <p className="whitespace-pre-line">{intro}</p>}
                    <Link href={`/account/groups/${slug}`} className={shopButtonClass}>
                        Apply
                    </Link>
                </div>
            </ShopSection>
        </ShopLayout>
    );
}
