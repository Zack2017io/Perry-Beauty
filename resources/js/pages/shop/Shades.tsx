import ShadeGuide from '@/components/shop/ShadeGuide';
import type { Option } from '@/components/shop/types';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

export default function Shades({ options }: { options: Option[] }) {
    return (
        <ShopLayout title="Color Guide">
            <ShopSection heading="Color Guide" level="h1">
                {options.length > 0 ? <ShadeGuide options={options} /> : <p>There are no shades yet.</p>}
            </ShopSection>
        </ShopLayout>
    );
}
