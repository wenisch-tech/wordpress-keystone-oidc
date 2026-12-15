<?php
/**
 * Admin view: Clients list / Edit client
 *
 * Variables available:
 *   $client  – DB row (object) when editing, null when creating.
 *   $clients – Array of all client DB rows (list page only).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$keystone_oidc_is_edit  = isset( $client ) && $client;
$keystone_oidc_page     = $keystone_oidc_is_edit ? 'wp-oidc-clients' : 'wp-oidc-add-client';
// phpcs:disable WordPress.Security.NonceVerification.Recommended
$keystone_oidc_created      = isset( $_GET['created'] ) && '1' === $_GET['created'];
$keystone_oidc_updated      = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
$keystone_oidc_secret_reset = isset( $_GET['secret_reset'] ) && '1' === $_GET['secret_reset'];
$keystone_oidc_error        = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';
// phpcs:enable

$keystone_oidc_new_secret = '';
if ( $keystone_oidc_is_edit && ( $keystone_oidc_created || $keystone_oidc_secret_reset ) ) {
	$keystone_oidc_new_secret = get_transient( 'keystone_oidc_new_secret_' . $client->client_id );
	if ( $keystone_oidc_new_secret ) {
		delete_transient( 'keystone_oidc_new_secret_' . $client->client_id );
	}
}

$keystone_oidc_redirect_uris_text = '';
if ( $keystone_oidc_is_edit ) {
	$keystone_oidc_uris = KEYSTONE_OIDC_Client_Manager::get_redirect_uris( $client );
	$keystone_oidc_redirect_uris_text = implode( "\n", $keystone_oidc_uris );
}

$keystone_oidc_all_scopes = array(
	'openid'  => __( 'openid – Required for OIDC', 'keystone-oidc' ),
	'profile' => __( 'profile – Name, username', 'keystone-oidc' ),
	'email'   => __( 'email – Email address', 'keystone-oidc' ),
	'roles'   => __( 'roles – WordPress roles', 'keystone-oidc' ),
);

$keystone_oidc_active_scopes = $keystone_oidc_is_edit ? explode( ' ', $client->allowed_scopes ) : array( 'openid', 'profile', 'email' );

$keystone_oidc_title = $keystone_oidc_is_edit
	/* translators: %s: client name */
	? sprintf( __( 'Edit Client: %s', 'keystone-oidc' ), esc_html( $client->client_name ) )
	: __( 'Add New Client', 'keystone-oidc' );
