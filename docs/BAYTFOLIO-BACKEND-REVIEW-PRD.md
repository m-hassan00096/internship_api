# BaytFolio - Backend API Review and Refactoring PRD

**Version:** 1.0 | **Date:** 2026-12-12  
**Repository:** `m-hassan00096/internship_api`  
**Companion:** `BAYTFOLIO-BACKEND-HANDOFF.md`

## 1. Purpose and scope

Establish a repeatable, evidence-based review process for all Laravel route groups. Reuse the approach established during the Auth, OTP, and Registration review, so a new AI chat can continue consistently without reconstructing prior decisions.

The deliverable for each review is an actionable, source-grounded audit covering four primary dimensions:

1. **Architecture:** how responsibilities are separated and whether the code is maintainable.
2. **Business logic:** correctness, authorization, security, data integrity, concurrency, and performance.
3. **API contract:** the exact method, URI, request fields, response shape, HTTP status codes, localization, and enum semantics for every in-scope route.
4. **Redundancy and gaps:** unnecessary routes, fields, logic, queries, duplicated behavior, and genuinely missing capabilities.

Postman synchronization and tests are cross-cutting requirements. They follow the approved implementation workflow; they are not excuses to change code during a read-only review.

### 1.1 Goals

- Review every endpoint in the selected group, not a sample presented as complete coverage.
- Identify defects with precise locations, impacts and priority. Distinguish a confirmed problem from a risk, style preference or optional feature.
- Keep the agreed API conventions consistent across Admin, Vendor, Client and Mobile while respecting real differences between portals.
- Make the API contract usable by frontend developers without reading the Laravel implementation.
- Reduce avoidable complexity, queries, duplication and ambiguous status handling without introducing unrelated architectural changes.
- Ensure approved fixes are independently reviewable, tested when possible, and documented on the agreed branch.

### 1.2 Non-goals and scope guardrails

- No conversion from the existing monolith to modules, microservices or event-driven architecture as a mandatory standard.
- No automatic redesign of endpoints, response contracts, schema or permissions.
- No speculative features, blanket dependency installation, database migrations, broad refactoring or cleanup outside the requested module.
- No production calls, production data changes, branch merge or deployment unless explicitly requested and safe.
- No assumed frontend requirement based on an old design. Verify Figma/frontend only when the user asks for alignment or when a contract change requires checking consumers.
- Do not treat the Auth backlog as approved tasks. Only the user-selected issues enter implementation.

## 2. Working agreement and source of truth

Read the Handoff first. At the current snapshot, the working branch is `fix/auth-contract` at `aca7de48c5f8803162ea39826406dc0dd29a2dcc`, based on `develop` at `878cd6aa1da7aba5fa5a244ee0ac65604d510b65`. Both refs must be refreshed before new work. If the user names a different branch or a later merged baseline, use that explicit selection and explain the difference.

Code, not prior chat claims or the Postman collection, is authoritative for current behavior. Product decisions govern desired behavior. If they conflict, report the gap; do not silently change either.

### 2.1 Standard conventions to check

| Convention | Required review behavior |
|---|---|
| Architecture | Traditional Laravel monolith. Thin controllers, clear application/business services, reusable resources and Form Requests. Avoid needless abstractions. |
| Routes | Separate portal/domain route files or groups, unique route names, correct HTTP methods, bindings, middleware and permissions. Evaluate REST consistency; do not rename existing public contracts without approval. |
| Requests | camelCase public keys, appropriate typed/validated input, explicit required/optional/nullable fields, only validated fields consumed. |
| Responses | camelCase keys, shared ApiResponse envelope, `HttpStatusCode` enum, correct Resource serialization and status codes. |
| Database | snake_case tables/columns. Types, foreign keys, indexes and constraints appropriate to queries and domain invariants. |
| States | PHP enums and small integer DB fields for fixed numeric states; booleans for binary flags where appropriate. Stable values, clear transitions. Do not migrate existing values without approval. |
| Authorization | Scope/ownership checks and Spatie Permission; permissions applied to all protected actions, including reads and nested resource operations. |
| Index/list | Prefer the agreed Spatie Query Builder convention for validated filtering/sorting/includes, with bounded pagination and query performance checks. Confirm installation/current implementation and report exceptions. |
| Localization | All expected user-visible messages and validation attributes in Arabic and English; no raw translation keys or leaked internal errors. |
| Integrity | Transactions, constraints, locking and idempotency where justified by concurrent behavior; avoid unnecessary DB locks and external IO inside transactions. |
| Workflow | One approved issue per commit; Postman update separately; preserve unrelated files; no unsolicited merges. |

For Auth-specific conventions (null success message, web role string, mobile role fields absent, unified strength policy), see the Handoff. Do not generalize those fields to unrelated APIs without evidence of the desired contract.

## 3. Repeatable workflow

### Stage 0 - Establish baseline and scope (read only)

