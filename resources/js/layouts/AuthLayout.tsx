import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { SharedProps } from '@/types';

export default function AuthLayout({ title, status, children }: { title: string; status?: string | null; children: ReactNode }) {
    const { store } = usePage<SharedProps>().props;

    return (
        <main className="flex min-h-screen flex-col items-center justify-center p-4">
            <Head title={`${title} · ${store.name}`} />
            {store.logoUrl ? (
                <img src={store.logoUrl} alt={store.name} className="mb-8 max-h-16" />
            ) : (
                <p className="mb-8 font-display text-4xl">{store.name}</p>
            )}
            <div className="w-full max-w-md rounded-lg bg-surface p-6 sm:p-8">
                <h1 className="mb-6 text-xl font-semibold">{title}</h1>
                {status && (
                    <p role="status" className="mb-6 rounded-md bg-green-100 p-4 text-sm text-green-950">
                        {status}
                    </p>
                )}
                {children}
            </div>
        </main>
    );
}
