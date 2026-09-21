# Raf Platform Complete Specification Reference

*Extracted and translated from the Arabic SRA specification document (D:\raf_sra.pdf)*

## Table of Contents
1. [Platform Overview](#1-platform-overview)
2. [User Types](#2-user-types)
3. [Customer Section](#3-customer-section)
4. [Order Creation Section](#4-order-creation-section)
5. [Prescription Section](#5-prescription-section)
6. [Read My Prescription Service](#6-read-my-prescription-service)
7. [Address, Time, and Payment Section](#7-address-time-and-payment-section)
8. [Medical Insurance Section](#8-medical-insurance-section)
9. [Pharmacies Section](#9-pharmacies-section)
10. [Pharmacy Search Section](#10-pharmacy-search-section)
11. [Pharmacy Offers Section](#11-pharmacy-offers-section)
12. [Customer and Offer Selection Section](#12-customer-and-offer-selection-section)
13. [Order Confirmation and Drug Reservation Section](#13-order-confirmation-and-drug-reservation-section)
14. [What Happens if Pharmacy Fails After Customer Confirmation](#14-what-happens-if-pharmacy-fails-after-customer-confirmation)
15. [Delivery Section](#15-delivery-section)
16. [Cancellation and Refund Section](#16-cancellation-and-refund-section)
17. [Complaints and Disputes Section](#17-complaints-and-disputes-section)
18. [Deadlines and Notifications Section](#18-deadlines-and-notifications-section)
19. [Control Panel Section](#19-control-panel-section)
20. [Revenue Model Section](#20-revenue-model-section)

---

## 1. Platform Overview

The platform is an integrated system that connects customers with pharmacies, insurance companies, and the platform's own delivery team. Instead of customers searching multiple pharmacies for required medications, they submit their needs once—either by manually selecting medications, uploading a prescription, or uploading multiple prescriptions. The system then searches for suitable pharmacies, receives their offers, compares them, and presents them to the customer.

Customers can purchase all medications from a single pharmacy or distribute the order across multiple pharmacies based on price, available quantity, and insurance coverage.

After order confirmation, the platform's delivery team collects medications from the selected pharmacies, verifies them, consolidates them, and delivers them to the customer.

The platform's primary revenue source is delivery fees.

The basic currency displayed within the application is the Yemeni Rial (YR).

## 2. User Types

The system includes the following user types:
- Customer
- Pharmacy
- Delivery Personnel
- Pharmacy Accreditation Officer
- Operations Officer
- Driver Distribution Officer
- Support Officer
- System Director

Each user type has specific permissions and cannot access information or functions unnecessary for their work.

## 3. Customer Section

### 3.1 Customer Account Creation

Customers create an account by entering:
- Name
- Phone number
- Governorate (province)
- District
- Password

When selecting a governorate, the system displays the corresponding districts.

For phone number verification, an OTP (One-Time Password) can be used.

It is not required for customers to enter a delivery address during registration.

### 3.2 Customer Addresses

After registration, customers can add one or more addresses.

Each address contains:
- Address label (e.g., Home, Work, Parents' House, Other)
- Governorate
- District
- Address description
- Nearest landmark
- Delivery notes
- Precise map location (Latitude and Longitude) - used for distance calculation and delivery organization

Customers can set a default address.

If a customer reaches the order creation stage without having any saved address, they can add a new address directly from the same order process, use it, and save it to their account.

### 3.3 Customer Homepage

After login, customers can access the homepage to:
- Create a new order
- Track their orders
- Use the prescription reading service
- Manage addresses
- Manage medical insurance
- View notifications
- Access their profile

## 4. Order Creation Section

### 4.1 Methods of Creating Orders

An order can contain:
- Medications added manually
- One prescription
- Multiple prescriptions
- Medications identified by the smart assistant
- Medications entered by the pharmacist from the prescription

All these sources can be combined in the same order.

### 4.2 Adding Medication Manually

When adding medication manually:
- The customer types the medication name
- During typing, the application displays automatic suggestions
- Each suggestion shows: medication name, thumbnail image, concentration, pharmaceutical form, and manufacturer (when available)
- Example: `Panadol — 500 mg — Tablet`

When selecting a medication:
- Its image appears within the order
- Clicking it allows the customer to view a larger image, medication name, active ingredient, concentration, pharmaceutical form, package size, manufacturer, and registered information
- If the medication has multiple forms or concentrations, they are displayed as separate options
- Other forms like Cream, Drops, Ampoule, Vial, Syrup, Capsule, Tablet are supported

After selection, the customer specifies the required quantity.

### 4.3 Prescriptions Section

#### 4.3.1 Uploading and Analyzing Prescriptions

Customers can:
- Photograph a prescription
- Select an existing image

Before analysis, the system attempts to verify image quality:
- If the image is very blurry
- If a large part of the prescription is outside the image
- If there is a clear problem
→ The system requests the customer to capture a better image

After that, the system asks the customer:
"How many medications do you believe are in the prescription?"
- The customer can choose options like "Approximately 4 medications"
- There is also an option: "Not sure"

This number is not considered medical fact but is used as a helping factor to ensure the system or pharmacist did not miss an obvious medication.

#### 4.3.2 Smart Assistant for Prescription Reading

The system:
- Analyzes the prescription image
- Extracts potential information such as: medication name, concentration, pharmaceutical form, quantity, and dosage instructions (when readable)
- Does NOT rely solely on traditional OCR
- Uses intelligent visual analysis
- Compares results with the medication database existing in the system
- Example: `Augmentin`, `625 mg`, `Tablet`

The system must NOT invent a medication name when unable to read with confidence.
- If the medication name is unclear, the system displays potential names or flags the case as "Needs Review"

#### 4.3.3 Confidence Level for Each Information Item

The system does NOT assign a single confidence percentage to the entire medication.
Instead, it maintains separate confidence levels for:
- Medication name
- Concentration
- Pharmaceutical form
- Quantity
- Dosage instructions

This allows scenarios like:
- Medication name needs review
- Concentration is clear
- Pharmaceutical form is clear
- Quantity is unknown

#### 4.3.4 Comparing Expected Count with Discovered Count

If the customer stated they see approximately five medications and the system identified only four:
→ The system shows: "Identified 4 medications while you indicated the prescription may contain 5 medications — there may be a medication not identified"
→ The system does NOT add a dummy medication to compensate for the count

#### 4.3.5 Sending Prescription Without Analysis

Customers are not obligated to use the smart assistant.
They can choose to:
- Send the prescription as-is to pharmacies
- In this case, they can only specify the approximate number of medications in the prescription or select "Not sure"
→ The pharmacist later reads the prescription and enters the medications

#### 4.3.6 How Pharmacist Enters Medication from Prescription

When the pharmacist reads the prescription and adds a medication, they must specify whether this medication is:
- The actual medication written in the prescription, OR
- A substitute suggested by the pharmacy

The two fundamental cases are:
- Medication written in the prescription
- Substitute suggested by the pharmacy

This prevents the pharmacist from replacing what the doctor wrote without the customer knowing there is a substitute.

#### 4.3.7 Unclear Prescription

If the pharmacist finds a line they cannot read confidently:
- They should not be forced to guess
- They can specify the condition as:
  - Medication unclear in the prescription, OR
  - Needs clarification
→ The system can then request the customer to upload a clearer image or escalate the case to the support team or wait for another pharmacist's reading.

#### 4.3.8 Multiple Prescriptions in Same Order

Customers can upload more than one prescription in the same order.
Example:
- First prescription — Approximately 3 medications
- Second prescription — Approximately 2 medications
- Third prescription — Not sure

Each prescription is kept as an independent image.
Each medication is linked to the prescription it came from.
Manual medications can also be added alongside prescriptions.

#### 4.3.9 No Automatic Merging of Duplicate Medications

If two doctors wrote the same medication:
→ The system does NOT automatically merge the two medications
→ For example, if the first prescription contained Panadol with a certain quantity and the second prescription also contained Panadol:
→ The system keeps both lines and maintains the source of each one

This is important because instructions, concentrations, or quantities may differ.

#### 4.3.10 Duplicate Alerts Between Prescriptions

The system can alert the pharmacist when discovering a condition needing review such as:
- Same medication appearing in more than one prescription
- Same active ingredient appearing in two different medications
- Same medication appearing with different concentrations

This alert does NOT decide what is correct nor change the prescription.
It is only an alert for the pharmacist to review.

## 5. Read My Prescription Service

### 5.1 Reading Prescription Without Creating Order

An independent service named "Read My Prescription" can be offered.
Users can:
- Upload a prescription
- Use the smart assistant to know potential medications without creating a purchase order
- See the medication, concentration, pharmaceutical form, and general reliable information about it
- If reading is uncertain, the system clarifies that
- A button "I Need Pharmacist Review" can appear
- If the user later decides to purchase medications, they can convert the reading result into a new order

## 6. Address, Time, and Payment Section

### 6.1 Selecting Delivery Address

After preparing medications, the customer selects one of their saved addresses or adds a new address.
A copy of the address is saved with the order so that historical order information does not change if the customer later modifies the address in their profile.

### 6.2 Delivery Time

Customers can choose delivery:
- As fast as possible
- Today
- Within a specified time period
- At another time allowed by the system

The system uses this information when searching for pharmacies and planning delivery.

### 6.3 Payment Methods

Payment methods can include:
- Cash
- Electronic wallet
- Medical insurance

Different electronic wallet providers can be added later without changing the core order logic.

## 7. Medical Insurance Section

### 7.2 Adding Insurance

Customers can add medical insurance to their account.
The system saves:
- Insurance company
- Network or plan
- Membership number or insurance number
- Card image
- Expiration date
- Policy holder information (when needed)

Customers can add more than one insurance document if permitted.

### 7.3 Using Insurance in Orders

When placing an order, the customer selects:
- No insurance, OR
- Use insurance

If choosing insurance, they select the appropriate document.
The prescription may be mandatory according to insurance company rules or medication type.

### 7.4 Privacy of Insurance Information

Insurance number, card image, and other sensitive data are NOT sent to every nearby pharmacy.
During the search phase, it is sufficient for the pharmacy to know that the order follows an insurance company and network they deal with.
Sensitive information is revealed ONLY to the entity that actually needs it to perform verification or approval.

Access to sensitive data is logged.

### 7.5 Pharmacies and Insurance

Each pharmacy determines which insurance companies and networks they deal with.
If the customer uses a company or network that the pharmacy does not deal with, the order is NOT sent to that pharmacy as an insurance order.
In the future, the platform may allow pharmacies to submit cash offers if platform policy permits.

### 7.6 Price Before Insurance

The medication price before insurance discount is ALWAYS recorded.
Example:
- YR Medication value before insurance: 20,000
- YR Insurance coverage: 16,000
- YR Customer's medication share: 4,000
- YR Delivery fees: 1,200
- YR Amount the customer will pay: 5,200

### 7.7 Not Relying on One Insurance Percentage

Insurance is NOT calculated based on the assumption that the customer always pays 10% or 20%.
One medication may be fully covered, another partially covered, and another not covered.
Therefore, the coverage result is recorded independently for each medication.

### 7.8 Alternatives and Insurance

If the pharmacy suggests an alternative to the required medication:
→ It is NOT assumed that the alternative is covered by insurance
→ Coverage of the alternative must also be verified before displaying the final customer cost

## 8. Pharmacies Section

### 8.1 Pharmacy Registration

Pharmacies register by entering:
- Name
- Phone number
- Governorate
- District
- Address
- Precise map location
- Password
- License number
- Issue date
- Expiration date
- License attachment

They can also determine:
- Which insurance companies and networks they deal with
- Working hours

### 8.2 Pharmacy Account Review

After registration, the pharmacy account status is "Under Review."
The pharmacy can log in and complete their data, but they cannot submit actual offers until their account is approved.
Unaccredited pharmacies can be shown anonymous statistics about requests in their area without revealing sensitive data or prescriptions.

### 8.3 Working Hours and Readiness

Pharmacies can:
- Set working hours
- Determine to accept orders
- Determine to temporarily stop accepting orders
→ Thus, new orders are not sent to unavailable pharmacies

## 9. Pharmacy Search Section

### 9.1 Phased Search

When sending an order, the system starts with the nearest and suitable pharmacies.
It is NOT required to send the order to all pharmacies at once.
The system uses search phases:
- First group — nearest
→ Then the range can be expanded
→ If the customer does not like the offers, they can choose to search in a wider range

### 9.2 Choosing Suitable Pharmacies

The system can rely on:
- Pharmacy proximity
- Accreditation status
- Work status
- Order reception capacity
- Insurance company and network
- Delivery time

In the future, factors like response rate, order completion rate, historical availability, and overall performance can be added.

## 10. Pharmacy Offers Section

### 10.1 Privacy of Customer Data During Offers

During the offer phase, the pharmacy does NOT need to see:
- Customer name
- Customer phone number
- Customer precise address
→ The pharmacy sees only the information necessary to prepare the offer

### 10.2 Pharmacy Options Per Medication

For each medication, the pharmacy can specify that the medication is:
- Available as-is, OR
- Available in partial quantity, OR
- Has an alternative, OR
- Not available

When the medication is available, the pharmacy determines:
- Price
- Available quantity
- Notes (if any)

### 10.3 Adding Alternatives

If the pharmacy chooses to offer an alternative:
- They search for it in their database
- If the medication does not exist, the pharmacist can send medication information to add it to the pharmacy's list as a pending medication needing review and linking it later to the central medication database
→ A global duplicate copy of the same medication is NOT created for each pharmacy

### 10.4 Notes

Pharmacists can:
- Add a special note for each medication
- Add a general note for the entire offer

## 11. Customer and Offer Selection Section

### 11.1 Viewing Price Offers

Customers can see:
- Price
- Quantity
- Medication condition
- Whether it is original or alternative
- Pharmacist's notes
- Insurance coverage (if available)

The pharmacy name can be hidden until selection according to platform policy.

### 11.2 Choosing Multiple Pharmacies

Customers can select some medications from one pharmacy and some from another.

### 11.3 Quantity Splitting

Example:
- Medication A has two packages available → Customer can choose three from offer B
- Medication B has only three available → Customer needs five packages → Chooses two from offer A and two from offer B

### 11.4 Real Price Comparison

The system should NOT focus only on medication price.
Using multiple pharmacies may increase delivery fees.
Therefore, options can be displayed such as:
- Lowest medication price
- Lowest total amount the customer pays
- Fastest delivery
- Fewest number of pharmacies

Example:
- Option 1: YR Medications: 9,000, YR Delivery: 800, YR Total: 9,800
- Option 2: YR Medications: 8,000, YR Delivery: 2,000, YR Total: 10,000

## 12. Order Confirmation and Drug Reservation Section

### 12.1 Delivery Fee Calculation

Delivery fees are calculated AFTER the customer determines which offers they want.
Fees can depend on:
- Base fee
- Number of collection points
- Distance
- Order time
- Urgency
- Operational factors

Delivery fees are shown to the customer before final confirmation.

### 12.2 Final Price Summary

The system shows the customer:
- Medication value before insurance
- Insurance coverage
- Customer's medication share
- Delivery fees
- Any other permitted discounts
- Final total amount in YR

### 12.3 Drug Reservation After Confirmation

Upon order confirmation, the pharmacy sends a reservation confirmation for the selected quantities.
The pharmacy cannot change the price or selected medication after confirmation without creating a new modification requiring customer approval.
Each reservation has a specific expiration duration.

## 13. What Happens if Pharmacy Fails After Customer Confirmation

### 13.1 Medication No Longer Available

If the pharmacy confirmed medication availability but later discovered lack of availability:
→ The affected part is placed in "Needs Re-stocking" status
→ The system searches for another pharmacy
→ If the same medication is found at the same or lower price and platform rules permit, it can be displayed directly to the customer for confirmation
→ If price, medication, quantity, or delivery fees change → New customer approval must be obtained before continuing

### 13.2 Pharmacy Failure Entirely

If the pharmacy cannot prepare any part of the order:
→ That part is canceled
→ The reservation is released
→ The system searches for an alternative
→ Other parts of the order remain intact if they are continuable

### 13.3 Driver Failure

If the driver cannot continue the mission:
→ The operations officer can reassign collection or delivery tasks to another driver
→ The custody record remains clear
→ The system knows which materials were received and which are still with the pharmacy

## 14. Delivery Section

### 14.1 Delivery Personnel Calculation

Delivery personnel have an account with limited permissions.
They cannot access the general administration panel.
They only see tasks assigned to them.

### 14.2 Collection Operations

If an order is from three pharmacies:
→ Three collection operations are created, linked to one delivery operation
→ The system knows at every moment the status of each pharmacy and whether medications are still with the pharmacy or have been transferred to the driver's custody

### 14.3 Medication Inspection as Sequential Steps

Using the "Wizard" approach, when arriving at the pharmacy, the driver:
- Example: Medication 1 of 4
→ Shows medication name, image, concentration, pharmaceutical form, package size, and required quantity
→ Verifies that these match what the pharmacy handed over

### 14.4 Expiration Date

The system does NOT settle for a "Not Expired" option only.
The driver enters or scans the actual expiration date.
The system can also apply a near-expiration policy.
Example: Platform management can determine that certain orders do not accept products with less than X time until expiration.
This duration is configurable and not fixed in the application.

### 14.5 Near-Expiration Policy

Possible outcomes:
- Accepted and Valid, OR
- Near expiration and needs review, OR
- Not accepted according to platform policy

The driver does NOT make medical decisions.
They only apply the verification rules defined in the system.

### 14.6 Problem During Collection

If the driver finds a problem, they can select a reason such as:
- Wrong medication
- Wrong concentration
- Wrong pharmaceutical form
- Wrong package size
- Insufficient quantity
- Unapproved substitute
- Expired medication
- Near expiration and not accepted
- Damaged package
- Medication missing
- Other reason
→ They can attach an image and note

### 14.7 Driver Cannot Change Medication

If the pharmacy tells the driver the required medication is unavailable and a substitute can be taken:
→ The driver does NOT have approval authority
→ The case is returned to the system for the customer, pharmacist, and operations officer to decide the appropriate action

### 14.8 Delivery Confirmation Between Pharmacy and Driver

After verifying all medications, delivery confirmation is performed using:
- Mutual electronic confirmation
- OR QR Code
- OR PIN

From that moment, medications are in the driver's custody.
The system records:
- Date and time
- Pharmacy
- Driver
- Contents received

### 14.9 Driver Custody

The control panel can at any moment know the medications and parcels physically in each driver's custody.
Example:
- A: Driver collected three medications from the pharmacy
- B: Driver has not yet reached the pharmacy
→ The system knows the first three items are in the driver's custody and the remaining order is not

### 14.10 Delivery to Customer

After collecting medications, the driver proceeds to the customer.
The customer gives the driver an OTP.
Delivery confirmation is performed using the OTP.
After entering the correct code, the status changes to "Delivered."

## 15. Cancellation and Refund Section

### 15.1 Cancellation Before Final Confirmation

If the order is still a draft, under search, or the customer is reviewing offers and has not confirmed the order definitively:
→ They can cancel the order
→ Without operational fees

### 15.2 Cancellation After Confirmation But Before Execution Start

If the customer confirmed the order but pharmacies have not started preparation, no driver has been assigned, and the platform has not incurred actual operational costs:
→ The order can be canceled
→ The amount is refunded according to the payment method

### 15.3 Cancellation After Pharmacy Preparation or Driver Assignment

If order preparation has started, products have been reserved, or a driver has been assigned:
→ Cancellation becomes a process requiring calculation of cancellation effects
→ The platform may retain part of delivery fees if actual operational costs were incurred
→ This policy must be clearly shown to the customer before confirmation
→ The percentages or fees are NOT fixed in code and can be configured from the control panel

### 15.4 Cancellation After Receiving Medications from Pharmacy

If the driver has started collecting medications:
→ Automatic cancellation from the application is NOT allowed
→ A cancellation request is sent to the operations team
→ Due to the nature of pharmaceutical products, there may be legal or health restrictions on returning medication after leaving the pharmacy
→ Final rules must be based on Yemeni laws and pharmacy and insurance company policies

### 15.5 Full Refund Situation

The customer may deserve a full refund for the affected part in cases such as:
- Undelivered medication
- Delivery of wrong medication not accepted by the customer
- Expired medication
- Platform failure to execute the paid part

The system determines medication value and delivery fees separately so the correct part can be refunded.

### 15.6 Partial Refund

If the order contains multiple medications and some were implemented while others failed:
→ A partial refund can be created for the unimplemented medications
→ Example:
  - YR Order value: 20,000
  - YR Implemented medications value: 15,000
  - YR Failed medication value: 5,000
  → Plus any delivery fee adjustment based on situation
  - YR Refund for failed medication: 5,000 (plus delivery fee adjustment)

### 15.7 Electronic Wallets

If payment was via electronic wallet:
→ The refund request is sent via the payment provider if they support it
→ Refund status examples: Refund Requested, Under Processing, Refunded, Refund Failed

### 15.8 Cash Payment

If the customer has not paid after, there is no amount to refund.
If they paid cash and then decided to refund part of the amount:
→ The refund process and method of returning it to the customer are recorded in the control panel

### 15.9 Insurance and Refund

If a medication approved for insurance was canceled:
→ An insurance reversal or counter-claim process is created according to the procedure agreed with the insurance company
→ Simply returning the customer's money while keeping the insurance claim open is NOT sufficient

## 16. Complaints and Disputes Section

### 16.1 Opening Complaints

Customers can open complaints related to an order or specific medication.
Examples:
- Wrong medication
- Insufficient quantity
- Damaged package
- Price issue
- Payment issue
- Insurance issue
- Not delivered
- Other issue

### 16.2 Evidence

Complaints can include:
- Images
- Notes
→ Support staff can view:
  - Order record
  - Offers
  - Approvals
  - Verification
  - Actions taken by the driver and collection times
  - Delivery
  - Payment records

### 16.3 Complaint Outcome

A complaint can result in:
- Closure without refund
- Full refund
- Partial refund
- Re-supplying the medication
- Another permitted action

Every decision is recorded in the audit trail.

## 17. Deadlines and Notifications Section

### 17.1 Pharmacy Offer Deadline

Pharmacy offers have a validity period.
After expiration, the customer cannot select the offer unless the pharmacy renews it.

### 17.2 Reservation Deadline

After customer confirmation, the pharmacy has a specific time to confirm product reservation.
If the deadline expires, the system can search for an alternative.

### 17.3 Customer Deadline

A deadline can be set for reviewing certain modifications.
Example: If medication or price changes after an execution issue, the system can wait for a specific period then cancel the affected part if the customer does not respond.

### 17.4 Automatic Search Expansion

In the future, the system can automatically expand the search range automatically if sufficient offers are not received within a certain duration.

### 17.5 Notifications

Customers receive notifications when:
- New offers are available
- Need for consent on an alternative
- Insurance result
- Driver assignment
- Order departure for delivery
- Problem occurrence
- Order completion
- Refund completion

Pharmacies receive notifications when:
- New opportunity arrives
- Their offer is selected
- Driver arrives

Drivers receive notifications when:
- Task is assigned
- Task is modified

### 17.6 Notification Preferences

In the future, users may be allowed to determine non-critical notifications they want to receive.
However, operational notifications related to security, payment, and order CANNOT be disabled if they are necessary to complete the process.

## 18. Control Panel Section

### 18.1 General Administration

The control panel contains management of:
- Customers
- Pharmacies
- License accreditation
- Medications
- Orders
- Prescriptions
- Pharmacy offers
- Insurance companies and networks
- Drivers
- Payments
- Refunds
- Complaints
- Settings

### 18.2 Operations Panel

The administration can know:
- New orders
- Orders searching for pharmacies
- Orders awaiting customer
- Confirmed orders
- Orders awaiting pharmacy reservation
- Failed order parts
- Collection operations
- Problems during collection
- Orders in drivers' custody
- Orders en route to customer
- Completed orders
- Canceled orders
- Refund operations

### 18.3 Dispatcher

The distribution officer can:
- Assign drivers
- Reassign drivers
- View collection points
- Track status of each point
- Organize the sequence of collection operations

### 18.4 Complete Order Record

The system maintains a clear history of:
- Who created the order
- What the customer requested
- What the AI read
- What the pharmacist read
- What the pharmacy offered
- What the customer approved
- What the pharmacy reserved
- What the driver verified
- What the driver actually received
- What was delivered to the customer
- What was paid or refunded

## 19. Revenue Model Section

### 19.1 Delivery Fees

The basic revenue source is delivery fees.
They can be calculated based on:
- Base fee
- Number of collection points
- Distance
- Order priority
- Time
- Area
- Operational capacity

The system can start with a simple model then develop later to one based on the actual route.

### 19.2 Platform Value

The core value for the customer is:
"Submit your need or prescription once → we search for suitable pharmacies → compare availability, prices, and insurance → consider alternatives → then collect medications from one or multiple pharmacies → verify them → and deliver them to you in a single order."

The platform is NOT just a medication store.
It is a system for:
- Search
- Pricing
- Insurance
- Verification
- Consolidation
- Delivery
- Tracking

---
*This document represents the complete, exhaustive extraction and translation of the SRA specification. All requirements, workflows, and data structures from the source document have been preserved and structured for technical reference.*