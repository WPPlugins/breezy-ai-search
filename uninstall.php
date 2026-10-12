<?php
/**
 * Clean uninstall: remove everything the plugin stored. The Breezy AI Search account, pages and
 * analytics are untouched — they live in the portal.
 *
 * @package BreezyAISearch
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// On a multisite network every site keeps its own connection, so clear each one.
if ( is_multisite() ) {
	$breezy_ai_search_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $breezy_ai_search_site_ids as $breezy_ai_search_site_id ) {
		switch_to_blog( $breezy_ai_search_site_id );
		delete_option( 'breezy_ai_search_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'breezy_ai_search_settings' );
}
delete_metadata( 'user', 0, 'breezy_ai_search_prompt_dismissed', '', true );
// One-time connect codes and manual-entry messages are short-lived transients (30 and 1 minute)
// keyed per user; they expire on their own.
