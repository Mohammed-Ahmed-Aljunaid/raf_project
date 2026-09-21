# Project Next Steps Roadmap

*Aligned with SRA specification and current implementation status*

## Overview

This roadmap outlines the exact next steps to implement the Raf platform based on the SRA specification analysis and current implementation gaps. It details future files to create across all architectural layers, user role breakdowns, and Filament panel usage.

## Current Implementation Status

Based on the SRA alignment analysis (`sra_alignment_and_corrections.md`):
- **Fully Aligned**: 87 requirements
- **Partially Aligned**: 31 requirements  
- **Not Aligned**: 19 requirements

Critical gaps requiring immediate attention:
1. Medical Insurance System (Section 7) - Completely missing
2. User Roles System (Section 2) - Only 2/8 roles implemented
3. Electronic Wallet Payments (Sections 6.3, 15.7) - Completely missing
4. Standalone "Read My Prescription" Service (Section 5) - Completely missing
5. Driver Management System (Sections 8.3, 9.2, 14, 18) - Completely missing

## User Roles Breakdown

### Mobile App Users
These users primarily interact with the platform via mobile applications (Flutter):

1. **Customer**
   - Primary mobile app users
   - Functions: Account management, address management, prescription upload, order creation/tracking, insurance management, payments, complaints, notifications
   - SRA Sections: 3, 4, 5, 6, 7, 11, 12, 13, 14, 15, 16, 17

2. **Pharmacy Staff**
   - Pharmacy personnel using mobile/tablet interface
   - Functions: Account management, offer creation, prescription processing, order fulfillment, working hours management
   - SRA Sections: 8, 9, 10, 13, 14

3. **Delivery Personnel (Driver)**
   - Delivery personnel using mobile app
   - Functions: Task reception, medication verification (Wizard), expiration date checking, problem reporting, delivery confirmation
   - SRA Sections: 14

### Web Panel/Dashboard Users
These users interact with the platform via web-based dashboards (Filament):

1. **Pharmacy Accreditation Officer**
   - Web dashboard for license verification and pharmacy approval
   - Functions: License application review, document verification, accreditation decisions, communication with pharmacies
   - SRA Sections: 2, 8.2, 18.1

2. **Operations Officer**
   - Web dashboard for operational oversight
   - Functions: Order monitoring, issue escalation, driver management, problem resolution, pharmacy performance tracking
   - SRA Sections: 2, 13.3, 15.4, 16.2, 18.2

3. **Driver Distribution Officer (Dispatcher)**
   - Web dashboard for driver assignment and route optimization
   - Functions: Driver assignment/reassignment, route planning, collection point management, real-time tracking
   - SRA Sections: 2, 14.8, 14.9, 18.3

4. **Support Officer**
   - Web dashboard for customer/pharmacy/driver support
   - Functions: Complaint management, prescription clarification assistance, issue resolution, communication logging
   - SRA Sections: 2, 4.3.7, 15.4, 15.9, 16, 18.1

5. **System Director / Super Admin**
   - Web dashboard for complete platform oversight
   - Functions: System configuration, user role management, analytics, settings management, audit trail review
   - SRA Sections: 2, 18.1, 18.2, 19

## Implementation Phases

### Phase 2.1: Medical Insurance & Payments Foundation
*Addressing critical gaps in Sections 6.3, 7, 15.7, 15.9*

**Files to Create:**

#### Domain Layer (Enums & Models)
- `app/Enums/InsuranceStatus.php` - Insurance document statuses (pending, active, expired, etc.)
- `app/Enums/PaymentMethod.php` - Payment method types (cash, wallet, insurance, etc.)
- `app/Enums/WalletProvider.php` - Electronic wallet providers
- `app/Models/Insurance.php` - Insurance document model
- `app/Models/Payment.php` - Payment transaction model
- `app/Models/Wallet.php` - Electronic wallet account model
- `app/Models/InsuranceCoverage.php` - Per-medication insurance coverage tracking

#### Application Layer (Requests & Actions)
- `app/Http/Requests/Pharmacy/ManageInsuranceRequest.php`
- `app/Http/Requests/Payment/ProcessPaymentRequest.php`
- `app/Http/Requests/Payment/RefundPaymentRequest.php`
- `app/Actions/Pharmacy/AddInsuranceAction.php`
- `app/Actions/Pharmacy/VerifyInsuranceAction.php`
- `app/Actions/Payment/ProcessPaymentAction.php`
- `app/Actions/Payment/RefundPaymentAction.php`
- `app/Actions/Payment/ProcessWalletPaymentAction.php`
- `app/Actions/Payment/ProcessWalletRefundAction.php`

