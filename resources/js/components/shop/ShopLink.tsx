import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

type Props = { href: string; className?: string; children: ReactNode };

/** A link the merchant typed in, which may lead to this shop or to another site. */
export default function ShopLink({ href, ...props }: Props) {
    return href.startsWith('/') ? <Link href={href} {...props} /> : <a href={href} rel="noopener" {...props} />;
}

export const shopButtonClass =
    'inline-flex min-h-12 items-center justify-center rounded-md bg-primary px-8 text-sm font-medium text-surface transition-colors hover:bg-contrast';
