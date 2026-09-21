# Project Build Roadmap

## Flutter Mobile Screens Map

| Screen Name | User Role | Purpose | Operations | Required Data | Permissions | Backend Relationship |
|-------------|-----------|---------|------------|---------------|-------------|----------------------|
| Splash Screen | All | Initial loading | Navigate to appropriate screen based on auth status | App version, config | None | GET /api/config |
| Onboarding Screens (3) | Customer | Welcome tutorial | Skip or complete onboarding | Onboarding content | None | Static assets |
| Login Screen | Customer, Delivery Employee, Pharmacy | Authenticate users | Login with phone/email & password, Forgot password | Phone/email, password | None | POST /api/login |
| Register Screen | Customer, Pharmacy | Create new account | Submit registration form with OTP verification | Name, phone, governorate, district, password, address (optional), license details (for pharmacy) | None | POST /api/register, POST /api/verify-otp |
| Verify OTP Screen | Customer, Pharmacy | Verify phone number during registration/login | Enter OTP code, Resend OTP | OTP code | None | POST /api/verify-otp |
| Forgot Password Screen | Customer, Delivery Employee, Pharmacy | Reset password | Submit phone/email to receive reset link | Phone/email | None | POST /api/forgot-password |
| Reset Password Screen | Customer, Delivery Employee, Pharmacy | Set new password | Enter new password, confirm | New password, confirm password | None | POST /api/reset-password |
| Home Screen | Customer | Main dashboard | View orders, create new order, access services, view notifications, manage profile | Active orders, pending notifications, user profile, quick actions | Customer: view own data | GET /api/customer/dashboard, GET /api/notifications |
| Main Pharmacy Screen | Pharmacy | Pharmacy dashboard | View incoming orders, make offers, manage account, view earnings | Pending orders, offer requests, pharmacy profile, earnings stats | Pharmacy: view own data, make offers | GET /api/pharmacy/dashboard, GET /api/orders/pending |
| Delivery Dashboard | Delivery Employee | Task management | View assigned tasks, accept/reject tasks, update task status | Assigned tasks, task details, user profile | Delivery Employee: view assigned tasks | GET /api/delivery/tasks |
| Create Order Screen | Customer | Start new order process | Choose order method (manual, prescription, smart assistant) | None | Customer: create order | N/A (navigation screen) |
| Add Medicine Manually Screen | Customer | Search and add medicines to order | Search medicines, select medicine, set quantity, view medicine details | Medicine search results, medicine details (name, image, concentration, form, manufacturer) | Customer: create order | GET /api/medicines/search, GET /api/medicines/{id} |
| Upload Prescription Screen | Customer | Upload prescription for analysis | Capture/upload prescription image, confirm upload | Prescription image preview | Customer: create order | POST /api/prescriptions/upload (image) |
| Prescription Analysis Screen | Customer | Review and confirm prescription analysis | View extracted medicines, adjust quantities, confirm or request pharmacist review | Extracted medicine data (name, concentration, form, quantity, confidence levels), option to request pharmacist review | Customer: create order | GET /api/prescriptions/{id}/analysis, POST /api/prescriptions/{id}/confirm |
| Smart Assistant Screen | Customer | AI-powered medicine identification | Describe symptoms or medicine needs, get suggestions | Symptom description, medicine suggestions | Customer: create order | POST /api/smart-assistant/suggest |
| Address Management Screen | Customer | Manage delivery addresses | Add new address, edit address, set default address, delete address | Address list, address details (name, governorate, district, description, landmark, notes, lat/lng) | Customer: manage own addresses | GET /api/addresses, POST /api/addresses, PUT /api/addresses/{id}, DELETE /api/addresses/{id} |
| Address Selection Screen | Customer | Select delivery address for order | Choose from saved addresses or add new | Address list, option to add new address | Customer: create order | GET /api/addresses |
| Payment Method Screen | Customer | Choose payment method for order | Select payment method (cash, wallet, insurance), add new wallet if needed | Available payment methods, wallet list, insurance details | Customer: create order | GET /api/payment-methods, GET /api/wallets, GET /api/insurance |
| Order Review Screen | Customer | Review order before confirmation | View order summary (medicines, quantities, prices, insurance coverage, delivery fee, total), apply promo codes | Order items, subtotal, insurance coverage, delivery fee, taxes, total, promo code validity | Customer: create order | GET /api/orders/{id}/preview, POST /api/orders/{id}/apply-promo |
| Order Confirmation Screen | Customer | Confirm and pay for order | Enter OTP for verification, select final payment method, confirm order | Order OTP, payment method details | Customer: create order | POST /api/orders/{id}/confirm |
| Order Tracking Screen | Customer | Track order status in real-time | View current status, track driver location, contact driver/support, view timeline | Order status, driver location (if assigned), timeline events, contact info | Customer: view own orders | GET /api/orders/{id}/tracking, GET /api/orders/{id}/driver-location |
| Order History Screen | Customer | View past orders | Filter orders by status, view order details, reorder, leave review | Order list, order details (status, date, total, medicines) | Customer: view own orders | GET /api/orders/history |
| Order Details Screen | Customer | View detailed order information | View complete order information, download invoice, track status, initiate refund/cancellation if eligible | Full order details, timeline, financial breakdown, refund/cancellation eligibility | Customer: view own orders | GET /api/orders/{id} |
| Prescription Reader Screen | Customer | Use Read My Prescription service | Upload prescription, view analysis results, request pharmacist review, convert to order | Prescription image, extracted medicine data, confidence levels, option to consult pharmacist | Customer: use prescription service | POST /api/prescriptions/upload-read, GET /api/prescriptions/{id}/read-analysis |
| Insurance Management Screen | Customer | Manage medical insurance policies | Add new insurance policy, view/edit existing, set primary, delete | Insurance policies list, policy details (company, plan, number, expiry, coverage) | Customer: manage insurance | GET /api/insurance, POST /api/insurance, PUT /api/insurance/{id}, DELETE /api/insurance/{id} |
| Wallet Management Screen | Customer | Manage electronic wallets | View wallet balance, add funds, view transaction history, set default wallet | Wallet list, balance, transaction history | Customer: manage wallets | GET /api/wallets, POST /api/wallets/fund, GET /api/wallets/{id}/transactions |
| Notification Center | Customer | View and manage notifications | View notification list, mark as read, clear notifications | Notification list (type, title, message, timestamp, related object) | Customer: view own notifications | GET /api/notifications, PUT /api/notifications/{id}/read, DELETE /api/notifications |
| Profile Screen | Customer | View and edit profile information | View profile, edit personal details, change password, manage security settings | Profile data (name, phone, email, DOB, etc.), security settings | Customer: manage own profile | GET /api/profile, PUT /api/profile, PUT /api/change-password |
| Help & Support Screen | Customer | Access help resources | View FAQs, contact support, initiate live chat, view terms & policy | FAQ categories, support contact info, live chat availability | Customer: access support | GET /api/faq, POST /api/support-ticket |
| Delivery Task Details Screen | Delivery Employee | View and manage specific delivery task | View task details, navigate to pharmacies/customer, confirm pickups/delivery, report issues | Task details (order info, pickup/delivery locations, medicines to collect/deliver, OTPs, timelines) | Delivery Employee: assigned to task | GET /api/delivery/tasks/{id} |
| Medicine Verification Screen | Delivery Employee | Verify medicines at pharmacy/customer | Scan medicine barcodes, verify details (name, concentration, form, quantity, expiry), report discrepancies | Medicine to verify (expected vs actual), barcode scanner, expiry date input | Delivery Employee: assigned to task | POST /api/delivery/tasks/{id}/verify-medicine |
| Expiry Date Screen | Delivery Employee | Input or scan medicine expiry date | Enter expiry date manually or scan barcode, validate against policy | Medicine details, expiry date input, policy validation result | Delivery Employee: assigned to task | POST /api/delivery/tasks/{id}/check-expiry |
| Problem Report Screen | Delivery Employee | Report issues during delivery | Select problem type, add description, attach photos, submit for resolution | Problem types (wrong medicine, damaged, missing, etc.), description field, photo upload | Delivery Employee: assigned to task | POST /api/delivery/tasks/{id}/report-problem |
| Delivery Confirmation Screen | Delivery Employee | Confirm delivery with customer | Request and verify customer OTP, complete delivery | Customer OTP input, verification result | Delivery Employee: assigned to task | POST /api/delivery/tasks/{id}/confirm-delivery |
| Earnings Screen | Delivery Employee | View earnings and transaction history | View total earnings, pending payouts, transaction history, request payout | Earnings summary, transaction list, payout request status | Delivery Employee: view own earnings | GET /api/delivery/earnings, POST /api/delivery/request-payout |
| Pharmacy Profile Screen | Pharmacy | View and edit pharmacy profile | View profile details, edit information, update working hours, manage license | Pharmacy details (name, contact, address, license, working hours, insurance networks) | Pharmacy: manage own profile | GET /api/pharmacy/profile, PUT /api/pharmacy/profile |
| Pharmacy Order Management Screen | Pharmacy | Manage incoming orders and make offers | View order requests, filter/search, view order details, make offers, manage active offers | Incoming orders, order details, offer creation form, active offers list | Pharmacy: manage offers | GET /api/pharmacy/orders/incoming, POST /api/pharmacy/orders/{id}/offer, GET /api/pharmacy/orders/active |
| Offer Management Screen | Pharmacy | View and manage made offers | View offer status (pending, accepted, rejected, expired), modify/cancel offers if allowed | Offer details, status timeline, modification/cancellation options | Pharmacy: manage own offers | GET /api/pharmacy/offers, PUT /api/pharmacy/offers/{id}, DELETE /api/pharmacy/offers/{id} |
| Pharmacy Earnings Screen | Pharmacy | View earnings and payouts | View total earnings, pending payouts, transaction history, request payout | Earnings summary, transaction list, payout request status | Pharmacy: view own earnings | GET /api/pharmacy/earnings, POST /api/pharmacy/request-payout |
| Pharmacy Settings Screen | Pharmacy | Configure pharmacy preferences | Set working hours, toggle order acceptance, manage notification preferences, set service areas | Working hours, order acceptance toggle, notification settings, service area map | Pharmacy: manage own settings | PUT /api/pharmacy/settings |
| Support Ticket Screen | Customer/Support Employee | View and manage support tickets | View ticket list, view ticket details, add messages, resolve/close ticket | Ticket list, ticket details (subject, description, status, messages, attachments) | Customer: view own tickets; Support Employee: view assigned tickets | GET /api/support/tickets, POST /api/support/tickets, PUT /api/support/tickets/{id} |
| Live Chat Screen | Customer/Support Employee | Real-time chat support | Send/receive messages, attach files, end chat | Chat messages, user info, attachment support | Customer: initiate chat; Support Employee: accept chat | WebSocket: /api/chat/{token} |

