import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { ShopProps } from '@/components/shop/types';
import ShopLayout, { ShopSection } from '@/layouts/ShopLayout';

const links = [
    { label: 'Your details', href: '/account' },
    { label: 'Orders', href: '/account/orders' },
];

export default function AccountLayout({ title, children }: { title: string; children: ReactNode }) {
    const { url, props } = usePage<ShopProps>();
    const shown = [
        ...links,
        ...(props.hasRewards ? [{ label: 'Rewards', href: '/account/rewards' }] : []),
        ...(props.hasAmbassadors ? [{ label: 'Ambassador', href: '/account/ambassador' }] : []),
        ...(props.membership ? [{ label: props.membership.name, href: '/account/group' }] : []),
        ...(props.membership?.isMember ? [{ label: 'Order form', href: '/account/order-form' }] : []),
    ];

    return (
        <ShopLayout title={title}>
            <ShopSection heading={title} level="h1">
                <nav aria-label="Account" className="mb-10 flex flex-wrap gap-x-8 border-b border-primary/20 text-sm">
                    {shown.map(({ label, href }) => (
                        <Link
                            key={href}
                            href={href}
                            aria-current={url.split('?')[0] === href ? 'page' : undefined}
                            className="flex min-h-11 items-center border-b-2 border-transparent hover:underline aria-[current=page]:border-primary"
                        >
                            {label}
                        </Link>
                    ))}
                    <Link href="/account/logout" method="post" as="button" className="min-h-11 cursor-pointer hover:underline">
                        Sign out
                    </Link>
                </nav>
                {children}
            </ShopSection>
        </ShopLayout>
    );
}

/** The narrow frame for signing in, registering and choosing a password. */
export function SignInLayout({ title, status, children }: { title: string; status?: string | null; children: ReactNode }) {
    return (
        <ShopLayout title={title}>
            <ShopSection heading={title} level="h1">
                <div className="max-w-md space-y-6">
                    {status && (
                        <p role="status" className="rounded-md bg-green-100 p-4 text-sm text-green-950">
                            {status}
                        </p>
                    )}
                    {children}
                </div>
            </ShopSection>
        </ShopLayout>
    );
}
