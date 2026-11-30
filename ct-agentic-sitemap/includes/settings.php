<?php
/**
 * Agentic Sitemap Settings Page
 *
 * @package Chetaru_Agentic_Sitemap
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register settings and add options page
 */
function agentic_sitemap_admin_init() {
	register_setting(
		'agentic_sitemap_settings',
		'agentic_sitemap_options',
		[
			'type'              => 'array',
			'sanitize_callback' => 'agentic_sitemap_sanitize_options',
			'show_in_rest'      => false,
		]
	);

	add_settings_section(
		'agentic_sitemap_main',
		'Site Information',
		'agentic_sitemap_section_callback',
		'agentic_sitemap_settings'
	);

	add_settings_field(
		'agentic_sitemap_about_text',
		'About Your Site',
		'agentic_sitemap_field_about_text',
		'agentic_sitemap_settings',
		'agentic_sitemap_main'
	);

	add_settings_field(
		'agentic_sitemap_contact_email',
		'Contact Email',
		'agentic_sitemap_field_contact_email',
		'agentic_sitemap_settings',
		'agentic_sitemap_main'
	);

	add_settings_field(
		'agentic_sitemap_industries_text',
		'Industries Served',
		'agentic_sitemap_field_industries_text',
		'agentic_sitemap_settings',
		'agentic_sitemap_main'
	);

	add_settings_field(
		'agentic_sitemap_blog_slug',
		'Blog URL Slug',
		'agentic_sitemap_field_blog_slug',
		'agentic_sitemap_settings',
		'agentic_sitemap_main'
	);

	add_settings_field(
		'agentic_sitemap_products_slug',
		'Products URL Slug',
		'agentic_sitemap_field_products_slug',
		'agentic_sitemap_settings',
		'agentic_sitemap_main'
	);

	add_settings_field(
		'agentic_sitemap_products_post_type',
		'Products Post Type',
		'agentic_sitemap_field_products_post_type',
		'agentic_sitemap_settings',
		'agentic_sitemap_main'
	);

	add_settings_field(
		'agentic_sitemap_enable_products',
		'Enable Products Listing',
		'agentic_sitemap_field_enable_products',
		'agentic_sitemap_settings',
		'agentic_sitemap_main'
	);

	if ( function_exists( 'icl_get_languages' ) ) {
		add_settings_field(
			'agentic_sitemap_enable_wpml',
			'WPML Multilanguage Support',
			'agentic_sitemap_field_enable_wpml',
			'agentic_sitemap_settings',
			'agentic_sitemap_main'
		);
	}

	// Handle flush rewrite rules action
	if ( isset( $_POST['agentic_sitemap_flush_rewrite'] ) && current_user_can( 'manage_options' ) && check_admin_referer( 'agentic_sitemap_flush_nonce' ) ) {
		flush_rewrite_rules();
		add_settings_error( 'agentic_sitemap_messages', 'agentic_sitemap_message', __( 'Rewrite rules flushed successfully.', 'ct-agentic-sitemap' ), 'success' );
	}
}
add_action( 'admin_init', 'agentic_sitemap_admin_init' );

/**
 * Add options page under Settings
 */
function agentic_sitemap_admin_menu() {
	add_options_page(
		'Agentic Sitemap',
		'Agentic Sitemap',
		'manage_options',
		'agentic-sitemap',
		'agentic_sitemap_options_page'
	);
}
add_action( 'admin_menu', 'agentic_sitemap_admin_menu' );

/**
 * Settings section callback
 */
function agentic_sitemap_section_callback() {
	echo 'Configure the content and behavior of your agentic discovery files.';
}

/**
 * Field callbacks
 */
function agentic_sitemap_field_about_text() {
	$options = get_option( 'agentic_sitemap_options', [] );
	$value   = isset( $options['about_text'] ) ? $options['about_text'] : '';
	?>
	<textarea name="agentic_sitemap_options[about_text]" rows="6" cols="80" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
	<p class="description">A brief paragraph describing your company, products, and services. This appears in llms.txt.</p>
	<?php
}

function agentic_sitemap_field_contact_email() {
	$options = get_option( 'agentic_sitemap_options', [] );
	$value   = isset( $options['contact_email'] ) ? $options['contact_email'] : '';
	?>
	<input type="email" name="agentic_sitemap_options[contact_email]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
	<p class="description">Email address for AI agents and LLMs to contact you (included in all discovery files).</p>
	<?php
}

function agentic_sitemap_field_industries_text() {
	$options = get_option( 'agentic_sitemap_options', [] );
	$value   = isset( $options['industries_text'] ) ? $options['industries_text'] : '';
	?>
	<textarea name="agentic_sitemap_options[industries_text]" rows="4" cols="80" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
	<p class="description">List the industries you serve (comma-separated or one per line). Appears in llms.txt.</p>
	<?php
}

