# AGENTS.md: Cabinetry Online Connect

Guide for AI agents and developers working on this WordPress plugin. Read it before changing code.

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
| Version | 1.0.0 |
| Files | `cabinetry-online-connect.php` (all code), `AGENTS.md` (this file) |
| Requires | WordPress 6.0+, PHP 7.4+ (declared minimums; tested only on PHP 8.3 with a current WordPress copy) |
| Dependencies | None. No build step, no Composer, no JavaScript |
| Prefix | `coc_` for functions, `COC_` for constants, `coc-` for CSS classes |
| Text domain | `cabinetry-online-connect` (declared, but strings are not wrapped for translation yet) |
| Stored data | Option `coc_settings`; transients `coc_rl_<md5 of IP>`. No custom tables |
| License | GPL-2.0-or-later |

## 3. Rules that must not be broken

1. **Never print `CABINETRY_ONLINE_API_KEY`** in HTML, JavaScript, URLs, logs, emails or error messages. The vendor says API keys carry many privileges and must stay out of client-side code.
2. **Never store the private key in the database.** It is read from `wp-config.php` only.
3. **Keep both same-key guards.** `coc_sanitize()` refuses to save a login form key that equals the private key. `[cabinetry_login]` checks again when it renders.
4. **Never use Provence Brothers' subdomain or key.** Customers would be sent to another company's portal.
5. **Passwords must not touch WordPress.** The login form posts from the browser directly to the portal. Do not route it through `admin-post.php`, log it or store it.
6. **Do not send test registrations to the live API without the owner's approval.** They create real customer records and may send real emails.
7. Sanitize input, escape output, and keep the nonce check on registration.

## 4. The two keys

| | Login form key | Private API key |
|---|---|---|
| Used for | Hidden `apikey` field in the login form | `X-GC-API-KEY` header on server-side API calls |
| Visibility | Public, in the page source | Secret |
| Stored in | `coc_settings['login_key']` | `CABINETRY_ONLINE_API_KEY` in `wp-config.php` |
| Source | Ask Cabinetry.Online | Settings page in the manufacturer portal |

**Unconfirmed:** whether the vendor issues a separate login form key. If both keys are the same, do not use the form. Leave the login form key empty and the shortcode shows a portal button instead.

## 5. Installation

1. Upload the plugin zip in Plugins > Add New > Upload Plugin, then activate it.
2. For automatic account creation, add this to `wp-config.php` above the "stop editing" line:

   ```php
   define( 'CABINETRY_ONLINE_API_KEY', 'your-key' );
   ```

3. Fill in Settings > Cabinetry Online.
4. Create a Login page containing `[cabinetry_login]`.
5. Create a Register page containing `[cabinetry_register]`, and exclude it from page caching. A cached nonce expires, and the form then reports "expired".
6. Point the site's Login menu item at the Login page.

## 6. Settings (`coc_settings`)

| Key | Type | Default | Meaning |
|---|---|---|---|
| `subdomain` | string | `''` | Portal subdomain. A pasted full URL is reduced to the subdomain. Underscores are allowed |
| `login_key` | string | `''` | Public login form key. Empty means a button is shown instead of a form |
| `register_url` | URL | `''` | Target of "Create one here". Empty hides the link |
| `auto_create` | 0 or 1 | `0` | 1 creates accounts through the API. Also needs the private key |
| `label` | string | `''` | Optional customer label added to accounts created through the API |
| `notify` | email | site admin email | Receives registrations. Falls back to the admin email if empty |

## 7. Shortcodes

| Shortcode | Attributes | Output |
|---|---|---|
| `[cabinetry_login]` | none | Login form, or a portal button if the login key is empty or matches the private key |
| `[cabinetry_register]` | none | Registration form, or a success message after submission |
| `[cabinetry_portal_link]` | `text` (default `Login`), `path` (default `v2/login`) | Button linking to the portal |

If the subdomain is missing, the login and link shortcodes show a notice to administrators and nothing to visitors.

Use each form once per page, because the field IDs are fixed.

## 8. Code map

