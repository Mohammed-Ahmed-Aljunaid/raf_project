# Project Plan Specs

The full scenario for the medicine, insurance, and delivery platform
 — ١Platform idea
The platform is an integrated system that connects the customer with pharmacies, insurance companies, and the platform's own delivery team, instead of the customer searching multiple pharmacies for the required medicines, they send their need once, either by manually selecting the medicines or by uploading a medical prescription or several prescriptions, then the system searches for suitable pharmacies and receives their offers, compares them, and presents them to the customer. The customer can buy all medicines from one pharmacy or split the order among multiple pharmacies based on price and available quantity, and insurance. After confirming the order, the platform's delivery team receives the medicines from the selected pharmacies, verifies them, consolidates them, and delivers them to the customer. The platform's main source of revenue is delivery fees. Yemeni Rial — YR is the basic currency displayed within the application.
 — ٢User types
There are customer, pharmacy, delivery employee, pharmacy accreditation employee, operations employee, driver distribution employee, support employee, and system administrator in the system.
Each user type has special permissions and cannot access information or functions unnecessary for their work.
First section — customer
 — ٣Customer account creation
The customer enters the name, phone number, governorate, district, and password. The districts are displayed according to the governorate selected by the customer. To verify the phone number, OTP can be used. It is not required for the customer to enter the delivery address during registration.
 — ٤Customer addresses
After registration, the customer can add one or more addresses.
Example of address names
Home
Work
Parents' home
Another address
Each address contains the address name, governorate, district, address description, nearest landmark, delivery notes, and precise location on the map.
Longitude and Latitude are stored for use in calculating distances and organizing delivery.
The customer can set a default address.
If the customer reaches the stage of creating an order and does not have any saved address, they can add a new address directly from the same order process, then use and save it in their account.
 — ٥Main page
After logging in, the customer can access the main page, create a new order, track their orders, use the prescription reading service, manage addresses, medical insurance, notifications, and personal profile.
Second section — Order creation
 — ٦Order creation methods
The order can contain manually added medicines and one or more prescriptions, medicines identified by the smart assistant, and medicines read by the pharmacist from the prescription. All these sources can be combined in the same order.
 — ٧Adding medicine manually
The customer enters the medicine name. While typing, the application displays automatic suggestions. Each result shows the medicine name, its thumbnail image, concentration, dosage form, and manufacturer if available.
Example
Panadol — 500 mg — Tablet
When selecting the medicine, its image appears inside the order, and upon clicking it, the customer can view a larger image, the medicine name, active ingredient, concentration, dosage form, package size, manufacturer, and registered information about it.
If the medicine has multiple forms or concentrations, they are displayed as separate options, such as Cream, Drops, Ampoule, Vial, Syrup, Capsule, Tablet, etc.
After that, the customer determines the required quantity.
Third section — Medical prescriptions
 — ٨Uploading and analyzing a prescription
The customer can photograph the prescription or select an existing image. Before analysis, the application attempts to verify the image quality.
If the image is very blurry or a large part of the prescription is outside the image or there is a clear problem, the system asks the customer to capture a better image.
After that, the system asks the customer:
How many medicines do you think are present in the prescription?
The customer can choose, for example, 4 medicines approximately, or there is an option: I am not sure.
This number is not considered a medical fact but is used as a helper factor to ensure that the system or pharmacist did not miss an obvious medicine.
 — ٩Smart assistant for prescription reading
The system analyzes the prescription image and extracts potential information such as medicine name, concentration, dosage form, and dosage instructions when possible to read them. Traditionally only OCR is not relied upon.
Instead, intelligent visual analysis is used, then the results are compared with the medicine database present in the system.
Example
Augmentin
625 mg Tablet
The system should not invent a medicine name when unable to read with confidence. If the medicine name is unclear, the system displays potential names or sets the case to needs review.
 — ١٠Confidence level for each information
A single confidence percentage is not given for the entire medicine. The name of the medicine may be unclear while the concentration is very clear. Therefore, the system stores confidence separately for the medicine name, concentration, dosage form, quantity, and dosage instructions.
For example, the result may be:
Medicine name needs review
Concentration clear
Dosage form clear
Quantity unknown
 — ١١Comparing the expected number with what was discovered
If the customer says they see approximately five medicines and the system was able to identify only four, a message appears:
Four medicines were identified while you indicated that the prescription may contain five medicines, there may be a medicine that was not identified.
The system does not add a dummy medicine to compensate for the number.
 — ١٢Sending the prescription without analysis
