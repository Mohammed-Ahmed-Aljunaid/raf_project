# Flutter Mobile vs Filament Admin Screens: Architectural Mapping

*Comprehensive mapping of mobile application screens (Flutter) and web admin panels (Filament) based on SRA specification*

## Table of Contents
1. [Flutter Mobile Application Screens](#1-flutter-mobile-application-screens)
   - [1.1 Customer Mobile Screens](#11-customer-mobile-screens)
   - [1.2 Pharmacy Mobile Screens](#12-pharmacy-mobile-screens)
   - [1.3 Driver Mobile Screens](#13-driver-mobile-screens)
2. [Current API Implementation vs Flutter Requirements](#2-current-api-implementation-vs-flutter-requirements)
   - [2.1 Implemented Endpoints (Phase 1)](#21-implemented-endpoints-phase-1)
   - [2.2 Missing Endpoints for Flutter](#22-missing-endpoints-for-flutter)
3. [Filament Web Admin Panels](#3-filament-web-admin-panels)
   - [3.1 Pharmacy Accreditation Officer Screens](#31-pharmacy-accreditation-officer-screens)
   - [3.2 Operations Officer Screens](#32-operations-officer-screens)
   - [3.3 Driver Distribution Officer (Dispatcher) Screens](#33-driver-distribution-officer-dispatcher-screens)
   - [3.4 Support Officer Screens](#34-support-officer-screens)
   - [3.5 System Director Screens](#35-system-director-screens)
4. [Strict Separation of Concerns](#4-strict-separation-of-concerns)

---

## 1. Flutter Mobile Application Screens

### 1.1 Customer Mobile Screens

#### 1.1.1 Authentication Screens
- **Welcome/Onboarding Screen**
  - Purpose: Initial app introduction, language selection
  - UI Workflow: Splash → Language select → Get started
  - Endpoints: None (static)

- **Login Screen**
  - Purpose: Authenticate existing users
  - UI Workflow: Phone number input → OTP verification → Password set (if new) → Home
  - Endpoints: 
    - POST `/auth/send-otp` (send OTP to phone)
    - POST `/auth/verify-otp` (verify OTP and login/create)
    - POST `/auth/login` (password login for returning users)

- **Registration Screen**
  - Purpose: New user account creation
  - UI Workflow: Name input → Phone input → Governorate selection → District auto-load → Password set → Optional address
  - Endpoints:
    - GET `/api/governorates` (list governorates)
    - GET `/api/districts/{governorate_id}` (load districts)
    - POST `/auth/register` (create account)

#### 1.1.2 Profile & Settings Screens
- **Profile Screen**
  - Purpose: View and edit user profile information
  - UI Workflow: Display name, phone, email → Edit button → Edit form → Save
  - Endpoints:
    - GET `/api/user/profile` (get profile data)
    - PUT `/api/user/profile` (update profile)

- **Address Management Screen**
  - Purpose: Manage customer delivery addresses
  - UI Workflow: List addresses → Add new/edit existing → Form with fields → Save
  - Endpoints:
    - GET `/api/customer/addresses` (list addresses)
    - POST `/api/customer/addresses` (create address)
    - PUT `/api/customer/addresses/{id}` (update address)
    - DELETE `/api/customer/addresses/{id}` (delete address)
    - PUT `/api/customer/addresses/{id}/set-default` (set default address)

- **Insurance Management Screen**
  - Purpose: Manage medical insurance documents
  - UI Workflow: List insurance policies → Add new/view details → Upload documents → Set active
  - Endpoints:
    - GET `/api/customer/insurances` (list insurance)
    - POST `/api/customer/insurances` (create insurance record)
    - GET `/api/customer/insurances/{id}` (get insurance details)
    - PUT `/api/customer/insurances/{id}` (update insurance)
    - DELETE `/api/customer/insurances/{id}` (delete insurance)
    - PUT `/api/customer/insurances/{id}/set-active` (set active insurance)

- **Notification Preferences Screen**
  - Purpose: Configure which notifications user receives
  - UI Workflow: Toggle switches for notification types → Save preferences
  - Endpoints:
    - GET `/api/user/notification-preferences` (get preferences)
    - PUT `/api/user/notification-preferences` (update preferences)

- **Settings Screen**
  - Purpose: App settings and configuration
  - UI Workflow: List of settings options → Navigate to specific setting screens
  - Endpoints: None (mostly local settings)

#### 1.1.3 Home & Navigation Screens
- **Home Screen**
  - Purpose: Main dashboard after login
  - UI Workflow: Bottom navigation → Quick actions (New Order, Read Prescription, Track Orders, Profile)
  - Endpoints:
    - GET `/api/dashboard/stats` (optional dashboard stats)
    - GET `/api/notifications/unread-count` (notification badge)

- **Bottom Navigation**
  - Items: Home, Orders, Prescription Reader, Profile

#### 1.1.4 Order Creation Screens
- **New Order Screen (Entry Point)**
  - Purpose: Start creating a new order
  - UI Workflow: Choose input method → Manual/Medication Search/Prescription Upload
  - Endpoints: None (navigation only)

- **Manual Medication Search Screen**
  - Purpose: Search and add medications manually
  - UI Workflow: Search bar → Auto-suggestions → Select medication → Specify quantity → Add to cart
  - Endpoints:
    - GET `/api/medications/search?q={query}` (search medications)
    - GET `/api/medications/{id}` (get medication details)

- **Prescription Upload Screen**
  - Purpose: Upload and analyze prescription(s)
  - UI Workflow: 
    1. Camera/Gallery picker → Capture/select image
    2. Image quality check (blurry/incomplete detection)
    3. Estimated medication count question (~4 meds, Not sure)
    4. Smart analysis results display
    5. Review/edit detected medications
    6. Add to order
  - Endpoints:
    - POST `/api/prescriptions/upload` (upload prescription image)
    - POST `/api/prescriptions/analyze` (trigger analysis)
    - GET `/api/prescriptions/{id}/analysis` (get analysis results)
    - POST `/api/prescriptions/{id}/review` (review/correct analysis)
    - GET `/api/medications/suggest` (get medication suggestions based on analysis)

- **Multiple Prescriptions Screen**
  - Purpose: Manage multiple prescriptions in one order
  - UI Workflow: List of prescriptions → Tap to view/edit → Add new prescription
  - Endpoints:
    - GET `/api/prescriptions` (list prescriptions for current session/order)
    - POST `/api/prescriptions` (create new prescription record)
    - GET `/api/prescriptions/{id}` (get prescription details)
    - PUT `/api/prescriptions/{id}` (update prescription)
    - DELETE `/api/prescriptions/{id}` (delete prescription)

- **Order Review Screen**
  - Purpose: Review order before submission
  - UI Workflow: 
    - Order summary (medications, quantities, prices)
    - Delivery address selection
    - Delivery time selection
    - Payment method selection
    - Insurance selection
    - Order notes
    - Submit order button
  - Endpoints:
    - GET `/api/delivery-time-options` (get available delivery times)
    - GET `/api/payment-methods` (get available payment methods)
    - POST `/api/orders` (create order)

#### 1.1.5 Order Tracking & Management Screens
- **Orders List Screen**
  - Purpose: View all customer orders with filtering
  - UI Workflow: List view with filters (status, date) → Tap order for details
  - Endpoints:
    - GET `/api/customer/orders` (list customer orders with filters)
    - GET `/api/order-statuses` (get available order statuses for filter)

- **Order Detail Screen**
  - Purpose: View detailed information about a specific order
  - UI Workflow: Tabs for Summary, Timeline, Medications, Payments, Actions
  - Endpoints:
    - GET `/api/orders/{id}` (get order details)
    - GET `/api/orders/{id}/items` (get order items)
    - GET `/api/orders/{id}/audit` (get order audit trail)
    - POST `/api/orders/{id}/cancel` (cancel order if allowed)
    - POST `/api/orders/{id}/refund-request` (request refund if applicable)

- **Order Tracking Screen (Real-time)**
  - Purpose: Track order progress in real-time
  - UI Workflow: Map view showing driver location → Status updates → Estimated arrival time
  - Endpoints:
    - GET `/api/orders/{id}/tracking` (get real-time tracking data)
    - GET `/api/orders/{id}/status-updates` (get status update stream)
    - GET `/api/drivers/location/{driver_id}` (get driver location)

#### 1.1.6 Prescription Reader Service Screens
- **Standalone Prescription Reader Screen**
  - Purpose: Analyze prescription without creating order
  - UI Workflow:
    1. Camera/Gallery picker → Capture/select image
    2. Image quality check
    3. Smart analysis results display
    4. Medication details with confidence levels
    5. "I Need Pharmacist Review" button (if uncertain)
    6. "Convert to Order" button (if satisfied)
  - Endpoints:
    - POST `/api/prescription-reader/upload` (upload for analysis)
    - POST `/api/prescription-reader/analyze` (trigger analysis)
    - GET `/api/prescription-reader/{id}/results` (get analysis results)
    - POST `/api/prescription-reader/{id}/convert-to-order` (convert reading to new order)

- **Prescription Reader Results Screen**
  - Purpose: Display detailed analysis results
  - UI Workflow: 
    - Medication list with name, concentration, form, quantity
    - Confidence indicators for each field
    - Alternative medication suggestions
    - General medication information
    - Action buttons (Need Review, Convert to Order)
  - Endpoints: Same as above

#### 1.1.7 Support & Complaints Screens
- **Help & Support Screen**
  - Purpose: Access support resources and contact options
  - UI Workflow: FAQ list → Contact options (chat, call, email)
  - Endpoints:
    - GET `/api/faq` (get frequently asked questions)
    - GET `/api/support/channels` (get available support channels)

- **Complaint Submission Screen**
  - Purpose: Submit a complaint about an order or medication
  - UI Workflow:
    1. Select order (if order-related) or medication
    2. Select complaint type (wrong medication, damaged, etc.)
    3. Describe issue
    4. Attach images/notes
    5. Submit complaint
  - Endpoints:
    - GET `/api/complaint-types` (get available complaint types)
    - POST `/api/complaints` (submit complaint)
    - POST `/api/complaints/{id}/evidence` (attach evidence to complaint)

- **Complaint Status Screen**
  - Purpose: View status of submitted complaints
  - UI Workflow: List of complaints → Tap for details → View updates/resolution
  - Endpoints:
    - GET `/api/user/complaints` (list user's complaints)
    - GET `/api/complaints/{id}` (get complaint details)
    - GET `/api/complaints/{id}/timeline` (get complaint resolution timeline)

#### 1.1.8 Wallet & Payment Screens
- **Wallet Management Screen**
  - Purpose: Manage electronic wallet accounts and balances
  - UI Workflow: List of wallets → View details → Add money → Withdraw → Transaction history
  - Endpoints:
    - GET `/api/wallets` (list user wallets)
    - GET `/api/wallets/{id}` (get wallet details)
    - POST `/api/wallets/{id}/add-funds` (add money to wallet)
    - POST `/api/wallets/{id}/withdraw` (withdraw from wallet)
    - GET `/api/wallets/{id}/transactions` (get wallet transaction history)

- **Payment Method Selection Screen**
  - Purpose: Select payment method during checkout
  - UI Workflow: Radio buttons for Cash, Wallet, Insurance → Select → Confirm
  - Endpoints: None (uses data from order review screen)

- **Transaction History Screen**
  - Purpose: View payment and refund history
  - UI Workflow: List view with filters (type, date, status) → Tap for details
  - Endpoints:
    - GET `/api/payments/history` (get payment/refund history)
    - GET `/api/payments/{id}` (get transaction details)

### 1.2 Pharmacy Mobile Screens

#### 1.2.1 Authentication Screens
- **Pharmacy Login Screen**
  - Purpose: Authenticate pharmacy users
  - UI Workflow: Phone number input → OTP verification → Password set (if new) → Dashboard
  - Endpoints:
    - POST `/auth/pharmacy/send-otp`
    - POST `/auth/pharmacy/verify-otp`
    - POST `/auth/pharmacy/login`

#### 1.2.2 Dashboard & Overview Screens
- **Pharmacy Dashboard Screen**
  - Purpose: Overview of pharmacy activity and performance
  - UI Workflow: Stats cards → Recent orders → Pending offers → Notifications
  - Endpoints:
    - GET `/api/pharmacy/dashboard/stats`
    - GET `/api/pharmacy/orders/recent`
    - GET `/api/pharmacy/offers/pending`
    - GET `/api/pharmacy/notifications/unread-count`

#### 1.2.3 Profile & Settings Screens
- **Pharmacy Profile Screen**
  - Purpose: View and edit pharmacy profile information
  - UI Workflow: Display info → Edit → Save
  - Endpoints:
    - GET `/api/pharmacy/profile` (get profile)
    - PUT `/api/pharmacy/profile` (update profile)

- **Working Hours Screen**
  - Purpose: Set pharmacy working hours and availability
  - UI Workflow: 
    - Daily schedule editor (open/close times)
    - Break time configuration
    - Special hours (holidays, events)
    - Order acceptance toggle (open/closed)
  - Endpoints:
    - GET `/api/pharmacy/working-hours` (get current hours)
    - PUT `/api/pharmacy/working-hours` (update working hours)
    - PUT `/api/pharmacy/order-acceptance` (toggle order acceptance)

- **License Management Screen**
  - Purpose: View and manage pharmacy license information
  - UI Workflow: Display license details → Upload renewal → View status
  - Endpoints:
    - GET `/api/pharmacy/license` (get license info)
    - POST `/api/pharmacy/license/upload` (upload license document)
    - GET `/api/pharmacy/license/status` (get accreditation status)

- **Insurance Networks Screen**
  - Purpose: Manage which insurance companies/networks pharmacy accepts
  - UI Workflow: List of accepted networks → Add new → Remove → Search available
  - Endpoints:
    - GET `/api/pharmacy/insurance-networks` (get accepted networks)
    - POST `/api/pharmacy/insurance-networks` (add network)
    - DELETE `/api/pharmacy/insurance-networks/{id}` (remove network)
    - GET `/api/insurance-networks/available` (get searchable list of networks)

#### 1.2.4 Order Management Screens
- **New Orders Screen**
  - Purpose: View and respond to new order requests
  - UI Workflow: 
    - List of new orders with customer info (anonymized)
    - Tap order to view details
    - Respond with offer or decline
  - Endpoints:
    - GET `/api/pharmacy/orders/new` (get new order requests)
    - GET `/api/pharmacy/orders/{id}` (get order details for offer)
    - POST `/api/pharmacy/orders/{id}/offer` (submit offer for order)
    - POST `/api/pharmacy/orders/{id}/decline` (decline to offer)

- **Order Offer Screen**
  - Purpose: Create offer for specific medications in an order
  - UI Workflow:
    - Display customer requested medications (anonymized)
    - For each medication: 
      - Availability (as-is/partial/alternative/unavailable)
      - Price and quantity (if available)
      - Alternative medication suggestion (if applicable)
      - Notes
    - Submit offer button
  - Endpoints:
    - GET `/api/pharmacy/orders/{id}/medications` (get order medications)
    - POST `/api/pharmacy/orders/{id}/offer-mediatrication` (offer specific medication)
    - POST `/api/pharmacy/orders/{id}/offer` (submit complete offer)

- **Active Orders Screen**
  - Purpose: View orders currently being processed
  - UI Workflow: List of active orders → Tap for details → Update status
  - Endpoints:
    - GET `/api/pharmacy/orders/active` (get active orders)
    - GET `/api/pharmacy/orders/{id}` (get order details)
    - PUT `/api/pharmacy/orders/{id}/status` (update order status)
    - POST `/api/pharmacy/orders/{id}/reserve` (confirm inventory reservation)

- **Order History Screen**
  - Purpose: View completed order history and analytics
  - UI Workflow: List view with filters → Tap for details → View analytics
  - Endpoints:
    - GET `/api/pharmacy/orders/history` (get order history)
    - GET `/api/pharmacy/orders/{id}` (get order details)
    - GET `/api/pharmacy/analytics` (get pharmacy performance analytics)

#### 1.2.5 Inventory & Medication Management Screens
- **Medication Inventory Screen**
  - Purpose: Manage pharmacy medication inventory
  - UI Workflow: List medications → Add new → Edit quantities → Set reorder alerts
  - Endpoints:
    - GET `/api/pharmacy/inventory` (get pharmacy inventory)
    - POST `/api/pharmacy/inventory` (add/update inventory item)
    - PUT `/api/pharmacy/inventory/{id}` (update inventory item)
    - DELETE `/api/pharmacy/inventory/{id}` (remove inventory item)
    - GET `/api/medications/catalog` (search master medication catalog)

- **Alternative Medications Screen**
  - Purpose: Manage alternative/substitute medications
  - UI Workflow: 
    - List of medications with known alternatives
    - Add/remove alternatives
    - Suggest alternatives for customer orders
  - Endpoints:
    - GET `/api/pharmacy/alternatives` (get alternative medications)
    - POST `/api/pharmacy/alternatives` (add alternative relationship)
    - DELETE `/api/pharmacy/alternatives/{id}` (remove alternative)

#### 1.2.6 Support & Communication Screens
- **Pharmacy Notifications Screen**
  - Purpose: View and manage pharmacy notifications
  - UI Workflow: List view → Tap for details → Mark as read/archive
  - Endpoints:
    - GET `/api/pharmacy/notifications` (get pharmacy notifications)
    - PUT `/api/pharmacy/notifications/{id}/read` (mark notification as read)
    - DELETE `/api/pharmacy/notifications/{id}` (delete notification)

- **Customer Communication Screen**
  - Purpose: Communicate with customers about orders
  - UI Workflow: Chat interface → Send messages → Attach images/documents
  - Endpoints:
    - GET `/api/pharmacy/orders/{id}/chat` (get chat history)
    - POST `/api/pharmacy/orders/{id}/chat` (send message)
    - POST `/api/pharmacy/orders/{id}/chat/attachment` (attach file)

### 1.3 Driver Mobile Screens

#### 1.3.1 Authentication Screens
- **Driver Login Screen**
  - Purpose: Authenticate driver users
  - UI Workflow: Phone number input → OTP verification → Vehicle selection → Dashboard
  - Endpoints:
    - POST `/auth/driver/send-otp`
    - POST `/auth/driver/verify-otp`
    - POST `/auth/driver/login`

#### 1.3.2 Dashboard & Overview Screens
- **Driver Dashboard Screen**
  - Purpose: Overview of assigned tasks and earnings
  - UI Workflow: 
    - Today's tasks summary
    - Active route map
    - Earnings summary
    - Status/set availability toggle
  - Endpoints:
    - GET `/api/driver/dashboard/stats`
    - GET `/api/driver/active-tasks`
    - GET `/api/driver/earnings/today`
    - PUT `/api/driver/status` (set online/offline/on_break)

#### 1.3.3 Profile & Settings Screens
- **Driver Profile Screen**
  - Purpose: View and edit driver profile information
  - UI Workflow: Display info → Edit → Save
  - Endpoints:
    - GET `/api/driver/profile` (get profile)
    - PUT `/api/driver/profile` (update profile)

- **Vehicle Management Screen**
  - Purpose: Manage assigned vehicle information
  - UI Workflow: Display vehicle details → Edit → Report issues
  - Endpoints:
    - GET `/api/driver/vehicle` (get vehicle info)
    - PUT `/api/driver/vehicle` (update vehicle info)
    - POST `/api/driver/vehicle/issue` (report vehicle issue)

#### 1.3.4 Task Management Screens
- **Task List Screen**
  - Purpose: View assigned collection and delivery tasks
  - UI Workflow: 
    - List view grouped by type (collection/delivery)
    - Tap task for details → Start/complete task
    - Filter by status (pending, in_progress, completed)
  - Endpoints:
    - GET `/api/driver/tasks` (get driver's assigned tasks)
    - GET `/api/driver/tasks/{id}` (get task details)
    - PUT `/api/driver/tasks/{id}/start` (start task)
    - PUT `/api/driver/tasks/{id}/complete` (complete task)
    - PUT `/api/driver/tasks/{id}/cancel` (cancel/reassign task)

- **Collection Task Screen (Wizard Interface)**
  - Purpose: Verify medications during pharmacy pickup using step-by-step wizard
  - UI Workflow (Step-by-step):
    1. Arrival confirmation at pharmacy
    2. Medication 1 of N: Show name, image, concentration, form, package, quantity → Verify match
    3. Repeat for each medication in order
    4. Expiration date check for each medication
    5. Final verification and confirmation
    6. Problem reporting (if any discrepancies)
    7. Complete collection and proceed to next task/delivery
  - Endpoints:
    - GET `/api/driver/tasks/{id}/collection/start` (start collection wizard)
    - GET `/api/driver/tasks/{id}/collection/step/{step}` (get step details)
    - PUT `/api/driver/tasks/{id}/collection/step/{step}/verify` (verify step)
    - POST `/api/driver/tasks/{id}/collection/problem` (report problem during collection)
    - PUT `/api/driver/tasks/{id}/collection/complete` (complete collection phase)

- **Delivery Task Screen**
  - Purpose: Complete delivery to customer using OTP verification
  - UI Workflow:
    1. Arrival confirmation at customer location
    2. Request OTP from customer
    3. OTP input field
    4. Verify OTP
    5. Show delivery completion summary
    6. Optional: Collect feedback/rating
  - Endpoints:
    - GET `/api/driver/tasks/{id}/delivery/start` (start delivery verification)
    - PUT `/api/driver/tasks/{id}/delivery/verify-otp` (verify customer OTP)
    - PUT `/api/driver/tasks/{id}/delivery/complete` (mark delivery as complete)
    - POST `/api/driver/tasks/{id}/delivery/feedback` (submit delivery feedback)

#### 1.3.5 Route & Navigation Screens
- **Active Route Screen**
  - Purpose: View and navigate current assigned route
  - UI Workflow: 
    - Map view with all route points
    - Current location tracking
    - Next stop indicator
    - ETA updates
    - Skip/reorder stops (if allowed)
  - Endpoints:
    - GET `/api/driver/active-route` (get current route details)
    - GET `/api/driver/location` (get/update driver location)
    - PUT `/api/driver/route/{id}/reorder` (reorder route stops)
    - PUT `/api/driver/route/{id}/skip/{stop}` (skip route stop)

- **Route History Screen**
  - Purpose: View completed routes and performance metrics
  - UI Workflow: List view → Tap for details → View analytics
  - Endpoints:
    - GET `/api/driver/routes/history` (get route history)
    - GET `/api/driver/routes/{id}` (get route details)
    - GET `/api/driver/analytics/routes` (get route performance analytics)

#### 1.3.6 Earnings & Wallet Screens
- **Earnings Screen**
  - Purpose: View driver earnings and payment history
  - UI Workflow: 
    - Summary cards (today, week, month, total)
    - Transaction list with filters
    - Payment method settings
    - Withdrawal request
  - Endpoints:
    - GET `/api/driver/earnings/summary` (get earnings summary)
    - GET `/api/driver/earnings/transactions` (get earnings transactions)
    - POST `/api/driver/earnings/withdraw` (request withdrawal)

- **Wallet Screen (Driver)**
  - Purpose: Manage driver wallet for platform payments
  - UI Workflow: 
    - Current balance display
    - Transaction history
    - Add funds (from platform earnings)
    - Transfer to bank
  - Endpoints:
    - GET `/api/driver/wallet` (get wallet details)
    - GET `/api/driver/wallet/transactions` (get wallet transactions)
    - POST `/api/driver/wallet/add-funds` (add earnings to wallet)
    - POST `/api/driver/wallet/transfer` (transfer to bank account)

#### 1.3.7 Support & Issue Reporting Screens
- **Driver Notifications Screen**
  - Purpose: View and manage driver notifications
  - UI Workflow: List view → Tap for details → Mark as read
  - Endpoints:
    - GET `/api/driver/notifications` (get driver notifications)
    - PUT `/api/driver/notifications/{id}/read` (mark notification as read)

- **Issue Reporting Screen**
  - Purpose: Report problems during task execution
  - UI Workflow:
    1. Select task
    2. Select issue type (address problem, customer unavailable, etc.)
    3. Describe issue
    4. Attach images/notes
    5. Submit report
  - Endpoints:
    - GET `/api/driver/issue-types` (get available issue types)
    - POST `/api/driver/issues` (report issue)
    - POST `/api/driver/issues/{id}/evidence` (attach evidence to issue)

---

## 2. Current API Implementation vs Flutter Requirements

### 2.1 Implemented Endpoints (Phase 1)

Based on code review, here are the currently implemented API endpoints:

#### Authentication Endpoints
- POST `/auth/send-otp`
- POST `/auth/verify-otp` 
- POST `/auth/login`
- POST `/auth/register`
- POST `/auth/refresh`
- POST `/auth/logout`

#### Customer Registration Specific
- POST `/auth/register-customer`
- POST `/auth/register-pharmacy`
- POST `/auth/verify-customer-otp`
- POST `/auth/verify-pharmacy-otp` (TODO: Missing, needs implementation)

#### Customer Addresses
- GET `/api/customer/addresses`
- POST `/api/customer/addresses`
- PUT `/api/customer/addresses/{id}`
- DELETE `/api/customer/addresses/{id}`

#### Customer Prescriptions
- POST `/api/customer/prescriptions/upload`
- POST `/api/customer/prescriptions/analyze`

#### Customer Orders
- GET `/api/customer/orders`
- POST `/api/customer/orders`
- GET `/api/customer/orders/{id}`

#### Pharmacy Functionality
- GET `/api/pharmacy/profile`
- PUT `/api/pharmacy/profile`
- GET `/api/pharmacy/orders/new` (concept exists but needs verification)
- POST `/api/pharmacy/orders/{id}/offer` (concept exists)

#### Core Resources
- CustomerResource
- PharmacyResource
- UserResource
- AddressResource
- PrescriptionResource
- OrderSummaryResource
- OrderDetailResource

#### Missing Critical Endpoints Identified
From the SRA analysis and code review, many endpoints required for full Flutter implementation are missing:

### 2.2 Missing Endpoints for Flutter

#### 2.2.1 Customer Missing Endpoints
- **Profile Management**
  - GET `/api/user/profile`
  - PUT `/api/user/profile`

- **Address Management**
  - PUT `/api/customer/addresses/{id}/set-default`

- **Insurance Management** (Completely Missing)
  - GET `/api/customer/insurances`
  - POST `/api/customer/insurances`
  - GET `/api/customer/insurances/{id}`
  - PUT `/api/customer/insurances/{id}`
  - DELETE `/api/customer/insurances/{id}`
  - PUT `/api/customer/insurances/{id}/set-active`

- **Notification Preferences**
  - GET `/api/user/notification-preferences`
  - PUT `/api/user/notification-preferences`

- **Dashboard & Statistics**
  - GET `/api/dashboard/stats`
  - GET `/api/notifications/unread-count`

- **Order Management**
  - GET `/api/order-statuses`
  - GET `/api/delivery-time-options`
  - GET `/api/payment-methods`
  - GET `/api/orders/{id}/items`
  - GET `/api/orders/{id}/audit`
  - POST `/api/orders/{id}/cancel`
  - POST `/api/orders/{id}/refund-request`
  - GET `/api/orders/{id}/tracking`
  - GET `/api/orders/{id}/status-updates`

- **Prescription Reader Service** (Completely Missing)
  - POST `/api/prescription-reader/upload`
  - POST `/api/prescription-reader/analyze`
  - GET `/api/prescription-reader/{id}/results`
  - POST `/api/prescription-reader/{id}/convert-to-order`

- **Support & Complaints**
  - GET `/api/faq`
  - GET `/api/support/channels`
  - GET `/api/complaint-types`
  - POST `/api/complaints`
  - POST `/api/complaints/{id}/evidence`
  - GET `/api/user/complaints`
  - GET `/api/complaints/{id}`
  - GET `/api/complaints/{id}/timeline`

- **Wallet & Payments** (Completely Missing)
  - GET `/api/wallets`
  - GET `/api/wallets/{id}`
  - POST `/api/wallets/{id}/add-funds`
  - POST `/api/wallets/{id}/withdraw`
  - GET `/api/wallets/{id}/transactions`
  - GET `/api/payments/history`
  - GET `/api/payments/{id}`

#### 2.2.2 Pharmacy Missing Endpoints
- **Authentication**
  - POST `/auth/pharmacy/send-otp`
  - POST `/auth/pharmacy/verify-otp`
  - POST `/auth/pharmacy/login`

- **Dashboard & Statistics**
  - GET `/api/pharmacy/dashboard/stats`
  - GET `/api/pharmacy/orders/recent`
  - GET `/api/pharmacy/offers/pending`
  - GET `/api/pharmacy/notifications/unread-count`

- **Profile & Settings**
  - GET `/api/pharmacy/profile`
  - PUT `/api/pharmacy/profile`
  - GET `/api/pharmacy/working-hours`
  - PUT `/api/pharmacy/working-hours`
  - PUT `/api/pharmacy/order-acceptance`
  - GET `/api/pharmacy/license`
  - POST `/api/pharmacy/license/upload`
  - GET `/api/pharmacy/license/status`
  - GET `/api/pharmacy/insurance-networks`
  - POST `/api/pharmacy/insurance-networks`
  - DELETE `/api/pharmacy/insurance-networks/{id}`
  - GET `/api/insurance-networks/available`

- **Order Management**
  - GET `/api/pharmacy/orders/new`
  - GET `/api/pharmacy/orders/{id}`
  - POST `/api/pharmacy/orders/{id}/offer`
  - POST `/api/pharmacy/orders/{id}/decline`
  - GET `/api/pharmacy/orders/active`
  - PUT `/api/pharmacy/orders/{id}/status`
  - POST `/api/pharmacy/orders/{id}/reserve`
  - GET `/api/pharmacy/orders/history`
  - GET `/api/pharmacy/orders/{id}` (duplicate, different scope)
  - GET `/api/pharmacy/analytics`
  - GET `/api/pharmacy/orders/{id}/medications`
  - POST `/api/pharmacy/orders/{id}/offer-medication`

- **Inventory Management**
  - GET `/api/pharmacy/inventory`
  - POST `/api/pharmacy/inventory`
  - PUT `/api/pharmacy/inventory/{id}`
  - DELETE `/api/pharmacy/inventory/{id}`
  - GET `/api/medications/catalog`

- **Alternative Medications**
  - GET `/api/pharmacy/alternatives`
  - POST `/api/pharmacy/alternatives`
  - DELETE `/api/pharmacy/alternatives/{id}`

- **Support & Communication**
  - GET `/api/pharmacy/notifications`
  - PUT `/api/pharmacy/notifications/{id}/read`
  - DELETE `/api/pharmacy/notifications/{id}`
  - GET `/api/pharmacy/orders/{id}/chat`
  - POST `/api/pharmacy/orders/{id}/chat`
  - POST `/api/pharmacy/orders/{id}/chat/attachment`

#### 2.2.3 Driver Missing Endpoints (Completely Missing - No Driver System)
- **Authentication**
  - POST `/auth/driver/send-otp`
  - POST `/auth/driver/verify-otp`
  - POST `/auth/driver/login`

- **Dashboard & Statistics**
  - GET `/api/driver/dashboard/stats`
  - GET `/api/driver/active-tasks`
  - GET `/api/driver/earnings/today`
  - PUT `/api/driver/status`

- **Profile & Settings**
  - GET `/api/driver/profile`
  - PUT `/api/driver/profile`
  - GET `/api/driver/vehicle`
  - PUT `/api/driver/vehicle`
  - POST `/api/driver/vehicle/issue`

- **Task Management**
  - GET `/api/driver/tasks`
  - GET `/api/driver/tasks/{id}`
  - PUT `/api/driver/tasks/{id}/start`
  - PUT `/api/driver/tasks/{id}/complete`
  - PUT `/api/driver/tasks/{id}/cancel`
  - GET `/api/driver/tasks/{id}/collection/start`
  - GET `/api/driver/tasks/{id}/collection/step/{step}`
  - PUT `/api/driver/tasks/{id}/collection/step/{step}/verify`
  - POST `/api/driver/tasks/{id}/collection/problem`
  - PUT `/api/driver/tasks/{id}/collection/complete`
  - GET `/api/driver/tasks/{id}/delivery/start`
  - PUT `/api/driver/tasks/{id}/delivery/verify-otp`
  - PUT `/api/driver/tasks/{id}/delivery/complete`
  - POST `/api/driver/tasks/{id}/delivery/feedback`

- **Route & Navigation**
  - GET `/api/driver/active-route`
  - GET `/api/driver/location`
  - PUT `/api/driver/route/{id}/reorder`
  - PUT `/api/driver/route/{id}/skip/{stop}`

- **Route History & Analytics**
  - GET `/api/driver/routes/history`
  - GET `/api/driver/routes/{id}`
  - GET `/api/driver/analytics/routes`

- **Earnings & Wallet**
  - GET `/api/driver/earnings/summary`
  - GET `/api/driver/earnings/transactions`
  - POST `/api/driver/earnings/withdraw`
  - GET `/api/driver/wallet`
  - GET `/api/driver/wallet/transactions`
  - POST `/api/driver/wallet/add-funds`
  - POST `/api/driver/wallet/transfer`

- **Support & Issue Reporting**
  - GET `/api/driver/notifications`
  - PUT `/api/driver/notifications/{id}/read`
  - GET `/api/driver/issue-types`
  - POST `/api/driver/issues`
  - POST `/api/driver/issues/{id}/evidence`

---

## 3. Filament Web Admin Panels

Filament will be used exclusively for administrative/operational roles that require web-based dashboards with advanced data management capabilities.

### 3.1 Pharmacy Accreditation Officer Screens

#### 3.1.1 Dashboard Screen
- **Purpose**: Overview of accreditation workload and pharmacy status
- **Components**:
  - Stats cards (Pending applications, Approved today, Rejected this week)
  - Recent applications table
  - Expiring licenses notice
  - Geographic distribution map
- **Filament Resources/Pages**:
  - `app/Filament/Resources/PharmacyLicenseApplicationResource.php`
  - `app/Filament/Pages/AccreditationDashboard.php`
  - `app/Filament/Widgets/LicenseApplicationsStats.php`
  - `app/Filament/Widgets/RecentApplicationsTable.php`
  - `app/Filament/Widgets/ExpiringLicensesNotice.php`

#### 3.1.2 License Application Management
- **Purpose**: Review and process pharmacy license applications
- **Components**:
  - Application list with filters (status, date, governorate)
  - Detailed application view with document viewer
  - Approval/rejection workflow with notes
  - Communication history with applicant
- **Filament Resources**:
  - `app/Filament/Resources/PharmacyLicenseApplicationResource.php`
    - Fields: applicant info, license documents, status, review notes
    - Actions: Approve, Reject, Request Clarification
    - Tabs: Application, Documents, Review History, Communication

#### 3.1.3 Pharmacy Management
- **Purpose**: Manage accredited pharmacies and monitor compliance
- **Components**:
  - Pharmacy list with filters (status, governorate, accreditation expiry)
  - Detailed pharmacy profile view
  - License renewal tracking
  - Compliance violation tracking
- **Filament Resources**:
  - `app/Filament/Resources/PharmacyResource.php` (Admin version)
    - Enhanced fields: accreditation status, license expiry, compliance score
    - Actions: Renew License, Suspend, Reactivate, Schedule Audit
    - Tabs: Profile, License, Compliance, Orders Analytics

#### 3.1.4 Reporting & Analytics
- **Purpose**: Generate accreditation reports and analytics
- **Components**:
  - Monthly accreditation trends
  - Geographic accreditation distribution
  - Average processing time
  - Rejection reasons breakdown
- **Filament Components**:
  - Custom pages with charts and reports
  - Export functionality (PDF, Excel)

### 3.2 Operations Officer Screens

#### 3.2.1 Dashboard Screen
- **Purpose**: Real-time operational oversight and issue management
- **Components**:
  - Live order flow visualization
  - Active issue queue
  - Driver availability status
  - Pharmacy performance alerts
  - System health indicators
- **Filament Resources/Pages**:
  - `app/Filament/Pages/OperationsDashboard.php`
  - `app/Filament/Widgets/LiveOrderFlow.php`
  - `app/Filament/Widgets/ActiveIssueQueue.php`
  - `app/Filament/Widgets/DriverAvailabilityStatus.php`
  - `app/Filament/Widgets/PharmacyPerformanceAlerts.php`

#### 3.2.2 Order Management & Oversight
- **Purpose**: Monitor and intervene in order processing workflows
- **Components**:
  - Orders list with advanced filters (status, pharmacy, driver, issue type)
  - Bulk order actions (escalate, reassign, prioritize)
  - Order timeline visualization
  - Issue escalation and tracking
- **Filament Resources**:
  - `app/Filament/Resources/OrderResource.php` (Admin/Ops version)
    - Enhanced fields: current status, assigned driver, issue flags, SLA timers
    - Actions: Escalate Issue, Reassign Driver, Prioritize Order, Mark as Fraud
    - Tabs: Overview, Timeline, Items, Payments, Audit, Issues

#### 3.2.3 Driver Management
- **Purpose**: Manage driver fleet and monitor performance
- **Components**:
  - Driver list with filters (status, vehicle type, rating, active tasks)
  - Detailed driver profile with performance metrics
  - Vehicle assignment and maintenance tracking
  - Availability and scheduling management
- **Filament Resources**:
  - `app/Filament/Resources/DriverResource.php`
    - Fields: personal info, vehicle assignment, status, ratings, earnings
    - Actions: Assign Vehicle, Set Status, Schedule Maintenance, Top Up Wallet
    - Tabs: Profile, Vehicle, Performance, Earnings, Tasks History
  - `app/Filament/Resources/VehicleResource.php`
    - Fields: vehicle info, assignment status, maintenance schedule, issues
    - Actions: Assign to Driver, Schedule Maintenance, Report Issue, Retire Vehicle

#### 3.2.4 Issue & Complaint Management
- **Purpose**: Track, escalate, and resolve operational issues and complaints
- **Components**:
  - Issue list with filters (type, severity, status, date)
  - Detailed issue view with resolution workflow
  - Complaint management with SLA tracking
  - Root cause analysis tools
- **Filament Resources**:
  - `app/Filament/Resources/IssueResource.php`
    - Fields: issue type, description, severity, status, resolution
    - Actions: Assign Owner, Escalate, Resolve, Mark as Duplicate
    - Tabs: Details, Timeline, Resolution, Prevention
  - `app/Filament/Resources/ComplaintResource.php`
    - Enhanced workflow with insurance coordination and refund processing

#### 3.2.5 Pharmacy Performance Monitoring
- **Purpose**: Monitor and manage pharmacy performance metrics
- **Components**:
  - Pharmacy performance leaderboard
  - Key metrics (acceptance rate, fulfillment time, quality score)
  - Performance improvement plans
  - Incentive program management
- **Filament Resources**:
  - `app/Filament/Resources/PharmacyPerformanceResource.php`
    - Calculated metrics from order data
    - Actions: Send Performance Notice, Create Improvement Plan, Award Bonus
    - Tabs: Overview, Metrics, Improvement Plans, Incentives

### 3.3 Driver Distribution Officer (Dispatcher) Screens

#### 3.3.1 Dashboard Screen
- **Purpose**: Real-time dispatch management and route optimization
- **Components**:
  - Live map view with driver locations
  - Assignment queue with optimization suggestions
  - Route efficiency metrics
  - Available drivers vs pending tasks balance
- **Filament Resources/Pages**:
  - `app/Filament/Pages/DispatcherDashboard.php`
  - `app/Filament/Widgets/LiveDriverMap.php`
  - `app/Filament/Widgets/AssignmentQueue.php`
  - `app/Filament/Widgets/RouteEfficiencyMetrics.php`

#### 3.3.2 Driver Assignment & Management
- **Purpose**: Assign drivers to tasks and manage their workload
- **Components**:
  - Available drivers list with skills/location filtering
  - Task assignment workflow with ETA calculations
  - Driver workload balancing
  - Reassignment and substitution management
- **Filament Resources**:
  - `app/Filament/Resources/DriverAssignmentResource.php`
    - Fields: driver, task, ETA, distance, skills match
    - Actions: Assign Driver, Reassign Driver, Swap Drivers, Cancel Assignment
    - Tabs: Assignment Details, Route Optimization, Communication History

#### 3.3.3 Route Planning & Optimization
- **Purpose**: Create and optimize delivery routes for efficiency
- **Components**:
  - Route builder with drag-and-drop interface
  - Optimization algorithms (time, distance, fuel efficiency)
  - Real-time traffic integration
  - Historical performance comparison
- **Filament Resources**:
  - `app/Filament/Resources/RouteResource.php`
    - Fields: start/end points, waypoints, estimated time/distance
    - Actions: Optimize Route, Avoid Traffic, Add Waypoint, Reverse Route
    - Tabs: Overview, Map View, Optimization History, Performance Comparison

#### 3.3.4 Task Queue Management
- **Purpose**: Manage the queue of pending collection and delivery tasks
- **Components**:
  - Priority-based task queue (urgent, standard, scheduled)
  - Auto-assignment rules configuration
  - Task batching for efficiency
  - Escalation procedures for overdue tasks
- **Filament Resources**:
  - `app/Filament/Resources/TaskResource.php` (Dispatcher version)
    - Enhanced fields: priority, SLA deadline, assigned driver, status
    - Actions: Prioritize Task, Batch Tasks, Escalate Overdue, Auto-Assign
    - Tabs: Overview, Queue Analytics, Assignment Rules, SLAs

#### 3.3.5 Analytics & Reporting
- **Purpose**: Monitor dispatch performance and identify optimization opportunities
- **Components**:
  - Driver utilization metrics
  - Route efficiency trends
  - On-time delivery percentages
  - Cost per delivery analysis
- **Filament Components**:
  - Custom analytics pages with charts
  - Exportable reports for management review

### 3.4 Support Officer Screens

#### 3.4.1 Dashboard Screen
- **Purpose**: Overview of support workload and customer satisfaction
- **Components**:
  - Active complaint queue
  - Average resolution time
  - Customer satisfaction scores
  - Common issue trends
- **Filament Resources/Pages**:
  - `app/Filament/Pages/SupportDashboard.php`
  - `app/Filament/Widgets/ActiveComplaintQueue.php`
  - `app/Filament/Widgets/ResolutionTimeTrends.php`
  - `app/Filament/Widgets/SatisfactionScores.php`

#### 3.4.2 Complaint Management System
- **Purpose**: End-to-end management of customer complaints
- **Components**:
  - Complaint list with filters (type, product, severity, status)
  - Detailed complaint investigation workspace
  - Evidence management (images, documents, chat logs)
  - Resolution workflow with refund/replacement options
  - Follow-up and satisfaction tracking
- **Filament Resources**:
  - `app/Filament/Resources/ComplaintResource.php` (Support version)
    - Fields: customer info, order reference, issue type, evidence, resolution
    - Actions: Investigate, Offer Refund, Offer Replacement, Escalate, Close
    - Tabs: Complaint Details, Evidence, Investigation, Resolution, Follow-up

#### 3.4.3 Prescription Clarification Assistance
- **Purpose**: Assist with unclear prescription readings requiring pharmacist review
- **Components**:
  - Prescription clarification queue
  - Side-by-side image comparison tool
  - Pharmacist consultation workflow
  - Response tracking and timing
- **Filament Resources**:
  - `app/Filament/Resources/PrescriptionClarificationResource.php`
    - Fields: prescription image, AI analysis, confidence levels
    - Actions: Request Pharmacist Review, Provide Clarification, Escalate to Support Lead
    - Tabs: Original Image, AI Analysis, Pharmacist Notes, Resolution

#### 3.4.4 Knowledge Base & Training
- **Purpose**: Maintain support knowledge base and training materials
- **Components**:
  - Searchable knowledge base articles
  - Training materials for new support staff
  - Common issue resolution guides
  - Feedback and improvement tracking
- **Filament Resources**:
  - `app/Filament/Resources/KnowledgeBaseArticleResource.php`
  - `app/Filament/Resources/TrainingMaterialResource.php`

#### 3.4.5 Communication & Follow-up
- **Purpose**: Manage ongoing communication with users about issues
- **Components**:
  - Communication history tracking
  - Automated follow-up workflows
  - Escalation timers and notifications
  - Satisfaction survey management
- **Filament Components**:
  - Custom communication tracking widgets
  - Automated follow-up action sequences

### 3.5 System Director Screens

#### 3.5.1 Dashboard Screen
- **Purpose**: Complete platform overview and strategic monitoring
- **Components**:
  - Key performance indicators (KPIs) summary
  - Real-time system health monitoring
  - User growth and adoption metrics
  - Financial performance overview
  - Alert center for critical issues
- **Filament Resources/Pages**:
  - `app/Filament/Pages/SystemDirectorDashboard.php`
  - `app/Filament/Widgets/KPIsSummary.php`
  - `app/Filament/Widgets/SystemHealthMonitor.php`
  - `app/Filament/Widgets/UserGrowthMetrics.php`
  - `app/Filament/Widgets/FinancialOverview.php`
  - `app/Filament/Widgets/AlertCenter.php`

#### 3.5.2 User & Role Management
- **Purpose**: Manage all users, roles, and permissions in the system
- **Components**:
  - User list with advanced filtering and bulk actions
  - Role and permission management interface
  - Permission audit and compliance reporting
  - Impersonation and troubleshooting tools
- **Filament Resources**:
  - `app/Filament/Resources/UserResource.php` (System Director version)
    - Enhanced fields: roles, permissions, last login, status, impersonation token
    - Actions: Impersonate User, Reset Password, Toggle Status, Bulk Role Update
    - Tabs: Profile, Roles & Permissions, Activity Log, Security
  - `app/Filament/Resources/SystemRoleResource.php`
    - Fields: role name, description, permissions, assigned users
    - Actions: Edit Role, Clone Role, Delete Role, Export Permissions
    - Tabs: Overview, Permissions, Assigned Users, Audit History
  - `app/Filament/Resources/PermissionResource.php`
    - Fields: permission name, description, module, risk level
    - Actions: Grant Permission, Revoke Permission, Create Permission, Delete Permission

#### 3.5.3 System Configuration & Settings
- **Purpose**: Manage platform-wide configuration and settings
- **Components**:
  - General settings (platform name, contact info, time zone)
  - Feature flags and toggles
  - Rate limiting and throttling controls
  - Payment gateway configurations
  - Notification service settings
- **Filament Resources**:
  - `app/Filament/Resources/SystemSettingResource.php`
    - Fields: setting key, value, type, description, is_editable
    - Actions: Update Setting, Reset to Default, Export Settings, Import Settings
    - Tabs: General, Features, Payments, Notifications, Security

#### 3.5.4 Financial & Revenue Management
- **Purpose**: Monitor financial performance and revenue streams
- **Components**:
  - Revenue breakdown by source (delivery fees, premium services, etc.)
  - Payment processing metrics and success rates
  - Refund and chargeback analysis
  - Tax reporting and compliance tools
- **Filament Resources**:
  - `app/Filament/Resources/TransactionResource.php`
    - Fields: transaction type, amount, status, user reference, fees
    - Actions: Refund Transaction, Dispute Chargeback, Export for Tax
    - Tabs: Overview, Revenue Streams, Payment Methods, Refunds, Taxes
  - `app/Filament/Resources/RevenueAnalyticsResource.php`
    - Calculated financial metrics and trends

#### 3.5.5 Analytics & Business Intelligence
- **Purpose**: Advanced analytics for strategic decision making
- **Components**:
  - Custom report builder with saved reports
  - Cohort analysis and user retention metrics
  - Funnel analysis for conversion optimization
  - Geographic performance analysis
  - Predictive analytics and forecasting
- **Filament Components**:
  - Custom report builder interface
  - Export functionality (PDF, Excel, CSV)
  - Scheduled report generation and distribution
  - Data visualization library integration

#### 3.5.6 Audit & Compliance
- **Purpose**: Ensure regulatory compliance and maintain audit trails
- **Components**:
  - Complete audit trail viewer with filtering
  - Data export and retention management
  - Compliance report generation for regulators
  - Security event monitoring and alerting
- **Filament Resources**:
  - `app/Filament/Resources/AuditLogResource.php`
    - Fields: event type, user, IP address, timestamp, changes
    - Actions: Export Audit Trail, Filter by Date/User, Search Events
    - Tabs: Overview, User Activity, System Events, Security Alerts
  - `app/Filament/Resources/ComplianceReportResource.php`
    - Pre-built compliance reports for various regulations
    - Actions: Generate Report, Schedule Report, Export Report

---

## 4. Strict Separation of Concerns

### 4.1 Mobile App (Flutter) Responsibilities
**Exclusive to Flutter Mobile Applications:**
- All customer-facing interfaces and workflows
- All pharmacy staff mobile interfaces 
- All driver mobile interfaces
- Real-time camera and image processing (prescription scanning)
- GPS location services and mapping
- Push notifications for timely alerts
- Offline capability with sync when reconnected
- Device-specific features (biometric auth, secure storage)
- Native UI/UX optimizations for mobile form factors

**Prohibited in Flutter:**
- Administrative data management functions
- Bulk data operations
- Complex reporting and analytics
- System configuration changes
- User role and permission management
- Financial reconciliation and auditing

### 4.2 Web Admin (Filament) Responsibilities
**Exclusive to Filament Web Admin Panels:**
- All administrative and operational interfaces
- Bulk data operations and batch processing
- Advanced reporting and analytics dashboards
- System configuration and settings management
- User role and permission management
- Financial auditing and reconciliation
- Compliance monitoring and reporting
- Audit trail investigation and analysis
- Mass communication and announcement systems

**Prohibited in Filament:**
- Real-time camera/image processing
- GPS-based navigation and tracking
- Push notification delivery (though can configure what to send)
- Offline data storage and sync
- Mobile-optimized touch interfaces
- Device-specific hardware features

### 4.3 API Contract Boundary
**Shared Responsibility (via well-defined API):**
- Data retrieval and storage
- Business logic execution
- Authentication and authorization
- Validation and data integrity
- Transaction management
- Event triggering and webhook delivery

**API Design Principles:**
- Mobile-optimized endpoints (smaller payloads, specific use cases)
- Admin-optimized endpoints (bulk operations, filtering, pagination)
- Versioned API contracts (`/api/v1/`, `/api/v2/`)
- Clear resource separation (customer vs admin resources)
- Consistent error handling and response formats
- Comprehensive API documentation (OpenAPI/Swagger)

### 4.4 Data Flow Separation
**Mobile App Data Flow:**
```
UI Layer → State Management → API Service Layer → Backend Services
```
- Optimistic UI updates where appropriate
- Local caching for improved responsiveness
- Background sync for non-critical data
- Minimal data transfer for battery/network efficiency

**Web Admin Data Flow:**
```
UI Layer (Filament) → Data Tables/Forms → API Service Layer → Backend Services
```
- Server-side processing for complex operations
- Bulk data handling capabilities
- Advanced filtering and sorting
- Export and import functionality
- Real-time updates via polling or websockets

### 4.5 Security Separation
**Mobile App Security:**
- Device-level encryption for sensitive data
- Biometric authentication where available
- Short-lived tokens with refresh mechanism
- Certificate pinning for API security
- Runtime attack detection and prevention

**Web Admin Security:**
- Multi-factor authentication for administrative access
- Session management with idle timeouts
- IP-based access controls for sensitive operations
- Comprehensive audit logging of all admin actions
- Regular security assessments and penetration testing

**Shared Security:**
- OAuth 2.0 / JWT based authentication
- Role-based access control (RBAC) enforced at API level
- Input validation and sanitization
- Prepared statements to prevent SQL injection
- Rate limiting and DDoS protection
- HTTPS encryption for all API traffic

This architectural mapping ensures that Flutter mobile applications focus on delivering excellent user experiences for customers, pharmacy staff, and drivers, while Filament web admin panels provide powerful operational tools for accreditation officers, operations personnel, dispatchers, support staff, and system directors, with zero overlap in responsibilities and clear separation of concerns maintained through well-defined API contracts.