<?php
/**
 * Adding return items to the cart, and keeping them out of the catalog and REST API.
 *
 * @package Reshelfy_For_WooCommerce
 */

/**
 * Reshelfy_Security.
 */
class Test_Cart_And_Visibility extends Reshelfy_Test_Case {

	public function set_up(): void {
		parent::set_up();

		// wc_add_notice() needs a session, which WooCommerce only starts on the front end.
		if ( null === WC()->session ) {
			WC()->session = new WC_Session_Handler();
			WC()->session->init();
		}
		wc_clear_notices();
	}

	private function can_add_to_cart( int $product_id ): bool {
		return (bool) apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, 1 );
	}

	public function test_ordinary_products_are_not_affected(): void {
		$this->assertTrue( $this->can_add_to_cart( $this->make_simple_product()->get_id() ) );
	}

	public function test_an_in_stock_item_of_a_published_product_can_be_added(): void {
		$book = $this->make_simple_product();
		$this->assertTrue( $this->can_add_to_cart( $this->add_return_item( $book->get_id() ) ) );
	}

	public function test_a_sold_out_item_cannot_be_added(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );
		Reshelfy_Product::update( $item_id, array( 'quantity' => 0 ) );

		$this->assertFalse( $this->can_add_to_cart( $item_id ) );
	}

	public function test_an_item_of_a_trashed_product_cannot_be_added(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );
		wp_trash_post( $book->get_id() );

		$this->assertFalse( $this->can_add_to_cart( $item_id ) );
	}

	public function test_an_item_of_an_unpublished_product_cannot_be_added(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );
		wp_update_post( array( 'ID' => $book->get_id(), 'post_status' => 'draft' ) );

		$this->assertFalse( $this->can_add_to_cart( $item_id ) );
	}

	public function test_an_item_of_a_variation_whose_variable_product_is_unpublished_cannot_be_added(): void {
		list( $tee, $variations ) = $this->make_variable_product();
		$item_id                  = $this->add_return_item( $variations['Red']->get_id(), array( 'price' => '15.00' ) );

		// The variable product goes to draft, while its variation stays published.
		wp_update_post( array( 'ID' => $tee->get_id(), 'post_status' => 'draft' ) );
		$this->assertSame( 'publish', get_post_status( $variations['Red']->get_id() ) );

		$this->assertFalse( $this->can_add_to_cart( $item_id ) );
	}

	public function test_items_are_left_out_of_shop_queries(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );

		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => apply_filters( 'woocommerce_product_query_meta_query', array() ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			)
		);

		$this->assertContains( $book->get_id(), $ids );
		$this->assertNotContains( $item_id, $ids );
	}

	public function test_items_are_left_out_of_the_rest_api_product_list(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );

		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wc/v3/products' ) );
		$ids      = wp_list_pluck( $response->get_data(), 'id' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertContains( $book->get_id(), $ids );
		$this->assertNotContains( $item_id, $ids );
	}

	public function test_a_direct_rest_api_read_of_an_item_returns_404(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id() );

		$item_response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wc/v3/products/' . $item_id ) );
		$book_response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wc/v3/products/' . $book->get_id() ) );

		$this->assertSame( 404, $item_response->get_status() );
		$this->assertSame( 'reshelfy_return_item_hidden', $item_response->as_error()->get_error_code() );
		$this->assertSame( 200, $book_response->get_status() );
	}

	public function test_the_condition_and_note_are_shown_in_the_cart(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id(), array( 'condition' => 'like_new', 'condition_note' => 'Still sealed.' ) );

		$data   = apply_filters( 'woocommerce_get_item_data', array(), array( 'product_id' => $item_id ) );
		$values = wp_list_pluck( $data, 'value' );

		$this->assertContains( 'Like New', $values );
		$this->assertContains( 'Still sealed.', $values );
	}
}
