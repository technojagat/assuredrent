# General FAQ draft

## What is AssuredRent?

**Draft answer — Confirmed/Inferred:** AssuredRent is a rental workflow platform for landlords and tenants. The current application supports property listings, tenant profiles and applications, identity and income-verification workflows, public legal-record searches, credit-document collection, agreements, move-in inspection records, ratings, complaints, payments for certain verification services, and support tickets.

It should not be described as guaranteeing rent or replacing a landlord's independent decision unless AssuredRent confirms a separate service and supplies its terms.

## Who can use AssuredRent?

**Draft answer — Confirmed:** The public application has landlord and tenant accounts. Administrators operate the review and support workflows.

**Property-manager note — Inferred:** A property manager may be able to use a landlord account to manage multiple properties and applicants. There is no dedicated property-manager role or company/team workspace in the reviewed code.

## What does AssuredRent provide to landlords?

**Draft answer — Confirmed:** Landlords can maintain multiple property records, receive and review applications, request contact release, run supported paid verification workflows, approve or reject applicants, finalize a tenant, manage the lease-signing flow, record move-in information, exchange an inspection report, submit ratings or complaints, and access invoices and support tickets.

## What does AssuredRent provide to tenants?

**Draft answer — Confirmed:** Tenants can build a reusable profile, upload supporting documents, complete identity verification, browse eligible listings, apply to properties, track decisions, review and sign agreements, record move-in and inspection information, rate or complain about a landlord when eligible, and contact support.

## How do registration and login work?

**Draft answer — Confirmed:** Registration and login use a one-time code sent by email. Registration also collects the user's role, phone number, address/details, agreement to terms, and CAPTCHA validation. An account must remain active to sign in.

## Is AssuredRent available across Canada?

**Draft answer — Needs confirmation:** The application is designed around Canadian addresses, provinces, taxes, provincial lease forms, and CanLII. That does not by itself confirm that every service is commercially or legally available in every province and territory. AssuredRent should publish an approved coverage statement.

## Does AssuredRent guarantee the rent?

**Draft answer — Needs confirmation:** No guarantee should be promised from the reviewed application. The code contains applicant screening and tenancy workflows, but no confirmed rent-guarantee, insurance, reimbursement, or missed-payment claim process. The seeded FAQ also says screening does not guarantee a tenancy outcome.

## Does AssuredRent collect monthly rent?

**Draft answer — Not found:** The reviewed code contains Stripe payments for selected verification services. It does not show an end-to-end monthly rent collection, landlord payout, arrears, or rent-ledger workflow.

## Does AssuredRent provide property maintenance?

**Draft answer — Needs confirmation:** Maintenance is mentioned in marketing copy, but no tenant maintenance-request or contractor-management workflow was found in the application.

## Does AssuredRent verify every listing and landlord?

**Draft answer — Needs confirmation:** Properties have an admin review/approval state before appearing in the tenant property browser. A defined landlord identity or ownership-verification workflow was not found. “Verified listing” and “verified landlord” need precise, approved definitions.

## Is it free?

**Draft answer — Needs confirmation:** The marketing copy says registration and listing are free and refers to a success fee. The current code also charges configurable fees and taxes for certain verification services. Exact prices, success-fee conditions, refunds, and which party pays should be supplied from the live pricing policy rather than inferred from code defaults.

## Does verification guarantee that an applicant is suitable?

**Draft answer — Confirmed/Inferred:** No. Verification provides information for review; it does not guarantee identity beyond the provider's result, ability to pay, future behaviour, lease performance, or legal suitability. Landlords remain responsible for lawful, non-discriminatory decision-making and any independent due diligence required.

## What are the main stages for a tenant?

**Draft answer — Confirmed:** Create an account, complete the tenant profile, submit it for review, complete KYC when requested, browse available approved properties, submit an application with the required consents/documents, respond to any requests, and—if selected—complete the agreement and move-in workflow.

## What are the main stages for a landlord?

**Draft answer — Confirmed:** Create an account, add a property, wait for any required property approval, receive applications, review applicants, request contact release and any paid checks, make an application decision, finalize a selected tenant, complete the agreement, and record move-in/inspection information.

## How do I contact support?

**Draft answer — Confirmed:** Signed-in users can open a support ticket from the application. Ticket categories include technical issues, process questions, KYC, payment, and other matters. The system limits a user to one open ticket at a time. Published support hours, response times, phone numbers, and emergency coverage still need business confirmation.

## Can AssuredRent make a rental decision for me?

**Draft answer — Inferred:** The application organizes information and workflows, but the landlord makes the property decision and administrators review defined platform stages. The assistant should explain the process and available information, not recommend accepting or rejecting a person based on a protected characteristic or make a legal eligibility decision.
