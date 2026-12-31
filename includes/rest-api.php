<?php
/**
 * REST API endpoints for the editor.
 *
 * @package next-author-loop-block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the routes.
 */
function next_author_loop_register_routes() {
	$id_list = array(
		'type'    => 'array',
		'items'   => array( 'type' => 'integer' ),
		'default' => array(),
	);

	register_rest_route(
		'next-author-loop/v1',
		'/authors',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'next_author_loop_rest_get_authors',
			'permission_callback' => 'next_author_loop_rest_authors_permission',
			'args'                => array(
				'orderBy'             => array(
					'type'    => 'string',
					'enum'    => array( 'id', 'name', 'postCount' ),
					'default' => 'postCount',
				),
				'order'               => array(
					'type'    => 'string',
					'enum'    => array( 'asc', 'desc' ),
					'default' => 'desc',
				),
				'roles'               => array(
					'type'    => 'array',
					'items'   => array( 'type' => 'string' ),
					'default' => array(),
				),
				'includeWithoutPosts' => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'exclude'             => $id_list,
				'include'             => $id_list,
				'search'              => array(
					'type'    => 'string',
					'default' => '',
				),
				'avatarSizes'         => array(
					'type'    => 'array',
					'items'   => array(
						'type'    => 'integer',
						'minimum' => 24,
						'maximum' => 512,
					),
					'default' => array( 96 ),
				),
			),
		)
	);

	register_rest_route(
		'next-author-loop/v1',
		'/roles',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'next_author_loop_rest_get_roles',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
		)
	);
}
add_action( 'rest_api_init', 'next_author_loop_register_routes' );

/**
 * Checks access to the authors route.
 *
 * @param WP_REST_Request $request Request.
 * @return bool|WP_Error
 */
function next_author_loop_rest_authors_permission( WP_REST_Request $request ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return false;
	}

	// Same rule as /wp/v2/users: the result would reveal who has which role.
	if ( ! empty( $request['roles'] ) && ! current_user_can( 'list_users' ) ) {
		return new WP_Error(
			'rest_user_cannot_view',
			__( 'Sorry, you are not allowed to filter users by role.', 'next-author-loop-block' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	return true;
}

/**
 * Returns the authors.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function next_author_loop_rest_get_authors( WP_REST_Request $request ): WP_REST_Response {
	$result = next_author_loop_get_authors(
		array(
			'orderBy'             => $request['orderBy'],
			'order'               => $request['order'],
			'roles'               => $request['roles'],
			'includeWithoutPosts' => $request['includeWithoutPosts'] && current_user_can( 'list_users' ),
			'exclude'             => $request['exclude'],
			'include'             => $request['include'],
			'search'              => $request['search'],
		)
	);

	$data = array();
	foreach ( $result['authors'] as $author ) {
		$user    = $author['user'];
		$avatars = array();
		foreach ( array_unique( $request['avatarSizes'] ) as $size ) {
			$avatars[ $size ] = next_author_loop_get_avatar( $user, $size );
		}

		$data[] = array(
			'id'                 => $user->ID,
			'name'               => $user->display_name,
			'description'        => next_author_loop_get_biography( $user ),
			'avatars'            => (object) $avatars,
			'postCount'          => $author['post_count'],
			'postCountFormatted' => number_format_i18n( $author['post_count'] ),
			'link'               => next_author_loop_get_archive_url( $user, $author['post_count'] ),
		);
	}

	$response = new WP_REST_Response( $data );
	$response->header( 'X-WP-Total', (string) $result['total'] );
	$response->header( 'X-Next-Author-Loop-Limit', (string) next_author_loop_get_max_authors() );

	return $response;
}

/**
 * Returns the roles that can be selected in the block.
 *
 * @return WP_REST_Response
 */
function next_author_loop_rest_get_roles(): WP_REST_Response {
	$roles = array();

	foreach ( wp_roles()->get_names() as $slug => $name ) {
		if ( 'subscriber' !== $slug ) {
			$roles[] = array(
				'slug' => (string) $slug,
				'name' => translate_user_role( $name ),
			);
		}
	}

	return new WP_REST_Response( $roles );
}