- [ ] Fetch the repository, current branch HEAD, develop HEAD, existing working changes and open PRs as relevant.
- [ ] State the exact repository, branch, commit SHA and selected route group in the report.
- [ ] Check whether the latest working branch includes previous fixes. Do not audit stale develop when the task targets unmerged work.
- [ ] Identify related dependencies needed to understand the selected group. Inspect them, but do not expand the modification scope.
- [ ] Inventory every in-scope method/path combination, including Route::match, resource routes, aliases, optional parameters and nested groups. Distinguish unique endpoints from duplicate Postman examples.
- [ ] Identify source route files, middleware, controller methods, Form Requests, services/actions, resources, enums, models, migrations, tests and localization catalogs.
- [ ] Record whether a runtime checkout, database, PHP/Composer, CI, frontend or design is available. Clearly distinguish static review from runtime results.

### Stage 1 - Trace current behavior (read only)

For each route, trace in this order:

```text
Route -> middleware / binding / route defaults
      -> FormRequest (authorize, prepareForValidation, rules, messages)
      -> Controller -> Service / Action / Query
      -> Models / DB / external side effects
      -> Resource / ApiResponse / HTTP status
      -> Exception handling / middleware-generated errors
      -> Localization + existing tests + Postman examples
```

- [ ] Read the actual implementation along every relevant path, including early returns and exceptions.
- [ ] Record request rules and response keys/types from source, not guesses based on route names.
- [ ] Check all four dimensions in section 4. Mark non-applicable checks `N/A` with a reason.
- [ ] Produce the route inventory, per-route contract, findings table and summary using section 8.
- [ ] If the user asks for a review/opinion only, STOP here. No edits, commits, PRs or merges.

### Stage 2 - Obtain issue-level approval

- [ ] Present findings and priorities in the user's requested format, with code references and impact.
- [ ] If the user wants issues only, exclude fixes from the report. Otherwise propose bounded options, noting compatibility effects.
- [ ] Confirm which findings are approved by the user's actual instruction. A review suggestion or backlog entry is not approval.
- [ ] Identify breaking API changes, migrations, frontend coordination and test requirements before implementing. Use safe defaults for small decisions and disclose them.

### Stage 3 - Implement only approved fixes

- [ ] Use the agreed branch; create a new branch from the correct latest base if explicitly requested. Never overwrite another person's branch changes.
- [ ] For each approved issue, inspect current files, apply a minimal coherent patch, add/update tests for the same issue, and review the diff.
- [ ] Keep one independently reviewable issue per commit. Do not mix refactoring, formatting, unrelated changes and documentation in the same commit.
- [ ] Use descriptive conventional-style messages (`fix(...)`, `refactor(...)`, `test(...)`, `docs(...)`).
- [ ] Check branch HEAD before pushing; use safe fast-forward updates or expected-SHA checks where supported. If a concurrent change is detected, inspect it before proceeding.
- [ ] Re-read the resulting source/diff and verify the specific issue is addressed. Avoid falsely declaring runtime correctness.
- [ ] Keep actual test results separate from tests merely added or edited.

### Stage 4 - Synchronize Postman for this scope

- [ ] After approved code changes, refresh the exact source commit and update only the selected routes and their support flow in `docs/postman/BaytFolio.postman_collection.json`.
- [ ] Follow section 5 for methods, requests, examples, English enum descriptions, authentication and variables.
- [ ] Validate JSON, coverage and preservation of all out-of-scope request items. Use official schema validation or Postman/Newman where available, and state if unavailable.
- [ ] Commit the collection update separately from code fixes. Do not imply examples are captured from runtime if they are generated from source.

### Stage 5 - Verify, report and hand off

- [ ] Run the available targeted and regression tests in a safe test environment. Follow section 6.
- [ ] Re-fetch the branch HEAD and compare with the intended base; verify commits, changed paths and scope preservation.
- [ ] Report what changed, what was intentionally not changed, exact commit links, tests run and blockers, remaining issues, and merge status.
- [ ] Update the Handoff with new SHA, decisions, backlog and test status if the user requests an updated handoff.
- [ ] Only create/merge a PR or deploy when the user asks. For multiple PRs, verify dependency order and mergeability before each merge. Stop on conflict and report it; do not silently resolve or merge conflicting work.

## 4. Master review checklist

Use the following checks for every selected route group. Track each check as `PASS`, `FAIL`, `PARTIAL`, `N/A` or `UNVERIFIED`. Add evidence for PASS/FAIL/PARTIAL; do not treat unchecked items as passes.

### 4.1 Dimension A - Architecture and maintainability

