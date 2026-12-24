/**
 * External Dependencies
 */
import { IconPicker } from '@prc/components';

/**
 * WordPress Dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { decodeEntities } from '@wordpress/html-entities';
import { InspectorControls } from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';

export const MAX_PATHS = 6;

const ACCENT_OPTIONS = [
	{ label: __('Blue', 'prc-block-library'), value: 'blue' },
	{ label: __('Gold', 'prc-block-library'), value: 'gold' },
	{ label: __('Red', 'prc-block-library'), value: 'coral' },
	{ label: __('Green', 'prc-block-library'), value: 'green' },
];

const COLUMN_OPTIONS = ['1', '2', '3'].map((value) => ({
	label: value,
	value,
}));

export default function Controls({
	attributes,
	setAttributes,
	paths,
	updatePath,
	removePath,
	addPath,
}) {
	const { columns, textAlign, compact, showNumbers, showIcons, showLinks } =
		attributes;

	return (
		<InspectorControls>
			<PanelBody title={__('Layout', 'prc-block-library')} initialOpen>
				<SelectControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={__('Columns', 'prc-block-library')}
					value={String(columns)}
					options={COLUMN_OPTIONS}
					onChange={(value) =>
						setAttributes({ columns: Number(value) })
					}
				/>
				<SelectControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={__('Text alignment', 'prc-block-library')}
					value={textAlign}
					options={[
						{
							label: __('Left', 'prc-block-library'),
							value: 'left',
						},
						{
							label: __('Center', 'prc-block-library'),
							value: 'center',
						},
					]}
					onChange={(value) => setAttributes({ textAlign: value })}
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					label={__('Compact layout', 'prc-block-library')}
					help={__(
						'Tighter spacing and shorter cards, for routing inside a page.',
						'prc-block-library'
					)}
					checked={compact}
					onChange={(value) => setAttributes({ compact: value })}
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					label={__('Show path numbers', 'prc-block-library')}
					checked={showNumbers}
					onChange={(value) => setAttributes({ showNumbers: value })}
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					label={__('Show icons', 'prc-block-library')}
					checked={showIcons}
					onChange={(value) => setAttributes({ showIcons: value })}
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					label={__('Show action links', 'prc-block-library')}
					help={__(
						'Hides the action row. Cards with a destination stay clickable.',
						'prc-block-library'
					)}
					checked={showLinks}
					onChange={(value) => setAttributes({ showLinks: value })}
				/>
			</PanelBody>
			{paths.map((path, index) => (
				<PanelBody
					// eslint-disable-next-line react/no-array-index-key -- paths have no stable id.
					key={`path-${index}`}
					title={
						decodeEntities(path.title || '') ||
						sprintf(
							/* translators: %d: position of the path in the block. */
							__('Path %d', 'prc-block-library'),
							index + 1
						)
					}
					initialOpen={false}
				>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={__('Destination URL', 'prc-block-library')}
						type="url"
						value={path.url || ''}
						onChange={(value) => updatePath(index, { url: value })}
					/>
					<IconPicker
						library={path.iconLibrary || 'prc'}
						icon={path.icon}
						showPosition={false}
						onChange={(next) => {
							const update = {};
							if ('library' in next) {
								update.iconLibrary = next.library;
							}
							if ('icon' in next) {
								update.icon = next.icon;
							}
							updatePath(index, update);
						}}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={__('Accent', 'prc-block-library')}
						value={path.accent || 'blue'}
						options={ACCENT_OPTIONS}
						onChange={(value) =>
							updatePath(index, { accent: value })
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={__('Open in a new tab', 'prc-block-library')}
						checked={Boolean(path.newTab)}
						onChange={(value) =>
							updatePath(index, { newTab: value })
						}
					/>
					{paths.length > 1 && (
						<Button
							__next40pxDefaultSize
							variant="tertiary"
							isDestructive
							onClick={() => removePath(index)}
						>
							{__('Remove path', 'prc-block-library')}
						</Button>
					)}
				</PanelBody>
			))}
			{paths.length < MAX_PATHS && (
				<PanelBody
					title={__('Add an audience', 'prc-block-library')}
					initialOpen
				>
					<Button
						__next40pxDefaultSize
						variant="secondary"
						onClick={addPath}
					>
						{__('Add audience path', 'prc-block-library')}
					</Button>
				</PanelBody>
			)}
		</InspectorControls>
	);
}
