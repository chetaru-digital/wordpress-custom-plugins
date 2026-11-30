<?php
defined( 'ABSPATH' ) || exit;

const CHETARU_GB_OPTION = 'chetaru_gb_settings';

/**
 * Top-level blocks that can be switched off. Child blocks follow their parent.
 */
function chetaru_gb_block_catalogue() {
	return array(
		'section'           => __( 'Section', 'ct-gutenberg-blocks' ),
		'hero'              => __( 'Hero', 'ct-gutenberg-blocks' ),
		'cta'               => __( 'Call to Action', 'ct-gutenberg-blocks' ),
		'buttons'           => __( 'Buttons', 'ct-gutenberg-blocks' ),
		'divider'           => __( 'Spacer / Divider', 'ct-gutenberg-blocks' ),
		'icon-box'          => __( 'Icon Box', 'ct-gutenberg-blocks' ),
		'testimonial'       => __( 'Testimonial', 'ct-gutenberg-blocks' ),
		'accordion'         => __( 'Accordion / FAQ', 'ct-gutenberg-blocks' ),
		'tabs'              => __( 'Tabs', 'ct-gutenberg-blocks' ),
		'pricing-card'      => __( 'Pricing Card', 'ct-gutenberg-blocks' ),
		'counter'           => __( 'Counter', 'ct-gutenberg-blocks' ),
		'team-member'       => __( 'Team Member', 'ct-gutenberg-blocks' ),
		'post-grid'         => __( 'Post Grid', 'ct-gutenberg-blocks' ),
		'breadcrumbs'       => __( 'Breadcrumbs', 'ct-gutenberg-blocks' ),
		'table-of-contents' => __( 'Table of Contents', 'ct-gutenberg-blocks' ),
	);
}

/**
 * Child block => parent block slug.
 */
function chetaru_gb_child_blocks() {
	return array(
		'button'         => 'buttons',
		'accordion-item' => 'accordion',
		'tab'            => 'tabs',
	);
}

/**
 * Font choices. 'google' is the Google Fonts family name, or '' for local/system stacks.
 */
