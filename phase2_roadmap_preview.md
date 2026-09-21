# Phase 2 Roadmap Preview: Pharmacy Authentication & Prescription Processing

This document outlines the scope, components, and architectural approach for Phase 2 of the Raf platform development, strictly aligned with the SRA specification and agreed roadmap. Phase 2 focuses on completing pharmacy authentication flows and initiating the prescription processing engine.

## 1. Phase 2 Scope Overview

Phase 2 builds upon the customer-facing foundation established in Phase 1 and extends the system to support pharmacy users. The primary objectives are:

1. **Complete Pharmacy Authentication Flows**: Implement OTP verification, login, logout, and password reset for pharmacy users
2. **Initiate Prescription Processing Engine**: Begin AI-powered prescription analysis with medicine detection capabilities
3. **Establish Pharmacy-Patient Order Flow Foundation**: Create basic structures for pharmacy order management
4. **Maintain Architectural Consistency**: Apply the same clean architecture principles, patterns, and type safety standards from Phase 1

### 1.1 In-Scope Items
- Pharmacy authentication (registration, OTP verification, login, logout, password reset)
- Prescription upload and basic analysis infrastructure
- Medicine detection service interface
- Pharmacy profile management
- Basic order notification structures
- Continued PHPStan type safety maintenance

### 1.2 Out-of-Scope Items (Deferred to Phase 3)
- Advanced prescription analysis (confidence scoring, smart suggestions)
- Full pharmacy order management (acceptance/rejection, fulfillment workflows)
- Driver/delivery management systems
- Administrative panels (Filament)
- Advanced notification systems
- Insurance claim processing

## 2. Component Inventory: Files to Be Created or Modified

The following sections detail all files that will be created or modified during Phase 2, organized by architectural layer.

### 2.1 Domain Layer (Enums & Models)

#### New Enums
- `app/Enums/PharmacyStatus.php` - Pharmacy account statuses (pending, active, suspended, etc.)
- `app/Enums/PrescriptionAnalysisStatus.php` - Analysis pipeline states

#### Modified/New Models
- `app/Models/Pharmacy.php` - Pharmacy profile model (likely exists, needs enhancement)
- `app/Models/PharmacyAddress.php` - Pharmacy location addresses
- `app/Models/PrescriptionAnalysis.php` - Stores AI analysis results
- `app/Models/DetectedMedicine.php` - Individual medicine detections from prescriptions
- `app/Models/MedicineCatalog.php` - Reference medicine database

### 2.2 Application Layer (Requests & Actions)

#### New Form Requests
- `app/Http/Requests/Auth/VerifyPharmacyOtpRequest.php`
- `app/Http/Requests/Auth/PharmacyLoginRequest.php`
- `app/Http/Requests/Pharmacy/UpdatePharmacyProfileRequest.php`
- `app/Http/Requests/Pharmacy/UploadPrescriptionForAnalysisRequest.php`
- `app/Http/Requests/Pharmacy/RequestPasswordResetRequest.php`
- `app/Http/Requests/Pharmacy/ResetPasswordRequest.php`

#### New Actions
- `app/Actions/Auth/VerifyPharmacyOtpAction.php`
- `app/Actions/Auth/PharmacyLoginAction.php`
- `app/Actions/Auth/PharmacyLogoutAction.php`
- `app/Actions/Pharmacy/UpdatePharmacyProfileAction.php`
- `app/Actions/Pharmacy/ProcessPrescriptionAnalysisAction.php`
- `app/Actions/Pharmacy/DetectMedicinesInPrescriptionAction.php` (AI service wrapper)
- `app/Actions/Auth/RequestPharmacyPasswordResetAction.php`
- `app/Actions/Auth/ResetPharmacyPasswordAction.php`

### 2.3 Infrastructure Layer (Migrations & Controllers)

#### New Migrations
- `database/migrations/2026_09_08_000001_create_pharmacies_table.php` (enhance existing)
- `database/migrations/2026_09_08_000002_create_pharmacy_addresses_table.php`
- `database/migrations/2026_09_08_000003_create_prescription_analyses_table.php`
- `database/migrations/2026_09_08_000004_create_detected_medicines_table.php`
- `database/migrations/2026_09_08_000005_create_medicine_catalog_table.php`
- `database/migrations/2026_09_08_000006_add_analysis_fields_to_prescriptions_table.php`

#### New Controllers
- `app/Http/Controllers/Api/V1/Auth/PharmacyController.php` (enhance existing)
- `app/Http/Controllers/Api/V1/Pharmacy/PharmacyProfileController.php`
- `app/Http/Controllers/Api/V1/Pharmacy/PrescriptionAnalysisController.php`
- `app/Http/Controllers/Api/V1/Pharmacy/MedicineCatalogController.php`

### 2.4 Presentation Layer (Resources)

