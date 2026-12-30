# Changelog

**Versioning Scheme:**
- **Minor Version**: Incremented for each release.
- **Patch Version**: Incremented for bug fixes.

## UNRELEASED
- The edit tag page offers the addon hook `tag.edit.description` above the description field (DPLAN-18351)
- Store street and house number of citizens on their first gateway login
- Update php 8.4.29
- The tag import (CSV) accepts an optional `Beschreibung` column (permission `field_tag_description`)

## v4.78.0 (2026-12-21)
- The PDF export of a single draft statement answers a missing or unknown statement id with 404 instead of an
  internal server error
- Creating a procedure from a blueprint no longer overwrites the blueprint's phase definitions, phase dates and
  phase iteration with the values of the new procedure; the new procedure now keeps the given phase iteration
- The tag list CSV export includes the tag description (permission `field_tag_description`, DPLAN-18314)
- PDF attachments and pictures of news copied from a blueprint open in the new procedure; `dplan:files:fix-procedure-mismatches`
  also repairs news of procedures created before (DPLAN-18759)
- `dplan:elasticsearch:populate` populates in process instead of via the queue when only one worker is configured, and
  returns an error when populating fails

## v4.77.1 (2026-12-17)
- Update php 8.4.29
- Opening a short URL of an unknown procedure no longer causes an error
- The procedure statistics no longer fail when Matomo is disabled or unreachable

## v4.77.0 (2026-12-14)
- The session stores the slim `SecurityUser` again instead of the full `User` entity, so sessions stay small and
  saving large forms no longer fails with "MySQL server has gone away" (DPLAN-18606)

## v4.76.2 (2026-12-17)
- Update php 8.4.29

## v4.76.1 (2026-12-15)
- PDF attachments and pictures of news copied from a blueprint open in the new procedure; `dplan:files:fix-procedure-mismatches`
  also repairs news of procedures created before (DPLAN-18759)

## v4.76.0 (2026-12-08)
- addons can save the fields they add to the procedure settings page, e.g. through an API Platform endpoint, when the settings are saved
- Tags get an optional plaintext description of up to 1000 characters (`Tag::$description`), writable through
  JSON:API 2.0 and the tag edit page and readable through API 3.0. Writing it needs the new permission
  `field_tag_description`; projects must grant it explicitly (DPLAN-18350)
- Cross-origin headers: `Cross-Origin-Opener-Policy` is now `same-origin`, `Cross-Origin-Embedder-Policy` is
  `unsafe-none`. The previous combination gave no cross-origin isolation but blocked third-party iframes such
  as embedded videos

## v4.75.2 (2026-12-17)
- Update php 8.4.29

## v4.75.1 (2026-12-15)
- PDF attachments and pictures of news copied from a blueprint open in the new procedure; `dplan:files:fix-procedure-mismatches`
  also repairs news of procedures created before

## v4.75.0 (2026-12-08)
- addons can save the fields they add to the procedure settings page, e.g. through an API Platform endpoint, when the settings are saved
- Tags get an optional plaintext description of up to 1000 characters (`Tag::$description`), writable through
  JSON:API 2.0 and the tag edit page and readable through API 3.0. Writing it needs the new permission
  `field_tag_description`; projects must grant it explicitly (DPLAN-18350)
- Cross-origin headers: `Cross-Origin-Opener-Policy` is now `same-origin`, `Cross-Origin-Embedder-Policy` is
  `unsafe-none`. The previous combination gave no cross-origin isolation but blocked third-party iframes such
  as embedded videos

## v4.74.2 (2026-12-17)
- Update php 8.4.29

## v4.74.1 (2026-12-15)
- PDF attachments and pictures of news copied from a blueprint open in the new procedure; `dplan:files:fix-procedure-mismatches`
  also repairs news of procedures created before (DPLAN-18759)

## v4.74.0 (2026-12-08)
- The public procedure description can hold up to 10000 characters again
- addons can save the fields they add to the procedure settings page, e.g. through an API Platform endpoint, when the settings are saved
- Tags get an optional plaintext description of up to 1000 characters (`Tag::$description`), writable through
  JSON:API 2.0 and the tag edit page and readable through API 3.0. Writing it needs the new permission
  `field_tag_description`; projects must grant it explicitly (DPLAN-18350)
- Cross-origin headers: `Cross-Origin-Opener-Policy` is now `same-origin`, `Cross-Origin-Embedder-Policy` is
  `unsafe-none`. The previous combination gave no cross-origin isolation but blocked third-party iframes such
  as embedded videos
- The tag CSV import accepts an optional column `Bearbeiter*in` with the email address of the tag's default
  assignee. All columns are located by their header, so the column order does not matter. The header row is
  validated: unknown column titles (with the closest valid title) or no valid title at all abort the import and
  are shown to the user, there is no fallback to column positions. All assignees are validated before anything
  is saved: an email that does not belong to a person authorised in the procedure or blueprint aborts the
  import, and the error lists the affected rows (DPLAN-18221)

## v4.73.0 (2026-11-25)

## v4.72.0 (2026-11-25)
- production image: PHP 8.4.28 and nginx 1.30.7 (November 2026 security releases)

## v4.71.0 (2026-11-24)

### Added
- The statement list shows a version history for statements
- Custom fields can be displayed in the statement list, either in their own column or combined in one shared column with tooltip (configurable per custom field)
- The location reference (Ortsbezug) of a statement can be stored separately from the drawn geometry (feature permission `feature_diplankarte_split_location_reference`); a statement can be submitted with only a location reference
- Keycloak role "Datenerfassung" is mapped to the data input role
- The export modal's tag filter only shows tags that are in use

### Changed
- The map libraries run in an updated version, so the layer switcher accordions and search work again
- Customer URLs generated outside of requests (e.g. in emails and account deletion links) use the configured project domain; `customer_url_keep_context_host` keeps the current host for single-host instances

### Fixed
- The archive filter of the procedure list no longer depends on the archive permission
- The procedure protocol PDF has a proper document title

## v4.70.4 (2026-12-17)
- Update php 8.4.29

## v4.70.3 (2026-12-16)
- Text inserted from a similar recommendation appears in the segment editor right away, not only after saving

