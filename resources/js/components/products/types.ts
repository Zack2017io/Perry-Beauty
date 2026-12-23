export type ProductStatus = 'draft' | 'active' | 'archived';

export const statusLabels: Record<ProductStatus, string> = {
    draft: 'Draft',
    active: 'Active',
    archived: 'Archived',
};

export type OptionValue = { id: number | null; name: string; code: string | null; swatch: string | null };
export type Option = { id: number | null; name: string; has_swatches: boolean; values: OptionValue[] };
export type Variant = { id: number; title: string; sku: string; price: string | null; prices: Record<string, string | null> };
export type Photo = { id: number; url: string; alt: string; product_option_value_id: number | null };

export type Product = {
    id: number;
    name: string;
    description: string | null;
    status: ProductStatus;
    sku_prefix: string;
    is_gift_card: boolean;
    specifications: { name: string; value: string }[];
    collection_ids: number[];
    options: Option[];
    variants: Variant[];
    photos: Photo[];
};

export type CollectionChoice = { id: number; name: string };
