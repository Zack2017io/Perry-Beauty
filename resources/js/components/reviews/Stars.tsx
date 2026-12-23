/** A rating as stars, read out as a number. */
export default function Stars({ rating }: { rating: number }) {
    return (
        <span>
            <span aria-hidden className="relative inline-block tracking-widest whitespace-nowrap text-primary/25">
                ★★★★★
                <span className="absolute inset-y-0 left-0 overflow-hidden text-primary" style={{ width: `${(rating / 5) * 100}%` }}>
                    ★★★★★
                </span>
            </span>
            <span className="sr-only">{rating} out of 5 stars</span>
        </span>
    );
}
