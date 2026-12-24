/**
 * Picks the value to save for a numeric setting that the parser reads back from
 * markup. Such values arrive as strings, so valid strings pass through unchanged.
 *
 * @param {number|string|undefined} value    Attribute value.
 * @param {number}                  fallback Block default.
 * @return {number|string} The value, or the fallback when empty or not a number.
 */
export default function resolveNumericAttribute(value, fallback) {
	if (value === '' || value === undefined || value === null) {
		return fallback;
	}
	if (typeof value === 'string' && value.trim() === '') {
		return fallback;
	}
	return Number.isFinite(Number(value)) ? value : fallback;
}
