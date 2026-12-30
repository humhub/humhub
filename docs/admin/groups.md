# Groups — configuration for administrators

Every user belongs to at least one group. Groups decide what their members may do in the network
(the group permissions), which spaces new members join, which group new users can choose at
registration, and who approves their registration. Groups are managed under *Administration →
Users → Groups*. This page covers what a group does, how parent groups and subgroups work, who
may manage which group, and the rules that keep administrators with delegated rights from giving
themselves rights they do not have.

## What a group does

A group has three tabs: *Settings*, *Permissions* and *Members*. The *Settings* tab:

| Setting | Effect |
|---|---|
| *Name*, *Description* | Shown in the group list. |
| *Group Type*, *Parent Group*, *Subgroup(s)* | See [Parent groups and subgroups](#parent-groups-and-subgroups). |
| *Default Space(s)* | A user added to the group becomes a member of these spaces. Removing a space from the list, or a user from the group, does not end the space membership. |
| *Update Space memberships also for existing members.* | Adds the current members to the default spaces as well. This runs in the queue and may take a few minutes. |
| *Group Manager(s)* | The users who manage the group, see [Who may manage groups](#who-may-manage-groups). A manager is always a member, too. |
| *Enable Notifications* | Users get a notification when they are added to or removed from the group (category *Directly addressed to you*, see [notifications](notifications.md#defaults-for-all-users)). |
| *Show At Registration* | New users can choose the group in the registration form. This needs *Show group selection at registration* under *Administration → Users → Settings*, and more than one group to choose from. |
| *Visible* | The group is a filter in the *People* directory. |
| *File storage quota (MB)* | The storage each member may use for uploaded files. A member gets the highest quota of their groups; 0 means unlimited, and one unlimited group is enough. |
| *Sort order* | The order of the groups in the filter of the *People* directory. |
| *Default Group* | See [The default group](#the-default-group). |

The *Permissions* tab sets the group permissions (*Allow*, *Deny* or *Default*, which shows the
permission's default for this group, e.g. *Default - Deny*). A user has a permission if any of
their groups allows it: *Deny* in one group does not take away what another group of the same
user allows.

The *Members* tab lists the members and their role (*Manager* or *Member*), with *Add members*
and, per member, *Make group manager*, *Remove group manager role* and *Remove from group*. A user
always stays in at least one group: *Remove from group* is only offered for members who are in
another group as well. *Add members* adds enabled accounts only; its search lists only active users
you may see, and the search for group managers lists the members of the group and other active
users you may see. With *Manage Groups*, the groups of a single user are also set in the *Groups*
field of their account (*Administration → Users*, edit a user, *Access & Visibility*).

### The Administrator group

The members of the *Administrator* group (marked *Administrative group* on its pages) are the
system administrators. It is set apart from all other groups:

- It always has all [administration permissions](#administration-permissions). Its
  *Permissions* tab shows them read-only; they cannot be changed. Other permissions follow its
  settings like in any group.
- It has no default spaces and no group managers. It cannot be the default group or a
  registration group, and it cannot be deleted.
- Only system administrators can open it, add members to it or remove them. The *Groups* field
  of a user's account offers it to system administrators only.
- The forms of other groups do not offer it as their parent group or as a subgroup.

### Protected groups

A module can mark a group as protected; the group list shows it with the badge *Protected*. A
protected group cannot be deleted. There is no setting for it in the administration, and apart
from that it is a group like any other.

### The default group

Exactly one group is the default group, with the badge *Default* in the group list. New users
join it unless they choose another group at registration, and users who are left without a group
when a group is deleted join it, too. To change it, tick *Default Group* in the settings of
another group; the checkbox of the current default group cannot be cleared. The default group
cannot be deleted, and the *Administrator* group cannot be the default group.

## Parent groups and subgroups

A subgroup belongs to a parent group. Its members get what the parent group gives, on top of what
the subgroup gives itself. For example, a parent group *Staff* with the subgroups *Staff Berlin*
and *Staff Paris*: the permissions and default spaces of *Staff* apply to the members of all
three groups, those of *Staff Berlin* only to its own members.

To create a subgroup, set *Group Type* to *Subgroup* in its settings and choose the *Parent
Group*. Or, in the settings of the parent group (type *Normal*), add it under *Subgroup(s)*. Only
system administrators and users with *Manage Groups* can change these fields.

- A group has at most one parent group, and the parent group must be a normal group, not a
  subgroup itself.
- Adding a group that already has a parent under *Subgroup(s)* moves it to this group.
- Removing a group from *Subgroup(s)*, or deleting its parent group, makes it a normal group
  again. Turning a group with subgroups into a subgroup makes its subgroups normal groups.
- The *Administrator* group is not offered as a parent group or a subgroup.
- Only the direct parent group counts: nothing is passed on over two levels.

What the parent group passes on to the members of its subgroups:

| | Members of a subgroup |
|---|---|
| Permissions | have every permission the parent group allows, explicitly or by default. The permissions add up: *Deny* in the subgroup does not take away what the parent group allows. Nothing goes upwards: the members of the parent group get nothing from its subgroups. |
| Default spaces | join the default spaces of the subgroup and of the parent group when they are added. *Update Space memberships* on the parent group also adds the members of its subgroups. |
| Group managers | are managed by the managers of the parent group, too, unless group manager inheritance is switched off (see below). These managers also approve their registrations. |
| File storage quota | the quota of the parent group counts as one of their groups' quotas. |
| *People* directory | are listed by the filter of the parent group, too. |
| Apps & API access | may use a client restricted to the parent group (*Only for members of these groups* in the settings of a [client](api-access.md#clients)). |

The *Permissions* tab of a subgroup shows only the subgroup's own settings, not what it gets from
the parent group: check the parent group's tab as well. The *Members* tab of a parent group says
how many more members its subgroups have.

### Group managers of subgroups

By default the managers of a parent group also manage its subgroups: they see them in their group
list, manage them like their own groups, approve the registrations for them and get the e-mail
about each new registration awaiting approval. Both this and the right of group managers to add
and remove members are set in `protected/config/common.php`:

```php
return [
    'modules' => [
        'admin' => [
            // Managers of a parent group also manage its subgroups. Default: true
            'groupManagerInheritance' => false,
            // Group managers cannot add or remove members. Default: false
            'groupManagerCannotModifyMembers' => true,
        ],
    ],
];
```

or as environment variables: `HUMHUB_CONFIG__MODULES__ADMIN__GROUP_MANAGER_INHERITANCE=false`,
`HUMHUB_CONFIG__MODULES__ADMIN__GROUP_MANAGER_CANNOT_MODIFY_MEMBERS=true`.

## Who may manage groups

Three kinds of users manage groups:

- **System administrators**, the members of the *Administrator* group.
- **Users with *Manage Groups***, a permission of one of their groups. They see all groups.
- **Group managers**, chosen in the settings of a group. They see the groups they manage (and
  the subgroups of these) under *Administration → Users → Groups*.

| | System administrator | *Manage Groups* | Group manager |
|---|---|---|---|
| Create a group | yes | yes | no |
| Delete a group (not the *Administrator* group, the default group or a protected group) | yes | yes | no |
| *Name*, *Description*, *Group Type*, *Parent Group*, *Subgroup(s)*, registration, directory, notifications, quota, sort order, default group | yes | yes | no; name and description are shown read-only |
| *Default Space(s)*, *Update Space memberships* | yes | spaces they own or administer (all with *Manage Spaces*) | spaces they own or administer (all with *Manage Spaces*) |
| *Permissions* | yes | only permissions they hold | no |
| *Group Manager(s)* | yes (the *Administrator* group has none) | yes | no |
| Add and remove members | yes | yes | yes, unless `groupManagerCannotModifyMembers` is set |
| A user's groups in their account | yes | yes | no |
| Approve or decline new registrations (*Pending approvals*) | all | of the groups they are a manager of; all with *Manage Users* | of their groups |
| The *Administrator* group | yes | no | no |

Users with *Manage Groups* and group managers are further limited by the rules below. In
particular, they manage only groups whose administration permissions they hold themselves.

New registrations awaiting approval are listed for system administrators and users with *Manage
Users* (except accounts with administration permissions they do not hold, e.g. in the
*Administrator* group, see [Administrating user accounts](administration-permissions.md#administrating-user-accounts)),
and for group managers: the registrations for the groups they manage. The managers of the new user's
group, and with inheritance those of its parent group, also get an e-mail about it.

## Limits for delegated administrators

System administrators are not limited by these rules. Everybody else who manages groups is.

### The permission grid

On the *Permissions* tab you can only change permissions you hold yourself. The other rows are
read-only: you can neither allow them, nor deny them, nor set them back to *Default*. So a user
with *Manage Groups* but without *Manage Settings* cannot give *Manage Settings* to any group,
not even to their own.

### Groups that grant administration permissions

You can manage a group only if you hold every administration permission it allows, itself or
through its parent group. Otherwise the group list shows it without actions, and you cannot

- open its settings, permissions or members,
- add members or managers to it, or remove them, also not in the *Groups* field of a user's
  account,
- choose it as the parent group of another group, or add it as a new subgroup.

This applies to group managers as well: the manager of a parent group manages a subgroup only if
they hold the administration permissions that the subgroup allows in addition.

#### Administration permissions

The administration permissions of the core are the ones that are always allowed for the
*Administrator* group and read-only on its *Permissions* tab:

- *Manage Users*, *Manage Groups*, *Manage Spaces*, *Manage Settings*, *Manage Modules* and
  *Access Admin Information*,
- *Manage All Content*, which is only offered once it is switched on in the configuration
  (`'admin' => ['enableManageAllContentPermission' => true]` under `modules`),
- *Create Public Spaces* and *Create Private Spaces*.

Administration permissions that modules add count as well. *Create Public Spaces* and *Create
Private Spaces* do not count for the rule above: they are often given to all users and give no
administration rights. You can therefore manage a group that allows them without holding them, but
you can change them on its *Permissions* tab only if you hold them. The same holds for all other
permissions, e.g. *Create personal access tokens* (see [Apps & API
access](api-access.md#the-group-permission)).

### Default spaces

A default space makes every new member of the group a member of the space. So you can add or
remove only spaces you own or administer as a space administrator, or all spaces with *Manage
Spaces*. The other default spaces of the group are shown locked, and *Update Space memberships*
leaves them out.

### System administrators and other accounts

Only system administrators manage the *Administrator* group and edit the account of a system
administrator. The accounts of other users with administration permissions follow the same rule as
groups: see [Administrating user accounts](administration-permissions.md#administrating-user-accounts).

### Examples

Anna's group *Helpdesk* allows *Manage Groups* and *Manage Users*. The group *Moderators* allows
*Manage Spaces*.

- Anna sees *Moderators* in the group list, but without actions. She cannot add herself or
  anybody else to it, also not in a user's account, and she cannot make *Helpdesk* a subgroup of
  *Moderators*.
- On the *Permissions* tab of *Helpdesk* the row *Manage Settings* is read-only for her.
- She can add members to the group *Students*, which allows *Create Public Spaces*, although she
  does not hold that permission herself.

Ben manages the group *Staff*. Its subgroup *Staff IT* also allows *Manage Modules*. Ben manages
the other subgroups of *Staff*, but not *Staff IT*: he does not hold *Manage Modules*. He sees it
in his group list without actions. A system administrator, or a user with *Manage Groups* who also
holds *Manage Modules*, manages it.
