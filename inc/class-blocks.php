<?php
/**
 * Blocks
 *
 * @package iconic-woo-wishlists
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Class Iconic_WW_Blocks
 */
class Iconic_WW_Blocks {

	/**
	 * Blocks to override.
	 *
	 * @var array
	 */
	public static $blocks_to_override = array(
		'woocommerce/product-category',
		'woocommerce/product-tag',
		'woocommerce/products-by-attribute',
		'woocommerce/handpicked-products',
		'woocommerce/product-best-sellers',
		'woocommerce/product-new',
		'woocommerce/product-top-rated',
		'woocommerce/product-on-sale',
	);

	/**
	 * Init
	 */
	public static function run() {
		add_filter( 'render_block', array( __CLASS__, 'modify_shop_loop_block_render' ), 15, 3 );
		add_filter( 'render_block', array( __CLASS__, 'modify_single_product_block' ), 20, 3 );
		add_filter( 'woocommerce_blocks_product_grid_item_html', array( __CLASS__, 'modify_product_grid_item_html' ), 10, 3 );
	}

	/**
	 * Insert the add to wishlist button into the 
	 * single product block at the location defined
	 * in the plugin settings.
	 *
	 * @param string   $block_content The block content.
	 * @param array    $block         The full block, including name and attributes.
	 * @param WP_Block $instance      The block instance.
	 * 
	 * @return string
	 */
	public static function modify_single_product_block( $block_content, $block, $block_instance ) {
		if ( is_admin() ) {
			return $block_content;
		}

		$button_position = Iconic_WW_Core_Settings::get_setting( 'buttons_positions_add_to_wishlist' );

		if ( ! $button_position ) {
			return $block_content;
		}

		$setting_to_block_map = array(
			'after_add_to_cart'  => 'woocommerce/add-to-cart-form',
			'after_title'        => 'core/post-title',
			'after_description'  => 'core/post-excerpt',
			'before_description' => 'core/post-excerpt',
		);

		if ( 
			empty( $block['blockName'] ) || 
			( 
				! empty( $setting_to_block_map[ $button_position ] ) && 
				$block['blockName'] !== $setting_to_block_map[ $button_position ]
			)
		) {
			return $block_content;
		}

		// We cannot use the global $post object.
		$product_id = self::get_single_product_block_product_id( get_queried_object() );

		if ( ! $product_id ) {
			return $block_content;
		}

		ob_start();
		Iconic_WW_Products::add_to_wishlist_button( $product_id );
		$button = ob_get_clean();

		if ( str_contains( $button_position, 'before_' ) ) {
			$block_content = $button . $block_content;
		} else {
			$block_content = $block_content . $button;
		}

		return $block_content;
	}

	/**
	 * Modify shop loop block render.
	 * 
	 * Relates to the Query Loop, Products (Beta) and Collections (Beta) blocks.
	 *
	 * @param string   $block_content The block content.
	 * @param array    $block         The full block, including name and attributes.
	 * @param WP_Block $instance      The block instance.
	 * 
	 * @return string
	 */
	public static function modify_shop_loop_block_render( $block_content, $block, $block_instance ) {
		if ( is_admin() ) {
			return $block_content;
		}

		$button_position = Iconic_WW_Core_Settings::get_setting( 'buttons_positions_add_to_wishlist_shop' );

		if ( ! $button_position ) {
			return $block_content;
		}

		$setting_to_block_map = array(
			// Block based shop loops don't have the same
			// element as non-block based loops, so we need
			// to output before the featured image.
			'before_link_shop'       => array(
				'woocommerce/product-image',
				'core/post-featured-image',
			),
			'after_thumbnail_shop'   => array(
				'woocommerce/product-image',
				'core/post-featured-image',
			),
			'after_title_shop'       => array( 'core/post-title' ),
			'after_add_to_cart_shop' => array( 'woocommerce/product-button' ),
		);

		if ( 
			empty( $block['blockName'] ) || 
			( 
				! empty( $setting_to_block_map[ $button_position ] ) && 
				! in_array( $block['blockName'], $setting_to_block_map[ $button_position ] )
			)
		) {
			return $block_content;
		}

		if ( empty( $block_instance->context['postId'] ) ) {
			return $block_content;
		}

		if ( ! empty( $block_instance->context['postType'] ) && 'product' !== $block_instance->context['postType'] ) {
			return $block_content;
		}

		ob_start();
		Iconic_WW_Products::add_to_wishlist_button( $block_instance->context['postId'] );
		$button = ob_get_clean();

		if ( str_contains( $button_position, 'before_' ) ) {
			$block_content = $button . $block_content;
		} else {
			$block_content = $block_content . $button;
		}

		return $block_content;
	}

	/**
	 * Modify product grid item HTML.
	 * 
	 * Add the wishlist button after the product image in the context 
	 * where we cannot modify how a \particular block renders.
	 * 
	 * Relates to the other WC product blocks, excluding Products (Beta), 
	 * Collections (Beta) blocks as well as the Query Loop block.
	 *
	 * @param string $html Product grid item HTML.
	 * @param array $data Product data passed to the template.
	 * @param \WC_Product $product Product object.
	 * 
	 * @return string Updated product grid item HTML.
	 */
	public static function modify_product_grid_item_html( $html, $data, $product ) {
		if ( is_admin() ) {
			return $html;
		}

		$button_position = Iconic_WW_Core_Settings::get_setting( 'buttons_positions_add_to_wishlist_shop' );

		if ( ! $button_position ) {
			return $html;
		}

		ob_start();
		Iconic_WW_Products::add_to_wishlist_button( $product->get_id() );
		$button = ob_get_clean();

		switch ( $button_position ) {
			case 'before_link_shop':
				$pattern = '/<a href=".*?" class="wc-block-grid__product-link">/i';
				break;

			case 'after_thumbnail_shop':
				$pattern = '/<div class="wc-block-grid__product-image">.*?<\/div>/i';
				break;

			case 'after_title_shop':
				$pattern = '/<div class="wc-block-grid__product-title">.*?<\/div>/i';
				break;

			case 'after_add_to_cart_shop':
				$pattern = '/<div class="wp-block-button wc-block-grid__product-add-to-cart">.*?<\/div>/i';
				break;
		}

		$html = preg_replace_callback(
			$pattern,
			function( $matches ) use ( $button, $button_position ) {
				if ( str_contains( $button_position, 'before' ) ) {
					return $button . $matches[0];
				} else {
					return $matches[0] . $button;
				}
			},
			$html
		);
		
		return $html;
	}

	/**
	 * Extract the product ID from the WC single product block.
	 *
	 * @param WP_Post $post WP_Post object instance.
	 * 
	 * @return bool|int
	 */
	public static function get_single_product_block_product_id( $post ) {
		$product_id = false;
 
		if ( $post && has_block( 'woocommerce/single-product', $post ) ) {
			
			foreach( parse_blocks( $post->post_content ) as $block ) {
				if ( 
					'woocommerce/single-product' === $block['blockName'] &&
					! empty( $block['attrs']['productId'] )
				) {
					$product_id = absint( $block['attrs']['productId'] );
					break;
				}
			}
		}

		return $product_id;
	}
}