| ID | Check |
|---|---|
| A-01 | [ ] Route groups and namespaces follow the monolith's portal/domain separation. No unnecessary route coupling or inconsistent prefixes. |
| A-02 | [ ] Route names are unique; actual HTTP methods match operation semantics; parameters and bindings point to the correct model/scope. |
| A-03 | [ ] Controllers are thin, delegate business logic, use explicit dependencies, and return JsonResponse or deliberate alternate response types. |
| A-04 | [ ] Controller responsibilities are coherent: index/store/show/update/destroy for CRUD; small invokable/action controllers where appropriate. Avoid arbitrary splitting. |
| A-05 | [ ] Form Requests own input validation/normalization and appropriate authorization; no repeated inline validator or request parsing without reason. |
| A-06 | [ ] Services/actions have clear responsibility and boundaries. Avoid services returning HTTP responses or hiding unrelated business operations. |
| A-07 | [ ] Shared rules and orchestration are reused where behavior is truly common; avoid duplicate portal implementations drifting apart. |
| A-08 | [ ] Resources serialize data consistently, including nested entities, computed values, enum serialization, nullable fields and media URLs. |
| A-09 | [ ] No avoidable raw model returns, duplicate response construction, accidental serialization of hidden fields or internal columns. |
| A-10 | [ ] No duplicated exception wrappers or custom failedValidation overrides that bypass agreed global behavior without justification. |
| A-11 | [ ] Enums/constants/translation keys have one clear source of truth; no repeated magic numbers or strings. |
| A-12 | [ ] Dependencies, interfaces, method names, typing and exception flow are understandable and testable; no architecture for its own sake. |
| A-13 | [ ] External services, notifications, mail, uploads and queue/job boundaries are appropriate for latency, reliability and retry semantics. |

### 4.2 Dimension B - Business logic, security and integrity

| ID | Check |
|---|---|
| B-01 | [ ] Authentication guard matches the portal (web cookie session vs mobile token). Public/protected routes are intentionally exposed. |
| B-02 | [ ] Scope and ownership checks prevent cross-portal/cross-tenant/cross-user reads and mutations, including nested IDs. No IDOR. |
| B-03 | [ ] Permissions are granular and enforced for all actions, not just UI visibility. Check Spatie team context and privilege escalation boundaries. |
| B-04 | [ ] Account/record status is checked when relevant, including existing sessions, inactive/blocked/deleted entities and parent state. |
| B-05 | [ ] State transitions are explicit and validated; terminal states, repeated requests and invalid transitions have intentional behavior. |
| B-06 | [ ] Input IDs reference existing eligible/active records and belong to the expected parent/scope. No arbitrary ID mass assignment. |
| B-07 | [ ] Business invariants hold across create/update/delete and related actions; soft delete and historical records are treated correctly. |
| B-08 | [ ] Multi-write operations are atomic with rollback on failure; transaction boundaries are correct and appropriately short. |
| B-09 | [ ] Read-check-write operations use appropriate constraints/locking/atomic updates; concurrent requests cannot corrupt data or duplicate actions. |
| B-10 | [ ] Unique constraints enforce critical invariants at DB level. Application-only uniqueness checks are not mistaken for concurrency guarantees. |
| B-11 | [ ] Retries and repeated submissions are handled intentionally; distinguish naturally idempotent operations, explicit keys and non-idempotent actions. |
| B-12 | [ ] External notifications and side effects occur at appropriate commit/queue boundaries, with delivery failures and retries understood. |
| B-13 | [ ] Sensitive operations have suitable rate limits, cooldowns and abuse controls; confirm effective middleware/config, not just source route syntax. |
| B-14 | [ ] Credentials, tokens and secrets are hashed/stored/transmitted appropriately; no secrets, OTPs or personal data leaked in responses/logs/docs. |
| B-15 | [ ] Cookie-based flows have suitable CSRF/session protections; OAuth flows validate required identity/state/audience; tokens expire/revoke appropriately. |
| B-16 | [ ] Validation and business failures use correct exception semantics; no unexpected partial success or swallowed errors. |
| B-17 | [ ] Error handling does not expose stack traces, SQL, secrets or unnecessary account existence information. |
| B-18 | [ ] Time calculations, expiry, timezone, numeric precision, discounts, prices and other domain calculations match requirements (where relevant). |
| B-19 | [ ] File upload validation, size/type restrictions, authorization, cleanup and media URL construction are safe and consistent (where relevant). |
| B-20 | [ ] Frontend-required workflow actions actually exist and connect coherently; do not infer missing features without evidence. |

#### Database and performance checks (apply within Dimension B)

