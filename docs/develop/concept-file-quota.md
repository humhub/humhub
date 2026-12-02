# File quota

**Since 1.20.** An administrator can limit how much file storage the members of a group may use.
Every file record carries its total size on disk, and an upload is refused when the uploader's
files would exceed the limit.

## Usage: `total_size`

New column `file.total_size` (`BIGINT UNSIGNED NOT NULL DEFAULT 0`, after `size`): the bytes the
file takes in its storage directory, i.e. the content plus all variants (versions of the
[file history](concept-files.md#file-history-versioning), previews, display images,
conversions, subtitles …).

`File::refreshTotalSize(): void` sums the content and `StorageManager::listVariants()` and
saves the result with `updateAttributes()` when it changed. It does nothing for a new record.
A failing listing is logged as a warning and leaves `total_size` unchanged.

`StorageManager` calls it after every change of the storage directory:

- `setContent()` and `setByPath()` (and thus `set()`), with or without a variant;
- `delete()` with a variant, or with exceptions (a new content drops the derived variants).

It is not called after `delete()` removes the whole directory, as the record is being deleted.

The size is recomputed from the storage, not counted up, so it repairs itself on the next
change. This also runs when a preview is built on a `GET` request: one directory listing and
at most one `UPDATE`.

`StorageManagerInterface` gets a note that an implementation calls
`$file->refreshTotalSize()` after each change.

### Existing files

The migration sets `total_size = size` for every row whose `size` is numeric, otherwise `0`.
Versions and variants of existing files are counted from their next change on.

An index `idx_file_created_by_total_size` (`created_by`, `total_size`) serves the sum below.

## Limit: `group.file_quota`

New column `group.file_quota` (`INT UNSIGNED NOT NULL DEFAULT 0`): the quota in MB, `0` =
unlimited. An MB is 1,000,000 bytes (`FileQuota::MB`), as the formatter shows sizes
(`sizeFormatBase` 1000): a quota of 500 MB shows as *500.0 MB*.

The limit of a user follows from their groups, as for permissions
(`PermissionManager::getSubjectGroups()`):

- the groups the user is a member of, plus their parent groups;
- if one of them has `0`, the user is unlimited;
- otherwise the highest quota of them applies.

A user without a group gets the quota of the default group. Without a default group, the user is
unlimited.

As all groups start at `0`, nothing changes on update. A limit takes effect for a user once all
of their groups have one: e.g. default group 1024 MB, admin group `0`, so administrators stay
unlimited.

### Group form

`Group::rules()`: `file_quota` integer, `min` 0. The field is shown in `admin/views/group/edit.php`
after `show_at_directory`:

- label *File storage quota (MB)*;
- hint *Storage space each member may use for uploaded files, including versions and previews.
  Members get the highest quota of their groups. 0 = unlimited.*

Group managers cannot change it: their scenario (`Group::SCENARIO_MANAGER`) only contains
`defaultSpaceGuid`. The admin group has the field too.

## Check

### `FileQuota`

New class `humhub\modules\file\libs\FileQuota`, created per user (`new FileQuota($user)`):

- `getLimit(): int` — the limit in bytes (see above), `0` = unlimited;
- `getUsage(): int` — `SUM(total_size)` of all `file` rows with `created_by` = the user;
- `allows(int $size): bool` — true if unlimited or `usage + size <= limit`.

The usage counts every file the user created: attached ones, uploads not attached yet (until the
daily cron deletes them after one day), standalone files and files of deleted content not purged
yet. Growth by new versions or variants counts for the creator of the file, whoever causes it.

### `FileValidator`

`FileValidator::validateValue()` checks the quota after its existing checks:

- only if the new property `FileValidator::$checkQuota` is `true` (default);
- only for a logged-in user (`Yii::$app->user`); guests, console commands and queue jobs are not
  checked;
- with the size of the uploaded file: `(new FileQuota($user))->allows($file->size)`.

A refusal is the validation error *Not enough storage space for this file. You are using {used}
of {quota}.*, both sizes formatted with `Yii::$app->formatter->asShortSize()`.

`$checkQuota = false` is for uploads that are validated like files but not stored as HumHub
files, e.g. passed on to an external storage.

All upload paths run through this validator:

- the legacy upload `/file/file/upload` (`UploadAction`, via the rule of `FileUpload`);
- `POST /api/v2/file` (`FileUpload`), each file of a request after the previous one is saved;
- WebDAV (`UploadedBody::fromData()`), also when a file is replaced;
- Base64 images in rich text (`FileExtension`, via `FileUpload`);
- modules that store uploads with `FileUpload`, including new versions.

Not checked is content that code writes directly (`setStoredFileContent()`,
`setStoredFileByPath()`, variants of converters), e.g. an editor saving a document or an import.
It still counts through `total_size`.

The check is not exact:

- Parallel uploads each see the usage before the others and can together exceed the limit.
- A replaced file is checked with its full size, even if its old content is dropped.

The response is that of each path: a field error in forms, an entry in `errors` of
`POST /api/v2/file` (which reports per file), `403` in WebDAV.

## Admin user list

The user table of the administration (`admin\components\UserTable`) gets an optional column
*Storage used* (`storage`, `TYPE_NUMBER`, hidden until chosen), with the usage of `FileQuota`
formatted by `asShortSize()`.

It is sortable: `AdminUserList` accepts the sort `storage` / `-storage` and orders by a subquery
`SUM(file.total_size)` of the user's files, served by the index above.

## Changes

- `modules/file`:
  - migration: `file.total_size` with the backfill and the index;
  - `models/File`: `@property int $total_size`, `refreshTotalSize()`;
  - `components/StorageManager`: the calls of `refreshTotalSize()`;
  - `components/StorageManagerInterface`: the note for implementations;
  - `libs/FileQuota` (new);
  - `validators/FileValidator`: `$checkQuota` and the check.
- `modules/user`:
  - migration: `group.file_quota`;
  - `models/Group`: `@property int $file_quota`, the rule and the label/hint.
- `modules/admin`:
  - `views/group/edit.php`: the field;
  - `components/UserTable`, `components/AdminUserList`: the column and its sort.
- Docs:
  - `docs/develop/concept-files.md`: a short section *Storage quota* linking here;
  - `docs/develop/README.md`: this concept in the index;
  - `docs/develop/module-migrate-1.20.md`: `FileValidator` checks the quota (`$checkQuota = false`
    for uploads not stored as HumHub files), implementations of `StorageManagerInterface` call
    `File::refreshTotalSize()`;
  - `CHANGELOG.md`.

## Tests

- Unit, `FileQuota`: highest quota of several groups, `0` wins, a parent group counts, a user
  without a group gets the default group's quota, the usage sums `total_size` of the user only.
- Unit, `FileValidator`: refused above the limit with the message, allowed at exactly the limit,
  not checked for guests, for unlimited users and with `$checkQuota = false`.
- Unit, `total_size`: after a new content; after writing and deleting a variant; after a new
  content with a history entry, which drops the derived variants; deleting the record.
- API: `POST /api/v2/file` stores the files that fit and reports the one above the limit with
  the message.
- API, admin user list: the cell of the column, the sort `storage` in both directions.

## Out of scope

Showing the usage to users, recomputing `total_size` of existing files from
the storage, quotas for Spaces, the field in the REST/API representation of groups.
