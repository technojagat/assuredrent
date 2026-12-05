<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\PropertyStatusUpdatedMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        // add/update by tanmay das 29-08-26: the landlord/province/city filters are shared by
        // the listing and the status tab counts, so the tab badges always agree with what the
        // tab actually shows. Status itself is deliberately NOT part of this -- it is the tab.
        $applyFilters = function ($query) {
            $query
                ->when(request('landlord'), fn($q) =>
                    $q->whereHas('user', fn($u) =>
                        $u->where('name', 'like', '%' . request('landlord') . '%')
                    )
                )
                ->when(request('province'), fn($q) => $q->where('property_state', 'like', '%' . request('province') . '%'))
                ->when(request('city'), fn($q) => $q->where('property_city', 'like', '%' . request('city') . '%'));
        };

        // add/update by tanmay das 29-08-26: Pending is the default tab -- a bare
        // /admin/properties opens on the queue that needs action. 'all' is the explicit
        // opt-out; a blank status falls back to the default rather than matching nothing.
        $activeStatus = request()->filled('status') ? request('status') : 'pending';

        $properties = Property::with(['user', 'images'])
            ->withCount('applications')
            ->tap($applyFilters)
            ->when($activeStatus !== 'all', fn($q) => $q->where('property_status', $activeStatus))
            ->latest()
            ->paginate(10);

        // One grouped count query for every tab badge.
        $counts = Property::query()
            ->tap($applyFilters)
            ->selectRaw('property_status, COUNT(*) as aggregate')
            ->groupBy('property_status')
            ->pluck('aggregate', 'property_status');

        $statusCounts = ['all' => (int) $counts->sum()];
        foreach (['pending', 'approved', 'rejected', 'rented-out'] as $status) {
            $statusCounts[$status] = (int) ($counts[$status] ?? 0);
        }

        // Get unique provinces and cities from properties table for filters
        $provinces = Property::distinct()
            ->whereNotNull('property_state')
            ->where('property_state', '!=', '')
            ->pluck('property_state');

        $cities = request('province') 
            ? Property::where('property_state', 'like', '%' . request('province') . '%')
                ->distinct()
                ->whereNotNull('property_city')
                ->where('property_city', '!=', '')
                ->pluck('property_city')
            : collect();

        // add/update by tanmay das 01-11-26: which rows on this page may be shown on the homepage
        // (approved + not rented), and how many are shown right now (max 6).
        $homepageEligibleIds = \App\Http\Controllers\Admin\HomepagePropertyController::eligible()
            ->whereIn('id', $properties->pluck('id'))->pluck('id')->all();
        $homepageShownCount = \App\Http\Controllers\Admin\HomepagePropertyController::eligible()
            ->where('show_on_home', true)->count();
        $homepageMax = \App\Http\Controllers\Admin\HomepagePropertyController::MAX;

        return view('admin.properties.index', compact('properties', 'provinces', 'cities', 'statusCounts', 'activeStatus',
            'homepageEligibleIds', 'homepageShownCount', 'homepageMax'));
    }

    // add/update by tanmay das 23-07-26 - polled by the shared header notification popup so it can update without a page reload
    public function latestPendingNotification()
    {
        $latest = Property::with('user')
            ->where('property_status', 'pending')
            ->latest('id')
            ->first();

        $count = $latest ? Property::where('property_status', 'pending')->count() : 0;
        $message = null;

        if ($latest) {
            $message = '<strong>' . e($latest->property_title) . '</strong> by ' . e($latest->user->name ?? 'Unknown Landlord');
            if ($count > 1) {
                $message .= ' <span class="text-muted">(+' . ($count - 1) . ' more awaiting review)</span>';
            }
        }

        return response()->json([
            'id'      => $latest->id ?? 0,
            'count'   => $count,
            'message' => $message,
            'time'    => $latest?->created_at?->diffForHumans(),
        ]);
    }

    public function show(Property $property)
    {
        // add/update by tanmay das 01-08-26
        $property->load(['user', 'images', 'requiredDocumentAcknowledgments']);
        return view('admin.properties.show', compact('property'));
    }

    public function updateStatus(Request $request, Property $property)
    {
        $request->validate([
            'status' => 'required|in:approved,pending,rejected',
            'reason' => 'nullable|string|max:1000',
        ]);

        $oldStatus = (string) $property->property_status;

        DB::transaction(function () use ($request, $property) {
            $property->update([
                'property_status' => $request->status,
                'reject_reason'   => $request->status === 'rejected' ? $request->input('reason') : null,
            ]);

            // add/update by tanmay das 01-11-26: only approved properties may stay on the homepage
            if ($request->status !== 'approved' && $property->show_on_home) {
                $property->forceFill(['show_on_home' => false])->save();
            }

            // On first approval only, generate the Property ID
            if ($request->status === 'approved' && empty($property->property_identifier)) {
                $property->ensureIdentifier(); // generates ASR-DDMMYY-000001 format
            }
        });

        $property->loadMissing('user');

        if ($property->user && $property->user->email) {
            try {
                Log::info('Status mail: attempting send', [
                    'property_id' => $property->id,
                    'to'          => $property->user->email,
                    'old'         => $oldStatus,
                    'new'         => (string) $request->status,
                ]);

                Mail::to($property->user->email)->send(
                    new PropertyStatusUpdatedMail(
                        property: $property->fresh(),
                        oldStatus: (string) $oldStatus,
                        newStatus: (string) $request->status
                    )
                );

                Log::info('Status mail: send() returned', [
                    'property_id' => $property->id,
                    'to'          => $property->user->email,
                ]);
            } catch (\Throwable $e) {
                Log::error('Status mail: exception during send()', [
                    'property_id' => $property->id,
                    'to'          => $property->user->email,
                    'error'       => $e->getMessage(),
                    'trace'       => $e->getTraceAsString(),
                ]);
            }
        }

        return response()->json(['message' => 'Status updated']);
    }

    public function destroy(Property $property)
    {
        $property->delete();
        return response()->json(['message' => 'Property deleted']);
    }
}