| ID | Check |
|---|---|
| DB-01 | [ ] Table/column naming, data types, enum casts, nullable/default constraints and foreign keys match the domain. |
| DB-02 | [ ] Fixed states have appropriate enum/boolean representation; no contradictory or undocumented numeric values. |
| DB-03 | [ ] Foreign keys, unique/composite indexes and query predicates align with actual data access and constraints. |
| DB-04 | [ ] Check repeated query patterns and N+1 in resources, loops, accessors and nested relationships; eager load only required relations. |
| DB-05 | [ ] Index/list endpoints paginate and limit page size; avoid unbounded `get()` for potentially large collections. |
| DB-06 | [ ] Filtering, searching, sorting and includes are validated/allowlisted. Check Spatie Query Builder adoption against team standard. |
| DB-07 | [ ] Filtering/sorting use suitable indexes; review non-sargable conditions, broad LIKE patterns, unnecessary joins/subqueries and select columns. |
| DB-08 | [ ] Avoid repeated counts, aggregates, duplicate lookups, full model loads or redundant service calls; consider efficient aggregate queries if warranted. |
| DB-09 | [ ] Check transaction isolation, lock order, deadlock retry policy and unique constraints for concurrent flows. |
| DB-10 | [ ] Verify claims with query logs, EXPLAIN/EXPLAIN ANALYZE and representative data where available. Static suspicion is not a measured performance result. |
| DB-11 | [ ] Review caching and queues only where there is a clear need and an invalidation/retry strategy; do not introduce them mechanically. |
| DB-12 | [ ] Confirm delete/soft-delete impact on related records, reports, selects, public views and background synchronization; migration/backfill risks documented. |

### 4.3 Dimension C - Request and response contract (every route)

#### C1 - Request

- [ ] Correct HTTP method, API version, portal prefix, path parameters and query parameters. No undocumented GET JSON bodies.
- [ ] Exact allowed field names and nested keys are camelCase; database snake_case remains internal.
- [ ] Required, optional, nullable, prohibited and mutually exclusive fields are explicit. Conditional validation uses the correct rules.
- [ ] Field types, length/range/format constraints, arrays, files, nested object rules, defaults and normalization are correct.
- [ ] `prepareForValidation()` and service-side transformation do not silently bypass rules or create inconsistent identities.
- [ ] Controller/service consume validated inputs rather than unvalidated raw request keys (unless a documented exception is required).
- [ ] Validation protects against invalid IDs, arbitrary state changes, incorrect ownership and unsupported sorting/filtering.
- [ ] Pagination query keys and limits match implementation and frontend. No undocumented aliases.
- [ ] Headers/auth requirements match actual middleware, including Accept, Accept-Language, content type, cookie or bearer.
- [ ] Every enum field has exact allowed values for THIS endpoint, distinct from all possible stored states.
- [ ] Existing/new password validation rules remain appropriately distinct; use shared strength rules where the approved auth policy applies.

#### C2 - Response

- [ ] Every explicit success/error branch has intentional HTTP status and response shape.
- [ ] Use ApiResponse and HttpStatusCode where applicable; identify framework-produced and intentionally non-JSON responses.
- [ ] Verify actual HTTP status semantics: 200 success, 201 creation, 422 validation, 401 unauthenticated, 403 forbidden, 404 missing resource, 409 conflict if implemented, 429 throttling if implemented. Do not force a status code absent from current behavior into documentation.
- [ ] `success`, `message`, `data` and optional `errors` follow the actual shared contract. Do not document `data` on errors unless returned. `errors` keys map to input fields.
- [ ] Resources use consistent camelCase, correct scalar/object/array/nullable types, and predictable nested structure. No duplicate numeric keys or unexplained aliases.
- [ ] Do not return unnecessary success messages or duplicated fields. Auth success messages remain null as approved. Do not remove other useful messages without approval.
- [ ] Role, scope, status, flags, media URLs, timestamps and money fields are semantically consistent. Document any intentional differences across portals.
- [ ] Sensitive/internal data is excluded. Only required user/customer/business information is exposed.
- [ ] List output contains correct items and pagination fields (actual resource/controller structure), totals are correct and empty state behavior is stable.
- [ ] Enum output distinguishes stable integer `value`, enum `name`, localized `label`/`message`; do not assume all resources use the same representation.
- [ ] Error responses and middleware failures are consistent with the global handler. Document discrepancies rather than silently normalizing examples.
- [ ] Any breaking contract change is listed with affected frontend consumers and migration/compatibility implications.

#### C3 - Arabic/English localization

- [ ] Trace every expected success, validation, authorization and business error message to the actual translation key or literal.
- [ ] Check both `lang/ar/` and `lang/en/` for missing keys and placeholders. Verify actual values, not only equal key counts.
- [ ] Check localized attribute names for every public request field, nested arrays and enum labels.
- [ ] No user-visible raw key (`auth.*`, `validation.*`) or untranslated internal error for expected paths.
- [ ] Verify `Accept-Language: ar` and `en`, including custom exceptions and validation, with tests when possible.
- [ ] Do not use translated message text as a frontend control-flow identifier; identify stable existing codes/values, propose errorCode only if needed and approved.
- [ ] Use actual localized messages in Postman examples; examples in English and Arabic where messages/labels differ. Enum descriptions themselves stay in English.

### 4.4 Dimension D - Redundancy, unnecessary code and missing behavior

