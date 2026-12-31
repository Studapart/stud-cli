# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [5.3.0] - 2026-12-31

### Changed

- **Clean, verbosity-aware CLI error messages (SCI-244):** Uncaught runtime exceptions and subprocess timeouts (including PHAR start timeouts during `stud update`) now render clean user-facing errors instead of raw stack traces, with progressive redacted diagnostics at `-v`/`-vv`/`-vvv` and structured JSON errors in `--agent` mode. Failed update checks always clean up temporary download files.

- **Single source of truth for minimum PHP version (SCI-245):** `composer.json` (`require.php`) is now the single authoritative minimum PHP version. `scripts/check-php-floor.php` parses it directly, `composer dump-config` emits `php_minimum` into `src/config/app.php` (`APP_PHP_MINIMUM`), `scripts/download-portable-runtime` uses a named `RUNTIME_PHP_VERSION` pin, and `PhpFloorConsistencyTest` verifies consistency across `config.platform.php`, `setup-stud.sh`, the portable runtime pin, and canonical documentation. Internal/dev-facing only.

### Fixed

- **`items:start` on an already-checked-out branch (SCI-246):** Local branch discovery now uses `git branch --list --format=%(refname:short)` so active (`* `) and linked-worktree (`+ `) markers are never passed to `git switch`.

## [5.2.0] - 2026-12-30

### Breaking

- **PHP 8.5.13 or newer (SCI-243):** The minimum PHP is 8.5.13 instead of 8.5.12. If you installed the PHAR, upgrade PHP before you run `stud update`, because the new PHAR does not start on 8.5.12 and stud-cli 5.1.1 installs it before it shows this message. If `stud` no longer starts, upgrade PHP, or go back from an update of 5.1.1 with `ln -sfn ~/.local/share/stud-portable/phar/5.1.1-stud.phar ~/.local/bin/stud`. For older versions, see <https://github.com/Studapart/stud-cli/blob/develop/documentation/setup/phar.md#updating>. Portable installs include PHP 8.5.13 and need no action.

### Security

- **Dependency and PHP patches (SCI-243):** Locked dependencies move to patched releases, which clears the 75 advisories `composer audit` reported, including those in `league/commonmark` and `league/html-to-markdown`. Symfony is 8.1.15. `composer.json` keeps every Symfony component below 8.2, because Castor 1.9.1 fails to start with `symfony/tui` 8.2. Pull-request CI runs `composer audit --locked` and posts a PR comment when advisories are found instead of failing the job, so reviewers can decide whether to merge. The stud PHAR now holds only the locked dependencies. It no longer includes the Castor release PHAR, whose older embedded Symfony crashed tracker calls when mixed with the patched copy, and `scripts/build-phar` no longer downloads it or reads `CASTOR_PHAR`. Command output, options, and agent JSON are unchanged.

### Changed

- **PHAR update check (SCI-243):** `stud update` starts the downloaded PHAR before it installs it. If the PHAR does not start, for example because it needs a newer PHP, the update stops and keeps the current version. Updates started from this version onward have the check.

- **Packaging checks (SCI-243):** Pull requests build the PHAR and smoke-test it. `scripts/smoke-portable` also makes a tracker call to a closed local port, which needs no credentials. A weekly workflow audits the locked dependencies on `develop`. Internal/dev-facing only.

- **PR analytics workflow uses Node.js 26 (SCI-241):** `.github/workflows/pr-analytics.yml` installs the Node.js 26 line on `actions/setup-node@v6` and logs `node --version` before installing `googleapis@173.0.0` and syncing Google Sheets. Other workflows stay unchanged.

## [5.1.1] - 2026-11-19

### Fixed

- **Release workflow uses a supported macOS runner:** The `darwin-arm64` portable build runs on `macos-15`. GitHub retired the `macos-14` image on 2026-11-02, so a job that still requested it failed before it started.

## [5.1.0] - 2026-11-19

- **Update switches to the new version before removing the old one (SCI-239):** `stud update` installs the new version as its own file, then switches `~/.local/bin/stud` to it, for both PHAR and portable installs. The running copy is never deleted or overwritten. Agreeing to remove older versions only records a consent marker under `~/.local/share/stud-portable/`, and a later `stud` command that runs the new version removes the older copies, warns on failure, and retries on the next run. Declined and quiet updates record nothing. A PHAR running outside `~/.local/bin/stud` is still replaced in place, unless `~/.local/bin/stud` links to it; then the update stops and `setup-stud.sh --phar --force` fixes it. The detached removal shell is gone, and `setup-stud.sh --phar` now installs the versioned layout. Re-running `setup-stud.sh --phar` over a plain PHAR at `~/.local/bin/stud` that is not on `PATH` or cannot report its version now needs `--force`, as the portable installer already does. The new behaviour applies from the update after this release is installed, because the update that installs it still runs the previous updater.

- **Start and sync use the remote default branch:** `stud start` and `stud sync` base new work and rebases on `origin/<base>` (for this repository, `origin/develop`). A local `develop` that is ahead of the remote is not used. If `git fetch origin` fails, sync stops, and start stops when it would create a branch or check out a remote-only branch. A start that only switches to an existing local branch warns and still switches. No new command option.

- **Read-only lookups cannot change remote work items (SCI-240):** Show, list, search, status, download, filter and project listing, config validation, pull-request comment listing, branch-cleanup planning, and wiki show depend on read-only tracker, git-host, and wiki ports, so they cannot create, update, comment, or upload through them. The full ports extend those read ports, and creating a work item from a looked-up tracker is the only path that takes the full tracker port from the lookup. Command output, options, and agent JSON are unchanged. Internal/dev-facing only.

- **Commit message honors the new flag:** `stud commit`, `stud push`, and agent `submit` with `stageAll` follow `isNew` when a message is supplied (CLI `-m` or agent `message`). Without `isNew`, a message on top of an existing logical commit creates a fixup, and the success response notes that the message was not used. With `isNew` true, or when the branch has no logical commit yet, the message creates a new commit. The `--message` help text says the same.

- **Split long and high-complexity methods (SCI-234):** Methods that were still over the cyclomatic, NPath, or length limits take an input DTO or an extracted collaborator (ADR-016), and their `phpmd.baseline.xml` and `crap.baseline.txt` rows are removed or lowered. The `castor.php` file-level baseline rows stay until every function there is within its limit. Filter list, filter show, and project list receive the provider fan-out from the composition root, and update verification compares the release digest itself. A failed binary replace reports an error instead of success, including a mode change that does not stick and a backup that cannot be restored. A filter show with no matches reports a provider resolution or fetch failure, and further fetch failures stay on that error. On the CLI that failure is the command error, and the empty-results note stays on a successful empty filter. A fetch failure keeps a provider resolution warning beside it, and agent JSON renders the extra failure text. Each release download writes its own temporary file. Successful command output, options, and agent JSON are unchanged. Internal/dev-facing only.

- **One tracker decision per flow (SCI-238):** Auto tracker selection uses one shared rule for guards, providers, lists, queries, and the factory. In a dual-auto project, `items:create` without `--provider` takes the tracker from the project lookup (Jira first, then Linear), so a Jira key is created through Jira and a Linear key through Linear. A replacement key typed after "project not found" is looked up in Jira, then in Linear as that typed key, and a Linear match is the team the item is created in. The Linear port chosen from that lookup reads the project's type-label group. The create target must name the tracker the lookup matched, so a Linear team is not mistaken for a Jira key that should be mapped to the configured team. The lookup skips Jira when Jira is not configured, and `items:create` returns its result instead of exiting for missing Jira keys. A Jira or Linear authentication failure stops the lookup and uses the existing missing-credential message. Any other Jira or Linear failure stops the lookup and uses the existing project-not-found message, so `items:create` still returns a command result. A pinned Linear port is recognized as Linear when the fetch-hint wrapper sits in front of it, so create uses Linear field metadata. A Jira lookup error on that pinned Linear run continues to Linear instead of stopping the create. The success line prints that Linear URL when `JIRA_URL` is also set; a Jira create still links to the Jira browse page. Project setup decides its Jira and Linear prompts once, with the same questions and saved settings. A branch rename that opens a pull request records the submit output in the rename's output. Renaming a branch with an open pull request still creates a new pull request. GitHub's "Update a pull request" endpoint does not accept a `head` branch (checked 2026-11-12; GitHub may change this later), so the unused head-update helper and its `pr_update_failed` message are removed.

- **Monthly maintenance (SCI-135):** Retire `AI.md` after moving the rules that still apply, and drop the unused handler translator parameter.

- **Method argument limits (SCI-233):** Methods that took more than four arguments, including `GithubConversationProvider::mapGithubFeedbackComment`, now take an input object or an extracted collaborator, and their `phpmd.baseline.xml` rows are removed. Command output, options, and agent JSON are unchanged. The PHPMD suppression example quotes the rule name, which is the form PHPStan accepts. Internal/dev-facing only.

- **Split oversized classes (SCI-235):** Extract collaborators from the 18 classes that exceeded the 400-line class limit and drop their `phpmd.baseline.xml` rows. Linear team lookups no longer print their verbose fallback messages. Verbosity levels live on the output gate, submit label planning takes the label resolver directly, and `FileSystem` builds its path policy from the one operator it is given.

- **Constructor argument limits (SCI-232):** Services and handlers take at most four constructor arguments. Dependencies that travel together move into input objects or extracted collaborators, and their `phpmd.baseline.xml` rows are removed. Command output, options, and agent JSON are unchanged. Internal/dev-facing only.

## [5.0.1] - 2026-11-05

### Fixed

- **Portable runtime and PHP floor for the 5.x release (SCI-230):** The portable bundles use the published StaticPHP PHP 8.5.12 runtime instead of 8.4.23, which the 5.x PHAR refuses to load. The release checks PHP 8.5.12 or newer before it builds the PHAR and before it packages each portable runtime. CI, the release workflow, and the `stud-cli-setup` action refresh the preinstalled PHP 8.5 patch.

## [5.0.0] - 2026-11-05

### Breaking

- **stud-cli 5.x (SCI-229):** This `develop` line will ship as 5.x and requires PHP 8.5 (8.5.12 or newer). PHP 8.4 stays on stud-cli 4.x. PHP 8.6 will be stud-cli 6.x. CI runs on PHP 8.5 and posts one coverage comment. The installer no longer installs a distro PHP package or the Ondřej PPA. Debian and Ubuntu users are pointed at <https://packages.sury.org/php/>. The bundled portable runtime remains PHP 8.4.23.

### Added

- **Complexity gates (SCI-229):** PHPMD fails cyclomatic complexity above 10, NPath above 200, method length above 40, class length above 400, more than 4 arguments, and more than 10 properties. `phpmd.baseline.xml` records violations that already existed. CRAP above 10 fails from the Clover report of the same PHPUnit run. `crap.baseline.txt` records the score of methods that were already above 10, and a higher score fails. CI runs both gates on PHP 8.5.

- **Project issue-tracker credentials (SCI-228):** `.git/stud.config` may set `JIRA_URL`, `JIRA_EMAIL`, `JIRA_API_TOKEN`, and `LINEAR_API_KEY`. A non-empty value replaces that one global field for clients, readiness checks, and `config:validate` pings. A blank value, or a non-string agent value, does not clear or replace the stored field. `config:show -k JIRA_URL` shows the URL in effect. Warnings about credentials missing from the global file still describe that file.

### Fixed

- **Jira create field ids and create-screen fallback (SCI-221):** `items:create` reads Jira createmeta `fieldId` values, so labels stay `labels` instead of `customfield_<index>`. When Jira rejects optional fields on the create screen, stud retries create once without those fields and applies them with `items:update`. The create error keeps the full Jira body so a long field-error list still parses, while the failure text stays within the 500-character technical-detail cap. Auto-filled values that were not user inputs, such as the current-user assignee, are restored on that update or named in `updateWarnings` when the edit screen rejects them. If that retry also fails, the error names the deferred fields. Agent success JSON can include `deferredFields` and `updateWarnings`. Linear create is unchanged.

### Changed

- **Direct libraries (SCI-229):** Castor is 1.9.1 and PHPUnit is 13. php-cs-fixer is 3.95.28. Symfony console, http-client, translation, and yaml are 8.1.11. Command output, options, and agent JSON are unchanged. Composer resolves dependencies as PHP 8.5.12.

