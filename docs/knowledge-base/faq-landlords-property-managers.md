# Landlord and property-manager FAQ draft

## Getting started and managing properties

### How do I create a landlord account?

Register with the landlord role, provide the requested account/contact details, accept the terms, complete CAPTCHA, and verify the one-time code sent to your email. **Confirmed.**

### Can I manage more than one property?

Yes. The landlord dashboard and property area are designed for multiple properties and show portfolio/application/tenancy counts. **Confirmed.**

### What can I add to a property listing?

The property workflow supports core address and property details, rental information, property type, images and a cover image, plus property-related documents such as an agreement and property-tax PDF. Exact required fields depend on the live form. **Confirmed.**

### Which property types are supported?

The code includes Apartment, Condo, House, Townhouse, Basement, Duplex, Triplex, and Other, and broader Residential, Commercial, Industrial, and Mixed Use classifications. The live combination should be checked before using this as a contractual availability list. **Confirmed/Needs confirmation.**

### When will tenants see my listing?

The tenant browser selects properties that are approved and available. A new or changed listing may therefore require admin review before it is shown. **Confirmed.**

### Can I edit or remove a property?

The application has landlord property create, view, update, and delete routes. Restrictions may apply once applications or an active tenancy exist; the exact live rule should be tested before a firm answer is published. **Confirmed/Inferred.**

## Reviewing applicants

### Where do I see applications?

The landlord dashboard and property application pages group applications by property and status. Applicant views can include profile, KYC, screening, income, and tenant-supplied credit information. **Confirmed.**

### Can I see the tenant's phone number and email immediately?

No. The workflow masks tenant contact information until the relevant application/consent conditions are met. The landlord can request contact release for an accepted applicant and must accept the required acknowledgment. **Confirmed.**

### Can I approve or reject an application?

Yes. The landlord workflow supports application approval and rejection and retains communication-related information. Final tenant selection and final agreement completion are later steps. **Confirmed.**

### Does a passing KYC or screening result mean I must approve the applicant?

No. KYC, income verification, credit documents, public-record search, application approval, and final tenant selection are separate steps. Landlords must use the information lawfully and make their own decision. **Confirmed/Inferred.**

## Background and public-record search

### How do I run a background check?

1. Open an application for one of your properties.
2. Open the background/public-record section.
3. Read and accept the current acknowledgment.
4. Complete the Stripe payment if one is required and not already paid.
5. Search the applicant's name using the supported CanLII jurisdiction/database choices.
6. Review matching public legal decisions, any approved complaints, and any administrator-provided documents.

**Confirmed in code; exact button labels and live pricing may vary.**

### What does the background search actually check?

The active integration searches CanLII public legal decisions by name and selected jurisdiction/database. It can also show approved complaints and documents supplied through the admin workflow. **Confirmed.**

### Is that a criminal-record or police check?

Not based on the reviewed code. A CanLII legal-case search is not the same as an official police criminal-record check and may return incomplete, unrelated, or no results. **Confirmed boundary.**

### Can I treat a name match as belonging to the applicant?

No. Name-based public-record results require careful review and may refer to another person. The assistant should never assert that a result belongs to an applicant without reliable corroboration. **Inferred safety requirement.**

### How much does a background search cost?

The fee is configurable by administrators and may include province-based taxes. The current amount must be read from the live checkout or an approved price sheet; code defaults are not a price commitment. **Confirmed/Needs confirmation.**

## Income and credit information

### How do I request income verification?

Open the applicant's income-verification workflow, accept the current acknowledgment, and send the verification request. The tenant receives an emailed Inverite link. The request tracks statuses such as sent, in progress, verified, failed, expired, or cancelled. **Confirmed in code; live vendor setup unverified.**

### How long does the income-verification link last?

The code creates a seven-day expiry for the request. The integration payload requests a 60-day reporting period. These settings should be confirmed against the live provider configuration before publication. **Confirmed in code.**

### When do I pay for income verification?

The current flow exposes payment after the verification reaches its verified state. The fee is configurable, taxes may be based on the property's province, and an invoice is recorded. **Confirmed in code.**

### Does AssuredRent pull the tenant's credit directly?

No direct bureau pull was found. The tenant enters a score/provider and uploads a credit-report PDF for review. Treat it as tenant-supplied information. **Confirmed.**

## Finalizing a tenant and the agreement

### How do I select the final tenant?

The finalization workflow requires the relevant contact-release step and records meeting, intended move-in, and signing-deadline information. The landlord then chooses the agreement source or uploads the appropriate agreement. Only one tenant should be finalized for the property. **Confirmed.**

### Can the system generate and send an agreement?

The code supports agreement generation/sending, resending, downloading, tenant signed-copy upload, and landlord confirmation. The exact legal template and whether it is suitable for a particular tenancy must come from approved provincial forms and legal guidance. **Confirmed with legal boundary.**

### When is a property marked as rented?

After the signed-agreement workflow is confirmed and an agreement ID is issued, the selected application is approved and the property is marked rented. Other applicants can be notified. **Confirmed.**

### Can we record the move-in inspection?

Yes. The application supports move-in-date and inspection-report steps. After the first inspection report upload, the code permits re-upload for three days, then treats it as final. **Confirmed.**

## Ratings, complaints, forms, and support

### Can I rate a tenant?

Yes, after the application is approved/finalized and the admin-defined waiting period has passed. Only one rating per application is allowed. **Confirmed.**

### Can I submit a complaint about a tenant?

Yes. Complaints are reviewed by administrators and may be approved or rejected. Approved complaints can be visible in the background-review workflow. **Confirmed.**

### Are lease and inspection forms available?

The application contains provincial lease-form management, sample forms, and move-in inspection materials. Confirm the current province, version, and legal suitability before use. **Confirmed with legal boundary.**

### Where can I find payments and invoices?

The application maintains payment and invoice records for supported verification purchases. Exact navigation and downloadable formats should be checked in the live account. **Confirmed.**

### How do I get help?

Open a support ticket while signed in. You can categorize the issue and attach a PDF, JPG, or PNG up to 10 MB. Only one open ticket is allowed per user at a time. **Confirmed.**

## Property-manager-specific questions

### Can a property manager use AssuredRent?

A user can use the landlord workflow to manage multiple properties, applications, and current tenants. This may fit a property manager operating under a single account. **Inferred from confirmed portfolio behavior.**

### Can my team share a company account or have separate staff permissions?

No public company workspace, team-member invitation, owner/client assignment, staff seat, or delegated portfolio permission was found. Do not share credentials; AssuredRent should decide whether team support is planned. **Not found/Needs confirmation.**

### Can I manage properties for multiple owners?

The code permits multiple property records but does not show an explicit property-owner entity or owner-level reporting. A property manager could record properties under one landlord account, but owner separation and agency authority are not established. **Inferred/Needs confirmation.**

### Does the dashboard handle rent collection or maintenance operations?

Those end-to-end workflows were not found. The dashboard focuses on properties, applications, screening, agreements, tenants, and related support/administrative actions. **Not found.**
