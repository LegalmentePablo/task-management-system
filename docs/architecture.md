# Architecture overview

## Layers

```
HTTP request
    ↓
RequestSanitizerSubscriber (priority 4096)   ← rejects PATH_INFO attacks
    ↓
Symfony firewall (api / login)              ← stateless JWT verification
    ↓
RateLimiterSubscriber                        ← 60/min API, 5/min login
    ↓
Controller (App\Controller\Api\*)            ← thin, deserialise + delegate
    ↓
Service (App\Service\*)                      ← business rules, transactions
    ↓
Repository (App\Repository\*)                ← Doctrine ORM, query builders
    ↓
MariaDB / MySQL
```

## Authentication flow

1. `POST /api/auth/login` returns `{ token, refresh_token, user }`.
   - JWT is RS256-signed, 15 minute TTL.
   - Refresh token is base64url, 14 day TTL, stored hashed in `refresh_tokens`.
2. The frontend stores both in `localStorage` (the cookie variant is a
   one-line switch in `auth.js`).
3. Axios interceptor catches `401`, calls `/api/auth/refresh`, retries the
   original request. Concurrent 401s share a single in-flight refresh
   promise.
4. On `POST /api/auth/refresh` the previous token is revoked and a new
   pair is issued — token reuse leaves both tokens unusable.

## Authorisation

- `ROLE_USER` and `ROLE_ADMIN` are hierarchical (`security.yaml`).
- `App\Security\TaskVoter` decides per-task access (creator, assignee,
  admin override).
- Controllers use `#[IsGranted('ROLE_ADMIN')]` for admin-only endpoints
  and `denyAccessUnlessGranted(TaskVoter::EDIT, $task)` for resource
  access.

## Validation strategy

Each input surface owns a DTO with `#[Assert\*]` constraints. The
deserialiser (`App\Service\PayloadDeserializer`) builds the DTO and
runs `ValidatorInterface::validate()`. Controllers never inspect
`Request::getContent()` directly.

For path/query parameters, the controller builds the DTO from
`$request->query` and validates via `ValidatorInterface`, so even
non-body inputs flow through the same constraint layer. Regex
constraints are explicit on every field that touches a path segment, a
query value, or a route placeholder (Zero-Trust defense in depth: even
when `#[Assert\Choice]` already restricts the value, the regex stays).

## Reports pipeline

1. `app:reports:daily` invokes `DailyReportBuilder::buildAndStore`.
2. `TaskRepository::summarizeForDate` performs three aggregate queries
   (status counts, overdue, priority histogram) over a single index
   range scan on `idx_tasks_created_at`.
3. The builder upserts the row in `daily_reports` keyed by `report_date`.
4. `GET /api/reports/daily/{date}` reads the persisted row.

## External processes

`App\Service\Process\SafeProcessRunner` is the only sanctioned way to
spawn a subprocess. It enforces:

- Whitelisted binary (`php`, `wkhtmltopdf`).
- Each argument matches `^[A-Za-z0-9_\-\.\/\\\\:= ]+$`.
- Reset environment + 30s timeout.
- Logs binary + argument count.

The Code Reviewer flags any `new Process(...)` outside this class as a
critical finding.
