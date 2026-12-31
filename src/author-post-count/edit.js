import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { Button, PanelBody, TextControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import { useAuthor } from '../utils/hooks';

const getDefaultText = ( count, formatted ) =>
	sprintf(
		/* translators: %s: Number of posts. */
		_n( '%s post', '%s posts', count, 'next-author-loop-block' ),
		formatted
	);

export default function Edit( { attributes, setAttributes, context } ) {
	const { prefix = '', suffix } = attributes;
	const { author, isPreview } = useAuthor( context );
	const blockProps = useBlockProps();

	if ( isPreview && ! author ) {
		return null;
	}

	const count = author?.postCount ?? 0;
	const formatted = author?.postCountFormatted ?? '0';
	const text =
		suffix === undefined
			? getDefaultText( count, formatted )
			: formatted + suffix;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'next-author-loop-block' ) }>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __(
							'Text before the number',
							'next-author-loop-block'
						) }
						value={ prefix }
						onChange={ ( value ) =>
							setAttributes( { prefix: value || undefined } )
						}
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __(
							'Text after the number',
							'next-author-loop-block'
						) }
						value={ suffix ?? '' }
						placeholder={
							suffix === undefined
								? getDefaultText( count, '' ).trim()
								: undefined
						}
						onChange={ ( value ) =>
							setAttributes( { suffix: value } )
						}
					/>
					{ suffix === undefined ? (
						<Button
							variant="secondary"
							onClick={ () => setAttributes( { suffix: '' } ) }
						>
							{ __(
								'Show the number only',
								'next-author-loop-block'
							) }
						</Button>
					) : (
						<Button
							variant="secondary"
							onClick={ () =>
								setAttributes( { suffix: undefined } )
							}
						>
							{ __(
								'Reset to default',
								'next-author-loop-block'
							) }
						</Button>
					) }
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>{ prefix + text }</div>
		</>
	);
}
