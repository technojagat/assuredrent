# Content gaps and decisions required

This is the approval queue for turning the code-derived draft into a trustworthy customer-facing knowledge base. “Owner” is a suggested decision owner, not an existing assignment.

## Priority 0: resolve before an AI assistant answers customers

| Topic | What the code/marketing currently suggests | Decision or source required | Suggested owner |
|---|---|---|---|
| Product name | The repository and public copy use AssuredRent; spoken references may sound like “Assured Rent” or “a short rent” | Confirm official spelling, pronunciation, and acceptable aliases | Brand/Product |
| Rent assurance | Homepage copy references “100% Rent Assurance,” “Assured Income,” reliable deposits, and automated collection; equivalent guarantee/collection workflows were not found | Define the product, eligibility, exclusions, claims process, fees, legal entity, and terms—or remove/rewrite the claims | Executive/Legal/Product |
| Background check | Seeded/marketing wording can imply broad screening; active integration is a CanLII name search plus platform complaints/documents | Approve precise public-record wording and list any off-platform/manual checks | Legal/Compliance/Product |
| Credit check | Code collects tenant-entered score/provider and uploaded PDF | Confirm whether any human validation or external bureau process exists; otherwise call it tenant-supplied credit information | Compliance/Operations |
| Privacy | Sensitive KYC, financial, credit, reference, complaint, and tenancy data are handled; fallback legal text appears placeholder-like | Supply approved privacy policy, retention/deletion schedule, access/correction process, vendors/subprocessors, hosting regions, and breach contact | Privacy/Legal/Security |
| Terms and consent | Acknowledgments and legal pages exist, but the authoritative versions and applicability were not established | Supply current terms, acknowledgment text, versioning/effective dates, and consent withdrawal rules | Legal |
| Prices and refunds | Fees are configurable; marketing mentions free listing and a success fee | Supply current price sheet, payer, taxes, success-fee trigger, failed-service treatment, and refund/cancellation policy | Finance/Product |
| Screening disputes | Users can face name mismatches, incorrect documents, complaints, or vendor results | Define correction, dispute, appeal, evidence, review, response-time, and removal process | Compliance/Operations |

## Priority 1: product positioning and operational truth

| Topic | Gap | Required decision |
|---|---|---|
| Property managers | No dedicated property-manager role/team/company/owner model | Decide whether property managers are officially supported under landlord accounts and document limitations |
| Verified listings/landlords | Property approval exists; landlord/ownership-verification definition was not found | Define what is checked before applying a “verified” label |
| Income verification | Inverite integration exists; production credentials, current consent, data fields, and commercial availability were not verified | Confirm live status, exact report, expiry, retention, and failure support |
| KYC | Didit integration exists; production configuration and current retry/manual-review policy were not verified | Confirm live status, identity checks, review criteria, retries, retention, and dispute path |
| Service coverage | Canadian provinces/forms/taxes are represented | Publish supported provinces/territories and exceptions by service |
| Turnaround times | Seed FAQ and marketing may imply fast processing | Approve realistic ranges for property/profile/KYC/support/screening review without guarantees |
| Support | Tickets exist; 24/7 coverage and response commitments were not found | Publish channels, hours, urgent escalation route, SLA, languages, and accessibility support |
| Agreements/forms | Generation and provincial-form support exist | Establish who provides templates, version-control process, legal disclaimer, and province coverage |
| Complaints/ratings | Moderation exists, and approved complaints can affect later screening | Define moderation criteria, notice, evidence, appeal, retention, defamation safeguards, and visibility |
| File retention | Upload and deletion controls exist in selected states | Define retention after rejection, withdrawal, account closure, or tenancy completion |

## Priority 2: marketing claims needing evidence or revision

Review and substantiate or remove:

- “5,000+ properties managed”;
- “10+ years” or similar experience claims;
- “100% Rent Assurance”;
- reliable or guaranteed rent deposits;
- automated rent collection and transparent rent ledger;
- strict/complete credit, employment, rental-history, criminal, or tribunal checks;
- maintenance support;
- professional photography;
- dedicated relationship manager;
- 24/7 support;
- legal agreement drafting or legal assistance;
- zero hidden charges;
- free property listing and the “nominal” success fee;
- “verified landlords,” “verified tenants,” and “verified listings” without definitions;
- any success rate, approval rate, or performance percentage.

## Questions to answer from the forthcoming PDFs

1. What exactly is the commercial AssuredRent service and what is only platform tooling?
2. Is there a rent guarantee, rent collection, payment protection, insurance, or reimbursement product?
3. What checks are performed automatically, manually, by vendors, or not at all?
4. Which party pays each fee, at what stage, and under what refund rules?
5. Which provinces and property types are supported?
6. What is the lawful basis/consent for each type of personal and screening data?
7. Who can view each document, and for how long is it retained?
8. How can a user access, correct, delete, export, or dispute data?
9. How are complaints reviewed and appealed?
10. What human support routes, hours, and escalation targets are approved?
11. Which lease/forms are supplied, and who is responsible for legal suitability?
12. Can property-management companies have teams, portfolios, and owner separation?

## Recommended answer-governance rules

- Every customer-facing answer should have an owner, approval date, review date, and source.
- Prices, taxes, provider names, support hours, policies, and coverage should be stored as short, separately maintainable entries rather than buried in broad FAQs.
- Marketing copy must not override legal/policy sources in retrieval.
- The assistant should distinguish platform status from legal status and explain uncertainty.
- Sensitive screening results should never be summarized more broadly than the underlying source supports.
- The assistant should not decide who should receive housing, infer protected characteristics, or provide legal advice.
