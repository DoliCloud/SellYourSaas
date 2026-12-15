---
name: skill-doli-process-pr
description:
  Process the open pull requests of the current branch one by one with an AI agent - review, comment a blocking problem or update a branch not mergeable.
  Use when the user asks to process, handle, triage or go through the PRs (pull requests) in a loop, or to "traiter les PR".
license: MIT
user-invocable: true
---

# Skill: Process the pull requests of this repository one by one (AI agent loop)

Repository: the GitHub repository of the remote `origin` (`DoliCloud/SellYourSaas`). Development branch: `master`.
Stable branches, if any, are named `x.y` (none currently, check with `git branch -r`).
This skill uses the `gh` CLI, and `skill-doli-code-review` for the code review.
The repository has currently no CI check of the code (the `phan` job of `.github/workflows/ci.yml` is disabled): if one is added,
align this skill on the `skill-doli-process-pr` of Dolibarr (choices f), r) and b), action
**Push a complementary commit**).


## Rules

- Text published on GitHub (comments, commit messages) is **in English**, short and friendly.
  Answers to the user stay in the user's language.
- **Before each action, ask for confirmation** (show the exact comment text
  that will be published). The only exception is the action **Update branch**, run without confirmation.
- Never publish the details of an unfixed security vulnerability in a public comment: warn the
  user and suggest the private channel (GitHub Security Advisory) instead.
- Never merge, approve, close or label a PR in this loop, unless the user explicitly asks for it
  (choosing **m) Merge** or **c) Close** is such an explicit request).
- Remember the PR already proposed during the session (processed or skipped) so they are never
  proposed twice.
- To filter JSON output, write the Python filter into a temporary script file in the scratchpad
  directory and run it with `python3 -I script.py`, rather than a one-liner full of escaped quotes.


## Main loop

1. Get the current branch: `git branch --show-current` (e.g. `master`). Remember it
   to come back to it after each PR.
2. List the open PRs targeting this branch, oldest first, draft PRs excluded.
   PRs with the label `PR to fix or conflict to solve` that are in conflict (`mergeable`
   is `CONFLICTING`) are excluded too: the author already has to solve the conflict.

   ```bash
   gh pr list -R DoliCloud/SellYourSaas --base BRANCH --state open --limit 200 \
     --json number,title,author,url,isDraft,createdAt,labels,mergeable \
     --jq '[.[] | select(.isDraft | not) | select(([.labels[].name] | index("PR to fix or conflict to solve")) and .mergeable == "CONFLICTING" | not)] | sort_by(.createdAt) | .[] | "#\(.number) \(.author.login) - \(.title) \(.url)"'
   ```

   The `mergeable` value returned by the list can be `UNKNOWN` (not computed yet by GitHub): when
   taking such a PR at step 3, check `mergeable` again with `gh pr view` and skip the PR if it has the
   label and is `CONFLICTING`.

