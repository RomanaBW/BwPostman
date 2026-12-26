# Acceptance test inventory (BwPostman)

Durable, factual inventory of the Codeception acceptance suite, its helpers and
page objects, and the pipeline stage mapping. No credentials, no secrets.
Sources: `tests/acceptance/**`, `tests/_support/**`, `JenkinsfileContainer`,
`build/playbooks/vars/tests.yml`. Last updated: 2026-12-26.

## 1. Suite folders and Cest classes (`tests/acceptance/`)

| Suite folder | Cest classes |
|---|---|
| `Backend/` | `TestDeinstallationCest`, `TestInstallationCest`, `TestMaintenanceCest`, `TestMaintenanceRestoreCest`, `TestOptionsCest`, `TestPlaygroundCest`, `TestUpdateCest` |
| `Backend/Access/` | `TestAccessCest`, `TestInstallUsersCest` |
| `Backend/Additional/` | `InstallRequiredCest`, `InstallVirtuemartCest` |
| `Backend/Details/` | `TestCampaignsDetailsCest`, `TestMailinglistsDetailsCest`, `TestNewslettersDetailsCest`, `TestSubscribersDetailsCest`, `TestTemplatesDetailsCest` |
| `Backend/Lists/` | `TestCampaignsListsCest`, `TestMailinglistsListsCest`, `TestNewslettersListsCest`, `TestSubscribersListsCest`, `TestTemplatesListsCest` |
| `Buyer2Subscriber/` | `Buyer2SubscriberCest`, `Buyer2SubscriberInstallCest` |
| `FooterUsedMailinglists/` | `FooterUsedMailinglistsCest` |
| `Frontend/` | `EditControllerSecurityCest`, `NewsletterViewSecurityCest`, `SubscribeComponentCest` |
| `Mixed/` | `MenuEntriesCest` |
| `ModuleOverview/` | `ModuleOverviewCest` |
| `Module_Register/` | `SubscribeModuleCest` |
| `TimeControl/` | `TimeControlCest` |
| `User2Subscriber/` | `User2SubscriberCest` |
| `UserAccount/` | `UserAccountCest` |

## 2. Helper classes (`tests/_support/Helper/`)

| Helper | Purpose | Public methods |
|---|---|---|
| `Acceptance` (41 methods) | Backend list/toolbar/pagination helpers, DB convenience wrappers for the acceptance tester | `changeBrowser`, `pressEscapeKey`, `elementExists`, `GetTableRows`, `GetListLength`, `GetListData`, `getQueryNumberOfSubscribers`, `getQueryNumberOfNewsletters`, `getQueryNumberOfMailinglists`, `getActivationCode`, `getJoomlaActivationCode`, `getEditlinkCode`, `loopFilterList`, `filterByStatus`, `publishByIcon`, `publishByToolbar`, `checkPagination`, `checkListlimit`, `filterByAccess`, `searchLoop`, `HelperArcDelItems`, `HelperArchiveItems`, `HelperDeleteItems`, `HelperRestoreItems`, `switchToArchive`, `switchToSection`, `getManifestOptions`, `getBwPostmanVersion`, `setManifestOption`, `updateInDatabase`, `resetAutoIncrement`, `truncateSession`, `getExtensionEnabledState`, `setComponentIdInMenu`, `getGroupIdByName`, `getRuleNamesByComponentAsset`, `setExtensionStatus`, `deleteRecordFromDatabase`, `insertRecordToTable`, `selectRegistrationPage`, `getJoomlaMainVersion` |
| `DbHelper` (15 static methods) | Raw database access with explicit credentials for functional/CLI-side checks | `grabFromDatabaseWithLimit`, `fetchActivationCode`, `fetchJoomlaActivationCode`, `fetchEditLink`, `grabManifestOptionsFromDatabase`, `grabManifestVersionFromDatabase`, `setManifestOptionsInDatabase`, `updateTable`, `resetAutoIncrement`, `truncateSession`, `getExtensionIdFromDatabase`, `getExtensionEnabledStateFromDatabase`, `getTableNames`, `getGroupIdByName`, `getRuleNamesByComponentAsset` |
| `MailCatcher` (18 methods) | Assertions on mails caught by the test mail catcher | `resetEmails`, `seeInLastEmail`, `seeInLastEmailSubject`, `dontSeeInLastEmailSubject`, `dontSeeInLastEmail`, `seeInLastEmailTo`, `dontSeeInLastEmailTo`, `seeInLastEmailSubjectTo`, `dontSeeInLastEmailSubjectTo`, `lastMessage`, `lastMessageFrom`, `grabMatchesFromLastEmail`, `grabFromLastEmail`, `grabMatchesFromLastEmailTo`, `grabFromLastEmailTo`, `grabUrlsFromLastEmail`, `seeEmailCount`, `_initialize` |
| `Functional` | Empty Codeception module stub for the functional suite | (none) |
| `Unit` | Empty Codeception module stub for the unit suite | (none) |