- **PHPUnit 13 test doubles (SCI-229):** Shared fixtures are stubs. A test that verifies a call builds its own mock and rebinds the object under test, so `#[AllowMockObjectsWithoutExpectations]` is not used. `with()` always has an `expects()` count, and `expects($this->any())` is gone. PHPUnit now fails on PHPUnit notices, PHPUnit deprecations, and warnings. The CI coverage comment runs PHPUnit with `--colors=never`, because PHPUnit 13 colours the text report even when piped and the summary came out empty. Internal/dev-facing only.

- **Test outcome asserts (SCI-227):** Update-handler tests assert message refs, recorded workflow entries, and the binary on disk. Integration tests assert catalog-rendered agent text, JSON fields, and exact commit subjects. Handler and responder tests keep a prose-assert allowlist. Internal/dev-facing only.

- **Responder and help test outcomes (SCI-226):** Search, item list, item show, and PR comment responder tests, plus help and command-reference tests, assert translation keys and agent JSON fields instead of English prose. Item list verbose output already uses `item.list.jql_query`, so those tests keep that key and also require `currentUser()`. Internal/dev-facing only.

- **Workflow handler test outcomes (SCI-224):** `ItemStartHandlerTest`, `ItemTakeoverHandlerTest`, `BranchRenameHandlerTest`, `CommitHandlerTest`, `PushHandlerTest`, and `SubmitHandlerTest` assert message refs, response fields, and exit codes instead of mock call order. `CommandTestCase::assertWorkflowEntry()` checks a normal-verbosity workflow entry. Internal/dev-facing only.

- **Git repository test split (SCI-225):** `GitRepositoryTest` asserts process output and exceptions. Argv and `mustRun`/`run` mode live in `GitRepositoryWireContractTest`, one case per git invocation. Internal/dev-facing only.

- **Handler error assertions (SCI-223):** ItemCreate, ConfluencePush, ItemDownload, ItemUpdate, and ConfigProjectInit handler tests assert message-ref keys and parameters instead of error-string substrings. ConfigProjectInit already stores a message ref (SCI-222), so those tests keep `assertErrorRef` and now include the two parameter checks that were missing. Internal/dev-facing only.

- **Message refs for leftover English strings (SCI-222):** `config:project-init` errors are message refs with parameters. `stud push` reports commit and force-push outcomes through translation keys when a delegate returns an exit code. PR body building warns with a translation key when HTML conversion needs the PHP XML extension. `stud items:list` verbose output uses the `item.list.jql_query` translation for the JQL line.

- **Unit test assertion patterns (SCI-220):** Shared agent JSON assert helpers on `CommandTestCase`, README fixture for `HelpServiceTest`, and `BranchSwitchHandlerTest` pilot using `MessageRef` outcomes instead of rendered error strings. Internal/dev-facing only.

- **Project-aware config validate (SCI-218):** `stud config:validate` reports global and project readiness rollups and pings GitHub and GitLab separately when both are listed globally. It always probes configured integrations before scoring readiness, so a setup or project-selection failure is reported in the result instead of aborting the command. In a repository with stud project config, exit code follows **project** readiness (global `partial` with project `ok` exits 0). When only one issue tracker is configured globally, an unpinned project uses that tracker, including a Linear-only setup whose project file has `projectKey` and no `linearTeamKey`. A project file that exists but cannot be parsed fails project readiness instead of being treated as absent. Non-blocking tracker notices use translation keys. Agent mode defaults to compact success (`{"success":true}`); use `"compact":false` for full `data` including legacy flat status fields. `config:validate` is completion-only in the agent schema.

## [4.3.0] - 2026-10-12

### Added

- **Optional flatten on delivery commands (SCI-216):** `stud commit`, `stud push`, `stud submit`, and `stud please` accept `--flatten` and agent `"flatten"` (default false). When it is on, fixup commits are squashed only when the working tree is clean and, except for `stud please`, only after that command creates a commit. Rewritten history is published once with the existing safe force-push. Interactive `stud push` asks first. Standalone `stud flatten` reports `rewritten` and still warns that a force-push may be required afterward. A rebase that fails still reports `rewritten: false` and keeps the commit payload. A rejected force-push after flatten returns that error in the command response, with `rewritten` still set, instead of an uncaught git exception. `commit` and `please` agent schemas include `rewritten`. `stud submit --flatten` without a stage-all commit records `rewritten: false` and the skip notice.

## [4.2.1] - 2026-10-05

### Changed

- **Project init label prompts (SCI-209):** When a work-item or pull-request label list is already stored, the question shows that list and no longer suggests `AI-Generated`. Enter leaves the stored list unchanged.

## [4.2.0] - 2026-10-05

### Added

- **Project label defaults (SCI-209):** `.git/stud.config` can store `workItemLabels` and `pullRequestLabels`. Both stay empty until set. `config:project-init` suggests `AI-Generated` and stores it only when entered. `items:create` applies the work-item list when `fields` omits labels. `submit` applies the pull-request list only when opening a new pull request with labels omitted. If that host label list cannot be read, `submit` warns and still opens the pull request without the default. `stud help --agent` reports those values as the matching input defaults.

## [4.1.0] - 2026-09-22

### Changed

- **Safer 4.x follow-on (SCI-208):** git/workflow child processes use argument-array Process construction instead of shell strings. Agent stdin JSON is validated with `json_validate` before decode (invalid JSON still fails clearly). Chatty HttpClient API factories apply 30s idle timeout / 60s max duration; PHAR/portable downloads and attachment transfers use idle timeout only (no total-time cap) so large files are not aborted while bytes still arrive. Packaged PHAR bootstrap and the portable launcher always set `CASTOR_DISABLE_AGENT_DETECTION=1`; `--agent` remains the only stud JSON agent switch. See [packaging and Castor agent detection](documentation/development/packaging-and-castor-agent-detection.md).

## [4.0.0] - 2026-09-22

### Breaking

- **stud-cli 4.x foundation (SCI-195):** minimum PHP is **8.4.1**. Direct Symfony components are **^8.1**, Castor is **1.8.1**, and `composer.json` version is **4.0.0**. PHAR/portable builds, CI, `setup-stud.sh`, and the `stud-cli-setup` composite action target PHP 8.4 / StaticPHP 8.4.23. After 4.x GA, 3.x is unmaintained — see [migrating 3.x → 4.x](documentation/setup/migrating-3x-to-4x.md). PHP **8.5** is supported as a runtime (Castor/Symfony allow ≥8.4) but is **not** the minimum; portable StaticPHP builds remain on **8.4.x**. `castor.php` defines `CASTOR_USE_CHDIR` as **`false`** (silence Castor 1.8 deprecation while preserving pre-1.8 cwd / `getcwd()` path behavior).

### Added

- **4.x foundation spike (SCI-195):** contributor docs and TECH_SPEC record a **GO (phased)** plan for stud-cli 4.x (PHP ≥ 8.4.1, Symfony 8.1.x, Castor 1.6.1).

### Changed

- **adf-tools consume (SCI-195 / SCI-207):** require `studapart/adf-tools` `^1.2.2` from the public GitHub VCS repository (`https://github.com/Studapart/adf-tools.git`) until the package is on Packagist. `DH\Adf` API is unchanged.

- **PR analytics daily schedule (SCI-204):** `.github/workflows/pr-analytics.yml` runs once a day in the early morning Europe/Paris for the previous Paris calendar day with `develop` base and append mode. Manual `workflow_dispatch` remains; append now defaults to `true`.

### Fixed

- **PHAR build Castor download (SCI-195):** `scripts/build-phar` fetches the Castor host PHAR from the GitHub release asset URL and passes `--castor-phar` to `repack`, so local builds no longer hit unauthenticated GitHub API rate limits (HTTP 403). `CASTOR_PHAR` overrides the download; release CI exports `GITHUB_TOKEN` for any residual Castor API calls.
- **PR analytics sheet accuracy (SCI-206):** daily and manual syncs treat date inputs as Europe/Paris calendar days, upsert existing PR rows (including later merges), replace Reviews / PRs Labels for re-synced PRs instead of duplicating them, and paginate GitHub review lists. Re-running a period remediates that period’s sheet data. Append writes the merged block first, then clears leftover cells below it so a failed write cannot empty historical rows; when the block fills the sheet grid exactly, the leftover clear is a no-op instead of a `exceeds grid limits` failure. Reviews replace uses only PRs whose review fetch completed (zero-review success still clears stale rows; a skipped fetch leaves existing Reviews rows). Closed-PR pagination stops only after a full `updated` page is older than the window, so a non-monotonic `updated_at` cannot skip later merges.
- **Scheduled PR analytics no-op (SCI-205):** the daily run no longer skips the Google Sheets sync when it starts outside Paris hour 04 (late cron tick or CET). The exact-hour gate and its step guards are gone, and a single daily UTC cron still guarantees at most one scheduled append per day.

## [3.22.1] - 2026-07-28

### Added

- **Submit agent `pullNumber` (SCI-203):** successful `stud submit` / `stud su --agent` includes `data.pullNumber` for the created or updated PR in both compact and full agent JSON. Failures and successes without a known PR omit the field.

## [3.22.0] - 2026-07-28

### Fixed

- **Init wizard non-interactive stdin (SCI-202):** `stud init` refuses to run when stdin is not a terminal (unless `--agent`), instead of consuming piped shell text as answers. Required prompts stop after a bounded number of failed attempts instead of looping forever.
- **Portable update cleanup crash (SCI-201):** accepting “Remove older portable versions now?” no longer deletes the running portable bundle mid-command. Non-running older versions are removed immediately; the version that ran the update is removed after the process exits. Cleanup failures surface as warnings without failing the update.

## [3.21.1] - 2026-07-28

## [3.21.0] - 2026-07-28

### Fixed

- **Eager issue-tracker on commit/push (SCI-200):** `stud commit` and `stud push` defer `_require_issue_tracker_for_git_workflow` until a work-item fetch is needed. Explicit `-m` / agent `message` and fixup-of-logical-commit paths no longer fail when the branch key cannot resolve a dual-PM provider. Work-item prompt / quiet-from-issue paths still resolve the provider (and honor `--provider`) before fetch.
- **`stud push` with dirty working tree (SCI-199):** when nothing is staged and `-a` / `stageAll` was not passed, push skips the commit phase and pushes existing commits instead of failing with "No staged changes". Uncommitted files stay in the working tree; a notice explains they were not included. Standalone `stud commit` still errors when nothing is staged.
- **`stud please` without upstream (SCI-199):** when the branch has no upstream, please sets upstream to origin and pushes instead of erroring. Non-quiet CLI shows a notice that upstream was set; agent / quiet mode succeeds without requiring that notice.

## [3.20.2] - 2026-07-23

### Added

- **PR analytics workflow (SCI-198):** add `.github/workflows/pr-analytics.yml` to sync PR / review / label metrics to Google Sheets (`workflow_dispatch`). Helpers under `.github/scripts/sync-pr-analytics-sheets.cjs` and `google-api-retry.cjs`. No coverage or changelog sheet sync; existing `tests.yml` remains the PHPUnit gate. No Germaine review/dispatch/RRP. Documented in `documentation/github-actions.md`. Secrets: `GOOGLE_SERVICE_ACCOUNT_KEY`, `GOOGLE_SHEET_ID` (optional GitHub App `APP_ID` / `APP_PRIVATE_KEY`).

## [3.20.1] - 2026-07-20

### Fixed

- **Dual-PM PR label sync CI (SCIL-196):** Jira and Linear label-sync workflows share `.github/scripts/sync-pr-labels.sh`; both always pass explicit `provider` to `items:show` / `items:update`; soft-skip (exit 0) when tracker secrets are missing or show fails for that provider; hard-fail only for invalid/missing label map, missing branch issue key, or update failure after a successful show. Documented soft-skip vs hard-fail and `stud-install-ref` (script ref vs latest-release PHAR) in `documentation/github-actions.md`.
- **Linear start under `issueTrackerProvider: auto` (SCIL-196):** `items:start` applies `linearStartStateId` when the issue key matches `linearTeamKey` (instead of always taking the Jira `transitionId` path under dual-PM auto).
- **`items:transition` under dual-PM `auto` (SCIL-196):** omitting the key now peeks the issue key from the current branch before provider resolution (same branch peek as `commit` / `push` / `submit` / `status` / `branch:rename`). Key-required commands (`items:show` / `update` / `start` / `takeover` / `upload`) unchanged.

