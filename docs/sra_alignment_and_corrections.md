# SRA Alignment and Corrections

This document highlights discrepancies between the current project roadmap/documentation and the official SRA specification (D:\raf_sra.pdf), and provides revised development steps strictly aligned with the SRA document.

## Executive Summary

After analyzing the SRA specification, several key discrepancies were found in the current roadmap and understanding:

1. **User Role Misunderstanding**: The current roadmap overemphasizes Filament/web dashboard usage for roles that the SRA specifies as primarily mobile-app users (especially delivery drivers).

2. **Missing Core Features**: The SRA specifies critical features not adequately covered in the current roadmap (prescription OCR/analysis, intelligent medicine matching, insurance verification workflows).

3. **Incorrect Priority Order**: Some features are prioritized incorrectly relative to core MVP functionality.

4. **Misunderstanding of "Web Dashboard"**: The SRA envisions limited web dashboard usage, primarily for administrative/back-office functions, not for primary role operations.

## Key Discrepancies Identified

### 1. User Roles and Access Methods

**SRA Specification States:**
- **Customer**: Primary mobile app usage for all operations (registration, browsing, ordering, tracking, profile, etc.)
- **Pharmacy Staff**: Mixed usage - mobile for notifications/alerts, but primary work via web dashboard (Filament) for order management, inventory, offers
- **Delivery Driver**: **Primary mobile app usage** for order acceptance, navigation, pickup/delivery confirmation, earnings tracking (NOT primarily web dashboard)
- **Pharmacy Approver**: Web dashboard (Filament) for license verification and approval workflows
- **Operations/Dispatch/Support/Admin**: Web dashboard (Filament) for their respective functions

**Current Roadmap Issue:**
The current roadmap incorrectly states that delivery drivers primarily use web dashboard, when the SRA clearly indicates they should have a comprehensive mobile experience for core delivery operations.

### 2. Core Platform Features Priority

**SRA Specification Emphasizes as MVP:**
1. Customer registration with OTP verification
2. Prescription upload and intelligent analysis (OCR + visual AI)
3. Manual medicine entry with auto-suggestions
4. Order creation from multiple sources (manual, prescription, smart assistant)
5. Pharmacy discovery and offer reception
6. Offer comparison (price, quantity, insurance)
7. Order confirmation and pharmacy notification
8. Insurance verification workflow
9. Driver assignment and pickup notification
10. Quantity/packaging/expiration verification by driver
11. Consolidation of multi-pharmacy orders
12. Delivery and customer confirmation
13. Payment processing (customer/insurance combo)
14. Rating and review system
15. Comprehensive audit trail

**Current Roadmap Issue:**
While many features are present, the prescription intelligence features (items 2-3 above) are not sufficiently emphasized as core MVP components in the current implementation timeline.

### 3. Revenue Model Clarification

**SRA Specification States:**
- Primary revenue: Delivery fees calculated based on:
  - Basic fee
  - Number of pickup points
  - Distances
  - Order priority
  - Time
  - Area
  - Operational capacity
- Can start simple, evolve to actual route-based calculation

**Current Roadmap Issue:**
The revenue model is not explicitly addressed in the current technical roadmap, though it's implied in future layers.

### 4. Notification System Importance

**SRA Specification States:**
- Critical operational notifications (security, payment, order status) cannot be disabled
- Non-critical notifications may be user-configurable in future
- Notification types include: new offers, alternative approvals, insurance results, driver assignment, order out for delivery, problems, delivery completion, refunds

**Current Roadmap Issue:**
Notification system implementation is not explicitly detailed in the current roadmap.

## Revised Development Steps Aligned with SRA

Based on the SRA specification, the following revised development steps are recommended:

### Phase 1: Core Customer MVP (Mobile-First)
1. **Customer Registration & OTP Verification** (Completed)
   - POST /api/v1/auth/customer/register
   - POST /api/v1/auth/customer/verify-otp

