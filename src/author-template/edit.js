import {
	__experimentalUseBlockPreview as useBlockPreview,
	BlockContextProvider,
	InspectorControls,
	store as blockEditorStore,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import {
	Notice,
	PanelBody,
	RangeControl,
	SelectControl,
	Spinner,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import {
	createElement,
	Fragment,
	memo,
	useEffect,
	useMemo,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { canListUsers, useDebouncedValue } from '../utils/hooks';
import { getAuthorsPath, STORE_NAME } from '../utils/store';

const ITEM_CLASS = 'next-author-template__item';

function EditableItem() {
	const innerBlocksProps = useInnerBlocksProps(
		{ className: ITEM_CLASS },
		{ __unstableDisableLayoutClassNames: true }
	);
	return <li { ...innerBlocksProps } />;
}

function PreviewItem( { blocks, authorId, isHidden, onSelect } ) {
	const blockPreviewProps = useBlockPreview( {
		blocks,
		props: { className: ITEM_CLASS },
	} );
	const select = () => onSelect( authorId );

	return (
		<li
			{ ...blockPreviewProps }
			tabIndex={ 0 }
			// eslint-disable-next-line jsx-a11y/no-noninteractive-element-to-interactive-role
			role="button"
			onClick={ select }
			onKeyDown={ ( event ) => {
				if ( event.key === 'Enter' || event.key === ' ' ) {
					event.preventDefault();
					select();
				}
			} }
			style={ { display: isHidden ? 'none' : undefined } }
		/>
	);
}

const MemoizedPreviewItem = memo( PreviewItem );

/**
 * Mirrors next_author_loop_get_gap() in PHP.
 *
 * @param {*} gap Attribute value.
 * @return {string|undefined} CSS value.
 */
function getGap( gap ) {
	if ( typeof gap !== 'string' ) {
		return undefined;
	}
	const preset = /^var:preset\|spacing\|([\w-]+)$/.exec( gap );
	if ( preset ) {
		return `var(--wp--preset--spacing--${ preset[ 1 ] })`;
	}
	return gap || undefined;
}

function AuthorList( { clientId, context, blockProps } ) {
	const roles = context[ 'next/authorRoles' ] ?? [];
	const includeWithoutPosts =
		roles.length > 0 && !! context[ 'next/authorIncludeWithoutPosts' ];
	const isRestricted = ! canListUsers && roles.length > 0;
	const [ activeId, setActiveId ] = useState();
	const [ lastResult, setLastResult ] = useState();

	const { blocks, avatarSizes } = useSelect(
		( select ) => {
			const {
				getBlocks,
				getClientIdsOfDescendants,
				getBlockName,
				getBlockAttributes,
			} = select( blockEditorStore );
			const sizes = getClientIdsOfDescendants( [ clientId ] )
				.filter( ( id ) => getBlockName( id ) === 'next/author-avatar' )
				.map( ( id ) =>
					Math.max(
						24,
						Math.min( 512, getBlockAttributes( id ).size ?? 96 )
					)
				);
			return {
				blocks: getBlocks( clientId ),
				avatarSizes: [ ...new Set( sizes ) ]
					.sort( ( a, b ) => a - b )
					.join(),
			};
		},
		[ clientId ]
	);

	const path = useDebouncedValue(
		getAuthorsPath( {
			orderBy: context[ 'next/authorOrderBy' ],
			order: context[ 'next/authorOrder' ],
			roles: isRestricted ? [] : roles,
			includeWithoutPosts: ! isRestricted && includeWithoutPosts,
			exclude: context[ 'next/authorExclude' ],
			avatarSizes: avatarSizes ? avatarSizes.split( ',' ) : [],
		} )
	);

	const { result, hasFailed } = useSelect(
		( select ) => {
			const { getAuthorsQuery, hasResolutionFailed } =
				select( STORE_NAME );
			return {
				result: getAuthorsQuery( path ),
				hasFailed: hasResolutionFailed( 'getAuthorsQuery', [ path ] ),
			};
		},
		[ path ]
	);

	// The previous list stays visible while a changed setting loads.
	useEffect( () => {
		if ( result ) {
			setLastResult( result );
		}
	}, [ result ] );
	const current = result ?? lastResult;

	const postCounts = useSelect(
		( select ) =>
			( current?.ids ?? [] )
				.map( ( id ) => select( STORE_NAME ).getAuthor( id ).postCount )
				.join(),
		[ current ]
	);
	const contexts = useMemo( () => {
		const counts = postCounts.split( ',' ).map( Number );
		return ( current?.ids ?? [] ).map( ( id, index ) => ( {
			'next/authorId': id,
			'next/authorPostCount': counts[ index ],
		} ) );
	}, [ current, postCounts ] );

	if ( hasFailed ) {
		return (
			<div { ...blockProps }>
				<Notice status="error" isDismissible={ false }>
					{ __(
						'The authors could not be loaded.',
						'next-author-loop-block'
					) }
				</Notice>
			</div>
		);
	}

	if ( ! current ) {
		return (
			<div { ...blockProps }>
				<Spinner />
			</div>
		);
	}

	const notices = [];
	if ( isRestricted ) {
		notices.push(
			__(
				'The role filter is not applied to this preview. It is applied to the published page.',
				'next-author-loop-block'
			)
		);
		if ( includeWithoutPosts ) {
			notices.push(
				__(
					'Users without posts are not shown in this preview. They are shown on the published page.',
					'next-author-loop-block'
				)
			);
		}
	}
	if ( current.total > current.ids.length && current.ids.length ) {
		notices.push(
			sprintf(
				/* translators: 1: Number of matching authors, 2: Number of displayed authors. */
				__(
					'Showing the first %2$d of %1$d matching authors.',
					'next-author-loop-block'
				),
				current.total,
				current.ids.length
			)
		);
	}
	const noticeElement = notices.length > 0 && (
		<Notice status="info" isDismissible={ false }>
			{ notices.map( ( notice ) => (
				<div key={ notice }>{ notice }</div>
			) ) }
		</Notice>
	);

	if ( ! contexts.length ) {
		return (
			<div { ...blockProps }>
				{ noticeElement }
				<p>
					{ __(
						'There are no authors to display.',
						'next-author-loop-block'
					) }
				</p>
			</div>
		);
	}

	const editableId = current.ids.includes( activeId )
		? activeId
		: current.ids[ 0 ];

	return (
		<>
			{ noticeElement }
			<ul { ...blockProps }>
				{ contexts.map( ( authorContext ) => {
					const authorId = authorContext[ 'next/authorId' ];
					const isEditable = authorId === editableId;
					return (
						<BlockContextProvider
							key={ authorId }
							value={ authorContext }
						>
							{ isEditable && <EditableItem /> }
							<MemoizedPreviewItem
								blocks={ blocks }
								authorId={ authorId }
								isHidden={ isEditable }
								onSelect={ setActiveId }
							/>
						</BlockContextProvider>
					);
				} ) }
			</ul>
		</>
	);
}

export default function Edit( {
	attributes,
	setAttributes,
	clientId,
	context,
} ) {
	const { layoutType, columns, style } = attributes;
	const isGrid = layoutType === 'grid';
	const safeColumns = Math.max( 1, Math.min( 6, columns ) );
	const isNested = !! context[ 'next/authorId' ];
	const blockProps = useBlockProps( {
		className: isGrid ? 'is-grid' : 'is-list',
		style: {
			'--next-author-loop-columns': isGrid ? safeColumns : undefined,
			'--next-author-loop-columns-medium': isGrid
				? Math.min( 2, safeColumns )
				: undefined,
			'--next-author-loop-gap': getGap( style?.spacing?.blockGap ),
		},
	} );

	if ( isNested ) {
		return (
			<div { ...blockProps }>
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'An author loop cannot be placed inside another author loop.',
						'next-author-loop-block'
					) }
				</Notice>
			</div>
		);
	}

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Layout', 'next-author-loop-block' ) }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Display as', 'next-author-loop-block' ) }
						value={ layoutType }
						options={ [
							{
								label: __( 'List', 'next-author-loop-block' ),
								value: 'list',
							},
							{
								label: __( 'Grid', 'next-author-loop-block' ),
								value: 'grid',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layoutType: value } )
						}
					/>
					{ isGrid && (
						<RangeControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Columns', 'next-author-loop-block' ) }
							help={ __(
								'Narrow screens use fewer columns.',
								'next-author-loop-block'
							) }
							value={ safeColumns }
							min={ 1 }
							max={ 6 }
							onChange={ ( value ) =>
								setAttributes( { columns: value } )
							}
						/>
					) }
				</PanelBody>
			</InspectorControls>
			<AuthorList
				clientId={ clientId }
				context={ context }
				blockProps={ blockProps }
			/>
		</>
	);
}
