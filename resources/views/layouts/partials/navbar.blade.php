<nav class="main-header navbar navbar-expand navbar-dark"
     style="background: var(--primary); box-shadow: 0 2px 6px rgba(0,0,0,0.1);">

    <!-- Left navbar links -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link text-white" data-widget="pushmenu" href="#" role="button">
                <i class="fas fa-bars"></i>
            </a>
        </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto align-items-center">

        {{-- add/update by tanmay das 01-09-26: notification bell + count. The floating chat box
             can be closed and stays closed, which left no way back to the queue from the navbar;
             this is that way back. Same feed as the box -- NotificationFeed memoizes per request,
             so rendering it here as well costs no extra queries.

             add/update by tanmay das 01-09-26: extended from admin-only to landlord and tenant.
             Two things stay role-specific, matching the decisions already made for the chat box:
               - a row links to the full page for admins, and to its own item for the other two;
               - the footer opens that page for admins, and re-opens the floating panel for the
                 other two, who have no such page. --}}
        @auth
        @php
            // add/update by tanmay das 19-10-26: system-role users use the admin panel too
            $navIsAdmin = \App\Support\AdminAccess::isPanelUser(auth()->user());
            $navShowBell = !$navIsAdmin || \App\Support\AdminAccess::can('admin.notifications.index');
            $navNotifications = \App\Services\NotificationFeed::for(auth()->user());
            $navNotificationCount = count($navNotifications);
            // Only a short preview here -- the whole list lives on the page (admin) or in the
            // floating panel (landlord/tenant).
            $navNotificationPreview = array_slice($navNotifications, 0, 5);
        @endphp
            {{-- mr-2: without it the count badge sits flush against whatever follows -- the
                 ticket badge for admins, the KYC status icon for landlord/tenant (measured at
                 exactly 0px apart), which reads as a collision. --}}
            @if($navShowBell)
            <li class="nav-item dropdown mr-2">
                <a class="nav-link text-white" id="navNotifBell" data-toggle="dropdown" href="#" role="button"
                   aria-haspopup="true" aria-expanded="false"
                   aria-label="{{ $navNotificationCount }} notifications" title="Notifications">
                    <i class="fas fa-bell"></i>
                    <span id="navNotifBadge" class="badge badge-{{ $navNotificationCount > 0 ? 'warning' : 'success' }} navbar-badge"
                          style="padding: 2px 4px;">{{ $navNotificationCount }}</span>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right" id="navNotifMenu" data-row-url="">
                    <span class="dropdown-item dropdown-header" id="navNotifHeader">{{ $navNotificationCount }} {{ \Illuminate\Support\Str::plural('Notification', $navNotificationCount) }}</span>
                    <div class="dropdown-divider"></div>

                    <div id="navNotifRows">
                    @forelse($navNotificationPreview as $navNotification)
                        <a href="{{ $navNotification['url'] }}"
                           class="dropdown-item"
                           @if(!str_starts_with($navNotification['key'], 'ivreq:')) data-notif-read="{{ $navNotification['key'] }}" @endif
                           title="{{ $navNotification['title'] }} — {{ $navNotification['message'] }}">
                            <i class="fas {{ $navNotification['icon'] }} mr-2"></i>
                            {{ \Illuminate\Support\Str::limit($navNotification['title'], 34) }}
                            <span class="float-right text-muted text-sm">{{ $navNotification['time'] }}</span>
                        </a>
                        <div class="dropdown-divider"></div>
                    @empty
                        <span class="dropdown-item text-muted">No notifications right now.</span>
                        <div class="dropdown-divider"></div>
                    @endforelse
                    </div>

                    @if($navIsAdmin)
                        <a href="{{ route('admin.notifications.index') }}" class="dropdown-item dropdown-footer">
                            <i class="fas fa-bell mr-1"></i> See All Notifications
                        </a>
                    @else
                        {{-- No notifications page for these roles, so the footer re-opens the
                             floating panel instead -- which is the thing that gets lost when it
                             is closed. Falls back to a plain reload if the panel isn't on the
                             page for some reason, so the link is never a dead end. --}}
                        <a href="#" class="dropdown-item dropdown-footer" id="navOpenNotifPanel">
                            <i class="fas fa-bell mr-1"></i> Show Notification Panel
                        </a>
                    @endif
                </div>
            </li>
            {{-- add/update by tanmay das 05-11-26: opening a notification marks it read, for every role. One kind stays until
                 it is done: a tenant's income verification request (ivreq:) has its own Close button on the dashboard, and
                 its dismissal hides that card.
                 The dismissal is awaited before leaving, so the next page can't render the old count. --}}
            <script>
            (function () {
                var menu = document.getElementById('navNotifMenu');
                var dismissUrl = @json(route('notifications.dismiss'));
                var csrf = document.querySelector('meta[name="csrf-token"]');

                function esc(s) {
                    return String(s === null || s === undefined ? '' : s)
                        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
                }

                window.__notifReadable = function (key) { return String(key).indexOf('ivreq:') !== 0; };

                // Called with the server's list after a dismissal and on every poll, so the bell always matches the panel.
                window.__renderNotifBell = function (items) {
                    if (!menu) { return; }
                    var n = items.length;
                    var badge = document.getElementById('navNotifBadge');
                    badge.textContent = n;
                    badge.className = 'badge badge-' + (n > 0 ? 'warning' : 'success') + ' navbar-badge';
                    document.getElementById('navNotifBell').setAttribute('aria-label', n + ' notifications');
                    document.getElementById('navNotifHeader').textContent = n + ' ' + (n === 1 ? 'Notification' : 'Notifications');
                    var rowUrl = menu.getAttribute('data-row-url') || '';
                    document.getElementById('navNotifRows').innerHTML = n ? items.slice(0, 5).map(function (i) {
                        var title = String(i.title || '');
                        var read = (!rowUrl && window.__notifReadable(i.key)) ? ' data-notif-read="' + esc(i.key) + '"' : '';
                        return '<a href="' + esc(rowUrl || i.url) + '" class="dropdown-item"' + read + ' title="' + esc(title + ' — ' + (i.message || '')) + '">' +
                            '<i class="fas ' + esc(i.icon) + ' mr-2"></i> ' + esc(title.length > 34 ? title.slice(0, 34) + '...' : title) +
                            ' <span class="float-right text-muted text-sm">' + esc(i.time) + '</span></a><div class="dropdown-divider"></div>';
                    }).join('') : '<span class="dropdown-item text-muted">No notifications right now.</span><div class="dropdown-divider"></div>';
                };

                function markRead(key) {
                    return fetch(dismissUrl, {
                        method: 'POST',
                        keepalive: true,
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrf ? csrf.getAttribute('content') : ''
                        },
                        body: JSON.stringify({ key: key })
                    })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) {
                        if (data && data.success) {
                            window.__renderNotifBell(data.items);
                            if (window.__notifChatApply) { window.__notifChatApply(data.items); }
                        }
                    })
                    .catch(function () {});
                }

                document.addEventListener('click', function (e) {
                    var a = e.target.closest ? e.target.closest('[data-notif-read]') : null;
                    if (!a) { return; }
                    var key = a.getAttribute('data-notif-read');
                    // Ctrl/Shift click opens a new tab and this page stays, so there is nothing to wait for
                    if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) { markRead(key); return; }
                    e.preventDefault();
                    var href = a.href, left = false;
                    function go() { if (!left) { left = true; window.location.href = href; } }
                    markRead(key).then(go);
                    setTimeout(go, 1500); // a slow server must not trap the click
                });
                document.addEventListener('auxclick', function (e) {
                    var a = e.target.closest ? e.target.closest('[data-notif-read]') : null;
                    if (a && e.button === 1) { markRead(a.getAttribute('data-notif-read')); }
                });
            })();
            </script>
            @endif
        @endauth

        @auth
        @if(\App\Support\AdminAccess::can('admin.tickets.index')) {{-- add/update by tanmay das 19-10-26 --}}
            <li class="nav-item dropdown">
                <a class="nav-link text-white" data-toggle="dropdown" href="#">
                    <i class="fas fa-ticket-alt"></i>
                    @php
                        $openTicketsCount = \App\Models\Ticket::where('status', 'open')->count();
                    @endphp
                    @if($openTicketsCount > 0)
                        <span class="badge badge-warning navbar-badge" style="padding: 2px 4px;">{{ $openTicketsCount }}</span>
                    @else
                         <span class="badge badge-success navbar-badge" style="padding: 2px 4px;">0</span>
                    @endif
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <span class="dropdown-item dropdown-header">
                        {{ $openTicketsCount }} Open Tickets
                    </span>
                    <div class="dropdown-divider"></div>
                    <a href="{{ route('admin.tickets.index', ['status' => 'open']) }}" class="dropdown-item">
                        <i class="fas fa-ticket-alt mr-2"></i> View Open Tickets
                    </a>
                </div>
            </li>
        @endif
        @endauth

        {{-- add/update by tanmay das 01-09-26: the bell's footer re-opens the floating panel for
             landlord/tenant. __openNotifPanel is defined by the chat box partial, which the layout
             includes AFTER this navbar -- so it is looked up at click time, not at bind time. --}}
        @auth
        @if(!\App\Support\AdminAccess::isPanelUser(auth()->user()))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var link = document.getElementById('navOpenNotifPanel');
                if (!link) return;
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (typeof window.__openNotifPanel === 'function') {
                        window.__openNotifPanel();
                    } else {
                        // Panel not on this page -- reload rather than leave a dead link.
                        window.location.reload();
                    }
                });
            });
        </script>
        @endif
        @endauth

        {{-- add/update by tanmay das 29-08-26: hoisted out of the admin-only block below --
             the landlord dashboard's notification box rings with the same helper. Definition
             only; nothing plays until something calls it. --}}
        @auth
            {{-- add/update by tanmay das 23-07-26 - shared chime for both toasts; generated via Web Audio API so no sound file asset is needed --}}
        <script>
            window.__playNotifSound = window.__playNotifSound || function () {
                try {
                    var AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;

                    if (!window.__notifAudioCtx) {
                        window.__notifAudioCtx = new AudioCtx();
                    }
                    var ctx = window.__notifAudioCtx;
                    if (ctx.state === 'suspended') {
                        ctx.resume().catch(function () {});
                    }

                    var now = ctx.currentTime;
                    function tone(freq, start, duration) {
                        var osc  = ctx.createOscillator();
                        var gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.value = freq;
                        gain.gain.setValueAtTime(0.0001, now + start);
                        gain.gain.exponentialRampToValueAtTime(0.15, now + start + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.0001, now + start + duration);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now + start);
                        osc.stop(now + start + duration + 0.02);
                    }

                    tone(880, 0, 0.12);
                    tone(1320, 0.12, 0.18);
                } catch (e) {}
            };

            // add/update by tanmay das 29-08-26: browsers start an AudioContext suspended until
            // the user has interacted with the page, so a chime fired straight after load is
            // silently dropped. Resume it once, on the first gesture, and every later ring works.
            (function () {
                if (window.__notifAudioUnlockBound) return;
                window.__notifAudioUnlockBound = true;

                function unlock() {
                    try {
                        var AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (!AudioCtx) return;
                        if (!window.__notifAudioCtx) { window.__notifAudioCtx = new AudioCtx(); }
                        if (window.__notifAudioCtx.state === 'suspended') {
                            window.__notifAudioCtx.resume().catch(function () {});
                        }
                    } catch (e) {}
                    document.removeEventListener('click', unlock);
                    document.removeEventListener('keydown', unlock);
                }

                document.addEventListener('click', unlock);
                document.addEventListener('keydown', unlock);
            })();
        </script>
        @endauth

        {{-- add/update by tanmay das 29-08-26: the three floating "new-property-toast" popups
             that lived here (New Property / Background Check Pending / New Landlord Ticket) were
             replaced by the notification chat box, which shows the same admin queues as a
             scrollable dismissible list instead of three stacked one-line popups. The box itself
             is included from layouts/admin.blade.php, NOT here: a fixed-position element inside
             the header is captured by the header's own transform and anchors to it instead of
             the viewport, which pinned it to the top of the page. --}}
        
        @auth
        <li class="nav-item dropdown user-dropdown">
            {{-- add/update by tanmay das 30-11-26: unified KYC/approval icon for both tenant and landlord, with or without an uploaded avatar --}}
            @php
                $showIcon = false;
                $showWarning = false;
                $kycStartRoute = '#';

                if (Auth::user()->role === 'tenant') {
                    $profile = auth()->user()->tenantProfile;
                    $isProfileApproved = ($profile->status ?? 'Draft') === 'Approved';
                    $kycStartRoute = route('tenant.kyc.start');
                    if ($isProfileApproved) {
                        $showIcon = true;
                        $showWarning = !Auth::user()->hasApprovedKyc();
                    }
                } elseif (Auth::user()->role === 'landlord') {
                    $llProfile = auth()->user()->landlordProfile;
                    $isProfileApproved = ($llProfile->status ?? 'Incomplete') === 'Approved';
                    $kycStartRoute = route('landlord.kyc.start');
                    if ($isProfileApproved) {
                        $showIcon = true;
                        $showWarning = !Auth::user()->hasApprovedKyc();
                    }
                } else {
                    $showIcon = true;
                    $showWarning = false;
                }
            @endphp

            @if($showIcon)
                {{-- add/update by tanmay das 24-10-26: the badge overlaps the left edge of the profile toggle; the green
                     check is decoration only, so let clicks pass through to the toggle (the KYC warning is a link
                     and stays clickable) --}}
                <sup style="position: absolute; top: 13px; left: -5px; z-index: 1;{{ $showWarning ? '' : ' pointer-events: none;' }}">
                    @if($showWarning)
                        <a style="font-size: 16px!important;" href="{{ $kycStartRoute }}">
                            <i class="fas fa-exclamation-triangle text-warning" title="KYC Not Verified"></i>
                        </a>
                    @else
                        <i class="fas fa-check-circle" style="color: #71ff67 !important; font-size: 18px;"></i>
                    @endif
                </sup>
            @endif

            @if(Auth::user()->avatar_url)
                <a class="nav-link dropdown-toggle text-white font-weight-bold" href="#" data-toggle="dropdown" style="z-index: 0;">
                    <img src="{{ Auth::user()->avatar_url }}" width="20" height="20" class="img-circle" alt="{{ Auth::user()->display_name }}">
                    <span class="nav-user-name" style="text-transform: capitalize;" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}
                        @if(Auth::user()->landlord_id !== null)
                            (Landlord)
                        @elseif(Auth::user()->tenant_id !== null)
                            (Tenant) 
                        @else
                            {{-- add/update by tanmay das 19-10-26: system users show their role's name --}}
                            ({{ Auth::user()->role === 'admin' ? 'Admin' : (\App\Models\Role::where('name', Auth::user()->role)->value('display_name') ?? ucfirst(Auth::user()->role)) }})
                        @endif
                    </span>
                </a>
            @else
                <a class="nav-link dropdown-toggle text-white font-weight-bold" href="#" data-toggle="dropdown" style="z-index: 0;">
                    <i class="fas fa-user-circle"></i>
                    <span class="nav-user-name" style="text-transform: capitalize;" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}
                        @if(Auth::user()->landlord_id !== null)
                            (Landlord)
                        @elseif(Auth::user()->tenant_id !== null)
                            (Tenant) 
                        @else
                            {{-- add/update by tanmay das 19-10-26: system users show their role's name --}}
                            ({{ Auth::user()->role === 'admin' ? 'Admin' : (\App\Models\Role::where('name', Auth::user()->role)->value('display_name') ?? ucfirst(Auth::user()->role)) }})
                        @endif
                    </span>
                </a>
            @endif

            <div class="dropdown-menu dropdown-menu-right shadow custom-dropdown">
                {{-- add/update by tanmay das 05-11-26: My Rating, moved here from the landlord and tenant dashboards --}}
                {{-- add/update by tanmay das 06-11-26: removed from the dropdown on request (landlord and tenant); the landlord
                     dashboard has its own My Rating card. Remove "false &&" to bring it back. --}}
                @if(false && in_array(Auth::user()->role, ['landlord', 'tenant'], true))
                    @php
                        $navRatingRole = Auth::user()->role;
                        $navRating = \Illuminate\Support\Facades\DB::table($navRatingRole . '_ratings')->where($navRatingRole . '_id', Auth::id())->selectRaw('AVG(rating) as avg_rating, COUNT(*) as cnt')->first();
                        $navRatingAvg = ($navRating && $navRating->avg_rating) ? round($navRating->avg_rating, 1) : null;
                    @endphp
                    @if($navRatingAvg)
                    <a class="dropdown-item nav-rating-item" href="{{ route($navRatingRole . '.ratings.index') }}" aria-label="My Rating: {{ $navRatingAvg }} out of 5, view all ratings">
                    @else
                    <div class="dropdown-item-text nav-rating-item">
                    @endif
                        <div class="nav-rating-title"><i class="fas fa-star mr-2" style="color:#d69e00"></i>My Rating</div>
                        @if($navRatingAvg)
                        <div class="nav-rating-value" aria-hidden="true">
                            @for($i = 1; $i <= 5; $i++)
                                @if($i <= floor($navRatingAvg))
                                <i class="fas fa-star" style="color:#FCD34D"></i>
                                @elseif($i - $navRatingAvg < 1)
                                <i class="fas fa-star-half-alt" style="color:#FCD34D"></i>
                                @else
                                <i class="far fa-star" style="color:#FCD34D"></i>
                                @endif
                            @endfor
                            <strong class="ml-1">{{ $navRatingAvg }}</strong>
                            <small class="text-muted">({{ $navRating->cnt }} {{ \Illuminate\Support\Str::plural('rating', $navRating->cnt) }})</small>
                        </div>
                        @else
                        <small class="text-muted d-block mt-1">No ratings yet.</small>
                        @endif
                    @if($navRatingAvg)
                    </a>
                    @else
                    </div>
                    @endif
                    <div class="dropdown-divider"></div>
                @endif
                <a class="dropdown-item" href="{{ route('profile.edit') }}">
                    <i class="fas fa-user-edit mr-2 text-primary"></i> Edit Profile
                </a>
                <div class="dropdown-divider"></div>

                @php
                    $logoutRoute = \App\Support\AdminAccess::isPanelUser(Auth::user())
                        ? route('admin.logout')
                        : route('logout');
                @endphp

                <form method="POST" action="{{ $logoutRoute }}">
                    @csrf
                    <button type="submit" class="dropdown-item text-danger">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </button>
                </form>
            </div>
        </li>
        @endauth
    </ul>
</nav>