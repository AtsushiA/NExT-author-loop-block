<?php
/**
 * Renders the link to the posts of an author.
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

$next_author_loop_url = next_author_loop_get_archive_url( $next_author_loop_author['user'], $next_author_loop_author['post_count'] );
if ( '' === $next_author_loop_url ) {
	return;
}

$next_author_loop_text = trim( $attributes['text'] ?? '' );
if ( '' === $next_author_loop_text ) {
	$next_author_loop_text = __( 'View posts', 'next-author-loop-block' );
}

$next_author_loop_label = sprintf(
	/* translators: 1: Author name, 2: Link text. */
	__( '%2$s by %1$s', 'next-author-loop-block' ),
	$next_author_loop_author['user']->display_name,
	$next_author_loop_text
);

printf(
	'<div %1$s><a href="%2$s" aria-label="%3$s">%4$s</a></div>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core.
	esc_url( $next_author_loop_url ),
	esc_attr( $next_author_loop_label ),
	esc_html( $next_author_loop_text )
);
