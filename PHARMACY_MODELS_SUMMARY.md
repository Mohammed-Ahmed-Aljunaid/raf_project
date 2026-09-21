# Pharmacy Module Models Summary

## 1. Pharmacy Model (`app/Models/Pharmacy.php`)

### Overview
The Pharmacy model extends Laravel's `Authenticatable` and uses the following traits:
- `HasApiTokens` (for Laravel Sanctum API authentication)
- `HasFactory` (for model factories)
- `Notifiable` (for Laravel notifications)
- `HasRoles` (from Spatie Laravel Permission for role-based access control)

### Database Fields
#### Fillable Attributes
- `name`: Pharmacy name
- `phone`: Unique phone number (used for login)
- `governorate`: Governorate/province
- `district`: District
- `address`: Full address
- `latitude`: Decimal (10,7) for precise location
- `longitude`: Decimal (10,7) for precise location
- `password`: Hashed password
- `license_number`: Unique license number
- `license_issued_at`: Date license was issued
- `license_expires_at`: Date license expires
- `license_file`: Path to license document (nullable)
- `insurance_networks`: Comma-separated string of accepted insurance networks
- `status`: Pharmacy status (using `PharmacyStatus` enum)
- `otp_code_hash`: Hashed OTP for phone verification (nullable)
- `otp_expires_at`: OTP expiration timestamp (nullable)
- `phone_verified_at`: Timestamp when phone was verified (nullable)
- `working_hours`: JSON string representing weekly schedule
- `order_acceptance`: Boolean indicating if pharmacy is accepting new orders

#### Hidden Attributes (for serialization)
- `password`: Never returned in API responses
- `remember_token`: Laravel remember token
- `otp_code_hash`: Hashed OTP (security)

### Attribute Casting
- `password`: `hashed` (automatically hashed when set)
- `latitude`: `float`
- `longitude`: `float`
- `license_issued_at`: `date`
- `license_expires_at`: `date`
- `otp_expires_at`: `datetime`
- `phone_verified_at`: `datetime`
- `insurance_networks`: `string` (stored as comma-separated list)
- `working_hours`: `json` (automatically JSON encoded/decoded)
- `order_acceptance`: `boolean`
- `status`: `PharmacyStatus` enum (converts to/from enum)

### Domain Helper Methods
- `isPhoneVerified()`: Returns boolean indicating if phone verification timestamp exists
- `isApproved()`: Returns true if status equals `PharmacyStatus::Approved`
- `isUnderReview()`: Returns true if status equals `PharmacyStatus::UnderReview`
- `hasInsuranceNetwork(string $network)`: Checks if pharmacy accepts a specific insurance network

## 2. Insurance Model (`app/Models/Insurance.php`)

### Overview
Represents a customer's medical insurance policy. Updated to fix PHPStan errors and improve type safety.

### Relationships
- `user()`: BelongsTo relationship with User model
- `coverages()`: HasMany relationship with InsuranceCoverage model

### Key Methods
- `isActive()`: Returns true if insurance status is `InsuranceStatus::Active`
- `isExpired()`: Returns true if insurance status is `InsuranceStatus::Expired`
- `expirationDate()`: Attribute casting expiration date to Carbon instance

## 3. InsuranceCoverage Model (`app/Models/InsuranceCoverage.php`)

### Overview
Represents coverage details for a specific medication under an insurance policy.

### Fields (as per migration)
- `insurance_id`: Foreign key to insurances table
- `medication_name`: Name of the medication
- `generic_name`: Generic medication name (nullable)
- `brand_name`: Brand name (nullable)
- `coverage_percentage`: Decimal (5,2) for percentage coverage
- `copay_amount`: Decimal (10,2) for fixed copay
- `deductible_applicable`: Boolean indicating if deductible applies
- `prior_authorization_required`: Boolean
- `step_therapy_required`: Boolean
- `quantity_limit`: Integer for quantity limit
- `quantity_limit_unit`: String for unit (e.g., "days", "months")
- `notes`: Text for additional information
- Standard timestamps and soft deletes

### Helper Methods (in model)
- `isFullyCovered()`: Returns true if coverage_percentage is 100
- `calculatePatientResponsibility()`: Calculates patient's share based on coverage and copay
- `requiresPriorAuthorization()`: Returns prior_authorization_required flag
- `requiresStepTherapy()`: Returns step_therapy_required flag
- `getQuantityLimit()`: Returns quantity limit with unit

## 4. Pharmacy Factory (`database/factories/PharmacyFactory.php`)

### Overview
Factory for generating test data for Pharmacy model.

### Default State
Generates realistic test data including:
- Company name for pharmacy name
- Unique phone number
- 일어났다 (placeholder password)
- Random governorate/district/address
- Random coordinates
- Unique license number
- Random issue/expiry dates
- UnderReview status (default for new pharmacies)
- Null values for OTP and working hours
- Order acceptance set to true

## Verification
- `composer dump-autoload` runs successfully, confirming PSR-4 autoloading works
- All files follow Laravel naming conventions and namespace structure
- Models are located in `app/Models` directory
- Factories are located in `database/factories` directory

## Next Steps
Once model structure is confirmed, we can proceed to:
1. Create API controllers for pharmacy mobile endpoints
2. Create form requests for validation
3. Create actions for business logic
4. Define API routes
5. Create resources for API responses