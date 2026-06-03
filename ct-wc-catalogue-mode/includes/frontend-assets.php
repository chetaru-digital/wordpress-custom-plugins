<?php
// [PHASE-1 ONLY] Remove this file when cart/checkout goes live.
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
    $ct_use_variants = get_option( 'ct_catalogue_use_variants', '1' ) === '1';

    wp_dequeue_style( 'woocommerce-general' );
    wp_dequeue_style( 'woocommerce-layout' );
    wp_dequeue_style( 'woocommerce-smallscreen' );
    wp_dequeue_style( 'woocommerce_frontend_styles' );
    wp_dequeue_style( 'wc-block-style' );
    wp_dequeue_style( 'wc-blocks-style' );

    wp_dequeue_script( 'woocommerce' );
    wp_dequeue_script( 'wc-cart-fragments' );
    wp_dequeue_script( 'wc-add-to-cart' );
    wp_dequeue_script( 'wc-single-product' );
    wp_dequeue_script( 'wc-checkout' );
    wp_dequeue_script( 'wc-address-i18n' );
    wp_dequeue_script( 'wc-password-strength-meter' );
    wp_dequeue_script( 'selectWoo' );
    wp_dequeue_script( 'wc-country-select' );
    wp_dequeue_script( 'wc-credit-card-form' );
    wp_dequeue_script( 'jquery-blockui' );
    wp_dequeue_script( 'js-cookie' );

    if ( ! $ct_use_variants ) {
        wp_dequeue_script( 'wc-add-to-cart-variation' );
        wp_deregister_script( 'wc-add-to-cart-variation' );
    }

    wp_deregister_script( 'wc-cart-fragments' );
    wp_deregister_script( 'wc-add-to-cart' );
}, 99 );
