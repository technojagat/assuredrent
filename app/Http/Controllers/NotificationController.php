<?php

namespace App\Http\Controllers;

use App\Models\NotificationDismissal;
use App\Services\NotificationFeed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// add/update by tanmay das 29-08-26: feeds the notification chat box for every role -- the feed
// itself is role-aware (NotificationFeed::for), so one controller serves admin/landlord/tenant.
class NotificationController extends Controller
{
    /** Poll target -- the box refreshes itself from this without a page reload. */
    public function index()
    {
        $items = NotificationFeed::for(Auth::user());

        return response()->json([
            'count' => count($items),
            'items' => $items,
        ]);
    }

    /** Dismiss one notification for the signed-in user only. */
    public function dismiss(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:191'],
        ]);

        // firstOrCreate, not create: the unique index would otherwise 500 on a double-click
        // or a retry from a second tab.
        NotificationDismissal::firstOrCreate([
            'user_id'          => Auth::id(),
            'notification_key' => $data['key'],
        ]);

        // add/update by tanmay das 01-09-26: the feed memoizes per request, so it has to be
        // cleared here -- otherwise the list returned below would still contain the row that
        // was just dismissed.
        NotificationFeed::forget(Auth::user());

        $items = NotificationFeed::for(Auth::user());

        return response()->json([
            'success' => true,
            'count'   => count($items),
            'items'   => $items,
        ]);
    }
}
