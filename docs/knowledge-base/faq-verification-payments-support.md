# Verification, payments, and support FAQ draft

## Verification map

| Workflow | Initiated by | What it establishes | What it does not establish |
|---|---|---|---|
| Tenant profile review | Tenant submits; admin reviews | Required profile information was submitted and accepted for the platform stage | Identity certainty, income certainty, or property approval |
| KYC | Tenant, through Didit | Provider/reviewer identity-verification result and name-comparison status | Financial suitability, tenancy suitability, or guaranteed identity in every context |
| Public legal-record search | Landlord, through CanLII | Name-based public legal-case search results in selected Canadian sources | Police/criminal certification, complete history, or proof that every name match is the applicant |
| Income verification | Landlord request; tenant completes through Inverite | Provider-returned financial/account report and verification status | Future income or guaranteed ability/willingness to pay |
| Credit information | Tenant uploads | Tenant-declared score/provider and supplied report | Direct bureau retrieval or independent validation by AssuredRent |
| Complaints | User submits; admin moderates | Approved platform complaint records | A court finding or independently proven fact unless supported separately |

## Background/public legal-record workflow

### What sources are searched?

The active client is CanLII, with name, jurisdiction, and database selection. CanLII contains public Canadian legal information. The exact databases offered in the UI should be documented from the live configuration. **Confirmed.**

### Why might there be no result?

No result can mean there is no matching indexed public decision, the name differs, the chosen jurisdiction/database is too narrow, the matter is not public/indexed, or the service did not return a match. It does not prove that no legal or background issue exists. **Inferred.**

### Why might a result be wrong?

A name can match multiple people. Results must be reviewed for identifiers and context, and the landlord must comply with privacy, human-rights, tenancy, and consumer-reporting obligations. The assistant must not attribute a case to a tenant solely because names match. **Inferred safety/legal boundary.**

### What else can appear in the background area?

Approved complaints about the tenant, KYC-related documents, and administrator-added background documents may appear. A complaint is not automatically an established fact. **Confirmed.**

## Income verification workflow

### What are the statuses?

The current code recognizes email sent, in progress, verified, failed, expired, and cancelled states. **Confirmed.**

### When does the request expire?

The application creates a seven-day expiry. A fresh request may be needed after expiry. **Confirmed in code.**

### What data is requested?

The integration requests a 60-day report and can parse account/report data for display. The exact bank data, consent, retention, and provider handling must be explained using the current Inverite agreement and privacy documentation. **Confirmed/Needs policy confirmation.**

## KYC workflow

### Who provides KYC?

The code integrates a hosted Didit KYC session. **Confirmed in code; live provider account unverified.**

### Why can an approved vendor result still require review?

The application compares identity/name information and can move a result to pending review when the match needs human attention. Vendor approval and final platform state are therefore not always identical. **Confirmed.**

### What should I do if KYC fails or stays pending?

Use the retry option if the interface offers it. Otherwise, open a KYC support ticket and provide only the information requested through approved secure channels. Do not email sensitive identity documents unless AssuredRent explicitly provides a secure approved process. **Confirmed/Inferred safety guidance.**

## Payments, taxes, invoices, and refunds

### Which services can require payment?

The reviewed code contains Stripe payments for background/public-record searching and income-verification-related services. **Confirmed.**

### Who pays?

The active payment routes are in the landlord workflow. Business policy should confirm whether that is always the case and whether fees can ever be passed through. **Confirmed/Needs confirmation.**

### How are prices set?

Administrators can configure fee values. Some models also contain fallback code values. The live checkout and an approved price sheet—not the repository default—must be treated as authoritative. **Confirmed.**

### Are taxes charged?

The code calculates taxes based on the property's province and records payment/invoice information. Exact tax treatment should be verified by AssuredRent's finance owner. **Confirmed in code/Needs financial confirmation.**

### Can I get an invoice?

Payment and invoice records exist for supported verification purchases. The live interface should be checked for the exact download/view path. **Confirmed.**

### What is the refund policy?

No approved refund policy was established in this review. The assistant should not promise a refund or deny eligibility; it should direct the user to the current terms or a payment support ticket. **Needs confirmation.**

### What if payment succeeds but the verification does not?

Do not repeat the charge without checking the payment/application state. Open a payment support ticket and include the property/application reference and payment date, but never send full card details. **Inferred safe support guidance.**

## Support workflow

### What ticket categories are available?

Technical, process understanding, KYC, payment, and other. **Confirmed.**

### Can I attach a file?

Yes. The ticket validation accepts a PDF, JPG, or PNG up to 10 MB. **Confirmed.**

### Can I open more than one ticket?

The current controller allows one open ticket per user. Add information to the existing ticket or wait until it is closed before opening another. **Confirmed.**

### How quickly will support answer?

No approved service-level target or support hours were established from the code. Do not promise 24/7 response or a specific turnaround until the operations team supplies it. **Needs confirmation.**

## Assistant escalation rules

The future assistant should stop giving procedural guidance and direct the user to human support when:

- a payment was duplicated, charged incorrectly, or cannot be reconciled;
- identity, bank, credit, or legal-case information appears to belong to the wrong person;
- a user asks to correct, delete, export, or restrict personal information;
- a screening result is disputed;
- an agreement, eviction, discrimination, deposit, or legal-rights question requires jurisdiction-specific advice;
- there is an urgent safety issue, suspected fraud, compromised account, or exposed sensitive document;
- a vendor flow remains failed/pending after the normal retry path; or
- the question depends on an unpublished policy, current price, or manual admin decision.