| Function or hook | Role |
|---|---|
| `coc_settings()` | Returns settings merged with defaults |
| `coc_api_key()` | Reads the private key constant |
| `coc_portal_url( $path )` | Builds `https://{subdomain}.cabinetry.online/{path}`, or `''` if not set up |
| `coc_sanitize( $in )` | Settings sanitizer, including the same-key guard |
| `coc_settings_page()` | Admin screen; requires `manage_options` |
| `coc_styles()` | Inline CSS, printed once per request |
| `coc_admin_notice( $text )` | Setup notice shown to administrators only |
| `coc_states()` | Australian state codes |
| `coc_handle_register()` | Handles `admin_post_coc_register` and `admin_post_nopriv_coc_register` |
| `coc_create_customer( $f, $label )` | Calls the API. Returns `''` on success or an error string |
| `coc_finish( $status )` | 303 redirect back to the form with `?coc=<status>`, then exits |

Constants: `COC_OPTION` is `coc_settings`. `COC_API_URL` is `https://cabinetry.online/api/admin/customers`.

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

Form fields: `coc_name`, `coc_email`, `coc_phone`, `coc_street`, `coc_suburb`, `coc_state`, `coc_postcode`. All are required.

| `?coc=` | Visitor sees |
|---|---|
| `created` | Account created, check your email |
| `received` | Details received, we will be in touch |
| `invalid` | Complete every field correctly |
| `expired` | Form expired, try again |
| `limit` | Too many attempts |

## 11. Vendor API

- Base URL: `https://cabinetry.online/api/`
- Authentication: `X-GC-API-KEY: <private key>`
- Create a customer: `POST /api/admin/customers`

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

`customer_labels` is sent only when a label is set.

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

Tested on a local WordPress install (PHP 8.3, SQLite) with a **simulated** vendor API:

- login form output and field names
- private key absent from the login page source
- same-key guard falls back to the button
- successful registration and API payload
- invalid postcode, bad nonce, honeypot and rate limit
- API failure falls back to email
- manual approval mode
- desktop appearance of both forms

**Not tested:**

- a real login or a real API call
- the live portal's response to a failed login
- mobile layout
- the settings screen in a browser
- page builders, caching plugins, multisite, or PHP versions below 8.3

`loginForm.php` was observed on the Provence Brothers site. It was not found in the vendor's API docs, so ask the vendor to confirm it for the account in use.

## 14. Known limitations

- **Australia only.** States, the 4-digit postcode rule and `country_code` are hard-coded. To change this, update `coc_states()`, the postcode checks in the form and handler, and the address in `coc_create_customer()`.
- **Proxies and CDNs.** The rate limit uses `REMOTE_ADDR`. Behind a proxy, all visitors may share one IP and one limit. Restore the real IP at server level. Do not trust `X-Forwarded-For` blindly.
- **Email delivery is not checked.** The `wp_mail()` result is ignored and registrations are not stored, so a failed email loses the lead. Use a working SMTP setup.
- **No CAPTCHA.** Spam protection is the honeypot, nonce and rate limit.
- **Form values are lost** after a validation error.
- **No uninstall cleanup.** `coc_settings` stays in the database after the plugin is deleted.
- **No single sign-on.** The vendor's changelog mentions JWT SSO, but no public documentation was found.

## 15. Checks after a change

1. Run `php -l cabinetry-online-connect.php`.
2. View the source of the Login and Register pages and confirm the private key is absent.
3. Set the login form key to the private key and confirm it is refused.
4. Submit a valid registration, an invalid one and one with an altered nonce.
5. Force an API failure and confirm the email arrives.
6. Mock the API with the `pre_http_request` filter. Do not use the live endpoint for routine tests.

Build the zip from the parent folder:

```bash
zip -r cabinetry-online-connect.zip cabinetry-online-connect
```

## 16. Go-live checklist

- [ ] Portal subdomain confirmed by the owner
- [ ] Vendor confirmed `loginForm.php` works for this account
- [ ] Vendor confirmed the login form key is separate from the private API key
- [ ] Site runs on HTTPS
- [ ] Register page excluded from caching
- [ ] Test email received at the `notify` address
- [ ] Real login tested with a customer account
- [ ] Password reset link opens the correct portal
- [ ] One approved live registration tested, if `auto_create` is on