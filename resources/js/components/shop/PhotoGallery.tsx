import { useRef, useState } from 'react';
import type { Photo } from './types';

/** Give it a new key when the photos change, so it starts again at the first one. */
export default function PhotoGallery({ photos }: { photos: Photo[] }) {
    const [current, setCurrent] = useState(photos[0]);
    const zoom = useRef<HTMLDialogElement>(null);

    return (
        <div>
            <button type="button" aria-label="Enlarge photo" onClick={() => zoom.current?.showModal()} className="block w-full cursor-zoom-in">
                <img src={current.url} alt={current.alt} className="aspect-[4/5] w-full rounded-md bg-surface object-cover" />
            </button>
            {photos.length > 1 && (
                <ul className="mt-4 flex flex-wrap gap-3">
                    {photos.map((photo) => (
                        <li key={photo.id}>
                            <button type="button" aria-label={`Show photo: ${photo.alt}`} aria-pressed={photo === current} onClick={() => setCurrent(photo)} className="block rounded-md border-2 border-transparent aria-pressed:border-accent">
                                <img src={photo.url} alt="" className="size-16 rounded object-cover" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            <dialog ref={zoom} aria-label={current.alt} onClick={() => zoom.current?.close()} className="m-auto max-h-none max-w-none bg-transparent backdrop:bg-contrast/90">
                <button type="button" autoFocus className="block cursor-zoom-out">
                    <span className="sr-only">Close</span>
                    <img src={current.url} alt={current.alt} className="max-h-[95vh] max-w-[95vw] object-contain" />
                </button>
            </dialog>
        </div>
    );
}