#### New Resources
- `app/Http/Resources/Pharmacy/PharmacyResource.php`
- `app/Http/Resources/Pharmacy/PharmacyProfileResource.php`
- `app/Http/Resources/Pharmacy/PrescriptionAnalysisResource.php`
- `app/Http/Resources/Pharmacy/DetectedMedicineResource.php`
- `app/Http/Resources/Pharmacy/MedicineCatalogResource.php`

## 3. Architectural Purpose & ADR Interaction Flow

Each component follows the clean architecture principles established in Phase 1, ensuring strict separation of concerns and maintainability.

### 3.1 Domain Layer: Business Logic Encapsulation

**Enums** (`app/Enums/*`):
- **Purpose**: Type-safe representation of domain states with encapsulated behavior
- **ADR Flow**: Used by Models for state validation, by Actions for business rule enforcement, by Resources for API presentation
- **Example**: `PharmacyStatus::isActive()` method used in Actions to verify pharmacy can process orders

**Models** (`app/Models/*`):
- **Purpose**: Eloquent models representing domain aggregates with rich behavior
- **ADR Flow**: 
  - Receive data from Actions (via create/update)
  - Provide data to Resources (for API transformation)
  - Expose business methods to Actions (e.g., `canProcessOrder()`, `isAvailable()`)
  - Trigger events that Actions may listen to
- **Example**: `PrescriptionAnalysis` model stores AI results and provides `getConfidenceScore()` method

### 3.2 Application Layer: Use Case Orchestration

**Form Requests** (`app/Http/Requests/*`):
- **Purpose**: Input validation and authorization gatekeepers
- **ADR Flow**:
  - First point of contact for HTTP requests (after middleware)
  - Validate and sanitize input before passing to Actions
  - Return validated data to controller for Action execution
  - Throw authorization exceptions that become 403 responses
- **Example**: `VerifyPharmacyOtpRequest` ensures OTP code is 6 digits before Action processing

**Actions** (`app/Actions/*`):
- **Purpose**: Pure business logic use cases, transaction boundaries
- **ADR Flow**:
  - Receive validated data from Controllers
  - Execute domain logic (Model operations, service integrations)
  - Manage database transactions (`DB::transaction()`)
  - Emit domain events or trigger side effects (audit logs, notifications)
  - Return domain models to Controllers for presentation
- **Example**: `ProcessPrescriptionAnalysisAction`:
  1. Validates pharmacy owns prescription
  2. Calls AI detection service
  3. Stores results in `PrescriptionAnalysis` and `DetectedMedicine` models
  4. Creates audit log
  5. Returns analysis model

### 3.3 Infrastructure Layer: Framework Integration

**Migrations** (`database/migrations/*`):
- **Purpose**: Define database schema matching domain requirements
- **ADR Flow**:
  - Execute during deployment to set up database structure
  - Define tables that Models map to
  - Include constraints that enforce data integrity at DB level
  - Must be backward compatible and reversible
- **Example**: `prescription_analyses` table with foreign keys to prescriptions and pharmacies

**Controllers** (`app/Http/Controllers/*`):
- **Purpose**: HTTP interface adapters (thin layer)
- **ADR Flow**:
  - Receive HTTP requests (after routing/middleware)
  - Validate input via Form Request (dependency injection)
  - Execute appropriate Action (dependency injection)
  - Transform Action return value via Resource
  - Return HTTP response
  - Contain ZERO business logic
- **Example**: `PrescriptionAnalysisController.store()`:
  1. Receives validated request
  2. Calls `ProcessPrescriptionAnalysisAction->execute()`
  3. Transforms returned model with `PrescriptionAnalysisResource`
  4. Returns JSON response

### 3.4 Presentation Layer: API Contract Definition

**Resources** (`app/Http/Resources/*`):
- **Purpose**: Transform internal models to API responses
- **ADR Flow**:
  - Receive domain models from Controllers
  - Select and format data for API consumers
  - Apply `@mixin` annotations for PHPStan property recognition
  - Include relationships conditionally (to prevent N+1)
  - Format dates, enums, and computed properties
- **Example**: `PrescriptionAnalysisResource`:
  - Exposes `id`, `status`, `created_at`
  - Includes `detected_medicines` relationship when loaded
  - Adds `confidence_score` computed property from model method
  - Uses `@mixin \App\Models\PrescriptionAnalysis` for PHPStan safety

## 4. Cross-Layer Integration Examples

### 4.1 Pharmacy Authentication Flow
```
HTTP Request → 
[Route: POST /auth/pharmacy/verify-otp] → 
[VerifyPharmacyOtpRequest (validate)] → 
[VerifyPharmacyOtpAction (execute: verify OTP, activate pharmacy)] → 
[Pharmacy model (update status)] → 
[OrderAudit (log: pharmacy_activated)] → 
[Pharmacy model return] → 
[PharmacyResource (transform)] → 
JSON Response
```

