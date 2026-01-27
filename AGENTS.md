# AGENTS.md

Project-aware guidance for agents working in this monorepo.

## Canonical Instructions

- Primary Laravel coding rules live in `app/AGENTS.md`.
- If this file conflicts with `app/AGENTS.md` for Laravel work, `app/AGENTS.md` wins.

## Monorepo Layout (Current)

- `app/`: Laravel 12 backend API + queue jobs + Reverb broadcasting.
- `frontend/`: TanStack React frontend (Vite, Tailwind v4, Biome, Vitest).
- `uncloud-api/`: Go service that proxies/control-planes uncloud via HTTP API.

## Important Reality Check

- Some root-level files are stale and still reference a non-existent `backend/` directory:
  - `README.md`
  - `Makefile`
  - `Dockerfile`
  - `.github/workflows/release.yml`
- Do not use those as source-of-truth for run/build commands unless explicitly asked.
- Prefer subproject manifests and code over root boilerplate docs.

## Domain Context

- Core backend entities are in `app/app/Models`:
  - `Workspace`, `Project`, `Environment`, `Service`, `Deployment`, `Cluster`, `Server`, `Provisioning`, `SshKey`, `CanvasNode`.
- Backend API routes are in `app/routes/api.php` under `/api/v1` and currently use `AuthenticateDummyUserMiddleware` in local/dev flows.
- Cluster orchestration flows through:
  - Laravel jobs (`app/app/Jobs/*`) for provisioning/deploy/update workflows.
  - Saloon connector (`app/app/Sdk/Uncloud/Uncloud.php`) via `UncloudCluster`.
  - Go `uncloud-api` service (`/health`, `/machines`, `/machines/provision`, `/services`, `/deploy`).
- Frontend route tree is file-based under `frontend/src/routes`, with most product UI under `_auth/_main/workspaces/...`.

## Working Agreement by Area

### Laravel (`/app`)

- Use Composer/npm scripts in `/app` as source of truth:
  - `composer dev`
  - `composer test`
  - `php artisan test --compact --filter=...` for targeted tests
  - `vendor/bin/pint --dirty` for formatting
- Backend tests use Pest; `tests/Feature` and `tests/Unit` run by default.
- E2E tests exist in `tests/E2e` and depend on Docker + `app/bin/ucind` + built uncloud-api binary at `uncloud-api/tmp/main`.

### Frontend (`/frontend`)

- Use pnpm scripts in `/frontend`:
  - `pnpm dev`
  - `pnpm build`
  - `pnpm test`
  - `pnpm check` (Biome checks)
- API client generation path:
  - `pnpm api` runs Laravel Scramble export from `/app` and regenerates frontend API client types.

### Go API (`/uncloud-api`)

- Use Go toolchain in `/uncloud-api`:
  - `go run .`
  - `go test ./...`
  - `go build -o tmp/main .`
- Runtime env vars include:
  - `UNCLOUD_API_PORT`
  - `UNCLOUD_API_KEY`
  - `UNCLOUD_SOCKET_PATH` or `UNCLOUD_TCP_ADDRESS`

## Generated Files (Do Not Hand-Edit)

- `frontend/src/routeTree.gen.ts` (TanStack Router generated)
- `frontend/src/api/*.gen.ts` (OpenAPI generated)
- `frontend/openapi.json` (generated artifact; refresh via `pnpm api`)

## Agent Expectations

- Pick a target subproject first (`app`, `frontend`, or `uncloud-api`) and run commands in that directory.
- Keep changes scoped; avoid unrelated cleanup.
- Add or update tests for behavioral changes, then run the smallest relevant test set.
- If behavior involves queues/provisioning, remember local correctness may depend on queue worker and uncloud-api availability.