#### Infrastructure Layer (Migrations & Controllers)
- `database/migrations/2026_09_15_000001_create_insurances_table.php`
- `database/migrations/2026_09_15_000002_create_payments_table.php`
- `database/migrations/2026_09_15_000003_create_wallets_table.php`
- `database/migrations/2026_09_15_000004_create_insurance_coverages_table.php`
- `database/migrations/2026_09_15_000005_add_payment_fields_to_orders_table.php`
- `app/Http/Controllers/Api/V1/Pharmacy/InsuranceController.php`
- `app/Http/Controllers/Api/V1/Payment/PaymentController.php`
- `app/Http/Controllers/Api/V1/Payment/WalletController.php`

#### Presentation Layer (Resources)
- `app/Http/Resources/Pharmacy/InsuranceResource.php`
- `app/Http/Resources/Payment/PaymentResource.php`
- `app/Http/Resources/Wallet/WalletResource.php`
- `app/Http/Resources/InsuranceCoverageResource.php`

#### Updated Existing Files
- `app/Http/Requests/Customer/CreateCustomerOrderRequest.php` - Add insurance selection fields
- `app/Actions/Customer/CreateCustomerOrderAction.php` - Implement insurance processing
- `app/Http/Resources/Customer/OrderDetailResource.php` - Add insurance information display
- `app/Models/Order.php` - Add insurance relationship and coverage fields

### Phase 2.2: User Roles & Permissions System
*Addressing critical gaps in Section 2*

**Files to Create:**

#### Domain Layer (Enums & Models)
- `app/Enums/SystemRole.php` - System-level roles (SUPER_ADMIN, OPERATIONS_OFFICER, etc.)
- `app/Models/SystemRole.php` - System role model (extends Spatie Role)
- `app/Models/AdminUser.php` - Administrative user model (extends User)

#### Application Layer (Requests & Actions)
- `app/Http/Requests/Admin/ManageSystemRoleRequest.php`
- `app/Http/Requests/Admin/AssignSystemRoleRequest.php`
- `app/Actions/Admin/CreateSystemRoleAction.php`
- `app/Actions/Admin/AssignSystemRoleAction.php`
- `app/Actions/Admin/RevokeSystemRoleAction.php`

#### Infrastructure Layer (Migrations & Controllers)
- `database/migrations/2026_09_16_000001_create_system_roles_table.php`
- `database/migrations/2026_09_16_000002_create_admin_users_table.php`
- `app/Http/Controllers/Api/V1/Admin/SystemRoleController.php`
- `app/Http/Controllers/Api/V1/Admin/AdminUserController.php`

#### Filament Panel Resources
- `app/Filament/Resources/SystemRoleResource.php`
- `app/Filament/Resources/AdminUserResource.php`
- `app/Filament/Pages/AdminDashboard.php`
- `app/Filament/Pages/RoleManagement.php`
- `app/Filament/Pages/UserManagement.php`

#### Updated Existing Files
- `app/Models/User.php` - Add system role relationships and methods
- `app/Providers/AppServiceProvider.php` - Add role/permission boot logic

### Phase 2.3: Driver Management System
*Addressing critical gaps in Sections 8.3, 9.2, 14, 15, 18*

**Files to Create:**

#### Domain Layer (Enums & Models)
- `app/Enums/DriverStatus.php` - Driver statuses (active, inactive, on_break, suspended)
- `app/Enums/VehicleType.php` - Vehicle types (motorcycle, car, van, truck)
- `app/Models/Driver.php` - Driver model
- `app/Models/Vehicle.php` - Vehicle model
- `app/Models/DriverAssignment.php` - Driver-task assignment model
- `app/Models/Route.php` - Delivery route model
- `app/Models/CollectionPoint.php` - Collection point model

