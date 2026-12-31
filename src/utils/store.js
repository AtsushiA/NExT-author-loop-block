import apiFetch from '@wordpress/api-fetch';
import { createReduxStore, register, select } from '@wordpress/data';
import { addQueryArgs } from '@wordpress/url';

export const STORE_NAME = 'next/author-loop';

const DEFAULT_STATE = { queries: {}, authors: {}, roles: undefined };

/**
 * Builds the REST path of an author query. The path doubles as the cache key.
 *
 * @param {Object} args Query arguments. Empty values are left out.
 * @return {string} REST path.
 */
export function getAuthorsPath( args ) {
	const query = Object.fromEntries(
		Object.entries( args ).filter(
			( [ , value ] ) =>
				value !== undefined &&
				value !== '' &&
				value !== false &&
				! ( Array.isArray( value ) && ! value.length )
		)
	);
	return addQueryArgs( '/next-author-loop/v1/authors', query );
}

const store = createReduxStore( STORE_NAME, {
	reducer( state = DEFAULT_STATE, action ) {
		switch ( action.type ) {
			case 'RECEIVE_AUTHORS': {
				const authors = { ...state.authors };
				action.authors.forEach( ( author ) => {
					authors[ author.id ] = {
						...author,
						// Queries may ask for different sizes, so known ones are kept.
						avatars: {
							...authors[ author.id ]?.avatars,
							...author.avatars,
						},
					};
				} );
				return {
					...state,
					authors,
					queries: {
						...state.queries,
						[ action.path ]: {
							ids: action.authors.map( ( { id } ) => id ),
							total: action.total,
							limit: action.limit,
						},
					},
				};
			}
			case 'RECEIVE_ROLES':
				return { ...state, roles: action.roles };
		}
		return state;
	},
	actions: {
		receiveAuthors: ( path, authors, total, limit ) => ( {
			type: 'RECEIVE_AUTHORS',
			path,
			authors,
			total,
			limit,
		} ),
		receiveRoles: ( roles ) => ( { type: 'RECEIVE_ROLES', roles } ),
	},
	selectors: {
		getAuthorsQuery: ( state, path ) => state.queries[ path ],
		getAuthor: ( state, id ) => state.authors[ id ],
		getRoles: ( state ) => state.roles,
	},
	resolvers: {
		getAuthorsQuery:
			( path ) =>
			async ( { dispatch } ) => {
				if ( ! path ) {
					return;
				}
				const response = await apiFetch( { path, parse: false } );
				const authors = await response.json();
				dispatch.receiveAuthors(
					path,
					authors,
					Number( response.headers.get( 'X-WP-Total' ) ),
					Number( response.headers.get( 'X-Next-Author-Loop-Limit' ) )
				);
			},
		getRoles:
			() =>
			async ( { dispatch } ) => {
				dispatch.receiveRoles(
					await apiFetch( { path: '/next-author-loop/v1/roles' } )
				);
			},
	},
} );

// Every block bundles this file, but the store must exist only once.
if ( ! select( STORE_NAME ) ) {
	register( store );
}