## Filament Admin Pages/Resources Map

| Page/Resource Name | User Role | Purpose | Operations | Required Data | Permissions | Backend Relationship |
|--------------------|-----------|---------|------------|---------------|-------------|----------------------|
| Dashboard | System Admin, Operations, Support | Overview of system metrics | View key statistics, recent activities, alerts | User counts, order stats, revenue, system health | Role-based: view assigned metrics | GET /api/admin/dashboard |
| Users Management | System Admin | Manage system users | Create, edit, delete users, assign roles, reset passwords | User list, user details (name, email, role, status, timestamps) | System Admin: manage users | GET /api/admin/users, POST /api/admin/users, PUT /api/admin/users/{id}, DELETE /api/admin/users/{id} |
| Roles & Permissions | System Admin | Configure roles and permissions | Create/edit roles, assign permissions, view role assignments | Roles list, permissions list, role-permission matrix | System Admin: manage roles/permissions | GET /api/admin/roles, POST /api/admin/roles, PUT /api/admin/roles/{id}, DELETE /api/admin/roles/{id}, GET /api/admin/permissions |
| Pharmacies Management | System Admin, Pharmacy Accreditation | Manage pharmacy accounts | View pharmacy applications, approve/reject, manage active pharmacies, suspend/activate | Pharmacy list, application details, verification documents, status, ratings | Pharmacy Accreditation: review applications; System Admin: full manage | GET /api/admin/pharmacies, PUT /api/admin/pharmacies/{id}/approve, PUT /api/admin/pharmacies/{id}/reject, PUT /api/admin/pharmacies/{id}/suspend |
| Medicines Catalog | System Admin | Manage medicine database | Create, edit, delete medicines, manage categories, set default images | Medicine list, medicine details (name, concentration, form, manufacturer, image, active ingredient) | System Admin: manage catalog | GET /api/admin/medicines, POST /api/admin/medicines, PUT /api/admin/medicines/{id}, DELETE /api/admin/medicines/{id} |
| Insurance Companies | System Admin | Manage insurance partners | Create, edit, delete insurance companies, manage networks/plans | Insurance list, company details, networks/plans | System Admin: manage insurance | GET /api/admin/insurance-companies, POST /api/admin/insurance-companies, PUT /api/admin/insurance-companies/{id}, DELETE /api/admin/insurance-companies/{id} |
| Drivers Management | System Admin, Operations | Manage delivery personnel | Create, edit, delete drivers, manage licenses, track performance | Driver list, driver details (name, contact, license, vehicle, status, stats) | Operations: manage drivers; System Admin: full manage | GET /api/admin/drivers, POST /api/admin/drivers, PUT /api/admin/drivers/{id}, DELETE /api/admin/drivers/{id} |
| Orders Management | System Admin, Support | View and manage all orders | View order list, filter/search, view order details, intervene in disputes, issue refunds | Order list, order details (customer, pharmacy, medicines, financials, status, timeline) | Support: view orders, issue refunds; System Admin: full manage | GET /api/admin/orders, GET /api/admin/orders/{id}, POST /api/admin/orders/{id}/refund, POST /api/admin/orders/{id}/cancel |
| Prescriptions Management | System Admin, Support | View and manage prescription data | View prescription list, view analysis results, manage smart assistant training | Prescription list, prescription images, analysis results, confidence data | Support: view prescriptions; System Admin: full manage | GET /api/admin/prescriptions, GET /api/admin/prescriptions/{id} |
| Notifications Management | System Admin | Manage system notifications | Create/edit notification templates, view notification logs, manage FCM/APNs settings | Notification templates, notification logs, service credentials | System Admin: manage notifications | GET /api/admin/notifications, POST /api/admin/notifications, PUT /api/admin/notifications/{id} |
| Payments Management | System Admin, Finance | View and manage transactions | View transaction list, filter/search, view transaction details, process refunds, manage payment gateways | Transaction list, transaction details (amount, method, status, related objects) | System Admin: manage payments | GET /api/admin/payments, GET /api/admin/payments/{id}, POST /api/admin/payments/{id}/refund |
| Complaints Management | System Admin, Support | View and manage complaints | View complaint list, view details, investigate, resolve, assign compensation | Complaint list, complaint details (user, order, issue, evidence, status, resolution) | Support: manage complaints; System Admin: full manage | GET /api/admin/complaints, GET /api/admin/complaints/{id}, POST /api/admin/complaints/{id}/resolve |
| Settings Management | System Admin | Configure system settings | Manage general settings, business rules, fees, limits, features toggles | Settings categories (general, pricing, delivery, security, notifications) | System Admin: manage settings | GET /api/admin/settings, PUT /api/admin/settings |
| Reports & Analytics | System Admin | View system reports and analytics | View predefined reports, create custom reports, export data | Report templates, custom report builder, data export options | System Admin: view reports | GET /api/admin/reports, POST /api/admin/reports/generate |
| Audit Log | System Admin | View system audit trail | View audit logs, filter/search, view detailed log entries | Audit log entries (user, action, resource, timestamp, IP) | System Admin: view audit log | GET /api/admin/audit-log |
| Database Backup | System Admin | Manage database backups | Create/manual backups, view backup history, restore from backup | Backup list, backup details (size, date, type), restore options | System Admin: manage backups | POST /api/admin/backup/create, GET /api/admin/backups, POST /api/admin/backup/{id}/restore |

