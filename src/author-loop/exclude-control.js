import { FormTokenField } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { createElement, useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

import { canListUsers, useDebouncedValue } from '../utils/hooks';
import { getAuthorsPath, STORE_NAME } from '../utils/store';

const getId = ( token ) =>
	Number( /(?:^|\()ID: (\d+)\)?$/.exec( token )?.[ 1 ] ?? 0 );

export default function ExcludeControl( { attributes, setAttributes } ) {
	const { roles, includeWithoutPosts, excludeUsers } = attributes;
	const [ input, setInput ] = useState( '' );
	const search = useDebouncedValue( input.trim() );

	const withoutPosts =
		canListUsers && includeWithoutPosts && roles.length > 0
			? { roles, includeWithoutPosts }
			: null;
	const getPaths = ( args ) =>
		[
			getAuthorsPath( args ),
			withoutPosts && getAuthorsPath( { ...args, ...withoutPosts } ),
		].filter( Boolean );

	const searchPaths = getPaths( { orderBy: 'name', order: 'asc', search } );
	const savedPaths = excludeUsers.length
		? getPaths( { orderBy: 'id', order: 'asc', include: excludeUsers } )
		: [];
	const pathsKey = JSON.stringify( [ searchPaths, savedPaths ] );
	const savedKey = excludeUsers.join();

	// Joined to a string, so that the result only changes with its content.
	const tokensJson = useSelect(
		( select ) => {
			const { getAuthorsQuery, getAuthor } = select( STORE_NAME );
			const [ forSearch, forSaved ] = JSON.parse( pathsKey );
			const getToken = ( id ) => {
				const author = getAuthor( id );
				return author
					? `${ decodeEntities( author.name ) } (ID: ${ id })`
					: `ID: ${ id }`;
			};

			forSaved.forEach( ( path ) => getAuthorsQuery( path ) );
			const found = forSearch.flatMap(
				( path ) => getAuthorsQuery( path )?.ids ?? []
			);

			return JSON.stringify( {
				suggestions: [ ...new Set( found ) ].map( getToken ),
				value: savedKey
					? savedKey.split( ',' ).map( ( id ) => getToken( id ) )
					: [],
			} );
		},
		[ pathsKey, savedKey ]
	);
	const { suggestions, value } = JSON.parse( tokensJson );

	return (
		<FormTokenField
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			__experimentalExpandOnFocus
			help=""
			label={ __( 'Users to hide', 'next-author-loop-block' ) }
			value={ value }
			suggestions={ suggestions }
			maxSuggestions={ 50 }
			onInputChange={ setInput }
			__experimentalValidateInput={ ( token ) =>
				suggestions.includes( token )
			}
			onChange={ ( tokens ) =>
				setAttributes( {
					excludeUsers: [
						...new Set( tokens.map( getId ).filter( Boolean ) ),
					],
				} )
			}
		/>
	);
}
