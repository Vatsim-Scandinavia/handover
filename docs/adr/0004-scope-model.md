# Scope model

Status: Accepted, 2026-12-21.

## Context

Handover's first scopes, `full_name`, `email`, `vatsim_details` and `country`, copy VATSIM Connect's set one for one (`c04e281a`, 2020), so a relying party can use Handover in VATSIM Connect's place. VATSIM Connect still defines exactly these four and has no OpenID Connect ([Connect API](https://vatsim.dev/api/connect-api/) 1.0.0, checked 2026-12-21).

Handover then gained OpenID Connect, but only `email` and `groups` worked in both the user API and OpenID Connect. `full_name` overlapped with `profile`. Ratings and country had no claim, so a relying party that used only OpenID Connect couldn't get them.

A request with no scopes got the default scopes, `full_name`, `email`, `vatsim_details` and `country`, limited to the scopes the client allows ([ADR 0002](0002-client-ids-and-schema.md)). Admins couldn't see this in the admin form, and it suited neither an OpenID Connect relying party nor an admin who picks scopes on purpose.

## Decision

Handover has three kinds of scope, and deprecates none of them:

- OpenID Connect: `openid`, `profile` and `email`. New relying parties should start with these, and add `vatsim_details`, `country` or `groups` only if they need that data.
- VATSIM Connect: `full_name`, `vatsim_details` and `country`, with VATSIM's names and meaning. `email` belongs to both.
- Handover's own: `groups`.

The user API, `/api/user`, is the supported VATSIM Connect stand-in. It keeps VATSIM's response shape, plus the `groups` field it already had, and gains no other fields. `profile` also releases the name fields there, so a relying party can move its scopes to OpenID Connect before it moves endpoints.

Two VATSIM Connect scopes now also release OpenID Connect claims:

- `vatsim_details` releases a `vatsim` claim: an object with `rating`, `pilot_rating`, `region`, `division` and `subdivision`. It follows the user API's `vatsim` block, with three differences:
    - The user API names the pilot rating `pilotrating`.
    - The pilot rating's `id` is a number, like the rating's. The user API returns it as a string.
    - The claim leaves out missing values. The user API returns `null` or `"N/A"`.
- `country` releases a `country` claim: the member's country of residence as an ISO 3166-1 alpha-2 code. It stays a separate consent, as in VATSIM Connect.

`full_name` releases no claims. Relying parties that use OpenID Connect request `profile` instead.

The ID token and UserInfo carry the same claims, with one addition. In tokens and UserInfo, `groups` is a list of group ids. UserInfo also returns `group_details`, with each group in full: id, slug, name, whether membership is direct, tags and attributes. The user API still returns each group in full under `groups`.

A new client policy column, `implicit_default_scopes`, decides what a request with no scopes gets:

- `true`: the default scopes, limited to the scopes the client allows. The migration sets this for every client that exists when it runs, including clients made during the 4.0.0 betas.
- `false`: an `invalid_scope` error. Every client created later gets this.

Clients made with `passport:client` still allow the four VATSIM Connect scopes, but must request them by name.

## Consequences

Clients upgrading from 3.x, and clients made during the betas, behave as before.

A new relying party must name its scopes. The integration docs map each user API field to its OpenID Connect claim.

This replaces the rule in [ADR 0002](0002-client-ids-and-schema.md) that a client made with `passport:client` behaves as before when it requests no scopes.

## Alternatives considered

Deprecating the VATSIM Connect scopes and the user API: standing in for VATSIM Connect is a feature, and VATSIM still uses these scopes.

Renaming `vatsim_details` to `vatsim`: clearer, but breaks parity with VATSIM Connect.

Folding country into the `vatsim` claim: one scope fewer, but it removes a consent VATSIM Connect keeps separate. Country of residence is more personal than ratings and division.

Full group objects in tokens: tokens would grow with every attribute.

Full group objects under `groups` in UserInfo: some libraries merge UserInfo over the ID token, so a relying party that maps roles by group id would find objects instead.

Opinionated default scopes, such as `openid profile email`, for a request with no scopes: still implicit, and OpenID Connect needs `openid` in the request anyway.

A flag only for legacy clients: clients made during the betas would break.
