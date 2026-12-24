# Cabinetry Online Connect

Connects a manufacturer's WordPress site to their account on Cabinetry.Online, a hosted ordering system for cut-to-size cabinetry.

## Language

**Portal**:
A manufacturer's own ordering site, hosted by Cabinetry.Online on its own subdomain.
_Avoid_: dashboard, store

**Site owner**:
The manufacturer who runs the WordPress site and holds the Cabinetry.Online account.
_Avoid_: client, admin

**Customer**:
A person with an account on the Portal. A Customer is not a WordPress user.
_Avoid_: user, member

**Login form key**:
The public key that identifies the manufacturer when a Customer signs in from the WordPress site.
_Avoid_: API key, public API key

**Private API key**:
The secret key that authorises server-side calls to Cabinetry.Online.
_Avoid_: API key (ambiguous), hash

**Registration**:
Details a visitor submits to ask for a Customer account. It becomes a Customer only once the account exists on the Portal.
_Avoid_: signup, lead

**Auto-create**:
The mode in which a Registration becomes a Customer immediately, without the Site owner's involvement.
_Avoid_: auto-approve
