# Introduce CI Runner

Status: wontfix
Blocked by:

Search words: CI Runner, GitHub Actions / GitLab CI

A continuous-integration pipeline so later quality jobs (tests, static analysis, style checks) have a place to run on every change.

**Merge request will contain:** the pipeline config file only (GitHub Actions or GitLab CI, matching how the project is hosted).

## Comments

### Rejection

Declined Stage: CI Runner (tool: GitHub Actions / GitLab CI).

Reason: no remote git forge and no pipeline in this project; quality checks must run locally (e.g. via Docker), not in CI.
