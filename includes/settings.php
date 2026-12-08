<?php
/**
 * Saved settings and environment configuration.
 *
 * @package BreezyAISearch
 */

namespace BreezyAISearch;

defined( 'ABSPATH' ) || exit;

const OPTION     = 'breezy_ai_search_settings';
const PAGE_SLUG  = 'breezy-ai-search';
const CAPABILITY = 'manage_options';
const PLACEMENTS = array( 'floating', 'searchbox', 'portal' ); // See placements().

/**
 * Default values. Search starts OFF after connecting: the owner turns it on deliberately.
 *
 * @return array<string, mixed>
 */
function defaults() {
	return array(
		'api_key'              => '',
		'tenant_id'            => '',
		'site_id'              => '',
		'api_url'              => '',
		'connected_host'       => '',
		'connected_site'       => '',
		'verify_token'         => '',
		'enabled'              => false,
		'placement'            => 'floating', // Where visitors open search: see placements().
		'show_on_test_copies'  => false,
		'ownership'            => 'unknown',
		'ownership_reason'     => '',
		'ownership_checked_at' => 0,
	);
}

/**
 * Current settings merged over defaults.
 *
 * @return array<string, mixed>
 */
function settings() {
	$saved = get_option( OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	// A site set up before the placement choice (1.1.x and earlier) keeps what it had: the search
	// box when its old checkbox was ticked, otherwise only the placements saved in the portal. Read
	// from the saved option itself, before the defaults are merged in: the default (floating) is for
	// fresh installs only. A saved option exists only after the owner has acted (connect, enable,
	// save), so a fresh install has none. The next save stores the derived value.
	if ( array() !== $saved && ! in_array( $saved['placement'] ?? null, PLACEMENTS, true ) ) {
		$saved['placement'] = ! empty( $saved['use_site_search'] ) ? 'searchbox' : 'portal';
	}
	return array_merge( defaults(), $saved );
}

/**
 * Where visitors open search, as the owner chooses it in step 1.
 *
 * - floating:  no platform attribute on the tag, so the widget acts as a pasted embed: the
 *              placements saved in the portal, or its built-in floating button when there are none.
 * - searchbox: the theme's search box opens search (platform + site-search attributes).
 * - portal:    only the placements saved in the portal (platform attribute, no search box hook).
 *
 * @return array<string, string> Slug => label.
 */
function placements() {
	return array(
		'floating'  => __( 'Floating button', 'breezy-ai-search' ),
		'searchbox' => __( "Your site's search box", 'breezy-ai-search' ),
		'portal'    => __( 'What you set up in the portal', 'breezy-ai-search' ),
	);
}

/**
 * Merge changes into the saved settings.
 *
 * @param array<string, mixed> $changes Keys to update.
 */
function update_settings( array $changes ) {
	$next = array_merge( settings(), array_intersect_key( $changes, defaults() ) );
	update_option( OPTION, $next );
}

/** Whether the widget values are saved. */
function is_connected() {
	$s = settings();
	return '' !== $s['api_key'] && '' !== $s['tenant_id'] && '' !== $s['api_url'];
}

/** Forget the connection (keeps the owner's preferences). */
function disconnect() {
	update_settings(
		array(
			'api_key'              => '',
			'tenant_id'            => '',
			'site_id'              => '',
			'api_url'              => '',
			'connected_host'       => '',
			'connected_site'       => '',
			'verify_token'         => '',
			'enabled'              => false,
			'ownership'            => 'unknown',
			'ownership_reason'     => '',
			'ownership_checked_at' => 0,
		)
	);
}

/**
 * Which Breezy AI Search environment this install talks to. The released plugin always talks to
 * production.
 */
function environment() {
	return 'prd';
}

/** Portal base URL for the current environment. */
function portal_url( $path = '' ) {
	$hosts = array(
		'prd' => 'https://ai-search.breezyplugins.com',
	);
	return $hosts[ environment() ] . $path;
}

/** The only API host this install accepts (script source and returned API address). */
function api_host() {
	$hosts = array(
		'prd' => 'ai-search-api.breezyplugins.com',
	);
	return $hosts[ environment() ];
}

/** Whether a URL is https on our API host for this environment. */
function is_our_api_url( $url ) {
	$parts = wp_parse_url( (string) $url );
	return is_array( $parts )
		&& isset( $parts['scheme'], $parts['host'] )
		&& 'https' === strtolower( $parts['scheme'] )
		&& strtolower( $parts['host'] ) === api_host();
}

/** Widget script URL (served by the API itself). */
function widget_src() {
	return 'https://' . api_host() . '/widget/embed.js';
}

/** This WordPress site's host, lower-cased. */
function site_host() {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	return is_string( $host ) ? strtolower( $host ) : '';
}

/**
 * Whether this site's address can't be reached from the internet (a local or private copy:
 * .local, localhost, .test, IP addresses, single-label names). Ownership can't be verified there.
 */
function site_is_private_address() {
	$host = site_host();
	if ( '' === $host || 'localhost' === $host || false === strpos( $host, '.' ) ) {
		return true;
	}
	if ( preg_match( '/\.(local|localhost|test|internal|lan|home\.arpa)$/', $host ) ) {
		return true;
	}
	return (bool) filter_var( trim( $host, '[]' ), FILTER_VALIDATE_IP );
}

/**
 * Version string for one of our own CSS/JS files. On live sites it is the plugin version, so
 * browsers and caches keep the file until the next release. On test copies it also carries the
 * file's modified time, so an edited file is picked up without a hard refresh.
 *
 * @param string $relative_path Path inside the plugin folder, e.g. 'assets/admin.css'.
 */
function asset_version( $relative_path ) {
	if ( 'production' === environment_type() ) {
		return BREEZY_AI_SEARCH_VERSION;
	}
	$modified = @filemtime( BREEZY_AI_SEARCH_DIR . $relative_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a missing file just falls back to the plugin version.
	return $modified ? BREEZY_AI_SEARCH_VERSION . '.' . $modified : BREEZY_AI_SEARCH_VERSION;
}

/** WordPress's own environment type (production, staging, development or local). */
function environment_type() {
	return function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
}

/** Whether the site's address changed since connecting. */
function domain_changed() {
	$s = settings();
	return is_connected() && '' !== $s['connected_host'] && site_host() !== $s['connected_host'];
}

/**
 * The Breezy AI Search site this install is connected to, as shown to the owner: "example.com" or
 * "example.com/tech". This is the site chosen in the portal, which is not always this WordPress
 * site's own address: a site can cover one folder of a domain, and a local or staging copy
 * connects to the live site it is a copy of. Falls back to this WordPress site's address when the
 * portal did not say (a pasted code, or a connection made before this was recorded).
 */
function connected_label() {
	$s = settings();
	return '' !== $s['connected_site'] ? $s['connected_site'] : $s['connected_host'];
}

/** The folder of the connected site ("/tech"), or '' when it covers the whole domain. */
function connected_folder() {
	$s    = settings();
	$at   = strpos( $s['connected_site'], '/' );
	$path = false === $at ? '' : untrailingslashit( substr( $s['connected_site'], $at ) );
	return '/' === $path ? '' : $path;
}

/**
 * Turn the site address the portal sent back into the label we store, or '' when it is not a
 * plain web address. Display only: nothing is fetched from it and it is always escaped on output.
 */
function clean_site_label( $url ) {
	$parts = wp_parse_url( trim( (string) $url ) );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
		return '';
	}
	$label = strtolower( $parts['host'] ) . ( isset( $parts['path'] ) ? untrailingslashit( $parts['path'] ) : '' );
	return ( strlen( $label ) <= 200 && preg_match( '#^[a-z0-9.\-]+(/[A-Za-z0-9._~%\-/]*)?$#', $label ) ) ? $label : '';
}

/** URL of the plugin's admin page, optionally with extra query arguments. */
function page_url( array $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => PAGE_SLUG ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Validate connection values from the portal round trip or a pasted snippet.
 *
 * @param array<string, string> $values api_key, tenant_id, site_id, api_url, verify_token, and
 *                                      optionally site_url (the connected site's address).
 * @return array<string, string>|\WP_Error Clean values, or an error explaining what's wrong.
 */
function validate_connection_values( array $values ) {
	$uuid = '/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/';
	$out  = array(
		'api_key'      => isset( $values['api_key'] ) ? trim( (string) $values['api_key'] ) : '',
		'tenant_id'    => isset( $values['tenant_id'] ) ? strtolower( trim( (string) $values['tenant_id'] ) ) : '',
		'site_id'      => isset( $values['site_id'] ) ? strtolower( trim( (string) $values['site_id'] ) ) : '',
		'api_url'      => isset( $values['api_url'] ) ? untrailingslashit( trim( (string) $values['api_url'] ) ) : '',
		'verify_token' => isset( $values['verify_token'] ) ? trim( (string) $values['verify_token'] ) : '',
		'connected_site' => isset( $values['site_url'] ) ? clean_site_label( $values['site_url'] ) : '',
	);

	if ( ! preg_match( '/^[A-Za-z0-9_\-]{16,200}$/', $out['api_key'] ) ) {
		return new \WP_Error( 'breezy_ai_search_key', __( 'The site key is missing or incomplete.', 'breezy-ai-search' ) );
	}
	if ( ! preg_match( $uuid, $out['tenant_id'] ) ) {
		return new \WP_Error( 'breezy_ai_search_tenant', __( 'The tenant ID is missing or incomplete.', 'breezy-ai-search' ) );
	}
	if ( '' !== $out['site_id'] && ! preg_match( $uuid, $out['site_id'] ) ) {
		return new \WP_Error( 'breezy_ai_search_site', __( 'The site ID is not in the expected format.', 'breezy-ai-search' ) );
	}
	if ( ! is_our_api_url( $out['api_url'] ) ) {
		return new \WP_Error( 'breezy_ai_search_api', __( 'This code is not from Breezy AI Search.', 'breezy-ai-search' ) );
	}
	if ( '' !== $out['verify_token'] && ! preg_match( '/^[A-Za-z0-9_\-]{4,100}$/', $out['verify_token'] ) ) {
		$out['verify_token'] = '';
	}
	return $out;
}
