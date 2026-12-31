import { useBlockProps } from '@wordpress/block-editor';
import { Disabled } from '@wordpress/components';
import { createElement, RawHTML } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { useAuthor } from '../utils/hooks';

export default function Edit( { context } ) {
	const { author, isPreview } = useAuthor( context );
	const blockProps = useBlockProps();

	if ( isPreview && ! author?.description ) {
		return null;
	}

	return (
		<div { ...blockProps }>
			{ author?.description ? (
				<Disabled>
					<RawHTML>{ author.description }</RawHTML>
				</Disabled>
			) : (
				<p>
					{ __(
						'This author has no biographical info.',
						'next-author-loop-block'
					) }
				</p>
			) }
		</div>
	);
}
