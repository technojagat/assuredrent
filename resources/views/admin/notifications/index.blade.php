{{--
    add/update by tanmay das 01-09-26: full-page notification list for the admin panel.

    Same feed as the floating chat box (App\Services\NotificationFeed) -- derived from domain
    state, so a row disappears here on its own once the underlying item is handled. Dismissing
    posts to the shared notifications.dismiss endpoint, the same one the chat box uses, so the
    two can never disagree about what is left.
--}}
@extends('layouts.admin')
@section('title','Notifications')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <h1 class="h4 mb-0">
            <i class="fas fa-bell mr-2"></i>Notifications
            <span class="badge badge-info ml-1" id="notifPageTotal">{{ $counts['all'] }}</span>
        </h1>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-light">
            <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
        </a>
    </div>

    <div class="card card-outline card-info">
        <div class="card-header p-0 border-bottom-0">
            {{-- Filter by source. The feed has no type column -- the notification key prefix is
                 what identifies the source, and it is already stable (dismissals key off it). --}}
            @php
                $tabs = [
                    'all'  => ['All', 'fa-inbox'],
                    'prop' => ['Properties', 'fa-home'],
                    'bgc'  => ['Background Checks', 'fa-user-shield'],
                    'tkt'  => ['Tickets', 'fa-ticket-alt'],
                    'kyc'  => ['KYC Reviews', 'fa-id-card'], // add/update by tanmay das 26-09-26
                ];
            @endphp
            <ul class="nav nav-tabs" role="tablist">
                @foreach($tabs as $key => $tab)
                    <li class="nav-item">
                        <a class="nav-link {{ $type === $key ? 'active' : '' }}"
                           href="{{ route('admin.notifications.index', $key === 'all' ? [] : ['type' => $key]) }}">
                            <i class="fas {{ $tab[1] }} mr-1"></i>{{ $tab[0] }}
                            <span class="badge badge-{{ $type === $key ? 'primary' : 'secondary' }} ml-1">{{ $counts[$key] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="card-body p-0">
            @if(empty($items))
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-check-circle fa-2x mb-2 d-block text-success"></i>
                    @if($type === 'all')
                        You are all caught up &mdash; there are no notifications right now.
                    @else
                        Nothing in this category right now.
                    @endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0" id="notifPageTable">
                        <thead>
                            <tr>
                                <th style="width:70px;">Sl. No.</th>
                                <th>Notification</th>
                                <th style="width:190px;">When</th>
                                <th style="width:180px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $index => $item)
                                <tr data-key="{{ $item['key'] }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <div class="d-flex align-items-start">
                                            <span class="notif-page__icon mr-2">
                                                <i class="fas {{ $item['icon'] }}"></i>
                                            </span>
                                            <span>
                                                <strong class="d-block">{{ $item['title'] }}</strong>
                                                <span class="text-muted small">{{ $item['message'] }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        {{ $item['time'] }}
                                        <span class="d-block text-muted small">
                                            {{ \Carbon\Carbon::parse($item['at'])->format('d M Y, g:i A') }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ $item['url'] }}" class="btn btn-sm btn-primary mb-1" data-notif-read="{{ $item['key'] }}"
                                           title="Open the item this notification is about">
                                            <i class="fas fa-external-link-alt mr-1"></i> Open
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-secondary mb-1 notif-page__dismiss"
                                                data-key="{{ $item['key'] }}"
                                                title="Dismiss this notification for your account">
                                            <i class="fas fa-times mr-1"></i> Dismiss
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card-footer text-muted small">
            Opening or dismissing a notification removes it for your account only, and it also clears itself once the
            item is handled. The bell and the floating list show the last 3 days; this page keeps older unread ones.
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* Matches the chat box's circular icon so the two views read as the same feed. */
    #notifPageTable .notif-page__icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        border-radius: 50%;
        background: #eef4fb;
        color: #1c79c7;
        font-size: 14px;
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var table = document.getElementById('notifPageTable');
    if (!table) return;

    var dismissUrl = @json(route('notifications.dismiss'));
    var csrf = document.querySelector('meta[name="csrf-token"]');
    var totalEl = document.getElementById('notifPageTotal');

    table.addEventListener('click', function (e) {
        var btn = e.target.closest('.notif-page__dismiss');
        if (!btn) return;

        var row = btn.closest('tr');
        btn.disabled = true;

        fetch(dismissUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf ? csrf.getAttribute('content') : ''
            },
            body: JSON.stringify({ key: btn.getAttribute('data-key') })
        })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
            if (!data || !data.success) { btn.disabled = false; return; }

            row.parentNode.removeChild(row);

            // Renumber Sl. No. so the column stays 1..n after a removal.
            var rows = table.tBodies[0].rows;
            for (var i = 0; i < rows.length; i++) { rows[i].cells[0].textContent = i + 1; }

            if (totalEl) { totalEl.textContent = rows.length; } // add/update by tanmay das 05-11-26: this page also lists older items
            if (window.__renderNotifBell) { window.__renderNotifBell(data.items); } // add/update by tanmay das 05-11-26

            // Last row gone -- reload so the empty state and the tab counts come from the
            // server rather than being hand-built here in two places.
            if (!rows.length) { window.location.reload(); }
        })
        .catch(function () { btn.disabled = false; });
    });
})();
</script>
@endpush