## [3.20.0] - 2026-07-17

### Changed

- **Provider-neutral PR body (submit):** PR description uses work-item URL when available (Linear `url`, else Jira browse link); link label is **Issue** not **Jira Issue**; markdown descriptions from Linear are not HTML-converted.
- **Pinned provider vs issue-key prefix:** when `issueTrackerProvider` is pinned (`jira`/`linear`), stud still tries that tracker first for any key (no silent switch). If the fetch fails and the key prefix matches the other configured tracker, errors suggest `--provider` or `issueTrackerProvider: auto`. Dual-PM fetch failures that match neither scope also suggest `--provider`. Documented in `documentation/features/work-items.md`.
- **Dead code cleanup (SCIL-195):** remove unused `IssueTrackerPort::listWorkflowMetadata` / `listTypeLabels` (Linear stubs and Jira-only adapter methods with no production callers); remove deprecated `AgentModeSchemaGenerator::itemsCommandsWithProviderOverride()`. Operator discovery unchanged via `projects:workflow` and `projects:labels`.

### Fixed

- **Linear issue show (attachments):** stop querying non-existent GraphQL `Attachment.size` / `Attachment.contentType` fields so `items:show` / `items:start` / commit-from-issue work on Linear again.
- **Unified dual-PM provider resolution (SCI-197):** central `IssueTrackerProviderResolver` implements R1–R5 for guard and runtime; guard peeks issue key, branch key, project scope, and attachment URL before blocking; `--provider` / agent `provider` on all in-scope work-item and git-workflow commands; dual-aggregate defaults for `filters:list` and `projects:list`; provider-neutral `items:show` errors; `items:search` blocks under dual PM without override.
- **Issue-tracker provider UX (SCI-196):** readiness guard respects `--provider` and agent JSON `provider` before blocking; `stud ls` with `issueTrackerProvider: auto` queries Jira and Linear together; config remediation uses choice prompts with persist hints; piped stdin no longer corrupts `.git/stud.config`; agent/quiet ambiguous-provider errors are actionable.
- **ReflectionProperty deprecation (SCI-192):** add `ReflectionAccessor::ensureAccessible()` and route test reflection through it so public members skip deprecated `setAccessible(true)` on PHP 8.1+; production `FileSystem` / `ColorHelper` paths avoid reflection where possible.
- **Linear upload/download agent mode (SCI-181):** `items:upload` and `items:download` use optional Jira config for responders so Linear-only setups no longer hard-exit before agent JSON output.
- **ADR-023 exception boundaries:** `ItemDownloadHandler` and `ConfigValidateHandler` wrap integration failures in `MessageRef`; architecture tests ban raw `$e->getMessage()` errors in integration handlers and `MessageRef` in integration clients.
- **Command guard (SCI-182 prep):** `IssueTrackerResolver` delegates to `IssueTrackerFactory::resolveType`, so `issueTrackerProvider: auto` with both PM providers resolves to Jira when Jira credentials exist — same as runtime `_get_issue_tracker`. Fixes false `missing required configuration key: issueTrackerProvider` on `stud submit`.

### Added

- **Dual-PM project config (SCI-194):** `linearTeamKey` in `config:project-init` (interactive + agent JSON); dual-`auto` wizard runs Jira and Linear metadata pickers; `projects:workflow` / `projects:labels` infer provider from `--project` against configured scope keys; Linear create uses `resolveLinearTeamKey`. `StudIssueKeys` for handler → port create/update bags aligned with `WorkItem` reads; `JiraIssueFieldKeys` replaces `IssueFieldBagKeys` as Jira REST protocol keys; `JiraStudFieldMapper` maps stud → Jira in `JiraIssueTrackerAdapter`; `LinearIssueFieldTranslator` reads stud keys; CLI/agent JSON unchanged (`summary` flag stays).
 `AI.md` documents `issueTrackerProvider`, `--provider` / agent JSON `provider`, and discovery via `projects:workflow` / `projects:labels`; work-item writer prompt and stud agent recipes use provider-neutral `stud sh` / `stud ic` examples.
- **Multi-provider user documentation (SCI-189):** expand `documentation/setup/configuration.md` for `ISSUE_TRACKER_PROVIDERS`, `issueTrackerProvider`, Linear setup, and `--provider`; merge Jira/Linear guidance into `documentation/features/work-items.md`; provider-agnostic workflow playbook; remove `jira-work-items.md`; cross-links to GitHub Actions.
- **Linear label sync workflow (SCI-188):** `.github/workflows/linear-label-sync.yml` syncs mapped GitHub PR labels to Linear via `items:show` / `items:update` with `provider: linear`, repository variable `STUD_LINEAR_LABEL_MAP`, and the same preserve-unmanaged-labels merge semantics as Jira; documented in `documentation/github-actions.md`; jq merge covered by `LabelSyncMergeAlgorithmTest`.
- **stud-cli-setup Linear CI (SCI-187):** composite action accepts optional `linear-api-key` and `work-item-providers`; Jira inputs conditional; writes `LINEAR_API_KEY` and `ISSUE_TRACKER_PROVIDERS`; validate step skips Jira when only Linear is configured; Linear-only workflow example in `documentation/github-actions.md`.
- **Dual-provider errors and config:show (SCI-185):** `linearTeamKey` whitelisted for `config:show -k`; issue-tracker resolution failures in agent mode return a single actionable JSON `error` (no logger stderr); translation-backed `MessageRef` errors for ambiguous prefix, unknown prefix, invalid override, and missing credentials.
- **Issue-tracker naming cleanup (SCI-185):** rename remaining provider-layer symbols from `WorkItem*` to issue-tracker vocabulary; guard capability markers live under `Capability\IssueTracker\{Jira,Linear}Aware` and `Capability\GitHosting\{Github,Gitlab}Aware`; `IssueListJsonSerializer` and guard context `issueTrackerProviders` fields; rename YAML keys to `issueTrackerProvider` / `ISSUE_TRACKER_PROVIDERS` with migrations and legacy read paths; agent JSON canonical keys `issueTrackerProvider` / `issueTrackerProviders` with read aliases for deprecated names; `WorkItem` DTO unchanged per ADR-023.
- **Provider override on essential items commands (SCI-184):** `--provider jira|linear` and agent JSON `provider` on `items:show`, `items:create`, `items:update`, `items:transition`, `items:start`, and `items:list`; explicit `auto` override rejected with allowed-values error; agent help schema documents `provider` as `jira` or `linear`.
- **Issue-tracker provider naming (SCI-183):** merge `WorkItemProvider` and `WorkItemProviderId` into `IssueTrackerProvider` (`Jira`, `Linear`, `Auto`); rename `WorkItemProviderResolutionException` to `IssueTrackerResolutionException`; translation domain `issue_tracker_provider.*`; `GlobalIssueTrackerProviderMenu`. YAML keys `workItemProvider` / `WORK_ITEM_PROVIDERS` and agent JSON `workItemProviders` unchanged for compatibility.
- **Dual PM provider resolution (SCI-183):** `IssueTrackerFactory` resolves issue-tracker provider via override, project `workItemProvider`, single configured provider, or `auto` issue-key prefix match against `projectKey` / `linearTeamKey`; `items:*` commands pass issue keys into `_get_issue_tracker()` for auto resolution.
- **Linear attachment download (SCI-180):** `LinearAttachmentService` lists issue attachments via GraphQL and downloads from allowlisted Linear asset hosts with API key auth; `LinearIssueTrackerAdapter::listAttachments` / `downloadAttachment` delegate so `stud items:download` works for Linear.
- **Linear attachment upload (SCI-179):** `LinearAttachmentService` runs `fileUpload` → signed PUT (all response headers) → `attachmentCreate`; `LinearIssueTrackerAdapter::uploadAttachment` delegates so `stud items:upload` works for Linear; write inputs use `LinearAttachmentMutationKeys` (title reuses `LinearIssueMutationKeys::TITLE`).
- **Linear GraphQL client (SCI-165):** `LinearGraphqlClient` posts to `https://api.linear.app/graphql` with raw `LINEAR_API_KEY` auth, GraphQL error mapping, and `TestKernel` override; `LinearApiClient` delegates HTTP to the shared client.
- **Linear issue mapper (SCI-166):** `LinearIssueMapper` maps Linear GraphQL issue nodes to `WorkItem` (Markdown description, attachments, priority labels, type-group `issueType`).
- **Linear issue create/update (SCI-167):** `LinearIssueTrackerAdapter` implements `create` and `update` via `issueCreate` / `issueUpdate`; `LinearIssueFieldTranslator` maps Jira-shaped handler fields to Linear mutation input; `items:create` skips Jira createmeta when provider implements `IssueTrackerLabelGroupsCapable`; `ItemCreateProjectResolver` falls back to Linear team lookup when Jira project is missing.

### Changed

- **Issue-tracker provider slugs:** `IssueTrackerProvider` enum is the single source for `jira` / `linear` / `auto` tokens; factory, resolver, project-init, workflow normalizer, and metadata prompts use it instead of scattered literals.
- **Issue-tracker credential checks (SCI-183):** `GlobalStudConfigKeys::hasCredentialsFor()` and `GlobalConfigProviderResolver::collectsIssueTracker()` replace per-vendor `if` chains in `IssueTrackerFactory::assertCredentials`, single-provider resolution, and `ConfigProviderCredentialWarnings`.
- **Issue field bag keys (SCI-167):** `IssueFieldBagKeys` centralizes Jira-shaped handler field bag keys; `LinearIssueMutationKeys` centralizes Linear GraphQL mutation input keys; Linear team lookup fallbacks log at verbose when Jira project or primary GraphQL team query fails.
- **Linear list/show integration (SCI-168):** `LinearApiClient` implements issue show, assigned-active list, teams list, and viewer ping; agent-mode integration tests use mocked GraphQL fixtures without network.
- **Config YAML keys:** `GlobalStudConfigKeys` and `ProjectStudConfigKeys` centralize global/project config key names; field maps and credential checks use them as single source of truth.
- **Linear workflow transition (SCI-170):** `LinearIssueTrackerAdapter` lists team workflow states and applies `issueUpdate(stateId)`; `ItemTransitionHandler` accepts string state ids (Linear UUIDs and Jira numeric ids).
- **Linear type branch prefixes (SCI-171):** `LinearTypeLabelResolver` maps LabelGroup type labels to `fix|feat|chore` prefixes on start and resolves create `--type` to label ids under `linearTypeLabelGroupId`; config validation errors use `MessageRef` via `LinearTypeLabelException` and `StudConfigException`.
- **Linear start and takeover (SCI-172):** `LinearIssueTrackerAdapter::assign` and `ItemStartHandler` apply cached or prompted `linearStartStateId` before branch creation; agent mode skips state transition when uncached; takeover assign works via provider.
- **Linear branch switch (SCI-173):** Confirmed provider-agnostic `stud switch` for Linear identifiers (`feat/SCI-123-*`); added explicit test coverage for regex and branch lookup; no Linear API calls in switch path.
- **Git branch issue key:** Renamed `GitRepository::getJiraKeyFromBranchName()` to `getIssueKeyFromBranchName()` (provider-agnostic; Jira and Linear identifiers).
- **Linear issue search (SCI-175):** `LinearIssueTrackerAdapter::search` calls GraphQL `searchIssues(term:)`; agent JSON echoes term in `jql`; `IssueListJsonSerializer` uses Linear issue URLs when present on `WorkItem`.
- **Linear custom views (SCI-176):** `LinearIssueTrackerAdapter::listFiltersOrViews` and `runFilterOrView` map Linear `customViews` to `filters:list` / `filters:show`; show executes view `filterData` via GraphQL issue filter query; `filters:show` uses optional Jira config when Linear-only.
- **Work-item search docs (SCI-177):** Added `documentation/features/work-items.md` documenting JQL (Jira-only) vs Linear plain-term search, custom views vs saved filters, and agent `jql` key semantics; updated index, README, configuration, and automation cross-links.