The customer is not obligated to use the smart assistant. They can choose to send the prescription as is to the pharmacies. In this case, they can only specify the approximate number of medicines present in the prescription or choose that they are not sure.
The pharmacist then reads the prescription and enters the medicines.
 — ١٣How the pharmacist enters the medicine present in the prescription
When the pharmacist reads the prescription and adds a medicine, they must determine whether this medicine is the one actually written in the prescription or that it is an alternative suggested by the pharmacist. The two basic cases are:
The medicine written in the prescription
And
An alternative suggested by the pharmacy
Thus, the pharmacist cannot replace what the doctor wrote without the customer knowing that there is an alternative.
 — ١٤Unclear prescription
If the pharmacist finds a line they cannot read confidently, they should not be forced to guess. They can specify the condition:
The medicine is unclear in the prescription
or
Needs clarification
In this case, the system can then ask the customer to upload a clearer image or the case is transferred to the support team or waiting for another pharmacist to read.
 — ١٥Multiple prescriptions in the same order
The customer can upload more than one prescription in the same order.
Example
First prescription — approximately 3 medicines
Second prescription — approximately 2 medicines
Third prescription — not sure
Each prescription is retained as an independent image, and each medicine is linked to the prescription it came from. Manual medicines can also be added alongside the prescriptions.
 — ١٦Not automatically merging duplicate medicines
If two doctors write the same medicine, the two medicines are not automatically merged. Also, Panadol retains a certain amount, and if the first prescription contained Panadol and the second prescription contained Panadol as well, the system keeps both lines with the source of each one.
This is important because the instructions, concentrations, or quantities may be different.
 — ١٧Duplicate alerts between prescriptions
The system can alert the pharmacist when discovering a case that needs review, such as the appearance of the same medicine in more than one prescription or the appearance of the same active ingredient in two different medicines or the appearance of the same medicine with different concentrations. This alert does not decide what is correct nor change the prescription; it is only an alert for the pharmacist to review.
Fourth section — Read My Prescription service
 — ١٨Reading a prescription without creating an order
An independent service named Read My Prescription can be offered.
The user can upload a prescription and use the smart assistant to know the potential medicines without creating a purchase order. The medicine, concentration, dosage form, and reliable general information about it can be displayed. If the reading is uncertain, that is clarified. A button can appear: I need to review with a pharmacist. If the customer decides to actually purchase the medicines, they can convert the reading result into a new order.
Fifth section — Address, time, and payment
 — ١٩Selecting the delivery address
After preparing the medicines, the customer chooses one of their saved addresses or adds a new address. A copy of the address is saved with the order so that the historical order information does not change if the customer later modifies the address in their file.
 — ٢٠Delivery time
The customer can choose delivery as soon as possible, today, within a specified time period, or at another time allowed by the system. The system uses this information in searching for pharmacies and planning delivery.
 — ٢١Payment methods
Payment methods may include:
Cash
Electronic wallet
Medical insurance
And different electronic wallet providers can be added later without changing the core order logic.
Sixth section — Medical insurance
 — ٢٢Adding insurance
The customer can add medical insurance to their account. The insurance company, network or plan, membership or insurance number, card image, expiration date, and document holder data are stored when needed. The customer can add more than one insurance document if allowed.
 — ٢٣Using insurance in the order
When ordering, the customer chooses:
Without insurance
or
Using insurance
If they choose insurance, they select the appropriate document. The prescription may be mandatory according to the insurance company's rules or the type of medicine.
 — ٢٤Privacy of insurance information
The insurance number, card image, and other sensitive data are not sent to every nearby pharmacy. At the search stage, it is sufficient for the pharmacy to know that the order belongs to an insurance company and network that it deals with. Sensitive information is not revealed except to the entity that actually needs it to perform verification or approval.
Access to sensitive data is logged.
 — ٢٥Pharmacies and insurance
Each pharmacy determines the insurance companies and networks it deals with. If the customer uses a company or network that the pharmacy does not deal with, the order is not sent to that pharmacy as an insurance order.
In the future, the pharmacy may be allowed to offer a cash discount if the platform policy permits that.
 — ٢٦Price before insurance
The price of the medicine before insurance discount is always recorded.
Example
YR Value of medicines before insurance 20,000
YR Insurance coverage 16,000
YR Customer's share of medicines 4,000
YR Delivery fees 1,200
YR Amount the customer will pay 5,200
 — ٢٧Not relying on a single insurance percentage
