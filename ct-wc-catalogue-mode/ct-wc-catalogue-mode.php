<?php
/**
 * Plugin Name: WC Catalogue Mode – Strip Unused Resources
 * Description: Disables all WooCommerce features not needed in catalogue-only mode.
 *              Strips frontend assets, backend widgets, emails, REST API, sessions,
 *              cart fragments, payment gateways, and WooCommerce admin noise.
 * Version:     1.0.0
 * Author:      Your Name
 *
 * NOTE: When you move to Phase 2 (cart/checkout), remove the files marked
 *       [PHASE-1 ONLY] in the includes/ folder.
 */

defined( 'ABSPATH' ) || exit;

$includes = plugin_dir_path( __FILE__ ) . 'includes/';

require $includes . 'admin-settings.php';
require $includes . 'frontend-assets.php';   // [PHASE-1 ONLY]
require $includes . 'catalogue-core.php';    // [PHASE-1 ONLY]
require $includes . 'admin-cleanup.php';
require $includes . 'enquire-modal.php';     // [PHASE-1 ONLY]
