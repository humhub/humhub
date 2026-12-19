/**
 * The text colour readable on a colour picked at runtime.
 */

// `$min-contrast-ratio`'s default; a theme's own ratio does not reach the islands
const MIN_CONTRAST_RATIO = 4.5;

/**
 * White where white reaches 4.5:1 on the colour, else black, which then always does (WCAG 1.4.3). As
 * `ScssHelper::getColorContrast()`.
 *
 * @param {string|null} color `#rrggbb`, `#rgb` or `rgb()`/`rgba()`
 * @returns {string|null} `#FFFFFF` or `#000000`, `null` for anything else
 * @since 1.20
 */
export const colorContrast = (color) => {
    const value = String(color || '').trim();
    const hex = value.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
    const rgb = value.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)/);
    let channels;

    if (hex) {
        const digits = hex[1].length === 3 ? hex[1].replace(/(.)/g, '$1$1') : hex[1];
        channels = [0, 2, 4].map((index) => parseInt(digits.substr(index, 2), 16));
    } else if (rgb) {
        channels = [rgb[1], rgb[2], rgb[3]].map(Number);
    } else {
        return null;
    }

    // As `ScssHelper::getRelativeLuminance()`
    const luminance = [0.2126, 0.7152, 0.0722].reduce((sum, weight, index) => {
        const channel = channels[index] / 255;
        return sum + weight * (channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4));
    }, 0);

    return (1.05 / (luminance + 0.05)) >= MIN_CONTRAST_RATIO ? '#FFFFFF' : '#000000';
};