## Laravel Backend Components Map (Justified & Simplified)

### Core Principle
Only include architectural components (Services, Jobs, Events, etc.) when they solve a concrete problem:
- **Services**: Used when business logic spans multiple models or is complex enough to warrant separation
- **Jobs**: Used for asynchronous operations (external API calls, heavy computation)
- **Events/Listeners**: Used only when genuine decoupling is needed between components
- **Resources**: Used consistently for API response transformation (clean separation of concerns)

### 1. User & Authentication System
**Justification**: Auth workflows benefit from service separation for complex logic and jobs for external APIs

- **Migrations**: `users`, `roles`, `permissions`, `role_user`, `permission_role`, `password_resets`
- **Models**: `User`, `Role`, `Permission`
- **Enums**: `UserStatus` (active, inactive, suspended, pending_verification)
- **Requests**: `LoginRequest`, `RegisterRequest`, `VerifyOtpRequest`, `ForgotPasswordRequest`, `ResetPasswordRequest`
- **Controllers**: `AuthController`, `UserController`
- **API Resources**: `UserResource`, `AuthResource`
- **Actions/Services**: 
  - `AuthService` (handles registration/login workflows with OTP verification)
  - `OtpService` (generates/validates OTPs - reusable across auth flows)
  - *Why*: Registration involves multiple steps (OTP send/verify, user creation) that benefit from encapsulation; OTP logic is reusable
