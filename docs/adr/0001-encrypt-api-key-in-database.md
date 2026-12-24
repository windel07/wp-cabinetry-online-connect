# Encrypt the private API key in the database

Site owners need to set the private API key from the settings page, which means storing it in the database. We encrypt it with `sodium_crypto_secretbox`, using a key derived from the salts in `wp-config.php`. The `CABINETRY_ONLINE_API_KEY` constant still works and takes priority.

## Considered options

- **Hash it with WordPress hashing.** This was the original request. A hash cannot be reversed, and the plugin must send the original key in the `X-GC-API-KEY` header on every call, so a hashed key would be unusable.
- **Keep it in `wp-config.php` only.** The key would never enter the database, but owners who cannot edit that file could not set it up.

## Consequences

- A leaked database or backup does not reveal the key. Anyone who can read `wp-config.php` or run PHP on the site can still recover it.
- Changing the salts makes the stored key unreadable, and the owner must enter it again.
- Without unique salts in `wp-config.php`, WordPress keeps them in the same database. The plugin refuses to store a key on such a site.
