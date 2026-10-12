<?php
/**
 * Admin form handlers (admin-post.php), the setup prompt, the Plugins-list link and admin assets.
 * Every handler checks the capability and its own nonce.
 *
 * @package BreezyAISearch
 */

namespace BreezyAISearch;

defined( 'ABSPATH' ) || exit;

/** Common guard for our admin-post handlers. */
function guard_action( $action ) {
	if ( ! current_user_can( CAPABILITY ) ) {
		wp_die( esc_html__( 'You do not have permission to do that.', 'breezy-ai-search' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'breezy_ai_search_' . $action );
}

/**
 * Tabs on the connected page.
 *
 * @return array<string, string> Slug => label.
 */
function tabs() {
	return array(
		'configure'  => __( 'Configure', 'breezy-ai-search' ),
		'portal'     => __( 'Manage in Portal', 'breezy-ai-search' ),
		'connection' => __( 'Connection', 'breezy-ai-search' ),
		'advanced'   => __( 'Advanced', 'breezy-ai-search' ),
	);
}

/** A tab slug if it is one of ours, otherwise ''. */
function clean_tab( $tab ) {
	return isset( tabs()[ $tab ] ) ? $tab : '';
}

/** URL of a tab (the first tab is the plain page URL). */
function tab_url( $tab ) {
	return page_url( 'configure' === $tab ? array() : array( 'tab' => $tab ) );
}

/** Hidden field that brings the owner back to the tab they acted on. */
function tab_field( $tab ) {
	printf( '<input type="hidden" name="breezy_ai_search_tab" value="%s">', esc_attr( $tab ) );
}

/** Redirect back to our page (and the tab the action came from) with an optional notice. */
function back( $notice = '' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- allowlisted tab name only; callers have checked their nonce.
	$tab  = isset( $_REQUEST['breezy_ai_search_tab'] ) ? clean_tab( sanitize_key( wp_unslash( $_REQUEST['breezy_ai_search_tab'] ) ) ) : '';
	$args = array();
	if ( '' !== $tab && 'configure' !== $tab ) {
		$args['tab'] = $tab;
	}
	if ( '' !== $notice ) {
		$args['breezy_ai_search_notice'] = $notice;
	}
	wp_safe_redirect( page_url( $args ) );
	exit;
}

/** URL for one of our admin-post actions, nonce included. */
function action_url( $action, array $args = array() ) {
	return wp_nonce_url(
		add_query_arg( array_merge( array( 'action' => 'breezy_ai_search_' . $action ), $args ), admin_url( 'admin-post.php' ) ),
		'breezy_ai_search_' . $action
	);
}

add_action(
	'admin_post_breezy_ai_search_connect',
	static function () {
		guard_action( 'connect' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in guard_action().
		$mode = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'signup';
		start_connect( $mode );
	}
);

add_action(
	'admin_post_breezy_ai_search_manual',
	static function () {
		guard_action( 'manual' );
		// Nonce checked in guard_action(). The value is a raw HTML snippet: parsed by pattern for
		// its attribute values (each then validated), never stored or printed as-is.
		$code   = isset( $_POST['breezy_ai_search_code'] ) ? wp_unslash( $_POST['breezy_ai_search_code'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$values = parse_snippet( is_string( $code ) ? $code : '' );
		if ( is_wp_error( $values ) ) {
			set_transient( 'breezy_ai_search_manual_error_' . get_current_user_id(), $values->get_error_message(), 60 );
			wp_safe_redirect( page_url( is_connected() ? array( 'tab' => 'advanced' ) : array( 'view' => 'manual' ) ) );
			exit;
		}
		save_connection( $values );
		check_ownership();
		back( 'connected' );
	}
);

add_action(
	'admin_post_breezy_ai_search_toggle',
	static function () {
		guard_action( 'toggle' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard_action().
		$on = isset( $_POST['enabled'] ) && '1' === $_POST['enabled'];
		if ( $on && ! is_connected() ) {
			back();
		}
		update_settings( array( 'enabled' => $on ) );
		back( $on ? 'switched_on' : 'switched_off' );
	}
);

add_action(
	'admin_post_breezy_ai_search_prefs',
	static function () {
		guard_action( 'prefs' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in guard_action().
		$changes = array();
		if ( isset( $_POST['has_site_search'] ) ) {
			$changes['use_site_search'] = ! empty( $_POST['use_site_search'] );
		}
		if ( isset( $_POST['has_test_copies'] ) ) {
			$changes['show_on_test_copies'] = ! empty( $_POST['show_on_test_copies'] );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		update_settings( $changes );
		back( 'saved' );
	}
);

add_action(
	'admin_post_breezy_ai_search_recheck',
	static function () {
		guard_action( 'recheck' );
		check_ownership();
		back();
	}
);

add_action(
	'admin_post_breezy_ai_search_disconnect',
	static function () {
		guard_action( 'disconnect' );
		disconnect();
		back( 'disconnected' );
	}
);

add_action(
	'admin_post_breezy_ai_search_dismiss_prompt',
	static function () {
		guard_action( 'dismiss_prompt' );
		update_user_meta( get_current_user_id(), 'breezy_ai_search_prompt_dismissed', 1 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
);

/** Setup prompt: Plugins page and Dashboard only, dismissible, gone once connected. */
function setup_prompt() {
	if ( is_connected() || ! current_user_can( CAPABILITY ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'dashboard' ), true ) ) {
		return;
	}
	if ( get_user_meta( get_current_user_id(), 'breezy_ai_search_prompt_dismissed', true ) ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s &nbsp;<a class="button button-primary" href="%3$s">%4$s</a> &nbsp;<a href="%5$s">%6$s</a></p></div>',
		esc_html__( 'Breezy AI Search is installed.', 'breezy-ai-search' ),
		esc_html__( 'One more step: connect it to your account. You\'ll find it under Breezy → AI Search.', 'breezy-ai-search' ),
		esc_url( page_url() ),
		esc_html__( 'Get started', 'breezy-ai-search' ),
		esc_url( action_url( 'dismiss_prompt' ) ),
		esc_html__( 'Dismiss', 'breezy-ai-search' )
	);
}
add_action( 'admin_notices', __NAMESPACE__ . '\setup_prompt' );

/**
 * "Settings" link in the Plugins list row.
 *
 * @param string[] $links Existing links.
 * @return string[]
 */
function plugin_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( page_url() ) . '">' . esc_html__( 'Settings', 'breezy-ai-search' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( BREEZY_AI_SEARCH_FILE ), __NAMESPACE__ . '\plugin_action_links' );

/** Whether the current admin screen is our page (either URL, depending on who owns the menu). */
function is_our_screen( $hook_suffix ) {
	return in_array( $hook_suffix, array( 'toplevel_page_' . FAMILY_SLUG, FAMILY_SLUG . '_page_' . PAGE_SLUG ), true )
		&& ( 'toplevel_page_' . FAMILY_SLUG !== $hook_suffix || owns_family_menu() );
}

/**
 * Our page's assets. The widget loads here too (and nowhere else in admin) so "Try search" works.
 *
 * @param string $hook_suffix Current admin page.
 */
function enqueue_admin_assets( $hook_suffix ) {
	if ( ! is_our_screen( $hook_suffix ) ) {
		return;
	}
	wp_enqueue_style( 'breezy-ai-search-admin', BREEZY_AI_SEARCH_URL . 'assets/admin.css', array(), asset_version( 'assets/admin.css' ) );
	wp_enqueue_script( 'breezy-ai-search-admin', BREEZY_AI_SEARCH_URL . 'assets/admin.js', array(), asset_version( 'assets/admin.js' ), array( 'in_footer' => true ) );
	if ( is_connected() ) {
		register_widget_script();
		wp_enqueue_script( SCRIPT_HANDLE );
	}
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_admin_assets' );
