import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';

import { useAuthor } from '../utils/hooks';

export default function Edit( { attributes, setAttributes, context } ) {
	const { text = '' } = attributes;
	const { author, isPreview } = useAuthor( context );
	const blockProps = useBlockProps();
	const defaultText = __( 'View posts', 'next-author-loop-block' );
	const linkText = text.trim() || defaultText;

	if ( isPreview && ! author?.link ) {
		return null;
	}

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'next-author-loop-block' ) }>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Link text', 'next-author-loop-block' ) }
						value={ text }
						placeholder={ defaultText }
						onChange={ ( value ) =>
							setAttributes( { text: value || undefined } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ author?.link ? (
					<a
						href={ author.link }
						aria-label={ sprintf(
							/* translators: 1: Author name, 2: Link text. */
							__( '%2$s by %1$s', 'next-author-loop-block' ),
							decodeEntities( author.name ),
							linkText
						) }
						onClick={ ( event ) => event.preventDefault() }
					>
						{ linkText }
					</a>
				) : (
					__(
						'This author has no published posts.',
						'next-author-loop-block'
					)
				) }
			</div>
		</>
	);
}
