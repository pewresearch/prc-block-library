/**
 * External Dependencies
 */
import clsx from 'clsx';

/**
 * WordPress Dependencies
 */
import {
	useBlockProps,
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis
	__experimentalGetBorderClassesAndStyles as getBorderClassesAndStyles,
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis
	__experimentalGetColorClassesAndStyles as getColorClassesAndStyles,
	RichText,
} from '@wordpress/block-editor';

export default function Save({ attributes }) {
	const {
		label,
		displayLabel,
		placeholder,
		required,
		disabled,
		value,
		metadata,
		className,
		allowMultiple,
	} = attributes;
	const { name } = metadata || {};
	const borderProps = getBorderClassesAndStyles(attributes);
	const colorProps = getColorClassesAndStyles(attributes);

	const isInlineLabel = className?.includes('is-style-inline-label');

	const inputColorClassnames = [];
	if (!isInlineLabel) {
		inputColorClassnames.push(colorProps.className);
		inputColorClassnames.push(borderProps.className);
	}

	const inputClassNames = clsx(
		'wp-block-prc-block-form-input-select__input',
		...inputColorClassnames
	);
	const inputStyles = {
		...(!isInlineLabel
			? { ...colorProps.style, ...borderProps.style }
			: {}),
	};

	const inputProps = {
		placeholder,
		value,
		name,
		type: 'text',
		role: 'combobox',
	};
	if (required) {
		inputProps.required = true;
	}
	if (disabled) {
		inputProps.disabled = true;
	}

	const blockColorClassnames = [];
	if (isInlineLabel) {
		blockColorClassnames.push(colorProps.className);
		blockColorClassnames.push(borderProps.className);
	}

	const blockProps = useBlockProps.save({
		className: clsx(
			'wp-block-prc-block-form-input-select',
			...blockColorClassnames
		),
		style: isInlineLabel
			? { ...colorProps.style, ...borderProps.style }
			: {},
	});

	const useLabel = true === displayLabel && label && label.length > 0;

	return (
		<div {...blockProps}>
			{useLabel && <RichText.Content tagName="label" value={label} />}
			<div className={inputClassNames} style={inputStyles}>
				{allowMultiple && (
					<div className="prc-block-form-input-select__tokens__placeholder"></div>
				)}
				<input {...inputProps} />
				<div className="prc-block-form-input-select__list__placeholder"></div>
			</div>
		</div>
	);
}