## v4.70.2 (2026-11-20)
- The notes on the profile page for setting up two-factor authentication are clearer: they now show that scanning the QR code or entering the TOTP code are alternatives, and that a 6-digit code is expected
- The segments list keeps the URL filter and the selected columns again

## v4.70.1 (2026-11-19)
- Security update: PHP 8.4.28 and nginx 1.30.7
- The statement list has a version history that also shows changes to custom fields
- The PDF import no longer shows the box review step; a notice asks to check the recognized text, and a link opens the document with the recognized text areas

## v4.70.0 (2026-11-16)
- Custom fields are displayed in the statement list
- Uploading large planning documents is more reliable, and documents with very long file names can be imported
- The procedure protocol PDF has a proper document title
- The Keycloak role Datenerfassung is mapped to the data input role

## v4.69.6 (2026-12-21)
- PDF import of statements reaches the import pipeline again in procedures with a short URL

## v4.69.5 (2026-12-17)
- Update php 8.4.29
- The PDF export of a single draft statement answers a missing or unknown statement id with 404 instead of an
  internal server error
- PDF attachments and pictures of news copied from a blueprint open in the new procedure; `dplan:files:fix-procedure-mismatches`
  also repairs news of procedures created before (DPLAN-18759)

## v4.69.4 (2026-12-11)
- Procedure short URLs work with any capitalization of the prefix (e.g. `/PLAN/<slug>` redirects to `/plan/<slug>`)

## v4.69.3 (2026-12-08)
- Text inserted from a recommendation tab now appears in the segment editor right away, not only after saving
- Large file uploads are sent in chunks of `UPLOAD_CHUNK_SIZE` bytes (default 100 MiB) instead of a single request: the planning document zip import, statement attachments and every upload using the Twig `fileupload()` helper
- The file reference of a planning document can hold up to 1024 characters (was 256); a document that is still too long is reported as not importable instead of aborting the import with a technical error (ado-58855)

## v4.69.2 (2026-12-07)
- Security dependency updates

## v4.69.1 (2026-11-19)
- Security update: PHP 8.4.28 and nginx 1.30.7

## v4.69.0 (2026-11-13)
- Organisations get a read-only technical name from the identity provider, stored as `Orga::$technicalName` (JSON:API 2.0
  attribute `Orga.technicalName`) next to the editable name (`Orga::$name`). Only the Keycloak OZG login
  (`/connect/keycloak_ozg`) writes it: it sets both names when it creates the organisation, updates only the technical
  name on every later login and leaves an edited name untouched. The technical name of existing organisations stays empty
  until a user of the organisation logs in again. All other logins (gateways, generic Keycloak) are unchanged.
  Showing the technical name needs the new permission `field_organisation_technical_name`; no role holds it by default,
  projects must grant it explicitly. With it the organisation forms show it read-only as "Technischer Name" below the
  editable "Offizieller Name", with a dash while it is unknown; without it the forms look as before (DPLAN-18443)
- Editing the organisation types and showing the customer (Bundesland) of an organisation
  are gated by the new permissions `feature_orga_registration_status_edit` and `field_organisation_customer`;
  projects must grant them explicitly, `CUSTOMER_MASTER_USER` no longer holds them by default (DPLAN-18505)
- Organisations can be marked as requiring two-factor authentication for their users (DPLAN-17501)
- When an organisation requires two-factor authentication (feature permission `feature_orga_two_factor_required`),
  its users without a second factor are sent to their profile page after login and cannot use any other part of the
  application until a factor is set up; imprint and data protection stay reachable. Sessions that started before the
  requirement was switched on stay valid until the next login (DPLAN-17433)
- Setting up a second factor is recorded in the report (DPLAN-17433)
- While an organisation requires two-factor authentication, the last second factor of a user cannot be disabled on the
  profile page (DPLAN-17433)

- Large file uploads are sent in chunks of `UPLOAD_CHUNK_SIZE` bytes (default 100 MiB) instead of a single request: the planning document zip import, statement attachments and every upload using the Twig `fileupload()` helper
- The file reference of a planning document can hold up to 1024 characters (was 256); a document that is still too long is reported as not importable instead of aborting the import with a technical error (ado-58855)
- Node.js 24.22.1 for the image build, CI and `engines` (October 2026 security release)
- `MailService` implements the new `MailServiceInterface` of the contract layer, so addons can queue mails
- composer.json declares every PHP extension the application needs (adds apcu, exif, pcntl, pdo_mysql; drops soap, posix), so a missing extension fails the image build
- production image: PHP extensions bcmath, bz2, calendar, ffi, gettext, mysqli, shmop, soap, sysvmsg, sysvsem, sysvshm and xsl removed; compiler toolchain removed from the fpm image (~220 MB smaller)
- The institution resources `InvitedToeb`, `InvitableToeb` (JSON:API 2.0) and `InvitableInstitution` (API Platform 3.0) expose the attribute `hasActiveUsers`: true if the organisation has a non-deleted user with an institution role in the current customer
- The lists of invitable institutions (institution tags page, "add institution" list of a procedure) include every organisation that is accepted as public agency in the current customer, also if none of its users holds an institution role. Such an organisation can be added to a procedure

### Added
- new Bookmarks feature for the segments list, allowing users to create, save, update, and switch between different views
- new functionality for creating and managing scheduled synopsis exports
- addons can add entries to the menus with a `menus.yml` in their `config` directory
- menu entries can name the `addon` they belong to, so their permissions are looked up in the permissions of that addon
- `path_params` of a menu entry can contain fixed values, e.g. `hookName: 'some.hook'`
- new generic page `/addon/page/{hookName}` (`DemosPlan_addon_page`) that shows the components an addon provides for a hook, for users who may see that hook
- addons can cancel saving an organisation, e.g. to ask for a confirmation first
- The statement details page shows the custom fields of a statement in a new section, where they can be viewed and edited (DPLAN-17933)

## v4.68.1 (2026-11-19)
- production image: PHP 8.4.28 and nginx 1.30.7 (November 2026 security releases)

## v4.68.0 (2026-11-12)

## v4.67.1 (2026-11-19)
- production image: PHP 8.4.28 and nginx 1.30.7 (November 2026 security releases)

## v4.67.0 (2026-11-06)

## v4.66.1 (2026-11-19)
- production image: PHP 8.4.28 and nginx 1.30.7 (November 2026 security releases)