Insurance is not calculated based on the assumption that the customer always pays 10% or 20%. One medicine may be fully covered, another partially covered, and a third not covered.
Therefore, the coverage result for each medicine is recorded independently.
 — ٢٨Alternatives and insurance
If the pharmacy suggests an alternative for the required medicine, it is not assumed that the alternative is covered by insurance. The coverage of the alternative must also be verified before displaying the final customer cost.
Seventh section — Pharmacies
 — ٢٩Pharmacy registration
The pharmacy enters the name, phone number, governorate, district, address, precise location on the map, password, license number, issue date, expiration date, and attaches the license.
It can also determine the insurance companies and networks it deals with and working hours.
 — ٣٠Reviewing pharmacy account
After registration, the account status is Under review.
The pharmacy can log in and complete its data, but it cannot submit actual offers until its account is approved. Anonymous statistics about requests in the area can be shown for non-accredited pharmacies without revealing data or sensitive prescriptions.
 — ٣١Working hours and readiness
The pharmacy can set working hours and also determine:
Accepting orders
or
Temporarily stopping order acceptance
Thus, new orders are not sent to an unavailable pharmacy.
Eighth section — Searching for pharmacies
 — ٣٢Phased search
When sending the order, the system starts with the nearest and suitable pharmacies. It is not required to send the order to all pharmacies at once. Search phases are used.
First group — nearest
Then the range can be expanded if the customer does not like the offers and chooses to search in a wider range.
 — ٣٣Choosing suitable pharmacies
The system can rely on pharmacy proximity, accreditation status, work status, ability to receive orders, insurance company and network, and delivery time.
In the future, response rate, order completion rate, historical availability, and overall performance can be added.
Ninth section — Pharmacy offers
 — ٣٤Privacy of customer data during offers
The pharmacy does not need to see the customer's name, phone number, or precise address during the offer stage. It sees only the information necessary to prepare the offer.
 — ٣٥Pharmacy options for each medicine
The pharmacy can determine that the medicine is:
Available as is
or
Available in partial quantity
or
There is an alternative
or
Not available
When the medicine is available, the pharmacy determines the price, available quantity, and notes if any.
 — ٣٦Adding an alternative
If the pharmacy chooses to offer an alternative, it searches for it in the database. If the medicine does not exist, the pharmacist can send medicine information to add it to the pharmacy's list as a pending medicine that needs review and linking later to the central medicine database.
A duplicate global copy of the same medicine is not created for each pharmacy.
 — ٣٧Notes
The pharmacist can add a special note for each medicine, as well as add a general note for the entire offer.
Tenth section — Customer and offer selection
 — ٣٨Viewing price offers
The customer can see the price, quantity, medicine status, whether it is original or alternative, pharmacist's notes, and insurance coverage if present.
The pharmacy name can be hidden until selection according to the platform policy.
 — ٣٩Choosing more than one pharmacy
The customer can choose some medicines from one pharmacy and some from another pharmacy.
Example
A First medicine from the offer
B Second medicine from the offer
 — ٤٠Splitting quantity
If it has two packages, the customer can choose three from the first B has only three and pharmacy A if the customer needs five packages and pharmacy B has two only, they can choose two from the second.
 — ٤١Comparing the actual price
The system should not focus only on the medicine price. Using multiple pharmacies may increase delivery fees.
Therefore, options such as the following can be displayed:
Lowest medicine price
Lowest total the customer pays
Fastest delivery
Fewest pharmacies
Example
First option
YR Medicines 9,000
YR Delivery 800
YR Total 9,800
Second option
YR Medicines 8,000
YR Delivery 2,000
YR Total 10,000
Eleventh section — Order confirmation and medicine reservation
 — ٤٢Calculating delivery fees
Delivery fees are calculated after the customer determines the offers they want. The fees can depend on basic fees, number of pickup points, distance, order time, urgency, and other operational factors.
Delivery fees are shown to the customer before final confirmation.
 — ٤٣Final price summary
The following is shown to the customer:
Value of medicines before insurance
Insurance coverage
Customer's share of medicines
Delivery fees
Other allowed discounts
YR Final total in
 — ٤٤Reserving medicines after confirmation
When confirming the order, the pharmacy sends a reservation confirmation for the selected quantities. The pharmacy cannot change the price or selected medicine after confirmation without creating a new modification that needs customer approval.
Each reservation has a specific expiration period.
Twelfth section — What happens if the pharmacy fails after customer confirmation
 — ٤٥Medicine no longer available
