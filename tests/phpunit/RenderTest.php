<?php
/**
 * @package next-author-loop-block
 */

require_once __DIR__ . '/TestCase.php';

class RenderTest extends Next_Author_Loop_TestCase {

	private function only( string $name, string $inner, array $attrs = array() ): string {
		$exclude = array_values( array_diff( self::$u, array( self::$u[ $name ] ) ) );
		return do_blocks( $this->loop( $attrs + array( 'excludeUsers' => $exclude ), $inner ) );
	}

	public function test_full_output() {
		$html = $this->only( 'five', '' );
		$url  = esc_url( get_author_posts_url( self::$u['five'] ) );

		$this->assertSame( 1, substr_count( $html, '<li' ) );
		$this->assertStringContainsString( '<a href="' . $url . '">Bob</a></h3>', $html );
		$this->assertStringContainsString( '>5 posts</div>', $html );
		$this->assertStringContainsString( '<p>Line <strong>one</strong>', $html );
		$this->assertStringContainsString( '<p>Line two</p>', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( 'aria-label="View posts by Bob">View posts</a>', $html );
		$this->assertMatchesRegularExpression( "/<img alt='Bob'/", $html );
	}

	public function test_author_without_posts_has_no_links() {
		$inner = '<!-- wp:next/author-avatar {"isLink":true} /--><!-- wp:next/author-name /--><!-- wp:next/author-post-count /--><!-- wp:next/author-archive-link /--><!-- wp:next/author-biography /-->';
		$html  = $this->only( 'none', $inner, array( 'roles' => array( 'author' ), 'includeWithoutPosts' => true ) );
		$this->assertStringContainsString( '>none</h3>', $html );
		$this->assertStringContainsString( '>0 posts</div>', $html );
		$this->assertStringNotContainsString( '<a ', $html );
		$this->assertStringNotContainsString( 'author-archive-link', $html );
		$this->assertStringNotContainsString( 'author-biography', $html );
	}

	public function test_post_count_texts() {
		$this->assertStringContainsString( '>1 post</div>', $this->only( 'one', '<!-- wp:next/author-post-count /-->' ) );
		$this->assertStringContainsString( '>(1)</div>', $this->only( 'one', '<!-- wp:next/author-post-count {"prefix":"(","suffix":")"} /-->' ) );
		$this->assertStringContainsString( '>1</div>', $this->only( 'one', '<!-- wp:next/author-post-count {"suffix":""} /-->' ) );
		$this->assertStringContainsString( '>View posts</a>', $this->only( 'one', '<!-- wp:next/author-archive-link {"text":" "} /-->' ) );
	}

	public function test_avatar() {
		$this->assertMatchesRegularExpression( "/<a href=\"[^\"]+\"><img alt='Bob'.+height='512'/", $this->only( 'five', '<!-- wp:next/author-avatar {"isLink":true,"size":9999} /-->' ) );
		update_option( 'show_avatars', 0 );
		$this->assertStringNotContainsString( 'author-avatar', $this->only( 'five', '' ) );
	}

	public function test_invalid_tag_name() {
		$this->assertStringContainsString( '<h3 ', $this->only( 'five', '<!-- wp:next/author-name {"tagName":"script"} /-->' ) );
	}

	public function test_no_authors_keeps_the_heading() {
		$html = do_blocks( $this->loop( array( 'roles' => array( 'deleted_role' ) ) ) );
		$this->assertStringContainsString( 'Heading', $html );
		$this->assertStringNotContainsString( '<ul', $html );
	}

	public function test_two_loops_and_nesting() {
		$html = do_blocks( $this->loop( array( 'roles' => array( 'Shop_Writer' ) ) ) . $this->loop( array( 'roles' => array( 'administrator' ) ) ) );
		$this->assertSame( 2, substr_count( $html, '<li' ) );

		$html = do_blocks( $this->loop( array( 'roles' => array( 'administrator' ) ), $this->loop() ) );
		$this->assertSame( 1, substr_count( $html, '<ul' ) );

		// The context must not leak out of the loop.
		$this->assertSame( '', trim( do_blocks( '<!-- wp:next/author-name /-->' ) ) );
	}

	public function test_grid_and_gap() {
		$html = do_blocks( $this->loop( array(), '', array( 'layoutType' => 'grid', 'columns' => 99, 'style' => array( 'spacing' => array( 'blockGap' => 'var:preset|spacing|50' ) ) ) ) );
		$this->assertStringContainsString( '--next-author-loop-columns:6;--next-author-loop-columns-medium:2;--next-author-loop-gap:var(--wp--preset--spacing--50)', $html );
		$this->assertSame( '', next_author_loop_get_gap( '1px;color:red' ) );
		$this->assertSame( '1.5em', next_author_loop_get_gap( '1.5em' ) );
	}

	public function test_query_count_does_not_grow_with_authors() {
		global $wpdb;
		$measure = function ( $max ) use ( $wpdb ) {
			$filter = static function () use ( $max ) {
				return $max;
			};
			add_filter( 'next_author_loop_max_authors', $filter );
			wp_cache_flush();
			wp_load_alloptions();
			$before = $wpdb->num_queries;
			do_blocks( $this->loop() );
			remove_filter( 'next_author_loop_max_authors', $filter );
			return $wpdb->num_queries - $before;
		};
		$this->assertSame( $measure( 1 ), $measure( 5 ) );
	}
}
