import {
	InspectorControls,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import ExcludeControl from './exclude-control';
import RoleControls from './role-controls';
import { TEMPLATE } from './template';

export default function Edit( { attributes, setAttributes } ) {
	const { orderBy, order } = attributes;
	const innerBlocksProps = useInnerBlocksProps(
		useBlockProps(),
		// Since WordPress 7.2 the template comes from the block settings, see index.js.
		window.nextAuthorLoop?.needsTemplateProp ? { template: TEMPLATE } : {}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'next-author-loop-block' ) }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Order by', 'next-author-loop-block' ) }
						value={ `${ orderBy }/${ order }` }
						options={ [
							{
								label: __(
									'Most posts first',
									'next-author-loop-block'
								),
								value: 'postCount/desc',
							},
							{
								label: __(
									'Fewest posts first',
									'next-author-loop-block'
								),
								value: 'postCount/asc',
							},
							{
								label: __(
									'Name (ascending)',
									'next-author-loop-block'
								),
								value: 'name/asc',
							},
							{
								label: __(
									'Name (descending)',
									'next-author-loop-block'
								),
								value: 'name/desc',
							},
							{
								label: __(
									'Author ID (ascending)',
									'next-author-loop-block'
								),
								value: 'id/asc',
							},
							{
								label: __(
									'Author ID (descending)',
									'next-author-loop-block'
								),
								value: 'id/desc',
							},
						] }
						onChange={ ( value ) => {
							const [ newOrderBy, newOrder ] = value.split( '/' );
							setAttributes( {
								orderBy: newOrderBy,
								order: newOrder,
							} );
						} }
					/>
					<RoleControls
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
					<ExcludeControl
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...innerBlocksProps } />
		</>
	);
}