If the pharmacy confirmed availability then later discovered lack of availability, the affected part is automatically replaced. The affected part is set to needs restocking.
The system begins searching for another pharmacy. If it finds the same medicine at the same price or lower and platform rules allow, it can be displayed directly to the customer for confirmation. If the price, medicine, quantity, or delivery fees change, new customer approval must be obtained before continuing.
 — ٤٦Complete pharmacy failure
If the pharmacy cannot prepare any part of the order, its part is canceled, the reservation is released, and an alternative is sought. The remaining parts of the order remain intact if they can continue.
 — ٤٧Driver failure
If the driver is unable to continue the task, the operations manager can reassign pickup or delivery tasks to another driver. The custody record remains clear, and the system knows which materials were received and which are still with the pharmacy.
Thirteenth section — Delivery
 — ٤٨Delivery employee account
The delivery employee has a limited account and permissions. They do not have access to the general administration dashboard. They only see the tasks assigned to them.
 — ٤٩Pickup operations
If the order is from three pharmacies, three pickup operations are created, linked to one delivery operation. The system knows at every moment the status of each pharmacy and whether the medicines are still with the pharmacy or have been taken by the driver.
 — ٥٠Medicine inspection as sequential steps
Wizard upon arrival at the pharmacy, the driver starts:
Example
Medicine 1 from 4
The driver sees the medicine name, image, concentration, dosage form, package size, and required quantity. They verify that this information matches what was delivered by the pharmacy.
 — ٥١Expiration date
The driver does not settle for the Not expired option.
They enter or scan the actual expiration date. The system can also apply a near-expiration policy. For example, the platform management can determine that some orders do not accept a product with less than a certain time left until expiration. This duration is configurable and not fixed within the application.
 — ٥٢Near-expiration policy
The result can be:
Acceptable and valid
or
Close to expiration and needs review
or
Not acceptable according to platform policy
The driver does not make a medical decision; they only apply the known verification rules in the system.
 — ٥٣Problem during pickup
If the driver finds a problem, they can choose a reason such as:
Wrong medicine
Wrong concentration
Wrong dosage form
Wrong package
Insufficient quantity
Alternative not approved by the customer
Expired
Close to expiration and not acceptable
Damaged package
Medicine not present
Other reason
They can attach an image and note.
 — ٥٤Driver does not change medicine
If the pharmacy tells the driver that the required medicine is not available and an alternative can be taken, the driver does not have approval authority. The case is returned to the system for the customer, pharmacy, and operations manager to decide the appropriate action.
 — ٥٥Delivery confirmation between pharmacy and driver
Or electronic mutual confirmation QR Code or PIN after verifying all medicines, delivery confirmation is made using that. From that moment, the medicines are in the driver's custody.
The date, time, pharmacy, driver, and received contents are recorded.
 — ٥٦Driver custody
The control panel can at any moment know the medicines and parcels actually in the custody of each driver.
Example
A The driver picked up three medicines from the pharmacy
B The driver has not reached the pharmacy yet
Thus, the system knows that the first three are in the driver's custody and the rest of the order is not yet in their custody.
 — ٥٧Delivery to customer
After collecting the medicines, the driver heads to the customer.
The customer gives the driver the OTP, and delivery confirmation is made using that.
After entering the correct code, the status becomes Delivered.
Fourteenth section — Cancellation and refund
 — ٥٨Canceling order before final confirmation
If the order is still a draft, under search, or the customer is reviewing offers and has not finally confirmed the order, they can cancel the order without operational fees.
 — ٥٩Canceling after confirmation but before execution start
If the customer confirmed the order but pharmacies have not started preparation, no driver has been assigned, and the platform has not incurred actual operational costs, the order can be canceled and the amount refunded according to the payment method.
 — ٦٠Canceling after pharmacy preparation or driver assignment
If preparation of the order has begun or products have been reserved or a driver has been assigned, cancellation becomes a process that requires calculating the effect of cancellation. The system may retain part of the delivery fees if actual operational costs were incurred, and the policy must be clear to the customer before confirmation. The percentages or fees are not fixed in the code and can be configured from the control panel.
 — ٦١Canceling after receiving medicines from pharmacy
If the driver has begun picking up medicines, automatic cancellation from the application is not allowed. A cancellation request is sent to the operations team.
Due to the nature of pharmaceutical products, there may be legal or health restrictions on returning medicine after it leaves the pharmacy. Final rules must depend on Yemeni laws and pharmacy and insurance company policies.
 — ٦٢Full refund case
The customer may deserve a full refund for the affected part in cases such as undelivered medicine, delivery of wrong medicine not accepted by the customer, expired medicine, or platform failure to execute the paid part.
The system determines the medicine value and delivery fees separately so that the correct part can be refunded.
 — ٦٣Partial refund
