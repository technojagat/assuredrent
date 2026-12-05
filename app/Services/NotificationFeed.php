<?php

namespace App\Services;

use App\Models\NotificationDismissal;
use App\Models\User;
use App\Support\AdminAccess;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * add/update by tanmay das 29-08-26: builds the notification list for the chat box, per role.
 *
 * Nothing is stored per notification -- each one is derived from the domain row it is about,
 * so it disappears by itself once the underlying item is handled (an application stops being
 * Pending, a ticket is closed, a property is moderated, ...). Only explicit dismissals are
 * persisted, in notification_dismissals, keyed by the same string built here.
 *
 * add/update by tanmay das 29-08-26: extended from landlord-only to all three roles. The admin
 * feed replaces the three floating "new-property-toast" popups that used to sit in the navbar.
 */
class NotificationFeed
{
    /**
     * Only look this far back for EVENT notifications ("this happened"), so a first login
     * doesn't dump years of history into the box.
     *
     * add/update by tanmay das 29-08-26: deliberately NOT applied to open-queue sources --
     * a property still awaiting review, an unanswered application or an unsigned agreement is
     * work that has not been done, and gets more urgent with age, not less. Those resolve on
     * their own the moment the item is handled, so they can't pile up the way events would.
     */
    public const WINDOW_DAYS = 30;

    /**
     * add/update by tanmay das 05-11-26: a notification leaves the bell and the panel this long after it was raised, read
     * or not (reading it removes it straight away). The work stays reachable from the dashboards and lists; an admin's
     * unread older items also stay on admin/notifications (allFor()).
     */
    public const VISIBLE_DAYS = 3;

    /** Hard cap on the list the box renders/polls. */
    public const MAX_ITEMS = 50;

    /**
     * add/update by tanmay das 01-09-26: per-request memo. The admin navbar bell and the chat
     * box both need the same list on the same page render -- without this, every admin page
     * would run the whole feed twice. Keyed by user id so it can never serve one user's
     * notifications to another within a request.
     *
     * @var array<int, array>
     */
    private static array $memo = [];

    /**
     * add/update by tanmay das 19-10-26: a system-role user gets the admin feed only when the role may open the
     * notifications page, and only the items whose own page the role may open (key prefix => list route).
     */
    private static function forSystemRole(User $user): array
    {
        if (! AdminAccess::isPanelUser($user) || ! AdminAccess::allows($user, 'admin.notifications.index')) {
            return [];
        }
        $routeFor = [
            'prop'   => 'admin.properties.index',
            'bgc'    => 'admin.background.pending.index',
            'tkt'    => 'admin.tickets.index',
            'kyc'    => 'admin.kyc_reviews.index',
            'llprof' => 'admin.landlord.profiles.index', // add/update by tanmay das 30-11-26
        ];

        return array_values(array_filter(self::admin(), function ($i) use ($user, $routeFor) {
            $route = $routeFor[strtok($i['key'], ':')] ?? null;
            return $route && AdminAccess::allows($user, $route);
        }));
    }

    /** What the bell and the floating panel show. */
    public static function for(?User $user): array
    {
        $cutoff = Carbon::now()->subDays(self::VISIBLE_DAYS)->toDateTimeString();

        return array_values(array_filter(self::allFor($user), fn ($i) => $i['at'] >= $cutoff));
    }

    /** Every unread item, whatever its age: the admin notifications page. */
    public static function allFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        if (array_key_exists($user->id, self::$memo)) {
            return self::$memo[$user->id];
        }

        $since = Carbon::now()->subDays(self::WINDOW_DAYS);

        $items = match ($user->role) {
            'landlord' => self::landlord($user->id, $since),
            'admin'    => self::admin(),
            'tenant'   => self::tenant($user->id, $since),
            default    => self::forSystemRole($user),
        };

        // Drop the ones this user has already dismissed.
        $dismissed = NotificationDismissal::where('user_id', $user->id)
            ->pluck('notification_key')
            ->flip();

        $items = array_values(array_filter($items, fn ($i) => ! $dismissed->has($i['key'])));

        usort($items, fn ($a, $b) => strcmp($b['at'], $a['at']));