### 4.2 Prescription Analysis Flow
```
HTTP Request → 
[Route: POST /pharmacy/prescriptions/analyze] → 
[UploadPrescriptionForAnalysisRequest (validate file)] → 
[ProcessPrescriptionAnalysisAction (execute:)] → 
[Prescription model (verify ownership)] → 
[DetectMedicinesInPrescriptionAction (AI service call)] → 
[PrescriptionAnalysis model (create)] → 
[DetectedMedicine models (create for each detection)] → 
[OrderAudit (log: analysis_completed)] → 
[PrescriptionAnalysis model return] → 
[PrescriptionAnalysisResource (transform)] → 
JSON Response with detected medicines
```

### 4.3 Medicine Catalog Lookup
```
HTTP Request → 
[Route: GET /pharmacy/medicine-catalog/search] → 
[SearchMedicineCatalogRequest (validate query)] → 
[SearchMedicineCatalogAction (execute: query catalog)] → 
[MedicineCatalog model collection] → 
[MedicineCatalogResource::collection (transform)] → 
JSON Response array of medicines
```

## 5. Type Safety & PHPStan Continuation

Phase 2 will maintain the zero PHPStan error standard established in Phase 1 through:

### 5.1 Proven Techniques Carried Forward
- `@mixin` annotations on all Resources for property recognition
- Explicit return types on all public methods (Actions, Requests)
- `prepareForValidation(): void` in all Form Requests with type casting
- Proper model casts (`'status' => PharmacyStatus::class`, etc.)
- Explicit type hints in collection iterations (`/** @var \App\Models\DetectedMedicine $medicine */`)
- Raw SQL via `DB::statement()` for database-specific features
- Null-safe operators (`?->`) for optional relationships
- Proper ValidationException imports in all Actions

### 5.2 New Type Safety Considerations
- AI service return types (will need proper DTOs for detection results)
- External service integrations (medicine catalog APIs)
- File upload handling (prescription images)
- JSON array structures for complex analysis results
- Collection types for medicine detection arrays

### 5.3 Validation Strategy
All external inputs validated at the Request layer:
- File uploads: MIME type, size, dimensions
- Numeric ranges: confidence scores (0-1), quantities, prices
- String lengths: medicine names, codes, descriptions
- Enum values: analysis sources, statuses
- Array structures: detected medicines, active ingredients

## 6. Implementation Principles

### 6.1 Clean Architecture Adherence
- No business logic in Controllers or Routes
- No database access in Resources or Requests
- All use cases encapsulated in Actions
- Domain models contain only domain behavior
- Dependencies point inward (outer layers depend on inner layers)

### 6.2 Transaction Management
- All modifying Actions use `DB::transaction()`
- Transactions encompass all related model operations
- Audit logging occurs within same transaction
- External service calls happen AFTER transaction commit (when possible)

### 6.3 Error Handling
- Validation exceptions become 422 responses
- Authentication failures become 401 responses
- Authorization failures become 403 responses
- Not found exceptions become 404 responses
- System exceptions become 500 responses (logged)
- All errors follow consistent API error format

### 6.4 Auditing & Compliance
- All significant actions create OrderAudit entries
- Audit entries capture complete before/after states
- Pharmacy-specific actions tracked separately when needed
- Audit logs immutable (insert-only)

## 7. Dependencies & Integration Points

### 7.1 External Services (Phase 2 Foundations)
- **OCR/Tesseract Service**: Prescription image text extraction (interface only in Phase 2)
- **Medicine Dictionary Service**: Basic medicine validation (local database in Phase 2)
- **File Storage**: Local storage for prescription images (using Laravel Storage)
- **Notification Service**: Basic email/SMS interface (placeholder implementations)

### 7.2 Internal Phase 1 Integrations
- **User Model**: Extended for pharmacy-specific properties
- **Sanctum Authentication**: Token-based auth for pharmacy endpoints
- **OrderAudit**: Unified audit logging for all user types
- **Prescription Model**: Enhanced with analysis relationship
- **Order Model**: Foundation for future pharmacy order processing

## 8. Success Criteria & Exit Conditions

Phase 2 is complete when:
1. All pharmacy authentication endpoints return correct responses with zero PHPStan errors
2. Prescription upload and basic analysis infrastructure functions correctly
3. Medicine detection service interface is implemented (can be mocked)
4. All new files follow established architectural patterns
5. PHPStan analysis shows 0 errors in new and modified code
6. Integration tests validate end-to-end pharmacy flows
7. API documentation updated for all new endpoints

### 8.1 Quality Gates
- No new PHPStan errors introduced
- All new code follows PSR-12 coding standards
- Unit test coverage ≥ 80% for new Actions
- Integration tests cover happy path and error cases
- Security review passes for authentication endpoints
- Performance benchmarks meet baseline requirements

This roadmap preview provides a comprehensive blueprint for Phase 2 implementation while maintaining strict adherence to the clean architecture principles and type safety standards established in Phase 1. The actual implementation will follow this plan precisely, creating the specified files with the documented architectural purposes and interaction flows.