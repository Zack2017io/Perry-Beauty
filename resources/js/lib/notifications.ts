import { router } from '@inertiajs/react';

export type NotificationType = 'success' | 'error' | 'warning' | 'info';
export type Notification = { id: number; type: NotificationType; message: string };

declare module '@inertiajs/core' {
    interface InertiaConfig {
        flashDataType: { notification?: Omit<Notification, 'id'> };
    }
}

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

const tones: Record<NotificationType, [number, number]> = {
    success: [660, 880],
    info: [660, 660],
    warning: [520, 440],
    error: [330, 220],
};

let audio: AudioContext | undefined;

/** Two quiet notes, about a quarter of a second in total. */
function playSound(type: NotificationType) {
    // Browsers block sound until the user has interacted with the page.
    if (!navigator.userActivation?.hasBeenActive) {
        return;
    }

    audio ??= new AudioContext();
    const context = audio;
    void context.resume();

    tones[type].forEach((frequency, index) => {
        const start = context.currentTime + index * 0.11;
        const oscillator = context.createOscillator();
        const volume = context.createGain();
        oscillator.frequency.value = frequency;
        volume.gain.setValueAtTime(0.08, start);
        volume.gain.exponentialRampToValueAtTime(0.0001, start + 0.14);
        oscillator.connect(volume).connect(context.destination);
        oscillator.start(start);
        oscillator.stop(start + 0.14);
    });
}