- **ADR-023 follow-up (SCI-163):** Architecture test bans integration client imports in handlers; `ConfluenceService` → `ConfluenceApiClient`, `LinearMetadataClient` → `LinearApiClient`; discovery handlers use `IssueTrackerPort` via `IssueTrackerPortSupplier`; Linear-only `listLabelGroups` moved to optional `IssueTrackerLabelGroupsCapable` (removed from Jira adapter stub); remaining handler errors use `MessageRef`; ADR-023 §5/§8/§9 updated.

- **ADR-023 integration layering (SCI-162):** Full Phases A–F — `JiraAssignedActiveJqlBuilder` + `JiraStatusCategory` for shared JQL; work-item handler errors use `MessageRef`; renamed ports/adapters/clients (`IssueTrackerPort`, `JiraIssueTrackerAdapter`, `JiraApiClient`, `GitHostingPort`, `GithubGitHostingAdapter`, `GitLabGitHostingAdapter`, `WikiPort`, `ConfluenceWikiAdapter`); castor locators `_get_issue_tracker`, `_get_jira_api_client`, `_get_git_hosting`, `_get_wiki_port`; ADR-021 cross-links ADR-023. Config enum `App\Enum\WorkItemProvider` unchanged.
- **Work-item provider (SCI-162):** Work-item handlers depend on `IssueTrackerPort`; optional `--provider` / agent `provider` on essential `items:*`; `config:validate` uses `ping()`.
- **Work-item provider (SCI-161):** `JiraIssueTrackerAdapter` delegates all `IssueTrackerPort` methods to `JiraApiClient` and `JiraAttachmentService`; `listAssignedActive` encapsulates dashboard JQL.

## [3.19.1] - 2026-06-17

### Fixed

- **Git subprocess timeout (SCI-191):** Raised default git subprocess timeout from 60s to 600s so pre-commit hooks can finish during `stud commit`, `stud push`, and `stud submit`. `ProcessTimedOutException` is now mapped to an actionable `GitException`; commit handlers return structured errors in CLI and `--agent` mode instead of an uncaught stack trace. Sets `GIT_TERMINAL_PROMPT=0` on git subprocesses.

### Changed

- **`.gitignore`:** Ignore entire `.cursor/` directory (rules, skills, local specs). Removed tracked `.cursor/rules/stud-cli-workflow.mdc` from version control.

## [3.19.0] - 2026-06-16

### Changed

- **Agent list/search discovery (SCI-140):** Agent JSON for `items:list`, `items:search`, and `filters:show` now returns slim issue summaries (key, status, title, url, and priority where applicable) instead of full work item records. Use `items:show` for full issue details.
- **chore (SCI-139):** decompose oversized handlers and services
- **Monthly follow-up (SCI-142):** remove unused handler console params
- **Monthly follow-up (SCI-141):** hardened architecture tests, WorkflowOutput allow list, console output regex
- **Monthly follow-up (SCI-138):** migrate workflow handlers to WorkflowRecorder + WorkflowResponse responder path

### Fixed

- **Agent JSON purity (SCI-127):** Agent mode now suppresses human logger/listener output and keeps stdout to a single structured JSON response.

### Changed

- **Response-owned command output:** Command diagnostics now flow through response DTOs and responders so agent JSON can include warnings, notices, and technical errors without leaking human logger output.

- **Agent compact output (SCI-126):** Agent JSON now defaults to compact success responses for completion-only commands while preserving reusable follow-up values, explicit errors, and `{"compact":false}` for full success payloads.

- **Agent help discovery (SCI-125):** `stud help --agent` now returns essential agent workflow commands by default, with explicit full-schema and single-command discovery inputs.

- **Castor runtime (SCI-128):** Upgraded the Castor runtime lockfile to v1.5.0 and refreshed the required Symfony transitive dependencies while preserving CLI, agent-mode, and build workflow behavior.

## [3.18.2] - 2026-06-10

## [3.18.1] - 2026-06-10

### Fixed

- **General help discoverability (SCI-123):** `stud help` now builds its command list from shared command metadata so `stud switch` and other existing commands stay visible alongside command-specific help, agent help, and generated docs.

## [3.18.0] - 2026-06-10

### Added

- **`stud switch` / `stud sw` (SCI-121):** Switches to an existing local branch by Jira item key, handles ambiguous matches interactively or with actionable non-interactive errors, and supports `--sync` / `-s` to run `stud sync` after a successful switch.

## [3.17.8] - 2026-06-09

### Added

- **Portable self-update (SCI-122):** Portable installs now use a versioned bundle layout with manifest metadata, safe installer migration for managed legacy symlinks, and `stud update` support that verifies and smoke-checks complete portable archives before switching the active launcher.

### Fixed

- **CLI help and short-flag workflow (SCI-120):** Replaced the conflicting Castor `help` task at runtime with a Symfony-compatible command so native `--help` no longer fails, while preserving `stud help --agent`; added regression coverage for `stud co -a -q` and `stud push -a -q` staging flows.

## [3.17.7] - 2026-06-04

### Fixed

- **Branch cleanup matrix (SCI-119):** `branches:clean` now plans safe local deletes, force local deletes, remote prompts, remote skips, and manual actions from one branch-state scan so stale remotes and provider-merged branches clean up without expected-state warning noise.

- **Setup init config safety (SCI-118):** Immediate setup-time configuration now reads from the user TTY instead of installer stdin and backs up existing global/project config files before overwriting them.

## [3.17.6] - 2026-05-26

### Fixed

- **macOS installer version parsing:** `setup-stud.sh` now extracts GitHub release tags with POSIX-compatible parsing so macOS portable and PHAR installs build valid release asset URLs.

## [3.17.5] - 2026-05-25

### Fixed

- **Portable launcher symlinks (SCI-117):** Portable installs now resolve bundled runtime and PHAR paths from the real bundle directory when `stud` is invoked through `~/.local/bin/stud`.

## [3.17.4] - 2026-05-25

### Added

- **Documentation workflow reference:** Added `stud docs:generate` and `stud docs:check` for generated command reference maintenance, plus a workflow playbook with clickable command schema and contributor prompt for curated docs updates.

- **Installer and documentation onboarding (SCI-116):** Added explicit PHAR and portable install modes to `setup-stud.sh`, split user setup/provider/feature/development guidance into focused documentation pages, and reduced README.md to an install decision guide plus documentation index.

- **stud-portable macOS support (SCI-115):** Added `darwin-arm64` portable release packaging, smoke checks, checksums, and internal Apple Silicon install documentation.

## [3.17.3] - 2026-05-22

## [3.17.2] - 2026-05-22

## [3.17.1] - 2026-05-22

## [3.17.0] - 2026-05-22

### Added

- **stud-portable prototype (SCI-101):** Validated the `linux-amd64` runtime-plus-PHAR packaging approach and documented the initial portable artifact boundaries.

- **stud-portable packaging (SCI-102):** Added repeatable `build-portable` and `smoke-portable` scripts for packaging an existing PHAR with a bundled runtime launcher, plus documentation and tests for the `linux-amd64` prototype boundaries.

- **Release workflow (SCI-103):** Split PHAR release automation into PHAR build, portable matrix packaging, and publish steps so the PHAR is built once, `linux-amd64` portable artifacts are smoke-tested, and checksums are published alongside release assets.

- **Portable smoke checks (SCI-104):** Strengthened `smoke-portable` to validate agent-mode JSON responses and print command context when safe portable artifact checks fail.

- **stud-portable docs (SCI-105):** Added company-first README guidance for portable artifacts, including supported platforms, WSL2 usage, prerequisites, checksums, update steps, and limitations.

## [3.16.1] - 2026-05-22

### Changed

- **Dependencies (SCI-114):** Updated the affected Symfony packages and required Symfony transitive dependencies to resolve the current Composer audit advisory set.

- **Tooling (SCI-97):** Upgraded PHPStan to 2.x while keeping analysis at Level 7, updated optional excluded paths for PHPStan 2 compatibility, and resolved the stricter analyzer findings surfaced by the upgrade.

## [3.16.0] - 2026-05-21

### Added

- **`stud pr:comments` (SCI-94):** Added opt-in `--threaded` / agent JSON `threaded=true` mode that returns PR/MR feedback as grouped conversations with provider identifiers, resolution/visibility state, and available action metadata while preserving the flat default output.

- **`stud pr:comment` (SCI-96):** Added `--reply-to` / agent JSON `replyTo` for replying to threaded PR/MR feedback targets from `pr:comments --threaded`, with optional `--resolve` / `resolve=true` to resolve supported review threads after the reply succeeds.

- **`stud submit` (SCI-95):** Added opt-in `--assign-to-author` / agent JSON `assignToAuthor` support to assign newly created GitHub PRs or GitLab MRs to the authenticated provider user.

### Fixed

- **`stud submit` (SCI-93):** PR title is now derived from the **first non-empty line** of the first logical commit message (trimmed) instead of the full `git log -1 --pretty=%B` output. This prevents multiline commit bodies from leaking into provider PR titles while preserving Jira key resolution against the full commit message. `SubmitHandlerTest` covers a multiline commit message and Jira-key-from-commit-body fallback.

## [3.15.0] - 2026-04-02

### Added

- **`stud items:upload` / `stud iup` (SCI-92):** Uploads local files as Jira issue attachments via REST multipart (`X-Atlassian-Token: no-check`). CLI: `<key>` and repeatable `-f`/`--file`. Agent JSON: `key`, `files` (string array), optional `inputFile` (same as `items:update`). Output mirrors `items:download` (`files`, `errors`). `JiraAttachmentService`, `ItemUploadHandler` / `ItemUploadResponder`, path rules (no `..`), all locales, README, CommandMap, tests.

## [3.14.0] - 2026-04-02

### Added

- **`stud items:show` / `stud sh`:** Jira fetch now requests the **`attachment`** field when loading an issue; **`WorkItem`** carries **`IssueAttachment`** metadata (`id`, `filename`, `size`, `contentUrl`, `mimeType`). CLI shows an **Attachments** row; **`stud items:show --agent`** exposes **`data.issue.attachments`** for agent workflows.

- **`stud items:download` (SCI-90):** Downloads all attachments for a Jira issue (`[<key>]`) or a single file from `--url` when no key is given; authenticated Jira HTTP client only; default directory `.cursor/stud-downloads`; `--path` must stay under cwd without `..`. Alias `idl`. Handler + responder, `JiraAttachmentService`, agent JSON (`issueKey`/`key`, `url`, `path`) with `files` and `errors`. README, help, CommandMap, and all locales updated.

### Changed

- **`stud submit` (SCI-91):** A non-empty working tree no longer fails preflight. Push and PR creation proceed from commits already on the branch; the user sees an informational note (`submit.note_dirty_working`) instead of an error. Draft PRs remain explicit via `--draft` only. README, help (`command_submit`), and all locales updated; `SubmitHandlerTest` covers dirty-tree success with `note` logging.

- **AI development protocol (SCI-89):** `AI.md` Phase 1 (Ingest & Verify) now describes when and how to pull Confluence page markdown via `stud csh --agent` when issue text contains wiki URLs: **host + path** checks so only real Confluence links use stud; other HTTP(S) links use agent fetch tools (`curl`, MCP, browser, etc.), not `stud csh`. Includes `./.cursor/tmp/` usage and cleanup, and fail-soft handling for errors, permissions, ADF-only links, multiple URLs, and rate limits.

## [3.13.1] - 2026-03-27

### Fixed

- **`config:init` (SCI-88):** Global setup wizard now treats empty/skip input consistently: required Jira URL, email, and API token re-prompt when there is no stored value; skip preserves existing on-disk values; `rtrim()` is never called on null (no crash on optional hidden prompts). Git tokens reject values equal to the translated prompt text. PHPUnit coverage extended for skip, re-prompt, and resolver behavior.

## [3.13.0] - 2026-03-26

### Fixed

- **GitHub Actions Jira label sync (SCI-86):** `.github/workflows/jira-label-sync.yml` no longer replaces the entire Jira `labels` field with only mapped labels (which removed unmanaged Jira labels). The job runs **`stud items:show --agent`** to read current labels, merges managed targets from **`STUD_JIRA_LABEL_MAP`** with PR labels (grouping multiple GitHub labels per Jira value), preserves labels that are not map values, skips **`items:update`** when nothing changes, and still runs when the PR has no mapped labels so removals apply. Documented in `documentation/github-actions.md`.

