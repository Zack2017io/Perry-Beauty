import { useEffect, useState } from 'react';
import { Field } from '@/components/ui';

export type Media = { id: number; type: 'photo' | 'video'; url: string };

/** Photos and videos a customer sent. A photo opens in full when clicked. */
export function MediaList({ media, from }: { media: Media[]; from: string }) {
    return media.length > 0 ? (
        <ul className="flex flex-wrap gap-3">
            {media.map((item) => (
                <li key={item.id}>
                    {item.type === 'photo' ? (
                        <a href={item.url} target="_blank" rel="noopener" className="block">
                            <img src={item.url} alt={`Photo from ${from}, opens in full`} loading="lazy" className="size-28 rounded-md object-cover" />
                        </a>
                    ) : (
                        <video src={item.url} controls preload="metadata" aria-label={`Video from ${from}`} className="h-28 rounded-md" />
                    )}
                </li>
            ))}
        </ul>
    ) : null;
}

type MediaInputProps = { label: string; files: File[]; onChange: (files: File[]) => void; error?: string };

export function MediaInput({ label, files, onChange, error }: MediaInputProps) {
    return (
        <div className="space-y-3">
            <Field
                label={label}
                type="file"
                multiple
                accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
                onChange={(e) => onChange([...(e.target.files ?? [])])}
                hint="Optional. Up to 6 files: photos up to 10 MB, videos up to 20 MB."
                error={error}
            />
            <ul className="flex flex-wrap gap-3">
                {files.map((file) => (
                    <li key={file.name + file.size}>
                        <Preview file={file} />
                    </li>
                ))}
            </ul>
        </div>
    );
}

function Preview({ file }: { file: File }) {
    const [url, setUrl] = useState<string>();

    useEffect(() => {
        const next = URL.createObjectURL(file);
        setUrl(next);

        return () => URL.revokeObjectURL(next);
    }, [file]);

    return file.type.startsWith('video/') ? (
        <video src={url} muted aria-label={file.name} className="h-24 rounded-md" />
    ) : (
        <img src={url} alt={file.name} className="size-24 rounded-md object-cover" />
    );
}
