import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

import { useAuthor } from '../utils/hooks';

const TAGS = [ 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ];

export default function Edit( { attributes, setAttributes, context } ) {
	const { tagName, isLink } = attributes;
	const { author, isPreview } = useAuthor( context );
	const blockProps = useBlockProps();
	const TagName = TAGS.includes( tagName ) ? tagName : 'h3';

	if ( isPreview && ! author?.name ) {
		return null;
	}

	const name = author?.name
		? decodeEntities( author.name )
		: __( 'Author Name', 'next-author-loop-block' );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'next-author-loop-block' ) }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'HTML element', 'next-author-loop-block' ) }
						value={ TagName }
						options={ TAGS.map( ( tag ) => ( {
							label: `<${ tag }>`,
							value: tag,
						} ) ) }
						onChange={ ( value ) =>
							setAttributes( { tagName: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Link to the author’s posts',
							'next-author-loop-block'
						) }
						checked={ isLink }
						onChange={ ( value ) =>
							setAttributes( { isLink: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<TagName { ...blockProps }>
				{ isLink && author?.link ? (
					<a
						href={ author.link }
						onClick={ ( event ) => event.preventDefault() }
					>
						{ name }
					</a>
				) : (
					name
				) }
			</TagName>
		</>
	);
}