### Added

- **`config:init` (SCI-83):** After saving global config, interactive `stud config:init` suggests project setup when appropriate: users not in a Git repo see a note to run `stud config:project-init` from a project folder; users in a repo without a non-empty `baseBranch` in `.git/stud.config` get an optional prompt to run the same logic as `stud config:project-init`. Agent mode skips this follow-up. README and all locales updated.

- **`stud submit --agent`:** Optional JSON `stageAll` (with optional `isNew`, `message`, `pleaseFallback`) runs the same commit + origin push path as `stud push` before PR creation. Agent schema updated. Documented in README, `AI.md`, and `.cursor/rules/stud-cli-workflow.mdc`.

### Changed

- **branches:list / branches:clean (SCI-87):** Added a shared conservative `BranchDeletionEligibilityResolver` used by both commands to compute tri-state auto-clean decisions (`Yes`, `No`, `Manual`) with reason codes. `branches:list` now keeps `Status` and adds an `Auto clean` column; `branches:clean` now deletes only `Yes` in quiet/agent mode, never auto-deletes `Manual`, reports skipped manual branches with reasons, and prompts per-manual-branch in interactive mode. Base branch resolution for this flow uses configured base first, then `develop`/`main`/`master`, with unresolved base handled as manual in non-interactive mode.
- **Agent JSON for `push` / `submit` (stageAll path):** Removed redundant `noPlease` from the generated agent schema; use `pleaseFallback: false` only. CLI `--no-please` on `stud push` still works and, with `--agent`, is applied as `pleaseFallback: false` before the handler runs.

- **`stud push` / `stud ps` (SCI-83):** Commit (same behavior and flags as `stud commit`) then non-force `origin` push shared with `stud submit` preflight via `GitRepository::pushHeadToOrigin()`. On rejected push: quiet and agent (default) run `stud please` unless disabled via CLI `--no-please` or agent JSON `pleaseFallback: false` (agent schema documents `pleaseFallback` only, not `noPlease`). Interactive mode prompts first. Help, CommandMap, eight locales, README, and tests added.
- **Config (SCI-82 new Jira):** `stud config:project-init` (alias `stud cpi`) creates or merges `.git/stud.config` with explicit keys only; preserves unset values and `migration_version`. Supports CLI flags, `--agent` JSON (unknown keys rejected), interactive mode when no flags are given, and optional `skipBaseBranchRemoteCheck` when validating `baseBranch` on `origin` is not possible. README, help schema, CommandMap, and translations updated. `CONFLUENCE_DEFAULT_SPACE` is whitelisted for `stud config:show --key`.

- **GitHub Actions (SCI-82):** Composite action `.github/actions/stud-cli-setup` installs stud (pinned `setup-stud.sh` ref, PHP 8.2+), writes global (and optional project) config without printing secrets, and runs `stud config:validate --agent`. Documentation in `documentation/github-actions.md` (secrets, `skipGit`, fork safety, `pull_request_target` warning). Workflow `.github/workflows/jira-label-sync.yml` syncs PR labels to Jira using repository variable **`STUD_JIRA_LABEL_MAP`** (JSON object) instead of a committed map file. `setup-stud.sh` supports `--skip-init` for non-interactive installs without relying on `--force` alone.
- **Config (SCI-82 new Jira):** `stud config:project-init` (alias `stud cpi`) creates or merges `.git/stud.config` with explicit keys only; preserves unset values and `migration_version`. Supports CLI flags, `--agent` JSON (unknown keys rejected), interactive mode when no flags are given, and optional `skipBaseBranchRemoteCheck` when validating `baseBranch` on `origin` is not possible. README, help schema, CommandMap, and translations updated. `CONFLUENCE_DEFAULT_SPACE` is whitelisted for `stud config:show --key`.

## [3.12.1] - 2026-03-19

### Changed
- **Build (Castor 1.3+):** Release workflow and build documentation now use the PHAR filename produced by Castor 1.3+ (`stud.linux-amd64.phar`) instead of `stud.linux.phar`. Updated: `.github/workflows/release.yml`, README.md compile instructions, and AI.md build command. [SCI-81]

## [3.12.0] - 2026-03-19

### Fixed
- **Agent mode parity (SCI-80):** All commands that support `--agent` now accept the same parameters via JSON as via CLI where they affect outcome. Gaps fixed: `config:show` now reads `quiet` from agent input (raw-value-only output for a single key); `items:create` accepts `fields` as a string (e.g. `"labels=A;B"`) in addition to an object; `items:takeover` and `branch:rename` always run non-interactively in agent mode (no `quiet` in agent input, since agent is already non-interactive); `help` accepts both `commandName` (schema-canonical) and `command` (legacy) in JSON. Integration tests added for config:show, items:create, and help agent parity. README documents agent-mode parity and `fields` shape.
- **items:update --agent:** JSON input was not applied when a positional key was used (e.g. `stud iu SCI-79 --agent`): the task treated the key as an input file path and tried to read from it instead of stdin, so `key` and `fields` from the piped JSON were never used. Agent input is now read from the explicit input file only, or from stdin when no file is given; the issue key is taken from JSON when present, otherwise from the positional argument. Agent mode now also accepts `fields` as a string (e.g. `"labels=A,B"`) in addition to an object (e.g. `{"labels": ["A","B"]}`), in parity with items:create. [SCI-79]
- **PHAR (Castor 1.3):** Repacked PHAR no longer fails with "Class App\Service\TranslationService not found". Bootstrap in `castor.php` now loads the project's `vendor/autoload.php` when running inside a PHAR, since Castor 1.3's repack stub only loads `.castor-vendor`. [SCI-78]

### Changed
- Upgraded jolicode/castor from ^1.1.0 to ^1.3.0. Relaxed symfony/console constraint to ^7.3 (from ^7.3,<7.4) to satisfy castor 1.3 requirement. [SCI-78]

## [3.11.1] - 2026-03-18

### Fixed
- **branch:rename:** Option shortcut for `--name` changed from `-n` to `-N` to avoid conflict with application-level no-interaction option. Help and CommandMap show `-N` for the name option. [SCI-77]
- **commit:undo:** Removed redundant `-h`/`--help` option; help is only available via `stud help commit:undo`. [SCI-77]

## [3.11.0] - 2026-03-18

### Added
- **Confluence:** New `stud confluence:show` (alias `stud csh`) command to fetch and display a Confluence page by page ID or URL. Returns metadata (id, title, url) and body in markdown. Supports `--page`/`-p`, `--url`, and optional `--confluence-url`. Agent mode: JSON input (pageId, url, confluenceUrl) and JSON output (success, data: id, title, url, body). URL forms supported: paths containing `/pages/<id>` (e.g. `/wiki/spaces/SPACE/pages/123456`). [SCI-75]
- **Confluence:** `stud confluence:push` (and agent mode) now support loading page content from a file for both create and update. CLI: `-f`/`--file` already applied to update; confirmed and documented. Agent mode: optional JSON property `file` (path to markdown file); when set and readable, content is loaded from the file; when set but not readable, command fails with a clear error and does not fall back to `content`. When both `file` and `content` are present, `file` takes precedence when readable. README and help text state that `-f`/`--file` and agent `file` apply to both create and update. [SCI-76]

## [3.10.0] - 2026-03-13

### Added
- **Confluence:** New `stud confluence:push` (alias `stud cpu`) command to create or update Confluence Cloud pages from markdown. Content from `--file` or STDIN; markdown is converted to ADF via existing `MarkdownToAdfConverter`. Create flow requires `--space` and `--title` (optional `CONFLUENCE_DEFAULT_SPACE` in `.git/stud.config`); update flow uses `--page` and fetches current version before PUT. Confluence URL is derived from Jira URL by default, overridable with `--url` or `CONFLUENCE_URL` config. Supports `--agent` mode with JSON input/output. [SCI-74]

## [3.9.3] - 2026-03-13

## [3.9.2] - 2026-03-13

## [3.9.1] - 2026-03-13

## [3.9.0] - 2026-03-13

### Added
- **Onboarding:** Install script `setup-stud.sh` for one-line install (`curl -fsSL .../setup-stud.sh | bash`). Resolves latest release from GitHub API, checks PHP 8.2+ and extensions (xml, curl, mbstring), installs to `~/.local/bin`, offers PATH setup and `stud init`. Use `--force` to overwrite existing installation. [SCI-73]
- **Release:** `stud release` now auto-updates version references in README.md (PHAR filename and download URL). [SCI-73]

### Changed
- **README:** User installation restructured: Quick Install (one-liner script) > Manual Install > Global Install > Updating. PHP 8.2+ installation instructions added for Ubuntu/Debian, macOS, Fedora/RHEL, and WSL2. [SCI-73]
- **Code quality:** Reduce complexity violations to meet CONVENTIONS (CC ≤ 10, CRAP ≤ 10) [SCI-68]
  - Refactored 23 methods across HelpService, SubmitHandler, ItemCreateHandler, CommitHandler, GitRepository, UpdateHandler, DescriptionFormatter, ItemStartHandler, PrCommentsResponder, InitHandler, MarkdownToAdfConverter, ItemTransitionHandler, ChangelogParser, GitLabGitHostingAdapter, PageViewConfig. No change to public API or user-visible behaviour.

### Added
- **items:update:** New `stud items:update` (alias `stud iu`) command to update Jira issue fields (summary, description, and arbitrary fields via `--fields`) [SCI-72]
- **items:create / items:update:** New `-F`/`--fields` parameter for passing arbitrary Jira fields in `key=value;key=value,value` format (e.g. `--fields "labels=Bug,DX;priority=High;timeoriginalestimate=2h"`). Shared `FieldsParser` service handles parsing, field matching via createmeta/editmeta, and value transformations [SCI-72]
- **sync:** New `stud sync` (alias `sy`) command that fetches the latest base branch and rebases the current feature branch onto it. Automatically aborts on conflicts, leaving the branch unchanged [SCI-70]
- **items:start:** Branch creation now uses the most advanced ref between local and remote base branch, avoiding stale-code starts and unnecessary merge conflicts [SCI-69]
- **items:create:** Optional `--labels` (comma-separated) and `--original-estimate` (human-friendly: 1d, 0.5d, 1 day, 2h, 30m; converted to seconds) [SCI-65]
  - Labels and time original estimate are only sent when the project/issue type supports them (createmeta). If the user supplies them but they are not supported, the issue is still created and a note lists the skipped fields.

### Breaking
- **items:create:** Removed dedicated `--labels`, `--original-estimate`, and `--assignee` options. Use `-F`/`--fields` instead (e.g. `--fields "labels=Bug;timeoriginalestimate=2h;assignee=<accountId>"`) [SCI-72]
- **items:create (agent mode):** JSON input schema changed — `labels`, `originalEstimate`, and `assignee` top-level keys replaced with a `fields` object (e.g. `{"fields": {"labels": ["Bug"], "timeoriginalestimate": "1d"}}`) [SCI-72]

## [3.8.1] - 2026-03-09

### Fixed
- **config:show:** `stud config:show -k <key> -q` now outputs the raw value on stdout when `--quiet` is set; output is routed through Logger so it is no longer suppressed [SCI-64]

## [3.8.0] - 2026-03-09

### Added
- **config:show:** Add `-k`/`--key` and `-q`/`--quiet` for single-key lookup [SCI-63]
  - `stud config:show -k <key>`: show only one config value (whitelisted non-secret keys: LANGUAGE, JIRA_URL, JIRA_DEFAULT_PROJECT, projectKey, transitionId, baseBranch, gitProvider, gitlabInstanceUrl, migration_version). Effective value uses project-over-global precedence.
  - `stud config:show -k <key> -q`: output only the raw value (one line). `-q` without `-k` is ignored.
  - New translation keys: config.show.key_not_found, config.show.key_not_allowed

### Changed
- **Documentation:** Full coverage of `stud items:create` and `stud config:show` options
  - README: config:show documents -k/--key and -q/--quiet; items:create documents --description-format, --parent, --assignee
  - `stud help` and `stud help items:create` / `stud help config:show`: all options listed (HelpService command map and translation keys)