function chetaru_gb_fonts() {
	return array(
		'inherit'          => array( 'label' => __( 'Theme font', 'ct-gutenberg-blocks' ), 'stack' => '', 'google' => '' ),
		'system'           => array( 'label' => 'System UI', 'stack' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif', 'google' => '' ),
		'georgia'          => array( 'label' => 'Georgia (serif)', 'stack' => 'Georgia, "Times New Roman", serif', 'google' => '' ),
		'inter'            => array( 'label' => 'Inter', 'stack' => '"Inter", system-ui, sans-serif', 'google' => 'Inter' ),
		'roboto'           => array( 'label' => 'Roboto', 'stack' => '"Roboto", system-ui, sans-serif', 'google' => 'Roboto' ),
		'open-sans'        => array( 'label' => 'Open Sans', 'stack' => '"Open Sans", system-ui, sans-serif', 'google' => 'Open Sans' ),
		'lato'             => array( 'label' => 'Lato', 'stack' => '"Lato", system-ui, sans-serif', 'google' => 'Lato' ),
		'montserrat'       => array( 'label' => 'Montserrat', 'stack' => '"Montserrat", system-ui, sans-serif', 'google' => 'Montserrat' ),
		'poppins'          => array( 'label' => 'Poppins', 'stack' => '"Poppins", system-ui, sans-serif', 'google' => 'Poppins' ),
		'dm-sans'          => array( 'label' => 'DM Sans', 'stack' => '"DM Sans", system-ui, sans-serif', 'google' => 'DM Sans' ),
		'nunito'           => array( 'label' => 'Nunito', 'stack' => '"Nunito", system-ui, sans-serif', 'google' => 'Nunito' ),
		'playfair-display' => array( 'label' => 'Playfair Display (serif)', 'stack' => '"Playfair Display", Georgia, serif', 'google' => 'Playfair Display' ),
		'merriweather'     => array( 'label' => 'Merriweather (serif)', 'stack' => '"Merriweather", Georgia, serif', 'google' => 'Merriweather' ),
		'lora'             => array( 'label' => 'Lora (serif)', 'stack' => '"Lora", Georgia, serif', 'google' => 'Lora' ),
	);
}

/**
 * Colour tokens exposed as CSS custom properties (--ct-gb-<key with dashes>).
 */
function chetaru_gb_color_tokens() {
	return array(
		'primary'          => array( __( 'Primary / accent', 'ct-gutenberg-blocks' ), '#1d4ed8' ),
		'primary_contrast' => array( __( 'Text on primary', 'ct-gutenberg-blocks' ), '#ffffff' ),
		'dark'             => array( __( 'Dark (hero, secondary buttons)', 'ct-gutenberg-blocks' ), '#0f172a' ),
		'text'             => array( __( 'Body text', 'ct-gutenberg-blocks' ), '#1e293b' ),
		'muted'            => array( __( 'Muted text', 'ct-gutenberg-blocks' ), '#64748b' ),
		'border'           => array( __( 'Borders', 'ct-gutenberg-blocks' ), '#e2e8f0' ),
		'surface'          => array( __( 'Card background', 'ct-gutenberg-blocks' ), '#ffffff' ),
		'surface_alt'      => array( __( 'Alternate background', 'ct-gutenberg-blocks' ), '#f8fafc' ),
	);
}

function chetaru_gb_default_settings() {
	$colors = array();
	foreach ( chetaru_gb_color_tokens() as $key => $token ) {
		$colors[ $key ] = $token[1];
	}
	return array(
		'color_mode'        => 'inherit',  // inherit | custom
		'colors'            => $colors,
		'font_mode'         => 'inherit',  // inherit | custom
		'font_body'         => 'inherit',
		'font_heading'      => 'inherit',
		'heading_weight'    => '700',
		'google_fonts'      => 1,
		'radius'            => 12,
		'asset_mode'        => 'plugin',   // plugin | custom (handle it myself)
		'load_js'           => 1,
		'disabled_blocks'   => array(),
	);
}

function chetaru_gb_get_settings() {
	static $cache = null;
	if ( null === $cache ) {
		$saved = get_option( CHETARU_GB_OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$def   = chetaru_gb_default_settings();
		$cache = array_merge( $def, $saved );
		$cache['colors'] = array_merge( $def['colors'], is_array( $cache['colors'] ) ? $cache['colors'] : array() );
	}
	return $cache;
}

// qa-ignore: idempotent — re-sanitizing its own output keeps disabled_blocks (see branch below).
function chetaru_gb_sanitize_settings( $input ) {
	$def = chetaru_gb_default_settings();
	$in  = is_array( $input ) ? $input : array();
	$out = array();

	$out['color_mode'] = chetaru_gb_choice( isset( $in['color_mode'] ) ? $in['color_mode'] : '', array( 'inherit', 'custom' ), 'inherit' );
	$out['colors']     = array();
	foreach ( $def['colors'] as $key => $fallback ) {
		$value                = isset( $in['colors'][ $key ] ) ? sanitize_hex_color( $in['colors'][ $key ] ) : '';
		$out['colors'][ $key ] = $value ? $value : $fallback;
	}

	$fonts               = chetaru_gb_fonts();
	$out['font_mode']    = chetaru_gb_choice( isset( $in['font_mode'] ) ? $in['font_mode'] : '', array( 'inherit', 'custom' ), 'inherit' );
	$out['font_body']    = isset( $in['font_body'], $fonts[ $in['font_body'] ] ) ? $in['font_body'] : 'inherit';
	$out['font_heading'] = isset( $in['font_heading'], $fonts[ $in['font_heading'] ] ) ? $in['font_heading'] : 'inherit';
	$out['heading_weight'] = chetaru_gb_choice( isset( $in['heading_weight'] ) ? (string) $in['heading_weight'] : '', array( '400', '500', '600', '700', '800' ), '700' );
	$out['google_fonts'] = empty( $in['google_fonts'] ) ? 0 : 1;

	$out['radius'] = isset( $in['radius'] ) ? max( 0, min( 40, (int) $in['radius'] ) ) : 12;

	$out['asset_mode'] = chetaru_gb_choice( isset( $in['asset_mode'] ) ? $in['asset_mode'] : '', array( 'plugin', 'custom' ), 'plugin' );
	$out['load_js']    = empty( $in['load_js'] ) ? 0 : 1;

	// Must be idempotent: on the first save core runs this callback twice (update_option ->
	// add_option, core #21989), the second time on its own output, which has no enabled_blocks.
	$catalogue = array_keys( chetaru_gb_block_catalogue() );
	if ( isset( $in['enabled_blocks'] ) || ! empty( $in['blocks_submitted'] ) ) {
		// Form submission ("blocks_submitted" marker makes "untick everything" detectable).
		$enabled                = isset( $in['enabled_blocks'] ) ? array_map( 'sanitize_key', (array) $in['enabled_blocks'] ) : array();
		$out['disabled_blocks'] = array_values( array_diff( $catalogue, $enabled ) );
	} elseif ( isset( $in['disabled_blocks'] ) && is_array( $in['disabled_blocks'] ) ) {
		// Already-sanitized value (second pass, or programmatic update_option()).
		$out['disabled_blocks'] = array_values( array_intersect( $catalogue, array_map( 'sanitize_key', $in['disabled_blocks'] ) ) );
	} else {
		$out['disabled_blocks'] = array();
	}

	return $out;
}

function chetaru_gb_settings_menu() {
	$hook = add_options_page(
		__( 'Chetaru Blocks', 'ct-gutenberg-blocks' ),
		__( 'Chetaru Blocks', 'ct-gutenberg-blocks' ),
		'manage_options',
		'ct-gutenberg-blocks',
		'chetaru_gb_render_settings_page'
	);
	add_action( 'admin_print_scripts-' . $hook, 'chetaru_gb_settings_assets' );
}

function chetaru_gb_settings_assets() {
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	wp_add_inline_script(
		'wp-color-picker',
		'jQuery(function($){'
		. '$(".ct-gb-color").wpColorPicker();'
		. 'function sync(){$("[data-ct-show]").each(function(){var p=$(this).data("ct-show").split("=");$(this).toggle($("input[name=\'chetaru_gb_settings["+p[0]+"]\']:checked").val()===p[1]);});}'
		. '$("input[type=radio]").on("change",sync);sync();'
		. '});'
	);
}

function chetaru_gb_settings_init() {
	register_setting(
		'chetaru_gb',
		CHETARU_GB_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'chetaru_gb_sanitize_settings',
			'default'           => chetaru_gb_default_settings(),
		)
	);
}

function chetaru_gb_settings_link( $links ) {
	array_unshift(
		$links,
		sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'options-general.php?page=ct-gutenberg-blocks' ) ), esc_html__( 'Settings', 'ct-gutenberg-blocks' ) )
	);
	return $links;
}