?>
<div class="wrap wp-oidc-wrap">
	<h1 class="wp-heading-inline"><?php echo esc_html( $keystone_oidc_title ); ?></h1>
	<?php if ( ! $keystone_oidc_is_edit ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-oidc-clients' ) ); ?>" class="page-title-action">
			&larr; <?php esc_html_e( 'Back to Clients', 'keystone-oidc' ); ?>
		</a>
	<?php endif; ?>
	<hr class="wp-header-end">

	<?php if ( $keystone_oidc_error === 'missing_fields' ) : ?>
		<div class="notice notice-error"><p><?php esc_html_e( 'Please fill in all required fields.', 'keystone-oidc' ); ?></p></div>
	<?php elseif ( $keystone_oidc_error === 'invalid_redirect_uri' ) : ?>
		<div class="notice notice-error"><p><?php esc_html_e( 'A redirect URI is invalid. Use http(s) URLs, or for public clients a reverse-domain scheme such as com.example.app:/callback (no fragments or spaces).', 'keystone-oidc' ); ?></p></div>
	<?php elseif ( $keystone_oidc_error === 'db_error' ) : ?>
		<div class="notice notice-error"><p><?php esc_html_e( 'A database error occurred. Please try again.', 'keystone-oidc' ); ?></p></div>
	<?php elseif ( $keystone_oidc_error === 'reset_failed' ) : ?>
		<div class="notice notice-error"><p><?php esc_html_e( 'Failed to reset client secret.', 'keystone-oidc' ); ?></p></div>
	<?php endif; ?>

	<?php if ( $keystone_oidc_updated ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Client updated successfully.', 'keystone-oidc' ); ?></p></div>
	<?php endif; ?>

	<?php if ( $keystone_oidc_new_secret ) : ?>
		<div class="notice notice-warning wp-oidc-secret-notice">
			<p>
				<strong><?php echo $keystone_oidc_created ? esc_html__( 'Client created!', 'keystone-oidc' ) : esc_html__( 'Secret reset!', 'keystone-oidc' ); ?></strong>
				<?php esc_html_e( 'Copy your client secret now – it will not be shown again.', 'keystone-oidc' ); ?>
			</p>
			<div class="wp-oidc-secret-box">
				<code id="client-secret-value"><?php echo esc_html( $keystone_oidc_new_secret ); ?></code>
				<button type="button" class="button button-small wp-oidc-copy-btn" data-target="client-secret-value">
					<?php esc_html_e( 'Copy', 'keystone-oidc' ); ?>
				</button>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $keystone_oidc_is_edit ) : ?>
		<!-- Client credentials display -->
		<div class="wp-oidc-credentials-card">
			<h2><?php esc_html_e( 'Client Credentials', 'keystone-oidc' ); ?></h2>
			<table class="wp-oidc-credentials-table">
				<tr>
					<th><?php esc_html_e( 'Client ID', 'keystone-oidc' ); ?></th>
					<td>
						<code id="client-id-value"><?php echo esc_html( $client->client_id ); ?></code>
						<button type="button" class="button button-small wp-oidc-copy-btn" data-target="client-id-value">
							<?php esc_html_e( 'Copy', 'keystone-oidc' ); ?>
						</button>
					</td>
				</tr>
				<?php if ( KEYSTONE_OIDC_Client_Manager::is_public( $client ) ) : ?>
				<tr>
					<th><?php esc_html_e( 'Client Secret', 'keystone-oidc' ); ?></th>
					<td><em><?php esc_html_e( 'None – public client (PKCE with S256 required).', 'keystone-oidc' ); ?></em></td>
				</tr>
				<?php else : ?>
				<tr>
					<th><?php esc_html_e( 'Client Secret', 'keystone-oidc' ); ?></th>
					<td>
						<span class="wp-oidc-secret-masked"><?php esc_html_e( '(hidden – reset to reveal)', 'keystone-oidc' ); ?></span>
						<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wp-oidc-inline-form"
							onsubmit="return confirm('<?php echo esc_js( __( 'Are you sure? This will invalidate the current secret.', 'keystone-oidc' ) ); ?>')">
							<?php wp_nonce_field( 'keystone_oidc_reset_secret' ); ?>
							<input type="hidden" name="action" value="keystone_oidc_reset_secret">
							<input type="hidden" name="client_id" value="<?php echo esc_attr( $client->client_id ); ?>">
							<button type="submit" class="button button-small button-link-delete">
								<?php esc_html_e( 'Reset Secret', 'keystone-oidc' ); ?>
							</button>
						</form>
					</td>
				</tr>
				<?php endif; ?>
				<tr>
					<th><?php esc_html_e( 'Discovery URL', 'keystone-oidc' ); ?></th>
					<td>
						<code id="discovery-url"><?php echo esc_html( KEYSTONE_OIDC_Provider::get_endpoint_url( '.well-known/openid-configuration' ) ); ?></code>
						<button type="button" class="button button-small wp-oidc-copy-btn" data-target="discovery-url">
							<?php esc_html_e( 'Copy', 'keystone-oidc' ); ?>
						</button>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Created', 'keystone-oidc' ); ?></th>
					<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $client->created_at ) ) ); ?></td>
				</tr>
			</table>
		</div>
	<?php endif; ?>

	<!-- Edit / Create form -->
	<div class="wp-oidc-form-card">
		<?php if ( $keystone_oidc_is_edit ) : ?>
			<h2><?php esc_html_e( 'Configuration', 'keystone-oidc' ); ?></h2>
		<?php else : ?>
			<h2><?php esc_html_e( 'Client Details', 'keystone-oidc' ); ?></h2>
		<?php endif; ?>
		<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'keystone_oidc_save_client' ); ?>
			<input type="hidden" name="action" value="keystone_oidc_save_client">
			<?php if ( $keystone_oidc_is_edit ) : ?>
				<input type="hidden" name="client_id" value="<?php echo esc_attr( $client->client_id ); ?>">
			<?php endif; ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="client_name"><?php esc_html_e( 'Application Name', 'keystone-oidc' ); ?> <span class="required">*</span></label>
					</th>
					<td>
						<input type="text" id="client_name" name="client_name" class="regular-text"
							value="<?php echo $keystone_oidc_is_edit ? esc_attr( $client->client_name ) : ''; ?>"
							placeholder="<?php esc_attr_e( 'My Application', 'keystone-oidc' ); ?>" required>
						<p class="description"><?php esc_html_e( 'A friendly name for this client application.', 'keystone-oidc' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="redirect_uris"><?php esc_html_e( 'Redirect URIs', 'keystone-oidc' ); ?> <span class="required">*</span></label>
					</th>
					<td>
						<textarea id="redirect_uris" name="redirect_uris" rows="4" class="large-text code"
							placeholder="https://example.com/callback" required><?php echo esc_textarea( $keystone_oidc_redirect_uris_text ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One URI per line. These are the allowed callback URLs after authorization. Native apps (public clients) may use a reverse-domain scheme such as com.example.app:/oauth2redirect.', 'keystone-oidc' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="client_type"><?php esc_html_e( 'Client Type', 'keystone-oidc' ); ?></label>
					</th>
					<td>
						<?php $keystone_oidc_client_type = $keystone_oidc_is_edit && KEYSTONE_OIDC_Client_Manager::is_public( $client ) ? 'public' : 'confidential'; ?>
						<select id="client_type" name="client_type">
							<option value="confidential" <?php selected( $keystone_oidc_client_type, 'confidential' ); ?>><?php esc_html_e( 'Confidential (server-side app with a client secret)', 'keystone-oidc' ); ?></option>
							<option value="public" <?php selected( $keystone_oidc_client_type, 'public' ); ?>><?php esc_html_e( 'Public (SPA / mobile app, no secret, PKCE required)', 'keystone-oidc' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Confidential clients must authenticate with their secret at the token endpoint. Public clients cannot keep a secret and must use PKCE (S256).', 'keystone-oidc' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Allowed Scopes', 'keystone-oidc' ); ?></th>
					<td>
						<?php foreach ( $keystone_oidc_all_scopes as $keystone_oidc_scope_key => $keystone_oidc_scope_label ) : ?>
							<label class="wp-oidc-scope-label">
								<input type="checkbox" name="scope_<?php echo esc_attr( $keystone_oidc_scope_key ); ?>" value="1"
									<?php checked( in_array( $keystone_oidc_scope_key, $keystone_oidc_active_scopes, true ) ); ?>
									<?php if ( 'openid' === $keystone_oidc_scope_key ) { echo 'disabled checked'; } ?>>
								<?php echo esc_html( $keystone_oidc_scope_label ); ?>
							</label><br>
						<?php endforeach; ?>
						<input type="hidden" name="allowed_scopes" id="allowed_scopes_hidden" value="<?php echo esc_attr( implode( ' ', $keystone_oidc_active_scopes ) ); ?>">
						<p class="description"><?php esc_html_e( 'The "openid" scope is always required.', 'keystone-oidc' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Consent', 'keystone-oidc' ); ?></th>
					<td>
						<?php $keystone_oidc_consent_mode = $keystone_oidc_is_edit ? KEYSTONE_OIDC_Client_Manager::get_consent_mode( $client ) : 'ask'; ?>
						<select name="consent_mode" id="consent_mode">
							<option value="ask" <?php selected( $keystone_oidc_consent_mode, 'ask' ); ?>><?php esc_html_e( 'Always ask', 'keystone-oidc' ); ?></option>
							<option value="remember" <?php selected( $keystone_oidc_consent_mode, 'remember' ); ?>><?php esc_html_e( 'Ask once, then remember', 'keystone-oidc' ); ?></option>
							<option value="skip" <?php selected( $keystone_oidc_consent_mode, 'skip' ); ?>><?php esc_html_e( 'Never ask (skip consent)', 'keystone-oidc' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( '"Ask once" shows the consent screen with a "Remember my choice" checkbox and skips it afterwards, as long as the same or fewer scopes are requested. Users can withdraw access on their profile page. "Never ask" signs users in without any screen: enable it only for applications you operate yourself. Public clients are still asked unless the redirect URI uses https.', 'keystone-oidc' ); ?></p>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary">
					<?php if ( $keystone_oidc_is_edit ) : ?>
						<?php esc_html_e( 'Save Changes', 'keystone-oidc' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Create Client', 'keystone-oidc' ); ?>
					<?php endif; ?>
				</button>
				<?php if ( $keystone_oidc_is_edit ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-oidc-clients' ) ); ?>" class="button">
						<?php esc_html_e( 'Cancel', 'keystone-oidc' ); ?>
					</a>
				<?php endif; ?>
			</p>
		</form>
	</div>

	<?php if ( $keystone_oidc_is_edit ) : ?>
		<div class="wp-oidc-danger-zone">
			<h2><?php esc_html_e( 'Danger Zone', 'keystone-oidc' ); ?></h2>
			<p><?php esc_html_e( 'Deleting a client is permanent and will revoke all associated tokens.', 'keystone-oidc' ); ?></p>
			<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
				onsubmit="return confirm('<?php echo esc_js( __( 'Delete this client and all its tokens? This cannot be undone.', 'keystone-oidc' ) ); ?>')">
				<?php wp_nonce_field( 'keystone_oidc_delete_client' ); ?>
				<input type="hidden" name="action" value="keystone_oidc_delete_client">
				<input type="hidden" name="client_id" value="<?php echo esc_attr( $client->client_id ); ?>">
				<button type="submit" class="button button-link-delete">
					<?php esc_html_e( 'Delete Client', 'keystone-oidc' ); ?>
				</button>
			</form>
		</div>
	<?php endif; ?>
</div>