- **AI.md:** Add directive to invoke stud as `stud` (no path); binary assumed installed (e.g. ~/.local/bin/stud)

## [3.7.0] - 2026-03-09

### Added
- Add `stud items:create` (alias `ic`) to create Jira issues from the CLI [SCI-60]
  - Options: `-p`/`--project`, `-t`/`--type` (default Story), `-m`/`--summary`, `-d`/`--description`; missing values prompted in interactive mode
  - Default project from `JIRA_DEFAULT_PROJECT` in `.git/stud.config` only; when missing, prompt (interactive) or fail with clear message (non-interactive)
  - Description: STDIN first, then `-d` (same as `stud pr:comment`); optional
  - Calls createmeta before create; if required custom fields exist beyond project/issuetype/summary/description, fails with message to run interactively (no `--quiet`)
- **items:create:** Markdown and sub-task support
  - `--description-format plain|markdown`: when `markdown`, description is converted to ADF (headings, **bold**, *emphasis*, `code`, lists) via `damienharper/adf-tools` and `league/commonmark`
  - `--parent <issue-key>`: create a sub-task under the given issue (issue type set to Sub-task; parent filled from createmeta)
  - Assignee and reporter: when required by createmeta, both are set to the current Jira user (no prompt)

## [3.6.0] - 2026-03-05

### Added
- Add `--quiet` / `-q` to interactive commands for non-interactive and script usage [SCI-58]

### Fixed
- Ensure `--quiet` only skips prompts; errors, warnings, and success output are always shown (Logger no longer suppresses them when output is quiet)

### Changed
- Update AI protocol and documentation to use stud-cli quiet mode for consistent, non-interactive agent execution [SCI-59]
  - AI.md: Core Directives require non-interactive/quiet flags on stud-cli commands where supported; Idempotency refined to "use quiet so defaults apply"; Phase 3 commit step uses `stud commit --all --quiet`; Phase 4 submit step uses `stud submit --labels "AI-Generated,RFR" --quiet`; Commit Best Practices for AI Agents updated
  - README Scripting & CI: sentence directing automation/AI workflows to AI.md and non-interactive flags
  - CONVENTIONS.md: new "Automation and AI usage" subsection requiring non-interactive flags and referencing AI.md
  - .github/ISSUE_TEMPLATE/documentation.md: checklist option for AI.md
  - **commit:** When no `-m` and no fixup path, use detected type, scope, and summary from Jira without prompting
  - **commit:undo:** Proceed with undo when HEAD is pushed without confirmation prompt
  - **submit:** Use default/detected base branch and provider when possible; unknown labels ignored; clear error if token missing
  - **branch:rename:** Use default for all confirmations (rename, remote only, rebase, create PR)
  - **release:** Do not prompt to publish; use `--publish` with `--quiet` to publish without prompt
  - **update:** Abort on hash verification failure without prompting
  - **items:takeover** (`stud to <key>`): No branches exit 0; single branch switch without confirm; multiple branches select first (remotes then locals)
  - **branches:clean:** Description aligned to "Non-interactive: use defaults, no prompts"
  - **Config pass:** When any command is run with `--quiet` and config has missing mandatory keys, exit with error listing missing keys (no prompt)
  - README "Scripting & CI" updated with `--quiet` semantics and all commands that support it

## [3.5.0] - 2026-02-09

### Changed
- Align `filters:list`, `branches:list`, and `items:show` with Responder pattern and ViewConfig (ADR-005) [SCI-57]
  - `filters:list`: `FilterListHandler` now returns `FilterListResponse`; new `FilterListResponder` renders via `PageViewConfig` + `TableBlock`
  - `branches:list`: `BranchListHandler` now returns `BranchListResponse`; new `BranchListResponder` renders via `PageViewConfig` + `TableBlock`
  - `items:show`: `ItemShowResponder` now renders definition list and description sections via `PageViewConfig` (`DefinitionItem`, `Section`, `Content`) instead of raw `$io` calls
  - Audit document added: `documentation/audit-sci57-command-compliance.md`; ADR-005 §7.3 updated with new Response/Responder inventory

### Added
- Add "Scripting & CI" subsection to README [SCI-56]
  - Documents non-interactive flags (`--quiet`, `-m`/`--message`, `--all`, `--draft`, `--labels`, `--publish`, `--clean`) and the commands they apply to
  - Includes example snippets and brief CI guidance (config complete, prefer non-interactive flags, environment considerations)
  - Table of Contents updated to link to the new subsection
- Add `stud pr:comments` command (alias `stud pcs`) to fetch and display issue and review comments for the current branch's PR/MR [SCI-55]
  - Works with both GitHub and GitLab; uses the same PR/MR resolution as `stud pr:comment`
  - Displays two sections: "Issue comments" and "Review comments" (with author, date, body; review comments include file path and line when available)
  - Exits with a clear error when no Git provider is configured or no PR/MR is found for the current branch
  - Documented in README and command help; complements `stud pr:comment` (which posts a comment)
- Add `stud commit:undo` command (alias `stud undo`) to remove the last commit and keep changes unstaged [SCI-54]
  - Equivalent to `git reset HEAD~1` (mixed). When the last commit is already pushed, the command warns and prompts for confirmation; message mentions using `stud please` to force-push after undoing. Documented in README and command help.
- Add `stud config:validate` command to validate configuration and connectivity to Jira and Git provider [SCI-53]
  - New command checks that config is loadable and performs one lightweight read to Jira and one to the configured Git provider
  - Displays per-component result: Jira: OK / Fail (reason) / Skipped, Git provider: OK / Fail (reason) / Skipped
  - Options `--skip-jira` and `--skip-git` allow partial checks (e.g. CI with only Git configured)
  - Fails with a clear message when config is missing or invalid; documented in README and command help
- Add `stud config:show` command to display current configuration (global and project) with secrets redacted [SCI-52]
  - New command shows global config from `~/.config/stud/config.yml` and, when inside a git repo, project config from `.git/stud.config`
  - All secret keys (e.g. JIRA_API_TOKEN, GITHUB_TOKEN, GITLAB_TOKEN) and any key whose name contains TOKEN, PASSWORD, or SECRET are redacted as `*** REDACTED ***`
  - URLs with query strings are redacted to avoid leaking tokens; output is safe for sharing with support
  - Command works without an existing config file (whitelisted); documented in README and help

## [3.4.1] - 2026-02-04

### Fixed
- Fixed migration error messages displaying raw translation keys instead of translated messages [SCI-51]
  - Added fallback mechanism in `MigrationExecutor::getErrorMessage()` to provide helpful English error messages when translation fails
  - Added fallback mechanism in `UpdateHandler::getErrorMessage()` to provide helpful English error messages when translation fails
  - Error messages now always display meaningful information even when translation service fails or returns the key itself
  - Fallback format: "Migration {id} failed: {error}" ensures users can understand what went wrong

## [3.4.0] - 2026-02-02

### Breaking
- Changed default commit behavior to only commit staged changes [SCI-47]
  - `stud commit` (without flags) now commits only already-staged changes (no automatic `git add -A`)
  - Added `--all` or `-a` flag to restore old behavior (stage all changes then commit)
  - Error message shown when no staged changes exist and `--all` flag is not used
  - All three commit paths respect `--all` flag: fixup commit path, new commit path (interactive prompter), and message flag path
  - Migration path: Users can use `stud commit --all` or `stud co -a` to restore old behavior
  - This aligns with standard git commit behavior where users explicitly stage files

### Fixed
- Fixed GitLab 404 errors when creating merge requests [SCI-48]
  - Enhanced error messages to include owner, repo, and project path for better debugging
  - Fixed nested group parsing in GitLab URL parsing to support repositories in nested groups (e.g., `group/subgroup/repo`)
  - Project path construction now correctly handles nested groups with proper URL encoding
  - Added comprehensive tests for nested group support and enhanced error reporting
- Fixed `FileSystem::createLocal()` to use current working directory instead of filesystem root
  - Resolves issue where `stud submit` and `stud please` commands failed with "Cannot save project configuration: not in a git repository"
  - FileSystem now correctly detects `.git` directory and project configuration files

### Changed
- Improved consistency between GitHub and GitLab providers
  - Refactored both providers to use lazy client initialization via `getClient()` method
  - Enhanced GitHub provider error messages to include owner and repo information (matching GitLab provider)
  - Both providers now have consistent error reporting format for better debugging

### Added
- Configuration migration system with automatic updates and config validation [SCI-46]
  - Migration infrastructure: `MigrationInterface`, `AbstractMigration`, and `MigrationScope` enum for global and project migrations
  - `MigrationRegistry` service discovers and filters migrations by version
  - `MigrationExecutor` service executes migrations in order and updates version tracking
  - `ConfigValidator` service validates command requirements and prompts for missing keys
  - Global migrations run automatically during `stud update` (prerequisite migrations)
  - Project migrations run on-demand when commands execute in a git repository (lazy migrations)
  - Auto-detection for common configuration keys (e.g., `baseBranch` from git branches)
  - Interactive prompting for missing mandatory configuration keys
  - Non-interactive mode exits with helpful error messages for missing mandatory keys
  - Existing Git token migration converted to proper migration class (`Migration202501150000001_GitTokenFormat`)
  - Migration version tracking added to both global and project config files
  - Config pass listener runs migrations and validates config before command execution
  - Commands declare their required configuration keys
  - Translation keys added for all supported languages (English, Greek, Afrikaans, Russian, Vietnamese, Spanish, Dutch, French)
  - Comprehensive unit test coverage for all migration services and validators

## [3.3.0] - 2026-01-30

### Added
- GitLab support for Merge Requests and Git operations [SCI-43]
  - Added `GitHostingPort` to abstract GitHub and GitLab provider implementations
  - Created `GitLabGitHostingAdapter` class implementing all Git provider operations (create MR, find MR, add labels, create comments, etc.)
  - Refactored `GitRepository` to support both GitHub and GitLab URL parsing (SSH and HTTPS formats)
  - Updated all handlers to use `GitHostingPort` instead of concrete `GithubGitHostingAdapter`
  - Added provider factory function `_get_git_hosting()` in `castor.php` that creates appropriate provider based on `GIT_PROVIDER` config
  - Support for self-hosted GitLab instances via optional `GITLAB_INSTANCE_URL` config
  - All existing GitHub functionality remains intact (no regression)
  - Comprehensive test coverage for GitLabGitHostingAdapter and updated GitRepository tests
  - Updated documentation with GitLab token setup and configuration instructions

### Optimized
- Optimize PR lookups for branch management commands to reduce GitHub API calls [SCi-45]
  - `branches:list` and `branches:clean` now fetch all PRs once (1-2 API calls) instead of per-branch calls (20-40 calls)
  - Added `GithubGitHostingAdapter::getAllPullRequests()` method with pagination support (handles 100+ PRs)
  - Added `GithubGitHostingAdapter::hasNextPage()` helper to parse GitHub API Link headers for pagination
  - `BranchListHandler` and `BranchCleanHandler` now use cached PR map for efficient lookups
  - Graceful fallback to per-branch API calls if bulk fetch fails
  - Maintains backward compatibility and handles edge cases (fork PRs, missing repo info)
  - 100% test coverage for new code paths

### Added
- Display technical error details from Git and API errors alongside user-friendly messages [SCI-41]
  - Created `GitException` and `ApiException` classes with `getTechnicalDetails()` method
  - `GitRepository::run()` now captures Git error output and throws `GitException` with technical details
  - `JiraApiClient` methods now throw `ApiException` with API response body and status code
  - `GithubGitHostingAdapter` methods now throw `ApiException` with API response details
  - Added `Logger::errorWithDetails()` method to display both user-friendly and technical error messages
  - All handlers now catch `GitException` and `ApiException` and display both messages using `errorWithDetails()`
  - Technical details are truncated to 500 characters to avoid overwhelming output
  - Error messages maintain backward compatibility with existing translations

### Fixed
- Fix branch deletion failures due to stale remote-tracking references [SCI-44]
  - `GitRepository::deleteBranch()` now accepts optional `$remoteExists` parameter to handle stale refs
  - When remote branch doesn't exist, stale remote-tracking refs are pruned before deletion
  - Added `GitRepository::deleteBranchForce()` method for force delete fallback
  - Added `GitRepository::pruneRemoteTrackingRefs()` method to remove stale refs
  - `BranchCleanHandler` and `DeployHandler` now handle deletion failures gracefully with force delete fallback
  - Branch deletion now works correctly even when remote branch was deleted externally (e.g., via GitHub UI)