## v4.66.0 (2026-11-05)
- Node.js 24.22.1 for the image build, CI and `engines` (October 2026 security release)
- `MailService` implements the new `MailServiceInterface` of the contract layer, so addons can queue mails
- composer.json declares every PHP extension the application needs (adds apcu, exif, pcntl, pdo_mysql; drops soap, posix), so a missing extension fails the image build
- production image: PHP extensions bcmath, bz2, calendar, ffi, gettext, mysqli, shmop, soap, sysvmsg, sysvsem, sysvshm and xsl removed; compiler toolchain removed from the fpm image (~220 MB smaller)
- The institution resources `InvitedToeb`, `InvitableToeb` (JSON:API 2.0) and `InvitableInstitution` (API Platform 3.0) expose the attribute `hasActiveUsers`: true if the organisation has a non-deleted user with an institution role in the current customer
- The lists of invitable institutions (institution tags page, "add institution" list of a procedure) include every organisation that is accepted as public agency in the current customer, also if none of its users holds an institution role. Such an organisation can be added to a procedure

## v4.65.0 (2026-10-22)

### Added
- Custom fields filter are now applied to segments export
- Custom fields are added to the segments' list filter side panel (version without filter count)
- The boilerplate edit page lists the segments that use the boilerplate in the recommendation text, with assignee, workflow step and the current recommendation text
- Specific branches of an addon can be installed

## v4.64.2 (2026-11-12)

### Fixed
- Asynchronous exports now use the organisation that was selected when the export was started

## v4.64.1 (2026-11-09)

### Fixed
- Exporting statements as a ZIP file no longer aborts when a statement has several original PDF files

## v4.64.0 (2026-10-21)
- bump contract layer demosplan-addon to v0.83
- depends on contract layer >= v0.83
- new SegmentTagsChangedEvent implements new interface added to contract layer in v0.83

## v4.63.0 (2026-10-08)

## v4.62.1 (2026-10-22)

## v4.62.0 (2026-10-08)

## v4.61.5 (2026-11-04)

### Fixed
- Links in the daily mail about newly assigned sections now point to the customer of the procedure instead of the host the mail job runs with, and a user with assigned sections in several customers receives one mail per customer
- While the spell check is unavailable, an info hint is shown instead of an error message for every failed check

## v4.61.4 (2026-10-21)

### Changed
- PHP updated to version 8.4.27

### Fixed
- Setting a password via the link in the password recovery or invitation mail now shows a message and keeps the form open when the chosen password was used recently, instead of silently redirecting to the login page without saving it

## v4.61.3 (2026-09-30)

### Added
- The right to create procedures can now be granted to individual users of an organization, instead of to all Fachplanung-Admins and Anhörungsbehörde-Admins at once

### Fixed
- Splitting a statement no longer fails with an error message when an assignable user has no name set
- Deleting a user's personal data now also removes them as the default assignee of tags

## v4.61.2 (2026-09-23)

### Fixed
- Grouped DOCX/ODT and ZIP exports from the statement list no longer time out for procedures with many statements; the file downloads once it is ready
- Segments exports with many images are much smaller, and their temporary files no longer fill up the disk

## v4.61.1 (2026-09-21)

### Fixed
- Bulk-loading statement segments by ID failed with a server error when filtering by procedure

## v4.61.0 (2026-09-21)

### Added
- A system-wide notice banner can be configured to inform users of maintenance windows or other announcements
- Tags can now be viewed and edited directly while writing a response, without switching views
- The public procedure list can now display a pictogram's alt text and copyright information
- Statement exports can now include the names of associated areas and their tags

### Fixed
- Forwarding a statement for review no longer fails with a validation error when it has comments
- Large procedure exports (PDF, ODT, ZIP) no longer time out for procedures with many statements
- Removing a tag from the response editor no longer leaves its selection checkbox stuck as checked
- The PDF import option was missing from the procedure import screen and is now shown again
- Finalizing statements no longer fails due to unconfirmed segment marks
- Global GIS layers are now scoped to their own customer
- Maximum email attachment size for the final decision email reduced to a sane limit

### Added
- The segments list can be exported as Excel or CSV, respecting the currently applied filters, search term and column selection. The submitting organisation is now shown as an "Organisation" column, replacing the address column. (DPLAN-18217)

## v4.60.0 (2026-09-09)

## v4.59.0 (2026-09-09)
- uses TagListCsvExportEventInterface
- dpends on demosplan-addon version >= v0.82

### Changed
- Moves segments' list inline filter to a slide bar
- api-platform upgraded from 3.4 to 4.3; 3.4.x is blocked by security advisories. Two options in `config/packages/api_platform.yaml` changed: `keep_legacy_inflector` no longer exists in v4 and was removed, and `validator.legacy_query_parameter_validation` is now `validator.query_parameter_validation` (same behaviour; deprecated in 4.2, removal in 5.0). Projects overriding either option must adjust them, otherwise the container fails to compile with an "Unrecognized option" error.

### Added
- The right to create procedures can now be granted to individual users with the Fachplanung-Admin or Anhörungsbehörde-Admin
  role via a checkbox in the user administration form. Alternatively, the right can be activated for all users with those roles in
  organization settings

### New dependencies
- `symfony/type-info ^7.4` — required by api-platform 4.3 and pulled in transitively. It installs alongside Symfony 6.4 without a framework upgrade: the component has no 6.x release, so Symfony Flex exempts it from the `extra.symfony.require: "6.*.*"` constraint rather than filtering it out. No explicit root require is needed.

## v4.58.0 (2026-08-27)

### Changed
- Requires `demos-europe/demosplan-addon` ^0.79, and every release from this one on does. The saved filter combinations of the assessment table were renamed `UserFilterSet` → `Bookmark`: entity, database table, repository, service and resource type, and in the contract layer `BookmarkInterface`, `BookmarkPath`, `Paths::bookmark()` and `BaseBookmarkResourceConfigBuilder`. Addons referring to any of the old names have to be updated. The table is renamed by an included migration, so no manual step is needed.
### Added
- Organisation administrators and support can reset the two-factor authentication of a user in the user administration, for cases where access to the second factor was lost. The reset only removes the second factor and can never activate it for someone else. Every reset is recorded in the report so it stays traceable who reset it for whom.
- Statements can now be imported from a CSV file, in addition to the existing Excel import. The import runs as a background job; files with more than 3,000 rows, a duplicate Eingangsnummer, or an oversized statement text are rejected with a clear error instead of importing only part of the file. (DPLAN-18247)
- The nightly maintenance now checks the stored files against the file entries in the database and writes the result to the log: entries whose file is missing from the storage, stored files no entry refers to, files kept at an unexpected path, and files that survived their deletion. The check only reads; `dplan:file:audit-consistency` runs it on demand.

