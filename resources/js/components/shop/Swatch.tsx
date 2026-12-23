import type { Value } from './types';

/** A round sample of a shade. The name beside it, or its label, says which one it is. */
export default function Swatch({ value, className = 'size-5' }: { value: Value; className?: string }) {
    return <span aria-hidden className={`inline-block shrink-0 rounded-full border border-primary/30 ${className}`} style={{ backgroundColor: value.swatch ?? undefined }} />;
}
