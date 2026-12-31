<?php
/**
 * @package next-author-loop-block
 */

require_once __DIR__ . '/TestCase.php';

class PermissionsTest extends Next_Author_Loop_TestCase {

	private $open = array( 'roles' => array( 'author', 'editor' ), 'includeWithoutPosts' => true );

	private function save_as( string $user, string $content, int $id = 0 ): int {
		wp_set_current_user( self::$u[ $user ] );
		return wp_insert_post( wp_slash( array( 'ID' => $id, 'post_title' => 't', 'post_status' => 'draft', 'post_content' => $content ) ) );
	}

	public function test_new_settings_are_reset() {
		$content = 'A \\ "quoted" text' . '<!-- wp:group --><div class="wp-block-group">' . $this->loop( $this->open + array( 'orderBy' => 'name' ) ) . '</div><!-- /wp:group -->';
		$saved   = get_post( $this->save_as( 'five', $content ) )->post_content;
		$this->assertStringNotContainsString( 'includeWithoutPosts', $saved );
		$this->assertStringNotContainsString( '"roles"', $saved );
		$this->assertStringContainsString( '"orderBy":"name"', $saved );
		$this->assertStringContainsString( 'A \\ "quoted" text', $saved );
	}

	public function test_admin_settings_survive_other_edits() {
		$content = $this->loop( $this->open );
		$id      = $this->save_as( 'one', $content );
		$this->assertSame( $content, get_post( $id )->post_content );

		$edited = 'New \\ text' . $this->loop( array( 'roles' => array( 'editor', 'author' ), 'includeWithoutPosts' => true, 'order' => 'asc' ) );
		$this->save_as( 'five', $edited, $id );
		$this->assertSame( $edited, get_post( $id )->post_content );

		// Switching the role of the stored block is not allowed.
		$this->save_as( 'five', $this->loop( array( 'roles' => array( 'Shop_Writer' ), 'includeWithoutPosts' => true ) ), $id );
		$this->assertStringNotContainsString( 'Shop_Writer', get_post( $id )->post_content );
	}

	public function test_autosave_is_compared_with_the_post() {
		$content = $this->loop( $this->open );
		$id      = $this->save_as( 'one', $content );
		wp_set_current_user( self::$u['five'] );

		$autosave = _wp_put_post_revision( array( 'ID' => $id, 'post_content' => $content, 'post_title' => 't', 'post_excerpt' => '' ), true );
		$this->assertSame( $content, get_post( $autosave )->post_content );

		$bad      = $this->loop( array( 'roles' => array( 'Shop_Writer' ) ) );
		$autosave = _wp_put_post_revision( array( 'ID' => $id, 'post_content' => $bad, 'post_title' => 't', 'post_excerpt' => '' ), true );
		$this->assertStringNotContainsString( 'Shop_Writer', get_post( $autosave )->post_content );
	}

	public function test_malformed_attributes_can_be_saved() {
		$content = '<!-- wp:next/author-loop {"roles":[\\"} --><div class="wp-block-next-author-loop"></div><!-- /wp:next/author-loop -->';
		$this->assertSame( $content, get_post( $this->save_as( 'five', $content ) )->post_content );
	}

	public function test_preview_ignores_role_settings() {
		global $wp_query;
		$content = $this->loop( array( 'roles' => array( 'author' ), 'includeWithoutPosts' => true ) );

		$wp_query->is_preview = true;
		wp_set_current_user( self::$u['five'] );
		$html = do_blocks( $content );
		$this->assertStringNotContainsString( '>none<', $html );
		$this->assertStringContainsString( 'Bob', $html );

		wp_set_current_user( self::$u['one'] );
		$this->assertStringContainsString( '>none<', do_blocks( $content ) );

		$wp_query->is_preview = false;
		wp_set_current_user( 0 );
		$this->assertStringContainsString( '>none<', do_blocks( $content ) );
	}

	private function request( string $route, array $params = array() ): WP_REST_Response {
		$request = new WP_REST_Request( 'GET', $route );
		$request->set_query_params( $params );
		return rest_do_request( $request );
	}

	public function test_rest_permissions() {
		$authors = '/next-author-loop/v1/authors';
		$this->assertSame( 401, $this->request( $authors )->get_status() );
		wp_set_current_user( self::$u['sub_none'] );
		$this->assertSame( 403, $this->request( $authors )->get_status() );
		$this->assertSame( 403, $this->request( '/next-author-loop/v1/roles' )->get_status() );

		wp_set_current_user( self::$u['five'] );
		$this->assertCount( 5, $this->request( $authors )->get_data() );
		$this->assertCount( 5, $this->request( $authors, array( 'includeWithoutPosts' => 'true' ) )->get_data() );
		$response = $this->request( $authors, array( 'roles' => array( 'author' ) ) );
		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 'rest_user_cannot_view', $response->get_data()['code'] );

		wp_set_current_user( self::$u['one'] );
		$this->assertCount( 3, $this->request( $authors, array( 'roles' => array( 'author' ), 'includeWithoutPosts' => 'true' ) )->get_data() );
		$this->assertSame( 400, $this->request( $authors, array( 'orderBy' => 'bogus' ) )->get_status() );
		$this->assertSame( 400, $this->request( $authors, array( 'avatarSizes' => array( 9999 ) ) )->get_status() );
	}

	public function test_rest_data() {
		wp_set_current_user( self::$u['one'] );
		$response = $this->request( '/next-author-loop/v1/authors', array( 'avatarSizes' => array( 48, 200 ) ) );
		$first    = $response->get_data()[0];
		$this->assertSame( '5', $response->get_headers()['X-WP-Total'] );
		$this->assertSame( array( 'id', 'name', 'description', 'avatars', 'postCount', 'postCountFormatted', 'link' ), array_keys( $first ) );
		$this->assertSame( array( 48, 200 ), array_map( 'intval', array_keys( (array) $first['avatars'] ) ) );
		$this->assertStringContainsString( trim( $first['description'] ), do_blocks( $this->loop() ) );

		$slugs = wp_list_pluck( $this->request( '/next-author-loop/v1/roles' )->get_data(), 'slug' );
		$this->assertContains( 'Shop_Writer', $slugs );
		$this->assertNotContains( 'subscriber', $slugs );
	}

	public function test_block_renderer_cannot_be_given_roles() {
		wp_set_current_user( self::$u['five'] );
		$request = new WP_REST_Request( 'GET', '/wp/v2/block-renderer/next/author-template' );
		$request->set_query_params( array( 'context' => 'edit' ) );
		$response = rest_do_request( $request );
		$this->assertStringNotContainsString( 'none', $response->get_data()['rendered'] );
	}
}
