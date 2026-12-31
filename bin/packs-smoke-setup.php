<?php
/**
 * Fixtures for bin/packs-smoke.mjs, run with `wp eval-file` in the wp-env dev site.
 * Prints JSON. Each part runs only when its plugin is active.
 *
 * @package HitchMCP
 */

$hitchmcp_out = array();

// Polylang: two languages.
if ( function_exists( 'PLL' ) && isset( PLL()->model->languages ) ) {
	foreach ( array( 'en_US', 'fr_FR' ) as $hitchmcp_locale ) {
		if ( ! PLL()->model->languages->get( substr( $hitchmcp_locale, 0, 2 ) ) ) {
			PLL()->model->languages->add(
				array(
					'locale'         => $hitchmcp_locale,
					'no_default_cat' => true,
				)
			);
		}
	}
	PLL()->model->clean_languages_cache();
	$hitchmcp_out['languages'] = pll_languages_list();
}

// ACF: a field group for posts, stored in the database.
if ( function_exists( 'acf_import_field_group' ) && function_exists( 'acf_get_field_group' ) && ! acf_get_field_group( 'group_tp_smoke' ) ) {
	acf_import_field_group(
		array(
			'key'      => 'group_tp_smoke',
			'title'    => 'HitchMCP smoke',
			'fields'   => array(
				array(
					'key'   => 'field_tp_smoke_subtitle',
					'name'  => 'hitchmcp_subtitle',
					'label' => 'Subtitle',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_tp_smoke_rating',
					'name'  => 'hitchmcp_rating',
					'label' => 'Rating',
					'type'  => 'number',
					'min'   => 0,
					'max'   => 10,
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					),
				),
			),
		)
	);
}

// WooCommerce: one processing order with contact and payment data.
if ( function_exists( 'wc_create_order' ) ) {
	$hitchmcp_product = new WC_Product_Simple();
	$hitchmcp_product->set_props(
		array(
			'name'          => 'Smoke mug',
			'regular_price' => '9',
			'status'        => 'publish',
		)
	);
	$hitchmcp_product->save();
	$hitchmcp_order = wc_create_order();
	$hitchmcp_order->set_billing_first_name( 'Smoke' );
	$hitchmcp_order->set_billing_email( 'smoke@example.com' );
	$hitchmcp_order->set_billing_phone( '+1 555 0100' );
	$hitchmcp_order->set_payment_method( 'bacs' );
	$hitchmcp_order->set_transaction_id( 'TX-SMOKE-SECRET' );
	$hitchmcp_order->add_product( $hitchmcp_product, 1 );
	$hitchmcp_order->calculate_totals();
	$hitchmcp_order->set_status( 'processing' );
	$hitchmcp_order->save();
	$hitchmcp_out['order_id'] = $hitchmcp_order->get_id();
}

echo wp_json_encode( $hitchmcp_out );
