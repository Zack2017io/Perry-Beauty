import { FormError } from '@/components/ui';

type Props = { label: string; name: string; value: number | null; onChange: (rating: number) => void; error?: string };

export default function StarInput({ label, name, value, onChange, error }: Props) {
    return (
        <fieldset>
            <legend className="text-sm font-medium">{label}</legend>
            <div className="flex">
                {[1, 2, 3, 4, 5].map((rating) => (
                    <label
                        key={rating}
                        className={`grid size-11 cursor-pointer place-items-center rounded text-3xl has-focus-visible:outline-2 ${rating <= (value ?? 0) ? 'text-primary' : 'text-primary/25 hover:text-primary/60'}`}
                    >
                        <input type="radio" name={name} checked={value === rating} onChange={() => onChange(rating)} className="sr-only" />
                        <span aria-hidden>★</span>
                        <span className="sr-only">
                            {rating} {rating === 1 ? 'star' : 'stars'}
                        </span>
                    </label>
                ))}
            </div>
            <FormError>{error}</FormError>
        </fieldset>
    );
}
