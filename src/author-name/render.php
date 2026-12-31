<?php
/**
 * Renders the display name of an author.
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

$next_author_loop_name = esc_html( $next_author_loop_author['user']->display_name );
if ( '' === $next_author_loop_name ) {
	return;
}

$next_author_loop_tag = $attributes['tagName'] ?? 'h3';
if ( ! in_array( $next_author_loop_tag, array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ), true ) ) {
	$next_author_loop_tag = 'h3';
}

$next_author_loop_url = empty( $attributes['isLink'] )
	? ''
	: next_author_loop_get_archive_url( $next_author_loop_author['user'], $next_author_loop_author['post_count'] );
if ( '' !== $next_author_loop_url ) {
	$next_author_loop_name = sprintf( '<a href="%1$s">%2$s</a>', esc_url( $next_author_loop_url ), $next_author_loop_name );
}

printf(
	'<%1$s %2$s>%3$s</%1$s>',
	$next_author_loop_tag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Limited to the list above.
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core.
	$next_author_loop_name // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
