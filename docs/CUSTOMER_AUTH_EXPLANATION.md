# Customer Registration & Auth – Clean Architecture Explanation

This document explains each file in the vertical slice for customer registration, why it exists, and how it adheres to Clean Architecture principles. At the end, the Pharmacy Registration challenge requirements are listed.

---

## 1. Migration – `database/migrations/0001_01_01_000000_create_users_table.php`

**What it does**  
Defines the database schema for the `users` table, adding columns for:
- `id` (primary key)
- `name`, `phone` (unique), `governorate`, `district`
- optional `email` (unique when present)
- `password` (stores bcrypt hash)
- OTP fields: `otp_code_hash` (bcrypt hash), `otp_expires_at`, `phone_verified_at`
- `status` (defaults to Active, indexed)
- Laravel defaults: `remember_token`, `timestamps`
- Also creates the standard `password_reset_tokens` and `sessions` tables.

**Why it belongs to the Data Layer**  
- Pure infrastructure: no references to Controllers, Actions, Services, or domain logic.  
- It only states *what* gets stored, not *how* it’s used.  
- The migration can be run in any environment to reproduce the exact schema, enabling reliable tests and deployments.

**Clean Architecture note**  
- The migration depends on the `App\Enums\UserStatus` enum (a domain artifact) but does not depend on any outer-layer code. This is acceptable because the enum is a stable, low‑changing part of the domain.

---

## 2. Model – `app/Models/User.php`

**What it does**  
Represents the User entity with Eloquent‑specific behavior:
- `$fillable`: lists mass‑assignable fields (exactly those from the registration DTO).
- `$hidden`: hides sensitive attributes (`password`, `remember_token`, `otp_code_hash`) so they never appear in JSON/API responses.
- `$casts`: automatically casts dates to `DateTime/Carbon`, the `status` to the `UserStatus` enum, and hashes the `password` via bcrypt.
- Provides convenience methods:  
  - `isPhoneVerified(): bool` – checks if `phone_verified_at` is not null.  
  - `isSuspended(): bool` – checks if status equals `UserStatus::Suspended`.

**Why it belongs to the Domain Layer**  
- The model is an **Entity**: it holds state (`name`, `phone`, …) and behavior that belong to the “user” concept.  
- It knows nothing about HTTP, validation, or controllers – only domain rules and persistence mapping.  
- The model is independent of frameworks; swapping Eloquent for another ORM would only require changing the mapping, not the entity itself.

---

## 3. Service – `app\Services\OtpService.php`

**What it does**  
Encapsulates all OTP‑related logic:
- `generate()`: creates a cryptographically secure 6‑digit OTP, returns plain OTP, its bcrypt hash, and a Carbon expiry (5 minutes from now).  
- `isExpired(?Carbon $expiresAt): bool` – returns true if OTP is null or expired.  
- `matches(string $otp, ?string $hash): bool` – verifies a plain OTP against a stored hash using bcrypt.  
- `private randomDigits(int $length): string` – uses `random_int()` for secure randomness.

**Why it belongs to the Service Layer**  
- A **Service** is a reusable, cross‑cutting concern.  
- The Service knows nothing about Users, requests, or controllers – it only knows how to create, hash, check, and verify OTPs.  
- It can be used by any use case that needs OTPs (customer registration, pharmacy registration, password reset, etc.) without duplication.

---

## 4. Request DTO – `app\Http\Requests\Auth\RegisterCustomerRequest.php`

**What it does**  
Validates and authorizes the incoming HTTP request, acting as a typed Data Transfer Object:
- `authorize(): bool` – returns `true` for public registration.  
- `rules(): array` – defines Laravel validation rules:
  - `name`: required, string, max 255.  
  - `phone`: required, string, international regex, unique in `users` table.  
  - `governorate`, `district`: required strings.  
  - `email`: nullable, email, max 255, unique.  
  - `password`: required, string, min 8, `confirmed` (requires `password_confirmation` field).  
- `messages(): array` – provides clear Arabic validation messages.  
- `prepareForValidation(): void` – trims whitespace from string inputs before validation.

**Why it belongs to the Request Layer (DTO)**  
- The Request sits just outside the domain: it translates raw HTTP input into a clean, validated array (`$request->validated()`) that the Action consumes.  
- It contains no business logic, only validation/authorization.  
- By using a Form Request, we keep the controller thin and centralize validation rules.

