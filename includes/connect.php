<?php
/**
 * The connect round trip: WordPress → portal (sign up / sign in, pick the site) → back here with
 * the widget values.
 *
 * Security: before leaving, we store a one-time state code bound to the current user (30 minutes,
 * single use). The return is only accepted with that exact code, from a user who can manage
 * options, with values that pass validation and point at our own API host. The portal, for its
 * part, only redirects back to /wp-admin/ on the host we sent.
 *
 * @package BreezyAISearch
 */

namespace BreezyAISearch;

defined( 'ABSPATH' ) || exit;

const STATE_TTL = 1800;

/** Transient key holding the current user's pending state code. */
function state_key() {
	return 'breezy_ai_search_state_' . get_current_user_id();
}

/**
 * Start connecting: create the state code and send the admin to the portal (same tab).
 *
 * @param string $mode 'signup' or 'signin'.
 */
function start_connect( $mode ) {
	$state = wp_generate_password( 40, false, false );
	set_transient( state_key(), $state, STATE_TTL );

	$url = add_query_arg(
		array(
			'site'   => rawurlencode( home_url() ),
			'return' => rawurlencode( page_url() ),
			'state'  => rawurlencode( $state ),
			'mode'   => 'signin' === $mode ? 'signin' : 'signup',
		),
		portal_url( '/connect/wordpress' )
	);

	// External redirect on purpose: the target is our own portal for this environment.
	wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
	exit;
}

/**
 * Handle the return from the portal, before the admin page renders. Runs on admin_init for our
 * page only, and only when the portal's state parameter is present.
 */
function handle_connect_return() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the one-time state code below is the CSRF protection for this cross-site return.
	if ( ! isset( $_GET['page'], $_GET['breezy_ai_search_state'] ) || PAGE_SLUG !== $_GET['page'] ) {
		return;
	}
	if ( ! current_user_can( CAPABILITY ) ) {
		wp_die( esc_html__( 'You do not have permission to connect Breezy AI Search.', 'breezy-ai-search' ) );
	}

	$given    = sanitize_text_field( wp_unslash( $_GET['breezy_ai_search_state'] ) );
	$expected = get_transient( state_key() );
	delete_transient( state_key() ); // Single use, whatever happens next.

	if ( ! is_string( $expected ) || '' === $expected || ! hash_equals( $expected, $given ) ) {
		wp_safe_redirect( page_url( array( 'breezy_ai_search_notice' => 'expired' ) ) );
		exit;
	}

	$field  = static function ( $name ) {
		return isset( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : '';
	};
	$values = validate_connection_values(
		array(
			'api_key'      => $field( 'api_key' ),
			'tenant_id'    => $field( 'tenant_id' ),
			'site_id'      => $field( 'site_id' ),
			'api_url'      => $field( 'api_url' ),
			'verify_token' => $field( 'verify_token' ),
			'site_url'     => $field( 'site_url' ),
		)
	);
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( is_wp_error( $values ) ) {
		wp_safe_redirect( page_url( array( 'breezy_ai_search_notice' => 'invalid' ) ) );
		exit;
	}

	save_connection( $values );
	check_ownership();

	// Redirect to the clean page URL so the values don't linger in the address bar or history.
	wp_safe_redirect( page_url( array( 'breezy_ai_search_notice' => 'connected' ) ) );
	exit;
}
add_action( 'admin_init', __NAMESPACE__ . '\handle_connect_return' );

/**
 * Save validated connection values. A (re)connect always leaves search off until the owner
 * switches it on.
 *
 * @param array<string, string> $values Output of validate_connection_values().
 */
function save_connection( array $values ) {
	update_settings(
		array(
			'api_key'              => $values['api_key'],
			'tenant_id'            => $values['tenant_id'],
			'site_id'              => $values['site_id'],
			'api_url'              => $values['api_url'],
			'verify_token'         => $values['verify_token'],
			'connected_host'       => site_host(),
			'connected_site'       => isset( $values['connected_site'] ) ? $values['connected_site'] : '',
			'enabled'              => false,
			'ownership'            => 'unknown',
			'ownership_reason'     => '',
			'ownership_checked_at' => 0,
		)
	);
}
