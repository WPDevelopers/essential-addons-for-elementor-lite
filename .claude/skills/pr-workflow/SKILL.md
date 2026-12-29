---
name: pr-workflow
description: Ship a change via a feature branch and pull request — never directly to the default branch. Use after any code change, fix, refactor, or docs update that needs to land on main. Branches are named `<card-number>` from the FluentBoards card. Commits go through the husky pre-commit hook (lint-staged); pushes go to the feature branch only; the PR body links back to the card. Hard refuses any push to main / master / trunk.
---

# PR Workflow

## When to Invoke

- After completing any change you intend to merge — fix, feature, refactor, docs, chore
- When the user says "open PR", "make a PR", "push and PR", "ship this"
- After a debug-widget fix is applied and verified
- Never invoke for local-only experiments the user hasn't asked to ship

## Required Inputs

FluentBoards card number · one-line change summary · whether `src/` was touched (build needed?) · whether shared Pro/Lite code changed (Pro coordination flag). Missing card number → ask before doing anything.

## Phase 1 — Pre-check

```bash
git status                           # working-tree state
git branch --show-current            # current branch
gh repo view --json defaultBranchRef --jq '.defaultBranchRef.name'   # default branch (don't assume "main")
gh auth status                       # confirm gh CLI logged in
```

If working tree is dirty with unrelated changes → stop, list them, ask: stash / branch / abandon. Don't bundle unrelated work into one PR.

## Phase 2 — Branch Setup

**Naming:** `<card-number>` — only the FluentBoards card number, nothing else. No slug, no type prefix.

| Example     | Valid?                |
|-------------|-----------------------|
| `1234`      | ✅                    |
| `1234-fix`  | ❌ slug not allowed   |
| `fix/1234`  | ❌ prefix not allowed |

**Branch creation:**
```bash
# If currently on default branch → create feature branch
git checkout -b <number>

# If already on a feature branch matching the card → continue
# If on a different feature branch → stop, ask the user which branch this work belongs to
```

## Phase 3 — Stage Selectively

```bash
git diff                              # review all unstaged changes
git diff --stat                       # file list with line counts
git add <specific-file> ...           # stage by name — never `-A` or `.`
git diff --cached                     # confirm staged diff matches intent
```

**Reject staging if you spot:** `.env`, `*.key`, `credentials*`, large unrelated binaries, OS artifacts (`.DS_Store`), or files outside the change's scope.

## Phase 4 — Build If Needed

If anything under `src/` was modified, **before commit**:

```bash
npm run build
```

Per [.claude/rules/asset-pipeline.md](../../rules/asset-pipeline.md), the repo tracks compiled assets. Source-only commit without build = drift on production.

After build, also stage the regenerated `assets/front-end/**/*.min.{css,js}` and `languages/*.pot` if they changed.

## Phase 5 — Commit Atomically

**Message format:**
```
<type>: <imperative summary, ≤72 chars>

<body — explain WHY, not WHAT (the diff already shows what)>

Refs: #<card-number>
```

**Types:** `fix`, `feat`, `refactor`, `docs`, `chore`, `perf`, `test`, `style`