- **Jobs**: `SendOtpJob` (SMS/WhatsApp)
  - *Why*: External API calls are slow and should be asynchronous; improves response times
- **Middleware**: `Authenticate`, `CheckUserStatus` (blocks suspended/inactive users)
  - *Why*: Standard Laravel auth middleware; necessary for route protection
- **Routes**: `api/auth/*`, `api/users/*`
- **Tests**: Feature tests for auth flows (registration, login, password reset), unit tests for OtpService
  - *Why*: Auth is critical path; OtpService contains reusable logic worth testing

### 2. Address Management
**Justification**: Straightforward CRUD - no services/jobs needed

- **Migrations**: `addresses`
- **Models**: `Address`
- **Enums**: `AddressType` (home, work, other)
- **Requests**: `StoreAddressRequest`, `UpdateAddressRequest`
- **Controllers**: `AddressController`
- **API Resources**: `AddressResource`
- **Tests**: CRUD operations, authorization tests (users can only manage own addresses)
  - *Why*: Simple enough that controller + request + model handles complexity; no need for additional abstraction

### 3. Medicine Catalog
**Justification**: Search functionality justifies a service; otherwise standard CRUD

- **Migrations**: `medicines`
- **Models**: `Medicine`
- **Enums**: `DosageForm` (tablet, capsule, syrup, etc.)
- **Requests**: `StoreMedicineRequest`, `UpdateMedicineRequest`, `SearchMedicinesRequest`
- **Controllers**: `MedicineController`
- **API Resources**: `MedicineResource`
- **Actions/Services**: `MedicineSearchService` (handles complex search logic with filters, ranking)
  - *Why*: Search logic (full-text, filters, sorting) is complex enough to warrant separation; reusable across web/Filament
