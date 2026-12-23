import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import CurrencySelect from '@/components/shop/CurrencySelect';
import SearchBox from '@/components/shop/SearchBox';
import ShopLink from '@/components/shop/ShopLink';
import type { MenuLink, ShopProps } from '@/components/shop/types';

type Props = { title?: string; description?: string | null; children: ReactNode };

export default function ShopLayout({ title, description, children }: Props) {
    const { store, shop } = usePage<ShopProps>().props;
    const summary = description ?? shop.tagline;

    return (
        <div className="flex min-h-screen flex-col">
            <Head title={title ? `${title} · ${store.name}` : store.name}>{summary && <meta head-key="description" name="description" content={summary.slice(0, 160)} />}</Head>
            <a href="#content" className="sr-only focus:not-sr-only focus:absolute focus:z-30 focus:bg-surface focus:p-3">
                Skip to content
            </a>
            <Header />
            <main id="content" className="grow">
                {children}
            </main>
            <Footer />
        </div>
    );
}

/** The usual width and spacing for a page or a home page section. */
export function ShopSection({ heading, level: Heading = 'h2', children }: { heading?: string; level?: 'h1' | 'h2'; children: ReactNode }) {
    return (
        <section className="mx-auto max-w-7xl px-4 py-14 sm:px-8 lg:py-20">
            {heading && <Heading className="mb-8 font-display text-4xl sm:text-5xl">{heading}</Heading>}
            {children}
        </section>
    );
}

function Header() {
    const { store, shop, bag, customer } = usePage<ShopProps>().props;
    const ownLinks = [
        { label: customer ? 'Account' : 'Sign in', url: '/account' },
        { label: bag.count > 0 ? `Bag (${bag.count})` : 'Bag', url: '/bag' },
    ];

    return (
        <header>
            {shop.announcement && <p className="bg-contrast px-4 py-2 text-center text-xs text-surface">{shop.announcement}</p>}
            <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-10 gap-y-3 px-4 py-5 sm:px-8">
                <Link href="/" className="font-display text-3xl">
                    {store.logoUrl ? <img src={store.logoUrl} alt={store.name} className="h-12 w-auto" /> : store.name}
                </Link>
                <Menu label="Main" links={shop.menus.header} className="gap-x-8 lg:grow" />
                <SearchBox />
                <CurrencySelect />
                <Menu label="Your account and bag" links={ownLinks} className="gap-x-6" />
            </div>
        </header>
    );
}

function Footer() {
    const { store, shop } = usePage<ShopProps>().props;

    return (
        <footer className="bg-contrast text-surface [&_a]:outline-surface">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-12 sm:px-8">
                <div>
                    <p className="font-display text-3xl">{store.name}</p>
                    {shop.tagline && <p className="mt-1 text-sm">{shop.tagline}</p>}
                </div>
                <Menu label="Footer" links={shop.menus.footer} className="gap-x-8" />
                {shop.supportEmail && (
                    <a href={`mailto:${shop.supportEmail}`} className="text-sm underline">
                        {shop.supportEmail}
                    </a>
                )}
            </div>
        </footer>
    );
}

function Menu({ label, links, className }: { label: string; links: MenuLink[]; className: string }) {
    return links.length > 0 ? (
        <nav aria-label={label} className={`flex flex-wrap ${className}`}>
            {links.map((link) => (
                <ShopLink key={link.label + link.url} href={link.url} className="flex min-h-11 items-center text-sm hover:underline">
                    {link.label}
                </ShopLink>
            ))}
        </nav>
    ) : null;
}