If the order contains several medicines and some were implemented while others failed, a partial refund can be created for the medicines that were not implemented.
Example
YR Order value 20,000
YR Implemented medicines value 15,000
YR Failed medicine value 5,000
In addition to any due adjustment on delivery fees according to the case YR The 5,000 refund is handled
 — ٦٤Electronic wallets
If payment is via an electronic wallet, the refund request is sent via the wallet provider if it supports that. The refund status can be, for example:
Refund request
Under processing
Refunded
Refund failed
 — ٦٥Cash payment
If the customer has not paid after, there is no amount to refund. If they paid in cash and then decided to refund part of the amount, the refund process and method of returning it to the customer are recorded in the control panel.
 — ٦٦Insurance and refund
If a medicine that was approved for insurance is canceled, a cancellation or reversal process for the approval or insurance claim is created according to the procedure agreed upon with the insurance company.
It is not sufficient to refund the customer's money only while keeping the insurance claim open.
Fifteenth section — Complaints and disputes
 — ٦٧Opening a complaint
The customer can open a complaint related to a specific order or medicine.
Examples
Wrong medicine
Insufficient quantity
Damaged package
Price issue
Payment issue
Insurance issue
Not delivered
Other issue
 — ٦٨Evidence
Images and notes can be attached, and the support employee can view the order record, offers, approvals, verification performed by the driver, pickup times, delivery, and payment records.
 — ٦٩Complaint outcome
The complaint may end with closure without refund, full refund, partial refund, medicine resupply, or another allowed action.
Each decision is recorded in the audit trail.
Sixteenth section — Deadlines and notifications
 — ٧٠Pharmacy offer deadline
Pharmacy offers have a validity period. After expiration, the customer cannot select the offer unless the pharmacy renews it.
 — ٧١Reservation deadline
After customer confirmation, the pharmacy has a specific time to confirm reservation of the products. If the deadline expires, the system can search for an alternative.
 — ٧٢Customer deadline
A deadline can be set for reviewing some modifications. For example, if medicine or price changes after an execution problem, the system can wait for a specified period then cancel the affected part if the customer does not respond.
 — ٧٣Automatic search expansion
The system can in the future automatically expand the search range if sufficient offers are not received within a certain period.
 — ٧٤Notifications
The customer receives notifications when new offers are available, need for approval on an alternative, insurance result, driver assignment, order leaving for delivery, problem occurrence, delivery completion, or refund.
The pharmacy receives notifications when a new opportunity arrives, their offer is selected, or the driver arrives.
The driver receives notifications when a task is assigned or modified.
 — ٧٥Notification preferences
In the future, the user may be allowed to determine non-critical notifications they want.
However, important operational notifications related to security, payment, and order cannot be disabled if they are necessary to complete the process.
Seventeenth section — Control panel
 — ٧٦General administration
The control panel contains management of customers, pharmacies, license accreditation, medicines, orders, prescriptions, pharmacy offers, insurance companies and networks, drivers, payments, refunds, complaints, and settings.
 — ٧٧Operations panel
The administration can know:
New orders
Orders searching for pharmacies
Orders awaiting customer
Confirmed orders
Orders awaiting pharmacy reservation
Orders that failed partially
Pickup operations
Problems during pickup
Orders in drivers' custody
Orders en route to customer
Completed orders
Canceled orders
Refund operations
 — ٧٨Dispatcher
The distribution officer can assign drivers, reassign, view pickup points, follow each point's status, and organize pickup operations.
 — ٧٩Complete order record
The system retains a clear history of what happened:
Who created the order
What the customer requested
What the artificial intelligence read
What the pharmacist read
What the pharmacy offered
What the customer approved
What the pharmacy reserved
What the driver verified
What the driver actually received
What was delivered to the customer
And what was paid or refunded
Eighteenth section — Revenue model
 — ٨٠Delivery fees
The basic source of revenue is delivery fees. They can be calculated based on a basic fee, number of pickup points, distances, order priority, time, area, and operational capacity.
A simple system can be started then later developed into one that depends on the actual route.
 — ٨١Platform value
The basic value for the customer is:
Send your need or prescription once, and we will search for suitable pharmacies, compare availability, prices, and insurance, and alternatives, then collect medicines from one pharmacy or several pharmacies, verify them, and deliver them to you in one order.
The platform is not just a medicine store.
It is a system for research, pricing, insurance, verification, consolidation, delivery, and follow-up.