# How-to index

These are short task-oriented instructions derived from the current AssuredRent interface. Button and menu labels appear in `code formatting`.

UI labels may change as the application changes. The source snapshot for these instructions is commit `4b36078`, reviewed 2026-11-15.

## Landlords and property managers

Use [Landlord and property-manager how-tos](how-to-landlords.md) for:

- creating, viewing, and editing a property;
- finding applicants for a property;
- opening an applicant's profile and documents;
- requesting the applicant's contact information;
- running the paid background/public legal-record search;
- requesting and reviewing income verification;
- reviewing tenant-supplied credit information;
- rejecting an application;
- finalizing a tenant and sending the agreement;
- reviewing the signed agreement and generating an agreement number;
- monitoring the move-in inspection;
- finding current tenants, transactions, invoices, and sample forms; and
- rating or complaining about a tenant when eligible.

## Tenants

Use [Tenant how-tos](how-to-tenants.md) for:

- completing the four-step profile;
- completing or retrying KYC;
- browsing and filtering properties;
- applying for a property;
- checking application status;
- responding to a proposed move-in date;
- viewing, downloading, signing, and uploading an agreement;
- changing a move-in date;
- downloading and uploading a move-in inspection report; and
- rating or complaining about a landlord when eligible.

## Both roles

Use [Account, billing, forms, and support how-tos](how-to-shared.md) for:

- signing in with an email OTP;
- opening and monitoring a support ticket;
- viewing landlord transactions and invoices; and
- opening landlord sample forms and the move-in inspection form.

## Response rules for the AI assistant

When answering a procedural question:

1. Give only the shortest successful path.
2. Use the exact menu and button labels.
3. Include required inputs, not obvious reading instructions.
4. Mention a missing-button condition only when it is likely to block the task.
5. Add at most one essential warning or product limitation.
6. Keep policy, background, and detailed explanations out of the SOP unless the user asks.

Example:

> Click `Applications`, open the property's applicants, and click `Request for Contact info` on the applicant. Accept the prompt. The phone number and email will appear on the applicant card.