- **Tests**: Search functionality, validation, authorization
  - *Why*: Search is complex feature requiring thorough testing

### 4. Prescription Processing
**Justification**: High complexity in image processing and asynchronous operations

- **Migrations**: `prescriptions`, `prescription_medicines`
- **Models**: `Prescription`, `PrescriptionMedicine`
- **Enums**: `PrescriptionStatus` (uploaded, processing, analyzed, needs_review, confirmed, rejected)
- **Requests**: `UploadPrescriptionRequest`, `ConfirmPrescriptionRequest`
- **Controllers**: `PrescriptionController`
- **API Resources**: `PrescriptionResource`
- **Actions/Services**: `PrescriptionAnalysisService` (coordinates OCR, smart assistant, confidence scoring)
  - *Why*: Analysis involves multiple steps (image preprocessing, OCR, AI model, confidence calculation) that are complex and reusable
- **Jobs**: `AnalyzePrescriptionJob` (runs OCR/AI analysis), `StorePrescriptionImageJob` (saves to cloud storage)
  - *Why*: Image processing is slow and CPU-intensive; must be asynchronous to avoid blocking HTTP requests
- **Tests**: Image upload, analysis flows, confidence calculation
  - *Why*: Critical path for prescription features; requires thorough testing of edge cases

### 5. Order Management
**Justification**: Core business logic with multiple coordination points benefits from service separation