---

## 5. Action (UseCase) – `app\Actions\Auth\RegisterCustomerAction.php`

**What it does**  
Executes the registration use case:
- Constructor‑injects `OtpService` (readonly, PHP 8.1+).  
- `execute(array $data): array` runs inside `DB::transaction()` to ensure atomicity.  
- Steps:
  1. Calls `$this->otpService->generate()` → receives plain OTP, hash, expiry.  
  2. Creates a new `User` record via `User::query()->create([...])` (password will be hashed automatically via model cast).  
  3. Stores the OTP hash and expiry, leaves `phone_verified_at` null.  
  4. Sets status to `UserStatus::Pending->value` (business rule: pending until phone verified).  
  5. Assigns the default `customer` role via Spatie (`$user->assignRole(UserRole::Customer->value)`).  
  6. Returns `['user' => $user, 'otp' => $plainOtp]`.

**Why it belongs to the Action / UseCase Layer**  
- The Action orchestrates domain objects (User model) and services (OtpService) but contains **no HTTP knowledge**.  
- It has a single responsibility: register a customer and generate an OTP.  
- It is testable in isolation by mocking the `OtpService` and the DB connection (or using an in‑memory SQLite database).  
- The Action returns a simple array that the Controller knows how to transform; it does not return an HTTP response.

---

## 6. Resource – `app\Http\Resources\CustomerResource.php`

**What it does**  
Transforms the Eloquent User model into a safe JSON API response:
- `toArray(Request $request): array` returns only the fields the client should see:
  - `id`, `name`, `phone`, `email`, `governorate`, `district`
  - `status` as string (from enum)
  - `phone_verified` boolean (from `isPhoneVerified()`)
  - `phone_verified_at` (ISO 8601)
  - `roles` (from Spatie `getRoleNames()`)
  - `created_at`, `updated_at` (ISO 8601)
- It deliberately omits `password`, `otp_code_hash`, `remember_token`, and any other sensitive data.

**Why it belongs to the Presentation Layer (but decoupled from the model)**  
- The Resource decides *how* the domain data is presented to the client, without altering the model itself.  
- It keeps the model clean (no serialization logic inside the model).  
- The same model could be used by different resources (e.g., an admin resource that shows more fields) without changing the entity.

---

## 7. Controller – `app\Http\Controllers\Api\V1\Auth\CustomerController.php`

**What it does**  
Handles HTTP concerns, delegates to the Action, and builds the response via a Resource:
- `register(RegisterCustomerRequest $request, RegisterCustomerAction $action): JsonResponse`
  - Receives a validated request (DTO) and the Action via Laravel’s service container.  
  - Calls `$action->execute($request->validated())` to get the result array.  
  - Builds response data:
    - `customer` → transformed by `CustomerResource`.  
    - `otp_expires_at` → ISO string from the user model.  
    - In debug mode (`APP_DEBUG=true`), adds `dev_otp` for developer convenience (never exposed in production).  
  - Returns `ApiResponse::success($data, 'تم إنشاء الحساب...', 201)`.

**Why it belongs to the Controller Layer (thin)**  
- The Controller is the **outermost layer** (Presentation/HTTP).  
- It is *thin*: it does not contain any business logic – it only receives the request, calls the Action, and formats the output.  
- All business rules live in the Action, Service, Model, and Request.

---

## 8. Route – `routes/api.php`

**What it does**  
Registers the HTTP endpoint that wires everything together:
- `Route::prefix('v1')->group(...)` groups all v1 API routes.  
- Inside the `auth` prefix (no sanctum middleware):
  - Existing endpoints: `/verify-otp`, `/login`, `/logout` (with sanctum middleware).  
  - New endpoint: `Route::post('/customer/register', [CustomerController::class, 'register']);`

**Why it belongs to the Infrastructure Layer (routing)**  
- Routes are part of the framework’s infrastructure layer; they map HTTP requests to controller methods.  
- They contain no business logic, only wiring.

---

## Clean Architecture Summary

