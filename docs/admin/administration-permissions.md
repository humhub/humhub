# Administration permissions — configuration for administrators

System administrators, the members of the *Administrator* group, may do everything. Other users can be
given parts of the administration through the permissions of their groups (*Administration → Users →
Groups*, *Permissions* tab). This page lists what each of these permissions allows, and the rules that
keep such delegated administrators from using rights they were not given. How groups themselves are
managed is described in [Groups](groups.md).

## The permissions

| Permission | Allows |
|---|---|
| *Manage Users* | *Administration → Users*: the user list, adding, editing, enabling, disabling, deleting and impersonating users, the profile fields and the pending approvals. |
| *Manage Groups* | *Administration → Users → Groups*, and editing users from the user list. |
| *Manage Spaces* | *Administration → Spaces*: the list of all Spaces, and managing each of them as a Space administrator. Space administrators cannot block a user with this permission from their Space. |
| *Manage Settings* | *Administration → Settings*, *Appearance* and *Authentication*, the settings of the modules and the Space settings, and the actions on *Administration → Information* that change the system, see below. |
| *Manage Modules* | *Administration → Modules*: installing, enabling, disabling and updating modules. |
| *Access Admin Information* | *Administration → Information*, read only. |
| *Manage All Content* | Editing and deleting all content, private content too. It is only offered once it is switched on in the configuration (`'admin' => ['enableManageAllContentPermission' => true]` under `modules`). |

*Create Public Spaces* and *Create Private Spaces* are on the same tab but give no administration
rights. They are often given to all users and do not count for the rules below. Modules may add
administration permissions of their own: they count like the permissions of the core.

### Access Admin Information is read only

*Access Admin Information* shows the pages of *Administration → Information* (*About*,
*Prerequisites*, *Database*, *Background Jobs*, *Logging*). It changes nothing. These actions on
the pages need *Manage Settings* as well, and their buttons are only shown to users who hold it:

- *Update Database* (run outstanding database migrations),
- *Rebuild search index*,
- *Clear queue*,
- *Flush entries* (delete the log).

## Administrating user accounts

A delegated administrator administrates only the accounts whose administration permissions they hold
themselves. They hold the permissions of an account if they hold every administration permission
that one of the account's groups allows, itself or through its parent group. So administrating an
account never gives a delegated administrator a permission they were not given.

This covers everything that acts on the account:

- editing it, its e-mail address and password included,
- enabling, disabling and deleting it,
- impersonating it,
- changing its profile image and cover image, where the configuration allows it
  (`'user' => ['adminCanChangeUserProfileImages' => true]`),
- approving or declining its registration.

Accounts beyond the delegated administrator's permissions are shown in the user list without these
actions and without the *Edit* entry on their profile, and they are left out of the *Pending approvals*. Only system administrators administrate
the account of a system administrator.

Groups follow the same rule: a user manages a group only if they hold every administration permission
it allows, see [Groups that grant administration permissions](groups.md#groups-that-grant-administration-permissions).

### Example

Anna's group *Helpdesk* allows *Manage Users*. Ben is in the group *Moderators*, which allows
*Manage Spaces*, and Clara is only in the default group *Users*.

- Anna edits, disables and impersonates Clara.
- Ben's account shows no actions for Anna: she does not hold *Manage Spaces*. Once *Helpdesk*
  allows *Manage Spaces* as well, she administrates Ben's account too.

## Impersonation

With *Manage Users* a delegated administrator can sign in as another user (*Impersonate* in the
user list) to see the network as that user sees it, within the limits above. A system administrator
can switch impersonation off for everyone with `'admin' => ['allowUserImpersonate' => false]` under
`modules` in the configuration. With `'user' => ['impersonation' => ['allowPrivateContentAccess' =>
false]]` under `components`, private Spaces and private content stay hidden while impersonating.

An impersonation lasts only as long as the administrator may start it. It is checked on every
request:

- If the administrator may no longer impersonate the user (e.g. they lost *Manage Users*, or the
  user got an administration permission the administrator does not hold), the session switches back
  to the administrator's own account.
- If the administrator's own login ends (their account was disabled or deleted, their password was
  changed, or they chose *Log out all other sessions* on another device), the session is logged
  out.
