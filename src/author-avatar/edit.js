import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	PanelBody,
	RangeControl,
	ToggleControl,
} from '@wordpress/components';
import { createElement, Fragment, RawHTML } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { useAuthor } from '../utils/hooks';

export default function Edit( { attributes, setAttributes, context } ) {
	const { size, isLink } = attributes;
	const safeSize = Math.max( 24, Math.min( 512, size ) );
	const { author, isPreview } = useAuthor( context );
	const blockProps = useBlockProps();

	// While another size loads, a known one stands in for it.
	const avatars = author?.avatars ?? {};
	const html = avatars[ safeSize ] ?? Object.values( avatars )[ 0 ] ?? '';

	if ( isPreview && ! html ) {
		return null;
	}

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'next-author-loop-block' ) }>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Size (px)', 'next-author-loop-block' ) }
						value={ safeSize }
						min={ 24 }
						max={ 512 }
						onChange={ ( value ) =>
							setAttributes( { size: value } )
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
			<div { ...blockProps }>
				{ html ? (
					<Disabled>
						<RawHTML>{ html }</RawHTML>
					</Disabled>
				) : (
					<span style={ { lineHeight: 1.5 } }>
						{ __( 'No avatar', 'next-author-loop-block' ) }
					</span>
				) }
			</div>
		</>
	);
}
