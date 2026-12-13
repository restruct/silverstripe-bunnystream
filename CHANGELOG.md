# Changelog

## 1.3.0 (2026-12-13)

### Changed

- **The CMS copy is translatable, with English defaults**
  ([#3](https://github.com/restruct/silverstripe-bunnystream/issues/3)). The module shipped Dutch
  copy written for one project. Every user-facing string (field labels and summary columns through
  `fieldLabels()`, status labels, help texts, banners, the "Used by (n)" tab, the delete messages,
  the upload field's buttons, the section's menu title and plural name) now goes through `_t()`
  with a neutral English default. The Dutch text stays available in `lang/nl.yml`, with its
  project-specific wording made neutral. The upload field's
  script messages use `ss.i18n`, with dictionaries in `client/dist/lang/` (`en`, `nl`) that the
  field adds itself. See UPGRADING.md: code or tests comparing CMS copy now get English unless the
  locale is Dutch.

### Fixed

- **The help texts of two player options described behaviour the module does not have**
  ([#12](https://github.com/restruct/silverstripe-bunnystream/issues/12)). "Enforce full watch"
  promised that seeking is blocked; the module only emits `data-enforce-full-watch="1"` on the
  player, and enforcing it is up to the site's front-end JavaScript (Bunny has no parameter for
  it). It now says so. "Start time" said the value was reserved for future use; it is sent to
  Bunny as `t` today, so the player starts at that point. The docblocks no longer refer to a
  script that is not part of this module.

### Tests

- A numeric member ID passed to `canView()`/`canEdit()`/`canDelete()`/`canCreate()` reaches
  `VideoAdmin::alternateAccessCheck()` as a Member object
  ([#9](https://github.com/restruct/silverstripe-bunnystream/issues/9)); removing the load fails
  the new test.
- English defaults and Dutch translations (PHP and script), in the unit suite and a browser spec
  that switches the CMS user's locale to Dutch.

## 1.2.0 (2026-10-08)

### Fixed

- **Editors without ADMIN could not manage videos**
  ([#6](https://github.com/restruct/silverstripe-bunnystream/issues/6)). `BunnyVideo` had no
  permission methods, so only ADMIN could create, edit or delete a video, while the Video's section
  admits `CMS_ACCESS_LeftAndMain`. `canView()`, `canEdit()`, `canCreate()` and `canDelete()` now
  require exactly what opening `VideoAdmin` requires: ADMIN or `CMS_ACCESS_LeftAndMain`, or else
  all of `VideoAdmin.required_permission_codes` (falling back to
  `CMS_ACCESS_Restruct\BunnyStream\Admin\VideoAdmin` when that config is empty or `false`). A
  project that changes the section's permission therefore changes the records' too. Each asks
  extensions first, so a project can change them per method. Set the section's own code in YAML as
  a string, not a list: a list is added to the default `CMS_ACCESS_LeftAndMain` and both are then
  required (README, Permissions).
  `VideoAdmin`'s `alternateAccessCheck()` (from an extension), which the CMS consults first, is
  honoured too: when it returns `false` for a member, that member can neither open the section nor
  view, edit, create or delete a video, ADMIN included.
- `createUpload()` refused a crafted request with an array `title` (`title[]=x`) only by a
  `TypeError` (500). It now answers 400 before anything is sent to Bunny.

### Security

- **The Video's section no longer offers ModelAdmin's CSV import.** Its "Replace data" option
  deletes every record first, and deleting a `BunnyVideo` deletes the video on Bunny, so one import
  could wipe the whole video library; since #6 any editor of the section, not only ADMIN, passes
  the delete check. Videos are not importable from CSV anyway (the GUID comes from Bunny).
  `VideoAdmin::$showImportForm` is now `false`; a subclass can switch it back on.
- **`createUpload()` now requires access to the Video's section, not just any CMS access**
  ([#6](https://github.com/restruct/silverstripe-bunnystream/issues/6)). It checks
  `BunnyVideo::canCreate()` instead of `Permission::check('CMS_ACCESS')`. Since 1.1.0 an editor with
  access to any one CMS section (Pages, say) could register videos; that editor is now refused
  (403), because the same rule governs editing and deleting the video, and a delete also deletes it
  on Bunny. **If editors of other sections upload through a `BunnyUploadField` in their forms**,
  give them the section's permission (by default `CMS_ACCESS_LeftAndMain`, or the code you set in
  `VideoAdmin.required_permission_codes`), or widen `canCreate()` with an extension.
- **tus-js-client is no longer loaded from a CDN**
  ([#5](https://github.com/restruct/silverstripe-bunnystream/issues/5)). `BunnyUploadField` loaded
  `tus-js-client@4` from jsDelivr, at a floating major and without subresource integrity, into the
  CMS with the editor's session. It now ships an unmodified, pinned copy (4.3.1, MIT, licence
  included) in `client/dist/js/vendor/tus-js-client/`, exposed like the field's own script. The CMS
  no longer needs to reach `cdn.jsdelivr.net`. How to verify or update the copy: the README next to
  it.

## 1.1.0 (2026-09-25)

### Security

- `BunnyUploadField::createUpload()` created a video on Bunny and a `BunnyVideo` record for any
  request that reached the field's URL, with no permission or CSRF check
  ([#7](https://github.com/restruct/silverstripe-bunnystream/issues/7)). It now requires CMS access
  (`Permission::check('CMS_ACCESS')`: ADMIN or any `CMS_ACCESS_*` code, so editors of other CMS
  sections are not locked out) and a valid `SecurityID` token. The field renders the token in a
  `data-security-token` attribute and its JavaScript sends it along.

### Changed

- `createUpload` now refuses requests: 403 without CMS access, 400 without a valid token. A custom
  JavaScript caller of the endpoint must send the token as the `SecurityID` query var (or an
  `X-SecurityID` header), read from the field's `data-security-token` attribute.
- The field's JavaScript shows a readable message when `createUpload` refuses a request, instead of
  a JSON parse error.

## 1.0.0 (2026-09-25)

**Silverstripe 5 and 6.** One line, `main`, supports both. Upgrade guide: [UPGRADING.md](UPGRADING.md).

Requires PHP `^8.1`, `silverstripe/framework ^5 || ^6`, `silverstripe/admin ^2 || ^3` and
`silverstripe/assets ^2 || ^3`.

### Fixed

- **Silverstripe 6: the module did not work.** Opening a video in the CMS, deleting a video, and
  rendering `BunnyUploadField` were all fatal errors on framework 6: the code called
  `Controller::has_curr()` and `FormField::Value()`, both removed in 6, and threw
  `SilverStripe\ORM\ValidationException`, which moved to `SilverStripe\Core\Validation`.
- **`silverstripe/admin` was not required** although `VideoAdmin` extends `ModelAdmin`, so on a
  project without it a flush was a fatal error ([#1](https://github.com/restruct/silverstripe-bunnystream/issues/1)).
- **Videos over 2 GiB could not be stored.** `StorageSize` was a 32-bit `Int`. On Silverstripe 6
  the write failed validation, and because the CMS swallows sync errors such a video silently
  stopped updating its status; on 5, MySQL clamped the size to 2 GiB. It is now a `BigInt`.
  Finished videos that were clamped keep the old value until `refreshFromApi()` runs; see
  [UPGRADING.md](UPGRADING.md).
- `BunnyUploadField` echoed its value into the markup unescaped; after a failed submit that value
  is whatever the browser posted.

### Changed

- `BunnyStreamClient` is instantiated through the Injector (`BunnyStreamClient::create()`), so a
  project can replace it.
- `composer.json`: PHP floor made explicit, `funding` entry, `1.x-dev` branch alias.

### Added

- `$BunnyVideo.PlayerIframeHTML` works in templates: it is now cast as HTML instead of being
  escaped as text.
- Test suite (59 tests, identical on Silverstripe 5 and 6) with a regression test for each fix above, and a
  GitHub Actions matrix: Silverstripe 5 on PHP 8.1 and 8.3, Silverstripe 6 on PHP 8.3 and 8.4.
- README (there was none): configuration, usage, player options, the delete flow, the API client,
  running the tests, and a version compatibility table. MIT `LICENSE` file.

### Notes

- Consumers counted locally only: the one known consumer project is on Silverstripe 5 with
  `~0.1.3`, which does not pick up 1.0.0. No hosting-wide inventory was made.

## 0.1.3 and earlier

- Silverstripe 5 only. Initial releases: upload field with direct TUS upload, `VideoAdmin`, signed
  embeds, per-video player options, fail-closed delete propagation.
