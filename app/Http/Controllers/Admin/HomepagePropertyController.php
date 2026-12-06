<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

// add/update by tanmay das 01-11-26: choose the properties shown in the public homepage's
// "Latest Properties" section, and their order. Only approved, not-yet-rented properties can be shown.
class HomepagePropertyController extends Controller
{
    public const MAX = 6;

    /** Approved and nobody has rented it (no Approved application with an agreement number). */
    public static function eligible()
    {
        return Property::query()
            ->where('property_status', 'approved')
            ->whereDoesntHave('tenantApplications', function ($q) {
                $q->where('status', 'Approved')->whereNotNull('agreement_id');
            });
    }

    /** What the homepage shows: marked + eligible, by order number (blank last), max 6. */
    public static function forHomepage()
    {
        return self::eligible()
            ->with('images')
            ->where('show_on_home', true)
            ->orderByRaw('home_display_order IS NULL, home_display_order ASC')
            ->orderByDesc('created_at')
            ->take(self::MAX)
            ->get();
    }

    public function index()
    {
        // No search box on purpose: Save sends the whole list, so every eligible property must be on the page.
        $properties = self::eligible()
            ->with(['images', 'user:id,name,landlord_id'])
            ->orderByDesc('show_on_home')
            ->orderByRaw('home_display_order IS NULL, home_display_order ASC')
            ->orderByDesc('created_at')
            ->get();

        return view('admin.homepage_properties.index', [
            'properties' => $properties,
            'shownCount' => $properties->where('show_on_home', true)->count(),
            'max'        => self::MAX,
        ]);
    }

    public function update(Request $request)
    {
        $eligibleIds = self::eligible()->pluck('id')->all();

        $show  = array_map('intval', (array) $request->input('show', []));
        $order = (array) $request->input('order', []);

        $validator = Validator::make(
            ['show' => $show, 'order' => $order],
            [
                'show'    => 'array|max:' . self::MAX,
                'show.*'  => 'integer|in:' . implode(',', $eligibleIds ?: [0]),
                'order'   => 'array',
                'order.*' => 'nullable|integer|min:1|max:999',
            ],
            [
                'show.max'        => 'You can show at most ' . self::MAX . ' properties on the homepage.',
                'show.*.in'       => 'Only approved properties that are not rented out can be shown on the homepage.',
                'order.*.integer' => 'The order number must be a whole number.',
                'order.*.min'     => 'The order number must be at least 1.',
                'order.*.max'     => 'The order number may not be greater than 999.',
            ]
        );

        if ($validator->fails()) {
            return redirect()->route('admin.homepage-properties.index')->withErrors($validator)->withInput();
        }

        DB::transaction(function () use ($eligibleIds, $show, $order) {
            // Anything not ticked (including rented / unapproved ones that were ticked earlier) goes off.
            Property::where('show_on_home', true)->whereNotIn('id', $show ?: [0])
                ->update(['show_on_home' => false]);

            foreach ($eligibleIds as $id) {
                $value = $order[$id] ?? null;
                Property::whereKey($id)->update([
                    'show_on_home'       => in_array($id, $show, true),
                    'home_display_order' => ($value === null || $value === '') ? null : (int) $value,
                ]);
            }
        });

        return redirect()->route('admin.homepage-properties.index')
            ->with('success', 'Homepage properties saved. ' . count($show) . ' of ' . self::MAX . ' shown.');
    }

    /** One property from the admin/properties list: show/hide it on the homepage and set its order (AJAX). */
    public function toggle(Request $request, Property $property)
    {
        $data = $request->validate([
            'show_on_home' => 'required|boolean',
            'order'        => 'nullable|integer|min:1|max:999',
        ], [
            'order.integer' => 'The order number must be a whole number.',
            'order.min'     => 'The order number must be at least 1.',
            'order.max'     => 'The order number may not be greater than 999.',
        ]);
        $show = (bool) $data['show_on_home'];

        if ($show) {
            if (!self::eligible()->whereKey($property->id)->exists()) {
                return response()->json(['success' => false,
                    'message' => 'Only approved properties that are not rented out can be shown on the homepage.'], 422);
            }
            if (!$property->show_on_home && self::eligible()->where('show_on_home', true)->count() >= self::MAX) {
                return response()->json(['success' => false,
                    'message' => 'You can show at most ' . self::MAX . ' properties on the homepage. Remove one first.'], 422);
            }
        }

        $property->forceFill([
            'show_on_home'       => $show,
            'home_display_order' => $data['order'] ?? null,
        ])->save();

        $count = self::eligible()->where('show_on_home', true)->count();

        return response()->json([
            'success'    => true,
            'message'    => $show ? 'Shown on the homepage.' : 'Removed from the homepage.',
            'shownCount' => $count,
            'max'        => self::MAX,
        ]);
    }
}
