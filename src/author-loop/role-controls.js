import {
	BaseControl,
	CheckboxControl,
	Notice,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { canListUsers } from '../utils/hooks';
import { STORE_NAME } from '../utils/store';

export default function RoleControls( { attributes, setAttributes } ) {
	const { roles, includeWithoutPosts } = attributes;
	const available = useSelect(
		( select ) => select( STORE_NAME ).getRoles(),
		[]
	);

	// Saved roles that no longer exist stay visible, so that they can be unchecked.
	const known = available ?? [];
	const options = [
		...known,
		...roles
			.filter(
				( slug ) => ! known.some( ( role ) => role.slug === slug )
			)
			.map( ( slug ) => ( { slug, name: slug } ) ),
	];

	const toggleRole = ( slug, isChecked ) => {
		const newRoles = isChecked
			? [ ...roles, slug ]
			: roles.filter( ( role ) => role !== slug );

		setAttributes( {
			roles: newRoles,
			// Selecting a role again later must not publish users unexpectedly.
			...( newRoles.length ? {} : { includeWithoutPosts: false } ),
		} );
	};

	return (
		<>
			<fieldset style={ { marginBottom: '16px' } }>
				<BaseControl.VisualLabel as="legend">
					{ __( 'Roles to display', 'next-author-loop-block' ) }
				</BaseControl.VisualLabel>
				{ ! canListUsers && (
					<Notice status="info" isDismissible={ false }>
						{ __(
							'You need permission to list users (list_users) to change the role filter.',
							'next-author-loop-block'
						) }
					</Notice>
				) }
				{ options.map( ( { slug, name } ) => (
					<CheckboxControl
						__nextHasNoMarginBottom
						key={ slug }
						label={ name }
						checked={ roles.includes( slug ) }
						disabled={ ! canListUsers }
						onChange={ ( isChecked ) =>
							toggleRole( slug, isChecked )
						}
					/>
				) ) }
				{ ! roles.length && (
					<p>
						{ __(
							'All roles except subscribers are displayed.',
							'next-author-loop-block'
						) }
					</p>
				) }
			</fieldset>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Show users without posts',
					'next-author-loop-block'
				) }
				help={
					roles.length
						? undefined
						: __(
								'Select the roles to display first.',
								'next-author-loop-block'
						  )
				}
				checked={ includeWithoutPosts && roles.length > 0 }
				disabled={ ! canListUsers || ! roles.length }
				onChange={ ( value ) =>
					setAttributes( { includeWithoutPosts: value } )
				}
			/>
			{ includeWithoutPosts && roles.length > 0 && (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'The names and profiles of users with the selected roles are published even if they have no posts.',
						'next-author-loop-block'
					) }
				</Notice>
			) }
		</>
	);
}