function agentic_sitemap_field_blog_slug() {
	$options = get_option( 'agentic_sitemap_options', [] );
	$value   = isset( $options['blog_slug'] ) ? $options['blog_slug'] : 'blog';
	?>
	<input type="text" name="agentic_sitemap_options[blog_slug]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
	<p class="description">URL slug for your blog. Default: <code>blog</code>. Used in discovery files.</p>
	<?php
}

function agentic_sitemap_field_products_slug() {
	$options = get_option( 'agentic_sitemap_options', [] );
	$value   = isset( $options['products_slug'] ) ? $options['products_slug'] : 'product';
	?>
	<input type="text" name="agentic_sitemap_options[products_slug]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
	<p class="description">URL slug for your products. Default: <code>product</code>. Used in discovery files.</p>
	<?php
}

function agentic_sitemap_field_products_post_type() {
	$options = get_option( 'agentic_sitemap_options', [] );
	$value   = isset( $options['products_post_type'] ) ? $options['products_post_type'] : 'product';
	?>
	<input type="text" name="agentic_sitemap_options[products_post_type]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
	<p class="description">WordPress post type for products. Default: <code>product</code> (WooCommerce). Change for custom CPTs.</p>
	<?php
}

function agentic_sitemap_field_enable_products() {
	$options = get_option( 'agentic_sitemap_options', [] );
	$value   = isset( $options['enable_products'] ) ? $options['enable_products'] : 1;
	?>
	<input type="checkbox" name="agentic_sitemap_options[enable_products]" value="1" <?php checked( $value, 1 ); ?> />
	<p class="description">Include products in llms.txt and llms-full.txt discovery files.</p>
	<?php
}

function agentic_sitemap_field_enable_wpml() {
	$options = get_option( 'agentic_sitemap_options', [] );
	$value   = isset( $options['enable_wpml'] ) ? $options['enable_wpml'] : 0;
	?>
	<input type="checkbox" name="agentic_sitemap_options[enable_wpml]" value="1" <?php checked( $value, 1 ); ?> />
	<p class="description">Filter discovery file content to the site's default language and list all active languages. Requires WPML.</p>
	<?php
}

/**
 * Sanitize options
 */
function agentic_sitemap_sanitize_options( $options ) {
	if ( ! is_array( $options ) ) {
		return [];
	}

	$sanitized = [];
	$sanitized['about_text']           = isset( $options['about_text'] ) ? wp_kses_post( $options['about_text'] ) : '';
	$sanitized['contact_email']        = isset( $options['contact_email'] ) ? sanitize_email( $options['contact_email'] ) : '';
	$sanitized['industries_text']      = isset( $options['industries_text'] ) ? sanitize_textarea_field( $options['industries_text'] ) : '';
	$sanitized['blog_slug']            = isset( $options['blog_slug'] ) ? sanitize_key( $options['blog_slug'] ) : 'blog';
	$sanitized['products_slug']        = isset( $options['products_slug'] ) ? sanitize_key( $options['products_slug'] ) : 'product';
	$sanitized['products_post_type']   = isset( $options['products_post_type'] ) ? sanitize_key( $options['products_post_type'] ) : 'product';
	$sanitized['enable_products']      = isset( $options['enable_products'] ) ? 1 : 0;
	$sanitized['enable_wpml']          = isset( $options['enable_wpml'] ) ? 1 : 0;

	return $sanitized;
}

/**
 * Render the settings page
 */
