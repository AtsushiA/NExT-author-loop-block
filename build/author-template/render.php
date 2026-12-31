<?php
/**
 * Renders the inner blocks once per author.
 *
 * @package next-author-loop-block
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block default content.
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Nested author lists are not supported.
if ( ! empty( $block->context['next/authorId'] ) ) {
	return;
}

$next_author_loop_result = next_author_loop_get_authors(
	next_author_loop_restrict_preview_args(
		array(
			'orderBy'             => $block->context['next/authorOrderBy'] ?? 'postCount',
			'order'               => $block->context['next/authorOrder'] ?? 'desc',
			'roles'               => $block->context['next/authorRoles'] ?? array(),
			'includeWithoutPosts' => $block->context['next/authorIncludeWithoutPosts'] ?? false,
			'exclude'             => $block->context['next/authorExclude'] ?? array(),
		)
	)
);

if ( ! $next_author_loop_result['authors'] ) {
	return;
}

$next_author_loop_items = '';
foreach ( $next_author_loop_result['authors'] as $next_author_loop_author ) {
	// An unregistered name keeps the block supports of the template out of each item.
	$next_author_loop_parsed              = $block->parsed_block;
	$next_author_loop_parsed['blockName'] = 'core/null';

	$next_author_loop_filter = static function ( $context ) use ( $next_author_loop_author ) {
		$context['next/authorId']        = $next_author_loop_author['user']->ID;
		$context['next/authorPostCount'] = $next_author_loop_author['post_count'];
		return $context;
	};

	add_filter( 'render_block_context', $next_author_loop_filter, 1 );
	$next_author_loop_items .= '<li class="next-author-template__item">'
		. ( new WP_Block( $next_author_loop_parsed ) )->render( array( 'dynamic' => false ) )
		. '</li>';
	remove_filter( 'render_block_context', $next_author_loop_filter, 1 );
}

$next_author_loop_styles = array();
$next_author_loop_class  = 'is-list';

if ( 'grid' === ( $attributes['layoutType'] ?? 'list' ) ) {
	$next_author_loop_columns  = max( 1, min( 6, (int) ( $attributes['columns'] ?? 3 ) ) );
	$next_author_loop_class    = 'is-grid';
	$next_author_loop_styles[] = '--next-author-loop-columns:' . $next_author_loop_columns;
	$next_author_loop_styles[] = '--next-author-loop-columns-medium:' . min( 2, $next_author_loop_columns );
}

$next_author_loop_gap = next_author_loop_get_gap( $attributes['style']['spacing']['blockGap'] ?? '' );
if ( '' !== $next_author_loop_gap ) {
	$next_author_loop_styles[] = '--next-author-loop-gap:' . $next_author_loop_gap;
}

$next_author_loop_wrapper = array( 'class' => $next_author_loop_class );
if ( $next_author_loop_styles ) {
	$next_author_loop_wrapper['style'] = implode( ';', $next_author_loop_styles );
}

printf(
	'<ul %1$s>%2$s</ul>',
	get_block_wrapper_attributes( $next_author_loop_wrapper ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core.
	$next_author_loop_items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks.
);
