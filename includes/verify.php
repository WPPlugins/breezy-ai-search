<?php
/**
 * Ownership verification: the plugin serves a meta tag on the site's front page and asks Breezy AI Search
 * to check it. The service fetches the page itself — the plugin never reports "verified" on its own.
 *
 * @package BreezyAISearch
 */

namespace BreezyAISearch;

defined( 'ABSPATH' ) || exit;

/**
 * Print the ownership meta tag while connected: on the homepage, and on the front page of the
 * connected site when that site is one folder of this domain (connected to example.com/tech, the
 * service checks example.com/tech, so the tag must be there too).
 */
function print_verification_meta() {
	$s = settings();
	if ( ! is_connected() || '' === $s['verify_token'] ) {
		return;
	}
	if ( ! ( is_front_page() || is_home() || is_connected_folder_request() ) ) {
		return;
	}
	printf( '<meta name="breezy-ai-search-verify" content="%s">' . "\n", esc_attr( $s['verify_token'] ) );
}

/** Whether this request is for the connected site's own folder (its front page), e.g. /tech. */
function is_connected_folder_request() {
	$folder = connected_folder();
	if ( '' === $folder ) {
		return false;
	}
	$request = isset( $GLOBALS['wp']->request ) ? (string) $GLOBALS['wp']->request : '';
	$path    = (string) wp_parse_url( home_url( $request ), PHP_URL_PATH );
	return 0 === strcasecmp( untrailingslashit( $path ), $folder );
}
add_action( 'wp_head', __NAMESPACE__ . '\print_verification_meta', 1 );

/**
 * Ask the service to check ownership now, and save the result.
 *
 * @return string 'verified', 'not_verified' or 'unknown' (no token to check with).
 */
function check_ownership() {
	$s = settings();
	if ( ! is_connected() || '' === $s['site_id'] || '' === $s['verify_token'] ) {
		update_settings( array( 'ownership' => 'unknown' ) );
		return 'unknown';
	}

	$response = wp_remote_post(
		$s['api_url'] . '/api/wordpress/verify-ownership',
		array(
			'timeout' => 20,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode(
				array(
					'apiKey' => $s['api_key'],
					'siteId' => $s['site_id'],
				)
			),
		)
	);

	$verified = false;
	$reason   = __( 'Could not reach Breezy AI Search. Try again in a minute.', 'breezy-ai-search' );
	if ( ! is_wp_error( $response ) ) {
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( is_array( $body ) ) {
			$verified = ! empty( $body['verified'] );
			$reason   = isset( $body['reason'] ) && is_string( $body['reason'] ) ? $body['reason'] : '';
		}
	}

	update_settings(
		array(
			'ownership'            => $verified ? 'verified' : 'not_verified',
			'ownership_reason'     => $verified ? '' : sanitize_text_field( $reason ),
			'ownership_checked_at' => time(),
		)
	);
	return $verified ? 'verified' : 'not_verified';
}
