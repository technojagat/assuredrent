<?php

namespace App\Support;

use App\Models\TenantComplaint;
use App\Models\TenantRating;
use App\Models\User;

/**
 * add/update by tanmay das 22-10-26: a tenant's track record -- ratings from landlords and complaints against them --
 * for the "Tenant Track Record" card on the tenant-profile Personal Info tab (partials/tenant-profile/track-record).
 *
 * Visibility follows the existing rules: a landlord sees only APPROVED complaints (the same set
 * Landlord\TenantComplaintController@index lists); admin sees every complaint and how many are pending / approved /
 * rejected. Ratings are visible to both.
 */
class TenantTrackRecord
{
    public const RECENT_COMPLAINTS = 3;

    public static function for(User $tenant, bool $forAdmin): array
    {
        $ratings = TenantRating::where('tenant_id', $tenant->id)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $ratingCount = (int) $ratings->sum();
        $distribution = [];
        foreach ([5, 4, 3, 2, 1] as $star) {
            $distribution[$star] = (int) ($ratings[$star] ?? 0);
        }
        $average = $ratingCount
            ? round(collect($distribution)->map(fn ($n, $star) => $n * $star)->sum() / $ratingCount, 1)
            : 0;

        // complaint statuses are stored lowercase (the column is an enum)
        $statusCounts = TenantComplaint::where('tenant_id', $tenant->id)
            ->selectRaw('LOWER(status) as st, COUNT(*) as total')
            ->groupBy('st')
            ->pluck('total', 'st');

        $recent = TenantComplaint::with('landlord:id,name')
            ->where('tenant_id', $tenant->id)
            ->when(!$forAdmin, fn ($q) => $q->where('status', 'approved'))
            ->latest()
            ->limit(self::RECENT_COMPLAINTS)
            ->get(['id', 'complaint_id', 'landlord_id', 'status', 'complaint_date', 'created_at'])
            ->map(function (TenantComplaint $c) use ($forAdmin) {
                $status = strtolower((string) ($c->status ?: 'pending'));

                return [
                    'complaint_id' => $c->complaint_id ?: ('#' . $c->id),
                    'date'         => ($c->complaint_date ?: $c->created_at)
                        ? \Illuminate\Support\Carbon::parse($c->complaint_date ?: $c->created_at)->format('d M Y') : '—',
                    'status'       => $status,
                    'filed_by'     => optional($c->landlord)->name ?? '—',
                    // admin: open this complaint in the admin complaint popup on its own status tab
                    'url'          => $forAdmin
                        ? route('admin.complaints.tenant.index', ['status' => $status, 'open' => $c->id])
                        : null,
                ];
            });

        $approved = (int) ($statusCounts['approved'] ?? 0);
        $visibleComplaints = $forAdmin ? (int) $statusCounts->sum() : $approved;

        return [
            'for_admin'     => $forAdmin,
            // false = nothing to show (no ratings, no complaints this viewer may see) -> the section is not rendered
            'has_any'       => $ratingCount > 0 || $visibleComplaints > 0,
            'rating_avg'    => $average,
            'rating_count'  => $ratingCount,
            'distribution'  => $distribution,
            'complaints'    => $visibleComplaints,
            'status_counts' => $forAdmin ? [
                'pending'  => (int) ($statusCounts['pending'] ?? 0),
                'approved' => $approved,
                'rejected' => (int) ($statusCounts['rejected'] ?? 0),
            ] : null,
            'recent'        => $recent,
            'ratings_url'   => $forAdmin
                ? route('admin.users.ratings.index', $tenant)
                : route('landlord.tenants.ratings.index', $tenant->id),
            'complaints_url' => $forAdmin
                ? route('admin.complaints.tenant.index')
                : route('landlord.tenants.complaints.index', $tenant->id),
        ];
    }
}
