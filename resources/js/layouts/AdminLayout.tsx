import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { SharedProps } from '@/types';

const sections = [
    { label: 'Orders', href: '/admin/orders', permission: 'sales::orders::view' },
    { label: 'Customers', href: '/admin/customers', permission: 'customers::customers::view' },
    { label: 'Reviews', href: '/admin/reviews', permission: 'reviews::reviews::moderate' },
    { label: 'Support', href: '/admin/tickets', permission: 'support::tickets::view' },
    { label: 'Products', href: '/admin/products', permission: 'catalog::products::view' },
    { label: 'Collections', href: '/admin/collections', permission: 'catalog::collections::manage' },
    { label: 'Stock', href: '/admin/stock', permission: 'inventory::stock::view' },
    { label: 'Discounts', href: '/admin/discounts', permission: 'sales::discounts::manage' },
    { label: 'Gift cards', href: '/admin/gift-cards', permission: 'sales::gift-cards::manage' },
    { label: 'Loyalty', href: '/admin/loyalty', permission: 'loyalty::program::manage' },
    { label: 'Ambassadors', href: '/admin/ambassadors', permission: 'ambassadors::ambassadors::manage' },
    { label: 'Customer groups', href: '/admin/groups', permission: 'groups::groups::manage' },
    { label: 'Group members', href: '/admin/group-members', permission: 'groups::members::manage' },
    { label: 'Shipping', href: '/admin/shipping', permission: 'sales::shipping::manage' },
    { label: 'Payments', href: '/admin/payments', permission: 'payments::settings::manage' },
    { label: 'Shop content', href: '/admin/content', permission: 'storefront::content::manage' },
    { label: 'Messages', href: '/admin/messages', permission: 'core::messages::manage' },
    { label: 'Users', href: '/admin/users', permission: 'core::users::view' },
    { label: 'Roles', href: '/admin/roles', permission: 'core::roles::manage' },
    { label: 'Audit log', href: '/admin/audit-log', permission: 'core::audit::view' },
    { label: 'Settings', href: '/admin/settings', permission: 'core::settings::manage' },
];

export default function AdminLayout({ title, action, children }: { title: string; action?: ReactNode; children: ReactNode }) {
    const { url, props } = usePage<SharedProps>();
    const { store, auth } = props;
    const links = [
        { label: 'Home', href: '/admin' },
        ...sections.filter((section) => auth?.permissions.includes(section.permission)),
        { label: 'My security', href: '/admin/security' },
    ];
    const isCurrent = (href: string) => (href === '/admin' ? url === href : url.startsWith(href));

    return (
        <div className="min-h-screen lg:grid lg:grid-cols-[15rem_1fr]">
            <Head title={`${title} · ${store.name}`} />
            <aside className="bg-contrast p-4 text-surface lg:p-6">
                <p className="font-display text-2xl">{store.name}</p>
                <nav aria-label="Admin" className="mt-4 flex flex-wrap gap-1 lg:mt-8 lg:flex-col">
                    {links.map((link) => (
                        <Link
                            key={link.href}
                            href={link.href}
                            aria-current={isCurrent(link.href) ? 'page' : undefined}
                            className="flex min-h-11 items-center rounded-md px-3 text-sm outline-surface hover:bg-surface/10 aria-[current=page]:bg-surface/15"
                        >
                            {link.label}
                        </Link>
                    ))}
                </nav>
                <div className="mt-4 text-sm lg:mt-8">
                    <p className="px-3">{auth?.name}</p>
                    <Link
                        href="/admin/logout"
                        method="post"
                        as="button"
                        className="flex min-h-11 cursor-pointer items-center rounded-md px-3 underline outline-surface"
                    >
                        Sign out
                    </Link>
                </div>
            </aside>
            <main className="p-4 sm:p-8">
                <div className="mx-auto max-w-5xl">
                    <div className="mb-6 flex flex-wrap items-center gap-x-6 gap-y-3">
                        <h1 className="text-2xl font-semibold">{title}</h1>
                        {action}
                    </div>
                    {children}
                </div>
            </main>
        </div>
    );
}
