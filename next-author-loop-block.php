<?php
/**
 * Plugin Name:       NExT Author Loop Block
 * Plugin URI:        https://github.com/AtsushiA/NExT-author-loop-block
 * Description:       Display a list of the site's authors with freely arranged blocks, like a Query Loop for users.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            NExT-Season
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       next-author-loop-block
 * Domain Path:       /languages
 *
 * @package next-author-loop-block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/authors.php';
require_once __DIR__ . '/includes/display.php';
require_once __DIR__ . '/includes/permissions.php';
require_once __DIR__ . '/includes/rest-api.php';

/**
 * Loads the bundled translations and registers the blocks.
 */
function next_author_loop_init() {
	// WordPress only discovers language packs by itself; the bundled files need an explicit path.
	load_plugin_textdomain( 'next-author-loop-block', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	$blocks = array(
		'author-loop',
		'author-template',
		'author-avatar',
		'author-name',
		'author-post-count',
		'author-biography',
		'author-archive-link',
	);

	foreach ( $blocks as $block ) {
		// The template renders its inner blocks once per author, so the default pass is skipped.
		$args = 'author-template' === $block ? array( 'skip_inner_blocks' => true ) : array();

		$block_type = register_block_type_from_metadata( __DIR__ . '/build/' . $block, $args );

		if ( ! $block_type ) {
			continue;
		}

		foreach ( $block_type->editor_script_handles as $handle ) {
			wp_set_script_translations( $handle, 'next-author-loop-block', __DIR__ . '/languages' );
		}
	}
}
add_action( 'init', 'next_author_loop_init' );

/**
 * Passes the permissions of the current user and WordPress version differences to the editor.
 */
function next_author_loop_editor_settings() {
	$script = sprintf(
		'window.nextAuthorLoop = %s;',
		wp_json_encode(
			array(
				'canListUsers'      => current_user_can( 'list_users' ),
				'needsTemplateProp' => ! is_wp_version_compatible( '7.2' ),
			)
		)
	);

	foreach ( array( 'next/author-loop', 'next/author-template' ) as $block_name ) {
		wp_add_inline_script( generate_block_asset_handle( $block_name, 'editorScript' ), $script, 'before' );
	}
}
add_action( 'enqueue_block_editor_assets', 'next_author_loop_editor_settings' );
