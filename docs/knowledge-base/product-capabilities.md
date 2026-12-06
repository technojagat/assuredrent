# Product capabilities

## Confirmed application capabilities

| Area | What the current code supports | Primary audience | Confidence |
|---|---|---|---|
| Account creation | Email-OTP registration with phone number, address/details, role selection, terms acceptance, CAPTCHA, and optional avatar | Landlords and tenants | Confirmed |
| Login | Passwordless email-OTP login with account-status checks, resend cooldowns, and role-based redirects | Landlords and tenants | Confirmed |
| Landlord dashboard | Counts and views for properties, applications, new applications, available/rented properties, and current tenants | Landlords | Confirmed |
| Property portfolio | Create, edit, view, and remove property records; upload images, choose a cover image, and attach an agreement and property-tax document | Landlords | Confirmed |
| Property review | Admin review/approval controls determine which available properties can appear to tenants | Admins | Confirmed |
| Property discovery | Browse approved, available properties and filter by postal code, bedroom count, and price range; view rented properties separately | Tenants | Confirmed |
| Tenant profile | Four-step profile covering rental situation, addresses, landlord details, vehicles/screening information, references, identity/income documents, and credit information | Tenants | Confirmed |
| Profile review | Admin approval or rejection before the tenant proceeds through the full application experience | Admins and tenants | Confirmed |
| Identity verification | Hosted Didit KYC session, acknowledgment, result handling, name comparison, retries, and admin review when needed | Tenants and admins | Confirmed in code; live vendor setup unverified |
| Property applications | Tenant application with occupants, pets, desired move-in date, income, provincial forms, documents, and consents | Tenants | Confirmed |
| Applicant review | Application lists and applicant cards with profile, KYC, income, credit, and screening-related information | Landlords | Confirmed |
| Contact release | Landlord requests an accepted applicant's contact information through an acknowledgment/consent flow before it is revealed | Landlords and tenants | Confirmed |
| Background/public-record search | Paid CanLII name search by jurisdiction/database, public legal-case results, approved complaints, and admin-added documents | Landlords | Confirmed; scope is limited |
| Income verification | Landlord sends an Inverite verification request; tenant follows an emailed link; status/report data is returned for landlord review | Landlords and tenants | Confirmed in code; live vendor setup unverified |
| Credit information | Tenant enters a credit score/provider and uploads a credit-report PDF | Tenants and landlords | Confirmed; tenant-supplied, not a bureau pull |
| Application decision | Landlord can approve or reject an application and maintain a communication record | Landlords | Confirmed |
| Tenant finalization | Select one tenant for a property, record meeting/move-in/signing dates, and choose or upload the agreement source | Landlords | Confirmed |
| Agreement workflow | Generate/send, resend, and download an agreement; tenant uploads a signed copy; landlord confirms it and issues an agreement ID | Landlords and tenants | Confirmed |
| Tenancy state | Final agreement confirmation marks the application approved and the property rented, and informs other applicants | Landlords and tenants | Confirmed |
| Move-in inspection | Move-in date and inspection-report workflow; re-upload is permitted for three days after the first inspection upload | Landlords and tenants | Confirmed |
| Ratings | Landlord and tenant can rate one another after an approved/finalized tenancy and an admin-defined waiting period | Landlords and tenants | Confirmed |
| Complaints | Both parties can submit complaints; admins approve or reject them; approved tenant complaints can appear in landlord screening | Landlords, tenants, admins | Confirmed |
| Forms | Provincial lease forms, sample forms, and move-in inspection materials can be managed and presented | Users and admins | Confirmed |
| Verification payments | Stripe checkout for paid screening/verification steps, province-based taxes, payment records, and invoices | Landlords | Confirmed in code; live pricing unverified |
| Support tickets | Authenticated users can open a categorized ticket, attach a file, receive admin responses, and see closure status | Landlords and tenants | Confirmed |
| Content administration | Manage homepage content, properties, banners, sponsors, ads, legal pages, chatbot FAQs, acknowledgments, forms, prices/settings, and support content | Admins | Confirmed |
| Operations administration | Manage users and statuses, roles/permissions, applications, KYC, screening, payments/invoices, complaints, tickets, and backups | Admins | Confirmed |

## Property types represented in the code

Residential-style options include Apartment, Condo, House, Townhouse, Basement, Duplex, Triplex, and Other. A broader property classification also includes Residential, Commercial, Industrial, and Mixed Use. The exact combinations exposed in the live UI should be checked before publishing a definitive availability list.

## Important capability boundaries

### “Background check” does not mean every type of screening

The active landlord background workflow searches public Canadian legal decisions through CanLII and can include approved complaints and admin-provided documents. It should be described as a public legal-record search unless AssuredRent supplies evidence of additional providers or processes. Do not promise a police check, criminal-record certification, employment check, credit-bureau check, eviction database check, or exhaustive rental-history investigation from this workflow alone.

### Credit information is tenant-supplied

The tenant enters a score, selects a provider, and uploads a report. A direct credit-bureau API was not found. The assistant should say “review the credit information/report supplied through AssuredRent,” not “AssuredRent pulls the tenant's credit.”

### A KYC result is not tenant approval

Identity verification, profile approval, property application approval, background review, income verification, and agreement finalization are distinct stages. Passing one does not guarantee the others.

### Property-manager functionality is portfolio-based, not organization-based

A landlord account can manage multiple properties, applications, and tenants. No dedicated property-manager role, company workspace, staff seats, team permissions, owner assignments, or portfolio delegation was found.

## Claims not confirmed as current product workflows

The assistant should not present the following as facts until an owner supplies approved wording and operational evidence:

- guaranteed rent, “100% rent assurance,” or protection against non-payment;
- automated monthly rent collection, rent deposits, payouts, or a rent ledger;
- maintenance request handling or contractor dispatch;
- 24/7 human support or a dedicated relationship manager;
- professional property photography;
- legal advice or a lawyer-drafted lease service;
- independent credit-bureau pulling;
- a comprehensive criminal, police, employment, or rental-history background check;
- landlord identity verification or “verified landlords” as a defined process;
- exact success fees, free-listing conditions, refund rights, or current screening prices;
- exact service turnaround times;
- Canada-wide commercial availability in every province/territory;
- “5,000+ properties,” “10+ years,” success-rate percentages, or other marketing statistics.
