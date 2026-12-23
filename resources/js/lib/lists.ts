/** Copies of a list with one change, for form state. */
export const replaceAt = <T>(list: T[], index: number, change: Partial<T>) => list.map((item, i) => (i === index ? { ...item, ...change } : item));

export const removeAt = <T>(list: T[], index: number) => list.filter((_, i) => i !== index);

export const moveUp = <T>(list: T[], index: number) => [...list.slice(0, index - 1), list[index], list[index - 1], ...list.slice(index + 1)];