#### Application Layer (Requests & Actions)
- `app/Http/Requests/Driver/ManageDriverRequest.php`
- `app/Http/Requests/Driver/UpdateDriverStatusRequest.php`
- `app/Http/Requests/Driver/AssignVehicleRequest.php`
- `app/Http/Requests/Driver/CreateRouteRequest.php`
- `app/Actions/Driver/RegisterDriverAction.php`
- `app/Actions/Driver/UpdateDriverStatusAction.php`
- `app/Actions/Driver/AssignVehicleAction.php`
- `app/Actions/Driver/CreateRouteAction.php`
- `app/Actions/Driver/OptimizeRouteAction.php`
- `app/Actions/Dispatcher/AssignDriverAction.php`
- `app/Actions/Dispatcher/ReassignDriverAction.php`
- `app/Actions/Dispatcher/OptimizeAssignmentsAction.php`

#### Infrastructure Layer (Migrations & Controllers)
- `database/migrations/2026_09_17_000001_create_drivers_table.php`
- `database/migrations/2026_09_17_000002_create_vehicles_table.php`
- `database/migrations/2026_09_17_000003_create_driver_assignments_table.php`
- `database/migrations/2026_09_17_000004_create_routes_table.php`
- `database/migrations/2026_09_17_000005_create_collection_points_table.php`
- `app/Http/Controllers/Api/V1/Driver/DriverController.php`
- `app/Http/Controllers/Api/V1/Driver/VehicleController.php`
- `app/Http/Controllers/Api/V1/Dispatcher/DispatcherController.php`
- `app/Http/Controllers/Api/V1/Dispatcher/RouteController.php`

#### Presentation Layer (Resources)
- `app/Http/Resources/Driver/DriverResource.php`
- `app/Http/Resources/Driver/VehicleResource.php`
- `app/Http/Resources/Dispatcher/DispatcherResource.php`
- `app/Http/Resources/Dispatcher/RouteResource.php`

#### Filament Panel Resources
- `app/Filament/Resources/DriverResource.php`
- `app/Filament/Resources/VehicleResource.php`
- `app/Filament/Resources/DispatcherResource.php`
- `app/Filament/Resources/RouteResource.php`
- `app/Filament/Pages/DriverManagement.php`
- `app/Filament/Pages/VehicleManagement.php`
- `app/Filament/Pages/DispatcherDashboard.php`

### Phase 2.4: Prescription Services Enhancement
*Addressing gaps in Sections 4.3 and 5*

**Files to Create:**

#### Domain Layer (Enums & Models)
- `app/Enums/PrescriptionAnalysisStatus.php` - Analysis pipeline states
- `app/Enums/MedicineFormType.php` - Pharmaceutical form types
- `app/Models/PrescriptionAnalysis.php` - AI analysis results model
- `app/Models/DetectedMedicine.php` - Individual medicine detections
- `app/Models/MedicineCatalog.php` - Reference medicine database

#### Application Layer (Requests & Actions)
- `app/Http/Requests/Pharmacy/UploadPrescriptionForAnalysisRequest.php`
- `app/Http/Requests/Customer/ReadPrescriptionRequest.php`
- `app/Actions/Pharmacy/ProcessPrescriptionAnalysisAction.php`
- `app/Actions/Pharmacy/DetectMedicinesInPrescriptionAction.php`
- `app/Actions/Customer/ReadPrescriptionAction.php`
- `app/Actions/Customer/ConvertReadingToOrderAction.php`

#### Infrastructure Layer (Migrations & Controllers)
- `database/migrations/2026_09_18_000001_create_prescription_analyses_table.php`
- `database/migrations/2026_09_18_000002_create_detected_medicines_table.php`
- `database/migrations/2026_09_18_000003_create_medicine_catalog_table.php`
- `database/migrations/2026_09_18_000004_add_analysis_fields_to_prescriptions_table.php`
- `app/Http/Controllers/Api/V1/Pharmacy/PrescriptionAnalysisController.php`
- `app/Http/Controllers/Api/V1/Customer/PrescriptionController.php`

#### Presentation Layer (Resources)
- `app/Http/Resources/Pharmacy/PrescriptionAnalysisResource.php`
- `app/Http/Resources/Pharmacy/DetectedMedicineResource.php`
- `app/Http/Resources/Medicine/MedicineCatalogResource.php`
- `app/Http/Resources/Customer/PrescriptionReadResource.php`

#### Updated Existing Files
- `app/Http/Requests/Customer/UploadPrescriptionRequest.php` - Add estimated count fields
- `app/Actions/Customer/UploadPrescriptionAction.php` - Implement count comparison logic
- `app/Models/Prescription.php` - Add analysis relationship

