<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\NotificationFeed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * add/update by tanmay das 01-09-26: full-page notification list for the admin panel.
 *
 * The floating chat box is transient -- it can be closed, it caps at MAX_ITEMS and it is easy
 * to lose. This page is the durable view of the same feed, reachable from the navbar bell, so
 * closing the box never puts the queue out of reach.
 *
 * The feed itself is unchanged and still derived from domain state (App\Services\NotificationFeed),
 * so a row disappears here the moment the underlying item is handled. Dismissals go through the
 * existing role-agnostic notifications.dismiss endpoint rather than a second implementation.
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $items = NotificationFeed::allFor(Auth::user()); // add/update by tanmay das 05-11-26: older unread items stay on this page

        // add/update by tanmay das 01-09-26: filter by notification type. The feed has no type
        // column -- the key prefix ("prop:", "bgc:", "tkt:") is what identifies the source, and
        // it is already stable because dismissals are keyed by it.
        $type = (string) $request->query('type', '');
        $counts = [
            'all'  => count($items),
            'prop' => 0,
            'bgc'  => 0,
            'tkt'  => 0,
            'kyc'  => 0, // add/update by tanmay das 26-09-26
        ];
        foreach ($items as $i) {
            $prefix = strtok($i['key'], ':');
            if (isset($counts[$prefix])) {
                $counts[$prefix]++;
            }
        }

        if ($type !== '' && $type !== 'all' && isset($counts[$type])) {
            $items = array_values(array_filter(
                $items,
                fn ($i) => strtok($i['key'], ':') === $type
            ));
        } else {
            $type = 'all';
        }

        return view('admin.notifications.index', [
            'items'  => $items,
            'type'   => $type,
            'counts' => $counts,
        ]);
    }
}