| ID | Check |
|---|---|
| D-01 | [ ] Identify routes calling identical handlers with identical behavior (e.g. aliases). Verify client usage before suggesting removal. |
| D-02 | [ ] Identify dead code, unused imports, redundant helpers, repeated normalization, validation, response construction or status resolution. |
| D-03 | [ ] Identify unused or duplicated request/response fields and unnecessary payload size. Distinguish unused from intentionally preserved compatibility fields. |
| D-04 | [ ] Identify redundant DB queries, joins, counts, relations or data fetched solely to be discarded. |
| D-05 | [ ] Identify unnecessary middleware/session use and repeated authorization checks without weakening security. |
| D-06 | [ ] Identify overcomplicated abstractions and responsibilities that should be simplified while preserving monolith architecture. |
| D-07 | [ ] Identify missing workflow/API support from actual requirements, design or confirmed consumer behavior. Label optional ideas separately. |
| D-08 | [ ] Check frontend compatibility, deprecated aliases and migration plan before removal or renaming. No deletion solely because a route appears unused. |

## 5. Postman collection acceptance checklist

Canonical file: `docs/postman/BaytFolio.postman_collection.json` (Postman v2.1). Start with the latest version already committed. The previous Auth update established the following conventions.

### 5.1 Inventory and request accuracy

- [ ] Match all actual in-scope methods/paths from current route files or route:list. Include intentional aliases; do not invent unimplemented routes.
- [ ] Identify duplicate sample requests (e.g. owner vs employee login) separately from unique endpoints. Preserve useful variants.
- [ ] Add missing routes in a logical folder. Correct wrong methods, prefixes, stale or empty URLs, path variables and query strings.
- [ ] Ensure body mode matches request type: JSON, multipart/form-data or no body. Correct request keys and nesting from Form Request source.
- [ ] Use correct headers and auth type. Web Session Cookie: no bearer auth; use Postman cookie jar. Mobile: bearer token only for relevant protected routes.
- [ ] Use example values/variables with correct types and validation constraints; explain optional and conditional fields. Never commit real credentials, OTPs, activation links or access tokens. Use empty secret variables and private environment values.
- [ ] Preserve URL base convention: `{{url}}` includes `/api`, paths include `/v1` (unless a future explicit decision changes it).
- [ ] Correct both primary request and saved examples' `originalRequest` bodies/query parameters/headers; do not leave stale request keys in examples.

### 5.2 Saved response examples

- [ ] Each in-scope request has a saved success example using its actual success status (200, 201, etc.).
- [ ] Add 422 examples for routes with relevant validation rules. Do not add impossible 422 responses to no-input endpoints.
- [ ] Add important actual error cases per route: invalid credentials, unauthenticated, forbidden, not found, business rule, conflict, cooldown, delivery failure, etc., as supported by code.
- [ ] Each example is a valid Postman response object with a clear name, code, status, originalRequest, appropriate header, and actual response body shape.
- [ ] Verify exact success/validation/business-error code and message against the controller, service, exception class, global handler and locale. Do not use a generic matrix to generate errors that the route cannot return.
- [ ] Show meaningful failure request inputs in `originalRequest` (e.g. omit required field, invalid enum, wrong identifier, unauthorized auth context) rather than identical successful requests with unexplained errors.
- [ ] For validation, ensure `errors` includes the actual failed field(s), and `message` matches the first error returned. For custom handlers, document actual behavior.
- [ ] Preserve intentional non-JSON responses (e.g. OAuth 302) with appropriate headers and no fabricated JSON envelope.
- [ ] Include en/ar examples when localized output changes; set matching Accept-Language in each originalRequest. For identical language-neutral payloads one success example can suffice.
- [ ] Distinguish representative sample values from actual test captures. Use a real runtime response only if it was obtained from an authorized safe environment and sanitized.

### 5.3 English descriptions and enums (explicit user requirement)

For each request describe purpose, authorization, exact input keys/types/constraints, optionality and workflow prerequisites. Use English for descriptions, especially for enum semantics.

When the request or response contains a numeric enum (`status`, `userActive`, `discountType`, `availabilityStatus`, or other relevant enum), inspect the exact PHP enum and Form Request or transition logic. List each value and its meaning, not just its identifier. Explicitly state which values are accepted by the endpoint and which require other actions. Also describe response-only enum values and structure when relevant.

Example description from registration (not a generic mapping for other modules):

```text
status (integer, required) - RegistrationStatus.
Accepted values for this endpoint: 0, 1.
0 - NEW: Request submitted and awaiting review.
1 - UNDER_REVIEW: Administrator is reviewing the request.
2 - APPROVED: Request approved; use the approve endpoint.
3 - REJECTED: Request rejected; use the reject endpoint.

Values 2 and 3 are valid persisted statuses but are not accepted
by PATCH /admin/vendor-registrations/{id}/status.
notes (nullable string, optional): Maximum 1000 characters.
```

- [ ] Every numeric value has a verified English explanation.
- [ ] The allowed subset is explicit. Do not imply every enum case is a legal input.
- [ ] Distinguish enum values from foreign key IDs, boolean flags, role names and scope strings.
- [ ] For query/path/form-data fields, use Postman field descriptions where supported; for raw JSON, use `request.description` (raw JSON must remain valid; no inline comments).
- [ ] Document stable `value`/`name` and localized `label`/`message` separately for response enums. Keep descriptions consistent across list/detail/history endpoints.

