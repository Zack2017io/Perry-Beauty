import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

// The server removes scripts and raw HTML before sending this.
export default function Page({ title, html }: { title: string; html: string }) {
    return (
        <ShopLayout title={title}>
            <ShopSection heading={title} level="h1">
                <div className="formatted-text" dangerouslySetInnerHTML={{ __html: html }} />
            </ShopSection>
        </ShopLayout>
    );
}
