---
name: skill-doli-process-mails-vuln
description: Use when the user asks to process, triage, handle or fix the latest vulnerability report emails about the module SellYourSaas (inbox of security@dolicloud.com / security@dolibarr.org). The skill fetches the recent reports via the Gmail connector, keeps those that target the module SellYourSaas, identifies the affected module and version/branch, verifies the issue in the code, creates one fix Pull Request on the correct branch (master, or the current checkout branch if it is affected), with " - credit to [reporter name]" appended to the PR title, and prepares a reply draft to the reporter with the PR number and the target maintenance version when the fix is not on master.
---

# Vulnerability report emails for the module SellYourSaas

Process incoming vulnerability reports about the module SellYourSaas (GitHub repository
`DoliCloud/SellYourSaas`) and turn each confirmed one into a fix PR on the right branch,
with credit to the reporter.

Loading this skill at the user's request IS the explicit authorization required by
the project AGENTS.md to commit, push and open Pull Requests for these fixes.

## Step 1 - Fetch the latest vulnerability report emails

Use the Gmail connector (`tools.connector_gmail.search_threads` then
`get_thread` with `messageFormat: 'FULL_CONTENT'`). The reporting channels of
this repository are described in its `SECURITY.md`. Reports arrive as direct
emails with English subjects, or as GitHub security advisory notifications.
Search several queries and merge results, because subject wording varies:

```
subject:security newer_than:15d
subject:vulnerability newer_than:15d
subject:vulnérabilité newer_than:15d
to:security@dolicloud.com newer_than:15d
to:security@dolibarr.org newer_than:15d
from:notifications@github.com "DoliCloud/SellYourSaas" advisory newer_than:15d
```

Important:

- Reports can land in spam: pass `includeTrash: true` and add `in:anywhere` to
  the queries. A plain `subject:vulnérabilité` search misses the recent
  English-titled reports entirely.
- Dedupe by message id, sort by date descending.
- Exclude noise senders with a filter (fail2ban@, dolistore@, ahrefs, mailing
  list mirrors, password resets, etc.).
- A thread may contain several messages; take the newest message per report.

## Step 2 - Keep only the reports about this repository

The mailboxes `security@dolicloud.com` and `security@dolibarr.org` also receive reports about Dolibarr core and other module repositories. Keep a report only if it targets code of this repository:

- List the modules of this repository: the module SellYourSaas is at the root of the repository (PHP pages, `class/`, `myaccount/`, `public/`, `scripts/`, `ansible-py38/`, ...).
- A report matches when it names one of these modules, one of its directories
  or files (`myaccount/index.php`), its URLs or its classes.
- Reports about Dolibarr core (`htdocs/...` of the Dolibarr repository, core
  modules) or about another module repository are not for this repository:
  skip them and list them in the final summary as "not for this repository"
  (they are processed with the same skill from the right repository).

## Step 3 - Classify each report

For each email, read the full body and determine:

1. Is it a real vulnerability report? Skip questions ("Queries regarding
   Vulnerability Disclosure"), follow-ups ("Re: ..."), reward program
   solicitations and anything without a concrete flaw.
2. Is it in the scope of the `SECURITY.md` of this repository? (e.g. some
   repositories accept reports only on modules with a stable version, not
   `experimental` or `development`, see `$this->version` in
   `core/modules/modMyModule.class.php` of the module).
3. The reporter name (e.g. a `Reporter:` field, signature, or fall back to the
   sender name of the email address).
4. The affected module and version / branch: module version, Dolibarr version
   used for the test, affected commits, and any explicit "NOT affected"
   statements. This decides the target branch in Step 5.
5. The vulnerable code (file paths, endpoints, function names) and the
   proposed fix if any.

## Step 4 - Verify the issue in the code

- Before writing any fix, follow the project `AGENTS.md` and the
  `skill-doli-devmodule` conventions (search for existing functions, use
  CommonObject methods, hooks, GETPOST, restrictedArea, etc.).
- Confirm the flaw actually exists in the target branch: read the named files
  and lines. Reports are sometimes wrong or already fixed.
- If the report targets `master` but the local checkout is another
  branch, work on `master` code via a temporary git worktree or a
  separate checkout (see the `vibe:worktree` skill); do not commit
  `master` fixes from another branch.

## Step 5 - Decide the target branch

The development branch of this repository is `master`. This repository has currently no stable `x.y` branch (check with `git branch -r`), so fixes normally go to `master`.

| Affected branch (per report) | Action |
|---|---|
| `master` (or latest version of the module) | Create one fix PR against `master`. |
| A stable branch `x.y` older than `master` | Create one fix PR against the current checkout branch, **only if** the current checkout version is also affected (verify in code, do not trust the report alone). Otherwise do nothing for this report: skip it and say so in the summary. |
| Current checkout branch itself | Create one fix PR against the current checkout branch. |

Rules:

- One report = at most one PR = one single bug fix (AGENTS.md: a PR on a
  stable branch must contain exactly one bug fix, no refactoring).
- Never mix several reports into one PR.
- Never create a PR for a branch whose code is not affected.

## Step 6 - Implement the fix

- Follow the project `AGENTS.md` (tabs, Dolibarr wrappers for dates/strings/
  files, `$db` methods, `restrictedArea()`, CSRF tokens, escaping, no SQL in
  loops, only `mymodule/langs/en_US/*.lang`, etc.).
- For missing-authorization reports the usual fix is adding the proper
  `$user->hasRight(...)` check plus an object-access check (fetch the record
  and verify the caller may access it) before the action — mirror how the
  already-fixed sibling pages or endpoints of the same module do it.
- Keep the diff minimal.

## Step 7 - Create the PR

Use the `gh` CLI: push a branch, then `gh pr create --repo DoliCloud/SellYourSaas --base <target-branch>`.
If a git network operation fails with SSH, use the HTTPS fallback given in the
Git Workflow section of `AGENTS.md`.

PR title format:

```
SEC: <short description of the fix> - credit to <reporter name>
```

- `SEC` prefix because it fixes a security vulnerability (AGENTS.md Git
  Workflow). Keep the first line under 70 characters where possible.
- The suffix ` - credit to <reporter name>` is mandatory and always at the end
  of the title. Use the reporter's name from the report (e.g.
  ` - credit to Aditay Kumar`).
- Commit message: `FIX #<issue> ...` format if an issue number exists,
  otherwise `FIX <short description>`.
- PR description: short (under 80 lines), mention the module and the
  vulnerability (what, where, severity/CVSS when known), and end with:
  `Submitted with Mistral Vibe using AGENTS.md version <version>` (the version
  number at the top of AGENTS.md).
- Do not update the ChangeLog.

## Step 8 - Prepare a reply draft to the reporter

For each report that produced a PR, prepare a reply with
`tools.connector_gmail.create_draft`:

- `replyToMessageId` = the id of the report message, `to` = the reporter's
  email address, keep the original subject.
- Create the draft only — never send it. The user reviews and sends from Gmail.

Draft content (write in the language of the report, usually English):

1. Thank the reporter and confirm the vulnerability was validated and fixed.
2. Give the created PR number and URL.
3. If the fix is on `master`: say it will be included in the next
   release of the module, without promising a version number.
4. If the fix is NOT on `master` (PR targets a stable branch x.y): also
   state the target release version `x.y.z` where `z` = current maintenance
   version + 1. Example: branch `x.y`, latest maintenance release `x.y.4` ->
   announce `x.y.5`. Find the current maintenance version from the latest
   tag or release of the target branch or module (`git describe --tags --abbrev=0` or `$this->version` of `core/modules/modSellYourSaas.class.php`), not from a
   guess.
5. Mention that the reporter is credited in the PR description.

Skip this step for reports that were skipped (no PR): they get no reply, only
a note in the final summary.

## Step 9 - Track what was processed

- Keep a note of processed message ids in the session scratchpad so the same
  report is not processed twice in one session.
- When asked, the processed emails can be marked with a Gmail label
  (`connector_gmail.label_thread`, e.g. label "vuln-processed") — only do this
  if the user confirms, since it modifies the shared mailbox.

## Final summary

Report per email: reporter, affected module and version, target branch
decision (PR created / skipped because the current version is not affected /
not for this repository / not a real report), the PR URL, and the reply draft
created (or not, and why). If a report was skipped, say explicitly why.