| Layer | Responsibility | Direction of Dependencies |
|-------|----------------|---------------------------|
| **Domain** (Entities, Enums) | Business rules, state | Independent; outer layers depend on it |
| **Application** (UseCases / Actions) | Orchestrates use cases | Depends on Domain & Services |
| **Infrastructure** (Services, Repositories, Controllers, Routes, Resources) | Technical concerns | Depends on Application & Domain |
| **Frameworks & Drivers** (Laravel, Eloquent, HTTP) | Delivery mechanisms | Depends on all inner layers |

All dependencies point **inward**; nothing in an outer layer is depended upon by an inner layer.

---

## 🎯 Pharmacy Registration Challenge (Parallel to Customer)

You must now implement a **Pharmacy Registration** endpoint that mirrors the exact same layered structure. Use the same patterns: Migration → Model → Request DTO → Action (using the existing `OtpService`) → Controller → Resource. Register it under a new route (e.g., `POST /api/v1/auth/pharmacy/register`).

### Required Fields (from the Raf platform requirements document)

| Field | Description | Validation / Notes |
|-------|-------------|--------------------|
| `name` | Pharmacy name | `required`, `string`, `max:255` |
| `phone` | Contact phone | `required`, `string`, `unique:pharmacies,phone`, regex `/^\+[1-9]\d{7,14}$/` |
| `governorate` | Governorate | `required`, `string` |
| `district` | District | `required`, `string` |
| `address` | Full address | `required`, `string` |
| `latitude` | Map latitude | `required`, `numeric` (or `decimal(10,7)`) |
| `longitude` | Map longitude | `required`, `numeric` (or `decimal(10,7)`) |
| `password` | Login credential | `required`, `string`, `min:8`, `confirmed` |
| `license_number` | Official pharmacy license | `required`, `string`, `unique:pharmacies,license_number` |
| `license_issued_at` | Date license issued | `required`, `date` |
| `license_expires_at` | Date license expires | `required`, `date`, `after_or_equal:license_issued_at` |
| `license_file` | Optional upload (PDF/JPG/PNG) | `nullable`, `file`, `mimes:pdf,jpg,png`, `max:2048` (KB) |
| `insurance_networks` | Comma‑separated list of networks the pharmacy works with | `nullable`, `string` (could later be a separate table) |
| `status` | Default to `'under_review'` (cannot make offers until approved) | `string`, `default: 'under_review'` (could use enum) |
| OTP fields (same as User) | `otp_code_hash`, `otp_expires_at`, `phone_verified_at` | `nullable`, timestamps/strings as needed |

### Expected Behavior

1. **Validation** returns **422** with clear Arabic messages when required fields missing, phone/license duplicate, dates invalid, wrong file type/size, etc.  
2. **Success** returns **201 Created** with JSON containing:
   - Pharmacy data (via a `PharmacyResource`) – **no password, OTP hash, remember token, or private file path**.  
   - `otp_expires_at` (ISO string).  
   - In `APP_DEBUG=true` only: a `dev_otp` field with the plain OTP (for developer/SMS simulation).  
3. **Database** row in `pharmacies` table:
   - `password` stored as bcrypt hash.  
   - `otp_code_hash` = bcrypt(plain OTP).  
   - `otp_expires_at` = now + 5 minutes.  
   - `status` = `'under_review'`.  
   - The pharmacy automatically has the `pharmacy` role (via Spatie).  

### Files to Create

```
database/migrations/XXXX_XX_XX_XXXXXX_create_pharmacies_table.php
app/Models/Pharmacy.php
app/Http\Requests\Auth\RegisterPharmacyRequest.php
app\Actions\Auth\RegisterPharmacyAction.php
app\Http\Resources\PharmacyResource.php
app\Http\Controllers\Api\V1\Auth\PharmacyController.php
```

Register the route in `routes/api.php` inside the `auth` prefix, e.g.:

```php
Route::post('/pharmacy/register', [PharmacyController::class, 'register']);
```

You may reuse the existing `OtpService` and `ApiResponse`.  
Do **not** modify any of the customer registration files unless you discover a genuine bug.

When you have the files ready, share their contents (or the key snippets) for review. We’ll verify Clean Architecture compliance and then move on to the next feature (prescription handling, order flow, admin panel, etc.).

Good luck – this is the perfect exercise to internalize the patterns! 🚀