### Added
- Add branch management commands: `branches:list` and `branches:clean` [SCI-40]
  - `stud branches:list` (alias `bl`) lists all local branches with status (merged, stale, active-pr, active)
  - `stud branches:clean` (alias `bc`) interactively cleans up merged/stale branches with `--quiet` option for non-interactive mode
  - Add `--clean` option to `stud deploy` to clean up merged branches after deployment
  - GitRepository methods: `getAllLocalBranches()`, `isBranchMergedInto()`, `getAllRemoteBranches()`
  - GithubGitHostingAdapter: `findPullRequestByBranch()` now accepts `state` parameter ('open', 'closed', 'all')
  - GithubGitHostingAdapter: `findPullRequestByBranchName()` helper method for finding PRs by branch name
  - BranchListHandler and BranchCleanHandler following ADR pattern
  - Protected branches (develop, main, master) are never deleted by `branches:clean`
  - All user-facing text uses TranslationService
  - Comprehensive unit and integration tests with 100% coverage

## [3.2.0] - 2026-01-13

### Added
- Add PHP extension validation and improve README with system requirements and token setup guide [SCI-39]
  - Added extension check in `JiraHtmlConverter::toMarkdown()` to validate XML extension before HTML to Markdown conversion
  - Added bootstrap extension validation listener in `castor.php` to check for required PHP extensions before command execution
  - Added `ext-xml` requirement to `composer.json` to document the dependency
  - Added System Requirements section to README.md with PHP version and extension requirements
  - Added PHP extension installation instructions for Ubuntu/Debian, Fedora/RHEL, and macOS
  - Added Token Setup Guide subsection to README.md Configuration section with detailed Jira and GitHub token instructions
  - Added troubleshooting entries for missing XML extension and token permission errors
  - Updated GitHub Actions workflow to explicitly include xml extension
  - Improved error messages in `SubmitHandler` to provide actionable guidance when XML extension is missing
  - Extension check gracefully falls back to original content when XML extension is unavailable
  - Extension check is skipped for whitelisted commands (config:init, help, main, cache:clear) to allow users to see help/init

## [3.1.0] - 2026-01-06

### Fixed
- Fix TypeError in Logger::askHidden() when Symfony returns null [SCI-38]
  - Changed Logger::askHidden() return type from `string` to `?string` to match Symfony's behavior
  - Changed Logger::ask() return type from `string` to `?string` to match Symfony's behavior (same root cause)
  - Symfony's askHidden() and ask() can return null when user presses Enter without input, cancels prompt (Ctrl+C), or runs in non-interactive mode
  - Updated method docblocks to document when null may be returned
  - InitHandler already handles null correctly via `?:` operator, so no changes needed there
  - Updated ItemTransitionHandler to handle null return from ask()
  - Added unit tests to verify null return scenarios for both ask() and askHidden()
- Fix missing commands and options in HelpService documentation [SCI-37]
  - Added `items:transition` command (alias: `tx`) with optional `[<key>]` argument to help documentation
  - Added `branch:rename` command (alias: `rn`) with `--name` option and optional `[<branch>]` and `[<key>]` arguments to help documentation
  - Added `--sort` option (shortcut: `-s`) to `items:list` command in help documentation
  - Fixed README.md: corrected submit command alias from `stud sub` to `stud su` to match actual implementation
  - Enhanced usage example generation to skip optional arguments (wrapped in `[...]`) in examples while keeping them in command signatures
  - Added support for `<value>`, `<name>`, and `<branch>` argument types in option examples
  - Added translation key `help.option_branch_rename_name` to all supported languages
  - Updated HelpServiceTest to include new commands in test coverage

## [3.0.0] - 2025-12-18

### Added
- Add HTML-to-Markdown conversion for Pull Request descriptions in `stud submit` command [SCI-36]
  - PR descriptions are automatically converted from Jira's HTML format to Markdown for better readability on GitHub
  - Conversion preserves formatting: headings, lists, code blocks, and links are correctly converted
  - Conversion handles Jira-specific HTML artifacts (broken tags, HTML entities, spans) gracefully
  - If conversion fails, PR description falls back to raw HTML (existing behavior preserved)
  - CLI display (`stud sh`) continues to use plain text description (no changes to CLI output)
  - Added `league/html-to-markdown` package dependency
  - Added verbose logging for conversion success/failure scenarios
  - Full test coverage with unit tests for conversion method
- Add `stud items:takeover` command (alias: `stud to`) to take over issues from other users [SCI-34]
  - Command prioritizes remote branches over local branches
  - If multiple remote branches found, command lists them and lets user choose
  - If single remote branch found, command auto-selects it after confirmation
  - Command switches to existing local branch if found
  - Command creates local tracking branch from remote if remote exists but local doesn't
  - Command shows branch status (behind/ahead/sync) compared to remote and develop
  - Command warns if branch is based on different base branch than expected
  - Command warns if local branch has diverged from remote (has local commits)
  - Command pulls from remote (with rebase) if behind and no local commits
  - If no branches found, command prompts user to start fresh (calls items:start)
  - If user is already on target branch, command skips checkout and only checks status
  - Command displays comprehensive success message with branch status
  - Added new GitRepository methods: `switchBranch()`, `switchToRemoteBranch()`, `findBranchesByIssueKey()`, `getBranchStatus()`, `isBranchBasedOn()`, `pullWithRebase()`
  - Updated ItemStartHandler to handle existing branches (switches instead of failing)
  - Added translation keys for takeover handler in all supported languages
  - Full test coverage with unit tests following project conventions
  - Updated README.md with command documentation and usage examples
- Add `stud branch:rename` command (alias: `stud rn`) to rename branches with optional Jira key or explicit name [SCI-35]
  - Command accepts optional branch name parameter (defaults to current branch)
  - Command accepts optional Jira key parameter to regenerate branch name (like `stud start`)
  - Command accepts `--name` option for explicit branch name (no prefix added)
  - Command validates new branch name doesn't already exist (local and remote)
  - Command validates explicit branch name follows Git naming rules
  - Command handles local-only branches (renames local, informs about missing remote)
  - Command handles remote-only branches (prompts to rename remote only, default yes)
  - Command checks branch synchronization before renaming remote
  - Command prompts to rebase if local is behind remote (default yes, bypass if `--quiet`)
  - Command handles rebase failures gracefully with helpful suggestions
  - Command renames both local and remote branches when both exist
  - Command detects associated Pull Request (if GithubGitHostingAdapter available)
  - Command attempts to update PR head branch via GitHub API (may not be supported by GitHub)
  - Command adds comment to PR explaining the rename
  - Command handles PR update failures gracefully (warns but continues)
  - Command shows confirmation message with current/new names and actions
  - Command asks for confirmation (default yes, bypass if `--quiet`)
  - Command suggests creating PR if none exists after rename
  - Added new GitRepository methods: `renameLocalBranch()`, `renameRemoteBranch()`, `getBranchCommitsAhead()`, `getBranchCommitsBehind()`, `canRebaseBranch()`
  - Added new GithubGitHostingAdapter method: `updatePullRequestHead()`
  - Added translation keys for branch rename handler in all supported languages
  - Full test coverage with unit tests following project conventions
  - Updated README.md with command documentation and usage examples

## [2.9.0] - 2025-12-15

### Added
- Create Response classes and ViewConfig infrastructure for Responder pattern [SCI-30]
  - Created Response base classes: `ResponseInterface` and `AbstractResponse`
  - Created specific Response classes: `FilterShowResponse`, `ItemListResponse`, `ItemShowResponse`, `ProjectListResponse`, `SearchResponse`
  - All Response classes use static factory methods (`success()` and `error()`) and are final (DTOs)
  - Created ViewConfig infrastructure: `ViewConfigInterface`, `TableViewConfig`, `PageViewConfig`
  - Created supporting value objects: `Column`, `DefinitionItem`, `Section`, `Content`
  - `TableViewConfig` supports conditional column visibility (e.g., Priority column) and column formatters
  - `PageViewConfig` supports sections with definition lists and content blocks
  - All classes include `declare(strict_types=1);` and explicit type hints
  - Comprehensive unit tests with 100% coverage
  - Updated README.md with Responder pattern architecture documentation

### Changed
- Refactor simple table-based handlers to use Responder pattern [SCI-31]
  - Refactored `FilterShowHandler`, `SearchHandler`, `ItemListHandler`, and `ProjectListHandler` to return Response objects instead of handling IO directly
  - Created corresponding Responder classes: `FilterShowResponder`, `SearchResponder`, `ItemListResponder`, `ProjectListResponder`
  - All Responders use `TableViewConfig` for consistent table rendering with conditional column visibility
  - Updated `castor.php` task functions to orchestrate Handler → Responder flow
  - Handlers now contain pure domain logic (no IO dependencies)
  - Responders handle all presentation logic (sections, error messages, table rendering)
  - All handler tests refactored to test pure domain logic (no IO mocking)
  - Comprehensive responder tests with 100% coverage
  - Maintains existing behavior: error handling, empty state handling, verbose output, priority column conditional display
- Refactor complex handlers (ItemShowHandler, StatusHandler) to use Responder pattern [SCI-32]
  - Refactored `ItemShowHandler` to return `ItemShowResponse` instead of handling IO directly
  - Created `ItemShowResponder` with definition list display and description section parsing
  - Extracted description parsing logic to `DescriptionFormatter` service for reusability
  - `DescriptionFormatter` handles section parsing, content sanitization, and checkbox list formatting
  - `ItemShowResponder` displays issue details using definition lists and formatted description sections
  - All description parsing behavior preserved (section dividers, checkbox lists, content formatting)
  - Updated `castor.php` `items_show()` function to use Handler → Responder pattern
  - All handler tests refactored to test pure domain logic (no IO mocking)
  - Comprehensive responder and service tests with 100% coverage
  - `StatusHandler` evaluated and kept as-is: it's a simple dashboard view (~60 lines) that combines Jira, Git, and local status in a unique format that doesn't fit the standard table/page pattern. Refactoring would add complexity without architectural benefit.

## [2.8.0] - 2025-12-12

### Added
- Add `stud items:transition` command to transition Jira work items [SCI-27]
  - New command `stud items:transition` (alias: `stud tx`) to transition a Jira work item to a different status
  - Command accepts optional `<workItemKey>` argument
  - When key is not provided, command attempts to detect from current Git branch name
  - When key is detected from branch, command asks for user confirmation before proceeding
  - When key is not detected, command prompts user to enter a Jira work item key
  - Command validates key format and shows error for invalid format
  - Command fetches and displays all available transitions for the issue (no filtering)
  - Command allows user to select a transition from available options
  - Command applies the selected transition to the issue
  - Command does NOT auto-assign the issue (only transitions)
  - Command does NOT cache transition IDs (always shows all available transitions)
  - Command handles errors gracefully (issue not found, no transitions, API errors)
  - Added translation keys for transition handler in all supported languages
  - Full test coverage with unit tests following project conventions
- Added `--sort` option (alias `-s`) to `stud items:list` command to sort results by Key or Status (case-insensitive)

### Added
- Add Priority and Jira URL columns to stud filters:show command [SCI-28]
  - Enhanced `stud filters:show` command to display Priority and Jira URL columns
  - Priority column is conditionally displayed only when at least one issue has a priority assigned
  - Column order: Key, Status, Priority (conditional), Description, Jira URL
  - Priority column shows priority name (e.g., "High", "Medium", "Low") when available, empty string when not available (when column is visible)
  - Jira URL column displays full URL in format: {JIRA_URL}/browse/{key}
  - Added priority field to WorkItem DTO
  - Updated JiraApiClient to fetch and map priority field from Jira API
  - Added translation keys for priority, description, and jira_url in all supported languages
  - Full test coverage with unit tests following project conventions
- Add filters:list command to display Jira filters [SCI-26]
  - New command `stud filters:list` (alias: `stud fl`) to list all available Jira filters
  - Displays filters in a table format with Name and Description columns
  - Filters are sorted by name in ascending order (case-insensitive)
  - Handles empty results and API errors gracefully
  - Added translation keys for filter list handler in all supported languages
  - Full test coverage with unit tests following project conventions