- **Migrations**: `orders`, `order_items`
- **Models**: `Order`, `OrderItem`
- **Enums**: `OrderStatus` (draft, searching, confirmed, preparing, picked_up, out_for_delivery, delivered, cancelled, refunded)
- **Requests**: `StoreOrderRequest`, `ConfirmOrderRequest`
- **Controllers**: `OrderController`
- **API Resources**: `OrderResource`
- **Actions/Services**: 
  - `OrderCreationService` (validates items, calculates subtotal, associates prescriptions)
  - `PricingService` (calculates totals with insurance, delivery fees, discounts)
  - *Why*: Order logic spans multiple models (items, prescriptions) and has complex business rules; services keep controllers thin and enable reuse
- **Jobs**: `AssignDeliveryJob` (finds nearest available driver using geospatial calculations)
  - *Why*: Driver assignment requires geospatial calculations that are slow and benefit from asynchronous processing
- **Tests**: Order lifecycle, pricing calculations, authorization
  - *Why*: Orders are revenue-critical; must be thoroughly tested

### 6. Pharmacy Management
**Justification**: Moderate complexity in offer management justifies service separation

- **Migrations**: `pharmacies`, `pharmacy_insurance_networks`
- **Models**: `Pharmacy`, `PharmacyInsuranceNetwork`
- **Enums**: `PharmacyStatus` (pending_approval, approved, suspended, rejected)
- **Requests**: `StorePharmacyRequest`, `UpdatePharmacyRequest`, `MakeOfferRequest`
- **Controllers**: `PharmacyController`, `PharmacyOfferController`
- **API Resources**: `PharmacyResource`, `PharmacyOfferResource`
- **Actions/Services**: 
  - `PharmacyRegistrationService` (handles approval workflow)
  - `OfferManagementService` (validates offers, calculates totals)
  - *Why*: Registration involves verification steps; offer management has complex validation (insurance, quantities)
- **Tests**: Registration flow, offer making/acceptance, authorization
  - *Why*: Pharmacy onboarding and offers are critical to marketplace function

### 7. Delivery Management
**Justification**: Moderate complexity in task execution justifies service separation

- **Migrations**: `delivery_employees`, `delivery_tasks`, `delivery_task_medicines`
- **Models**: `DeliveryEmployee`, `DeliveryTask`, `DeliveryTaskMedicine`
- **Enums**: `DeliveryTaskStatus` (assigned, pickup_confirmed, out_for_delivery, delivered)
- **Requests**: `AssignDeliveryTaskRequest`, `ConfirmPickupRequest`, `ConfirmDeliveryRequest`
- **Controllers**: `DeliveryTaskController`
- **API Resources**: `DeliveryTaskResource`
- **Actions/Services**: `TaskExecutionService` (handles pickup/delivery confirmation logic)
  - *Why*: Execution logic involves multiple steps (verification, OTP, status updates) that benefit from encapsulation
- **Tests**: Task execution flows, authorization
  - *Why*: Delivery is core to user experience; must be reliable