### Phase 2.5: Notification System & Preferences
*Addressing gaps in Sections 17.5 and 17.6*

**Files to Create:**

#### Domain Layer (Enums & Models)
- `app/Enums/NotificationType.php` - Notification types (offer_available, insurance_result, etc.)
- `app/Enums/NotificationChannel.php` - Notification channels (push, email, sms, in_app)
- `app/Enums/NotificationPriority.php` - Notification priorities (low, medium, high, urgent)
- `app/Models/Notification.php` - Notification model
- `app/Models/NotificationPreference.php` - User notification preferences
- `app/Models/NotificationTemplate.php` - Notification templates

#### Application Layer (Requests & Actions)
- `app/Http/Requests/Notification/ManageNotificationPreferenceRequest.php`
- `app/Http/Requests/Notification/SendNotificationRequest.php`
- `app/Actions/Notification/SendNotificationAction.php`
- `app/Actions/Notification/ManageNotificationPreferenceAction.php`
- `app/Actions/Notification/ProcessNotificationQueueAction.php`

#### Infrastructure Layer (Migrations & Controllers)
- `database/migrations/2026_09_19_000001_create_notifications_table.php`
- `database/migrations/2026_09_19_000002_create_notification_preferences_table.php`
- `database/migrations/2026_09_19_000003_create_notification_templates_table.php`
- `app/Http/Controllers/Api/V1/Notification/NotificationController.php`
- `app/Http/Controllers/Api/V1/Notification/PreferenceController.php`

#### Presentation Layer (Resources)
- `app/Http/Resources/Notification/NotificationResource.php`
- `app/Http/Resources/Notification/PreferenceResource.php`
- `app/Http/Resources/Notification/TemplateResource.php`

#### Updated Existing Files
- Various controllers and actions - Add notification triggers at key workflow points
- `app/Providers/AppServiceProvider.php` - Add notification service binding

### Phase 2.6: Electronic Wallet Integration
*Addressing gaps in Sections 6.3 and 15.7*

**Files to Create:**

#### Domain Layer (Enums & Models)
- `app/Enums/WalletTransactionType.php` - Wallet transaction types (deposit, withdrawal, refund, etc.)
- `app/Models/WalletTransaction.php` - Wallet transaction model

#### Application Layer (Requests & Actions)
- `app/Http/Requests/Wallet/ProcessWalletTransactionRequest.php`
- `app/Http/Requests/Wallet/LinkWalletRequest.php`
- `app/Actions/Wallet/LinkWalletAction.php`
- `app/Actions/Wallet/ProcessWalletTransactionAction.php`
- `app/Actions/Wallet/ProcessWalletRefundAction.php`

#### Infrastructure Layer (Migrations & Controllers)
- `database/migrations/2026_09_20_000001_create_wallet_transactions_table.php`
- `app/Http/Controllers/Api/V1/Wallet/WalletController.php`

#### Presentation Layer (Resources)
- `app/Http/Resources/Wallet/WalletTransactionResource.php`

#### Updated Existing Files
- `app/Http/Requests/Payment/ProcessPaymentRequest.php` - Add wallet payment option
- `app/Actions/Payment/ProcessPaymentAction.php` - Implement wallet payment processing
- `app/Http/Requests/Payment/RefundPaymentRequest.php` - Add wallet refund option
- `app/Actions/Payment/RefundPaymentAction.php` - Implement wallet refund processing

## Implementation Timeline & Dependencies

### Immediate Focus (Weeks 1-2)
**Priority: Medical Insurance & Payments Foundation**
- Without insurance system, core platform value proposition is incomplete
- Enables essential pharmacy search filtering and accurate pricing
- Foundation for refund processing and regulatory compliance

### Short-term Focus (Weeks 3-4)
**Priority: User Roles & Driver Management**
- Enables operational scalability
- Required for delivery logistics and pharmacy accreditation workflows
- Foundation for dispatcher and support systems

### Medium-term Focus (Weeks 5-6)
**Priority: Prescription Services & Notifications**
- Enhances core user experience
- Improves prescription accuracy and user trust
- Enables proactive communication and engagement

### Ongoing Enhancements
**Priority: Payment Systems & Refinements**
- Completes payment ecosystem
- Enables refund processing for all payment types
- Provides user control over notification experience

