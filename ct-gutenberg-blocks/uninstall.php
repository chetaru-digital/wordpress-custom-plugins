<?php
/**
 * Remove plugin settings on uninstall. Block content in posts is left untouched.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'chetaru_gb_settings' );
