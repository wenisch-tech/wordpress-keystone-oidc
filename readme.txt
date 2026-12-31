=== Keystone OIDC ===
Contributors: jfwenisch
Tags: oidc, openid-connect, sso, authentication, oauth2
Requires at least: 5.6
Tested up to: 7.2
Stable tag: 3.2.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn your WordPress site into an OIDC identity provider and manage unlimited clients through a simple admin panel.

== Description ==

Keystone OIDC transforms your WordPress installation into a fully-featured **OpenID Connect (OIDC) identity provider**, allowing other applications to authenticate users via your WordPress user database.

= Key Features =

* **OIDC Authorization Code Flow** with PKCE support
* **RS256 JWT** signed access tokens and ID tokens
* **Admin UI** to create and manage multiple OIDC clients
* **Client secret management** – generate and reset secrets securely (shown only once)
* **OIDC Discovery** endpoint (`/wenisch-tech/keystone-oidc/.well-known/openid-configuration`) for automatic client configuration
* **Standard scopes**: `openid`, `profile`, `email`
* **WordPress roles** – the optional `roles` scope adds a `roles` claim with the user's WordPress roles to the ID token and UserInfo response
* **Refresh tokens** for long-lived sessions
* **Zero additional configuration** after install – just create a client and you're ready

= Quick Start =

1. Install and activate the plugin
2. Go to **OIDC Provider → Add Client** in your WordPress admin
3. Enter your application name and redirect URI(s)
4. Copy the generated **Client ID** and **Client Secret** (shown once)
5. Configure your OIDC client application with the discovery URL shown in the settings

= Documentation =