### 8. Insurance Management
**Justification**: Straightforward CRUD with simple business logic

- **Migrations**: `insurances`
- **Models**: `Insurance`
- **Requests**: `StoreInsuranceRequest`, `UseInsuranceRequest`
- **Controllers**: `InsuranceController`
- **API Resources**: `InsuranceResource`
- **Tests**: Insurance usage, authorization
  - *Why*: Simple enough that controller + request + model handles complexity; insurance logic is basic validation

### 9. Wallet & Payments
**Justification**: Payment processing requires service separation for gateway integration

- **Migrations**: `wallets`, `payments`, `refunds`
- **Models**: `Wallet`, `Payment`, `Refund`
- **Enums**: `WalletType` (bank, mobile_money), `PaymentStatus`, `RefundStatus`
- **Requests**: `StoreWalletRequest`, `FundWalletRequest`, `ProcessPaymentRequest`, `ProcessRefundRequest`
- **Controllers**: `WalletController`, `PaymentController`, `RefundController`
- **API Resources**: `WalletResource`, `PaymentResource`, `RefundResource`
- **Actions/Services**: 
  - `WalletService` (handles transfers between wallets)
  - `PaymentProcessingService` (interfaces with payment gateways)
  - *Why*: Payment gateway integration is complex and security-sensitive; deserves separation
- **Jobs**: `ProcessPaymentJob` (handles gateway communication), `ProcessRefundJob`
  - *Why*: Payment gateway calls are slow and may fail; must be asynchronous with retry logic
- **Tests**: Payment flows, refund processing, authorization, edge cases (insufficient funds, gateway errors)
  - *Why*: Financial transactions are highest risk; require rigorous testing

### 10. Notification System
**Justification**: High volume of external API calls requires job-based processing

- **Migrations**: `notifications`
- **Models**: `Notification`
- **Requests**: `StoreNotificationRequest`, `MarkAsReadRequest`
- **Controllers**: `NotificationController`
- **API Resources**: `NotificationResource`
- **Actions/Services**: `NotificationService` (determines which channels to use, formats content)
  - *Why*: Notification routing logic (which channel for what type) is complex enough to warrant separation
- **Jobs**: `SendPushNotificationJob` (FCM/APNs), `SendSmsNotificationJob` (Twilio/Nexmo)
  - *Why*: All are external API calls that are slow and may fail; must be asynchronous
- **Tests**: Notification delivery, channel selection, authorization
  - *Why*: Notifications are critical for user experience; must be reliable

### Shared Components (Only When Justified)
- **Helpers**: `PriceCalculator` (handles money rounding/currency), `DistanceCalculator` (haversine formula)
  - *Why*: Reusable mathematical/logic operations that don't belong in models/services
- **Traits**: `Sluggable` (for pharmacy/medicine URLs)
  - *Why*: Reusable functionality across multiple models; avoids code duplication
- **Tests**: Test factories
  - *Why*: Reduces boilerplate in test files; improves maintainability

## Dependency-Based Implementation Phases

### Phase 0: Foundation & Authentication
**Goal**: Secure user registration, login, and basic profile management
**What to Create**:
- Backend: Auth system (users, roles, permissions), OtpService, AuthService, SendOtpJob
- Flutter: Splash, onboarding, auth flows (login, register, verify OTP, forgot/reset password)
- **Why**: Auth is foundation for all user-dependent features; asynchronous OTP handling justified
- **Definition of Done**: Users can register/verify via OTP, login/logout securely, manage profile; all auth tests pass

### Phase 1: Medicine Catalog & Search
**Goal**: Enable medicine discovery and browsing
**What to Create**:
- Backend: Medicine model/migration, MedicineSearchService
- Flutter: Medicine search, manual medicine addition
- Filament: Medicine catalog management (CRUD)
- **Why**: Search complexity justifies service; catalog is prerequisite for orders
- **Definition of Done**: Users can search medicines with filters; admins can manage catalog; search tests pass

