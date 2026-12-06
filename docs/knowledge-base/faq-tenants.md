# Tenant FAQ draft

## Account and profile

### How do I create a tenant account?

Register with the tenant role, provide the required contact/account details, accept the terms, complete CAPTCHA, and verify the code sent to your email. You will then be directed through the tenant profile. **Confirmed.**

### What are the tenant-profile steps?

The profile is organized into four stages:

1. addresses, rental situation, current-landlord/screening information, and vehicles;
2. references;
3. supporting identity and financial documents; and
4. credit score/provider and credit-report upload, followed by submission.

**Confirmed.**

### Which documents do I need?

The reviewed forms allow two identity documents; up to three pay-slip PDFs; up to three bank-statement PDFs; a credit-report PDF; and optional reference-related documents. A property application can request additional forms and consents. The live form is the final source for what is mandatory in a particular case. **Confirmed.**

### What file types and sizes are accepted?

- Identity documents: PDF up to 2 MB, or JPG/PNG up to 1 MB.
- Pay slips and bank statements: PDF up to 2 MB each, up to three of each.
- Credit report: PDF up to 2 MB.
- Reference attachment: PDF or image up to 5 MB.

These limits come from current validation code and may change. **Confirmed.**

### Can I replace a document?

The profile/application workflows contain document update and deletion controls, with tighter restrictions after finalization. The exact option depends on the document and application state. **Confirmed/Inferred.**

### What happens after I submit my profile?

An administrator can approve or reject it. Approval of the profile is separate from KYC approval and from approval for a specific property. **Confirmed.**

## Identity verification

### Why do I need KYC?

KYC is the identity-verification stage used before a tenant applies to a property. The current flow uses a hosted Didit session and requires acknowledgment of the process. **Confirmed in code; live vendor setup unverified.**

### How do I complete KYC?

Open the KYC step, read and accept the acknowledgment, and start the hosted verification session. Return to AssuredRent after following the provider's instructions. The result may be approved, rejected, left pending, or sent for review if identity/name matching needs attention. **Confirmed.**

### Can I retry KYC?

The code permits a new attempt in relevant rejected or pending situations. The interface should show whether another session can be started. **Confirmed.**

### Does KYC approval guarantee my property application will be accepted?

No. KYC verifies identity within the provider/review process. Profile review, landlord screening, application decision, and final agreement are separate. **Confirmed.**

## Finding and applying for a property

### How do I find properties?

Approved tenants can browse approved, available properties and filter by postal code, bedrooms, and minimum/maximum price. Rented properties appear separately. **Confirmed.**

### What must I complete before applying?

The application requires the necessary account/profile state and KYC completion. The property must also be approved and available. **Confirmed.**

### What information does a property application request?

The workflow can request occupants, pets, desired move-in date, bi-weekly income, province-specific lease forms, supporting documents, and required consents. Exact fields depend on the property and active configuration. **Confirmed.**

### Can I apply if I have pets or other occupants?

The form supports pet and occupant information. Whether a property permits them and what rules legally apply must be answered from the listing, landlord, lease, and applicable law. **Confirmed with policy boundary.**

### Can I see the landlord's full contact details before I am accepted?

The application masks landlord details before the application reaches the required approval state. Contact release is part of the later workflow. **Confirmed.**

### How do I track my application?

The tenant application area shows submitted applications and their current workflow state. The code includes approval, rejection, edit/request, finalization, agreement, and move-in-related stages. **Confirmed.**

### Can I change an application after submitting it?

The workflow includes an edit/request path and permits some upload deletion before finalization. Availability depends on the current application stage; use the options shown on that application or open a support ticket. **Confirmed/Inferred.**

## Credit and income information

### Does AssuredRent obtain my credit score from a bureau?

The reviewed workflow asks you to enter your score/provider and upload a credit-report PDF. No direct bureau pull was found. **Confirmed.**

### How does income verification work?

If the landlord requests it, AssuredRent emails an Inverite verification link. Follow the provider's instructions before the link expires. The request can show sent, in-progress, verified, failed, expired, or cancelled states. **Confirmed in code; live vendor setup unverified.**

### What period is reviewed for income verification?

The integration code requests a 60-day reporting period. The exact data presented and provider consent language should be confirmed in the live flow. **Confirmed in code.**

## Agreement and move-in

### What happens if the landlord selects me?

The landlord completes the finalization details and sends or provides the agreement. You can review/download it and upload the signed copy through the application. **Confirmed.**

### Can I ask for an agreement change?

The application has request/edit-related states, but the precise negotiation process is not fully documented in the code-derived content. Use the available application controls or support ticket, and do not sign until the agreement is acceptable to you. **Inferred/Needs confirmation.**

### When is my tenancy considered finalized in AssuredRent?

The landlord confirms the signed agreement and issues an agreement ID. The application is then approved and the property is marked rented in the platform. This platform status is not a substitute for the legal terms of the signed lease. **Confirmed with legal boundary.**

### How does the move-in inspection report work?

The application supports a move-in date and inspection-report upload. After the first upload, the current code allows re-upload for three days and then locks it as final. Keep your own copy of all signed or uploaded records. **Confirmed.**

## Ratings, complaints, and support

### Can I rate my landlord?

Yes, after an approved/finalized application and the admin-defined waiting period. Only one rating per application is allowed. **Confirmed.**

### Can I complain about a landlord?

Yes. The tenant complaint workflow sends the complaint for admin approval or rejection. The existence of the workflow does not replace urgent, legal, regulatory, or emergency channels. **Confirmed.**

### Can a landlord rate or complain about me?

Yes, under the corresponding post-tenancy workflow. Approved complaints may be shown in later landlord screening. The exact moderation, appeal, retention, and correction policy needs business/legal confirmation. **Confirmed/Needs confirmation.**

### How do I get help?

Open a support ticket while signed in. Categories include technical, process, KYC, payment, and other issues, and you can attach a PDF/JPG/PNG up to 10 MB. Only one ticket can remain open at a time. **Confirmed.**

### How is my personal information used and retained?

**Do not publish a substantive answer yet.** The application handles identity, financial, credit, address, reference, screening, and tenancy documents, but the approved privacy policy, retention schedule, deletion process, vendor/subprocessor list, and access/correction process were not established from the code review. **Needs legal/privacy confirmation.**
