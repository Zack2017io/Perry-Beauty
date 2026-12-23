import ReviewList from '@/components/reviews/ReviewList';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

export default function Reviews() {
    return (
        <ShopLayout title="Customer Reviews">
            <ShopSection heading="Customer Reviews" level="h1">
                <ReviewList />
            </ShopSection>
        </ShopLayout>
    );
}