        return self::$memo[$user->id] = array_slice($items, 0, self::MAX_ITEMS);
    }

    /**
     * add/update by tanmay das 01-09-26: drop the memo. Needed after a dismissal, which
     * recomputes the list inside the same request -- a memoized list would still contain the
     * row that was just dismissed.
     */
    public static function forget(?User $user = null): void
    {
        if ($user) {
            unset(self::$memo[$user->id]);
        } else {
            self::$memo = [];
        }
    }

    private static function row(string $key, string $icon, string $title, string $message, $at, string $url): array
    {
        $at = Carbon::parse($at);

        return [
            'key'     => $key,
            'icon'    => $icon,
            'title'   => $title,
            'message' => $message,
            'at'      => $at->toDateTimeString(),
            'time'    => $at->diffForHumans(),
            'url'     => $url,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Landlord
    |--------------------------------------------------------------------------
    */
    private static function landlord(int $landlordId, Carbon $since): array
    {
        $newApplications = DB::table('tenant_applications as ta')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->leftJoin('users as u', 'u.id', '=', 'ta.tenant_id')
            ->where('p.user_id', $landlordId)
            ->where('ta.status', 'Pending')
            ->orderByDesc('ta.created_at')
            ->limit(self::MAX_ITEMS)
            ->get(['ta.id', 'ta.created_at', 'p.property_title', 'u.name as tenant_name'])
            ->map(fn ($r) => self::row(
                'app:' . $r->id,
                'fa-file-signature',
                'New application received',
                ($r->tenant_name ?: 'A tenant') . ' applied for ' . ($r->property_title ?: 'your property'),
                $r->created_at,
                route('landlord.applications.show', $r->id),
            ))->all();

        $backgroundChecks = DB::table('tenant_applications as ta')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->leftJoin('users as u', 'u.id', '=', 'ta.tenant_id')
            ->where('p.user_id', $landlordId)
            ->where('ta.landlord_background_check_status', 'checked')
            ->where('ta.updated_at', '>=', $since)
            ->orderByDesc('ta.updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['ta.id', 'ta.updated_at', 'p.property_title', 'u.name as tenant_name'])
            ->map(fn ($r) => self::row(
                'bgc:' . $r->id,
                'fa-user-shield',
                'Background check completed',
                'The background check for ' . ($r->tenant_name ?: 'the applicant') . ' is ready to view',
                $r->updated_at,
                route('landlord.applications.background.index', $r->id),
            ))->all();

        $incomeVerifications = DB::table('income_verifications as iv')
            ->leftJoin('users as u', 'u.id', '=', 'iv.tenant_id')
            ->where('iv.landlord_id', $landlordId)
            ->where('iv.status', 'verified')
            ->whereNull('iv.deleted_at')
            ->whereNotNull('iv.application_id')
            ->where(DB::raw('COALESCE(iv.verified_at, iv.updated_at)'), '>=', $since)
            ->orderByDesc(DB::raw('COALESCE(iv.verified_at, iv.updated_at)'))
            ->limit(self::MAX_ITEMS)
            ->get(['iv.id', 'iv.application_id', 'iv.verified_at', 'iv.updated_at', 'u.name as tenant_name'])
            ->map(fn ($r) => self::row(
                'iv:' . $r->id,
                'fa-file-invoice-dollar',
                'Income verification completed',
                'Income verification for ' . ($r->tenant_name ?: 'the applicant') . ' is ready to view',
                $r->verified_at ?: $r->updated_at,
                route('landlord.financial.index', $r->application_id),
            ))->all();

        $signedAgreements = DB::table('tenant_applications as ta')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->leftJoin('users as u', 'u.id', '=', 'ta.tenant_id')
            ->where('p.user_id', $landlordId)
            ->whereNotNull('ta.signed_agreement_file')
            ->where('ta.updated_at', '>=', $since)
            ->orderByDesc('ta.updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['ta.id', 'ta.updated_at', 'p.property_title', 'u.name as tenant_name'])
            ->map(fn ($r) => self::row(
                'sig:' . $r->id,
                'fa-file-contract',
                'Signed agreement received',
                ($r->tenant_name ?: 'The tenant') . ' uploaded the signed agreement for ' . ($r->property_title ?: 'your property'),
                $r->updated_at,
                route('landlord.applications.show', $r->id) . '#agreement',
            ))->all();

        $moderatedProperties = DB::table('properties')
            ->where('user_id', $landlordId)
            ->whereIn('property_status', ['approved', 'rejected'])
            ->where('updated_at', '>=', $since)
            ->orderByDesc('updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['id', 'property_title', 'property_status', 'updated_at'])
            ->map(fn ($r) => self::row(
                // status is part of the key: a property rejected after having been approved is a
                // new notification, not one the landlord has already dismissed.
                'prop:' . $r->id . ':' . $r->property_status,
                $r->property_status === 'approved' ? 'fa-check-circle' : 'fa-times-circle',
                'Property ' . $r->property_status,
                ($r->property_title ?: 'Your property') . ' was ' . $r->property_status . ' by the admin team',
                $r->updated_at,
                route('landlord.properties.show', $r->id),
            ))->all();

        // add/update by tanmay das 30-11-26: landlord profile approval/rejection + KYC verification updates
        $landlordProfileDecisions = DB::table('landlord_profiles')
            ->where('user_id', $landlordId)
            ->whereIn('status', ['Approved', 'Rejected'])
            ->where('updated_at', '>=', $since)
            ->orderByDesc('updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['id', 'status', 'admin_note', 'updated_at'])
            ->map(fn ($r) => self::row(
                'llprof:' . $r->id . ':' . strtolower($r->status),
                strtolower($r->status) === 'approved' ? 'fa-user-check' : 'fa-user-times',
                'Profile ' . strtolower($r->status),
                'Your landlord profile was ' . strtolower($r->status) . ' by the admin team'
                    . ($r->admin_note ? ' — ' . $r->admin_note : ''),
                $r->updated_at,
                route('landlord.profile.show'),
            ))->all();

        $landlordKycDecisions = DB::table('tenant_kyc_verifications')
            ->where('user_id', $landlordId)
            ->whereIn('status', ['approved', 'rejected'])
            ->where('updated_at', '>=', $since)
            ->orderByDesc('updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['id', 'status', 'rejection_reason', 'updated_at'])
            ->map(fn ($r) => self::row(
                'kyc:' . $r->id . ':' . $r->status,
                $r->status === 'approved' ? 'fa-id-card' : 'fa-times-circle',
                'Identity verification ' . $r->status,
                $r->status === 'approved'
                    ? 'Your identity verification was approved — you can now list properties'
                    : 'Your identity verification was rejected' . ($r->rejection_reason ? ': ' . $r->rejection_reason : ''),
                $r->updated_at,
                route('landlord.profile.show'),
            ))->all();

        return array_merge(
            $newApplications,
            $backgroundChecks,
            $incomeVerifications,
            $signedAgreements,
            $moderatedProperties,
            $landlordProfileDecisions,
            $landlordKycDecisions,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Admin -- the three queues the old floating toasts covered, plus KYC awaiting review
    |--------------------------------------------------------------------------
    */
    private static function admin(): array
    {
        $pendingProperties = DB::table('properties as p')
            ->leftJoin('users as u', 'u.id', '=', 'p.user_id')
            ->where('p.property_status', 'pending')
            ->orderByDesc('p.created_at')
            ->limit(self::MAX_ITEMS)
            ->get(['p.id', 'p.property_title', 'p.created_at', 'u.name as landlord_name'])
            ->map(fn ($r) => self::row(
                'prop:' . $r->id,
                'fa-home',
                'New property submitted',
                ($r->property_title ?: 'A property') . ' by ' . ($r->landlord_name ?: 'Unknown Landlord') . ' is awaiting review',
                $r->created_at,
                route('admin.properties.show', $r->id),
            ))->all();

        $pendingBackgroundChecks = DB::table('tenant_applications as ta')
            ->leftJoin('properties as p', 'p.id', '=', 'ta.property_id')
            ->leftJoin('users as u', 'u.id', '=', 'ta.tenant_id')
            ->where('ta.landlord_background_check_status', 'pending')
            ->orderByDesc('ta.updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['ta.id', 'ta.updated_at', 'p.property_title', 'u.name as tenant_name'])
            ->map(fn ($r) => self::row(
                'bgc:' . $r->id,
                'fa-user-shield',
                'Background check pending',
                ($r->tenant_name ?: 'An applicant') . ' — ' . ($r->property_title ?: 'Unknown property'),
                $r->updated_at,
                route('admin.background.index', $r->id),
            ))->all();

        $openTickets = DB::table('tickets as t')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->where('t.status', 'open')
            ->where('t.user_role', 'landlord')
            ->orderByDesc('t.created_at')
            ->limit(self::MAX_ITEMS)
            ->get(['t.id', 't.ticket_number', 't.issue_type', 't.created_at', 'u.name as user_name'])
            ->map(fn ($r) => self::row(
                'tkt:' . $r->id,
                'fa-ticket-alt',
                'New landlord ticket',
                ($r->user_name ?: 'Unknown landlord') . ' — ' . ($r->issue_type ?: 'New ticket')
                    . ' (' . $r->ticket_number . ')',
                $r->created_at,
                route('admin.tickets.show', $r->id),
            ))->all();

        // add/update by tanmay das 26-09-26: Didit approved the tenant's identity check and it is now
        // waiting for the admin's own review (status pending_review). Open queue like the others --
        // it drops off by itself once the admin approves or rejects it. Latest attempt per tenant
        // only, so a re-verified tenant never shows up twice.
        $pendingKyc = DB::table('tenant_kyc_verifications as k')
            ->join('users as u', 'u.id', '=', 'k.user_id')
            ->whereNull('u.deleted_at')
            ->where('k.status', 'pending_review')
            ->whereRaw('k.id = (SELECT MAX(k2.id) FROM tenant_kyc_verifications k2 WHERE k2.user_id = k.user_id)')
            ->orderByDesc(DB::raw('COALESCE(k.completed_at, k.updated_at)'))
            ->limit(self::MAX_ITEMS)
            ->get(['k.id', 'k.completed_at', 'k.updated_at', 'u.name as user_name', 'u.role as user_role', 'u.tenant_id as tenant_code', 'u.landlord_id as landlord_code'])
            ->map(function ($r) {
                $isLandlord = $r->user_role === 'landlord';
                $code = $isLandlord ? $r->landlord_code : $r->tenant_code;
                $fallback = $isLandlord ? 'A landlord' : 'A tenant';
                return self::row(
                    'kyc:' . $r->id,
                    'fa-id-card',
                    'KYC ready for review',
                    ($r->user_name ?: $fallback) . ($code ? ' (' . $code . ')' : '')
                        . ' passed identity verification — approve or reject',
                    $r->completed_at ?: $r->updated_at,
                    route('admin.kyc_reviews.show', $r->id),
                );
            })->all();

        // add/update by tanmay das 30-11-26: Landlord profiles awaiting admin review
        $pendingLandlordProfiles = DB::table('landlord_profiles as lp')
            ->join('users as u', 'u.id', '=', 'lp.user_id')
            ->whereNull('u.deleted_at')
            ->where('lp.status', 'Pending')
            ->orderByDesc(DB::raw('COALESCE(lp.submitted_at, lp.updated_at)'))
            ->limit(self::MAX_ITEMS)
            ->get(['lp.id', 'lp.submitted_at', 'lp.updated_at', 'u.name as landlord_name', 'u.landlord_id as landlord_code'])
            ->map(fn ($r) => self::row(
                'llprof:' . $r->id,
                'fa-user-tie',
                'Landlord profile awaiting approval',
                ($r->landlord_name ?: 'A landlord') . ($r->landlord_code ? ' (' . $r->landlord_code . ')' : '')
                    . ' submitted Government ID for review',
                $r->submitted_at ?: $r->updated_at,
                route('admin.landlord.profiles.show', $r->id),
            ))->all();

        return array_merge($pendingProperties, $pendingBackgroundChecks, $openTickets, $pendingKyc, $pendingLandlordProfiles);
    }

    /*
    |--------------------------------------------------------------------------
    | Tenant
    |--------------------------------------------------------------------------
    */
    private static function tenant(int $tenantId, Carbon $since): array
    {
        $decidedApplications = DB::table('tenant_applications as ta')
            ->leftJoin('properties as p', 'p.id', '=', 'ta.property_id')
            ->where('ta.tenant_id', $tenantId)
            ->whereIn('ta.status', ['Approved', 'Rejected'])
            ->where('ta.updated_at', '>=', $since)
            ->orderByDesc('ta.updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['ta.id', 'ta.status', 'ta.updated_at', 'ta.inspection_report_file', 'p.property_title',
                   'p.property_identifier', 'ta.agreement_id', 'ta.application_id as application_code']) // add/update by tanmay das 28-10-26
            ->map(function ($r) {
                $approved = strtolower($r->status) === 'approved';
                // add/update by tanmay das 14-10-26: same wording as the application page ("Accepted and move-in
                // inspection pending" until the report is uploaded); the key is unchanged so dismissals still hold
                $pendingInspection = $approved && !$r->inspection_report_file;
                return self::row(
                    // status in the key so a later decision notifies again
                    'app:' . $r->id . ':' . strtolower($r->status),
                    $approved ? 'fa-check-circle' : 'fa-times-circle',
                    $approved
                        ? \App\Models\TenantApplication::landlordStatusLabelFor('Approved', (bool) $r->inspection_report_file)
                        : 'Application ' . strtolower($r->status),
                    // add/update by tanmay das 28-10-26: names the property ID, application no. and agreement number
                    $approved
                        ? 'Your application for ' . ($r->property_title ?: 'a property')
                            . ($r->property_identifier ? ' (' . $r->property_identifier . ')' : '')
                            . ($r->application_code ? ' - Application ' . $r->application_code : '')
                            . ' was accepted'
                            . ($r->agreement_id ? '. Agreement number: ' . $r->agreement_id : '')
                            . ($pendingInspection ? ' — upload your move-in inspection report' : '')
                        : 'Your application for ' . ($r->property_title ?: 'a property') . ' was ' . strtolower($r->status),
                    $r->updated_at,
                    // add/update by tanmay das 28-10-26: ?tab= instead of #hash, consistent with the other tenant links
                    $pendingInspection
                        ? route('tenant.applications.show', ['application' => $r->id, 'tab' => 'movein'])
                        : route('tenant.applications.show', $r->id),
                );
            })->all();

        // Agreement waiting for the tenant's signed copy -- resolves once they upload it.
        // add/update by tanmay das 28-10-26: only while this tenant is still the finalized one and not rejected (a
        // tenant the landlord moved away from keeps the old file on record), and the message names the property
        // ID, application no. and sign-by date -- same rows as the dashboard's "Agreement to Sign" card.
        $agreements = DB::table('tenant_applications as ta')
            ->leftJoin('properties as p', 'p.id', '=', 'ta.property_id')
            ->leftJoin('users as l', 'l.id', '=', 'p.user_id')
            ->where('ta.tenant_id', $tenantId)
            ->whereNotNull('ta.agreement_file')
            ->whereNull('ta.signed_agreement_file')
            ->whereNotNull('ta.finalized_at')
            ->where('ta.status', '!=', 'Rejected')
            ->orderByDesc('ta.updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['ta.id', 'ta.updated_at', 'ta.agreement_sent_at', 'ta.agreement_sign_by', 'ta.application_id as application_code',
                   'p.property_title', 'p.property_identifier', 'l.name as landlord_name'])
            ->map(fn ($r) => self::row(
                'agr:' . $r->id,
                'fa-file-signature',
                'Agreement ready to sign',
                ($r->landlord_name ?: 'Your landlord') . ' sent the agreement for '
                    . ($r->property_title ?: 'your application')
                    . ($r->property_identifier ? ' (' . $r->property_identifier . ')' : '')
                    . ($r->application_code ? ' - Application ' . $r->application_code : '')
                    . '. Sign it and upload the signed copy'
                    . ($r->agreement_sign_by ? ' by ' . Carbon::parse($r->agreement_sign_by)->format('d M Y') : '') . '.',
                $r->agreement_sent_at ?: $r->updated_at,
                route('tenant.applications.show', ['application' => $r->id, 'tab' => 'agreement']),
            ))->all();

        $kyc = DB::table('tenant_kyc_verifications')
            ->where('user_id', $tenantId)
            ->whereIn('status', ['approved', 'rejected'])
            ->where('updated_at', '>=', $since)
            ->orderByDesc('updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['id', 'status', 'rejection_reason', 'updated_at'])
            ->map(fn ($r) => self::row(
                'kyc:' . $r->id . ':' . $r->status,
                $r->status === 'approved' ? 'fa-id-card' : 'fa-times-circle',
                'Identity verification ' . $r->status,
                $r->status === 'approved'
                    ? 'Your identity verification was approved'
                    : 'Your identity verification was rejected' . ($r->rejection_reason ? ': ' . $r->rejection_reason : ''),
                $r->updated_at,
                route('tenant.kyc.status'),
            ))->all();

        $profile = DB::table('tenant_profiles')
            ->where('user_id', $tenantId)
            ->whereIn('status', ['Approved', 'Rejected'])
            ->where('updated_at', '>=', $since)
            ->orderByDesc('updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['id', 'status', 'admin_note', 'updated_at'])
            ->map(fn ($r) => self::row(
                'prof:' . $r->id . ':' . strtolower($r->status),
                strtolower($r->status) === 'approved' ? 'fa-user-check' : 'fa-user-times',
                'Profile ' . strtolower($r->status),
                'Your tenant profile was ' . strtolower($r->status) . ' by the admin team'
                    . ($r->admin_note ? ' — ' . $r->admin_note : ''),
                $r->updated_at,
                route('tenant.app.show'),
            ))->all();

        $ticketReplies = DB::table('tickets')
            ->where('user_id', $tenantId)
            ->whereNotNull('admin_reply')
            ->where(DB::raw('COALESCE(replied_at, updated_at)'), '>=', $since)
            ->orderByDesc(DB::raw('COALESCE(replied_at, updated_at)'))
            ->limit(self::MAX_ITEMS)
            ->get(['id', 'ticket_number', 'issue_type', 'replied_at', 'updated_at'])
            ->map(fn ($r) => self::row(
                'tkt:' . $r->id,
                'fa-ticket-alt',
                'Support ticket answered',
                'Admin replied to ' . ($r->issue_type ?: 'your ticket') . ' (' . $r->ticket_number . ')',
                $r->replied_at ?: $r->updated_at,
                route('tickets.show', $r->id),
            ))->all();

        // add/update by tanmay das 28-09-26: the rest of what happens to a tenant's applications.

        // Open queue: a landlord asked for income verification and the tenant still has to do it.
        // Same rows the dashboard's "Income Verification Requested" card lists, limited to the ones
        // with a live link -- drops off once verified, failed, cancelled or expired.
        $incomeRequests = DB::table('income_verifications as iv')
            ->leftJoin('properties as p', 'p.id', '=', 'iv.property_id')
            ->leftJoin('users as l', 'l.id', '=', 'iv.landlord_id')
            ->leftJoin('tenant_applications as ta', 'ta.id', '=', 'iv.application_id') // add/update by tanmay das 28-10-26
            ->where('iv.tenant_id', $tenantId)
            ->whereNull('iv.deleted_at')
            ->whereIn('iv.status', ['email_sent', 'in_progress'])
            ->whereNotNull('iv.iframe_url')
            ->where(fn ($q) => $q->whereNull('iv.expires_at')->orWhere('iv.expires_at', '>', Carbon::now()))
            ->orderByDesc('iv.id')
            ->limit(self::MAX_ITEMS)
            ->get(['iv.id', 'iv.email_sent_at', 'iv.created_at', 'iv.requested_by', 'p.property_title', 'p.property_identifier', 'l.name as landlord_name', 'ta.application_id as application_code'])
            ->map(fn ($r) => $r->requested_by === 'tenant'
                // add/update by tanmay das 04-12-26: the tenant's own request, started from their profile
                ? self::row(
                    'ivreq:' . $r->id,
                    'fa-money-bill-wave',
                    'Finish your income verification',
                    'You started an income verification on your profile. Complete it using the secure link before it expires.',
                    $r->email_sent_at ?: $r->created_at,
                    route('tenant.app.show') . '#income',
                )
                : self::row(
                'ivreq:' . $r->id,
                'fa-money-bill-wave',
                'Income verification requested',
                // add/update by tanmay das 28-10-26: names the property (+ ID) and the application number
                ($r->landlord_name ?: 'Your landlord') . ' asked you to verify your income for '
                    . ($r->property_title ?: 'your application')
                    . ($r->property_identifier ? ' (' . $r->property_identifier . ')' : '')
                    . ($r->application_code ? ' - Application ' . $r->application_code : ''),
                $r->email_sent_at ?: $r->created_at,
                route('tenant.dashboard') . '#income-verification',
            ))->all();

        // Event: the landlord opened the application for the first time.
        $viewed = DB::table('property_application_engagements as e')
            ->join('tenant_applications as ta', 'ta.id', '=', 'e.tenant_application_id')
            ->leftJoin('properties as p', 'p.id', '=', 'ta.property_id')
            ->where('ta.tenant_id', $tenantId)
            ->whereNotNull('e.viewed_at')
            ->where('e.viewed_at', '>=', $since)
            ->orderByDesc('e.viewed_at')
            ->limit(self::MAX_ITEMS)
            ->get(['ta.id', 'e.viewed_at', 'p.property_title'])
            ->map(fn ($r) => self::row(
                'view:' . $r->id,
                'fa-eye',
                'Application viewed',
                'The landlord viewed your application for ' . ($r->property_title ?: 'a property'),
                $r->viewed_at,
                route('tenant.applications.show', $r->id),
            ))->all();

        // Event: the landlord proposed a different move-in date. One per proposal (keyed by the
        // message id), so a second proposal notifies again.
        $proposedDates = DB::table('property_communication as c')
            ->join('tenant_applications as ta', 'ta.id', '=', 'c.tenant_application_id')
            ->leftJoin('properties as p', 'p.id', '=', 'ta.property_id')
            ->where('ta.tenant_id', $tenantId)
            ->where('c.sender_role', 'landlord')
            ->whereNotNull('c.proposed_move_in')
            ->where('c.created_at', '>=', $since)
            ->orderByDesc('c.created_at')
            ->limit(self::MAX_ITEMS)
            ->get(['c.id', 'c.created_at', 'c.proposed_move_in', 'ta.id as app_id', 'p.property_title'])
            ->map(fn ($r) => self::row(
                'pmd:' . $r->id,
                'fa-calendar-alt',
                'New move-in date proposed',
                'The landlord proposed ' . Carbon::parse($r->proposed_move_in)->format('d M Y')
                    . ' as the move-in date for ' . ($r->property_title ?: 'your application'),
                $r->created_at,
                route('tenant.applications.show', ['application' => $r->app_id, 'tab' => 'communication']),
            ))->all();

        // Event: the landlord started a background check on the application. Only the fact that
        // it started -- the result is the landlord's paid report and is never shown to the tenant.
        $backgroundChecks = DB::table('tenant_applications as ta')
            ->leftJoin('properties as p', 'p.id', '=', 'ta.property_id')
            ->where('ta.tenant_id', $tenantId)
            ->whereIn('ta.landlord_background_check_status', ['pending', 'checked'])
            ->where('ta.updated_at', '>=', $since)
            ->orderByDesc('ta.updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['ta.id', 'ta.updated_at', 'p.property_title'])
            ->map(fn ($r) => self::row(
                'bgc:' . $r->id,
                'fa-user-shield',
                'Background check started',
                'The landlord started a background check for your application to ' . ($r->property_title ?: 'a property'),
                $r->updated_at,
                route('tenant.applications.show', $r->id),
            ))->all();

        // Event: the property was rented to another applicant. notifyOtherApplicants() emails these
        // tenants but leaves their application status unchanged, so "Application rejected" above
        // never fires for them.
        $rentedToOthers = DB::table('tenant_applications as ta')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->where('ta.tenant_id', $tenantId)
            ->where('ta.status', 'Pending') // a rejected applicant already has its own notification
            ->where('p.property_status', 'rented-out')
            ->where('p.updated_at', '>=', $since)
            ->orderByDesc('p.updated_at')
            ->limit(self::MAX_ITEMS)
            ->get(['ta.id', 'p.updated_at', 'p.property_title'])
            ->map(fn ($r) => self::row(
                'rented:' . $r->id,
                'fa-home',
                'Property no longer available',
                ($r->property_title ?: 'A property you applied for') . ' has been rented to another applicant',
                $r->updated_at,
                route('tenant.applications.show', $r->id),
            ))->all();

        return array_merge(
            $decidedApplications, $agreements, $kyc, $profile, $ticketReplies,
            $incomeRequests, $viewed, $proposedDates, $backgroundChecks, $rentedToOthers,
        );
    }
}