function agentic_sitemap_options_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Unauthorized access' );
	}

	$current_domain = agentic_sitemap_get_site_url();

	// Get site stats
	$pages_count    = wp_count_posts( 'page' )->publish;
	$posts_count    = wp_count_posts( 'post' )->publish;
	$options        = get_option( 'agentic_sitemap_options', [] );
	$products_post_type = isset( $options['products_post_type'] ) ? $options['products_post_type'] : 'product';
	$products_count = post_type_exists( $products_post_type ) ? wp_count_posts( $products_post_type )->publish : 0;
	$enable_wpml    = isset( $options['enable_wpml'] ) ? $options['enable_wpml'] : 0;
	$languages_count = 0;
	if ( $enable_wpml && function_exists( 'icl_get_languages' ) ) {
		$wpml_langs = icl_get_languages( 'skip_missing=0' );
		$languages_count = is_array( $wpml_langs ) ? count( $wpml_langs ) : 0;
	}

	$custom_files   = agentic_sitemap_get_custom_files();
	$text_files     = agentic_sitemap_text_files();
	$rewrite_status = agentic_sitemap_rewrite_status();
	$static_files   = agentic_sitemap_static_overrides();

	$discovery_rows = [
		'sitemap'   => [ 'label' => 'sitemap_agentic_discovery.xml', 'path' => '/sitemap_agentic_discovery.xml', 'type' => 'XML Sitemap' ],
		'llms'      => [ 'label' => 'llms.txt',      'path' => '/llms.txt',      'type' => 'Plain Text' ],
		'llms-full' => [ 'label' => 'llms-full.txt', 'path' => '/llms-full.txt', 'type' => 'Plain Text' ],
		'agents'    => [ 'label' => 'agents.md',     'path' => '/agents.md',     'type' => 'Markdown' ],
	];

	$notice_msg  = isset( $_GET['agentic_msg'] ) ? sanitize_key( wp_unslash( $_GET['agentic_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$notice_file = isset( $_GET['agentic_file'] ) ? sanitize_key( wp_unslash( $_GET['agentic_file'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	?>
	<div class="wrap">
		<h1>Agentic Sitemap</h1>
		<p>Configure your AI agent and LLM discovery files. All changes are reflected immediately on the discovery URLs below.</p>

		<?php if ( 'saved' === $notice_msg ) { ?>
			<div class="notice notice-success is-dismissible"><p>File content saved.</p></div>
		<?php } elseif ( 'generated' === $notice_msg && isset( $text_files[ $notice_file ] ) ) { ?>
			<div class="notice notice-success is-dismissible"><p>
				Draft for <strong><?php echo esc_html( $text_files[ $notice_file ]['label'] ); ?></strong> generated from current site content.
				<?php if ( 'custom' === $custom_files[ $notice_file ]['mode'] ) { ?>
					It is live now because this file is set to <strong>Custom</strong>.
				<?php } else { ?>
					Review it below, select <strong>Custom</strong> and click <strong>Save File Content</strong> to publish it.
				<?php } ?>
			</p></div>
		<?php } ?>

		<div class="notice notice-info">
			<p><strong>Current Domain:</strong> <code><?php echo esc_html( $current_domain ); ?></code></p>
		</div>

		<?php if ( null === $rewrite_status ) { ?>
			<div class="notice notice-error"><p>
				<strong>Permalinks are set to "Plain".</strong> The discovery URLs need pretty permalinks. Change them in
				<a href="<?php echo esc_url( admin_url( 'options-permalink.php' ) ); ?>">Settings &gt; Permalinks</a>.
			</p></div>
		<?php } elseif ( false === $rewrite_status ) { ?>
			<div class="notice notice-warning"><p>
				<strong>Rewrite rules are missing</strong>, so the discovery URLs will return 404. Click <strong>Flush Rewrite Rules</strong> below.
			</p></div>
		<?php } ?>

		<?php if ( ! empty( $static_files ) ) { ?>
			<div class="notice notice-warning"><p>
				<strong>Static file found in the site root:</strong> <?php echo wp_kses( '<code>' . implode( '</code>, <code>', array_map( 'esc_html', $static_files ) ) . '</code>', [ 'code' => [] ] ); ?>.
				The web server serves these directly, so this plugin's version of those URLs is never shown. Delete the file(s) over FTP to let the plugin serve them.
			</p></div>
		<?php } ?>

		<h2>Discovery Files</h2>
		<table class="widefat striped">
			<thead>
				<tr>
					<th>File</th>
					<th>URL</th>
					<th>Type</th>
					<th>Source</th>
					<th>Action</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $discovery_rows as $key => $row ) {
					$url = $current_domain . $row['path'];
					if ( in_array( $row['label'], $static_files, true ) ) {
						$source = 'Static file on server';
					} elseif ( isset( $custom_files[ $key ] ) && null !== agentic_sitemap_get_custom_content( $key ) ) {
						$source = 'Custom content';
					} else {
						$source = 'Auto-generated';
					}
					?>
					<tr>
						<td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
						<td><code><?php echo esc_url( $url ); ?></code></td>
						<td><?php echo esc_html( $row['type'] ); ?></td>
						<td><?php echo esc_html( $source ); ?></td>
						<td><a class="button" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">View</a></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>

		<p>
			<strong>Rewrite rules:</strong>
			<?php
			if ( true === $rewrite_status ) {
				echo '<span style="color:#008a20;">Registered</span>';
			} elseif ( false === $rewrite_status ) {
				echo '<span style="color:#d63638;">Missing</span>';
			} else {
				echo '<span style="color:#d63638;">Unavailable (plain permalinks)</span>';
			}
			?>
		</p>
		<form method="POST" action="<?php echo esc_url( admin_url( 'options-general.php?page=agentic-sitemap' ) ); ?>">
			<?php wp_nonce_field( 'agentic_sitemap_flush_nonce' ); ?>
			<button type="submit" name="agentic_sitemap_flush_rewrite" class="button button-secondary">Flush Rewrite Rules</button>
			<span class="description">Use this if a discovery URL returns 404, or after changing permalinks.</span>
		</form>

		<h2>Site Statistics</h2>
		<table class="widefat">
			<tbody>
				<tr>
					<td><strong>Published Pages:</strong></td>
					<td><?php echo intval( $pages_count ); ?></td>
				</tr>
				<tr>
					<td><strong>Published Blog Posts:</strong></td>
					<td><?php echo intval( $posts_count ); ?></td>
				</tr>
				<tr>
					<td><strong>Published Products:</strong></td>
					<td><?php echo intval( $products_count ); ?></td>
				</tr>
				<?php if ( $enable_wpml && $languages_count > 0 ) { ?>
				<tr>
					<td><strong>Active Languages (WPML):</strong></td>
					<td><?php echo intval( $languages_count ); ?></td>
				</tr>
				<?php } ?>
			</tbody>
		</table>

		<h2>Settings</h2>
		<form action="options.php" method="POST">
			<?php
			settings_fields( 'agentic_sitemap_settings' );
			do_settings_sections( 'agentic_sitemap_settings' );
			submit_button();
			?>
		</form>

		<hr />

		<h2 id="agentic-file-content">File Content</h2>
		<p>
			Choose how each file is produced. <strong>Auto</strong> builds it from your site content on every request, using the settings above.
			<strong>Custom</strong> serves exactly the text you enter here.
			<strong>Generate draft</strong> fills the box with the current auto-generated output so you can edit it instead of starting from scratch.
		</p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="POST">
			<input type="hidden" name="action" value="agentic_sitemap_save_files" />
			<?php wp_nonce_field( 'agentic_sitemap_files_nonce' ); ?>
			<?php // First submit button in the form = default action when Enter is pressed (save, never generate). ?>
			<button type="submit" class="screen-reader-text" tabindex="-1" aria-hidden="true">Save File Content</button>

			<?php foreach ( $text_files as $key => $file ) {
				$entry = $custom_files[ $key ];
				$field = 'agentic_files[' . $key . ']';
				?>
				<div class="card" style="max-width:none;margin-bottom:16px;">
					<h3 style="margin-top:0;"><?php echo esc_html( $file['label'] ); ?></h3>
					<p>
						<label style="margin-right:16px;">
							<input type="radio" name="<?php echo esc_attr( $field ); ?>[mode]" value="auto" <?php checked( $entry['mode'], 'auto' ); ?> />
							Auto-generate from site
						</label>
						<label>
							<input type="radio" name="<?php echo esc_attr( $field ); ?>[mode]" value="custom" <?php checked( $entry['mode'], 'custom' ); ?> />
							Custom content
						</label>
					</p>
					<textarea name="<?php echo esc_attr( $field ); ?>[content]" rows="16" class="large-text code" spellcheck="false"
						placeholder="Empty: the auto-generated version is served even if Custom is selected."><?php echo esc_textarea( $entry['content'] ); ?></textarea>
					<p>
						<button type="submit" name="agentic_generate" value="<?php echo esc_attr( $key ); ?>" class="button"
							onclick="return confirm('Replace the text in this box with freshly generated content? Unsaved edits to this file will be lost.');">
							Generate draft from site
						</button>
						<span class="description">
							<?php if ( 'custom' === $entry['mode'] ) { ?>
								This file is set to Custom, so a new draft goes live immediately.
							<?php } else { ?>
								Live file is unchanged until you select Custom and save.
							<?php } ?>
						</span>
					</p>
				</div>
			<?php } ?>

			<?php submit_button( 'Save File Content', 'primary', 'agentic_save_files', false ); ?>
		</form>

		<hr />

		<h2>How to Use</h2>
		<ol>
			<li>Fill in the settings above with your company information</li>
			<li>Click "Save Changes"</li>
			<li>Optional: under "File Content", generate a draft, edit it, select "Custom" and save to publish your own wording</li>
			<li>Share the discovery file URLs with AI agents and LLMs</li>
			<li>They can use <code>sitemap_agentic_discovery.xml</code> to discover your site</li>
			<li>They can read <code>llms.txt</code> and <code>llms-full.txt</code> for site information</li>
			<li>They can use <code>agents.md</code> to learn how to interact with your WordPress REST API</li>
		</ol>

		<h2>REST API Endpoints</h2>
		<p>Your WordPress REST API is publicly accessible for read-only operations:</p>
		<ul>
			<li><code><?php echo esc_url( $current_domain . '/wp-json/wp/v2/pages' ); ?></code> — All pages</li>
			<li><code><?php echo esc_url( $current_domain . '/wp-json/wp/v2/posts' ); ?></code> — All blog posts</li>
			<li><code><?php echo esc_url( $current_domain . '/wp-json/wp/v2/' . $products_post_type ); ?></code> — All products</li>
			<li><code><?php echo esc_url( $current_domain . '/wp-json/wp/v2/search?search={query}' ); ?></code> — Search</li>
		</ul>
	</div>
	<?php
}
