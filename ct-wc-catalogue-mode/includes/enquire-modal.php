<?php
// [PHASE-1 ONLY] Remove this file when Phase 2 cart goes live.
defined( 'ABSPATH' ) || exit;

// Always remove Add to Cart in catalogue mode
add_action( 'woocommerce_init', function () {
    remove_action( 'woocommerce_after_shop_loop_item',    'woocommerce_template_loop_add_to_cart', 10 );
    remove_action( 'woocommerce_single_product_summary',  'woocommerce_template_single_add_to_cart', 30 );
} );

if ( get_option( 'ct_catalogue_use_enquire', '1' ) !== '1' ) {
    return;
}

// Shop/archive loop button
add_action( 'woocommerce_after_shop_loop_item', function () {
    global $product;
    if ( ! $product instanceof WC_Product ) {
        return;
    }
    printf(
        '<button type="button" class="button ct-enquire-btn" data-product="%s">Enquire Now</button>',
        esc_attr( $product->get_name() )
    );
}, 10 );

// Single product page button (after variant dropdowns)
add_action( 'woocommerce_single_product_summary', function () {
    global $product;
    if ( ! $product instanceof WC_Product ) {
        return;
    }
    printf(
        '<div class="ct-enquire-wrap"><button type="button" class="button alt ct-enquire-btn" data-product="%s">Enquire Now</button></div>',
        esc_attr( $product->get_name() )
    );
}, 31 );

// Modal HTML + CSS + JS
add_action( 'wp_footer', function () {

    if ( ! function_exists( 'is_woocommerce' ) || ( ! is_woocommerce() && ! is_shop() ) ) return;

    $shortcode   = get_option( 'ct_catalogue_enquire_shortcode', '' );
    $use_variants = get_option( 'ct_catalogue_use_variants', '1' ) === '1';
    global $product;
    $is_variable = $use_variants && $product instanceof WC_Product && 'variable' === $product->get_type();
    ?>

    <!-- CT Enquire Now Modal -->
    <div id="ct-enquire-overlay" role="dialog" aria-modal="true" aria-labelledby="ct-modal-title" style="display:none;">
        <div id="ct-enquire-modal">
            <button id="ct-modal-close" aria-label="Close">&times;</button>
            <h3 id="ct-modal-title" class="ct-modal-heading"></h3>
            <div id="ct-modal-form">
                <?php
                if ( $shortcode ) {
                    echo do_shortcode( $shortcode );
                } else {
                    echo '<p style="color:#c00;">No enquiry form shortcode set. Go to <a href="' . esc_url( admin_url( 'admin.php?page=ct-catalogue-mode' ) ) . '">WooCommerce → Catalogue Mode</a> to configure it.</p>';
                }
                ?>
            </div>
        </div>
    </div>

    <style>
    #ct-enquire-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,.55);
        z-index: 99999;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    #ct-enquire-modal {
        background: #fff;
        border-radius: 6px;
        padding: 32px 36px;
        max-width: 520px;
        width: 92%;
        max-height: 90vh;
        overflow-y: auto;
        position: relative;
        box-shadow: 0 8px 32px rgba(0,0,0,.18);
    }
    #ct-modal-close {
        position: absolute;
        top: 12px;
        right: 16px;
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        line-height: 1;
        color: #555;
    }
    .ct-modal-heading {
        margin: 0 0 16px;
        font-size: 1.15em;
        word-break: break-word;
    }
    </style>

    <script>
    (function () {
        var overlay  = document.getElementById( 'ct-enquire-overlay' );
        var heading  = document.getElementById( 'ct-modal-title' );
        var closeBtn = document.getElementById( 'ct-modal-close' );

        function openModal( productName ) {
            heading.textContent = productName;
            var field = overlay.querySelector( 'input[name*="product"], input[name*="enquiry_product"]' );
            if ( field ) field.value = productName;
            overlay.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            closeBtn.focus();
        }

        function closeModal() {
            overlay.style.display = 'none';
            document.body.style.overflow = '';
        }

        document.addEventListener( 'click', function ( e ) {
            var btn = e.target.closest( '.ct-enquire-btn' );
            if ( ! btn ) return;
            var name = btn.dataset.product || '';

            <?php if ( $is_variable ) : ?>
            var varForm = document.querySelector( 'form.variations_form' );
            if ( varForm ) {
                var selected = [];
                varForm.querySelectorAll( 'table.variations select' ).forEach( function ( sel ) {
                    if ( sel.value ) selected.push( sel.value );
                } );
                if ( selected.length ) name += ' (' + selected.join( ', ' ) + ')';
            }
            <?php endif; ?>

            openModal( name );
        } );

        overlay.addEventListener( 'click', function ( e ) {
            if ( e.target === overlay ) closeModal();
        } );
        closeBtn.addEventListener( 'click', closeModal );
        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'Escape' && overlay.style.display !== 'none' ) closeModal();
        } );
    })();
    </script>
    <?php
} );