function chetaru_gb_radio( $name, $value, $current, $label, $help = '' ) {
	printf(
		'<label style="display:block;margin-bottom:6px"><input type="radio" name="%1$s[%2$s]" value="%3$s" %4$s> <strong>%5$s</strong>%6$s</label>',
		esc_attr( CHETARU_GB_OPTION ),
		esc_attr( $name ),
		esc_attr( $value ),
		checked( $current, $value, false ),
		esc_html( $label ),
		$help ? '<br><span class="description" style="margin-left:24px">' . esc_html( $help ) . '</span>' : ''
	);
}

function chetaru_gb_font_select( $name, $current ) {
	printf( '<select name="%s[%s]">', esc_attr( CHETARU_GB_OPTION ), esc_attr( $name ) );
	foreach ( chetaru_gb_fonts() as $key => $font ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $current, $key, false ), esc_html( $font['label'] ) );
	}
	echo '</select>';
}

function chetaru_gb_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s   = chetaru_gb_get_settings();
	$opt = CHETARU_GB_OPTION;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Gutenberg Blocks by Chetaru', 'ct-gutenberg-blocks' ); ?></h1>
		<p><?php esc_html_e( 'Global design and performance options for all Chetaru blocks. Individual blocks can still override colours and spacing in the editor.', 'ct-gutenberg-blocks' ); ?></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'chetaru_gb' ); ?>

			<h2 class="title"><?php esc_html_e( 'Colour scheme', 'ct-gutenberg-blocks' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Colours', 'ct-gutenberg-blocks' ); ?></th>
					<td>
						<?php
						chetaru_gb_radio( 'color_mode', 'inherit', $s['color_mode'], __( 'Adapt to theme', 'ct-gutenberg-blocks' ), __( 'Uses the theme.json palette (primary, contrast, base…) when the theme defines one, with neutral fallbacks.', 'ct-gutenberg-blocks' ) );
						chetaru_gb_radio( 'color_mode', 'custom', $s['color_mode'], __( 'Custom colour scheme', 'ct-gutenberg-blocks' ) );
						?>
					</td>
				</tr>
				<?php foreach ( chetaru_gb_color_tokens() as $key => $token ) : ?>
					<tr data-ct-show="color_mode=custom">
						<th scope="row"><?php echo esc_html( $token[0] ); ?></th>
						<td><input type="text" class="ct-gb-color" name="<?php echo esc_attr( $opt ); ?>[colors][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s['colors'][ $key ] ); ?>" data-default-color="<?php echo esc_attr( $token[1] ); ?>"></td>
					</tr>
				<?php endforeach; ?>
			</table>

			<h2 class="title"><?php esc_html_e( 'Typography', 'ct-gutenberg-blocks' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Fonts', 'ct-gutenberg-blocks' ); ?></th>
					<td>
						<?php
						chetaru_gb_radio( 'font_mode', 'inherit', $s['font_mode'], __( 'Adapt to theme fonts', 'ct-gutenberg-blocks' ), __( 'Blocks inherit the font family and heading styles of your theme.', 'ct-gutenberg-blocks' ) );
						chetaru_gb_radio( 'font_mode', 'custom', $s['font_mode'], __( 'Set fonts for blocks', 'ct-gutenberg-blocks' ) );
						?>
					</td>
				</tr>
				<tr data-ct-show="font_mode=custom">
					<th scope="row"><?php esc_html_e( 'Body font', 'ct-gutenberg-blocks' ); ?></th>
					<td><?php chetaru_gb_font_select( 'font_body', $s['font_body'] ); ?></td>
				</tr>
				<tr data-ct-show="font_mode=custom">
					<th scope="row"><?php esc_html_e( 'Heading font', 'ct-gutenberg-blocks' ); ?></th>
					<td><?php chetaru_gb_font_select( 'font_heading', $s['font_heading'] ); ?></td>
				</tr>
				<tr data-ct-show="font_mode=custom">
					<th scope="row"><?php esc_html_e( 'Heading weight', 'ct-gutenberg-blocks' ); ?></th>
					<td>
						<select name="<?php echo esc_attr( $opt ); ?>[heading_weight]">
							<?php foreach ( array( '400', '500', '600', '700', '800' ) as $w ) : ?>
								<option value="<?php echo esc_attr( $w ); ?>" <?php selected( $s['heading_weight'], $w ); ?>><?php echo esc_html( $w ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr data-ct-show="font_mode=custom">
					<th scope="row"><?php esc_html_e( 'Google Fonts', 'ct-gutenberg-blocks' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[google_fonts]" value="1" <?php checked( $s['google_fonts'], 1 ); ?>> <?php esc_html_e( 'Load selected Google Fonts from fonts.googleapis.com', 'ct-gutenberg-blocks' ); ?></label>
						<p class="description"><?php esc_html_e( 'Untick if the font is already loaded by your theme or self-hosted (GDPR). Only loaded on pages that use a Chetaru block.', 'ct-gutenberg-blocks' ); ?></p>
					</td>
				</tr>
			</table>

			<h2 class="title"><?php esc_html_e( 'Shape', 'ct-gutenberg-blocks' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ct-gb-radius"><?php esc_html_e( 'Corner radius (px)', 'ct-gutenberg-blocks' ); ?></label></th>
					<td><input id="ct-gb-radius" type="number" min="0" max="40" class="small-text" name="<?php echo esc_attr( $opt ); ?>[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>"></td>
				</tr>
			</table>

			<h2 class="title"><?php esc_html_e( 'Assets & performance', 'ct-gutenberg-blocks' ); ?></h2>
			<p><?php esc_html_e( 'Assets are always loaded per block: a page that uses only the Accordion loads only the Accordion CSS/JS. Pages without Chetaru blocks load nothing.', 'ct-gutenberg-blocks' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Styles', 'ct-gutenberg-blocks' ); ?></th>
					<td>
						<?php
						chetaru_gb_radio( 'asset_mode', 'plugin', $s['asset_mode'], __( 'Plugin loads block CSS (recommended)', 'ct-gutenberg-blocks' ) );
						chetaru_gb_radio( 'asset_mode', 'custom', $s['asset_mode'], __( 'Handle it myself', 'ct-gutenberg-blocks' ), __( 'No frontend CSS is loaded by the plugin (no block CSS, colour or font variables, no Google Fonts). Style the blocks from your theme. The editor keeps the default styles.', 'ct-gutenberg-blocks' ) );
						?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Scripts', 'ct-gutenberg-blocks' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[load_js]" value="1" <?php checked( $s['load_js'], 1 ); ?>> <?php esc_html_e( 'Load block JavaScript', 'ct-gutenberg-blocks' ); ?></label>
						<p class="description"><?php esc_html_e( 'Only Tabs, Accordion (one-open-at-a-time), Counter and Table of Contents ship JS (each under 2 KB, deferred, no jQuery). Untick only if you provide your own scripts — Tabs need JS to switch panels.', 'ct-gutenberg-blocks' ); ?></p>
					</td>
				</tr>
			</table>

			<h2 class="title"><?php esc_html_e( 'Blocks', 'ct-gutenberg-blocks' ); ?></h2>
			<p><?php esc_html_e( 'Untick blocks you do not use to hide them from the inserter.', 'ct-gutenberg-blocks' ); ?></p>
			<fieldset style="columns:3;max-width:720px">
				<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[blocks_submitted]" value="1">
				<?php foreach ( chetaru_gb_block_catalogue() as $slug => $label ) : ?>
					<label style="display:block;margin-bottom:6px"><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[enabled_blocks][]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( ! in_array( $slug, $s['disabled_blocks'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</fieldset>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