### Fixed
- Downloading the result of a background export works for large archives. The file is sent to the browser piece by piece instead of being held in memory as a whole, which could abort the download.
- Copies of a statement are no longer silently dropped when an assessment table export is imported. The export carries a reference to the statement each row originates from, so every copy arrives, and re-importing the same export adds only what is not there yet.
- The reminder mail about ending segment deadlines lists every segment, also when several of them share an ID.

## v4.57.2 (2026-09-17)

### Fixed
- Forwarding a statement to another user for review no longer fails with a validation error when the statement has comments

## v4.57.1 (2026-09-15)

### Fixed
- Finalizing segmented statements no longer fails when unclassified or invalid segment markers are left over

## v4.57.0 (2026-08-19)

### Added
- The segments list now shows the editing deadline as a column and can be sorted by it

### Fixed
- Images in statement views show their link below the image again; clicking it opens the image enlarged in a new window
- The platform blueprint listed under the procedure templates can now be opened by planning agency admins of the owning organisation instead of redirecting with an access-denied message
- Finishing a statement split is blocked while a segment is still unconfirmed and shows a message to confirm or remove it first, so segments can no longer be saved in a state that prevents the drafts list from loading
- Forwarding a segment to another user for review no longer fails with an error message
- A segment's assignment state is updated immediately after claiming or releasing it

## v4.55.0 (2026-08-12)

### Changed
- The zip upload for planning documents now accepts files up to 2 GB

## v4.54.1 (2026-08-27)

### Fixed
- Institution tags created under one customer were visible and assignable from any other customer. Tag access is now restricted to the customer the tag belongs to.
- Institution tags that an institution holds in another customer were removed when updating tags in the current customer. These are now preserved.
- Institution registration statuses could be delivered in a form that broke the frontend display; this has been corrected.

## v4.54.0 (2026-08-12)

### Added
- Statements can be searched by submitter across all accessible procedures. Results are grouped under the procedure they belong to, each row can be expanded to show the submitter details and deleted directly from the result list.
- Add drag and drop sorting for procedure phases definitions
- Boilerplate edit page lists the segments in which a boilerplate is used as deep links
- Sortable deadline column in segmentsList (sorting gated behind `feature_segments_manualsort`, not enabled yet)
- Tags can now be linked to a default assignee, who is preselected when the tag is added to a segment during statement splitting
- Selected segments in the segments list can be copied to the clipboard for pasting into Excel, respecting the currently visible columns and their order

### Fixed
- The statement PDF attached to the submission confirmation no longer states that the submitter declined feedback when no feedback preference was recorded at all.

## v4.53.0 (2026-07-30)

## v4.52.3 (2026-11-19)

### Changed
- PHP updated to version 8.4.28
- Container image: nginx updated to version 1.30.7 (official image, runs unprivileged)

### Security
- Disable PHP `session.upload_progress` in the production image (mitigation for PHP session handling vulnerabilities)

## v4.52.2 (2026-09-15)

### Added
- Pictogram alt text and copyright are now shown on the public procedure list

## v4.52.1 (2026-09-05)

## v4.52.0 (2026-07-29)

### Added
- Filter custom fields in assesment table

## v4.51.0 (2026-07-15)

## v4.50.0 (2026-07-15)

### Added
- Statements with identical or similar content can be grouped together in the statement list and treated as a single statement. Groups can be created, edited, and dissolved; removing the last member of a group dissolves the group and returns to the statement list.
- A date field for setting a processing deadline is available when assigning sections (statement split, section list, and response drafting). The deadline resets automatically when the processing step changes.

### Fixed
- Institution coordinators without a second organisation email address are now redirected to the welcome page until they provide it.
- When the last member of a statement group is removed, both notifications ("statement detached" and "group dissolved") are now shown in the correct order.

## v4.49.1 (2026-07-28)

### Fixed
- Forwarding a segment for technical review (changing its assignee) could fail with a validation error when the segment had comments; assigning a segment now works reliably regardless of loaded comments

## v4.49.0 (2026-07-15)

### Added
- Statement groups are editable

### Fixed
- Institution coordinators without a second organisation email address are now redirected to the welcome page until they provide it.

## v4.49.0 (2026-07-15)

## v4.48.0 (2026-07-07)

### Added
- Make procedure phase definitions deletable (condition: not currently in use and not configuration-phase)
- Add statement export via planner-uploaded DOCX layout template: planners upload a `.docx` via TUS,
  the backend validates `${…}` placeholders against a whitelist and clones the
  `${AbschnitteAlsAbsätze}` … `${/AbschnitteAlsAbsätze}` block per segment to render the response letter
  (permission: `feature_statement_via_template_export`, EWM-only for v1; frontend modal integration pending)

### Fixed
- Adjust organization type key in platform statistics: Replace 'procedure.agency' with 'municipality' in OrgaService::getAcceptedOrgaCountByType()

## v4.47.4 (2026-07-15)

### Added
- Statement import errors now report the offending column and value, and aborted imports are logged with per-row error details

### Changed
- In the split statement view, both the start and end handles of a segment range can now be dragged to adjust the selection
- Users provisioned by an external identity provider are no longer deleted by the inactivity cascade; their lifecycle is managed by the identity provider

### Fixed
- Ghost segment boxes could appear when deleting multiple segments in quick succession in the split statement view
- The segmentation editor could crash when opening, saving or scrolling segments that have no document mark
- Tag-filtered statement and segment export could fail with an out-of-memory error on large procedures; the export is also significantly faster now
- Spellcheck requests could block other requests from the same session, surfacing as lock wait timeouts

## v4.47.1 (2026-07-06)

### Fixed
- Statements that were split under the previous exchange format could no longer be edited or deleted in the split view; such drafts are now converted to the current segment-mark format when opened

## v4.47.0 (2026-06-24)

