<?php
/**
 * Author retrieval shared by the front end and the REST API.
 *
 * @package next-author-loop-block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the maximum number of authors in one list.
 *
 * @return int
 */
function next_author_loop_get_max_authors(): int {
	/**
	 * Filters the maximum number of authors in one list.
	 *
	 * @param int $max Maximum number of authors. Values below 1 fall back to 50.
	 */
	$max = filter_var( apply_filters( 'next_author_loop_max_authors', 50 ), FILTER_VALIDATE_INT );

	return is_int( $max ) && $max > 0 ? $max : 50;
}

/**
 * Normalizes a list of role slugs.
 *
 * Unknown roles are kept on purpose: dropping them could empty the list, which means "all roles".
 *
 * @param mixed $roles Raw value.
 * @return string[]
 */
function next_author_loop_sanitize_roles( $roles ): array {
	if ( ! is_array( $roles ) ) {
		return array();
	}

	// Custom role slugs may contain upper case letters, so sanitize_key() is not an option.
	$roles = array_map( 'sanitize_text_field', array_filter( $roles, 'is_string' ) );

	return array_values( array_unique( array_filter( $roles, 'strlen' ) ) );
}

/**
 * Validates the arguments of next_author_loop_get_authors().
 *
 * @param array $args Raw arguments.
 * @return array
 */
function next_author_loop_sanitize_args( array $args ): array {
	$order_by = $args['orderBy'] ?? '';
	$order    = $args['order'] ?? '';
	$search   = $args['search'] ?? '';
	$roles    = next_author_loop_sanitize_roles( $args['roles'] ?? array() );

	return array(
		'orderBy'             => in_array( $order_by, array( 'id', 'name', 'postCount' ), true ) ? $order_by : 'postCount',
		'order'               => in_array( $order, array( 'asc', 'desc' ), true ) ? $order : 'desc',
		'roles'               => $roles,
		// Without a role this would publish every user of the site.
		'includeWithoutPosts' => $roles && ! empty( $args['includeWithoutPosts'] ),
		'exclude'             => wp_parse_id_list( $args['exclude'] ?? array() ),
		'include'             => wp_parse_id_list( $args['include'] ?? array() ),
		'search'              => is_string( $search ) ? sanitize_text_field( $search ) : '',
	);
}

/**
 * Retrieves the authors to display.
 *
 * @param array $args {
 *     Optional. Arguments.
 *
 *     @type string   $orderBy             'id', 'name' or 'postCount'.
 *     @type string   $order               'asc' or 'desc'.
 *     @type string[] $roles               Role slugs. Empty for every role except subscribers.
 *     @type bool     $includeWithoutPosts Whether to include users without published posts. Needs $roles.
 *     @type int[]    $exclude             User IDs to hide.
 *     @type int[]    $include             User IDs to limit the result to.
 *     @type string   $search              Part of a display name.
 * }
 * @return array {
 *     @type array[] $authors List of array( 'user' => WP_User, 'post_count' => int ), up to the maximum.
 *     @type int     $total   Number of matching authors before the maximum was applied.
 * }
 */
function next_author_loop_get_authors( array $args ): array {
	$args  = next_author_loop_sanitize_args( $args );
	$order = strtoupper( $args['order'] );

	$query_args = array(
		'fields'       => 'ID',
		'count_total'  => false,
		// Excluded in the query, not removed from $roles: an emptied $roles would match everyone.
		'role__not_in' => array( 'subscriber' ),
		'orderby'      => array( 'ID' => 'id' === $args['orderBy'] ? $order : 'ASC' ),
	);

	if ( 'name' === $args['orderBy'] ) {
		$query_args['orderby'] = array(
			'display_name' => $order,
			'ID'           => 'ASC',
		);
	}
	if ( ! $args['includeWithoutPosts'] ) {
		$query_args['has_published_posts'] = array( 'post' );
	}
	if ( $args['roles'] ) {
		$query_args['role__in'] = $args['roles'];
	}
	if ( $args['exclude'] ) {
		$query_args['exclude'] = $args['exclude'];
	}
	if ( $args['include'] ) {
		// WP_User_Query ignores "exclude" when "include" is set.
		$query_args['include'] = array_diff( $args['include'], $args['exclude'] );
		if ( ! $query_args['include'] ) {
			return array(
				'authors' => array(),
				'total'   => 0,
			);
		}
	}
	if ( '' !== $args['search'] ) {
		$query_args['search']         = '*' . $args['search'] . '*';
		$query_args['search_columns'] = array( 'display_name' );
	}

	$query = new WP_User_Query( $query_args );
	$ids   = array_map( 'intval', $query->get_results() );

	if ( ! $ids ) {
		return array(
			'authors' => array(),
			'total'   => 0,
		);
	}

	$counts = array_map( 'intval', count_many_users_posts( $ids, 'post', true ) );

	if ( 'postCount' === $args['orderBy'] ) {
		$direction = 'asc' === $args['order'] ? 1 : -1;
		usort(
			$ids,
			static function ( $a, $b ) use ( $counts, $direction ) {
				$compared = ( $counts[ $a ] ?? 0 ) <=> ( $counts[ $b ] ?? 0 );
				return 0 === $compared ? $a <=> $b : $compared * $direction;
			}
		);
	}

	// The maximum is applied after sorting, otherwise prolific authors could be cut off.
	$total = count( $ids );
	$ids   = array_slice( $ids, 0, next_author_loop_get_max_authors() );

	cache_users( $ids );

	$authors = array();
	foreach ( $ids as $id ) {
		$user = get_userdata( $id );
		if ( $user ) {
			$authors[] = array(
				'user'       => $user,
				'post_count' => $counts[ $id ] ?? 0,
			);
		}
	}

	return array(
		'authors' => $authors,
		'total'   => $total,
	);
}