3. Take the oldest PR not yet proposed in this session. Display its number, title, author,
   **link**, its **mergeable status** (mergeable / not mergeable, from `mergeable` and
   `mergeStateStatus`) and the status of its checks, if any (OK / running / error),
   using `gh pr view N -R DoliCloud/SellYourSaas --json baseRefName,createdAt,changedFiles,labels,mergeable,mergeStateStatus,statusCheckRollup`
   (keep only the latest run of each check).
   This loop is mostly run from a **smartphone**: do NOT use the AskUserQuestion tool (its links
   are neither clickable nor copyable) and do not open a browser with `xdg-open`. Display the PR in
   a normal text message. Start the message with the PR number and title (e.g. `**#N - Title**`),
   then give the links as Markdown links, so they are clickable:
   - PR link, followed by the target branch of the PR in parentheses (`baseRefName`), e.g.
     `- PR : [https://github.com/DoliCloud/SellYourSaas/pull/N](https://github.com/DoliCloud/SellYourSaas/pull/N) (master)`
   - Always give the link to the diff of the files, whatever the mergeable and CI status, with the
     number of modified files in parentheses in its label (`changedFiles` of `gh pr view`), e.g.
     `- Diff des fichiers (3) : [https://github.com/DoliCloud/SellYourSaas/pull/N/files](https://github.com/DoliCloud/SellYourSaas/pull/N/files)`

   Then, in this order: one line with the creation date of the PR (`createdAt`) and its author,
   e.g. `- Création : 2026-11-10 - login`, then one line with the labels of the PR (`labels`,
   comma-separated), e.g. `- Tags : PHP 8, bug` (use `- Tags : -` when the PR has no label),
   then the mergeable status and the CI status.
   When the PR is not mergeable, or the CI is in error,
   put the ❌ emoji at the start of the value of that line (e.g. `- CI : ❌ erreur`).

   End the message with the choices below and wait for the user to reply with a letter:
   - **a) Analyze**. When the current branch is not `master` (stable branch, if any) and the PR is mergeable
     with no check in error, this choice becomes **a) Analyze code and comments and check if it is already fixed in master (must
     be a backport in this case)**.
   - **m) Merge** → proposed as soon as the PR is mergeable and no check is in error: checks still
     running (QUEUED, IN_PROGRESS, PENDING) do not block the choice, the merge does not wait for
     them. Run the action **Merge**, then go back to step 3 with the next PR.
   - **n) Next one** → go back to step 3 with the next PR.

   When **m)** is not proposed, keep the same letters (a, n) so that a letter always
   means the same choice. There is no Stop choice: when the user asks to stop, go back to the
   initial branch if needed and give a short summary of the session (PRs processed and actions done).
4. If **a)**, run the "Process a PR" procedure below. At its end, after the verdict, do not move
   to the next PR on your own: propose again the choices for the same PR, **m) Merge** (only if it
   is still mergeable, without any check in error) and **n) Next one**, and wait for the user's answer.
5. When the list is empty, say so and stop.


## Process a PR

Collect the PR state:

```bash
gh pr view N -R DoliCloud/SellYourSaas --json number,title,body,author,baseRefName,headRefName,headRefOid,headRepository,headRepositoryOwner,maintainerCanModify,mergeable,mergeStateStatus,statusCheckRollup,files
gh pr checks N -R DoliCloud/SellYourSaas
```

For `statusCheckRollup`, keep only the latest run of each check (re-runs and matrix jobs add
several runs of the same check).
GitHub Actions checks have a `.name/.conclusion`, external statuses a `.context/.state`.
Checks still running (`PENDING`, `IN_PROGRESS`, `QUEUED`) are not errors: tell the user.

Then apply the first matching case:

### Case 1 - The PR is not mergeable

`mergeable` is `CONFLICTING` or `mergeStateStatus` is `BEHIND` / `DIRTY`:
run the action **Update branch** (no confirmation).

### Case 2 - There is a CI error

A check is in error (if checks were added to the repository): report it to the user, propose the
action **Comment** if the author must do something, otherwise end the procedure.

### Case 3 - No CI error: review

1. Get the diff: `gh pr diff N -R DoliCloud/SellYourSaas`.
2. Identify the type of the PR from the title prefix and adapt the review:
   - `FIX`: the fix is the right one, minimal, on the right branch (oldest affected stable branch if any, else `master`),
     with no new feature or refactoring mixed in.
   - `NEW`: target branch is `master`, feature is consistent with Dolibarr modular architecture,
     translations in `en_US` only, SQL migration files if the database structure changes.
   - `SEC`: the fix closes the vulnerability completely (check other entry points).
   - `QUAL`, `PERF`, `UXUI`, `CLOSE`: no change of behaviour except the one announced.
3. Review the code with the `skill-doli-code-review` skill (rights, `GETPOST` filters, output
   escaping, SQL escaping, CSRF tokens, PHP compatibility of the target branch...).
4. If the base branch is not `master` (stable branch, if any), check whether the bug is already fixed in `master`:
   `git fetch origin master`, then compare the lines changed by the PR with the same code in
   `origin/master` (`git show origin/master:FILE`), and look for the master fix
   (`git log origin/master -S'...' -- FILE`, the issue number, or "backport of #NNN" in the PR body).
   - Not fixed in `master`: no backport needed, go on with the review.
   - Fixed in `master` in the same way: tell the user that the PR **is a backport** and give the
     master fix (PR number or commit), then go on with the review.
   - Fixed in `master` in a different way: report both fixes to the user, show the exact text of
     the closing comment (see the action **Close as not qualified for maintenance branch**), and
     propose **c) Close the PR with the label "Not qualified" and a
     comment** or **n) Next one**. Wait for the user's answer (the review stops here).