## 3. Page classes (`tests/_support/Page/`)

Page objects hold selectors/URLs as static properties and drive the browser
through static methods. Methods listed are the public drivers; the classes are
mostly property bags otherwise.

| Page class | Purpose | Public methods |
|---|---|---|
| `AccessPage` | Test users and access-level fixtures (`$all_users`) for permission tests | (properties only) |
| `Buyer2SubscriberPage` | Page object for the Buyer2Subscriber (shop-to-subscriber) plugin tests | (properties only) |
| `CampaignEditPage` | Create/fill a campaign in the backend edit view | `CreateCampaignWithoutCleanup`, `fillFormSimple` |
| `CampaignManagerPage` | Campaign list view selectors | (properties only) |
| `FooterUsedMailinglistsPage` | FooterUsedMailinglists plugin views | `selectPluginPage`, `filterForPlugin` |
| `Generals` | Generally needed properties/methods: DB prefix, URLs, component options | `route`, `getInstallFileName`, `presetComponentOptions`, `setComponentOptions`, `dontSeeAnyWarning` |
| `InstallationPage` | Installation/uninstallation flows | `installation`, `unInstallation` |
| `InstallUsersPage` | Installation of the test users | (properties only) |
| `Login` | Backend login/logout driver | `__construct`, `logIntoBackend`, `logoutFromBackend` |
| `MailinglistEditPage` | Create/fill a mailing list | `fillFormSimple`, `CreateMailinglistWithoutCleanup` |
| `MailinglistManagerPage` | Mailing list manager view selectors | (properties only) |
| `MaintenancePage` | Backup/restore UI | `restoreTables` |
| `MainviewPage` | Backend main view (dashboard) | `__construct` |
| `MenuEntriesManagerPage` | Menu entries of BwPostman in the site menu manager | (properties only) |
| `ModuleOverviewPage` | Module overview page (module position/assignment) | `presetModuleOptions`, `placeholder` |
| `NewsletterEditPage` | Newsletter edit view: create, fill, send | `CopyNewsletter`, `checkSuccess`, `fillFormSimple`, `selectAttachment`, `selectRecipients`, `fillPublishedDate`, `CreateNewsletterWithoutCleanup`, `SendNewsletterToRealRecipients`, `checkStatusOfSentNewsletter`, `SendNewsletterOptionsCheck`, `addCustomField`, `addContentWithCustomField` |
| `NewsletterManagerPage` | Newsletter manager (list) view selectors | (properties only) |
| `OptionsPage` | Component options view | `saveDefaults` |
| `RegistrationModulePage` | Registration module settings | `presetModuleOptions`, `placeholder` |
| `SubscriberEditPage` | Subscriber edit view | `CreateSubscriberWithoutCleanup`, `fillFormSimple`, `prepareDeleteArray` |
| `SubscriberManagerPage` | Subscriber manager (list) view | `gotoSubscribersListTab`, `filterForSubscriber` |
| `SubscriberviewPage` | Front-end subscriber view: subscribe/unsubscribe, front-end login | `subscribeByComponent`, `activate`, `unsubscribe`, `loginToFrontend`, `logoutFromFrontend` |
| `TemplateEditPage` | Template edit view | `getFileContent`, `CreateTemplateWithoutCleanup`, `fillFormSimpleText`, `fillRequired`, `selectThumbnail`, `fillTextContent` |
| `TemplateManagerPage` | Template manager (list) view | `SetDefaultTemplates` |
| `TimeControlPage` | TimeControl plugin views | (properties only) |
| `User2SubscriberPage` | User2Subscriber (registration-to-subscriber) plugin views | `selectPluginPage`, `filterForPlugin`, `checkSelectedMailinglists` |
| `UserAccountPage` | Front-end user account views | (properties only) |

