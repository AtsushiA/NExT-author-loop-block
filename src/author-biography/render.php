<?php
/**
 * Renders the biography of an author.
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

$next_author_loop_biography = next_author_loop_get_biography( $next_author_loop_author['user'] );
if ( '' === $next_author_loop_biography ) {
	return;
}

printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core.
	$next_author_loop_biography // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passed through wp_kses_post().
);
