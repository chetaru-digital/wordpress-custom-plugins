<?php
/**
 * Remove plugin data on uninstall (Plugins → Delete). Deactivation keeps everything.
 * Rewrite rules were already flushed on deactivation, which WordPress requires before delete.
 *
 * @package Chetaru_Agentic_Sitemap
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'agentic_sitemap_options' );
delete_option( 'agentic_sitemap_custom_files' );

// Cached update manifest shared by Chetaru plugins; any remaining one simply re-fetches it.
delete_site_transient( 'chetaru_plugin_updates' );
