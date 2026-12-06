{{--
    add/update by tanmay das 29-08-26: bottom-right chat-box style notification panel (admin / landlord / tenant).

    Required props:
      $items      - array from NotificationFeed::for()
      $pollUrl    - JSON endpoint returning {count, items}
      $dismissUrl - POST endpoint taking {key}

    Optional prop:
      $rowUrl     - add/update by tanmay das 01-09-26: when set, EVERY row links here instead of
                    to its own item. Used for admins, who land on the full notifications page and
                    open the item from there. Left unset for landlord/tenant, whose rows keep
                    linking straight to the item.

    Notifications are derived server-side from domain state, so one disappears on its own
    once the underlying item is handled; the per-row x posts a dismissal instead. The box
    shows itself on every page load while the list is non-empty and hides when it empties,
    which is what makes it reappear at each login until there is nothing left.

    add/update by tanmay das 29-08-26: closing the panel with the header x now STICKS -- the
    closed state is remembered per user in localStorage, so it stays closed across page loads
    and logins instead of popping open again on every page. It reopens only when a genuinely
    new notification arrives (the one thing a notification panel must still do), and while
    closed a small bell launcher keeps the list reachable and shows the pending count --
    without it, closing the panel would hide the notifications with no way back.
--}}
<div id="notifChatBox" class="notif-chatbox"
     data-poll-url="{{ $pollUrl }}"
     data-dismiss-url="{{ $dismissUrl }}"
     data-storage-key="notif_box_closed_{{ auth()->id() }}"
     data-row-url="{{ $rowUrl ?? '' }}"
     role="region" aria-label="Notifications" aria-live="polite">
    <div class="notif-chatbox__head">
        <div class="notif-chatbox__head-left">
            <i class="fas fa-bell mr-2"></i>
            <span>Notifications</span>
            <span class="notif-chatbox__count" id="notifChatBoxCount">{{ count($items) }}</span>
        </div>
        <div class="notif-chatbox__head-actions">
            <button type="button" class="notif-chatbox__btn" id="notifChatBoxToggle"
                    aria-label="Collapse notifications" title="Collapse">
                <i class="fas fa-chevron-down"></i>
            </button>
            <button type="button" class="notif-chatbox__btn" id="notifChatBoxHide"
                    aria-label="Hide notifications until next page load" title="Hide">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    </div>

    <div class="notif-chatbox__body" id="notifChatBoxBody">
        {{-- Rows are rendered by JS from the same shape the poll returns, so the server-rendered
             first paint and every later refresh can't drift apart. --}}
    </div>
</div>

{{-- Shown only while the panel is closed and there is still something to read. --}}
<button type="button" id="notifChatLauncher" class="notif-launcher" aria-label="Show notifications">
    <i class="fas fa-bell"></i>
    <span class="notif-launcher__count" id="notifChatLauncherCount">0</span>
</button>

<script>
(function () {
    var box = document.getElementById('notifChatBox');
    if (!box) return;

    var bodyEl    = document.getElementById('notifChatBoxBody');
    var countEl   = document.getElementById('notifChatBoxCount');
    var toggleBtn = document.getElementById('notifChatBoxToggle');
    var hideBtn   = document.getElementById('notifChatBoxHide');
    var launcher  = document.getElementById('notifChatLauncher');
    var launcherCount = document.getElementById('notifChatLauncherCount');
    var pollUrl    = box.getAttribute('data-poll-url');
    var dismissUrl = box.getAttribute('data-dismiss-url');
    var storageKey = box.getAttribute('data-storage-key');
    // Empty unless the caller overrode where rows go -- see the $rowUrl note above.
    var rowUrl     = box.getAttribute('data-row-url') || '';
    var csrf = document.querySelector('meta[name="csrf-token"]');
    var POLL_MS = 20000;

    var items   = @json($items);
    var seen    = {};      // keys already shown -- a key not in here is "new" and rings
    var firstPaint = true;

    // Closed-by-the-user state, remembered per user. localStorage can throw (private mode,
    // blocked site data), so every access is guarded and falls back to "not closed".
    function isClosed() {
        try { return localStorage.getItem(storageKey) === '1'; } catch (e) { return false; }
    }
    function setClosed(v) {
        try {
            if (v) { localStorage.setItem(storageKey, '1'); } else { localStorage.removeItem(storageKey); }
        } catch (e) {}
    }

    var hidden = isClosed();

    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    function syncLauncher() {
        // The launcher exists only to undo a manual close -- never show it otherwise.
        launcher.classList.toggle('is-visible', hidden && items.length > 0);
        launcherCount.textContent = items.length;
    }

    function render() {
        countEl.textContent = items.length;

        if (!items.length) {
            bodyEl.innerHTML = '';
            box.classList.remove('is-visible');
            syncLauncher();
            return;
        }

        bodyEl.innerHTML = items.map(function (n) {
            return '' +
              '<div class="notif-chatbox__item" data-key="' + esc(n.key) + '">' +
                '<div class="notif-chatbox__item-icon"><i class="fas ' + esc(n.icon) + '"></i></div>' +
                '<a class="notif-chatbox__item-main" href="' + esc(rowUrl || n.url) + '"' +
                  // add/update by tanmay das 05-11-26: opening a row marks it read (handled in the navbar script)
                  ((!rowUrl && window.__notifReadable && window.__notifReadable(n.key)) ? ' data-notif-read="' + esc(n.key) + '"' : '') + '>' +
                  '<div class="notif-chatbox__item-title">' + esc(n.title) + '</div>' +
                  '<div class="notif-chatbox__item-msg">' + esc(n.message) + '</div>' +
                  '<div class="notif-chatbox__item-time">' + esc(n.time) + '</div>' +
                '</a>' +
                '<button type="button" class="notif-chatbox__item-x" data-key="' + esc(n.key) + '"' +
                        ' aria-label="Dismiss this notification" title="Dismiss">&times;</button>' +
              '</div>';
        }).join('');

        if (!hidden) {
            box.classList.add('is-visible');
        }

        syncLauncher();
    }

    // Rings only for keys that weren't in the list a moment ago, so a poll that returns the
    // same items doesn't re-ring every 20 seconds.
    function ringIfNew() {
        var isNew = false;
        items.forEach(function (n) {
            if (!seen[n.key]) { isNew = true; }
        });
        var next = {};
        items.forEach(function (n) { next[n.key] = true; });
        seen = next;

        // A genuinely new notification reopens a panel the user had closed -- otherwise closing
        // it once would silence the feature for good.
        if (isNew && !firstPaint) {
            if (hidden) {
                hidden = false;
                setClosed(false);
            }
            if (typeof window.__playNotifSound === 'function') {
                window.__playNotifSound();
            }
        }
        firstPaint = false;
    }

    function apply(list) {
        items = Array.isArray(list) ? list : [];
        ringIfNew();
        render();
        // add/update by tanmay das 05-11-26: keep the navbar bell's count in step with every dismissal and poll
        if (window.__renderNotifBell) { window.__renderNotifBell(items); }
    }
    window.__notifChatApply = apply;

    bodyEl.addEventListener('click', function (e) {
        var btn = e.target.closest('.notif-chatbox__item-x');
        if (!btn) return;
        e.preventDefault();

        var key = btn.getAttribute('data-key');
        btn.disabled = true;

        fetch(dismissUrl, {
            method: 'POST',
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
                // Server is the authority on what's left -- it also drops anything that has
                // been resolved since this page loaded.
                apply(data.items);
            } else {
                btn.disabled = false;
            }
        })
        .catch(function () { btn.disabled = false; });
    });

    toggleBtn.addEventListener('click', function () {
        var collapsed = box.classList.toggle('is-collapsed');
        toggleBtn.innerHTML = collapsed
            ? '<i class="fas fa-chevron-up"></i>'
            : '<i class="fas fa-chevron-down"></i>';
        toggleBtn.setAttribute('title', collapsed ? 'Expand' : 'Collapse');
    });

    // x closes the panel and keeps it closed -- across page loads and logins. It is NOT a
    // dismissal: the notifications are still there, reachable from the bell launcher, and a
    // brand-new one reopens the panel. Dismissing individual rows is what empties it for good.
    hideBtn.addEventListener('click', function () {
        hidden = true;
        setClosed(true);
        box.classList.remove('is-visible');
        syncLauncher();
    });

    function openPanel() {
        hidden = false;
        setClosed(false);
        box.classList.add('is-visible');
        box.classList.remove('is-collapsed');
        toggleBtn.innerHTML = '<i class="fas fa-chevron-down"></i>';
        toggleBtn.setAttribute('title', 'Collapse');
        syncLauncher();
    }

    launcher.addEventListener('click', openPanel);

    // add/update by tanmay das 01-09-26: exposed so the navbar bell's "Show Notification Panel"
    // footer can re-open the panel. Landlord and tenant have no notifications page, so this is
    // their way back to the full list once the panel has been closed.
    window.__openNotifPanel = openPanel;

    function poll() {
        fetch(pollUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) { if (data) { apply(data.items); } })
            .catch(function () {});
    }

    ringIfNew();
    render();
    setInterval(poll, POLL_MS);
})();
</script>
