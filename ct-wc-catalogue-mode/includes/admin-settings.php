<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
    add_submenu_page(
        'woocommerce',
        'Catalogue Mode Settings',
        'Catalogue Mode',
        'manage_woocommerce',
        'ct-catalogue-mode',
        'ct_catalogue_render_settings'
    );
}, 98 );

add_action( 'admin_init', function () {
    register_setting( 'ct_catalogue', 'ct_catalogue_use_variants', [
        'type'              => 'string',
        'sanitize_callback' => fn( $v ) => $v ? '1' : '0',
        'default'           => '1',
    ] );
    register_setting( 'ct_catalogue', 'ct_catalogue_use_enquire', [
        'type'              => 'string',
        'sanitize_callback' => fn( $v ) => $v ? '1' : '0',
        'default'           => '1',
    ] );
    register_setting( 'ct_catalogue', 'ct_catalogue_enquire_shortcode', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => '',
    ] );
} );

function ct_catalogue_render_settings() { ?>
    <div class="wrap">
        <h1>Catalogue Mode Settings</h1>
        <form method="post" action="options.php">
            <?php settings_fields( 'ct_catalogue' ); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Product Variants</th>
                    <td>
                        <label>
                            <input type="checkbox" name="ct_catalogue_use_variants" value="1"
                                <?php checked( '1', get_option( 'ct_catalogue_use_variants', '1' ) ); ?> />
                            Enable variant dropdowns (size, colour, etc.) on product pages
                        </label>
                        <p class="description">When enabled, variant selectors update price and images without allowing purchase.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Enquire Now Button</th>
                    <td>
                        <label>
                            <input type="checkbox" name="ct_catalogue_use_enquire" value="1"
                                <?php checked( '1', get_option( 'ct_catalogue_use_enquire', '1' ) ); ?> />
                            Replace "Add to Cart" with an "Enquire Now" popup button
                        </label>
                        <p class="description">When disabled, no purchase or enquiry button is shown (pure browse-only catalogue).</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Enquiry Form Shortcode</th>
                    <td>
                        <input type="text" name="ct_catalogue_enquire_shortcode" class="regular-text"
                            value="<?php echo esc_attr( get_option( 'ct_catalogue_enquire_shortcode', '' ) ); ?>"
                            placeholder='[contact-form-7 id="123" title="Enquiry"]' />
                        <p class="description">
                            Paste your form shortcode here.<br>
                            CF7: <code>[contact-form-7 id="123"]</code> &nbsp;|&nbsp;
                            WPForms: <code>[wpforms id="123"]</code> &nbsp;|&nbsp;
                            Gravity Forms: <code>[gravityforms id="1"]</code>
                        </p>
                    </td>
                </tr>
            </table>
            <?php submit_button( 'Save Settings' ); ?>
        </form>
    </div>
<?php }
