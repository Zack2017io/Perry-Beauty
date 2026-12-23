import type { ReactNode } from 'react';
import CommunityGrid, { type CommunityPhoto } from '@/components/reviews/CommunityGrid';
import CollectionGrid from '@/components/shop/CollectionGrid';
import ProductGrid from '@/components/shop/ProductGrid';
import ShadeGuide from '@/components/shop/ShadeGuide';
import ShopLink, { shopButtonClass } from '@/components/shop/ShopLink';
import type { CollectionData, Option, ProductCardData } from '@/components/shop/types';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

type SectionText = { id: number; heading: string; body: string | null; button_label: string | null; button_url: string | null; photoUrl: string | null };
type Section = SectionText &
    (
        | { type: 'hero' | 'campaign' }
        | { type: 'collections'; items: CollectionData[] }
        | { type: 'products'; items: ProductCardData[] }
        | { type: 'shades'; items: Option[] }
        | { type: 'community'; items: CommunityPhoto[] }
    );

export default function Home({ sections }: { sections: Section[] }) {
    return (
        <ShopLayout>
            {sections.map((section) => (
                <HomeSection key={section.id} section={section} />
            ))}
        </ShopLayout>
    );
}

function HomeSection({ section }: { section: Section }) {
    switch (section.type) {
        case 'hero':
            return <Hero section={section} />;
        case 'campaign':
            return <Campaign section={section} />;
        case 'collections':
            return (
                <ListSection section={section}>
                    <CollectionGrid collections={section.items} />
                </ListSection>
            );
        case 'products':
            return (
                <ListSection section={section}>
                    <ProductGrid products={section.items} />
                </ListSection>
            );
        case 'community':
            return (
                <ListSection section={section}>
                    <CommunityGrid photos={section.items} />
                </ListSection>
            );
        case 'shades':
            return (
                <ListSection section={section}>
                    <ShadeGuide options={section.items} />
                </ListSection>
            );
    }
}

function Hero({ section }: { section: SectionText }) {
    const { photoUrl, heading, body } = section;

    return (
        <section className={`relative flex items-end ${photoUrl ? 'min-h-[75vh] bg-contrast text-surface' : ''}`}>
            {photoUrl && (
                <>
                    <img src={photoUrl} alt="" className="absolute inset-0 size-full object-cover" />
                    <div className="absolute inset-0 bg-linear-to-t from-contrast/80 to-contrast/10" />
                </>
            )}
            <div className="relative mx-auto w-full max-w-7xl px-4 py-16 sm:px-8 lg:py-24">
                <h1 className="max-w-3xl font-display text-5xl text-balance sm:text-7xl">{heading}</h1>
                {body && <p className="mt-5 max-w-xl whitespace-pre-line">{body}</p>}
                <SectionButton section={section} />
            </div>
        </section>
    );
}

function Campaign({ section }: { section: SectionText }) {
    return (
        <section className="bg-campaign">
            <div className="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-8 md:grid-cols-2 lg:py-20">
                {section.photoUrl && <img src={section.photoUrl} alt="" loading="lazy" className="aspect-square w-full rounded-md object-cover" />}
                <div>
                    <h2 className="font-display text-4xl sm:text-5xl">{section.heading}</h2>
                    {section.body && <p className="mt-5 max-w-prose whitespace-pre-line">{section.body}</p>}
                    <SectionButton section={section} />
                </div>
            </div>
        </section>
    );
}

function ListSection({ section, children }: { section: SectionText; children: ReactNode }) {
    return (
        <ShopSection heading={section.heading}>
            {section.body && <p className="-mt-3 mb-8 max-w-prose whitespace-pre-line">{section.body}</p>}
            {children}
            <SectionButton section={section} />
        </ShopSection>
    );
}

function SectionButton({ section: { button_label, button_url } }: { section: SectionText }) {
    return button_label && button_url ? (
        <p className="mt-8">
            <ShopLink href={button_url} className={shopButtonClass}>
                {button_label}
            </ShopLink>
        </p>
    ) : null;
}