2. **Prescription Processing Engine** (High Priority - SRA Core Feature)
   - Image upload endpoint
   - Image quality validation service
   - Smart medicine detection (visual AI + database matching)
   - Confidence scoring per field (name, concentration, form, quantity, dosage)
   - Expected vs. detected quantity comparison
   - Handling unreadable prescriptions (pharmacist manual entry fallback)
   - Medicine not in database workflow (reviewer approval process)

3. **Medicine Catalog & Suggestions**
   - Auto-complete search for manual medicine entry
   - Medicine details display (image, concentration, form, manufacturer)

4. **Order Creation** (Multiple Input Methods)
   - Manual medicine addition with quantity selection
   - Prescription-based order creation (single/multiple)
   - Smart assistant order creation
   - Mixed source orders (combination of above)

5. **Offer Management System**
   - Pharmacy discovery algorithm (location-based)
   - Offer reception and storage
   - Offer comparison UI (price, quantity, insurance coverage)
   - Offer selection (single/multiple pharmacy)
   - Offer expiration handling

6. **Order Confirmation & Workflow**
   - Customer order confirmation
   - Pharmacy notification
   - Booking deadline implementation
   - Insurance verification integration
   - Pharmacy reservation workflow
   - Driver assignment and notification

### Phase 2: Delivery Operations (Mobile-First for Drivers)
7. **Driver Mobile Application Core**
   - Driver registration/OTP
   - Profile management (license, vehicle type, bank)
   - Mission notification reception
   - Pickup verification workflow (quantity, packaging, expiration)
   - Consolidation confirmation
   - Delivery confirmation
   - Payment receipt viewing
   - Earnings statement

8. **Delivery Fee Calculation Engine**
   - Basic fee + distance + pickup points + priority + time + area + capacity
   - Simple initial implementation evolving to route-based

### Phase 3: Pharmacy Operations (Web Dashboard Primary)
9. **Pharmacy Registration & OTP Verification** (Partially Completed)
   - POST /api/v1/auth/pharmacy/register
   - Pending: POST /api/v1/auth/pharmacy/verify-otp

10. **Pharmacy Web Dashboard (Filament)**
    - Profile management (name, license, address, bank, insurance networks)
    - Order reception and management
    - Specific price setting for regular medicines
    - Order acceptance/rejection with reason codes
    - Reservation workflow
    - Insurance notification viewing
    - Earnings and payment history

### Phase 4: Administrative & Back-Office (Web Dashboard)
11. **Admin Web Dashboard (Filament)**
    - User management (customers, pharmacies, drivers, staff)
    - Role and permission management (Spatie integration)
    - Medicine catalog management
    - Insurance company/network management
    - System settings and configuration

12. **Operations Web Dashboard (Filament)**
    - New orders overview
    - Orders searching for pharmacies
    - Orders waiting for customer confirmation
    - Confirmed orders
    - Orders waiting for pharmacy reservation
    - Failed order tracking
    - Pickup process monitoring
    - En-route order tracking
    - Completed/cancelled orders
    - Refund processes

13. **Dispatcher Web Dashboard (Filament)**
    - Driver assignment and reassignment
    - Pickup point visualization
    - Mission status tracking
    - Route optimization assistance

14. **Pharmacy Approver Web Dashboard (Filament)**
    - Pending pharmacy applications queue
    - License and document verification workflow
    - Approval/rejection with feedback
    - Audit trail for approval decisions

15. **Support Web Dashboard (Filament)**
    - Ticket management system
    - Order history review (customer, pharmacy, driver perspectives)
    - Evidence management (photos, notes)
    - Complaint resolution workflow (refund, resupply, etc.)
    - Audit log viewing

### Phase 5: Advanced Features & Refinements
16. **Automatic Search Expansion** (Future)
    - Expand search radius automatically if insufficient offers

17. **Notification Preferences System** (Future)
    - User-configurable non-critical notifications
    - Protected critical notifications (security, payment, order essentials)

18. **Multi-language Support** (Ongoing)
    - Full Arabic/English support in UI and API messages