## v4.46.0 (2026-06-19)
## v4.45.1 (2026-07-03)
### Fixed 
- Manual drag-and-drop reordering of documents in the plan document category admin now saves correctly

## v4.45.0 (2026-06-19)
### Added
- Delete Institution Text CustomFields
- Delete Statement multiSelect CustomFields
- Make procedure phase definitions editable
- Segment lock feature: workflow places can now be marked as locked, making segments on them read-only for users without the `feature_administrate_segment_lock` permission. Enforced on JSON:API PATCH, `segment.bulk.edit` RPC, and place updates; transitions are recorded in the segment Versionsverlauf.
- Permission `feature_segment_lock_by_workflow_place` (exposed, login-required) toggles the segment lock feature per project. Grant it in `projects/<name>/.../Permissions.php` to every role that should see the feature. Requires `demos-europe/demosplan-addon` ^0.68.1.

## v4.44.1 (2026-06-12)

### Changed
- Adjacent statement segments with identical tags are now merged into a single segment during statement segmentation, preserving the original text formatting (DPLAN-12697)

### Fixed
- Submitting a public statement as an anonymous citizen no longer fails with a Doctrine `MissingIdentifierField` exception (DPLAN-18002)
- Logging out via Keycloak no longer produces an invalid redirect address when the customer-specific logout route already contains the full host name

## v4.44.0 (2026-06-05)

## v4.43.1 (2026-06-16)

### Changed
- Adjacent statement segments with identical tags are now merged into a single segment during statement segmentation, preserving the original text formatting (DPLAN-12697)

### Fixed
- Submitting a public statement as an anonymous citizen no longer fails with a Doctrine `MissingIdentifierField` exception (DPLAN-18002)
- Logging out via Keycloak no longer produces an invalid redirect address when the customer-specific logout route already contains the full host name

## v4.43.0 (2026-06-05)

### Added
- Show text custom fields and its values in manage institutions and add institutions dialogs
- Add text custom field value editing to institution tag management dialog
- Set up API Platform infrastructure alongside existing EDT (Entity Definition Toolkit) as part of the gradual API migration (DPLAN-17129)
- Add dedicated security firewall for API Platform routes (`/api/3.0/`) with shared session authentication
- Add bridge classes in demosplan-addon for EDT-to-API Platform relationship handling during migration (`PlainIdJsonApiNormalizer`, `ApiPlatformRelationshipConfig`, `ExtendedDynamicTransformer`)
- Add text custom field definition editing
- Add customer admin interface for managing procedure phases - displaying and creating new phases
- Store procedure phase definitions in the database as `ProcedurePhaseDefinition` entities (per customer and audience) instead of in YAML/`GlobalConfig`, with a new `procedure_phase_definition` table and `phase_definition_id` foreign keys on `procedure_phase` (plus `designated_phase_definition_id`), `_statement`, `_draft_statement`, `_draft_statement_versions` and `institution_mail` (DPLAN-17570)

### Changed
- Widen `_procedure.extern_id` from `VARCHAR(50)` to `VARCHAR(255)` so XBeteiligung planIDs longer than 50 characters can be stored (DPLAN-17455)
- Tag selection when splitting a statement now lists keywords in the manual sort order from tag administration instead of alphabetically
- Procedure phase names are now read from the `ProcedurePhaseDefinition` entity in the database everywhere they are displayed, instead of from YAML-based phase translation keys (DPLAN-17570)

### Fixed
- `AccessProcedureListener` now checks for array controller before accessing index, preventing crashes on API Platform routes
- `dplan:procedure:delete` now also removes the two associated `procedure_phase` rows; previous runs left orphan rows behind, which are cleaned up by a one-shot migration

### New dependencies
- `api-platform/core ^3.4`

### New environment variable
- `CORS_ALLOW_ORIGIN` — Required. Controls which origins are allowed to make cross-origin requests to API Platform endpoints. Default: `'^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$'`

## v4.42.0 (2026-05-21)
## v4.40.1 (2026-05-21)

## v4.40.0 (2026-05-20)

### Added
- Tags can be reordered within and between TagTopics via drag and drop in tag administration
- Cross-procedure submitter search API (`AdminStatementCrossProcedureSearchResourceType`) for locating statements by author or submitter name across all procedures the user can administer, scoped to the current customer (permission: `feature_json_api_statement_cross_procedures_search`)

### Changed
- Segment transformer extracts segment IDs and text from `<segment-mark>` elements in textualReference instead of charStart/charEnd positions
- Column widths in the segment list now persist across browser sessions
- "column reset" in the segment list now also resets column widths to defaults
- Doctrine ORM upgraded from v2.20 to v3.6 and `doctrine/persistence` widened to `^2.0 || ^3.0`; entity mappings converted from annotations to PHP 8 attributes (preparation for the API Platform integration)

## v4.39.0 (2026-05-06)

## v4.38.0 (2026-05-06)

### Added
- Add text custom field definition to institution tag management dialog
- Inactivity-based account-deletion workflow: a daily cron sends two warning mails and then soft-deletes accounts that stay inactive past configurable thresholds; the next successful login resets the cascade. Disabled by default — enable per project by setting `account_deletion.first_warning_days` in `parameters_default_project.yml`. Includes the `dplan:account-deletion:prepare-test` console command for QA scenarios.
- Track recommendation versions for statements and segments with full text snapshots, exposed via API and XLSX export (permission: `feature_enable_recommendation_versions`)
- Support multiple custom field types and target contexts per project
- Spellcheck in the Tiptap editor highlights spelling errors and suggests corrections while writing statements
- Confirmation modal when leaving a page with unsaved changes (statement detail page and "Erwiderung verfassen")
- Custom fields are included in PDF exports of draft statements
- Full OAuth2 token lifecycle management with Keycloak: tokens (access, refresh, ID) are now stored encrypted (via `SecretEncryptor` / XSalsa20-Poly1305) in a new `oauth_tokens` table and refreshed transparently in the background before expiry
- Request buffering during re-authentication: when tokens expire mid-request, the pending request (including POST body) is preserved encrypted in the database and the user is redirected back to the original page after re-authenticating (a review page for replaying buffered POST data is planned but not yet implemented)
- Organisation-aware re-authentication for multi-org users: the selected organisation is persisted through the re-auth flow; users are shown the org-selection page and redirected back to their original page if the same org is chosen
- Scheduled cleanup of expired OAuth tokens via Symfony Messenger
- Parameter `oauth_keycloak_login_only` (default: `true`) to control whether full token management is active; set to `false` in `parameters_default_project.yml` per project to enable token refresh
- Translation `confirm.session.renewed` shown as flash message after seamless re-authentication

