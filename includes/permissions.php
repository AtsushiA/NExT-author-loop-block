<?php
/**
 * Keeps users without the "list_users" capability from filtering authors by role.
 *
 * Without these checks, editing the block attributes by hand would reveal the roles of authors
 * and the names of users who have not published anything.
 *
 * @package next-author-loop-block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes the role settings when a preview is viewed without permission.
 *
 * Published pages do not depend on the viewer.
 *
 * @param array $args Arguments for next_author_loop_get_authors().
 * @return array
 */
function next_author_loop_restrict_preview_args( array $args ): array {
	if ( is_preview() && ! current_user_can( 'list_users' ) ) {
		$args['roles']               = array();
		$args['includeWithoutPosts'] = false;
	}

	return $args;
}

/**
 * Returns a comparable key for the role settings of an author loop block.
 *
 * @param array $attrs Block attributes.
 * @return string Key, or an empty string when nothing is restricted.
 */
function next_author_loop_get_restriction_key( array $attrs ): string {
	$roles   = next_author_loop_sanitize_roles( $attrs['roles'] ?? array() );
	$include = ! empty( $attrs['includeWithoutPosts'] );

	if ( ! $roles && ! $include ) {
		return '';
	}

	sort( $roles );

	return (string) wp_json_encode( array( $roles, $include ) );
}

/**
 * Collects the role settings used in a list of blocks.
 *
 * @param array[] $blocks Parsed blocks.
 * @return string[]
 */
function next_author_loop_collect_restriction_keys( array $blocks ): array {
	$keys = array();

	// Malformed attributes are parsed as null, hence the array casts.
	foreach ( $blocks as $block ) {
		if ( 'next/author-loop' === $block['blockName'] ) {
			$keys[] = next_author_loop_get_restriction_key( (array) $block['attrs'] );
		}
		$keys = array_merge( $keys, next_author_loop_collect_restriction_keys( $block['innerBlocks'] ) );
	}

	return $keys;
}

/**
 * Resets role settings that are not in the list of allowed ones.
 *
 * @param array[]  $blocks  Parsed blocks.
 * @param string[] $allowed Allowed keys.
 * @param bool     $changed Set to true when a block was reset.
 * @return array[]
 */
function next_author_loop_reset_restricted_blocks( array $blocks, array $allowed, bool &$changed ): array {
	foreach ( $blocks as &$block ) {
		if ( 'next/author-loop' === $block['blockName'] ) {
			$key = next_author_loop_get_restriction_key( (array) $block['attrs'] );

			if ( '' !== $key && ! in_array( $key, $allowed, true ) ) {
				unset( $block['attrs']['roles'], $block['attrs']['includeWithoutPosts'] );
				$changed = true;
			}
		}
		$block['innerBlocks'] = next_author_loop_reset_restricted_blocks( $block['innerBlocks'], $allowed, $changed );
	}

	return $blocks;
}

/**
 * Resets role settings introduced by users who are not allowed to list users.
 *
 * Settings that are already stored stay untouched, so that such users can edit the rest of the post.
 *
 * @param array $data    Slashed post data.
 * @param array $postarr Slashed raw post data.
 * @return array
 */
function next_author_loop_filter_post_data( $data, $postarr ) {
	// Without a user this is WP-CLI, cron or a similar trusted process.
	if ( ! is_user_logged_in() || current_user_can( 'list_users' ) ) {
		return $data;
	}
	if ( empty( $data['post_content'] ) || false === strpos( $data['post_content'], 'wp:next/author-loop' ) ) {
		return $data;
	}

	// Revisions and autosaves are compared with the post they belong to.
	$stored_id = 'revision' === $data['post_type'] ? (int) $data['post_parent'] : (int) ( $postarr['ID'] ?? 0 );
	$stored    = $stored_id ? get_post( $stored_id ) : null;
	$allowed   = $stored ? next_author_loop_collect_restriction_keys( parse_blocks( $stored->post_content ) ) : array();

	$changed = false;
	$blocks  = next_author_loop_reset_restricted_blocks( parse_blocks( wp_unslash( $data['post_content'] ) ), $allowed, $changed );

	if ( $changed ) {
		$data['post_content'] = wp_slash( serialize_blocks( $blocks ) );
	}

	return $data;
}
add_filter( 'wp_insert_post_data', 'next_author_loop_filter_post_data', 10, 2 );
