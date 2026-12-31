<?php
/**
 * Renders the avatar of an author.
 *
 * @package next-author-loop-block
 *
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$next_author_loop_author = next_author_loop_get_context_author( $block );
if ( ! $next_author_loop_author ) {
	return;
}

$next_author_loop_avatar = next_author_loop_get_avatar(
	$next_author_loop_author['user'],
	next_author_loop_sanitize_avatar_size( $attributes['size'] ?? 96 )
);
if ( '' === $next_author_loop_avatar ) {
	return;
}

$next_author_loop_url = empty( $attributes['isLink'] )
	? ''
	: next_author_loop_get_archive_url( $next_author_loop_author['user'], $next_author_loop_author['post_count'] );
if ( '' !== $next_author_loop_url ) {
	$next_author_loop_avatar = sprintf( '<a href="%1$s">%2$s</a>', esc_url( $next_author_loop_url ), $next_author_loop_avatar );
}

printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core.
	$next_author_loop_avatar // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_avatar() and above.
);
