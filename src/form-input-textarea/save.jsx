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
	__experimentalGetColorClassesAndStyles as getColorClassesAndStyles,
	getTypographyClassesAndStyles,
	RichText,
} from '@wordpress/block-editor';

/**
 * Internal Dependencies
 */
import blockMetadata from './block.json';
import resolveNumericAttribute from '../_shared/resolve-numeric-attribute';

export default function Save({ attributes }) {
	const {
		label,
		displayLabel,
		placeholder,
		required,
		value,
		metadata,
		maxLength,
		minLength,
		rows,
		cols,
		wrap,
		className,
	} = attributes;
	const { name } = metadata || {};
	const borderProps = getBorderClassesAndStyles(attributes);
	const colorProps = getColorClassesAndStyles(attributes);
	const typographyProps = getTypographyClassesAndStyles(attributes);

	const isInlineLabel = className?.includes('is-style-inline-label');

	const textareaProps = {
		placeholder,
		value,
		name,
		maxLength: resolveNumericAttribute(
			maxLength,
			blockMetadata.attributes.maxLength.default
		),
		minLength: resolveNumericAttribute(
			minLength,
			blockMetadata.attributes.minLength.default
		),
		rows: resolveNumericAttribute(
			rows,
			blockMetadata.attributes.rows.default
		),
		cols: resolveNumericAttribute(
			cols,
			blockMetadata.attributes.cols.default
		),
		wrap,
		required,
		className: clsx(colorProps.className, {
			[borderProps.className]: !isInlineLabel,
		}),
		style: {
			...colorProps.style,
			...(!isInlineLabel ? borderProps.style : {}),
		},
	};
	const useLabel = true === displayLabel && label && label.length > 0;

	const blockProps = useBlockProps.save({
		className: clsx(
			'wp-block-prc-block-form-input-textarea',
			typographyProps.className,
			{
				[borderProps.className]: isInlineLabel,
			}
		),
		style: { ...typographyProps.style },
	});

	return (
		<div {...blockProps}>
			{useLabel && <RichText.Content tagName="label" value={label} />}
			<textarea {...textareaProps} />
		</div>
	);
}
