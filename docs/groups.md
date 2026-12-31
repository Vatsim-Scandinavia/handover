# Groups

The groups system is a general-purpose membership and delegation layer. Administrators define named groups, assign users to them, and write rules that let certain groups manage the membership of others. Client applications can request the `groups` OAuth scope to receive a user's group memberships via `GET /api/user`.

---

## How it works

A group has a slug, an optional description, tags, and attribute values. Tags are free-form strings; attributes are key/value pairs drawn from a global schema of attribute definitions (e.g. `region`, `division`). Any number of groups can be marked as admin groups. Members of those groups have full system access.

Manager rules control delegation. A rule says that members of one group (the manager group) can manage the membership of other groups. Rules can match by a specific target group, by tag (any group carrying a given tag), or by attribute value (any group whose attribute matches a key/value pair). Tag and attribute rules are global: they match every group that satisfies the pattern, including ones created in the future. Matching is exact: `Malmö` does not match `Malmo` or `malmö`.

Manager access is resolved at request time by checking whether any rule points at the requested group through the user's own memberships. The result is kept for one request only, so a change to memberships or rules applies from the next request.

---

## Member groups (transitive membership)

A group can be a member of another group. When group **C** is a member of group
**P**, every member of **C** also counts as a member of **P**, and of every group
**P** is a member of. A group can be a member of several groups. A change that
would make a group a member of itself, directly or through other groups, is rejected.

A group's members page lists its **Member groups**: the groups that are members
of it. The group's own page lists **Member of**: the groups it is a member of,
directly and through those groups. An indirect entry names the direct group it
comes through. Internally these are child and parent edges in the
`group_hierarchy` table.

Inherited membership is reflected in two places:

- The `groups` API array lists inherited groups alongside direct ones, each tagged
  with a `direct` boolean (`false` for inherited).
- Manager rules match on a user's *effective* group set, so managing rights held by a
  group flow down to everyone in its member groups.

Membership through another group deliberately does **not** grant admin: a user in a
member group of an admin group is not an administrator. Admin access is always a
direct membership.

System administrators edit member groups on the members page, and Member of on
the group page with the Edit toggle on. Only direct entries can be removed.

---

## Access

There are three access levels. System administrators (members of any `is_admin_group` group) have full CRUD over groups, memberships, rules, and attribute definitions. Group managers can add and remove members of the groups their rules cover, but cannot edit group metadata or rules. Everyone else can view their own memberships via the API.

The web interface lives under `/groups`. Managers see only the groups they can manage; admins see everything. A global rules overview at `/groups/rules` shows every delegation rule across all groups in one place.

---

## API

Requesting the `groups` scope adds a `groups` array to the `/api/user` response.
Each entry carries the group's `id`, `slug`, `name`, tags, attributes, and whether the membership is `direct`.
See the [user API](reference/api.md#groups) for the response shape and the stability of each field.

---

## Use-cases

To gate access in a client application, create a group, add members, and check `groups[*].id` in the API response. No hard-coded roles required.

To stop everyone outside a group from signing in to a client at all, make the group one of the client's [required groups](concepts/oauth-clients.md#required-groups). You cannot delete a group while a client requires it.

To delegate roster management without granting full admin access, create a group for the managers (e.g. "vACC Directors") and a tag-match rule granting it management of every group tagged `vacc`. Any future group with that tag is automatically covered.

To manage a whole region or division uniformly, assign a shared attribute (e.g. `region = EUR`) to the relevant groups and write one attribute-match rule. The managing group gains access to all matching groups past and future.

Manager rules can be mutual or self-referential, which supports federated governance patterns where groups co-administer each other.

To bootstrap the first administrator, run `php artisan groups:add-admin {cid}`. This creates or promotes the `system-administrators` admin group and adds the user to it. See [artisan commands](reference/commands.md#groupsadd-admin).
