# AGENTS.md: Cabinetry Online Connect

Guide for AI agents and developers working on this WordPress plugin. Read it before changing code. Terms are defined in `GLOSSARY.md`; decisions are in `docs/adr/`.

## 1. Purpose

Connects a WordPress site to a manufacturer's **Cabinetry.Online** portal, a hosted ordering system for cut-to-size cabinetry. The plugin provides:

- a branded login form that signs customers in to the portal
- a registration form that emails the site owner or creates the portal account through the vendor API
- a button that links to the portal

It reproduces the pattern used on https://provencebrothers.com.au/. The ordering tool, pricing and 3D planner stay on Cabinetry.Online. The plugin does not embed, proxy or copy them.

The site owner needs their own Cabinetry.Online manufacturer account. The plugin is unofficial and not endorsed by the vendor.

## 2. Facts

| Item | Value |
|---|---|
| Version | 1.1.0. Set in the plugin header, `COC_VERSION` and `package.json` |
| Requires | WordPress 6.6+ (the settings page build needs `react-jsx-runtime`), PHP 7.4+ |
| Dependencies | No Composer. `@wordpress/scripts` builds the settings page; driver.js is bundled into it |
| Prefix | `coc_` for functions, `COC_` for constants, `coc-` for CSS classes |
| Text domain | `cabinetry-online-connect`. Wrap all user-facing text for translation |
| Stored data | Options `coc_settings` and `coc_api_key` (encrypted); transients `coc_rl_*`, `coc_fc_*` and `coc_form_*`; user meta `coc_tour_seen`. No custom tables |
| License | GPL-2.0-or-later |

## 3. Rules that must not be broken

Work as a senior WordPress developer. Load the `wp-plugin-development` skill before writing code.

### Keys and customer data

1. **Never print the private API key** in HTML, JavaScript, REST responses, URLs, logs, emails or error messages. The browser gets only its status. The vendor says API keys carry many privileges and must stay out of client-side code.
2. **Store the private API key in the database only when encrypted**, through `coc_store_api_key()`. Use encryption, not WordPress hashing: a hash cannot be reversed, and the vendor needs the original key on every call. See `docs/adr/0001-encrypt-api-key-in-database.md`.
3. **Keep both same-key guards.** `coc_setting_errors()` refuses a save, from either field, that would make the login form key equal the private key. `[cabinetry_login]` checks again when it renders.
4. **Never use Provence Brothers' subdomain or key.** Customers would be sent to another company's portal.
5. **Passwords must not touch WordPress.** The login form posts from the browser directly to the portal. Do not route it through `admin-post.php`, log it or store it.
6. **Do not send test registrations to the live API without the owner's approval.** They create real customer records and may send real emails.

### WordPress security

7. **Request forgery:** verify a WordPress nonce on every request that changes something. Admin routes use `coc_rest_permission()`, which checks the `wp_rest` nonce. Registration checks `coc_register`.
8. **Authorization:** a nonce does not prove permission. Pair it with `current_user_can( 'manage_options' )` on every admin action. Registration is public, so it has a nonce only.
9. **Input:** read named fields, `wp_unslash()` them, then sanitize and validate. Reject an invalid key instead of altering it.
10. **Output:** escape at the point of output with the function for that context, such as `esc_html()`, `esc_attr()` or `esc_url()`.
11. **SQL injection:** use the options, transients and metadata APIs. Where custom SQL is unavoidable, pass every value through `$wpdb->prepare()`, and `$wpdb->esc_like()` for `LIKE`.

## 4. The two keys

| | Login form key | Private API key |
|---|---|---|
| Used for | Hidden `apikey` field in the login form | `X-GC-API-KEY` header on server-side API calls |
| Visibility | Public, in the page source | Secret |
| Stored in | `coc_settings['login_key']` | `coc_api_key` option, encrypted. `CABINETRY_ONLINE_API_KEY` in `wp-config.php` takes priority |
| Source | Ask Cabinetry.Online | Settings page in the manufacturer portal |

**Unconfirmed:** whether the vendor issues a separate login form key. If both keys are the same, do not use the form. Leave the login form key empty and the shortcode shows a portal button instead.

`coc_api_key_status()` returns:

| Status | Meaning |
|---|---|
| `constant` | Set in `wp-config.php`. The settings page hides the key field |
| `saved` | Stored and readable |
| `unreadable` | Stored, but cannot be decrypted. Usually the salts changed. Enter it again |
| `missing` | Not set |

A key cannot be stored if `wp-config.php` has no unique `AUTH_KEY` and `AUTH_SALT`.

## 5. Installation

1. Upload the plugin zip in Plugins > Add New > Upload Plugin, then activate it.
2. Open Settings > Cabinetry Online. A tour runs on the first visit, and **Take the tour** replays it.
3. Fill in the required settings. For automatic account creation, also enter the private API key, save, then use **Test connection**. To keep the key out of the database, define it in `wp-config.php` above the "stop editing" line instead:

   ```php
   define( 'CABINETRY_ONLINE_API_KEY', 'your-key' );
   ```

