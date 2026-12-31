<?php
/**
 * PHPUnit bootstrap. Needs the WordPress test library, which wp-env provides.
 *
 * @package next-author-loop-block
 */

$next_author_loop_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $next_author_loop_tests_dir ) {
	$next_author_loop_tests_dir = '/tmp/wordpress-tests-lib';
}

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' );

require_once $next_author_loop_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__, 2 ) . '/next-author-loop-block.php';
	}
);

require $next_author_loop_tests_dir . '/includes/bootstrap.php';
