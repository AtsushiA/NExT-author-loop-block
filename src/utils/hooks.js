import { store as blockEditorStore } from '@wordpress/block-editor';
import { useSelect } from '@wordpress/data';
import { useEffect, useState } from '@wordpress/element';

import { STORE_NAME } from './store';

/**
 * Whether the current user may filter authors by role.
 */
export const canListUsers = !! window.nextAuthorLoop?.canListUsers;

/**
 * Delays a value until it stops changing.
 *
 * @param {*}      value Primitive value.
 * @param {number} delay Delay in milliseconds.
 * @return {*} Delayed value.
 */
export function useDebouncedValue( value, delay = 300 ) {
	const [ debounced, setDebounced ] = useState( value );

	useEffect( () => {
		const timer = setTimeout( () => setDebounced( value ), delay );
		return () => clearTimeout( timer );
	}, [ value, delay ] );

	return debounced;
}

/**
 * Returns the author the block belongs to.
 *
 * @param {Object} context Block context.
 * @return {{author: Object|undefined, isPreview: boolean}} Author data, and whether the block is a non-editable copy.
 */
export function useAuthor( context ) {
	const authorId = context[ 'next/authorId' ];

	return useSelect(
		( select ) => {
			const settings = select( blockEditorStore ).getSettings();
			return {
				author: authorId
					? select( STORE_NAME ).getAuthor( authorId )
					: undefined,
				isPreview: !! (
					settings.isPreviewMode ?? settings.__unstableIsPreviewMode
				),
			};
		},
		[ authorId ]
	);
}