4. Create a Login page containing `[cabinetry_login]`.
5. Create a Register page containing `[cabinetry_register]`, and exclude it from page caching. A cached nonce expires, and the form then reports "expired".
6. Point the site's Login menu item at the Login page.

## 6. Settings (`coc_settings`)

| Key | Type | Default | Meaning |
|---|---|---|---|
| `subdomain` | string | `''` | Portal subdomain. A pasted full URL is reduced to the subdomain. Underscores are allowed |
| `login_key` | string | `''` | Public login form key. Empty means a button is shown instead of a form |
| `register_url` | URL | `''` | Target of "Create one here". Empty hides the link |
| `auto_create` | 0 or 1 | `0` | 1 creates accounts through the API. Cannot be saved without a private key |
| `label` | string | `''` | Optional customer label added to accounts created through the API |
| `notify` | email | site admin email | Receives registrations. Falls back to the admin email if invalid |

Required: `subdomain` and `notify`, plus the private API key when `auto_create` is on. `coc_missing_settings()` is the single definition. A save with any invalid field changes nothing.

## 7. Shortcodes

| Shortcode | Attributes | Output |
|---|---|---|
| `[cabinetry_login]` | none | Login form, or a portal button if the login key is empty or matches the private key |
| `[cabinetry_register]` | none | Registration form, or a success message after submission |
| `[cabinetry_portal_link]` | `text` (default `Login`), `path` (default `v2/login`) | Button linking to the portal |

If the subdomain is missing, the login and link shortcodes show a notice to administrators and nothing to visitors.

Use each form once per page, because the field IDs are fixed.

## 8. Code map

| File | Contents |
|---|---|
| `cabinetry-online-connect.php` | Header, constants, includes |
| `includes/settings.php` | Defaults, sanitizing, validation, portal URL |
| `includes/crypto.php` | Private API key encryption and status |
| `includes/api.php` | Vendor calls. `coc_api_request()` adds the key and disables redirects, so the key is never forwarded |
| `includes/rest.php` | `coc/v1` routes behind the settings page |
| `includes/admin.php` | Settings screen and its assets |
| `includes/shortcodes.php` | Shortcodes and front-end CSS |
| `includes/registration.php` | Registration handler, limits, email, kept form values |
| `src/` | Settings page and tour source. `build/` is generated and not committed |
| `uninstall.php` | Deletes all stored data when the plugin is deleted |

| Route (`coc/v1`) | Does |
|---|---|
| `GET /settings` | Returns settings and key status |
| `POST /settings` | Validates and saves. An empty `api_key` keeps the current key |
| `DELETE /api-key` | Removes the stored key |
| `POST /test-connection` | Returns `valid`, `invalid` or `unknown`, never the vendor's response |
| `POST /tour` | Marks the tour as seen for this user |

## 9. Login flow

The browser sends a POST to `https://{subdomain}.cabinetry.online/loginForm.php`:

| Field | Value |
|---|---|
| `login_email` | Customer email |
| `login_password` | Customer password |
| `keep_logged` | `1` when "Remember me" is ticked |
| `submit_login` | `1` |
| `apikey` | Login form key |

"Forgot password" links to `/v2/reset-password` on the portal. WordPress never sees the login, so customers do not become WordPress users.

## 10. Registration flow

1. The form posts to `admin-post.php` with `action=coc_register`.
2. The nonce is checked. Failure returns `expired`.
3. The honeypot field `coc_website` is checked. If it is filled, the handler returns `received` and does nothing else.
4. Fields are sanitized and validated. Failure returns `invalid`.
5. The rate limit is applied: five valid submissions per IP per hour. Beyond that it returns `limit`.
6. If `auto_create` is on and the private key exists, the API is called. Success returns `created`.
7. Otherwise, or if the API call fails, the details are emailed to `notify` and it returns `received`. The email includes the API error, if any. The visitor does not see that error.
8. If `wp_mail()` also reports failure, it returns `failed`.

After `invalid`, `limit` or `failed`, the entered values are kept in a `coc_form_<token>` transient for up to 10 minutes and deleted when the form reads them. Saves are capped at 20 per IP per hour.

Form fields: `coc_name`, `coc_email`, `coc_phone`, `coc_street`, `coc_suburb`, `coc_state`, `coc_postcode`. All are required.

| `?coc=` | Visitor sees |
|---|---|
| `created` | Account created, check your email |
| `received` | Details received, we will be in touch |
| `invalid` | Complete every field correctly |
| `expired` | Form expired, try again |
| `limit` | Too many attempts |
| `failed` | Details could not be sent, try again or call |

## 11. Vendor API

- Base URL: `https://cabinetry.online/api/`
- Authentication: `X-GC-API-KEY: <private key>`
- Create a customer: `POST /api/admin/customers`
- Test the key: `GET /api/product/edges?current_page=1&page_size=1`. It returns catalogue data, not customer data. An invalid key is documented as HTTP 401

Request body sent by the plugin:

```json
{
  "name": "Jo Example",
  "email": "jo@example.com",
  "phone": "0400 000 000",
  "contact_address": {
    "street": ["1 Test St"],
    "suburb": "Perth",
    "state_code": "WA",
    "postcode": "6000",
    "country_code": "AU"
  },
  "delivery_address": [
    {
      "street": ["1 Test St"],
      "suburb": "Perth",
      "state_code": "WA",
      "postcode": "6000",
      "country_code": "AU",
      "name": "Default",
      "default": true
    }
  ],
  "customer_labels": ["Website"]
}
```

`customer_labels` is sent only when a label is set. The vendor docs accept `state_code` in place of `state`.

- Success: HTTP 200 with `"success": 1`
- Failure: `"success": 0` with `error.messages` (array), or `error` as a string
- Emails must be unique across the vendor's whole customer database, so an address used with another manufacturer may be rejected.
- If password authentication is enabled on the portal, the vendor emails the customer to validate the address and set a password.
- The same resource supports GET, PUT and DELETE. Deleting a customer also removes their job records.

The vendor also offers webhooks for order submission and pricing. The plugin does not use them.

Docs:

- https://api.cabinetryonline.co/
- https://api.cabinetryonline.co/customer-management
- https://api.cabinetryonline.co/webhooks

Vendor contact: https://cabinetryonline.co/contact-us/ or +61 1300 783 997

## 12. Styling

Forms use the theme's font. Change the button color from the theme:

```css
:root { --coc-accent: #7a1f2b; }
```

Classes: `.coc-form`, `.coc-half`, `.coc-third`, `.coc-check`, `.coc-btn`, `.coc-msg`, `.coc-msg.is-error`, `.coc-hp` (honeypot; keep it off-screen).

## 13. Test status

Version 1.1.0 was tested in Chrome on WordPress 7.2 with PHP 8.3 and WordPress 6.6 with PHP 7.4, both on SQLite, with a **simulated** vendor API and simulated email:

- zip installs and activates on a clean site, with no plugin notices under `WP_DEBUG`
- settings page: tour opens once and replays, inline errors, saving, mobile width
- private key: encrypted in the database, absent from REST responses, page source and logs
- unreadable key after changed salts or tampering; `wp-config.php` constant takes priority; storing refused without unique salts
- admin routes refused without a nonce, and for an editor with a valid nonce
- both same-key guards
- connection test: accepted, rejected, server error and timeout
- registration: every status in section 10, payload, email fallback, honeypot, rate limit, kept values
- uninstall removes all stored data

There is no automated test suite in the repository.

**Not tested:**

- a real login, a real API call or real email delivery
- the live portal's response to a failed login
- mobile layout of the front-end forms
- MySQL, multisite, external object caches, page builders or caching plugins
- right-to-left layout and translations

`loginForm.php` was observed on the Provence Brothers site. It was not found in the vendor's API docs, so ask the vendor to confirm it for the account in use.

## 14. Known limitations

- **Australia only.** States, the 4-digit postcode rule and `country_code` are hard-coded. To change this, update `coc_states()`, the postcode checks in the form and handler, and the address in `coc_create_customer()`.
- **Proxies and CDNs.** The rate limit uses `REMOTE_ADDR`. Behind a proxy, all visitors may share one IP and one limit. Restore the real IP at server level. Do not trust `X-Forwarded-For` blindly.
- **Email delivery is not confirmed.** The plugin catches a `wp_mail()` failure, but success only means the site handed the email over. Registrations are not stored. Use a working SMTP setup.
- **No CAPTCHA.** Spam protection is the honeypot, nonce and rate limit.
- **Form values are lost** after an `expired` result, because unverified requests are not stored.
- **Transients in an external object cache** are not deleted on uninstall. They expire within an hour.
- **No single sign-on.** The vendor's changelog mentions JWT SSO, but no public documentation was found.

## 15. Checks after a change

1. Run `php -l` on each changed PHP file, then `npm run lint:js`, `npm run lint:css` and `npm run build`.
2. View the source of the settings, Login and Register pages and confirm the private key is absent.
3. Set the login form key to the private key, then the private key to the login form key. Confirm both are refused.
4. Call each admin route without a nonce, and as an editor. Confirm all are refused.
5. Submit a valid registration, an invalid one and one with an altered nonce.
6. Force an API failure and confirm the email arrives.
7. Mock the API with the `pre_http_request` filter. Do not use the live endpoint for routine tests.

Build the zip with `npm run build && npm run plugin-zip`.

## 16. Go-live checklist

- [ ] Portal subdomain confirmed by the owner
- [ ] Vendor confirmed `loginForm.php` works for this account
- [ ] Vendor confirmed the login form key is separate from the private API key
- [ ] Site runs on HTTPS
- [ ] Register page excluded from caching
- [ ] **Test connection** succeeds with the real private API key, if `auto_create` is on
- [ ] Test email received at the `notify` address
- [ ] Real login tested with a customer account
- [ ] Password reset link opens the correct portal
- [ ] One approved live registration tested, if `auto_create` is on