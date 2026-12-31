<?php
/**
 * Renders the number of published posts of an author.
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

$next_author_loop_count = number_format_i18n( $next_author_loop_author['post_count'] );

// An empty suffix is a deliberate choice, only an unset one gets the translated default.
if ( isset( $attributes['suffix'] ) ) {
	$next_author_loop_count .= $attributes['suffix'];
} else {
	$next_author_loop_count = sprintf(
		/* translators: %s: Number of posts. */
		_n( '%s post', '%s posts', $next_author_loop_author['post_count'], 'next-author-loop-block' ),
		$next_author_loop_count
	);
}

printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core.
	esc_html( ( $attributes['prefix'] ?? '' ) . $next_author_loop_count )
);