### Changed
- Statement detail view now shows the institution before the department (corrected order)
- Replaced `KeycloakAuthenticationSuccessTrait` with `AbstractOzgKeycloakAuthenticator` base class shared by both real and static (test) authenticators
- `ExpirationTimestampRequestListener` now checks actual OAuth token expiry instead of only PHP session lifetime; includes a configurable fast-path interval to avoid DB queries on every request
- `OzgKeycloakSessionManager` (renamed from `OzgKeycloakLogoutManager`) now also handles per-customer OAuth config lookup and session sync
- `LogoutSubscriber` uses `getEffectiveLogoutRoute()` for per-customer Keycloak config

### Fixed
- Creating a tag/topic directly while splitting a statement works again
- Label spacing on the imprint page
- Large file uploads no longer fail when a chunk PATCH response is lost — upload resumes via recovered FILE_ID/HASH headers
- LaTeX PDF exports rendered more reliably (ligature and babel-related gaps)

### Deployment notes
- **Migration**: creates the `account_deletion_tracking` table — run `doctrine:migrations:migrate`
- **New parameters** (with defaults): `account_deletion.first_warning_days` (~ — feature disabled), `account_deletion.warning_step_days` (30), `account_deletion.additional_protected_user_ids` ([])
- **Migration**: creates `oauth_tokens` table with FK to `_user` and `_orga` — run `doctrine:migrations:migrate`
- **Required env var**: `OAUTH_SECRET_ENCRYPTION_KEY` — generate with `php -r "echo base64_encode(sodium_crypto_secretbox_keygen());"` and add to `.env.local` on every environment (shared with other encryption features)
- **New parameters** (with defaults): `oauth_keycloak_login_only` (true — safe default, no behaviour change), `oauth_token_timezone` (Europe/Berlin), `oauth_token_fast_path_interval_seconds` (180), `oauth_token_refresh_buffer_minutes` (2)
- To enable full token management for a project, set `oauth_keycloak_login_only: false` in `parameters_default_project.yml`

## v4.37.0 (2026-04-27)

## v4.36.0 (2026-04-24)

### Added
- Tables support draggable column reordering, persisted locally per user
- Administrators can configure a retention period for purging deleted procedures

### Changed
- Unused tags are no longer shown in the filter flyout
- Improved performance of procedure phase resolution on list and export views
- Submitter name, address and priority are hidden in the "portrait with prioritization" export

### Fixed
- Filter flyout could be hidden behind sticky table headers
- Incorrect initial filter state on statements
- Tooltips for hidden table columns were shown incorrectly
- Hover color on checked multiselect checkbox
- Overview map was shown on initial render when it should have been hidden
- Logout button now appears on the IDP error page to terminate the Keycloak session
- Designated end dates were saved with 00:00:00 instead of 23:59:59
- Elasticsearch error when removing a keyword that was in use
- Document exports could fail when CSS contained non-numeric line-height values

## v4.35.0 (2026-04-09)

## v4.34.0 (2026-04-09)

### Added
- Console commands to list and detach organisations from customers

### Fixed
- Various visual and interaction issues in the configurable segment list table
- Organisation ID was not set when manually creating statements for institutions

## v4.33.2 (2026-05-19)

### Fixed
- Per-statement DOCX export failed with an error
- Excel export of statements failed with an error
- Option to create tags directly when splitting a statement was missing

## v4.33.0 (2026-04-02)

### Added
- Introduce password check to forbid re-usage of passwords when trying to change passwords. This adds a new table to the DB, user_password_history
- Make custom fields available in assessment table, original statement list, my releases list, and public statement dialogs
- Improved segment list interface with configurable column layout
- Show blueprint name and organization in platform blueprint warning

### Changed
- Improved performance of procedure statistics endpoint

### Fixed
- Global GIS layers were always saved as enabled regardless of the selected setting
- "Split now" button in statement details only assigned the statement without redirecting to the split view
- Pagination in assessment table required double click to navigate
- Public paragraph list could fail when an element was missing
- Statement votes were not immediately visible after voting
- Procedure exports could fail in certain cases

## v4.32.0 (2026-03-25)
### Added
- Export original statements as ZIP file including attachments for archiving
- Display custom fields in assessment table, original statement list, and public participation dialog
- Support for users belonging to multiple organizations with organization switcher
- Warning when saving processing steps without any step marked as "completed"
- Segment list filters for assignee and step now use OR logic within the same category
- Hints for map territory features
- Protocol entries for automatic phase switch
- Rate limiting for new statements restricted to anonymous users only
- Option for addons to customize export column definitions
- Allow editing organization names in user profile
- Clear browser data on logout for improved session security

### Changed
- Renamed "Bearbeiten" to "Details" in segment list context menu and reordered menu options
- Updated pager styling
- Protocol export uses flow text instead of table layout
- Redesigned attachment entries in original statement list

### Fixed
- Redirect to split-view after claiming statement and correct unclaim behavior to prevent false assignee confirmation dialog
- Date pickers overlapping and breaking layout in procedure creation
- Statement attachments missing from procedure zip export for ToeB
- Overlapping icons in searchbar
- Support contact creation failing
- Draft statement polygon data being truncated
- Statement data being overwritten when saving additional submitters
- Publication field incorrectly shown in citizen PDF when disabled
- Flyout trigger column not staying visible when scrolling horizontally
- Organization type permission check preventing correct access
- Pagination errors when navigating statement lists
- Elasticsearch search queries returning malformed results
- Statement voting not working on MySQL 8+

## v4.31.0 (2026-02-25)
### Changed
- bump demosplan-addon version from v0.65 to v0.67

### Added
- Add custom fields to statement modal in public detail and draft list, also display custom fields in new public participation dialog

## v4.30.3 (2026-03-03)
## v4.30.2 (2026-02-24)

## v4.30.0 (2026-02-12)
### Added
- Introduce new parameters to control the parameter name used/passed within the route
  core_procedure_slug generated redirect - in addition to the existing params for the route names
