<?php
/**
 * "Enter your code manually": read the widget values out of a pasted embed snippet.
 *
 * Only the current format is accepted (data-breezy-ai-search-* attributes on our script tag).
 * We keep the values and write the tag ourselves; the pasted text is never stored or printed.
 *
 * @package BreezyAISearch
 */

namespace BreezyAISearch;

defined( 'ABSPATH' ) || exit;

/**
 * Parse a pasted snippet.
 *
 * @param string $text Pasted code.
 * @return array<string, string>|\WP_Error Validated values, or an error to show the owner.
 */
function parse_snippet( $text ) {
	$text = trim( (string) $text );
	if ( '' === $text ) {
		return new \WP_Error( 'breezy_ai_search_empty', __( 'Paste the code from the portal first.', 'breezy-ai-search' ) );
	}

	if ( ! preg_match( '/<script\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\']/i', $text, $src ) || ! is_our_api_url( $src[1] ) ) {
		return new \WP_Error( 'breezy_ai_search_not_ours', __( "This doesn't look like a Breezy AI Search code. Copy it from Configuration → Installation in the portal.", 'breezy-ai-search' ) );
	}

	$read = static function ( $name ) use ( $text ) {
		return preg_match( '/\bdata-breezy-ai-search-' . $name . '\s*=\s*["\']([^"\']*)["\']/i', $text, $m ) ? $m[1] : '';
	};
	$values = array(
		'api_key'   => $read( 'api-key' ),
		'tenant_id' => $read( 'tenant-id' ),
		'api_url'   => $read( 'api-url' ),
		'site_id'   => $read( 'site-id' ),
	);

	if ( '' === $values['api_key'] ) {
		if ( false !== stripos( $text, 'AISearchConfig' ) || false !== stripos( $text, 'data-ais-' ) ) {
			return new \WP_Error( 'breezy_ai_search_old_format', __( 'This code is in an older format. Copy a fresh one from Configuration → Installation in the portal and paste it again.', 'breezy-ai-search' ) );
		}
		return new \WP_Error( 'breezy_ai_search_incomplete', __( 'Part of the code is missing. Copy the whole code again and paste it.', 'breezy-ai-search' ) );
	}

	return validate_connection_values( $values );
}