### 5.4 Collection quality gates

- [ ] JSON parsing succeeds for the collection, every scoped JSON body and JSON response example.
- [ ] Check official Postman schema if accessible; otherwise report the narrower validation that was done.
- [ ] Programmatically compare unique route coverage against expected source routes; report missing and extra methods/paths.
- [ ] Assert required success/meaningful error examples, request key correctness and enum subsets.
- [ ] Verify no real secrets were introduced. Preserve out-of-scope request items byte-equivalently in parsed content where possible; report any intentional global metadata/variable changes.
- [ ] If safe environment and dependencies are available, run a targeted Postman/Newman or API test suite and validate example shapes. Never execute every mutating request against production.
- [ ] Verify file uploaded to the correct branch in a documentation-only commit. Report path, SHA and counts without implying unrelated modules were reviewed.

## 6. Verification and testing requirements

### 6.1 Static review checks (mandatory)

- Route inventory reconciled with controller methods and middleware.
- Exact request validation, allowed enum cases and response serialization inspected.
- Success/error paths, locale keys, business transitions and DB invariants reviewed.
- Diff is limited to approved scope; no unexpected changes to tests or routes.
- Existing tests inspected for stale contracts; relevant new tests added or updated after approval.

### 6.2 Runtime checks (when available and authorized)

| Test class | Cases to cover |
|---|---|
| Contract | Success; all meaningful field types; required/optional/null; invalid/unknown enum; nested fields; exact keys and types; missing/extra fields as appropriate. |
| Authorization | Anonymous, wrong scope, missing permission, correct permission, another user's/tenant's record, blocked/deleted account or resource. |
| Business logic | Valid/invalid transitions, boundary conditions, repeated submission, terminal states, deleted/missing related data, side effects. |
| Concurrency | Parallel mutation/OTP requests, duplicate submissions, uniqueness, stale updates, rollback and lock behavior where applicable. |
| Localization | Arabic and English expected success and failure paths, field labels, enum labels, placeholders. |
| DB/performance | Representative query counts, pagination, EXPLAIN, indexes, N+1 and resource loading. Use measurements, not fabricated latency claims. |
| Integration | Fake/sandbox external services, retries, failures, callbacks, session/bearer behavior. Do not require a real external message for routine tests. |
| Regression | Tests affected by changed behavior and related modules; full suite if practical. |

Use actual repository commands and configuration. Typical Laravel checks (adjust to current setup):

```bash
composer install
php artisan route:list --path=api/v1
php artisan test --filter=RelevantFeatureTest
php artisan test
```

These are suggested commands, not proof they have run. Confirm correct PHP version, test database configuration and dependencies first. If dependencies are unavailable, state the blocker; do not invent successful results. Run lint/format checks using the project's actual tooling if possible. Record exact executed commands, test counts, failure details and environment limitations.

### 6.3 Acceptance criteria for each issue commit

- User approved the issue and intended behavior.
- Diff solves the stated issue and does not silently alter adjacent contracts.
- Related tests updated; actual execution status reported.
- Localization and enum docs remain consistent when applicable.
- Commit exists on the agreed branch, independently reviewable and traceable.
- Breaking changes, assumptions and outstanding runtime risks explicitly recorded.

### 6.4 Definition of done for a reviewed module

A module is **reviewed** when all selected routes are inventoried, their contracts traced, the checklist is completed or marked N/A/UNVERIFIED, and findings have evidence. A module is **implemented** only for the user-approved fixes that have been committed. A module is **verified** only to the extent actual tests and source/contract checks were performed. A module is **merged** only after a verified merge. Use these terms separately; never use "done" to imply production readiness solely from static review.

## 7. Finding classification and priority

| Classification | Meaning |
|---|---|
| Confirmed defect | Direct code evidence establishes incorrect behavior against a documented requirement or invariant. |
| Risk / needs verification | Source suggests a failure mode, but runtime configuration, database behavior, concurrency or consumer usage must be confirmed. |
| Standards gap | Existing implementation differs from an agreed team standard, without necessarily being broken. |
| Improvement | Maintainability/performance/usability opportunity; benefits and trade-offs stated. |
| Missing feature | Supported by explicit product/design requirement. Otherwise mark optional proposal. |
| Already fixed | Verify current source/commit before closing. A commit alone does not establish runtime pass. |

| Priority | Use for |
|---|---|
| P0 / Critical | Confirmed or high-impact security/account/data-integrity issues requiring urgent validation or mitigation. Explain evidence and avoid speculative exploit claims. |
| P1 / High | Important correctness, concurrency, reliability or material performance issue. |
| P2 / Medium | API contract consistency, maintainability, localization or moderate performance gap. |
| P3 / Low | Optional cleanup, low-impact style issue, or future enhancement. |