- Add edit functionality for custom fields of type multiSelect with a condition that the procedure has no statements yet.
- Add drag button to GetFeatureInfo slidebar (adjust and reuse DpUnfoldToolbarControl)

### Changed
- Extract GetFeatureInfo logic for visible WMS layers out of Map.vue and into WmsGetFeatureInfo component

## v4.29.4 (2026-03-24)

### Fixed
- Custom fields column causing errors in segments list for users without segment access permission

### Added
- Explicit identity provider type configuration for SSO connections

## v4.29.3 (2026-03-18)

### Fixed
- Requests with numeric query parameter keys being incorrectly rejected as security violations
- User lookup by email or login now works case-insensitively across all authentication flows
- SSO login redirect URL missing from dynamic OAuth client configuration

## v4.29.2 (2026-03-13)

### Added
- Per-customer SSO login configuration

### Fixed
- Additional submitters added to a statement were lost after page reload
- Flyout menu ("...") in sections view not visible with wide columns
- Error when finishing segment assignment ("Aufteilen abschließen") for certain tag configurations
- Newly created procedures not appearing in procedure list
- Boilerplate texts disappearing when individual boilerplates were removed from a category
- Data input organization dropdown showing organizations from other customers
- Organizations not receiving correct access rights after approval

## v4.29.0 (2026-02-06)

## v4.28.1 (2026-02-04)

## v4.28.0 (2026-01-28)
### Added
- Enable GetFeatureInfo requests for visible WMS layers in the map
- Add `FileService::saveBinaryFileContent()` method to save binary file content directly without manual temporary file handling
    - Accepts filename, binary content, and optional filename prefix
    - Automatically handles temporary file creation and cleanup using Symfony Filesystem (`dumpFile()` and `deleteLocalFile()`)
    - Supports virus checking and procedure/user association
    - Useful for saving already-decoded base64 content from external sources
    - Validates filename is not empty
    - Sanitizes filename using existing `sanitizeFileName()` method
- Add `FileWriteException` for dedicated file write error handling

### Changed
- Submit basic settings form automatically through the warning modal if user clicks on 'activate' (cleans up redundant code needed for scrolling the interface section into focus)
- bump demosplan-addon version from v0.64 to v0.65
- Update `FileService::saveTemporaryLocalFile()` documentation to clarify it uses configured storage backend (S3, local, or other adapters based on FILES_SOURCE environment variable)

### Fixed
- Check correct interface-checkbox state: 'checked' instead of 'disabled' (check whether interface has been activated, not whether procedure has been transmitted)

## v4.27.0 (2026-01-16)

### Added
- Add support for Abwägungsvorschlag (vote advice) dropdown functionality for statements, including display in PDF and DOCX exports.
- StatementExportModal: Adds a tags filter to the export modal, allowing statements to be filtered by tags during export

- Add permission check for agency email fields
- Move Maillane-specific database migrations to demosplan-addon-maillane
    - Remove maillane_connection and maillane_allowed_sender_email_address table creation from Version20200106150455
    - Remove maillane_connection_id field and index from _procedure table in Version20200106150455
    - Delete Version20220928083055 (procedure_id restructuring) - moved to addon
    - Maillane table management is now handled entirely by the addon migrations
- Add extra Info-WorkSheet to xksx exports by TagFilter
  Add docx Title to "Teilexport ..." if a TagFilter was applied
- Add tag-based filtering for segments of Statement exports (DOCX, XLSX, ZIP)
  that filters segments within statements
  by tag ID, tag title, tag topic ID, or tag topic title.
  Statements without matching segments are excluded from export.
  No applied tag-filter will still export all statements unchanged

- Add similar submitters to the Submitter List
- Add segment text to the boilerplate modal, if the segment and its text is available
- Attribute isPrivatePerson is used during keycloak login to recognize a private person. As a fallback Groups may still be used.
- Add a back to segments list button to the segment edit and recommendation dialog, that keeps former set filters for segments list
- Fix missing form fields in procedure basic settings
- Add anonymous voters column to statement XLSX export

## v4.26.1 (2026-04-30)
## v4.26.0 (2025-11-07)
## v4.25.0 (2025-11-06)

## v4.24.1 (2025-12-24)

### Features
- Add warning modal in procedure settings on form-submit when public participation phase is set and interface is not activated
- Attribute isPrivatePerson is used during keycloak login to recognize a private person. As a fallback Groups may still be used.

### Further changes
- Add separate view permission for procedure pictogram (`field_procedure_pictogram_view`)
- Move addon interface fields to public participation phase section in procedure settings
- Rename addon hook from `addon.additional.field` to `interface.fields.to.transmit`
- Make pictogram fields optional in procedure settings

## v4.24.0 (2025-11-06)
- Detect Company Department from OzgKeycloak token and assign it to user

## v4.22.1 (2025-10-30)
- Fix Textbaustein checkbox disappearing bug by removing cascade delete from BoilerplateCategory relations
- Detect Company Department from OzgKeycloak token and assign it to user

## v4.23.0 (2025-10-22)
## v4.22.0 (2025-10-22)
## v4.21.0 (2025-10-22)
## v4.20.0 (2025-10-09)
## v4.18.1 (2025-10-16)
## v4.18.0 (2025-10-13)

## v4.16.5 (2026-06-26)
### Fixed
- Sorting the assessment table by submitter no longer produces an empty table.
- The authored date of a statement can no longer be set after its submission date when creating or editing a statement.
- ODT exports of the assessment table now include table-cell borders.
- Procedure archive exports now handle non-ASCII characters in file names correctly.

## v4.16.3 (2026-02-05)

## v4.16.1 (2025-10-16)
- Fix addon asset build during docker build

## v4.16.0 (2025-09-30)
- Allow project specific CSS
- allow sessions to be stored in redis

- Add checkbox in procedure settings to expand procedure description in public view on page load
- Use external Geocoder API as service for address auto-suggestions

- Turn projects into yarn workspaces

### Features
- Add possibility to delete custom fields and their options

## v4.15.6 (2026-06-26)
- Reject an authored date later than the submission date when editing or manually changing a statement
- Sorting the assessment table by submitter no longer hides all statements
- Assessment table exports in ODT/LibreOffice format now include visible table-cell borders

