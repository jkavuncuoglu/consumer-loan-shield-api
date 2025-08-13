// resources/js/utils/strings.ts
export const capitalize = (str: string): string =>
    str.length ? str.charAt(0).toUpperCase() + str.slice(1) : '';

export const titleCase = (str: string): string =>
    str
        .toLowerCase()
        .split(' ')
        .map(capitalize)
        .join(' ');
