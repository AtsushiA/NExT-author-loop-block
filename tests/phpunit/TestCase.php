<?php
/**
 * Shared fixtures.
 *
 * @package next-author-loop-block
 */

abstract class Next_Author_Loop_TestCase extends WP_UnitTestCase {

	/** @var int[] User IDs by name. */
	protected static $u = array();

	public static function wpSetUpBeforeClass( WP_UnitTest_Factory $factory ) {
		add_role( 'Shop_Writer', 'Shop Writer', array( 'read' => true ) );

		$users = array(
			// name => role, public posts, private posts.
			'three'        => array( 'author', 3, 0 ),
			'five'         => array( 'editor', 5, 0 ),
			'one'          => array( 'administrator', 1, 0 ),
			'tie_a'        => array( 'Shop_Writer', 2, 4 ),
			'tie_b'        => array( 'author', 2, 0 ),
			'none'         => array( 'author', 0, 0 ),
			'private_only' => array( 'editor', 0, 2 ),
			'sub_posts'    => array( 'subscriber', 6, 0 ),
			'sub_none'     => array( 'subscriber', 0, 0 ),
		);
		$display = array(
			'three' => 'Dora',
			'five'  => 'Bob',
			'one'   => 'Eve',
			'tie_a' => 'Same',
			'tie_b' => 'Same',
		);

		// The default admin of the test suite has no posts.
		foreach ( $users as $name => $data ) {
			$id = $factory->user->create(
				array(
					'role'         => $data[0],
					'user_login'   => $name,
					'display_name' => $display[ $name ] ?? $name,
				)
			);
			self::$u[ $name ] = $id;
			$factory->post->create_many( $data[1], array( 'post_author' => $id ) );
			if ( $data[2] ) {
				$factory->post->create_many( $data[2], array( 'post_author' => $id, 'post_status' => 'private' ) );
			}
		}
		// One user holds two roles.
		get_userdata( self::$u['tie_b'] )->add_role( 'editor' );
		update_user_meta( self::$u['five'], 'description', "Line <strong>one</strong><script>x</script>\n\nLine two" );
	}

	public static function wpTearDownAfterClass() {
		remove_role( 'Shop_Writer' );
	}

	protected function names( array $args = array() ): array {
		$flip = array_flip( self::$u );
		return array_map(
			static function ( $author ) use ( $flip ) {
				return $flip[ $author['user']->ID ] ?? $author['user']->user_login;
			},
			next_author_loop_get_authors( $args )['authors']
		);
	}

	protected function loop( array $attrs = array(), string $inner = '', array $template = array() ): string {
		$inner = '' !== $inner ? $inner : '<!-- wp:next/author-avatar /--><!-- wp:next/author-name /--><!-- wp:next/author-post-count /--><!-- wp:next/author-biography /--><!-- wp:next/author-archive-link /-->';
		$json  = static function ( $a ) {
			return $a ? serialize_block_attributes( $a ) . ' ' : '';
		};
		return '<!-- wp:next/author-loop ' . $json( $attrs ) . '--><div class="wp-block-next-author-loop"><h2>Heading</h2><!-- wp:next/author-template ' . $json( $template ) . '-->' . $inner . '<!-- /wp:next/author-template --></div><!-- /wp:next/author-loop -->';
	}
}