## 4. Who sends newsletters / fills `sendmailcontent` with mode 1

- **GUI path in tests:** `NewsletterEditPage::SendNewsletterToRealRecipients()`
  (and `SendNewsletterOptionsCheck()`), used by `Backend/Access/TestAccessCest`,
  `Backend/Details/TestNewslettersDetailsCest`, `Backend/Lists/TestNewslettersListsCest`
  and `Backend/TestOptionsCest`. `NewsletterEditPage::fillFormSimple()` fills the
  newsletter edit form; `CreateNewsletterWithoutCleanup()` creates a record.
- **Production code that fills `bwpostman_sendmailcontent`:**
  `Administrator\...\Model\NewsletterModel::addSendMailContent(int $nl_id)`
  (`src/administrator/components/com_bwpostman/src/Model/NewsletterModel.php`,
  line 1639) writes two rows, `mode = 0` (text, body = `text_version`) and
  `mode = 1` (HTML, body = `html_version`).
- **Direct DB seeding with mode 1:** only
  `Frontend/NewsletterViewSecurityCest::seedNewsletter()` seeds
  `bwpostman_sendmailcontent` directly with `mode = 1` (the front-end raw
  preview `SendmailcontentTable::getContent()` reads `body` where
  `nl_id = <id> AND mode = 1`). The sibling `Frontend/EditControllerSecurityCest`
  uses the same direct-seeding pattern for subscriber records.

## 5. Pipeline acceptance stages (`JenkinsfileContainer` + `build/playbooks/vars/tests.yml`)

The `JenkinsfileContainer` template runs four acceptance stages per Joomla
version, each with its own tester container and `test_suite` variable:

| Jenkins stage | `test_suite` | Suite set (from `tests.yml` `test_suites`) | Cest files (via `test_file` mapping) |
|---|---|---|---|
| A-C-1: Lists NLS, TPLS, SUBS | `accept1` | `listsNewsletters`, `listsTemplates`, `listsSubscribers` | `Backend/Lists/TestNewslettersListsCest`, `Backend/Lists/TestTemplatesListsCest`, `Backend/Lists/TestSubscribersListsCest` |
| A-C-2: Details NL, SUB | `accept2` | `detailsNewsletters`, `detailsSubscribers` | `Backend/Details/TestNewslettersDetailsCest`, `Backend/Details/TestSubscribersDetailsCest` |
| A-C-3: Details TPL, CAM, ML, Lists CAMS, MLS, Maintenance + Frontend | `accept3` | `detailsTemplates`, `detailsCampaigns`, `detailsMailinglists`, `listsCampaigns`, `listsMailinglists`, `maintenance`, `frontend` | the `Backend/Details` + `Backend/Lists` Cests above, `Backend/TestMaintenanceCest`, and the whole `Frontend/` folder (incl. `NewsletterViewSecurityCest`) |
| A-C-4: Mod Reg, Mod Over, UA, FUM, U2S | `accept4` | `ModReg`, `ModOverview`, `useraccount`, `footerusedmailinglists`, `user2subscriber` | `Module_Register/SubscribeModuleCest`, `ModuleOverview/ModuleOverviewCest`, `UserAccount/UserAccountCest`, `FooterUsedMailinglists/FooterUsedMailinglistsCest`, `User2Subscriber/User2SubscriberCest` |

The `frontend` suite maps to the whole `tests/acceptance/Frontend/` folder, so
`NewsletterViewSecurityCest` runs in acceptance stage **A-C-3 (`accept3`)**.
Permissions stages P-C-1..P-C-4 use `rights1..rights4` (single methods of
`Backend/Access/TestAccessCest` plus `frontend` in `accept5`/`rights` sets).
