import { router } from '@inertiajs/react';
import error from '../../sounds/notifications/error.wav';
import info from '../../sounds/notifications/info.wav';
import success from '../../sounds/notifications/success.wav';
import warning from '../../sounds/notifications/warning.wav';

export type NotificationType = 'success' | 'error' | 'warning' | 'info';
export type Notification = { id: number; type: NotificationType; message: string };

declare module '@inertiajs/core' {
    interface InertiaConfig {
        flashDataType: { notification?: Omit<Notification, 'id'> };
    }
}

const sounds: Record<NotificationType, string> = { success, error, warning, info };

let notifications: Notification[] = [];
let nextId = 1;
const listeners = new Set<() => void>();

function set(next: Notification[]) {
    notifications = next;
    listeners.forEach((listener) => listener());
}

export const current = () => notifications;

export function subscribe(listener: () => void) {
    listeners.add(listener);

    return () => void listeners.delete(listener);
}

export const dismiss = (id: number) => set(notifications.filter((notification) => notification.id !== id));

// Listens from the start, because a message can arrive with the first page before React has rendered.
router.on('flash', ({ detail: { flash } }) => {
    if (flash.notification) {
        set([...notifications, { ...flash.notification, id: nextId++ }]);
        playSound(flash.notification.type);
    }
});

function playSound(type: NotificationType) {
    // Browsers refuse sound until the user has interacted with the page.
    new Audio(sounds[type]).play().catch(() => {});
}
