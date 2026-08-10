# Branch protection (main)

GitHub Flow expects `main` to be protected. Apply these settings in the GitHub UI or via authenticated `gh`:

**Repository → Settings → Branches → Add branch protection rule** for `main`:

- Require a pull request before merging
- Dismiss stale pull request approvals when new commits are pushed
- Require conversation resolution before merging
- Require status checks to pass before merging
  - Require branches to be up to date before merging
  - Required checks: `Backend`, `Frontend` (from `.github/workflows/ci.yml`)
- Do not allow force pushes
- Do not allow deletions

CLI alternative (after `gh auth login`):

```bash
gh api repos/niwalfdo/plant-hire/branches/main/protection \
  -X PUT \
  -H "Accept: application/vnd.github+json" \
  --input - <<'EOF'
{
  "required_status_checks": {
    "strict": true,
    "contexts": ["Backend", "Frontend"]
  },
  "enforce_admins": false,
  "required_pull_request_reviews": {
    "required_approving_review_count": 0,
    "dismiss_stale_reviews": true
  },
  "restrictions": null,
  "allow_force_pushes": false,
  "allow_deletions": false,
  "required_conversation_resolution": true
}
EOF
```
