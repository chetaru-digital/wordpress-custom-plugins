<?php
// [PHASE-1 ONLY] Remove this file when cart/checkout goes live.
defined( 'ABSPATH' ) || exit;

// Cart fragments – stop AJAX polling
add_filter( 'woocommerce_cart_fragments_params', '__return_false', 99 );

// Session – don't create sessions for catalogue visitors
add_filter( 'woocommerce_persistent_cart_enabled', '__return_false' );
add_filter( 'woocommerce_session_handler', fn( $h ) => 'WC_Session_Handler' );
add_action( 'woocommerce_set_cart_cookies', '__return_false', 1 );

// Purchasing – hiding the buttons is not enough: ?add-to-cart=ID, the Store API
// (/wc/store/v1/cart/add-item) and block templates all honour is_purchasable().
add_filter( 'woocommerce_is_purchasable',           '__return_false', 99 );
add_filter( 'woocommerce_variation_is_purchasable', '__return_false', 99 );

// Emails – disable all transactional emails
add_filter( 'woocommerce_email_classes', fn() => [] );
add_filter( 'woocommerce_email_actions',  fn() => [] );

// REST API – remove WooCommerce REST endpoints
add_filter( 'woocommerce_rest_api_get_rest_namespaces', fn() => [] );

// Payment gateways – remove all
add_filter( 'woocommerce_payment_gateways', fn() => [] );

// Shipping – disable calculation
add_filter( 'woocommerce_shipping_enabled', '__return_false' );

// Stock management – disable checks/updates; always show as in-stock
add_filter( 'woocommerce_manage_stock',          '__return_false' );
add_filter( 'woocommerce_product_is_in_stock',   '__return_true' );