Priorities are recommendations. User chooses implementation order. Do not inflate severity based on a checklist item alone.

## 8. Required report template for the next route group

Produce a concise management summary followed by technical evidence. Use Egyptian Arabic with technical English terms in chat; technical descriptions and enum documentation in English. If the user asks for HTML, use their established clean report style, with search/navigation and clear severity tables as appropriate. Do not generate a document unless requested.

### 8.1 Header and coverage

```text
Repository: m-hassan00096/internship_api
Review branch / commit: <verified branch + full SHA>
Compared against: <base/previous audit if relevant>
Scope: <portal + exact route group>
Reviewed: X/Y unique method/path combinations
Review mode: static only / static + runtime (details)
Out of scope: <explicit exclusions>
Changes performed: none (unless user approved specific implementation)
```

### 8.2 Route contract table

| Method | Path | Guard / permission | Request fields and types | Success data / HTTP code | Actual failure codes | Source |
|---|---|---|---|---|---|---|
| GET | Example route | Actual middleware | Query parameters, optional/required | Resource fields | Only reachable failures | Pinned source links |

For complex endpoints, add a detailed contract block beneath the table: example request, success response, validation response, business/auth error response(s), enum descriptions, and caveats. Use real keys from code. Do not fill gaps with a guessed schema.

### 8.3 Findings table

| ID | Dimension | Problem | Location / evidence | Impact | Priority | Classification | State |
|---|---|---|---|---|---|---|---|
| A-01 | Architecture | Specific issue, not generic advice | `path:line` + pinned link | Why it matters | P2 | Standards gap | Open |

Add a proposed fix/benefit column only when the user asks for solutions or accepts suggestions. For evidence, use a precise file path, method/class and line reference at the audited SHA; include minimal excerpts only where useful. Do not repeat the same root issue as multiple findings just to increase counts. If one issue affects multiple routes, list all affected routes under it.

### 8.4 Checklist summary

| Dimension | Pass | Fail | Partial | N/A | Unverified |
|---|---:|---:|---:|---:|---:|
| Architecture | | | | | |
| Business logic / security | | | | | |
| DB / performance | | | | | |
| Request / response | | | | | |
| Localization / enums | | | | | |
| Redundancy / gaps | | | | | |
| Postman / tests | | | | | |

Count only checks actually performed. If coverage is incomplete, list unread files, unavailable frontend/design evidence, and runtime blockers.

### 8.5 Implementation report (only after approval)

| Issue | Commit SHA/link | Changed files | Contract change | Test results | Status |
|---|---|---|---|---|---|
| Approved issue ID | Verified commit | Paths | Old -> new, if any | Actual run or not run | Committed / verified |

Then list Postman commit (if requested), branch comparison, merge status, remaining backlog and next decision. Explicitly state whether `develop` and `main` were unchanged.

## 9. Continuation instruction for AI

When given this PRD and the Handoff in a new chat:

1. Refresh GitHub and pin the review commit. Do not assume the snapshot remains latest.
2. Follow the user's named route group and exact requested scope. If they ask for review only, provide a source-backed report, not code changes.
3. Apply the four dimensions and full checklist. Reuse the auth approach, not its domain-specific enum values or response fields for unrelated routes.
4. Preserve user-approved conventions and previous decisions. Do not recreate fixed issues or merge pending work without permission.
5. Use evidence-first reasoning. Report uncertainties and missing verification instead of inventing facts, metrics, response bodies or test results.
6. After explicit approval, one issue per commit, tests with the issue, then scoped Postman update in its own commit. Verify GitHub state after writing.
7. Provide precise links, counts, actual test status and any unapproved decisions. Keep the user in control of priorities and merges.

---

**Document status:** Process specification, not a new implementation authorization or a new audit result. The Handoff records the current implementation and unresolved auth backlog. This PRD defines how to review the rest of the route groups consistently.


## 10. Review progress and approved review record

### 10.1 Vendor Showroom — review recorded (2026-12-12)

- Audited source: `26a599e68849b43864929d6683959065a8afe068` on `fix/auth-contract`.
- Coverage: 6/6 Vendor Showroom endpoints in `routes/V1/vendor.php:63-73`: profile, update, contract, verification overview, apply verification, branches.
- Status: **static review completed; findings recorded and accepted for tracking.** Not implemented, not runtime-verified, not merged. User requested documenting the outcome and moving to the next group, not authorizing code fixes. Existing unresolved findings remain open.
- Design reference: five user-provided Showroom Profile screenshots (Identity & Media, Contract, Verification steps 1–3). The screen data is largely supported by existing APIs. No additional Vendor endpoint was identified as necessary for those specific screens; branch management and other workflows were not shown.
- Localization: static PASS for the expected Arabic/English validation messages, localized attributes, business messages, enum labels and Accept-Language support. Runtime locale/HTTP behavior remains unverified.
- API conventions: camelCase request/response, ApiResponse, HttpStatusCode and resources generally conform. Validation behavior and error shape have outstanding gaps. Do not label the whole module production-ready.