## v4.15.4 (2026-03-06)
- Fix statement vote on mysql8+, immediately show vote
- Rate limit new statements only for anonymous users
- Set TUS resumable upload cache TTL to a week by default

## v4.15.3 (2025-12-02)

## v4.15.2 (2025-10-24)
- fix zip download for older uploads

## v4.15.0 (2025-09-15)

## v4.14.4 (2026-06-26)
- Statements no longer accept an authoring date later than the submission date
- Sorting the assessment table by submitter no longer hides all statements
- LibreOffice/ODT exports of the assessment table now include table-cell borders
- Editing the process step, authoring date and submission date is now restricted to manually recorded statements
- Rate limiting for new statements now applies only to anonymous users

## v4.14.3 (2026-02-06)
## v4.14.2 (2025-12-02)
## v4.14.0 (2025-09-15)
- Add html paragraph import from odt files

## v4.12.0 (2025-09-10)
- Add ODT export functionality for assessment tables
- Add checkbox in procedure settings to expand procedure description in public view on page load
- Use external Geocoder API as service for address auto-suggestions
- Update demosplan-addon from v0.59 to v0.60

## v4.11.0 (2025-08-27)
- Allow to edit custom field type singleSelect
- Mark outdated map layers in the map settings

## v4.10.1 (2025-08-13)
- Display Keycloak logout countdown warning in the header and logout automatically

## v4.10.0 (2025-07-30)

## v4.9.1 (2025-08-07)
- Fix time based procedure phase switch

## v4.9.0 (2025-07-30)
- Allow filtering of institution tags in AdminstrationMemberList / refactor twig
- Add configurable feedback control for public participation statements
- Migrate to Tailwind CSS v4

## v4.7.0 (2025-07-18)

## v4.6.5 (2026-06-26)

### Fixed
- When creating or editing a statement, the authoring date can no longer be set later than the submission date
- The assessment table no longer appears empty when sorting by submitter

## v4.6.4 (2026-05-08)

### Fixed
- Changing a single FAQ entry from blocked to released directly in the FAQ list now works
- In the assessment table, fields such as procedure phase, authoring date and submission date can no longer be edited on online-submitted statements; they remain editable only for manually recorded statements
- The cookie banner is now styled correctly on the start page for logged-in users
- The project's primary color is used again on the affected buttons and elements, and the procedure search field is restored to its proper width
- Pagination in the assessment table now responds on the first click, the entries-per-page dropdown works again, and the selected page is retained when changing the page size

## v4.6.3 (2026-02-18)
- Allow to configure procedures to accept or not anonymous statements
- Export Original Statements as docx in the Statement List
- Allow filtering of institution tags in DpAddOrganizationList
- Allow filtering of institution tags in AdminstrationMemberList / refactor twig

## v4.6.0 (2025-07-18)
- Allow to configure procedures to accept or not anonymous statements
- Allow filtering of institution tags in AdminstrationMemberList / refactor twig
- Add configurable feedback control for public participation statements

## v4.5.0 (2025-06-25)
- Export Original Statements as docx in the Statement List
- Allow filtering of institution tags in DpAddOrganizationList

## v4.4.0 (2025-06-13)

## v4.3.8 (2026-03-13)
- fix DS-505: prevent StatementMeta children from overwriting unrelated statement data on save
- fix DPLAN-17389: make column with flyout trigger sticky

## v4.3.7 (2026-02-17)

## v4.3.5 (2025-11-24)

## 4.3.4 (2025-11-14)
- implement option to import additional submitters via statement ID in statement imports via xlsx
- adjust example statement import xlsx files

## v4.3.3 (2025-11-04)
- smart pagination for segment navigation

## v4.3.1-ewm (2025-09-25)
- allow sessions to be stored in redis

## v4.3.0 (2025-06-13)
- Add Versioning of custom fields of segments
- Update Elasticsearch to version 8
- Export Original Statements as csv in the Statement List

## v4.2.0 (2025-05-22)
## v4.1.0 (2025-05-21)
## v4.0.0 (2025-05-21)
- Update to symfony 6.4

## v3.3.0 (2025-05-13)
- restore deleted logger entry

## v3.2.0 (2025-05-13)
- Enable Custom Field feature on segments: Allow users to add/edit custom fields to their segments     based on the custom fields defined in the procedure
- Add Custom Field feature: Allow users to add custom fields to their procedures

## v3.0.0 (2025-04-09)
- create deletion report entry when procedure is deleted
- Migrate to Vue 3
- Implement VirusCheckSocket to directly check files for viruses via remote sockets
- Enhance security by sanitizing HTTP headers to prevent injection attacks

## v2.27.1 (2025-04-09)
- Fix zip import encoding and recursion

## v2.27.0 (2025-03-12)
- Enable to send Statement final notice using RpcRequest and Vue.js
- Add the possibility to export synopsis without personal data.

## v2.26.5 (2025-03-28)
- new parameter proxy_no_proxy to allow to exclude local services from the proxy

## v2.26.4 (2025-03-26)
- new parameter cafile to set the path to the CA file for the symfony http client

## v2.26.3 (2025-03-24)
- Use less strict samesite cookie policy for session cookies to allow login via keycloak

## v2.26.2 (2025-03-14)
- Create report entries on create, update, deletion of an element, paragraph , singleDocument, mapDrawing or mapDrawing-explanation

## v2.26.0 (2025-02-25)

### Features
- Extend safelist for purge css to include all plyr classes
- Allow flag on external links to indicate this URL should only be shown for user(roles) with a specific permission
- Institution tag management: Add search field and filters to institution list
- Procedure basic settings: Move procedure location up under the "internal" section
- TagsListEditForm: add a confirmation message before deleting the Tag or Topic

### Further changes
- Segments list: Use DpSearchField for custom search
- DpInlineNotification: Set margin from outside the component (instead of inside)
- Rework Tags-Lists: Now works with APi2.0 and is extendable by addons.
- Enable the DELETE method for the AdministratableUser resource type
- TagsList: trigger an update request only when the title is modified
- DpCreateTag: Ensure the new tag retains its relationship to the Topic after creation


## 2.20.0

### Features
- Admin institution list: Institutions can now be tagged filtered by categories

### Fixes
- Several bug fixes

### Further changes
- Addons can now be installed automatically, when listed in the `addons.yml` file
- Several major dependencies have been updated