**Husky pre-commit hook** runs `npx lint-staged`. If it fails:
1. Read the lint output
2. Fix the root cause (don't `--no-verify`)
3. Re-stage the corrected files
4. **New commit** — never `git commit --amend` after a hook failure (the failed commit didn't happen; amending would modify the *previous* commit, destroying its history)

## Phase 6 — Push the Branch

```bash
git push -u origin <number>     # first push
git push                        # subsequent pushes
```

**Hard refusal:** if the resolved branch name equals the default branch (main / master / trunk), do not push. Output:

```
REFUSED: Cannot push to default branch (<name>).
This skill enforces feature-branch-only workflow. Create a feature branch first.
```

Also refuse `git push --force` to any shared branch. `--force-with-lease` to your own feature branch is OK only with explicit user request.

## Phase 7 — Create the PR

### Title

`<type>(<area>): <summary> (#<issue>)`. The title always ends with the number of the GitHub issue it solves, for example `fix(adv-tabs): label the mobile layout switch by what it does (#1043)`. Several issues: `(#1043, #1045)`. If there is no issue number, ask for it. Only a release PR (`dev` into `master`) has none.

### Write the QA hand-off

QA tests from the PR body alone, so the body must say everything QA needs. Write it from the diff and from the callers of the changed code (read them; don't guess), not from memory.

- **Change from the user's side:** which widget, extension, setting or page behaves differently, before and after.
- **Setup:** plugins and versions (Lite only, Lite + Pro, older Pro with the new Lite when shared code changed), settings to turn on, data or API keys needed, cache to clear (EA dashboard > Tools > "Regenerate Assets", page cache or CDN).
- **Test steps:** one block per change. Give numbered steps and the expected result for each step.
- **Regression checks:** the normal use of every place that calls the changed code, so QA confirms nothing else broke.
- **Not tested by dev (QA must check):** everything the developer could not run, each with the reason. Typical items: real browsers and mobile, the Elementor editor and preview, multisite, third-party plugins or themes, payments or real external APIs, page cache or CDN, install from a zip, old data saved by earlier versions. Never leave this out silently: write "None" only if it is really none.
- **Risks to watch:** side effects found while fixing, and where a break would show.
- **Tested by dev:** what ran (e2e, unit, manual), where (wp-env, local site, browser) and the result.
- **Pass / fail:** what counts as a pass, and what to send back.

Use harmless test data only. Security fixes: the details go in the private PR only, never in a public PR, issue or comment.

```bash
gh pr create --title "<type>(<area>): <summary> (#<issue>)" --body "$(cat <<'EOF'
## Summary
- <1–3 bullets — what changed and why>

## QA Hand-off
**Change from the user's side:** <widget / setting / page; before → after>

**Setup:** <plugins + versions; settings; data / API keys; cache to clear>

**Test steps**
1. <step> → expected: <result>

**Regression checks**
- [ ] <caller / widget that uses the changed code: normal use still works>

**Not tested by dev (QA must check)**
- [ ] <item> (why dev could not test it)

**Risks to watch:** <side effects, where a break would show>

**Pass / fail:** <what counts as pass; what to send back>

## Tested by Dev
- [ ] <manual test step on http://localhost:8888>
- [ ] `npm run test:e2e` green
- [ ] Visually verified <widget / area> on test site

## Breaking Changes
<None — OR list with migration notes if hooks / control ids / rendered classes changed>

## Pro Repo Coordination
<None — OR: shared trait/class/hook touched. Pro PR: #XXXX>

## Related
- FluentBoards card: https://projects.startise.com/wp-admin/admin.php?page=fluent-boards#/boards/30 (card #<card-number>)
EOF
)"
```

After creation: return the PR URL to the user. Do not auto-assign reviewers, do not add labels (unless user asks).

## Hard "Never" Rules

| ❌ Never do | Why |
|------------|-----|
| `git push origin <default-branch>` | Skill's primary contract — feature-branch only |
| `git push --force` to a shared branch | Destructive, history rewrite for others |
| `git commit --no-verify` | Pre-commit hooks exist for a reason; failure = real lint/format issue |
| `git add -A` / `git add .` | Sensitive file leak risk |
| `git commit --amend` after a pushed commit | Rewrites shared history |
| `git config <anything>` | Per CLAUDE.md, never touch git config |
| Skip `npm run build` after `src/` change | Repo tracks compiled assets |
| Bundle unrelated changes into one PR | Hard to review, hard to revert |

## Edge Cases

| Situation | Handling |
|-----------|----------|
| User-uncommitted unrelated changes | Stop. List them. Ask: stash / commit-to-different-branch / abandon |
| Branch already exists on remote | Ask: continue on existing, or new branch with `-v2` suffix |
| Pre-commit hook fails | Show output, fix lint root cause, re-stage, **new commit** |
| Merge conflict during rebase | Stop. Show conflict files. User resolves manually — never auto-pick a side |
| `gh` not authenticated | `gh auth status` — instruct user to `gh auth login` |
| Card number unknown / not given | Refuse to create branch — ask the user; the FluentBoards link is the source of truth |
| Diff > 500 lines, mixed concerns | Suggest splitting into multiple atomic PRs before pushing |

## Operating Rules

1. **Default branch is sacred.** Hard refusal of any push there. No exceptions, including hotfixes — hotfixes still go through PR.
2. **Card number required.** Every branch name and PR `Related` section ties back to FluentBoards. No card → no branch.
3. **Pre-commit hooks honored.** Failure means fix the issue, not skip the hook.
4. **One PR, one logical change.** Mixed concerns → split before pushing.
5. **Branch name is card-number-only.** Slugs, prefixes, or any extra suffix are rejected.