- Add filters:show command to retrieve Jira issues by filter name [SCI-25]
  - New command `stud filters:show <filterName>` (alias: `stud fs`) to retrieve issues from saved Jira filters
  - Generates JQL query `filter = "<filterName>"` and reuses existing search infrastructure
  - Updated SearchHandler to return int (0 for success, 1 for error) for consistency with other handlers
  - Added translation keys for filter show handler in all supported languages
  - Full test coverage with unit tests following project conventions

## [2.7.1] - 2025-12-08

### Added
- Implement mandatory config check on command execution [SCI-23]
  - Added global pre-execution check that aborts non-whitelisted commands when config file is missing
  - Commands `config:init`, `help`, `main`, `update`, and `cache:clear` are whitelisted and work without config
  - Displays clear warning message instructing users to run `stud config:init` when config is missing
  - Commands exit with error code 1 when config is required but missing
- Harden stud config:init by disabling external checks and adding system locale detection [SCI-24]
  - Excluded config:init command from global update checking mechanism to prevent network delays
  - Added system locale detection from LC_ALL and LANG environment variables
  - Falls back to 'en' if locale detection fails or language is not supported
  - Ensures config:init completes quickly without external network calls

### Fixed
- Resolve infinite loop/segfault on first run by fixing circular dependency in config initialization [SCI-22]
  - Updated `_get_translation_service()` to check config file existence before calling `_get_config()`
  - Prevents circular dependency when config file doesn't exist during first run
  - Defaults to 'en' locale when config file is missing, avoiding infinite recursion

## [2.7.0] - 2025-12-01

### Added
- Implement automatic Semantic Versioning (SemVer) bumping in 'stud release' [SCI-21]
  - Added `--major` (`-M`), `--minor` (`-m`), and `--patch` (`-p`) flags for automatic version bumping
  - Version argument is now optional when using SemVer flags
  - Default behavior: patch increment when no flags or version provided
  - Mutually exclusive flag validation to prevent conflicts
  - Version calculation based on current version from `composer.json`

## [2.6.2] - 2025-12-01

### Fixed
- Fix `JiraApiClient::assignIssue` unassigning tickets by implementing required `/myself` lookup [SCI-19]
  - Added `getCurrentUserAccountId()` method that calls `/rest/api/3/myself` endpoint to retrieve the authenticated user's accountId
  - Updated `assignIssue()` to use the retrieved accountId instead of passing `null` when assigning to current user
  - Implemented caching to ensure the `/myself` API call is executed only once per application lifecycle

## [2.6.1] - 2025-11-28
### Added
- Integrate PHP-CS-Fixer and PHPStan for automated code quality enforcement [SCI-18]
  - PHP-CS-Fixer configuration (`.php-cs-fixer.dist.php`) enforces PSR-12 code style
  - PHPStan configuration (`phpstan.neon.dist`) set to Level 7 minimum for strict type checking
  - Both tools added as require-dev dependencies in `composer.json`

## [2.6.0] - 2025-11-28

### Added
- Add comprehensive Project Quality Metric Blueprint to CONVENTIONS.md [SCI-18]
  - Complexity metrics: Cyclomatic Complexity ≤ 10, CRAP Index ≤ 10, NPath ≤ 200, Nesting Depth ≤ 3
  - Cohesion metrics: LCOM4 ≤ 2
  - Size metrics: Class ≤ 400 lines, Method ≤ 40 lines
  - Signature metrics: Class Properties ≤ 10, Method Arguments ≤ 4
  - Type safety rules: strict typing, explicit type hints, DocBlock requirements
- Add `stud flatten` command (alias: `stud ft`) to automatically squash all `fixup!` and `squash!` commits into their target commits [SCI-16]
  - Performs non-interactive rebase with autosquash, eliminating manual rebase editing
  - Fails gracefully if working directory has uncommitted changes
  - Warns user that history will be rewritten (requires `stud please` push afterward)
- Add `stud cache:clear` command (alias: `stud cc`) to clear the update check cache file [SCI-17]
  - Forces a version check on the next command execution without waiting 24 hours
  - Useful for maintainers and developers testing the update workflow
  - Reports success if cache file is deleted or already clear

### Changed
- Replace custom `slugify()` method in `ItemStartHandler` with Symfony's `AsciiSlugger` directly [SCI-12]
  - Uses the same underlying component that Castor's `slug()` function uses, providing consistency and simplicity
  - Removes dependency on Castor container initialization

## [2.5.1] - 2025-11-28

### Changed
- Refactor AI.md into four-phase development protocol (Investigate and Plan, Execution and Documentation, Project Integrity and Commit, Summarize and Conclude) with enforced planning, complexity assessment, and 100% code coverage verification [SCI-15]
- Update CONVENTIONS.md with measurable code quality thresholds: maximum Cyclomatic Complexity of 10 per method and maximum CRAP Index of 10 per class [SCI-15]
- Add dependency isolation rules to CONVENTIONS.md: all service dependencies (Handlers, Providers, Repositories) must be mocked in unit tests; real service instances are forbidden [SCI-15]
- Refactor `stud update` verification to use GitHub API digest property instead of external checksum files [SCI-14]
  - Removed logic for fetching external `.sha256`, `.sha256sum`, and `checksums.txt` files
  - Now extracts digest directly from the PHAR asset's JSON object in GitHub API response
  - Calculates SHA-256 hash of downloaded file and compares against API digest

### Added
- Add user override option for `stud update` verification failures [SCI-14]
  - When hash mismatch or missing digest is detected, user is prompted to continue or abort
  - User can override verification failure to proceed with installation (useful for hotfix/dev scenarios)
  - Default behavior is to abort on verification failure for security

## [2.5.0] - 2025-11-27

### Added
- Add `stud pr:comment` (alias `pc`) command to post comments to active Pull Requests with STDIN support for automation workflows [SCI-10]
- Add dynamic 'In Progress' transition support to `stud items:start` command with project-specific caching [SCI-11]
  - Automatically assigns issue to current user and transitions to 'In Progress' when enabled
  - Interactive transition selection on first run per project
  - Caches transition ID in `.git/stud.config` for future use
  - Adds `JIRA_TRANSITION_ENABLED` configuration flag in `stud config:init`

### Changed
- Improve `stud items:show` command to display description in dedicated sections with automatic text sanitization and divider detection [SCI-8]

### Fixed
- Remove brittle statusCategory filtering from `stud items:start` transition lookup to show all available transitions instead of filtering by 'in_progress' status category [SCI-13]

## [2.4.1] - 2025-11-25

### Removed
- Rem coverage folder that was mistakenly add by AI.

## [2.4.0] - 2025-11-25

### Added
- Add `stud help <command>` to display detailed help for a specific command, with support for command aliases [SCI-7]
- Add `--info` (`-i`) option to `stud update` command to preview changelog without downloading [SCI-6]

## [2.3.0] - 2025-11-24

### Added
- Add `--labels` option to `stud submit` command to apply labels to Pull Requests with interactive validation and creation of missing labels [SCI-5]
- Add `--draft` (`-d`) option to `stud submit` command to create Draft Pull Requests on GitHub [SCI-4]
- Display CHANGELOG diff and flag breaking changes during `stud update` [SCI-3]

### Fixed
- Fix CHANGELOG.md to document missing changes in version 2.1.5

## [2.2.0] - 2025-11-20

### Added
- Prepend clickable Jira issue link to Pull Request description when using `stud submit` [SCI-1]
- Add `init` alias for `config:init` command [TPW-56]
- Add interactive shell auto-completion setup prompt at the end of `config:init` command [TPW-56]
- Automatically detect user's shell (bash or zsh) and provide installation instructions for shell completion [TPW-56]

### Breaking
- Rename command `issues:search` to `items:search` for consistency with other item-related commands (alias `search` remains unchanged) [SCI-2]

## [2.1.5] - 2025-11-13

### Fixed
- Fix segfault issue during PHAR execution by moving version check to a function called after initialization
- Fix segfault issue by implementing a more defensive approach to version checking

## [2.1.4] - 2025-11-13

## [2.1.3] - 2025-11-13

## [2.1.2] - 2025-11-13

### Fixed
- Fix "Undefined constant" error during PHAR build by replacing global `const` declarations with `define()` function calls [TPW-55]

## [2.1.1] - 2025-11-13

### Fixed
- Fix "Undefined constant" error during PHAR build by replacing global `const` declarations with `define()` function calls [TPW-55]

## [2.1.0] - 2025-11-13

### Added
- Implement internationalization (i18n) support with translation files for 8 languages: English (en), French (fr), Spanish (es), Dutch (nl), Russian (ru), Greek (el), Afrikaans (af), and Vietnamese (vi) [TPW-53]
- Add language selection prompt to `stud config:init` command (defaults to English)
- Add `TranslationService` to handle all user-facing messages
- All user-facing strings (success, error, warning, note, text, section messages) are now translatable
- Translation files are PHAR-safe and located in `src/resources/translations/`
- Add proactive, non-blocking version check at application bootstrap that silently checks for updates every 24 hours and displays a warning message at the end of command execution if a new version is available [TPW-54]
- Add `VersionCheckService` to handle version checking logic with file-based caching

### Changed
- Refactor all handlers to use `TranslationService` for output messages
- Update `stud commit` command to display prompts in user's selected language while maintaining English commit messages (per Conventional Commits standard)
- All error messages and user feedback now respect the user's language preference from config

## [2.0.1] - 2025-11-13

### Fixed
- Fixed `stud update` command failing with "Could not find composer.json" when run from PHAR. The command now uses the `APP_REPO_SLUG` constant (baked into the PHAR during build) instead of reading composer.json at runtime.

## [2.0.0] - 2025-11-13

### Added
- chore: Docs create convention for development standards [TPW-49] (#25)
### Changed
- Refactored entire codebase to align with new CONVENTIONS.md for testability and reliability. All injectable service classes are no longer final, complex private methods are now protected for direct testing, and all unit tests now test intent (behavior, return values, exceptions) rather than specific output text strings.
- chore: Docs Update and rename GEMINI markdown to AI markdown [TPW-50] (#26)
- fix: Update command must use composer name [TPW-48] (#24)

## [1.1.3] - 2025-11-13
### Added

- Add `stud update` command (alias: `stud up`) to check for and install new versions of the tool automatically.
- Add `getLatestRelease()` method to `GithubGitHostingAdapter` service for fetching the latest GitHub release.
- Add "Updating" section to README.md with instructions for using `stud update`.

### Changed

- Update README.md installation guide to recommend user-owned installation path (`~/.local/bin/`) for seamless updates without `sudo`.
- Move global installation method (`/usr/local/bin/`) to "Alternative Installation" section with note about requiring `sudo` for updates.

## [1.0.4] - 2025-11-12

### Added

- GitHub Action to automatically build and release `stud.phar` on new version tags.
- CI: Implement automatic PHPUnit tests and coverage reporting on Pull Requests.
- Add `getRepositoryOwner()` and `getRepositoryName()` methods to `GitRepository` service for dynamic repository detection.

### Changed

- Update `items:list` command to use `statusCategory` for JQL queries, providing more flexible filtering.
- **[BREAKING]** Remove `GIT_REPO_OWNER` and `GIT_REPO_NAME` from global configuration - repository details are now automatically detected from git remote.
- Refactor `config:init` command to no longer prompt for repository owner and name.
- Update `submit` command to dynamically detect repository owner and name from git remote at runtime.

### Fixed

- Fix `submit` command GitHub API error by properly formatting the `head` parameter with repository owner prefix (e.g., `owner:branch`) when creating pull requests.

## [1.0.0] - 2025-11-06

### Added
- Implement `release` and `deploy` commands to automate the release process.
- Centralize application metadata in `composer.json`.
- Add `dump-config` script to generate `config/app.php`.
- Add `config/constants.php` to define global constants.

### Changed
- Refactor `castor.php` to use the new constants.
- Update `ItemStartHandler` to use the new `GitRepository` methods.

### Added
- Create PHPUnit test suite for the application.
- Refactor commands to be more testable.
- Add `--message` (`-m`) flag to `commit` command to bypass the interactive prompter.
