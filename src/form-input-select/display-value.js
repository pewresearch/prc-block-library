/**
 * Text the closed combobox shows for a committed value. A value with no
 * matching option shows as it is, because some callers store the text itself.
 *
 * @param {Array<{label?: string, value?: string|number}>|undefined} options Select options.
 * @param {string|number|null|undefined}                             value   Committed value.
 * @return {string|number} Selected option label, the value, or an empty string.
 */
export function displayValue(options, value) {
	if (null === value || undefined === value || '' === value) {
		return '';
	}
	const selected = options?.find(
		(option) => String(option.value) === String(value)
	);
	return selected?.label || value;
}
