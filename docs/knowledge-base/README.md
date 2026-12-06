# AssuredRent knowledge-base draft

This folder is a code-derived first draft for the AssuredRent help assistant. It describes what the current application appears to do, identifies wording that still needs business or legal confirmation, and provides questions and answers for review before the content is loaded into an AI knowledge base.

Source snapshot: commit `4b36078`, reviewed 2026-11-15.

## Confidence labels

- **Confirmed** — directly supported by an active route, controller, model, request, or view in the current code.
- **Inferred** — a reasonable explanation of the code, but the wording or business promise should be approved.
- **Needs confirmation** — present in marketing copy, seeded FAQs, configuration, or comments, but not established as a current end-to-end product capability.

These files are product documentation drafts, not legal, privacy, financial, or screening advice. Live vendor configuration, prices, policies, and service availability were not verified from the production database.

## Review order

1. [How-to index](how-to-index.md) — task-oriented help using the actual navigation and button labels.
2. [Landlord and property-manager how-tos](how-to-landlords.md) — click-by-click property, applicant, screening, and agreement workflows.
3. [Tenant how-tos](how-to-tenants.md) — click-by-click profile, KYC, application, agreement, and move-in workflows.
4. [Account, billing, forms, and support how-tos](how-to-shared.md) — shared operational tasks.
5. [Product capabilities](product-capabilities.md) — the code-derived feature inventory.
6. [General FAQ](faq-general.md) — what AssuredRent is and what it provides.
7. [Landlord and property-manager FAQ](faq-landlords-property-managers.md) — rules and explanations behind the workflows.
8. [Tenant FAQ](faq-tenants.md) — rules and explanations behind tenant workflows.
9. [Verification, payments, and support](faq-verification-payments-support.md) — screening and payment boundaries.
10. [Content gaps and decisions](content-gaps.md) — claims and policies that require an owner decision.
11. [Source map](source-map.md) — the code used to derive the draft.

## Suggested review method

For each answer, reviewers should either:

- approve it as written;
- provide corrected wording;
- supply a policy, PDF, price, or operational detail that supersedes it; or
- mark it as internal-only or unsuitable for the assistant.

When the AssuredRent PDFs are supplied, their approved content should be reconciled against this draft. Conflicts should be resolved explicitly rather than allowing both versions into retrieval.

## Important preliminary findings

- The public-record background workflow searches CanLII legal decisions. The code does not establish that it is a police record check, a criminal-record check, or a complete background investigation.
- Credit scores and credit reports are entered or uploaded by the tenant; no direct credit-bureau pull was found.
- Income verification has an external Inverite workflow, but live credentials and production availability were not tested.
- Identity verification has a hosted Didit KYC workflow, but live credentials and production availability were not tested.
- The application has `landlord` and `tenant` public roles. A property manager can potentially use the landlord workflow for multiple properties, but there is no dedicated property-manager organization, team, or delegation model in the reviewed code.
- Marketing references to rent assurance, automated rent collection, maintenance, professional photography, dedicated relationship managers, and some performance statistics are not supported by equivalent end-to-end workflows found in the code.
- Fallback legal-page copy in the code appears to be placeholder text. Legal and privacy answers must not be published until the approved policies are supplied.

## How the assistant should answer task questions

For “how do I?” questions, use the applicable SOP before the general FAQs. Give only the shortest successful path for the user's role. Preserve button labels in backticks, omit obvious reading/filler instructions, and include only a blocking condition or essential warning. Use the FAQ files only when the user asks what something means, why it is required, or what a service includes.
