<?php
/**
 * Display values shared by the front end and the REST API.
 *
 * @package next-author-loop-block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the author a block is being rendered for.
 *
 * @param WP_Block $block Block instance.
 * @return array|null array( 'user' => WP_User, 'post_count' => int ), or null outside of the author template.
 */
function next_author_loop_get_context_author( WP_Block $block ): ?array {
	$user = get_userdata( (int) ( $block->context['next/authorId'] ?? 0 ) );

	if ( ! $user ) {
		return null;
	}

	return array(
		'user'       => $user,
		'post_count' => (int) ( $block->context['next/authorPostCount'] ?? 0 ),
	);
}

/**
 * Limits an avatar size to the supported range.
 *
 * @param mixed $size Size in pixels.
 * @return int
 */
function next_author_loop_sanitize_avatar_size( $size ): int {
	return is_numeric( $size ) ? max( 24, min( 512, (int) $size ) ) : 96;
}

/**
 * Returns the avatar image.
 *
 * @param WP_User $user User.
 * @param int     $size Size in pixels.
 * @return string HTML, or an empty string when there is no avatar.
 */
function next_author_loop_get_avatar( WP_User $user, int $size ): string {
	return (string) get_avatar( $user->ID, $size, '', $user->display_name );
}

/**
 * Returns the formatted biography.
 *
 * @param WP_User $user User.
 * @return string HTML, or an empty string when there is no biography.
 */
function next_author_loop_get_biography( WP_User $user ): string {
	return trim( wpautop( wp_kses_post( trim( (string) $user->description ) ) ) );
}

/**
 * Returns the URL of the author archive.
 *
 * @param WP_User $user       User.
 * @param int     $post_count Number of published posts.
 * @return string URL, or an empty string for users without published posts.
 */
function next_author_loop_get_archive_url( WP_User $user, int $post_count ): string {
	return $post_count > 0 ? get_author_posts_url( $user->ID, $user->user_nicename ) : '';
}

/**
 * Converts the block spacing attribute to a CSS value.
 *
 * @param mixed $gap Attribute value.
 * @return string CSS value, or an empty string when unset or unsafe.
 */
function next_author_loop_get_gap( $gap ): string {
	if ( ! is_string( $gap ) || '' === $gap ) {
		return '';
	}
	if ( preg_match( '/^var:preset\|spacing\|([a-zA-Z0-9_-]+)$/', $gap, $matches ) ) {
		return 'var(--wp--preset--spacing--' . _wp_to_kebab_case( $matches[1] ) . ')';
	}

	return preg_match( '/^\d*\.?\d+(?:px|em|rem|%|vw|vh|ch|ex)?$/', $gap ) ? $gap : '';
}