## Corrected User Roles Breakdown: Mobile App vs. Web Panels

### 4.1 Mobile App Primary Users (SRA-Aligned)

| Role | Primary Device | Purpose | Key Allowed Actions |
|------|----------------|---------|---------------------|
| **Customer** | Smartphone (iOS/Android) | End-to-end order lifecycle | All operations: registration, profile, addresses, prescription upload, medicine browsing, order creation, offer comparison, order confirmation, tracking, delivery confirmation, payment, rating, support |
| **Delivery Driver** | Smartphone (iOS/Android) | Core delivery operations | Registration/profile, mission acceptance, pickup verification, consolidation confirmation, delivery confirmation, payment viewing, earnings tracking, navigation assistance |
| **Pharmacy Staff** | Smartphone (Secondary) | Alerts and notifications | Receiving new order alerts, offer notifications, basic status updates (Primary work via web dashboard) |

### 4.2 Web Panel Users (Filament - SRA-Aligned)

| Role | Panel Access | Main Responsibilities |
|------|--------------|----------------------|
| **Pharmacy Staff** | Pharmacy Panel | Order management, specific price setting, acceptance/rejection, reservation confirmation, insurance result viewing, earnings/payment history |
| **Pharmacy Approver** | Pharmacy Approver Panel | Review new pharmacy applications, verify licenses/documents, approve/reject, request additional info, maintain audit trail |
| **Operations Officer** | Operations Panel | Monitor order flow, track SLAs, manage delivery zones, handle driver onboarding, performance reporting |
| **Dispatcher** | Dispatcher Panel | Assign missions to drivers, monitor delivery status, reassign if needed, communication logistics |
| **Support Officer** | Support Panel | Manage support tickets, review order histories, handle complaints, process refunds/resupplies, knowledge base management |
| **Admin/System Manager** | Admin Panel | Full system oversight: user/role/permission management, medicine catalog, insurance networks, system settings, audit logs, reports |

## Implementation Priorities Adjustment

Based on SRA analysis, the implementation sequence should prioritize:

1. **Immediate Next Step**: Complete customer OTP verification (already identified)
2. **High Priority**: Prescription processing engine (smart assistant + OCR + validation) - **CORE SRA FEATURE**
3. **High Priority**: Medicine catalog and suggestion system
4. **High Priority**: Multi-source order creation (manual, prescription, smart assistant)
5. **High Priority**: Offer management and comparison system
6. **Medium Priority**: Customer order confirmation and basic workflow
7. **Medium Priority**: Driver mobile core functionality
8. **Medium Priority**: Pharmacy web dashboard core
9. **Lower Priority**: Administrative panels (can be built incrementally)

## Critical Technical Corrections Needed

1. **Prescription Processing Endpoint**: Need dedicated endpoint for prescription upload and analysis
2. **Medicine Suggestion Service**: Auto-complete backend service for medicine search
3. **Confidence Scoring Model**: Backend logic for per-field confidence assessment
4. **Offer Comparison Algorithm**: Logic to rank offers by price, quantity, insurance coverage
5. **Driver Mission Acceptance**: Endpoint for drivers to accept/reject pickup missions
6. **Verification Workflows**: APIs for quantity/packaging/expiration verification at pickup
7. **Consolidation Confirmation**: API for drivers to confirm multi-pharmacy order consolidation
8. **Delivery Fee Calculation Service**: Service implementing the multi-factor fee formula

## Conclusion

The current roadmap requires significant adjustment to align with the SRA specification, particularly:
- Emphasizing mobile-first approach for delivery drivers (not web dashboard primary)
- Elevating prescription processing features to core MVP status
- Clarifying the limited scope of web dashboard usage to administrative/back-office and pharmacy/order management functions
- Implementing the specific notification and fee calculation models described in the SRA

Following these corrected steps will ensure the platform delivers the exact value proposition described in the SRA: an integrated system for search, pricing, insurance, verification, consolidation, delivery, and follow-up - not merely a medicine store.