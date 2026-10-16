<?php
/**
 * The plugin's admin page (Breezy → AI Search). Deliberately small: connect, try, choose where it
 * appears, switch on — everything else lives in the Breezy AI Search portal.
 *
 * @package BreezyAISearch
 */

namespace BreezyAISearch;

defined( 'ABSPATH' ) || exit;

/** Render the admin page. */
function render_admin_page() {
	if ( ! current_user_can( CAPABILITY ) ) {
		return;
	}
	$s = settings();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only query values.
	$notice = isset( $_GET['breezy_ai_search_notice'] ) ? sanitize_key( wp_unslash( $_GET['breezy_ai_search_notice'] ) ) : '';
	$view   = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
	$tab    = isset( $_GET['tab'] ) ? clean_tab( sanitize_key( wp_unslash( $_GET['tab'] ) ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	$connected = is_connected();
	if ( $connected && 'manual' === $view ) {
		$tab = 'advanced'; // Old link: replacing the code now lives on the Advanced tab.
	}
	if ( '' === $tab ) {
		$tab = 'configure';
	}
	?>
	<div class="wrap breezy-ais">
		<div class="breezy-ais-head">
			<span class="breezy-ais-logo" aria-hidden="true"></span>
			<h1><?php esc_html_e( 'Breezy AI Search', 'breezy-ai-search' ); ?></h1>
			<span class="breezy-ais-ver"><?php echo esc_html( BREEZY_AI_SEARCH_VERSION ); ?></span>
			<span class="breezy-ais-spacer"></span>
			<?php if ( $connected ) : ?>
				<button type="button" class="button button-primary" data-breezy-ais-try>
					<svg class="breezy-ais-icon" width="16" height="16" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><circle cx="8.5" cy="8.5" r="5.5"/><path d="M12.7 12.7 17 17"/></svg>
					<?php esc_html_e( 'Try search', 'breezy-ai-search' ); ?>
				</button>
			<?php endif; ?>
		</div>
		<hr class="wp-header-end">
		<?php
		render_notice( $notice );

		if ( $connected ) {
			render_connected( $s, $tab );
			render_dialogs();
		} elseif ( 'manual' === $view ) {
			render_manual();
		} else {
			render_welcome();
		}
		render_help_line();
		?>
	</div>
	<?php
}

/** One-off notices after an action. */
function render_notice( $notice ) {
	$messages = array(
		'connected'    => array( 'success', __( "You're connected. Search is ready to try. It isn't on your site until you switch it on.", 'breezy-ai-search' ) ),
		'switched_on'  => array( 'success', __( 'Search is on your site. If you use a page cache, clear it so every visitor sees the change.', 'breezy-ai-search' ) ),
		'switched_off' => array( 'info', __( 'Search is off. Visitors see your theme\'s normal search.', 'breezy-ai-search' ) ),
		'saved'        => array( 'success', __( 'Saved.', 'breezy-ai-search' ) ),
		'disconnected' => array( 'info', __( 'Disconnected. Your account, pages and analytics are still in the portal.', 'breezy-ai-search' ) ),
		'expired'      => array( 'error', __( 'That connection link has expired or was already used. For your security, each link works once. Please connect again.', 'breezy-ai-search' ) ),
		'invalid'      => array( 'error', __( 'We could not read the details sent back from the portal. Please connect again.', 'breezy-ai-search' ) ),
	);
	if ( ! isset( $messages[ $notice ] ) ) {
		return;
	}
	printf(
		'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
		esc_attr( $messages[ $notice ][0] ),
		esc_html( $messages[ $notice ][1] )
	);
}

/** Not connected yet. */
function render_welcome() {
	?>
	<div class="breezy-ais-card breezy-ais-hero">
		<h2><?php esc_html_e( 'Add AI search to your site', 'breezy-ai-search' ); ?></h2>
		<p class="breezy-ais-lede"><?php esc_html_e( 'Visitors ask questions in their own words and get instant answers from your content, with links to the right pages.', 'breezy-ai-search' ); ?></p>
		<ol class="breezy-ais-steps">
			<li><strong><?php esc_html_e( 'Start your free trial', 'breezy-ai-search' ); ?></strong> <?php esc_html_e( 'on the Breezy AI Search portal.', 'breezy-ai-search' ); ?></li>
			<li>
				<strong><?php esc_html_e( 'We read your pages.', 'breezy-ai-search' ); ?></strong>
				<?php
				/* translators: %s: this site's address. */
				printf( esc_html__( '%s is filled in for you.', 'breezy-ai-search' ), esc_html( site_host() ) );
				?>
			</li>
			<li><strong><?php esc_html_e( 'Finish in WordPress', 'breezy-ai-search' ); ?></strong> <?php esc_html_e( 'to try it, then switch it on.', 'breezy-ai-search' ); ?></li>
		</ol>
		<p class="breezy-ais-ctas">
			<a class="button button-primary button-hero" href="<?php echo esc_url( action_url( 'connect', array( 'mode' => 'signup' ) ) ); ?>"><?php esc_html_e( 'Start free trial', 'breezy-ai-search' ); ?></a>
			<a class="button button-hero" href="<?php echo esc_url( action_url( 'connect', array( 'mode' => 'signin' ) ) ); ?>"><?php esc_html_e( 'I already have an account', 'breezy-ai-search' ); ?></a>
		</p>
		<p class="breezy-ais-ok">&#10003; <?php esc_html_e( 'No credit card needed', 'breezy-ai-search' ); ?></p>
		<p class="breezy-ais-alt">
			<?php esc_html_e( 'Have the code from the portal already?', 'breezy-ai-search' ); ?>
			<a href="<?php echo esc_url( page_url( array( 'view' => 'manual' ) ) ); ?>"><?php esc_html_e( 'Enter your code manually', 'breezy-ai-search' ); ?></a>
		</p>
	</div>
	<p class="description breezy-ais-narrow">
		<?php esc_html_e( 'We only send your site address to the portal to set up your account. To confirm you own this site, we add a small verification tag to your homepage. It\'s invisible to visitors.', 'breezy-ai-search' ); ?>
	</p>
	<?php
}

/** Paste-the-code fallback, before connecting. */
function render_manual() {
	?>
	<div class="breezy-ais-card">
		<h2><?php esc_html_e( 'Enter your code manually', 'breezy-ai-search' ); ?></h2>
		<p><?php esc_html_e( 'In the portal, open Configuration → Installation, copy the code, and paste it here. Useful for staging sites, local copies, or agencies.', 'breezy-ai-search' ); ?></p>
		<?php render_code_form( page_url() ); ?>
		<p class="description"><?php esc_html_e( 'We only keep the values from the code, never the code itself, and always add the script the recommended way (end of the page, one tag). Saving connects the plugin; search stays off until you switch it on.', 'breezy-ai-search' ); ?></p>
	</div>
	<?php
}

/**
 * The paste-a-code form, shared by the first-time screen and the Advanced tab.
 *
 * @param string $back_url Where "Back" goes; empty for no Back link.
 */
function render_code_form( $back_url = '' ) {
	$error_key = 'breezy_ai_search_manual_error_' . get_current_user_id();
	$error     = get_transient( $error_key );
	delete_transient( $error_key );
	?>
	<?php if ( is_string( $error ) && '' !== $error ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="breezy_ai_search_manual">
		<?php wp_nonce_field( 'breezy_ai_search_manual' ); ?>
		<label for="breezy-ais-code" class="screen-reader-text"><?php esc_html_e( 'Your code', 'breezy-ai-search' ); ?></label>
		<textarea id="breezy-ais-code" name="breezy_ai_search_code" rows="7" class="large-text code" spellcheck="false"></textarea>
		<p>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'breezy-ai-search' ); ?></button>
			<?php if ( '' !== $back_url ) : ?>
				<a class="button-link" href="<?php echo esc_url( $back_url ); ?>"><?php esc_html_e( 'Back', 'breezy-ai-search' ); ?></a>
			<?php endif; ?>
		</p>
	</form>
	<?php
}

/**
 * Connected: a status line, then tabs.
 *
 * @param array<string, mixed> $s   Settings.
 * @param string               $tab Current tab.
 */
function render_connected( array $s, $tab ) {
	$test_copy = is_test_copy();

	if ( domain_changed() ) {
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: 1: current site address, 2: connected site address. */
					esc_html__( 'Your site address has changed. WordPress now uses %1$s, but search is connected to %2$s, so searches on this address will be refused.', 'breezy-ai-search' ),
					'<strong>' . esc_html( site_host() ) . '</strong>',
					'<strong>' . esc_html( $s['connected_host'] ) . '</strong>'
				);
				?>
				&nbsp;<a class="button button-primary" href="<?php echo esc_url( action_url( 'connect', array( 'mode' => 'signin' ) ) ); ?>"><?php esc_html_e( 'Reconnect', 'breezy-ai-search' ); ?></a>
			</p>
		</div>
		<?php
	}
	?>
	<div class="breezy-ais-card breezy-ais-statusbar">
		<?php if ( $test_copy && empty( $s['show_on_test_copies'] ) ) : ?>
			<?php render_status( 'off', __( 'Search is paused on this test copy', 'breezy-ai-search' ), __( 'It\'s still on for your live site.', 'breezy-ai-search' ), true ); ?>
		<?php elseif ( ! empty( $s['enabled'] ) ) : ?>
			<?php /* translators: %s: connected site address. */ ?>
			<?php render_status( 'on', sprintf( __( 'Connected to %s', 'breezy-ai-search' ), connected_label() ), __( 'Search is on your site', 'breezy-ai-search' ) ); ?>
		<?php else : ?>
			<?php /* translators: %s: connected site address. */ ?>
			<?php render_status( 'off', sprintf( __( 'Connected to %s', 'breezy-ai-search' ), connected_label() ), __( 'Search is off on your site', 'breezy-ai-search' ) ); ?>
		<?php endif; ?>
	</div>

	<nav class="nav-tab-wrapper breezy-ais-tabs" aria-label="<?php esc_attr_e( 'Breezy AI Search sections', 'breezy-ai-search' ); ?>">
		<?php foreach ( tabs() as $slug => $label ) : ?>
			<a class="nav-tab<?php echo $slug === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( tab_url( $slug ) ); ?>"<?php echo $slug === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php
	if ( 'portal' === $tab ) {
		render_tab_portal();
	} elseif ( 'connection' === $tab ) {
		render_tab_connection( $s, $test_copy );
	} elseif ( 'advanced' === $tab ) {
		render_tab_advanced( $s, $test_copy );
	} else {
		render_tab_configure( $s );
	}
}

/** Configure tab: try it, choose where it appears, switch it on or off. */
function render_tab_configure( array $s ) {
	?>
	<div class="breezy-ais-card breezy-ais-tabpanel">
		<?php if ( empty( $s['enabled'] ) ) : ?>
			<ol class="breezy-ais-nsteps">
				<li>
					<strong><?php esc_html_e( 'Try search', 'breezy-ai-search' ); ?></strong>
					<span><?php esc_html_e( 'Ask a question with the Try search button above. It uses your own pages.', 'breezy-ai-search' ); ?></span>
				</li>
				<li>
					<strong><?php esc_html_e( 'Choose where it appears', 'breezy-ai-search' ); ?></strong>
					<?php render_site_search_form( $s ); ?>
					<span class="breezy-ais-more">
						<?php esc_html_e( 'Want a floating button, or search somewhere else on your site?', 'breezy-ai-search' ); ?>
						<a href="<?php echo esc_url( portal_url( '/search/widget' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Choose in the portal\'s Configuration', 'breezy-ai-search' ); ?>&nbsp;&#8599;</a>
					</span>
				</li>
				<li>
					<strong><?php esc_html_e( 'Switch it on', 'breezy-ai-search' ); ?></strong>
					<span><?php esc_html_e( 'Search appears on your live site straight away. You can switch it off any time.', 'breezy-ai-search' ); ?></span>
					<span><?php esc_html_e( 'Visitors find search through your site\'s search box (tick it above) or a button you add in the portal.', 'breezy-ai-search' ); ?></span>
					<?php render_toggle_form( true ); ?>
				</li>
			</ol>
		<?php else : ?>
			<div class="breezy-ais-row">
				<div>
					<strong><?php esc_html_e( 'Show search on my site', 'breezy-ai-search' ); ?></strong>
					<span><?php esc_html_e( 'Turn off to pause search. Your account and settings stay as they are.', 'breezy-ai-search' ); ?></span>
				</div>
				<?php render_toggle_form( false ); ?>
			</div>
			<div class="breezy-ais-row">
				<div>
					<strong><?php esc_html_e( 'Your site\'s search box', 'breezy-ai-search' ); ?></strong>
					<?php render_site_search_form( $s ); ?>
					<span class="breezy-ais-more">
						<?php esc_html_e( 'Want a floating button, or search somewhere else on your site?', 'breezy-ai-search' ); ?>
						<a href="<?php echo esc_url( portal_url( '/search/widget' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Choose in the portal\'s Configuration', 'breezy-ai-search' ); ?>&nbsp;&#8599;</a>
					</span>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/** Manage in Portal tab: where everything else lives. */
function render_tab_portal() {
	?>
	<div class="breezy-ais-card breezy-ais-tabpanel">
		<p class="description"><?php esc_html_e( 'How search looks, what it reads, and your plan all live in the Breezy AI Search portal.', 'breezy-ai-search' ); ?></p>
		<div class="breezy-ais-tiles">
			<?php
			render_tile( __( 'Choose where search appears', 'breezy-ai-search' ), __( 'Add a floating button, or open search from other places on your site.', 'breezy-ai-search' ), '/search/widget' );
			render_tile( __( 'Pages', 'breezy-ai-search' ), __( 'What search has read, and pages you want left out.', 'breezy-ai-search' ), '/search/pages' );
			render_tile( __( 'Analytics', 'breezy-ai-search' ), __( 'What visitors ask, and questions your site can\'t answer yet.', 'breezy-ai-search' ), '/analytics' );
			render_tile( __( 'Plan & billing', 'breezy-ai-search' ), __( 'Your trial, plan and usage.', 'breezy-ai-search' ), '/billing' );
			?>
		</div>
	</div>
	<?php
}

/** Status line with a coloured dot. */
function render_status( $state, $title, $detail, $why_link = false ) {
	?>
	<div class="breezy-ais-status">
		<span class="breezy-ais-dot is-<?php echo esc_attr( $state ); ?>" aria-hidden="true"></span>
		<div>
			<strong><?php echo esc_html( $title ); ?></strong>
			<span>
				<?php echo esc_html( $detail ); ?>
				<?php if ( $why_link ) : ?>
					<a href="<?php echo esc_url( tab_url( 'advanced' ) ); ?>"><?php esc_html_e( 'Why?', 'breezy-ai-search' ); ?></a>
				<?php endif; ?>
			</span>
		</div>
	</div>
	<?php
}

/** On/off form. The "on" button asks for confirmation (admin.js). */
function render_toggle_form( $turn_on ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="breezy-ais-inline-form">
		<input type="hidden" name="action" value="breezy_ai_search_toggle">
		<input type="hidden" name="enabled" value="<?php echo $turn_on ? '1' : '0'; ?>">
		<?php wp_nonce_field( 'breezy_ai_search_toggle' ); ?>
		<?php if ( $turn_on ) : ?>
			<button type="submit" class="button button-primary" data-breezy-ais-dialog="on"><?php esc_html_e( 'Switch search on', 'breezy-ai-search' ); ?></button>
		<?php else : ?>
			<button type="submit" class="button"><?php esc_html_e( 'Switch off', 'breezy-ai-search' ); ?></button>
		<?php endif; ?>
	</form>
	<?php
}

/** "Use Breezy AI Search for my site's search box" checkbox (saves on change). */
function render_site_search_form( array $s ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="breezy-ais-check-form">
		<input type="hidden" name="action" value="breezy_ai_search_prefs">
		<input type="hidden" name="has_site_search" value="1">
		<?php tab_field( 'configure' ); ?>
		<?php wp_nonce_field( 'breezy_ai_search_prefs' ); ?>
		<label>
			<input type="checkbox" name="use_site_search" value="1" <?php checked( ! empty( $s['use_site_search'] ) ); ?> data-breezy-ais-autosave>
			<?php esc_html_e( 'Use Breezy AI Search for my site\'s search box', 'breezy-ai-search' ); ?>
		</label>
		<span class="description"><?php esc_html_e( 'Works with WordPress\'s own search form, the Search block and most themes.', 'breezy-ai-search' ); ?></span>
		<noscript><button type="submit" class="button"><?php esc_html_e( 'Save', 'breezy-ai-search' ); ?></button></noscript>
	</form>
	<?php
}

/** A link tile into the portal. */
function render_tile( $title, $text, $path ) {
	?>
	<div class="breezy-ais-tile">
		<strong><?php echo esc_html( $title ); ?></strong>
		<span><?php echo esc_html( $text ); ?></span>
		<a href="<?php echo esc_url( portal_url( $path ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open portal', 'breezy-ai-search' ); ?>&nbsp;&#8599;</a>
	</div>
	<?php
}

/** Connection tab: what this site is connected to, ownership, and Disconnect. */
function render_tab_connection( array $s, $test_copy ) {
	$ownership = array(
		'verified'     => __( 'Verified via meta tag', 'breezy-ai-search' ),
		'not_verified' => __( 'Not verified yet', 'breezy-ai-search' ),
		'unknown'      => '' === $s['verify_token']
			? __( 'Connect through the portal to verify ownership', 'breezy-ai-search' )
			: __( 'Not checked yet', 'breezy-ai-search' ),
	);
	$types     = array(
		'production'  => __( 'Production', 'breezy-ai-search' ),
		'staging'     => __( 'Staging', 'breezy-ai-search' ),
		'development' => __( 'Development', 'breezy-ai-search' ),
		'local'       => __( 'Local', 'breezy-ai-search' ),
	);
	$type      = environment_type();
	?>
	<div class="breezy-ais-card breezy-ais-tabpanel">
		<dl class="breezy-ais-kv">
			<dt><?php esc_html_e( 'Site', 'breezy-ai-search' ); ?></dt>
			<dd><?php echo esc_html( connected_label() ); ?></dd>

			<dt><?php esc_html_e( 'Ownership', 'breezy-ai-search' ); ?></dt>
			<dd>
				<span class="breezy-ais-own is-<?php echo esc_attr( $s['ownership'] ); ?>"><?php echo esc_html( $ownership[ $s['ownership'] ] ?? $ownership['unknown'] ); ?></span>
				<?php if ( 'verified' !== $s['ownership'] && '' !== $s['verify_token'] && ! site_is_private_address() ) : ?>
					· <a href="<?php echo esc_url( action_url( 'recheck', array( 'breezy_ai_search_tab' => 'connection' ) ) ); ?>"><?php esc_html_e( 'Check again', 'breezy-ai-search' ); ?></a>
				<?php endif; ?>
				<?php if ( 'verified' !== $s['ownership'] ) : ?>
					<?php if ( site_is_private_address() ) : ?>
						<br><span class="breezy-ais-warn">
							<?php
							printf(
								/* translators: %s: this site's address. */
								esc_html__( "Ownership can't be verified from %s. The check loads your homepage from the internet, so local, private or password-protected addresses can't pass it. Verify on your live site instead. Search works either way.", 'breezy-ai-search' ),
								esc_html( site_host() )
							);
							?>
						</span>
					<?php elseif ( 'not_verified' === $s['ownership'] ) : ?>
						<br><span class="description"><?php esc_html_e( 'Search works either way. Verification needs your homepage to be reachable from the internet, so password-protected or private sites (for example behind a login or a firewall) can\'t be verified.', 'breezy-ai-search' ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
			</dd>

			<dt><?php esc_html_e( 'This site is', 'breezy-ai-search' ); ?></dt>
			<dd>
				<strong><?php echo esc_html( $types[ $type ] ?? $type ); ?></strong>
				<?php if ( ! $test_copy ) : ?>
					<?php esc_html_e( ', so search shows normally', 'breezy-ai-search' ); ?>
				<?php endif; ?>
			</dd>

			<dt><?php esc_html_e( 'Site key', 'breezy-ai-search' ); ?></dt>
			<dd class="code"><?php echo esc_html( str_repeat( '•', 12 ) . substr( $s['api_key'], -4 ) ); ?></dd>
			<dt><?php esc_html_e( 'Tenant ID', 'breezy-ai-search' ); ?></dt>
			<dd class="code"><?php echo esc_html( $s['tenant_id'] ); ?></dd>
			<?php if ( '' !== $s['site_id'] ) : ?>
				<dt><?php esc_html_e( 'Site ID', 'breezy-ai-search' ); ?></dt>
				<dd class="code"><?php echo esc_html( $s['site_id'] ); ?></dd>
			<?php endif; ?>
		</dl>

		<div class="breezy-ais-row">
			<div>
				<strong><?php esc_html_e( 'Disconnect this site', 'breezy-ai-search' ); ?></strong>
				<span><?php esc_html_e( 'Search stops showing on your site. Your account, pages and analytics stay in the portal.', 'breezy-ai-search' ); ?></span>
			</div>
			<a class="button breezy-ais-danger" href="<?php echo esc_url( action_url( 'disconnect' ) ); ?>" data-breezy-ais-dialog="disconnect"><?php esc_html_e( 'Disconnect', 'breezy-ai-search' ); ?></a>
		</div>
	</div>
	<?php
}

/** Advanced tab: the code on the pages, replacing it, and the test-copy setting. */
function render_tab_advanced( array $s, $test_copy ) {
	?>
	<div class="breezy-ais-card breezy-ais-tabpanel">
		<h2><?php esc_html_e( 'The code on your pages', 'breezy-ai-search' ); ?></h2>
		<p class="description"><?php esc_html_e( 'The plugin adds this at the end of every page while search is switched on. You don\'t need to paste it anywhere.', 'breezy-ai-search' ); ?></p>
		<label for="breezy-ais-embed" class="screen-reader-text"><?php esc_html_e( 'The code on your pages', 'breezy-ai-search' ); ?></label>
		<textarea id="breezy-ais-embed" rows="9" class="large-text code breezy-ais-embed" readonly spellcheck="false"><?php echo esc_textarea( embed_code() ); ?></textarea>
		<p>
			<button type="button" class="button" data-breezy-ais-copy="breezy-ais-embed" data-breezy-ais-copied="<?php esc_attr_e( 'Copied', 'breezy-ai-search' ); ?>"><?php esc_html_e( 'Copy code', 'breezy-ai-search' ); ?></button>
		</p>
		<p class="breezy-ais-tip"><?php esc_html_e( 'Added the Breezy AI Search code another way before, for example with WPCode? Remove it there so search doesn\'t load twice.', 'breezy-ai-search' ); ?></p>
	</div>

	<div class="breezy-ais-card">
		<h2><?php esc_html_e( 'Replace with a new code', 'breezy-ai-search' ); ?></h2>
		<p class="description"><?php esc_html_e( 'To point this site at a different account or site, copy the code from Configuration → Installation in the portal and paste it here. Search stays off until you switch it on again.', 'breezy-ai-search' ); ?></p>
		<?php render_code_form(); ?>
	</div>

	<?php if ( $test_copy ) : ?>
		<div class="breezy-ais-card breezy-ais-env">
			<h2><?php esc_html_e( 'Test copies of your site', 'breezy-ai-search' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="breezy-ais-check-form">
				<input type="hidden" name="action" value="breezy_ai_search_prefs">
				<input type="hidden" name="has_test_copies" value="1">
				<?php tab_field( 'advanced' ); ?>
				<?php wp_nonce_field( 'breezy_ai_search_prefs' ); ?>
				<label>
					<input type="checkbox" name="show_on_test_copies" value="1" <?php checked( ! empty( $s['show_on_test_copies'] ) ); ?> data-breezy-ais-autosave>
					<strong><?php esc_html_e( 'Also show search on test copies of my site', 'breezy-ai-search' ); ?></strong>
				</label>
				<span class="description"><?php esc_html_e( 'Test searches will count in your analytics and use AI answers from your plan.', 'breezy-ai-search' ); ?></span>
				<noscript><button type="submit" class="button"><?php esc_html_e( 'Save', 'breezy-ai-search' ); ?></button></noscript>
			</form>
			<p>
				<strong><?php esc_html_e( 'About this setting.', 'breezy-ai-search' ); ?></strong>
				<?php esc_html_e( 'WordPress has a built-in setting that labels each site as Production (your live site), Staging, Development or Local. It\'s usually set by your host or tool (for example staging sites on managed hosts, or Local by Flywheel), or in wp-config.php with WP_ENVIRONMENT_TYPE. If it isn\'t set, WordPress treats the site as Production. Breezy AI Search only reads it, and never changes it.', 'breezy-ai-search' ); ?>
			</p>

		</div>
	<?php endif; ?>
	<?php
}

/** Confirmation dialogs (opened by admin.js; without JavaScript the buttons act straight away). */
function render_dialogs() {
	render_dialog(
		'on',
		__( 'Switch search on?', 'breezy-ai-search' ),
		array(
			__( 'Search will appear on your live site: your site\'s search box opens Breezy AI Search, plus anything you\'ve set in the portal\'s Configuration.', 'breezy-ai-search' ),
			__( 'You can switch it off any time. If you use a page cache, clear it so every visitor sees the change.', 'breezy-ai-search' ),
		),
		__( 'Switch search on', 'breezy-ai-search' )
	);
	render_dialog(
		'disconnect',
		__( 'Disconnect this site?', 'breezy-ai-search' ),
		array(
			__( 'Search will stop showing on your site and the verification tag is removed.', 'breezy-ai-search' ),
			__( 'Your account, pages and analytics stay safe in the portal.', 'breezy-ai-search' ),
		),
		__( 'Disconnect', 'breezy-ai-search' ),
		true
	);
	render_dialog(
		'notready',
		__( 'Search is still loading', 'breezy-ai-search' ),
		array( __( 'Try again in a moment.', 'breezy-ai-search' ) )
	);
}

/**
 * One dialog. With no confirm label it is a plain message with an OK button.
 *
 * @param string   $id            Short id.
 * @param string   $title         Heading.
 * @param string[] $paragraphs    Body text.
 * @param string   $confirm_label Label of the action button.
 * @param bool     $danger        Whether the action is destructive.
 */
function render_dialog( $id, $title, array $paragraphs, $confirm_label = '', $danger = false ) {
	$dom_id = 'breezy-ais-dialog-' . $id;
	?>
	<dialog class="breezy-ais-dialog" id="<?php echo esc_attr( $dom_id ); ?>" aria-labelledby="<?php echo esc_attr( $dom_id ); ?>-title">
		<div class="breezy-ais-dialog-body">
			<h2 id="<?php echo esc_attr( $dom_id ); ?>-title"><?php echo esc_html( $title ); ?></h2>
			<?php foreach ( $paragraphs as $paragraph ) : ?>
				<p><?php echo esc_html( $paragraph ); ?></p>
			<?php endforeach; ?>
			<div class="breezy-ais-dialog-actions">
				<?php if ( '' !== $confirm_label ) : ?>
					<button type="button" class="button" data-breezy-ais-dialog-close><?php esc_html_e( 'Cancel', 'breezy-ai-search' ); ?></button>
					<button type="button" class="button button-primary<?php echo $danger ? ' breezy-ais-danger-solid' : ''; ?>" data-breezy-ais-dialog-confirm><?php echo esc_html( $confirm_label ); ?></button>
				<?php else : ?>
					<button type="button" class="button button-primary" data-breezy-ais-dialog-close><?php esc_html_e( 'OK', 'breezy-ai-search' ); ?></button>
				<?php endif; ?>
			</div>
		</div>
	</dialog>
	<?php
}

/** Self-serve help line. */
function render_help_line() {
	?>
	<p class="breezy-ais-help">
		<?php esc_html_e( 'Guides and help:', 'breezy-ai-search' ); ?>
		<a href="https://www.breezyplugins.com/ai-search/" target="_blank" rel="noopener">www.breezyplugins.com/ai-search/</a>
		&nbsp;·&nbsp;
		<?php esc_html_e( 'Found a bug or have feedback? Use Feedback in the portal.', 'breezy-ai-search' ); ?>
		<a href="<?php echo esc_url( portal_url( '/dashboard' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open portal', 'breezy-ai-search' ); ?>&nbsp;&#8599;</a>
	</p>
	<?php
}
