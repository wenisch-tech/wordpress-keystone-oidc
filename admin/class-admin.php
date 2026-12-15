<?php
/**
 * OIDC Provider Admin
 *
 * Registers the admin menu and handles client management UI.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KEYSTONE_OIDC_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_keystone_oidc_save_client', array( $this, 'handle_save_client' ) );
		add_action( 'admin_post_keystone_oidc_delete_client', array( $this, 'handle_delete_client' ) );
		add_action( 'admin_post_keystone_oidc_reset_secret', array( $this, 'handle_reset_secret' ) );
		add_action( 'admin_post_keystone_oidc_rotate_keys', array( $this, 'handle_rotate_keys' ) );
		add_action( 'show_user_profile', array( $this, 'render_profile_consents' ) );
		add_action( 'edit_user_profile', array( $this, 'render_profile_consents' ) );
		add_action( 'admin_post_keystone_oidc_withdraw_consent', array( $this, 'handle_withdraw_consent' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( KEYSTONE_OIDC_PLUGIN_FILE ), array( $this, 'add_plugin_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_plugin_row_meta' ), 10, 2 );
	}

	// -------------------------------------------------------------------------
	// Plugin action links
	// -------------------------------------------------------------------------

	/**
	 * Add Settings link to plugin action links on plugins page.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array
	 */
	public function add_plugin_action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=wp-oidc-settings' ) ),
			esc_html__( 'Settings', 'keystone-oidc' )
		);
		return array_merge( array( $settings_link ), $links );
	}

	/**
	 * Add meta links to the plugin row on the plugins screen.
	 *
	 * @param array  $links Existing plugin row meta links.
	 * @param string $file  Plugin file path relative to the plugins directory.
	 * @return array
	 */
	public function add_plugin_row_meta( $links, $file ) {
		if ( plugin_basename( KEYSTONE_OIDC_PLUGIN_FILE ) !== $file ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( 'https://keystone-oidc.wenisch.tech/' ),
			esc_html__( 'Documentation', 'keystone-oidc' )
		);

		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( 'https://github.com/wenisch-tech/wordpress-keystone-oidc/issues/new' ),
			esc_html__( 'Report a bug', 'keystone-oidc' )
		);

		return $links;
	}

	// -------------------------------------------------------------------------
	// Menu
	// -------------------------------------------------------------------------

	public function register_menu() {
		add_menu_page(
			__( 'OIDC Provider', 'keystone-oidc' ),
			__( 'OIDC Provider', 'keystone-oidc' ),
			'manage_options',
			'wp-oidc-clients',
			array( $this, 'page_clients' ),
			'dashicons-shield',
			81
		);

		add_submenu_page(
			'wp-oidc-clients',
			__( 'Clients', 'keystone-oidc' ),
			__( 'Clients', 'keystone-oidc' ),
			'manage_options',
			'wp-oidc-clients',
			array( $this, 'page_clients' )
		);

		add_submenu_page(
			'wp-oidc-clients',
			__( 'Add Client', 'keystone-oidc' ),
			__( 'Add Client', 'keystone-oidc' ),
			'manage_options',
			'wp-oidc-add-client',
			array( $this, 'page_add_client' )
		);

		add_submenu_page(
			'wp-oidc-clients',
			__( 'Settings', 'keystone-oidc' ),
			__( 'Settings', 'keystone-oidc' ),
			'manage_options',
			'wp-oidc-settings',
			array( $this, 'page_settings' )
		);
	}

	// -------------------------------------------------------------------------
	// Assets
	// -------------------------------------------------------------------------

	public function enqueue_assets( $hook ) {
		$oidc_pages = array(
			'toplevel_page_wp-oidc-clients',
			'oidc-server_page_wp-oidc-add-client',
			'oidc-server_page_wp-oidc-settings',
		);

		if ( ! in_array( $hook, $oidc_pages, true ) && false === strpos( $hook, 'wp-oidc' ) ) {
			return;
		}

		wp_enqueue_style( 'keystone-oidc-admin', KEYSTONE_OIDC_PLUGIN_URL . 'admin/css/admin.css', array(), KEYSTONE_OIDC_VERSION );

		wp_register_script( 'keystone-oidc-admin', KEYSTONE_OIDC_PLUGIN_URL . 'admin/js/keystone-oidc-admin.js', array(), KEYSTONE_OIDC_VERSION, true );
		wp_localize_script(
			'keystone-oidc-admin',
			'keystoneOidc',
			array(
				'copied' => __( 'Copied!', 'keystone-oidc' ),
			)
		);
		wp_enqueue_script( 'keystone-oidc-admin' );
	}

	// -------------------------------------------------------------------------
	// Pages
	// -------------------------------------------------------------------------

	public function page_clients() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'keystone-oidc' ) );
		}

		// Handle edit sub-page. Nonce is verified before reading the parameter.
		if ( isset( $_GET['client_id'] ) ) {
			check_admin_referer( 'keystone_oidc_view_client' );
			$client_id = sanitize_text_field( wp_unslash( $_GET['client_id'] ) );
			$client    = KEYSTONE_OIDC_Client_Manager::get_client( $client_id );
			if ( $client ) {
				include KEYSTONE_OIDC_PLUGIN_DIR . 'admin/views/page-client-edit.php';
				return;
			}
		}

		$clients = KEYSTONE_OIDC_Client_Manager::get_all_clients();
		include KEYSTONE_OIDC_PLUGIN_DIR . 'admin/views/page-clients.php';
	}

	public function page_add_client() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'keystone-oidc' ) );
		}
		$client = null;
		include KEYSTONE_OIDC_PLUGIN_DIR . 'admin/views/page-client-edit.php';
	}

	public function page_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'keystone-oidc' ) );
		}
		include KEYSTONE_OIDC_PLUGIN_DIR . 'admin/views/page-settings.php';
	}

	/**
	 * "Connected applications" section on the profile page: remembered approvals with a withdraw button.
	 *
	 * @param WP_User $user Profile owner.
	 */
	public function render_profile_consents( $user ) {
		if ( ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}
		$consents = KEYSTONE_OIDC_Consent_Manager::get( $user->ID );
		if ( ! $consents ) {
			return;
		}
		?>
		<h2><?php esc_html_e( 'Connected applications', 'keystone-oidc' ); ?></h2>
		<table class="form-table" role="presentation">
			<?php foreach ( $consents as $client_id => $consent ) : ?>
				<?php
				$client = KEYSTONE_OIDC_Client_Manager::get_client( $client_id );
				if ( ! $client ) {
					continue;
				}
				$withdraw_url = wp_nonce_url(
					add_query_arg(
						array(
							'action'    => 'keystone_oidc_withdraw_consent',
							'user_id'   => $user->ID,
							'client_id' => $client_id,
						),
						admin_url( 'admin-post.php' )
					),
					'keystone_oidc_withdraw_consent_' . $user->ID . '_' . $client_id
				);
				?>
				<tr>
					<th scope="row"><?php echo esc_html( $client->client_name ); ?></th>
					<td>
						<?php
						printf(
							/* translators: 1: scopes, 2: date */
							esc_html__( 'Allowed: %1$s (since %2$s)', 'keystone-oidc' ),
							esc_html( $consent['scope'] ),
							esc_html( wp_date( get_option( 'date_format' ), (int) $consent['granted_at'] ) )
						);
						?>
						<a class="button" href="<?php echo esc_url( $withdraw_url ); ?>"><?php esc_html_e( 'Remove access', 'keystone-oidc' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
		<?php
	}

	/**
	 * Withdraw a remembered approval and revoke the user's tokens for that client.
	 */
	public function handle_withdraw_consent() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$user_id   = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
		$client_id = isset( $_GET['client_id'] ) ? sanitize_text_field( wp_unslash( $_GET['client_id'] ) ) : '';
		// phpcs:enable
		check_admin_referer( 'keystone_oidc_withdraw_consent_' . $user_id . '_' . $client_id );
		if ( ! $user_id || ! current_user_can( 'edit_user', $user_id ) ) {
			wp_die( esc_html__( 'Permission denied.', 'keystone-oidc' ) );
		}

		KEYSTONE_OIDC_Token_Manager::revoke_user_tokens( $user_id, $client_id );
		KEYSTONE_OIDC_Consent_Manager::revoke( $user_id, $client_id );

		wp_safe_redirect( get_current_user_id() === $user_id ? get_edit_profile_url( $user_id ) : get_edit_user_link( $user_id ) );
		exit;
	}

	/**
	 * Build an unescaped admin URL for redirecting to a client edit view.
	 *
	 * wp_nonce_url() returns an HTML-escaped URL, which is not suitable for
	 * Location headers because &amp; breaks subsequent query arguments.
	 *
	 * @param string $client_id Client ID.
	 * @param array  $args      Additional query arguments.
	 * @return string
	 */
	private function get_client_redirect_url( $client_id, array $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'page'      => 'wp-oidc-clients',
					'client_id' => $client_id,
					'_wpnonce'  => wp_create_nonce( 'keystone_oidc_view_client' ),
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	// -------------------------------------------------------------------------
	// Handlers
	// -------------------------------------------------------------------------

	public function handle_save_client() {
		check_admin_referer( 'keystone_oidc_save_client' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'keystone-oidc' ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$client_id     = isset( $_POST['client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['client_id'] ) ) : '';
		$name          = isset( $_POST['client_name'] ) ? sanitize_text_field( wp_unslash( $_POST['client_name'] ) ) : '';
		$redirect_uris = isset( $_POST['redirect_uris'] ) ? sanitize_textarea_field( wp_unslash( $_POST['redirect_uris'] ) ) : '';
		$scopes        = isset( $_POST['allowed_scopes'] ) ? sanitize_text_field( wp_unslash( $_POST['allowed_scopes'] ) ) : 'openid profile email';
		$client_type   = KEYSTONE_OIDC_Client_Manager::sanitize_client_type( isset( $_POST['client_type'] ) ? sanitize_text_field( wp_unslash( $_POST['client_type'] ) ) : 'confidential' );
		$consent_mode  = KEYSTONE_OIDC_Client_Manager::sanitize_consent_mode( isset( $_POST['consent_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['consent_mode'] ) ) : 'ask' );
		// phpcs:enable

		if ( empty( $name ) || empty( $redirect_uris ) ) {
			$redirect_url = add_query_arg(
				array(
					'page'      => $client_id ? 'wp-oidc-clients' : 'wp-oidc-add-client',
					'client_id' => $client_id,
					'error'     => 'missing_fields',
				),
				admin_url( 'admin.php' )
			);
			if ( $client_id ) {
				$redirect_url = add_query_arg( '_wpnonce', wp_create_nonce( 'keystone_oidc_view_client' ), $redirect_url );
			}
			wp_safe_redirect( $redirect_url );
			exit;
		}

		$uris = array_filter( array_map( 'trim', explode( "\n", $redirect_uris ) ) );

		if ( $client_id ) {
			// Update existing.
			$result = KEYSTONE_OIDC_Client_Manager::update_client( $client_id, $name, $uris, $scopes, $client_type, null, $consent_mode );
			if ( is_wp_error( $result ) ) {
				$error_code = 'invalid_redirect_uri' === $result->get_error_code() ? 'invalid_redirect_uri' : 'db_error';
				wp_safe_redirect( $this->get_client_redirect_url( $client_id, array( 'error' => $error_code ) ) );
				exit;
			}
			wp_safe_redirect( $this->get_client_redirect_url( $client_id, array( 'updated' => '1' ) ) );
		} else {
			// Create new.
			$result = KEYSTONE_OIDC_Client_Manager::create_client( $name, $uris, $scopes, $client_type, false, $consent_mode );
			if ( is_wp_error( $result ) ) {
				$error_code = 'invalid_redirect_uri' === $result->get_error_code() ? 'invalid_redirect_uri' : 'db_error';
				wp_safe_redirect( add_query_arg( array( 'page' => 'wp-oidc-add-client', 'error' => $error_code ), admin_url( 'admin.php' ) ) );
				exit;
			}

			// Store plaintext secret in a transient for one-time display.
			// Public clients have no usable secret, so there is nothing to show.
			if ( 'public' !== $client_type ) {
				set_transient( 'keystone_oidc_new_secret_' . $result['client_id'], $result['client_secret'], 300 );
			}

			wp_safe_redirect(
				$this->get_client_redirect_url( $result['client_id'], array( 'created' => '1' ) )
			);
		}
		exit;
	}

	public function handle_delete_client() {
		check_admin_referer( 'keystone_oidc_delete_client' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'keystone-oidc' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$client_id = isset( $_POST['client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['client_id'] ) ) : '';
		KEYSTONE_OIDC_Client_Manager::delete_client( $client_id );

		wp_safe_redirect( add_query_arg( array( 'page' => 'wp-oidc-clients', 'deleted' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_reset_secret() {
		check_admin_referer( 'keystone_oidc_reset_secret' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'keystone-oidc' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$client_id = isset( $_POST['client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['client_id'] ) ) : '';
		$result    = KEYSTONE_OIDC_Client_Manager::reset_secret( $client_id );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( $this->get_client_redirect_url( $client_id, array( 'error' => 'reset_failed' ) ) );
			exit;
		}

		// Store new plaintext secret in a transient for one-time display.
		set_transient( 'keystone_oidc_new_secret_' . $client_id, $result, 300 );

		wp_safe_redirect( $this->get_client_redirect_url( $client_id, array( 'secret_reset' => '1' ) ) );
		exit;
	}

	public function handle_rotate_keys() {
		check_admin_referer( 'keystone_oidc_rotate_keys' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'keystone-oidc' ) );
		}

		$result = KEYSTONE_OIDC_Token_Manager::generate_keys();
		$status = $result ? 'keys_rotated' : 'key_error';

		wp_safe_redirect( add_query_arg( array( 'page' => 'wp-oidc-settings', $status => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
