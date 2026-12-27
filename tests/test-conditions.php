<?php
/**
 * Condition grades and the reshelfy_conditions filter.
 *
 * @package Reshelfy_For_WooCommerce
 */

/**
 * Conditions.
 */
class Test_Conditions extends Reshelfy_Test_Case {

	private function filter_conditions( callable $callback ): void {
		add_filter( 'reshelfy_conditions', $callback );
		Reshelfy_Product::init();
	}

	public function test_the_four_built_in_grades_are_offered(): void {
		$this->assertSame( array( 'like_new', 'very_good', 'good', 'acceptable' ), array_keys( Reshelfy_Product::$conditions ) );
	}

	public function test_the_readme_example_works(): void {
		$this->filter_conditions(
			function ( $conditions ) {
				$conditions['like_new']    = 'Open box';
				$conditions['refurbished'] = 'Refurbished';
				unset( $conditions['acceptable'] );
				return $conditions;
			}
		);

		$this->assertSame( array( 'like_new', 'very_good', 'good', 'refurbished' ), array_keys( Reshelfy_Product::$conditions ) );
		$this->assertSame( 'Open box', Reshelfy_Product::get_condition_label( 'like_new' ) );
		$this->assertSame( 'Refurbished', Reshelfy_Product::get_condition_label( 'refurbished' ) );
	}

	public function test_a_removed_condition_cannot_be_used_for_new_items(): void {
		$this->filter_conditions(
			function ( $conditions ) {
				unset( $conditions['acceptable'] );
				return $conditions;
			}
		);

		$book = $this->make_simple_product();
		$this->assertRefusedWith( 'invalid_condition', Reshelfy_Product::create( $book->get_id(), array( 'condition' => 'acceptable', 'price' => '4' ) ) );
	}

	public function test_an_existing_item_keeps_its_removed_condition_and_label(): void {
		$book    = $this->make_simple_product();
		$item_id = $this->add_return_item( $book->get_id(), array( 'condition' => 'acceptable' ) );

		$this->filter_conditions(
			function ( $conditions ) {
				unset( $conditions['acceptable'] );
				return $conditions;
			}
		);

		$this->assertSame( 'Acceptable', Reshelfy_Product::get_condition_label( 'acceptable' ) );

		// Editing its price leaves the retired condition in place.
		$this->assertTrue( Reshelfy_Product::update( $item_id, array( 'condition' => 'acceptable', 'price' => '3.00' ) ) );
		$this->assertSame( 'acceptable', get_post_meta( $item_id, '_reshelfy_condition', true ) );
	}

	public function test_an_unknown_custom_condition_gets_a_label_from_its_key(): void {
		$this->assertSame( 'Mint custom', Reshelfy_Product::get_condition_label( 'mint_custom' ) );
	}

	public function test_unusable_filter_output_is_cleaned_up(): void {
		$this->filter_conditions(
			function ( $conditions ) {
				$conditions['']       = 'No key';
				$conditions['empty']  = '';
				$conditions['array']  = array( 'not', 'text' );
				$conditions['Mixed!'] = '<b>Bold</b>';
				return $conditions;
			}
		);

		$this->assertArrayNotHasKey( '', Reshelfy_Product::$conditions );
		$this->assertArrayNotHasKey( 'empty', Reshelfy_Product::$conditions );
		$this->assertArrayNotHasKey( 'array', Reshelfy_Product::$conditions );
		$this->assertSame( 'Bold', Reshelfy_Product::$conditions['mixed'] );
	}

	public function test_a_filter_that_returns_nothing_usable_falls_back_to_the_defaults(): void {
		$this->filter_conditions( fn() => 'not an array' );
		$this->assertSame( Reshelfy_Product::default_conditions(), Reshelfy_Product::$conditions );

		$this->filter_conditions( fn() => array( '' => '' ) );
		$this->assertSame( Reshelfy_Product::default_conditions(), Reshelfy_Product::$conditions );
	}
}
