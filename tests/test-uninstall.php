<?php
/**
 * Deleting the plugin removes all of its data, and nothing else.
 *
 * @package Reshelfy_For_WooCommerce
 */

/**
 * uninstall.php.
 */
class Test_Uninstall extends Reshelfy_Test_Case {

	public function test_uninstall_removes_items_flags_and_options_but_keeps_products(): void {
		$book                     = $this->make_simple_product();
		list( $tee, $variations ) = $this->make_variable_product();
		$items                    = array(
			$this->add_return_item( $book->get_id() ),
			$this->add_return_item( $book->get_id() ),
			$this->add_return_item( $variations['Blue']->get_id(), array( 'price' => '10.00' ) ),
		);
		update_option( 'reshelfy_version', '1.0.0' );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'reshelfy-for-woocommerce/reshelfy-for-woocommerce.php' );
		}
		require dirname( __DIR__ ) . '/uninstall.php';

		foreach ( $items as $item_id ) {
			$this->assertNull( get_post( $item_id ), "Return item {$item_id} should be deleted." );
		}
		$this->assertSame( '', get_post_meta( $book->get_id(), '_reshelfy_has_returns', true ) );
		$this->assertSame( '', get_post_meta( $tee->get_id(), '_reshelfy_has_returns', true ) );
		$this->assertFalse( get_option( 'reshelfy_version' ) );

		$this->assertNotNull( get_post( $book->get_id() ), 'Original products must survive uninstall.' );
		$this->assertNotNull( get_post( $tee->get_id() ) );
		$this->assertNotNull( get_post( $variations['Blue']->get_id() ) );
	}
}