Full documentation (installation, client types, endpoint reference, upgrade notes and troubleshooting) is available at [keystone-oidc.wenisch.tech](https://keystone-oidc.wenisch.tech/).

= Endpoints =

All URLs are relative to your WordPress site root.

* **Discovery:** `/wenisch-tech/keystone-oidc/.well-known/openid-configuration`
* **Authorization:** `/wenisch-tech/keystone-oidc/oauth/authorize`
* **Token:** `/wenisch-tech/keystone-oidc/oauth/token`
* **UserInfo:** `/wenisch-tech/keystone-oidc/oauth/userinfo`
* **JWKS:** `/wenisch-tech/keystone-oidc/oauth/jwks`

Compatibility aliases are also routed under `/wenisch-tech/keystone-oidc/protocol/openid-connect/*` for clients that still derive Keycloak-style paths from the custom issuer URI. These aliases are not advertised in discovery.

= UserInfo Example =

For `openid profile email`, `/wenisch-tech/keystone-oidc/oauth/userinfo` returns:

    {
      "sub": "42",
      "name": "Jane Doe",
      "given_name": "Jane",
      "family_name": "Doe",
      "preferred_username": "jane",
      "email": "jane@example.com",
      "email_verified": true
    }

`sub` is the WordPress user ID as a string, `preferred_username` is the WordPress `user_login`, and `email` is the WordPress `user_email`.

With the `roles` scope, the response also contains a flat `roles` array of WordPress role slugs:

    "roles": ["editor"]

The `roles` scope is opt-in: tick it in the client's **Allowed Scopes** and request it from your application (for example `scope=openid profile email roles`). Capabilities are not exposed, and WordPress has no native groups, so no `groups` claim is sent.


== Installation ==

1. Upload the `keystone-oidc` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu
3. Navigate to **OIDC Provider** in the admin sidebar to create your first client

Alternatively, download the `keystone-oidc.zip` from the [GitHub Releases](https://github.com/wenisch-tech/wordpress-keystone-oidc/releases) page and upload it via **Plugins → Add New → Upload Plugin**.

== Frequently Asked Questions ==

= What OIDC flows are supported? =

Authorization Code Flow (confidential clients authenticate with their secret, public clients use PKCE). This is the most secure flow and suitable for all application types.

= Where is the client secret stored? =

Client secrets are **hashed** using WordPress's password hashing (bcrypt). The plaintext secret is shown only once upon creation or reset and is never stored in the database.

= Can I send WordPress roles to my application? =

Yes. Enable the `roles` scope for the client and request it. The user's WordPress roles (such as `administrator` or `editor`) are sent as a `roles` array in the ID token and UserInfo response. Developers can change the list with the `keystone_oidc_user_roles` filter.

= Does this plugin support multiple clients? =

Yes – you can create as many OIDC clients as you need from the admin panel.

= What happens if I rotate signing keys? =

All previously issued tokens will immediately become invalid. Use the **Settings** page to rotate keys when needed (e.g., after a security incident).

= Is PKCE supported? =

Yes, both `S256` and `plain` code challenge methods are supported. Public clients (no secret) must use `S256`. Confidential clients must always authenticate with their client secret at the token endpoint.

= What are public and confidential clients? =

A confidential client is a server-side application that can keep a secret. A public client (single-page or mobile app) cannot, so it uses PKCE instead. Set the type per client under OIDC Provider > Clients. Existing clients are treated as confidential after an update.

= Can native mobile apps use Keystone OIDC? =

Yes. Register a public client and use either an `https` redirect (Android App Links / iOS Universal Links) or a reverse-domain private-use scheme such as `com.example.app:/oauth2redirect` (RFC 8252). PKCE with S256 is mandatory for public clients.

= Can users sign in without approving access every time? =

Yes. Set the client's **Consent** option to *Never ask*, or to *Ask once, then remember* to ask each user only the first time. Signed-in WordPress users then reach that application directly. It is off by default; enable it only for applications you operate yourself. Public clients are only skipped when they use an `https` redirect URI.

= Can I customize who may sign in or what is in the tokens? =

Yes. Keystone OIDC provides filters to allow or deny sign-in (`keystone_oidc_authorize_user`), re-check users on refresh (`keystone_oidc_refresh_allowed`), add custom claims to the ID token, access token and UserInfo response, and change token lifetimes. `KEYSTONE_OIDC_Token_Manager::revoke_user_tokens()` revokes a user's tokens, which also happens automatically when a user is deleted or changes their password. See the "Extending with hooks" page in the documentation.

== Changelog ==

= 3.2.2 =
### [3.2.2](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v3.2.1...v3.2.2) (2026-12-31)


### Bug Fixes

* preserve base64 padding in OAuth2 state on redirects ([#30](https://github.com/wenisch-tech/wordpress-keystone-oidc/issues/30)) ([778ff3f](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/778ff3f3b6a5f6c44927449a7d3089854f7747a3))



= 3.2.1 =
### [3.2.1](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v3.2.0...v3.2.1) (2026-12-15)



= 3.2.0 =
## [3.2.0](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v3.1.3...v3.2.0) (2026-12-12)


### Features

* **clients:** add per-client option to skip the consent screen ([1b05702](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/1b05702d36945e4e4e413a19dc83e8aefec83b1c))



= 3.1.3 =
### [3.1.3](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v3.1.2...v3.1.3) (2026-12-12)


### Continuous Integration

* deploy docs to wenisch.tech with the Stasimo deploy action ([#25](https://github.com/wenisch-tech/wordpress-keystone-oidc/issues/25)) ([b5d9954](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/b5d99547c20ded30033e3aad0db45578e3b5a16e))



= 3.1.2 =
### [3.1.2](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v3.1.1...v3.1.2) (2026-12-10)



= 3.1.1 =
### [3.1.1](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v3.1.0...v3.1.1) (2026-12-04)



= 3.1.0 =
## [3.1.0](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v3.0.1...v3.1.0) (2026-11-20)


### Features

* Added support for extension hooks, custom claims, token lifetime and introduced automatic revocation upon passowrd reset / update user or delete user ([66c7370](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/66c7370a1d48948965cf8c827bf06accb23ccdbf))
* **clients:** allow private-use URI schemes for native app redirects ([d7df97b](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/d7df97b6bbea260e678349e2d60e17ce0bfd531d))


### Bug Fixes

* ensure artifact is created during PR so it can be validated ([1d22483](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/1d22483f848ad6eabbc274bae404fae4b20ed7ce))


### Documentation

* updated docs ([069f95a](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/069f95abea7282aadbe5860ddfd80dfffecb32cf))



= 3.0.1 =
### [3.0.1](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v3.0.0...v3.0.1) (2026-11-19)


### Documentation

* Added documentation link ([a54ba89](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/a54ba8955783cc7c75e921ba785f3e45f7158b4d))
* added link to readme ([5cf8e63](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/5cf8e63e5803de716ca23708457bdd002d12e4c9))



= 3.0.0 =
## [3.0.0](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v2.4.1...v3.0.0) (2026-11-19)


### ⚠ BREAKING CHANGES

* **security:** the token endpoint previously accepted requests without a
client secret for any client. Confidential clients must now authenticate on
every token request (authorization_code and refresh_token grants), otherwise
they get 401 invalid_client. Public clients must use S256 PKCE.

Every client now has a type (confidential or public). Existing clients are
migrated to confidential, so clients that relied on PKCE without a secret
(SPAs, mobile apps) must be switched to "Public" in the admin UI.

Also: reject unknown code_challenge_method values and malformed PKCE
challenges/verifiers, URL-decode HTTP Basic credentials, reject client_id
mismatches between header and body, advertise "none" in discovery.

Add Docusaurus documentation (docs/, docs-site/) and a GitHub Pages workflow.

### Bug Fixes

* **security:** require client authentication at the token endpoint ([9293c3d](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/9293c3de275048fae10607c5faf6a11308ab5af0))
* update docs from this branch ([c8c792b](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/c8c792bd7f6916d61a95dba622e580ccc773f89c))
* updated docs config ([698e1a1](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/698e1a19c3113aacc307aea7339b3bf8d42b09e0))
* **docs:** add missing @mermaid-js/layout-elk dependency ([a9fc9c6](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/a9fc9c65d0c997ebcd62ca231c9249a4131cc87a))



= 2.4.1 =
### [2.4.1](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v2.4.0...v2.4.1) (2026-11-18)



= 2.4.0 =
## [2.4.0](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v2.3.6...v2.4.0) (2026-11-15)


### Features

* add roles scope to expose WordPress roles as an OIDC claim ([e51cde5](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/e51cde549fc56dfed54e8c34620cd4ef740f39f1))



= 2.3.6 =
### [2.3.6](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v2.3.5...v2.3.6) (2026-10-18)



= 2.3.5 =
### [2.3.5](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v2.3.4...v2.3.5) (2026-09-24)



= 2.3.4 =
### [2.3.4](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v2.3.3...v2.3.4) (2026-08-21)


### Bug Fixes

* tested and ensured compability for wp 7.1 ([0c61067](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/0c610673e6f9becea3b0d6f1ce83124b1d735cf0))



= 2.3.3 =
### [2.3.3](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v2.3.2...v2.3.3) (2026-07-14)



= 2.3.2 =
### [2.3.2](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v2.3.1...v2.3.2) (2026-06-23)


### Bug Fixes

* ensure state sanitization does not malform string upon callback ([b6c54be](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/b6c54bea72636382f3c427bc8f734fd28a871a6d))



= 2.3.1 =
### [2.3.1](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v2.3.0...v2.3.1) (2026-06-14)


### Documentation

* ensured tested up to is properly set ([3f2ab22](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/3f2ab22b79a25e4130236a92c0b50c3b7afcc139))
* quickstart section in readme ([20cd0a4](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/20cd0a412caa28ca8ef07198fd121480d03b8a5a))
* updated readme ([960f77f](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/960f77fba6bdfa96b3637d32aa4c99a2835fe87b))



= 2.3.0 =
## [2.3.0](https://github.com/wenisch-tech/wordpress-keystone-oidc/compare/v2.2.2...v2.3.0) (2026-06-14)


### Features

* consent-screen now uses theme default colors if available ([24beefe](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/24beefead5ac2fab30e0945c58af3f009a733c1c))


### Bug Fixes

* ensure compability with wordpress v7 ([36f0d50](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/36f0d5040ee72d8f2ad9b76ff07da25ed5649bce))



= 2.2.2 =
Released on 2026-06-12.

= Bug Fixes =

* updated release versioning and changelog creation ([98cfb30](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/98cfb3062232f96346646f915a90198f69b17f51))
* updated repository links ([f46b2b6](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/f46b2b6f2012cd348eab5e73f5ca9410f0efc406))
* updatet generation of changelog. ([357bded](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/357bded5f6cd824859dfc4710d72bdbec60da983))

= Documentation =

* added "Report a bug" button to plugin page ([8281f6c](https://github.com/wenisch-tech/wordpress-keystone-oidc/commit/8281f6c5cfd9474e785c06eaf562e1a2cb84f47d))

= 1.0.0 =
* Initial release
* Authorization Code Flow with PKCE
* RS256 JWT tokens
* Multi-client admin UI with secret management
* OIDC Discovery endpoint
* Refresh token support

== Upgrade Notice ==

= 1.0.0 =
Initial release.