#### Design and validation findings (open; no implementation approval)

| ID | Finding | Evidence / classification |
|---|---|---|
| ID-01 / ID-04 | Bio allows up to 2000 characters and null; WhatsApp allows null. Screenshot appears to show 500-character bio limit and required bio/WhatsApp; confirm exact UI requirements before changing validation. | `UpdateShowroomRequest.php:23-25`; design gap |
| ID-02 / ID-03 | Phone and WhatsApp are length-limited strings, with no format validation. | `UpdateShowroomRequest.php:24-25`; standards/validation gap |
| ID-05 | businessTypeId checks existence but not active state, although the public business types list only returns active records. | `UpdateShowroomRequest.php:22`, `BusinessTypeController.php:15-18` |
| SEC-03 / ID-06–09 | Logo/coverImage accept uploaded images (jpg/jpeg/png/webp, up to 5120 KB) or nullable strings (max 500 vs DB string columns of default length 255); no ownership validation for supplied paths; old file deleted before new upload is persisted; orphan/failed upload risks. | `UpdateShowroomRequest.php:26-31`, `ShowroomService.php:211-222`; security/integrity review required |
| API-01 | ApplyVerificationRequest overrides failedValidation and returns 422 without the shared errors map. | `ApplyVerificationRequest.php:39-47`, `bootstrap/app.php:54-62`; confirmed contract discrepancy |
| VER-05 / VER-11 | Verification reference is only an id; history includes current, pending and rejected records; totalPaidAmount includes current approved records as well. Design separates current and prior periods. | `ShowroomService.php:163-178`, `ShowroomVerificationResource.php:29-44`; design/contract gap |
| VER-04 | Approved amounts are treated as paid; no payment status or receipt is tracked by this flow. Confirm whether Admin approval constitutes payment confirmation. | `ShowroomService.php:168-170`; business decision |
| CTR-06 | Usage percentage is not returned; frontend can calculate from used/max with zero handling. | `ShowroomContractResource.php:33-44`; not a required new API |

The month field is a required integer 1–36; the vendor service calculates price server-side (1500 per month). The three preset durations and custom duration are supported. The contract screen's dates, amount, number and usage counts are present. Name validation is generally appropriate for the supplied design.

#### Other findings retained for later issue-level approval

- SEC-01: vendor showroom view/update/contract permissions are seeded but not enforced by showroom routes or requests. SEC-02/04/06: blocked session, suspended showroom and CSRF policy gaps/risks. SEC-05: commercial contract files on public disk require confidentiality review.
- CTR-01/02: room/package creation quota checks skip when no active contract or max=0; check-then-create race. CTR-03/04/05: fallback to non-active contracts, stored status/date inconsistencies and end-day boundary. CTR-07–10: quota counting semantics, contract overlap/number generation and file URL behavior.
- VER-01/03: Admin management creates a separate record rather than resolving the pending Vendor request; old pending record can block future submissions. VER-02: concurrent pending request risk. VER-06–10: expiration status, renewal policy, Admin amount and duration rules, month-end arithmetic. VER-12: unbounded verification history.
- ID-10: client detail prioritizes main branch phone/WhatsApp over showroom contacts; confirm intended ownership of contact information. ID-11: empty update returns success.
- BR-02–06: main branch uniqueness/active state, list includes inactive branches, branch CRUD not shown as a requirement, no pagination. DB-01–09: one-showroom-per-owner invariant, overlapping periods/pending/primary branch constraints, index/date filtering, financial precision, naming, cascade/history policy.
- PERF-01–04: unnecessary eager loads, repeated isVerified query, post-update reload, unbounded history. No direct N+1 confirmed within these six endpoints. No measured SQL performance or concurrency tests.
- ARC-01–04: mixed service responsibilities, duplicated media URL helper, methods unused in this route group (global usage unverified), hardcoded verification price. API-02/03: missing showroom currently returns 400 by design/test; flags serialized as 0/1, not booleans; preserve until explicit contract approval.
- Postman: 6/6 routes present, zero saved examples and zero request descriptions in this group. Verification GET contains unrelated idToken body; update lacks businessTypeId and multipart example; headers and enum descriptions incomplete. Postman unchanged; update separately only when authorized.
- Tests: 11 VendorShowroomTest methods inspected; targeted permission, concurrent requests, lifecycle, media failure, end-day and validation envelope gaps remain. No PHPUnit/Newman or deployment checks run.

#### Continuation

Next proposed Vendor group: Categories & Tags (two GET routes), then Rooms, Packages, Promotions & Promotion Types, Reviews. Roles & Team were proposed earlier but not yet reviewed; keep them pending. Follow the user's requested concise reporting style: focus on design alignment, validation and Arabic messages, with significant confirmed issues and open business decisions separately. Apply the full checklist internally; do not modify application code or Postman unless the user explicitly approves the relevant changes.
