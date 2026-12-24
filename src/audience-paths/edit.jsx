/**
 * External Dependencies
 */
import { Icon } from '@prc/icons';

/**
 * WordPress Dependencies
 */
import { __ } from '@wordpress/i18n';
import { RichText, useBlockProps } from '@wordpress/block-editor';

/**
 * Internal Dependencies
 */
import Controls, { MAX_PATHS } from './controls';

const ACCENTS = ['blue', 'gold', 'coral', 'green'];

/**
 * Editor view of the Audience Paths block. Every visible string is editable in place.
 *
 * @param {Object}   props               Block edit props.
 * @param {Object}   props.attributes    Block attributes.
 * @param {Function} props.setAttributes Attribute setter.
 * @return {Element} The block editor markup.
 */
export default function Edit({ attributes, setAttributes }) {
	const {
		eyebrow,
		title,
		description,
		columns,
		textAlign,
		compact,
		showNumbers,
		showIcons,
		showLinks,
	} = attributes;
	const paths = (attributes.paths || []).slice(0, MAX_PATHS);

	const classes = [
		`prc-audience-paths--columns-${columns}`,
		`prc-audience-paths--align-${textAlign}`,
		compact && 'prc-audience-paths--compact',
		!showNumbers && 'prc-audience-paths--no-numbers',
		!showIcons && 'prc-audience-paths--no-icons',
		!showLinks && 'prc-audience-paths--no-links',
	]
		.filter(Boolean)
		.join(' ');
	const blockProps = useBlockProps({ className: classes });

	const updatePath = (index, changes) =>
		setAttributes({
			paths: paths.map((path, pathIndex) =>
				pathIndex === index ? { ...path, ...changes } : path
			),
		});
	const removePath = (index) =>
		setAttributes({
			paths: paths.filter((path, pathIndex) => pathIndex !== index),
		});
	const addPath = () =>
		setAttributes({
			paths: [
				...paths,
				{
					title: __('New audience', 'prc-block-library'),
					description: __(
						'Explain what this reader will find on the next page.',
						'prc-block-library'
					),
					url: '',
					cta: __('Open this path', 'prc-block-library'),
					iconLibrary: 'prc',
					icon: 'signs-post',
					accent: ACCENTS[paths.length % ACCENTS.length],
					newTab: false,
				},
			],
		});

	return (
		<>
			<Controls
				{...{
					attributes,
					setAttributes,
					paths,
					updatePath,
					removePath,
					addPath,
				}}
			/>
			<section {...blockProps}>
				<header className="prc-audience-paths__header">
					<RichText
						tagName="p"
						className="prc-audience-paths__eyebrow"
						value={eyebrow}
						onChange={(value) => setAttributes({ eyebrow: value })}
						allowedFormats={[]}
						placeholder={__(
							'Choose a starting point…',
							'prc-block-library'
						)}
					/>
					<RichText
						tagName="h2"
						className="prc-audience-paths__title"
						value={title}
						onChange={(value) => setAttributes({ title: value })}
						allowedFormats={[]}
						placeholder={__(
							'Where do you want to begin?',
							'prc-block-library'
						)}
					/>
					<RichText
						tagName="p"
						className="prc-audience-paths__description"
						value={description}
						onChange={(value) =>
							setAttributes({ description: value })
						}
						allowedFormats={[]}
						placeholder={__(
							'Explain how these paths differ…',
							'prc-block-library'
						)}
					/>
				</header>
				<div className="prc-audience-paths__grid" role="list">
					{paths.map((path, index) => (
						<div
							// eslint-disable-next-line react/no-array-index-key -- paths have no stable id.
							key={`path-${index}`}
							className="prc-audience-paths__item"
							role="listitem"
						>
							<div
								className={`prc-audience-paths__card prc-audience-paths__card--${
									path.accent || 'blue'
								}`}
							>
								<span
									className="prc-audience-paths__number"
									aria-hidden="true"
								>
									{String(index + 1).padStart(2, '0')}
								</span>
								{showIcons && path.icon && (
									<span
										className="prc-audience-paths__icon"
										aria-hidden="true"
									>
										<Icon
											library={path.iconLibrary || 'prc'}
											icon={path.icon}
											size={1.25}
										/>
									</span>
								)}
								<div className="prc-audience-paths__card-copy">
									<RichText
										tagName="h3"
										className="prc-audience-paths__card-title"
										value={path.title || ''}
										onChange={(value) =>
											updatePath(index, { title: value })
										}
										allowedFormats={[]}
										placeholder={__(
											'Audience name…',
											'prc-block-library'
										)}
									/>
									<RichText
										tagName="p"
										className="prc-audience-paths__card-description"
										value={path.description || ''}
										onChange={(value) =>
											updatePath(index, {
												description: value,
											})
										}
										allowedFormats={[]}
										placeholder={__(
											'What will this reader find?',
											'prc-block-library'
										)}
									/>
								</div>
								{showLinks && (
									<span className="prc-audience-paths__cta">
										<RichText
											tagName="span"
											className="prc-audience-paths__cta-label"
											value={path.cta || ''}
											onChange={(value) =>
												updatePath(index, {
													cta: value,
												})
											}
											allowedFormats={[]}
											placeholder={__(
												'Open this path…',
												'prc-block-library'
											)}
										/>
										<span
											className="prc-audience-paths__cta-icon"
											aria-hidden="true"
										>
											<Icon
												library="prc"
												icon="arrow-up-right-from-square"
											/>
										</span>
									</span>
								)}
								<code className="prc-audience-paths__route">
									{path.url ||
										__(
											'Add a destination URL',
											'prc-block-library'
										)}
								</code>
							</div>
						</div>
					))}
				</div>
			</section>
		</>
	);
}
