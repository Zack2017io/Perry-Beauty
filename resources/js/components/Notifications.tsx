import { useSyncExternalStore } from 'react';
import { current, dismiss, subscribe, type NotificationType } from '@/lib/notifications';

const styles: Record<NotificationType, { card: string; badge: string; icon: string }> = {
    success: { card: 'bg-green-100 text-green-950', badge: 'bg-green-800', icon: '✓' },
    error: { card: 'bg-red-100 text-red-950', badge: 'bg-red-800', icon: '✕' },
    warning: { card: 'bg-amber-100 text-amber-950', badge: 'bg-amber-800', icon: '!' },
    info: { card: 'bg-sky-100 text-sky-950', badge: 'bg-sky-800', icon: 'i' },
};

export default function Notifications() {
    const notifications = useSyncExternalStore(subscribe, current);

    return (
        <div aria-live="polite" className="pointer-events-none fixed top-4 right-4 left-4 z-50 flex flex-col items-end gap-3">
            {notifications.map(({ id, type, message }) => (
                <div
                    key={id}
                    role={type === 'error' ? 'alert' : undefined}
                    onAnimationEnd={() => dismiss(id)}
                    className={`notification pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg p-4 text-sm shadow-lg ${styles[type].card}`}
                >
                    <span aria-hidden className={`grid size-6 shrink-0 place-items-center rounded-full text-xs font-bold text-white ${styles[type].badge}`}>
                        {styles[type].icon}
                    </span>
                    <p className="grow self-center">
                        <span className="sr-only">{type}: </span>
                        {message}
                    </p>
                    <button
                        type="button"
                        aria-label="Dismiss"
                        onClick={() => dismiss(id)}
                        className="-m-2 grid size-10 shrink-0 cursor-pointer place-items-center text-lg outline-current"
                    >
                        ×
                    </button>
                </div>
            ))}
        </div>
    );
}