## Filament Panel Implementation Strategy

### Panel Structure
```
/panel/admin/          - System Director (Super Admin) - Full access
/panel/operations/     - Operations Officer - Order oversight, issue resolution
/panel/accreditation/  - Pharmacy Accreditation Officer - License management
/panel/dispatcher/     - Driver Distribution Officer - Driver assignment, routing
/panel/support/        - Support Officer - Complaint management, assistance
```

### Role-Based Access Control
- Each panel protected by middleware checking specific SystemRole permissions
- Shared components (widgets, tables, forms) in `/app/Filament/Components/`
- Custom pages for complex workflows in `/app/Filament/Pages/`
- Resource controllers for standard CRUD operations in `/app/Filament/Resources/`

### Dashboard Examples
**Operations Officer Dashboard:**
- Real-time order status overview
- Active issue escalation queue
- Driver availability and assignment status
- Pharmacy performance metrics
- Upcoming reservations/expirations

**Dispatcher Dashboard:**
- Map view of active drivers and collection points
- Assignment queue with optimization suggestions
- Route efficiency metrics
- Driver availability calendar
- Real-time tracking interface

**Support Officer Dashboard:**
- Complaint ticket management system
- Prescription clarification request queue
- Knowledge base for common issues
- Communication history with users
- Satisfaction metrics and feedback

## Success Criteria & Exit Conditions

### Phase 2 Completion Criteria
1. All medical insurance workflows functional with zero PHPStan errors
2. Electronic payment processing implemented for all provider types
3. Complete user roles system with role-based access control
4. Fully operational driver management and dispatching system
5. Enhanced prescription services with standalone reading capability
6. Comprehensive notification system with user preferences
7. All new and modified code follows PSR-12 and architectural standards
8. PHPStan analysis shows 0 errors in new code
9. Integration tests validate end-to-end workflows for new features
10. API documentation updated for all new endpoints

### Quality Gates
- No new PHPStan errors introduced
- All new code follows PSR-12 coding standards
- Unit test coverage ≥ 80% for new Actions
- Integration tests cover happy path and error cases
- Security review passes for all new endpoints
- Performance benchmarks meet baseline requirements

## Dependencies & Integration Points

### External Services (Phase 2 Foundations)
- **OCR/Tesseract Service**: Prescription image text extraction (interface only in Phase 2)
- **Medicine Dictionary Service**: Basic medicine validation (local database in Phase 2)
- **File Storage**: Local storage for prescription images (using Laravel Storage)
- **Notification Service**: Basic email/SMS interface (placeholder implementations)
- **Payment Gateways**: Electronic wallet provider integrations
- **Mapping Service**: Google Maps/OpenStreetMap for distance calculation and routing

### Internal Phase 1 Integrations
- **User Model**: Extended for pharmacy-specific properties and system roles
- **Sanctum Authentication**: Token-based auth for all API endpoints
- **OrderAudit**: Unified audit logging for all user types
- **Prescription Model**: Enhanced with analysis relationship
- **Order Model**: Foundation for insurance and payment tracking
- **Address Model**: Used for driver routing and distance calculations

## Risk Mitigation

### Technical Risks
1. **Complex Insurance Logic**: Mitigate by starting with basic validation, adding complexity incrementally
2. **Payment Integration**: Mitigate by using abstraction layer and sandbox testing
3. **Real-time Tracking**: Mitigate by implementing basic polling before WebSocket optimization
4. **Role Explosion**: Mitigate by starting with core roles, adding specialized roles as needed

### Operational Risks
1. **Regulatory Compliance**: Mitigate by consulting legal experts on Yemen pharmaceutical regulations
2. **User Adoption**: Mitigate by maintaining backward compatibility and gradual feature rollout
3. **Performance Degradation**: Mitigate by implementing caching and database indexing early

## Conclusion

This roadmap provides a detailed, actionable plan to align the Raf platform with the complete SRA specification. By following this phased approach, we will address critical gaps while maintaining architectural consistency and delivering tangible value at each milestone.

The implementation prioritizes:
1. Core value proposition enhancements (insurance, payments)
2. Operational scalability (user roles, driver management)
3. User experience improvements (prescription services, notifications)
4. Platform completeness (Filament panels for web roles)

Each phase builds upon the previous, ensuring a solid foundation for subsequent development efforts.