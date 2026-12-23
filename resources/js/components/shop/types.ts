import type { SharedProps } from '@/types';

export type MenuLink = { label: string; url: string };

export type ShopProps = SharedProps & {
    shop: {
        tagline: string | null;
        announcement: string | null;
        supportEmail: string | null;
        currency: string;
        currencies: string[];
        menus: { header: MenuLink[]; footer: MenuLink[] };
    };
    bag: { count: number; canCheckout: boolean };
    hasRewards: boolean;
    hasAmbassadors: boolean;
    /** The customer group they applied to or are in. */
    membership: { name: string; isMember: boolean } | null;
    customer: { name: string; email: string } | null;
};

export type Photo = { id: number; url: string; alt: string; valueId: number | null };
export type Value = { id: number; name: string; code: string | null; swatch: string | null };
export type Option = { name: string; hasSwatches: boolean; values: Value[] };

export type ProductCardData = {
    id: number;
    name: string;
    slug: string;
    photo: Photo | null;
    price: string;
    hasPriceRange: boolean;
    swatches: Value[];
    isAvailable: boolean;
    rating_average: string | null;
    rating_count: number;
};

export type CollectionData = { id: number; name: string; slug: string; description: string | null; photoUrl: string | null };