### Phase 2: Address, Wallet & Payment Systems
**Goal**: Enable address management and financial transactions
**What to Create**:
- Backend: Address, Wallet models/services; PaymentProcessingService, WalletService
- Flutter: Address/wallet management, payment method selection
- Filament: Payment gateway configuration
- **Why**: Financial logic benefits from service separation; no async needed beyond payment jobs
- **Definition of Done**: Users can manage addresses, fund wallets; payment processing tests pass

### Phase 3: Prescription Processing & Order Creation
**Goal**: Enable prescription upload and order creation
**What to Create**:
- Backend: Prescription models/services/jobs, OrderCreationService/PricingService
- Flutter: Prescription upload/analysis, order creation wizard (manual/prescription)
- **Why**: Prescription analysis requires async jobs; order logic spans multiple models justifying services
- **Definition of Done**: Users can upload prescriptions, get analysis, create orders via methods; prescription/job tests pass

### Phase 4: Pharmacy Search & Offer System
**Goal**: Connect customers with pharmacies for fulfillment
**What to Create**:
- Backend: Pharmacy models/services, OfferManagementService
- Flutter: Pharmacy offer viewing, selection
- Filament: Pharmacy portal for viewing orders/making offers
- **Why**: Offer validation justifies service; builds on orders
- **Definition of Done**: System finds pharmacies, pharmacies make offers, customers select offers; offer tests pass

### Phase 5: Order Confirmation & Delivery Assignment
**Goal**: Finalize orders and initiate delivery
**What to Create**:
- Backend: OrderConfirmationService, AssignDeliveryJob
- Flutter: Order confirmation/payment, delivery task screens
- Filament: Dispatcher panel
- **Why**: Order confirmation and delivery assignment justify services/jobs
- **Definition of Done**: Orders confirm with pharmacy reservation; delivery tasks assigned; tests pass

### Phase 6: Delivery Execution & Tracking
**Goal**: Complete the delivery lifecycle with verification
**What to Create**:
- Backend: TaskExecutionService
- Flutter: Medicine verification, expiry check, problem reporting, OTP confirmation
- Filament: Driver management
- **Why**: Verification logic justifies service; tracking is straightforward
- **Definition of Done**: Drivers can verify medicines, report issues, confirm delivery with OTP; execution tests pass

### Phase 7: Notifications & Financial Workflows
**Goal**: Implement alerts, refunds
**What to Create**:
- Backend: NotificationService (with channel jobs), RefundService/ProcessRefundJob
- Flutter: Notification center, refund initiation
- Filament: Notification templates, payment/refund management
- **Why**: External API calls justify jobs; refund logic justifies service
- **Definition of Done**: Users receive notifications for key events; refunds process correctly; tests pass

### Phase 8: Administrative Systems
**Goal**: Enable platform oversight
**What to Create**:
- Backend: Support/Complaint controllers
- Flutter: Help & support, profile settings
- Filament: Full admin panel (all resources)
- **Why**: Support/complaints are simple CRUD; admin panel builds on existing resources
- **Definition of Done**: Admins can manage all entities via Filament; support handles tickets; tests pass

## Justification Summary

This roadmap follows Clean Code principles by:
1. **Only introducing complexity when necessary**: Services, Jobs, and Events are included only when they solve concrete problems (asynchronous processing, complex business logic, genuine decoupling needs)
2. **Keeping cohesive responsibilities together**: Simple CRUD operations (Addresses, Insurance) remain in controllers without unnecessary service layers
3. **Applying SRP intelligently**: Classes have single responsibilities, but we don't split every tiny operation into separate files - we group related operations when cohesion is high
4. **Favoring simplicity**: We start with the simplest working solution and only add abstraction when complexity demands it
5. **Making trade-offs explicit**: For each component, we've considered why a simpler approach would be insufficient and what benefits the abstraction provides

All business requirements from Project_plan_specs.md are preserved, and the roadmap provides a practical, learnable path from foundation to complete system.

---
*Co-Authored-By: Claude Opus 5 (1M context) <noreply@anthropic.com>*