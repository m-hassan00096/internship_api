# BaytFolio / Internship API - Engineering Handoff

**Snapshot date:** 2026-12-12 (Africa/Cairo)  
**Purpose:** Transfer the current backend review, decisions, implementation status, and next steps to another AI chat or engineer.  
**Companion document:** `BAYTFOLIO-BACKEND-REVIEW-PRD.md` (repeatable review checklist and acceptance criteria).

> Read both files before continuing. The repository is the source of truth. The snapshot below is not a substitute for fetching the latest branch and inspecting the code. Do not silently implement recommendations or merge branches.

## 1. Project identity and working baseline

| Item | Verified snapshot |
|---|---|
| Product | BaytFolio (internship project) |
| Backend | Laravel API, traditional monolith |
| Repository | [m-hassan00096/internship_api](https://github.com/m-hassan00096/internship_api) |
| Integration branch | `develop` |
| Working branch | [`fix/auth-contract`](https://github.com/m-hassan00096/internship_api/tree/fix/auth-contract) |
| Working HEAD | `aca7de48c5f8803162ea39826406dc0dd29a2dcc` |
| `develop` HEAD / branch base | `878cd6aa1da7aba5fa5a244ee0ac65604d510b65` |
| `main` HEAD | `9d56c59feed3c54560f455920bd5875d5b152e6b` |
| Branch difference | 8 commits ahead, 0 behind develop; 33 changed files |
| Open pull requests | 0 at verification time |
| Merge status | Auth fixes and Postman update are NOT merged into develop |
| Runtime tests / deployment | Not executed or verified in these review and documentation sessions |

[Compare develop with fix/auth-contract](https://github.com/m-hassan00096/internship_api/compare/develop...fix/auth-contract)

Earlier feature branches were merged in dependency order into develop. Most recent merges: PR #7 `feat/vendor/rooms` (`a2484c4`) then PR #8 `feat/client` (`878cd6a`), with no reported merge conflicts. The current auth work was subsequently branched from that develop revision. Do not confuse merged feature work with the eight unmerged auth commits.

## 2. Decisions to preserve

These are user-approved working conventions, not a request for a new architecture.

- Keep the Laravel application **monolithic**. Do not recommend modularization as a prerequisite. Preserve separate portal route files and share common implementation internally where appropriate.
- Review first. Report issues and opinions with evidence; do not edit unless the user authorizes the specific fix. If asked for issues only, omit implementation solutions.
- Work on an explicitly agreed feature/fix branch; never silently change `develop` or `main`. One independently reviewable issue per commit. Include relevant tests in that issue's commit.
- Use camelCase for public request and response keys; use snake_case for database tables/columns. Maintain consistent HTTP status codes through `HttpStatusCode` and the shared `ApiResponse` helper.
- Prefer Form Requests for validation and authorization, thin controllers, services for business logic, resources for response shaping, enums for fixed categorical states, and Spatie Permission for roles/permissions. Prefer Spatie Query Builder for filtered index endpoints when reviewing the team's agreed standards; check whether it is installed before proposing implementation.
- Review Arabic and English localization. The `Accept-Language` header selects the language. Do not rely on the localized message as the stable identifier for application logic.
- Check DB transactions, race conditions, locks, idempotency, unique constraints, indexes, and N+1 queries wherever applicable. Do not add infrastructure or abstractions simply to satisfy a checklist.
- Keep actual backend behavior and Postman documentation synchronized. Do not document planned or imagined behavior as though implemented. Only change the requested domain in a collection update.

## 3. Implemented changes: eight commits

All eight commits were verified on the working branch. The status below means committed, not proven at runtime.

| # | Commit | Change |
|---|---|---|
| 1 | [3b92b62](https://github.com/m-hassan00096/internship_api/commit/3b92b62b020de977b445f4dab8fb62443c93fd3c) | Remove success messages from successful authentication responses. `message: null`; preserve actual error messages. Includes normal web/mobile login, Google login, and login after activation/phone verification. |
| 2 | [b4d0289](https://github.com/m-hassan00096/internship_api/commit/b4d0289b95a346a930a456b2cfcc78a3a0db8d3a) | Return a single Spatie role name as a string rather than an array. Current web behavior: first role, or empty string when none. Permissions remain a list. Mobile role fields were subsequently removed in #7. |
| 3 | [cf8241d](https://github.com/m-hassan00096/internship_api/commit/cf8241d6b80601c5e0c3be03043686ff6200a75e) | `POST /api/v1/client/auth/resend-otp`: success `data: null`; keep localized resend success message. Web client only; mobile resend still returns metadata. |
| 4 | [95e7861](https://github.com/m-hassan00096/internship_api/commit/95e78613657909ad7e7a9d2345b9c7d1ea878902) | Add `avatar` to the shared `UserResource` via `MediaUrl::from()`. Applies to the three web scopes that use the resource. |
| 5 | [ac073ac](https://github.com/m-hassan00096/internship_api/commit/ac073ac62bf745c0aed7271de1d119bcd8356788) | Introduce `app/Helpers/PasswordRules.php`, centralize new password strength in eight Form Requests. Existing-password login/currentPassword rules are unchanged. |
| 6 | [91c9b39](https://github.com/m-hassan00096/internship_api/commit/91c9b39af227256ce6463a5fa17332a961dce709) | Complete missing Arabic validation keys, translate `idToken` and `userActive` attributes, add localization test coverage. |
| 7 | [4423806](https://github.com/m-hassan00096/internship_api/commit/4423806aa0fb33feed6b9cff8d4fc570977443e2) | Remove `data.user.role`, duplicate `data.0` and top-level `data.role` from Mobile authentication responses. Preserve other fields, token generation and actual scope checking. |
| 8 | [aca7de4](https://github.com/m-hassan00096/internship_api/commit/aca7de48c5f8803162ea39826406dc0dd29a2dcc) | Add the revised Postman collection with Auth/OTP/Registration request corrections, missing routes, bilingual examples, and English enum descriptions. Documentation-only commit. |

### 3.1 Password policy now used for creation/replacement

```php
// app/Helpers/PasswordRules.php
return [
    'string',
    'max:64',
    Password::min(8)->mixedCase()->numbers()->symbols(),
];
```

Minimum 8, maximum 64 characters; at least one uppercase letter, one lowercase letter, one digit and one symbol. These exact limits were chosen during implementation and disclosed to the user. Applied to ClientRegisterRequest, SetPasswordRequest, ResetPasswordRequest, ChangeClientPasswordRequest, StoreAdminStaffRequest, UpdateAdminStaffRequest, StoreVendorTeamMemberRequest, UpdateVendorTeamMemberRequest. Client and mobile share registration request validation; password reset is shared across all portals. Do not impose the strength check on ordinary login or currentPassword validation; legacy users must still sign in. Required/nullable/confirmation rules remain operation-specific.

### 3.2 Localization work

- `lang/ar/validation.php`: added `doesnt_contain`, `encoding`, `in_array_keys`, `prohibited_if_accepted`, `prohibited_if_declined`.
- Added localized attribute names for `idToken` and `userActive` to Arabic and English catalogs.
- Static key comparison reported 156 matching validation keys in each language. This is not proof that every runtime error path is localized.
- `AuthLocalizationTest.php` was added with 29 validation endpoint cases and translation-catalog parity checks; execution is pending.

## 4. Current authentication API contract (not proposed redesign)

Base URL prefix is `/api/v1`. All paths below are relative to it. Web Admin/Vendor/Client use `auth:web` session cookies; Mobile uses Sanctum bearer tokens. Use `Accept: application/json` and `Accept-Language: en` or `ar`. Add `Content-Type: application/json` for JSON request bodies. Web OAuth redirect can deliberately return a non-JSON redirect.

### 4.1 Shared response structure

```json
{"success": true, "message": null, "data": {}}
```

```json
{"success": false, "message": "Localized business error"}
```

```json
{"success": false, "message": "The password field is required.", "errors": {"password": ["The password field is required."]}}
```

Success includes `success`, `message`, `data`. Error includes `success`, `message` and optionally `errors`. Do not insert `data: null` into an error example unless implementation returns it. Some non-standard/global errors need further review; Mobile GoogleLoginRequest has its own failedValidation override and omits `errors` (existing behavior, not a desired standard).

### 4.2 Common auth endpoints: 6 per portal, 24 in total

For each portal `admin`, `vendor`, `client`, `mobile`, prefix `/{portal}/auth`:

| Method / action | Request | Success |
|---|---|---|
| POST `/login` | `login` string (max 255); `password` string | 200, web auth data or mobile auth data, message null |
| POST `/logout` | No body; appropriate session/token | 200, message null, data null |
| POST `/forgot-password` | Admin/vendor: email. Client/mobile: exactly one of phone or email. | 200, data null, localized OTP delivery message |
| POST `/send-otp` | Same as forgot-password | 200, same behavior; currently an alias |
| POST `/verify-otp` | Same identifier + `otp` (6-digit string) | 200, `data.resetToken` string |
| POST `/reset-password` | Same identifier + `resetToken`, `password`, `passwordConfirmation` | 200, data null; localized success message |

Login: Admin/Vendor email; Client/Mobile phone or email. Email is max 255; recovery phone is max 20. Client/mobile recovery accepts email OR phone, not both. WhatsApp for phone recovery and email for email recovery. `resetToken` is not a login token; obtain it from verify-otp. Existing OTP policy: 10 minute lifetime, 60 second resend cooldown, max 5 attempts. Reset token validity is 10 minutes after verification. Password reset revokes personal access tokens and database sessions when the configured session driver is database.

### 4.3 Client and Mobile registration: 3 per portal, 6 in total

| Method / action | Request | Success |
|---|---|---|
| POST `/register` | `name` (2-100 chars), `phone` (8-20 after normalization, digits with optional leading +), `password` (shared strength rules) | 201, phone/expiresInSeconds/resendCooldownSeconds, localized message |
| POST `/verify-phone` | `phone`, `otp` (6-digit string) | 200, activated account plus web session or mobile bearer token; message null |
| POST `/resend-otp` | `phone` only | Web 200: data null. Mobile 200: phone/expiresInSeconds/resendCooldownSeconds. Both retain localized resend message. |

Registration creates or refreshes an INACTIVE client account. OTP verification activates the account. No `passwordConfirmation` field is required by registration. Do not add one to requests as a mandatory field without approval. Current phone normalization removes whitespace, hyphens and parentheses, not a complete canonicalization policy.

### 4.4 Google OAuth: 3 unique routes

| Method / path | Request | Success |
|---|---|---|
| GET `/client/auth/google/redirect` | No JSON body; Accept header controls behavior | 200 data.url or 302 redirect |
| GET `/client/auth/google/callback` | OAuth authorization `code` query parameter | 200 web auth data; creates session, returns JSON |
| POST `/mobile/auth/google` | `idToken` string | 200 user (avatar/email) and token; message null |

Do not send a mock token to production. The current Google web flow uses Socialite `stateless()`; this is a pending review finding. Apple authentication is not implemented, and is only a potential requirement if the design/product owner confirms it.

### 4.5 Vendor signup and activation: 2 additional auth routes

| Method / path | Request | Success |
|---|---|---|
| POST `/vendor/auth/registrations` | `vendorName`, `businessTypeId`, `contactName`, `email`, `phone`, optional `hasWhatsapp` | 201, data null; submission message |
| POST `/vendor/auth/set-password` | `email`, `token`, `password`, `passwordConfirmation` | 200 web auth data, message null; activates PENDING_PASSWORD account |

Submission creates a NEW registration request, not a user. `businessTypeId` is an active database record ID, not an enum. Email/phone must not already exist in users or non-rejected registrations. Vendor approval creates the account with PENDING_PASSWORD status and sends an activation link. Activation token is distinct from the password-reset token and phone OTP.

### 4.6 Registration support and admin approval: 6 related endpoints

| Method / path | Request | Success |
|---|---|---|
| GET `/vendor/business-types` | No body | 200 active id/name list |
| GET `/admin/vendor-registrations` | Optional query `status`, `search`, `perPage`; paginator page | 200 items + pagination |
| GET `/admin/vendor-registrations/{id}` | Numeric ID or registrationNumber; no body | 200 details including status, history/timeline, reviewer, vendorAccount |
| PATCH `/admin/vendor-registrations/{id}/status` | `status` integer 0 or 1; optional `notes` max 1000 | 200, data null |
| POST `/admin/vendor-registrations/{id}/approve` | Optional `notes` max 1000 | 200, data null |
| POST `/admin/vendor-registrations/{id}/reject` | `reason` string 5-1000 | 200, data null |

Admin operations require web authentication, appropriate scope, and operation-specific permission (or Super Admin). The list accepts all four RegistrationStatus values, optional search max 255, perPage 1-100 (default 15). The change-status action accepts only 0 and 1. Approval/rejection use dedicated actions; finalized records cannot be modified through the current service. See Form Requests and `VendorRegistrationService` for exact transitions and exceptions.

**Inventory:** 35 distinct `/auth` endpoints (Admin 6, Vendor 8, Client 11, Mobile 10) + 6 related registration endpoints = 41 distinct method/path combinations. Do not treat this as a count of every API in the product.

### 4.7 Response differences that must not be silently normalized

Web normal login, web Google callback, vendor activation and client phone verification use this shape (illustrative values):

```json
{
  "success": true,
  "message": null,
  "data": {
    "user": {"name":"Example Vendor","avatar":null,"email":"vendor@example.com","phone":null,"scope":"vendor"},
    "role":"Owner",
    "permissions":[]
  }
}
```

- Web UserResource currently omits `id`. Its `scope` is a lowercase string, not a number. `data.role` is a string, not an array; if no role it is currently `""`. Keep web role behavior until specifically authorized to change it.
- Mobile ordinary login `data`: `user {avatar, phone, email}`, `token`, `tokenType: "Bearer"`.
- Mobile Google login `data`: `user {avatar, email}`, `token`. No `tokenType` in current implementation.
- Mobile verify-phone `data`: `user {id, name, avatar, phone, email}`, `token`, `tokenType: "Bearer"`.
- The three Mobile responses now have NO `data.user.role`, NO `data.role`, NO duplicate numeric `data.0`. This is a user-approved removal, not a pending proposal. Actual authorization must still enforce client scope.
- Mobile resend still returns metadata. Web resend returns null. More extensive unification of web/mobile contracts is pending discussion, not permission to change.

### 4.8 Enum reference (always verify current source before documenting)

| Enum | Value | Stable name | English meaning |
|---|---:|---|---|
| UserScope | 0 | CLIENT | Client account |
| UserScope | 1 | VENDOR | Vendor account |
| UserScope | 2 | ADMIN | Admin account |
| UserActive | 0 | INACTIVE | Account inactive (currently also used for unverified registration) |
| UserActive | 1 | ACTIVE | Active account |
| UserActive | 2 | PENDING_PASSWORD | Initial password setup pending |
| UserActive | 3 | BLOCKED | Blocked account |
| RegistrationStatus | 0 | NEW | Application received, awaiting review |
| RegistrationStatus | 1 | UNDER_REVIEW | Application under administrator review |
| RegistrationStatus | 2 | APPROVED | Approved application; vendor account created |
| RegistrationStatus | 3 | REJECTED | Rejected application |

Registration detail returns status `{value,name,label,message}`, list and timeline status `{value,name,label}`, vendorAccount.userActive `{value,name,label}`. `name` is stable; label/message are localized. Document values and allowed subsets per endpoint. Never mistake a Spatie role name, database foreign key, or localized label for the integer enum.

## 5. Postman collection status and rules

**File:** [`docs/postman/BaytFolio.postman_collection.json`](https://github.com/m-hassan00096/internship_api/blob/aca7de48c5f8803162ea39826406dc0dd29a2dcc/docs/postman/BaytFolio.postman_collection.json)  
**Commit:** `aca7de4`; the repository had no Postman collection before this commit.  
**Format:** Postman Collection v2.1 JSON.

| Measurement | Reported at generation/verification |
|---|---:|
| Original request items | 168 |
| Revised request items | 176 |
| Existing scoped request items updated | 35 |
| Missing routes added | 8 |
| Scoped request items | 43 (41 unique routes + 2 employee-login variants) |
| Other request items left unchanged | 133 |
| Saved response examples (scoped) | 465 |
| Example counts | 200: 80; 201: 6; 302: 1; 400: 64; 401: 46; 403: 90; 404: 48; 422: 94; 429: 20; 500: 16 |

Added `send-otp` to Admin/Vendor/Client, Client Google callback, and all four Mobile password-reset routes. Corrected wrong keys such as `login` instead of recovery `email`, `token` instead of `resetToken`, `password_confirmation` instead of `passwordConfirmation`, and unrelated rating/comment bodies in registration and OTP requests. Added English descriptions for input types, required fields, enum meanings and allowable subsets, and localized Arabic/English response examples. Added collection variables for sample/test values and empty secret/token variables; substitute real test credentials in a private environment. `{{url}}` should include `/api`; request paths include `/v1`.

Scope was limited to Auth, OTP, and Registration (including vendor approval/support). Profile, rooms, showrooms, packages, promotions, reviews, roles, staff, and CMS were not audited as part of the Postman update. The non-scoped items may still contain invalid bodies, empty paths, stale methods/keys, or missing response examples. They are intentionally unchanged. Do not imply that all 176 requests have been verified.

**Verification level:** JSON parsed; method/path coverage and example envelope/selected key assertions were checked programmatically; preservation of the 133 other items was checked; GitHub commit/branch/file verified. Examples are static contract illustrations, NOT live responses. Postman/Newman execution, full official schema validation and integration behavior were not verified. Before calling the auth collection production-ready, compare each saved example to exact controller/service/exception behavior and execute appropriate cases in a safe environment. Do not invent success, validation or error responses just to fill a status-code matrix; a GET with no validated input does not necessarily have a 422 case.

## 6. Auth review backlog (not implemented)

The four-axis review raised the following findings. Treat them as a backlog to revalidate on the latest source; severity is a proposed priority, not a declaration of a confirmed exploit. User has so far authorized only the eight commits in section 3. No new security fixes or redesigns are authorized by this handoff.

| ID | Area / finding | Suggested priority | Evidence / recheck |
|---|---|---|---|
| B01 | Dedicated login/OTP request throttling absent in inspected route groups; register can refresh OTP without resend cooldown | P0 | routes/V1/* auth; ClientRegistrationService |
| B02 | INACTIVE conflates administrative disablement with unverified signup; potential unintended reactivation | P0 | UserActive; registration and verifyPhone transitions |
| B03 | Scope middleware checks scope, not account active state; existing web sessions may survive a block | P0 | EnsureUserScope, AdminUserService, staff/team services, session/token guards |
| B04 | Registration and password reset share password_reset_otps keyed by user_id without explicit purpose | P0/P1 | OTP migration/model; both services; prove any cross-purpose impact before claiming vulnerability |
| B05 | Google OAuth stateless web mode; verify state/identity linking/email verification and fail-closed audience config | P0/P1 | GoogleAuthService; verify provider behavior, do not assume exploitability |
| B06 | External email/WhatsApp send occurs inside some DB transactions | P1 | Both OTP services; inspect rollback/lock duration and delivery retry behavior |
| B07 | Phone normalization differs between registration, login, recovery and WhatsApp delivery | P1 | Form Requests, AuthService, MobileService, WhatsAppOtpChannel |
| B08 | Concurrent registration / resend / activation safety needs review | P1 | DB unique constraints, lock coverage, status recheck, token consumption, parallel tests |
| B09 | Account existence leaks in some recovery/registration error paths | P1/P2 | PasswordResetService, ClientRegistrationService; product/security decision required |
| B10 | Inconsistent last_login_at across authentication paths | P2 | Admin LoginController vs other controllers/services |
| B11 | Session/token revocation inconsistent after block or password change | P0/P1 | Profile, reset, Admin staff/user and Vendor team services |
| A01 | Web and Mobile credential checking duplicates logic | P2 | AuthService / MobileService |
| A02 | Repeated construction of auth response data across controllers | P2 | Login, callback, phone verification, set-password controllers; consider shared AuthResource |
| A03 | Session creation / regeneration / permissions team selection distributed across services/controllers | P2 | AuthService, controllers, VendorRegistrationService |
| A04 | OTP policy and lifecycle duplicated | P1/P2 | ClientRegistrationService and PasswordResetService; consider shared OTP service with purpose isolation |
| C01 | forgot-password and send-otp alias same operation | P3 | Keep both documented until frontend usage is known and removal approved |
| C02 | Web vs Mobile response fields inconsistent, including mobile resend metadata | P2 | UserResource, MobileService, GoogleAuthService, AuthRegisterMobileController |
| C03 | Different password-confirmation/key contracts for register/set/reset/change | P2 | Strength already unified; confirmation remains a product/contract decision |
| C04 | Web user.id omitted | P2 | UserResource; confirm frontend need before adding |
| C05 | Mobile GoogleLoginRequest overrides failedValidation without errors | P2 | Form Request vs global handler |
| C06 | Some 405/429/500 framework errors not explicitly wrapped by ApiResponse; no stable business errorCode | P2 | bootstrap/app.php and exceptions; assess actual runtime behavior |
| C07 | Web Google callback returns JSON instead of redirecting to frontend | P2 | GoogleAuthClientController; confirm SPA/browser integration |
| C08 | Route names login/logout reused across portals | P2/P3 | Check route:list and name lookup behavior |
| S01 | Session middleware applied to API group including Mobile; cookie-based CSRF protections need verification; no general Sanctum expiration observed | P0/P1 | bootstrap/app.php, config/session.php, config/sanctum.php, deployed config |
| S02 | Default WhatsApp log driver logs OTP in plaintext; ensure production config does not use it | P0/P1 | config/services.php and WhatsAppOtpChannel; live config not checked |
| S03 | Local Google mock flows exist in service | P2 | app()->isLocal() guards; isolate tests if approved |
| F01 | No common auth/me endpoint observed; Client profile exists separately | P2/P3 | Verify frontend state restoration requirements |
| F02 | Vendor resend activation, shared authenticated password change, logout-all-devices, actual phone verification timestamp | P2/P3 | Potential features, not approved implementation |
| F03 | Apple login missing from design comparison | Product decision | Only implement if current product/design requires it |

`P0` = security/account integrity first; `P1` = important business/data correctness; `P2` = contract/maintainability; `P3` = cleanup/optional feature. Re-rank based on current evidence and user priorities. The user chose to implement a small response cleanup first, so do not treat the suggested order as authorization.

## 7. Tests and delivery gates still pending

Added `AuthResponseContractTest.php`, `PasswordPolicyTest.php`, `AuthLocalizationTest.php`. Updated ClientRegistrationTest, GoogleAuthTest, VendorOnboardingTest, ClientProfileTest, AdminStaffTest, and AdminVendorRegistrationTest as part of individual commits. No PHPUnit run is recorded for this auth branch. Prior execution environment lacked usable dependencies/Composer. Do not report tests as passed just because they exist or a commit was pushed.

Before merge, when the user asks to prepare/test the branch:

1. Fetch the branch HEAD and develop; inspect the compare/diff and any new commits. Use the repository's actual `composer.json`, lockfile, test config, PHP requirements and CI configuration.
2. In a safe checkout/test environment, install dependencies as appropriate, run formatting/syntax checks and `php artisan route:list --path=api/v1`, then targeted PHPUnit/Artisan tests and the relevant regression suite. Never run destructive tests against a production database. Use fake mail/WhatsApp/Google integrations or approved sandbox credentials.
3. Validate Postman structure and compare saved examples with actual test responses for en/ar. Confirm error bodies and HTTP status codes, required/optional fields, and enum subsets.
4. Check backwards compatibility, frontend consumption and cookie/bearer behavior. A zero-conflict merge does not imply functionality is correct.
5. Report actual commands, results and blockers. Create/merge a PR into develop only if the user requests it; check current head, dependencies and mergeability first. Leave main and deployment untouched unless specifically requested.

## 8. Source map for the next AI

Use this pinned [snapshot tree](https://github.com/m-hassan00096/internship_api/tree/aca7de48c5f8803162ea39826406dc0dd29a2dcc) for comparison, and fetch fresh refs before any new review.

| Source | Purpose |
|---|---|
| `routes/api.php`; `routes/V1/{admin,vendor,client,mobile}.php` | Full method/path, prefixes, defaults, middleware and route names |
| `app/Http/Controllers/Api/V1/{Admin,Vendor,Client,Mobile,ResetPassword}/` | Controller orchestration and actual response contract |
| `app/Http/Requests/V1/` | Rules, authorize, prepareForValidation, attributes, messages, custom failedValidation |
| `app/Http/Resources/UserResource.php`; `app/Http/Resources/V1/` | Serialized data and nested resources |
| `app/Services/V1/Auth/` | Credential checks, Google, OTP, password reset, delivery channels |
| `app/Services/V1/Vendor/VendorRegistrationService.php`; `app/Services/V1/Admin/VendorRegistrationService.php` | Vendor enrollment, status transitions, activation |
| `app/Helpers/ApiResponse.php`; `app/Helpers/PasswordRules.php`; `app/Helpers/MediaUrl.php` | Common contract helpers |
| `app/Enums/{HttpStatusCode,UserScope,UserActive,RegistrationStatus}.php` | Status and categorical values |
| `app/Models/`; `database/migrations/`; `database/factories/`; `database/seeders/` | Storage, relations, casts, constraints, seeded permissions/data |
| `bootstrap/app.php`; `app/Exceptions/`; `app/Http/Middleware/`; `config/` | Exception rendering, localization, authentication/authorization, integrations |
| `lang/ar/`; `lang/en/` | Exact localized messages and labels |
| `tests/Feature/`; `phpunit.xml`; `composer.json` | Existing coverage, requirements and runtime checks |
| `docs/postman/BaytFolio.postman_collection.json` | Collection baseline; compare to code, not the other way around |

Related optional design reference from earlier work: [BaytFolio Product UI (Figma)](https://www.figma.com/design/pM6kO8AhJksJu4qkZGsBCN/BaytFolio-%E2%80%94-Product-UI?node-id=0-1). The earlier design comparison was incomplete because the Figma plan rate limit prevented inspection of every screenshot. Reopen the current relevant design only if the user requests design/API alignment; do not assume old screenshots or metadata represent the latest requirements.

## 9. Continue in a new chat

Paste or attach both Markdown files and use this prompt:

> Continue the BaytFolio backend review using the attached Handoff and Review PRD. Connect to GitHub repository m-hassan00096/internship_api, verify the actual branch heads, and use the current fix/auth-contract branch as the review baseline unless I specify another branch. Do not change any file or create a commit until I approve individual findings. Review the next named route group using the full reusable checklist: architecture, business logic/security, per-route request/response, localization, enum semantics, database/performance, redundancy, and Postman coverage. Trace each finding to exact source paths and pinned lines. Clearly separate confirmed defects, risks requiring runtime verification, optional improvements, and already fixed items. After I approve fixes, use one commit per issue and update the scoped Postman documentation in a separate commit. Never merge or deploy without explicit authorization. Tell me which tests were actually run and which checks remain unverified. Respond in Egyptian Arabic with technical English terms.

The next module has not been selected by the user. Select only the requested route group; do not redo the entire auth audit or modify out-of-scope modules. The next deliverable is a read-only findings report, unless the user explicitly requests implementation.

---

**Snapshot verification:** GitHub branch heads, commit history, comparison, file paths, and open PRs rechecked on 2026-12-12. Contract details grounded in the earlier source review and selected re-reads at the pinned HEAD. No new code edits, Postman edits, pushes, merges, deployment or runtime tests performed when preparing this handoff.