5. If the PR is a **code change that depends on a database structure change not yet validated** (the
   code uses columns or tables that do not exist on the base branch, and the diff contains no file
   of `sql/`, so the structure change lives in another PR not merged, or does not
   exist): check the base branch (`git show origin/BRANCH:sql/TABLE.sql`),
   show the user the exact text of the closing comment (see the action **Close because of a
   structure change not yet validated**), and propose **c) 🟢 Close the PR with a comment** or
   **n) Next one**. Wait for the user's answer (the review stops here).
6. Give the user a short verdict: OK / minor remarks / **serious problem**.
7. If a **serious problem** is found (security vulnerability, blocking bug, data loss, regression,
   broken upgrade): run the action **Comment** to describe the problem.
   For minor remarks, only report them to the user.


## Actions

### Comment (confirmation required)

1. Write a short comment in English: the problem, the `file:line` involved, and a suggested fix.
   For a security vulnerability, do not give the exploitation details in public.
2. Show the exact text to the user and wait for approval (the user can amend it).
3. Publish: `gh pr comment N -R DoliCloud/SellYourSaas --body-file FILE` (file in the scratchpad
   directory).

### Merge (the choice m) is the confirmation)

1. Check again that the PR is still mergeable, with the same `headRefOid` as the one
   displayed (a new commit may have been pushed meanwhile) and that no check is in error.
   Otherwise, tell the user and do not merge.
   Do **not** wait for the checks still running (QUEUED, IN_PROGRESS, PENDING):
   merge right away, the CI of the merge commit will report a failure if any.
2. Merge with a merge commit, as done for the other PRs of the project:

   ```bash
   gh pr merge N -R DoliCloud/SellYourSaas --merge --match-head-commit HEADREFOID
   ```
3. Report the result to the user (merged, or the error returned by GitHub), then go back to
   step 3 with the next PR.

### Close as not qualified for maintenance branch (the choice c) is the confirmation)

1. The comment, in English, shown to the user before the choice c), says that the bug is already
   fixed in `master` (give the PR number or commit), and that when a fix for a maintenance branch
   already has a fix in `master`, it must be designed as a backport of the `master` fix (same
   code), so the branches stay consistent; the contributor can submit such a backport instead.
2. Add the label, publish the comment (file in the scratchpad directory), then close the PR:

   ```bash
   gh api -X POST repos/DoliCloud/SellYourSaas/issues/N/labels -f "labels[]=Not qualified"
   gh pr comment N -R DoliCloud/SellYourSaas --body-file FILE
   gh pr close N -R DoliCloud/SellYourSaas
   ```
3. Report the result to the user, then go back to step 3 with the next PR.

### Close because of a structure change not yet validated (the choice c) is the confirmation)

1. The comment, in English, shown to the user before the choice c), says that the code depends on a
   database structure change that has not been validated yet (not merged into the base branch), that
   a PR can not depend on a structure change not yet accepted, and that the contributor can submit
   the structure change first (a PR with the structure change only), then resubmit the code once it
   has been merged.
2. Publish the comment (file in the scratchpad directory), then close the PR:

   ```bash
   gh pr comment N -R DoliCloud/SellYourSaas --body-file FILE
   gh pr close N -R DoliCloud/SellYourSaas
   ```

3. Report the result to the user, then go back to step 3 with the next PR.

### Update branch (no confirmation)

Same action as the "Update branch" button of the GitHub interface:

```bash
gh api -X PUT repos/DoliCloud/SellYourSaas/pulls/N/update-branch -f expected_head_sha=HEADREFOID
```

If GitHub refuses because of a merge conflict, do not try to resolve it here: report it to the user
and propose the action **Comment** to ask the author to rebase and resolve the conflict.
If GitHub refuses because the branch is already up to date with its base branch (no new commit on the
base branch), tell the user.
