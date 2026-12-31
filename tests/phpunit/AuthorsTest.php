<?php
/**
 * @package next-author-loop-block
 */

require_once __DIR__ . '/TestCase.php';

class AuthorsTest extends Next_Author_Loop_TestCase {

	/** @dataProvider orders */
	public function test_orders( $order_by, $order, $expected ) {
		$this->assertSame( $expected, $this->names( array( 'orderBy' => $order_by, 'order' => $order ) ) );
	}

	public function orders() {
		return array(
			array( 'postCount', 'desc', array( 'five', 'three', 'tie_a', 'tie_b', 'one' ) ),
			array( 'postCount', 'asc', array( 'one', 'tie_a', 'tie_b', 'three', 'five' ) ),
			array( 'name', 'asc', array( 'five', 'three', 'one', 'tie_a', 'tie_b' ) ),
			array( 'name', 'desc', array( 'tie_a', 'tie_b', 'one', 'three', 'five' ) ),
			array( 'id', 'asc', array( 'three', 'five', 'one', 'tie_a', 'tie_b' ) ),
			array( 'id', 'desc', array( 'tie_b', 'tie_a', 'one', 'five', 'three' ) ),
			array( 'bogus', 'bogus', array( 'five', 'three', 'tie_a', 'tie_b', 'one' ) ),
		);
	}

	public function test_roles() {
		$this->assertSame( array( 'three', 'tie_b' ), $this->names( array( 'roles' => array( 'author' ) ) ) );
		// tie_b holds both roles and must appear once.
		$this->assertSame( array( 'five', 'three', 'tie_b' ), $this->names( array( 'roles' => array( 'author', 'editor' ) ) ) );
		$this->assertSame( array( 'tie_a' ), $this->names( array( 'roles' => array( 'Shop_Writer' ) ) ) );
		$this->assertSame( array(), $this->names( array( 'roles' => array( 'deleted_role' ) ) ) );
	}

	public function test_subscribers_are_never_listed() {
		$this->assertSame( array(), $this->names( array( 'roles' => array( 'subscriber' ) ) ) );
		$this->assertSame( array(), $this->names( array( 'roles' => array( 'subscriber' ), 'includeWithoutPosts' => true ) ) );

		get_userdata( self::$u['five'] )->add_role( 'subscriber' );
		$this->assertNotContains( 'five', $this->names() );
	}

	public function test_users_without_posts() {
		$this->assertSame(
			array( 'none', 'tie_b', 'three' ),
			$this->names( array( 'roles' => array( 'author' ), 'includeWithoutPosts' => true, 'order' => 'asc' ) )
		);
		$this->assertContains( 'private_only', $this->names( array( 'roles' => array( 'editor' ), 'includeWithoutPosts' => true ) ) );
		// Needs a role.
		$this->assertCount( 5, $this->names( array( 'includeWithoutPosts' => true ) ) );
	}

	public function test_exclude_include_search() {
		$this->assertSame( array( 'three' ), $this->names( array( 'roles' => array( 'author' ), 'exclude' => array( self::$u['tie_b'] ) ) ) );
		$this->assertSame( array( 'one' ), $this->names( array( 'include' => array( self::$u['one'], self::$u['five'] ), 'exclude' => array( self::$u['five'] ) ) ) );
		$this->assertSame( array( 'three' ), $this->names( array( 'search' => 'or' ) ) );
		// Only the display name is searched, not the login.
		$this->assertSame( array(), $this->names( array( 'search' => 'three' ) ) );
	}

	public function test_counts_do_not_depend_on_the_viewer() {
		$visitor = next_author_loop_get_authors( array() );
		wp_set_current_user( self::$u['one'] );
		$this->assertEquals( $visitor, next_author_loop_get_authors( array() ) );
		$this->assertSame( 2, $visitor['authors'][2]['post_count'] );
	}

	public function test_password_protected_posts_count() {
		self::factory()->post->create( array( 'post_author' => self::$u['none'], 'post_password' => 'x' ) );
		$this->assertContains( 'none', $this->names() );
	}

	public function test_maximum() {
		$ids = self::factory()->user->create_many( 51, array( 'role' => 'author' ) );
		foreach ( $ids as $id ) {
			self::factory()->post->create( array( 'post_author' => $id ) );
		}
		$result = next_author_loop_get_authors( array() );
		$this->assertCount( 50, $result['authors'] );
		$this->assertSame( 56, $result['total'] );
		$this->assertSame( self::$u['five'], $result['authors'][0]['user']->ID );

		foreach ( array( array( 3, 3 ), array( '4', 4 ), array( 0, 50 ), array( -1, 50 ), array( 'x', 50 ) ) as $case ) {
			$filter = static function () use ( $case ) {
				return $case[0];
			};
			add_filter( 'next_author_loop_max_authors', $filter );
			$this->assertCount( $case[1], next_author_loop_get_authors( array() )['authors'] );
			remove_filter( 'next_author_loop_max_authors', $filter );
		}
	}
}
