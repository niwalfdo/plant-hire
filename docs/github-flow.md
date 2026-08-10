# GitHub Flow

This repository follows [GitHub Flow](https://docs.github.com/en/get-started/using-github/github-flow): a lightweight branch-based workflow centred on `main`.

## Branches

| Branch | Purpose |
|---|---|
| `main` | Default branch. Always deployable. Protected. |
| `feature/*` | New functionality |
| `fix/*` | Bug fixes |
| `chore/*` | Tooling, docs, CI, dependency housekeeping |
| `docs/*` | Documentation-only changes |

Do **not** commit directly to `main` for normal development. Open a pull request instead.

## Day-to-day workflow

```bash
# 1. Start from an up-to-date main
git checkout main
git pull origin main

# 2. Create a short-lived branch
git checkout -b feature/customer-model

# 3. Commit focused changes
git add ...
git commit -m "Add customer domain model and migrations"

# 4. Push the branch
git push -u origin HEAD

# 5. Open a PR into main
gh pr create --fill

# 6. After review + green CI, merge the PR
# 7. Delete the feature branch (GitHub can do this on merge)
```

## Pull request expectations

- Target branch: `main`
- Keep PRs small and reviewable when practical
- Ensure CI is green (`.github/workflows/ci.yml`)
- Describe **why** the change exists and how to test it
- Do not include secrets, local `.env` files, or vendor/node_modules artefacts

## CI gates

Every push to `main` and every pull request runs:

1. Backend dependency install
2. Laravel Pint (check mode)
3. Backend tests
4. Frontend lint
5. Frontend type-check + production build

Deployment remains separate and is not part of this workflow yet.

## Naming examples

- `feature/equipment-api`
- `fix/health-endpoint-cors`
- `chore/bump-node-22`
- `docs/aws-deployment-notes`

## Protecting `main`

Recommended GitHub settings for `main` (Settings → Branches → Add rule):

- Require a pull request before merging
- Dismiss stale pull request approvals when new commits are pushed
- Require conversation resolution before merging
- Require status checks: `Backend`, `Frontend`
- Require branches to be up to date before merging
- Block force pushes and branch deletion

See [`.github/BRANCH_PROTECTION.md`](../.github/BRANCH_PROTECTION.md) for the exact `gh api` payload once GitHub CLI is authenticated (`gh auth login`).
