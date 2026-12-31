# Handover

VATSCA's identity provider. Members sign in through VATSIM; other VATSCA services sign them in through Handover and read their details and group memberships.

## Language

### Groups

**Group id**:
The permanent identifier of a group. Never changes, so it is what relying parties should key on.
_Avoid_: group key, group uuid

**Group slug**:
A human-readable handle for a group. Admins may rename it at any time, so nothing outside Handover should depend on it.
_Avoid_: group name, group identifier

**Effective membership**:
Every group a member belongs to, directly or through a group below it in the hierarchy. It is what relying parties see and what required groups check.
_Avoid_: all groups, inherited groups

**Admin**:
A direct member of an admin group. May do everything in Handover. Handover always has at least one admin, so it blocks any change that would leave none.
_Avoid_: superuser, system administrator

**Admin group**:
A group whose direct members are Handover admins. Being a member only through a nested group does not make anyone an admin. Only admins may change an admin group's members.
_Avoid_: system administrators, admin role

**Group manager**:
A member who may manage a group because a manager rule targets it. A group manager is not an admin.
_Avoid_: moderator, group owner

**Manager rule**:
A rule that lets the members of one group manage target groups, chosen by group, tag or attribute. It matches on the manager's effective membership.
_Avoid_: permission, access rule

### OAuth

**Relying party**:
A service that signs members in through Handover, such as vcas-ok or Control Center.
_Avoid_: consumer, client app, integration

**Client**:
A relying party's registration in Handover: its id, secret, redirect URIs and grant types.
_Avoid_: app, application

**Confidential client**:
A client that holds a secret, because it runs on a server the relying party controls.
_Avoid_: private client, backend client

**Public client**:
A client with no secret, because it runs on the member's device, in a browser or an app, where a secret can't be kept. It must prove each sign-in with PKCE.
_Avoid_: SPA client, browser client

**Allowed origin**:
A web origin from which a public client may call Handover's token and userinfo endpoints.
_Avoid_: CORS domain, allowed host

**Legacy client**:
A client registered before clients got UUIDs. It keeps its integer id and the grant types it had then.
_Avoid_: old client, v1 client

**Client policy**:
Rules Handover enforces for one client beyond what OAuth itself defines, such as which scopes it may request and who may sign in to it. Every client has one.
_Avoid_: client settings, client config

**VATSIM Connect scope**:
A scope Handover takes from VATSIM Connect, with the same name and meaning: `full_name`, `email`, `vatsim_details` or `country`. It lets a relying party use Handover in VATSIM Connect's place.
_Avoid_: legacy scope, old scope

**Default scopes**:
The scopes a client gets when it requests none. Only clients that existed before ADR 0004 have them; every other client must name its scopes.
_Avoid_: implicit scopes, fallback scopes

**Required group**:
A group whose members may sign in to a client. A client with no required groups admits every member.
_Avoid_: allowed group, access group

**Post-logout redirect URI**:
A URI a client registers so Handover may send the member back to it after logout. Handover redirects only to an exact match.
_Avoid_: logout URL, return URL

### Sessions

**Handover session**:
A member's signed-in state in Handover itself, separate from any relying party's session and from the VATSIM SSO session. Logout ends only this.
_Avoid_: SSO session, login
