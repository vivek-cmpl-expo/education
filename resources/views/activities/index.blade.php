@extends('layouts.app')

@section('title', 'Activity Log')
@section('page-title', 'Activity Log')

@section('topbar-right')
    <span id="ws-badge" class="badge rounded-pill bg-warning-subtle text-warning-emphasis" style="font-size:.72rem">
        <i class="bi bi-circle-fill me-1" style="font-size:.45rem"></i>Connecting
    </span>
@endsection

@push('styles')
<style>
    .card { border: none; border-radius: .75rem; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
    thead th {
        background: #f8fafc; font-size: .72rem; text-transform: uppercase;
        letter-spacing: .05em; color: #64748b; border-bottom: 2px solid #e2e8f0; white-space: nowrap;
    }
    tbody tr { transition: background .15s; }
    tbody tr:hover { background: #f8fafc; }

    .event-badge { font-size: .7rem; font-weight: 700; padding: .25rem .55rem; border-radius: .375rem; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }
    .event-created { background: #dcfce7; color: #15803d; }
    .event-updated { background: #fef9c3; color: #a16207; }
    .event-deleted { background: #fee2e2; color: #b91c1c; }

    .diff-table { font-size: .75rem; border-collapse: collapse; }
    .diff-table td { padding: .1rem .35rem; vertical-align: top; }
    .diff-field { color: #64748b; font-weight: 600; white-space: nowrap; }
    .diff-old { color: #b91c1c; text-decoration: line-through; }
    .diff-new { color: #15803d; font-weight: 600; }
    .diff-arrow { color: #cbd5e1; }

    .time-cell { white-space: nowrap; }
    .time-cell small { display: block; color: #94a3b8; font-size: .7rem; }
    .properties-col { max-width: 320px; }
    .action-col { width: 110px; text-align: center; white-space: nowrap; }

    /* New-row flash */
    @keyframes slide-in { from { opacity:0; transform:translateY(-8px); background:#dbeafe; } to { opacity:1; transform:translateY(0); background:white; } }
    .row-new { animation: slide-in .6s ease forwards; }

    #table-spinner { display:none; }
    #table-spinner.show { display:flex; }
    .empty-state { padding: 3rem; text-align: center; color: #94a3b8; }
    .empty-state i { font-size: 2.5rem; display: block; margin-bottom: .5rem; }
</style>
@endpush

@section('content')

{{-- Flash messages (for restore/revert redirects) --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 mb-3 shadow-sm">
        <i class="bi bi-check-circle-fill"></i>
        <span>{{ session('success') }}</span>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible d-flex align-items-center gap-2 mb-3 shadow-sm">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span>{{ session('error') }}</span>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
@endif

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h5 class="mb-0 fw-bold">Activity Log</h5>
        <small class="text-muted" id="total-label">Loading…</small>
    </div>
</div>

{{-- Stats --}}
<div class="row g-3 mb-3" id="stats-row">
    @foreach([['created','success','plus-circle-fill'],['updated','warning','pencil-fill'],['deleted','danger','trash3-fill']] as [$ev,$color,$icon])
    <div class="col-md-4">
        <div class="card">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $color }}-subtle"
                     style="width:42px;height:42px;flex-shrink:0">
                    <i class="bi bi-{{ $icon }} text-{{ $color }}"></i>
                </div>
                <div>
                    <div class="fw-bold fs-5" id="stat-{{ $ev }}">—</div>
                    <div class="text-muted small text-capitalize">{{ $ev }}</div>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="f-search" class="form-control" placeholder="Search by employee name…">
                </div>
            </div>
            <div class="col-md-3">
                <select id="f-event" class="form-select form-select-sm">
                    <option value="">All Events</option>
                    <option value="created">Created</option>
                    <option value="updated">Updated</option>
                    <option value="deleted">Deleted</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-secondary btn-sm w-100" onclick="resetFilters()">
                    <i class="bi bi-x-lg me-1"></i>Clear
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Table --}}
<div class="card">
    <div class="card-body p-0">
        {{-- Loading spinner --}}
        <div id="table-spinner" class="justify-content-center align-items-center py-4 gap-2">
            <div class="spinner-border spinner-border-sm text-primary"></div>
            <span class="text-muted small">Loading…</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width:100px">Event</th>
                        <th>Employee</th>
                        <th class="properties-col">Changes</th>
                        <th style="width:150px">Time</th>
                        <th class="action-col">Action</th>
                    </tr>
                </thead>
                <tbody id="tbody">
                    <tr><td colspan="5" class="text-center text-muted py-4">Loading…</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div class="card-footer bg-white border-top d-flex align-items-center justify-content-between py-2 px-3">
        <small class="text-muted" id="page-info">—</small>
        <nav><ul class="pagination pagination-sm mb-0" id="pagination"></ul></nav>
    </div>
</div>

{{-- Confirm Modal (restore / revert) --}}
<div class="modal fade" id="confirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" id="confirm-title"></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-2" id="confirm-desc"></p>
                <div class="bg-light rounded p-3 mb-3 font-monospace small" id="confirm-preview"></div>
                <div id="confirm-diff-wrap" style="display:none">
                    <p class="text-muted small mb-1 fw-semibold">Changes to be reverted:</p>
                    <div class="bg-light rounded p-3 font-monospace small" id="confirm-diff"></div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <form id="confirm-form" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm" id="confirm-btn">Confirm</button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Toast --}}
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:1100">
    <div id="toast" class="toast align-items-center border-0 text-white" role="alert">
        <div class="d-flex">
            <div class="toast-body small fw-semibold" id="toast-body"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script type="module">
const CSRF      = document.querySelector('meta[name="csrf-token"]').content;
const bsToast   = new bootstrap.Toast(document.getElementById('toast'), { delay: 3500 });
const bsConfirm = new bootstrap.Modal(document.getElementById('confirmModal'));

// ── State ─────────────────────────────────────────────────────────────────
let state = { search: '', event: '', page: 1 };
let meta  = {};
let stats = { created: 0, updated: 0, deleted: 0 };
let searchTimer;

// ── Helpers ───────────────────────────────────────────────────────────────
const esc   = s => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
const field = f => f.replace(/_/g,' ');

function toast(msg, bg = 'success') {
    const el = document.getElementById('toast');
    el.className = `toast align-items-center border-0 text-white bg-${bg}`;
    document.getElementById('toast-body').textContent = msg;
    bsToast.show();
}

// ── Build one table row from an activity object ───────────────────────────
function buildRow(a, isNew = false) {
    const attrs   = a.properties?.attributes ?? {};
    const old     = a.properties?.old ?? {};
    const name    = attrs.name ?? old.name ?? '—';
    const ev      = a.event;
    const timeAgo = formatTimeAgo(a.created_at);
    const timeFmt = formatDateTime(a.created_at);

    let changeHtml = '';
    if (ev === 'created') {
        changeHtml = `<table class="diff-table">${
            Object.entries(attrs).map(([k,v]) =>
                `<tr><td class="diff-field">${esc(field(k))}</td><td class="diff-new">${esc(v)}</td></tr>`
            ).join('')
        }</table>`;
    } else if (ev === 'updated') {
        // Only show fields that actually changed (old !== new)
        const changedRows = Object.entries(attrs)
            .filter(([k, v]) => String(old[k] ?? '') !== String(v))
            .map(([k, v]) => `<tr>
                    <td class="diff-field">${esc(field(k))}</td>
                    <td class="diff-old">${esc(old[k] ?? '')}</td>
                    <td class="diff-arrow px-1">→</td>
                    <td class="diff-new">${esc(v)}</td>
                </tr>`).join('');
        changeHtml = changedRows
            ? `<table class="diff-table">${changedRows}</table>`
            : `<span class="text-muted small">No visible changes</span>`;
    } else {
        changeHtml = `<span class="text-muted small"><i class="bi bi-info-circle me-1"></i>Employee record removed</span>`;
    }

    const eventIcon = { created:'plus-lg', updated:'pencil', deleted:'trash3' }[ev] ?? 'activity';

    let actionHtml = '<span class="text-muted small">—</span>';
    if (ev === 'deleted') {
        const attrsJson = esc(JSON.stringify(attrs));
        actionHtml = `<button class="btn btn-success btn-sm"
            onclick="confirmAction('restore',${a.id},'${esc(name)}',${JSON.stringify(attrs)},null)">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Restore
        </button>`;
    } else if (ev === 'updated' && Object.keys(old).length) {
        actionHtml = `<button class="btn btn-warning btn-sm"
            onclick="confirmAction('revert',${a.id},'${esc(name)}',${JSON.stringify(old)},${JSON.stringify(attrs)})">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Revert
        </button>`;
    }

    return `<tr id="act-${a.id}" class="${isNew ? 'row-new' : ''}">
        <td><span class="event-badge event-${ev}"><i class="bi bi-${eventIcon} me-1"></i>${ev}</span></td>
        <td>
            <span class="fw-semibold">${esc(name)}</span>
            ${ev === 'created' && attrs.role ? `<br><span class="badge text-bg-light border rounded-pill" style="font-size:.7rem">${esc(attrs.role)}</span>` : ''}
        </td>
        <td class="properties-col">${changeHtml}</td>
        <td class="time-cell">
            <span title="${esc(timeFmt)}">${esc(timeAgo)}</span>
            <small>${esc(timeFmt)}</small>
        </td>
        <td class="action-col">${actionHtml}</td>
    </tr>`;
}

// ── Date helpers ──────────────────────────────────────────────────────────
function formatTimeAgo(iso) {
    const diff = Math.floor((Date.now() - new Date(iso)) / 1000);
    if (diff < 60)    return `${diff}s ago`;
    if (diff < 3600)  return `${Math.floor(diff/60)}m ago`;
    if (diff < 86400) return `${Math.floor(diff/3600)}h ago`;
    return `${Math.floor(diff/86400)}d ago`;
}
function formatDateTime(iso) {
    return new Date(iso).toLocaleString('en-US', { month:'short', day:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit' });
}

// ── Load a page from the API ──────────────────────────────────────────────
async function loadPage(page = 1) {
    state.page = page;
    document.getElementById('table-spinner').classList.add('show');

    const params = new URLSearchParams({ search: state.search, event: state.event, page });

    try {
        const res  = await fetch(`/api/activities?${params}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF }
        });
        const json = await res.json();

        meta = { total: json.total, currentPage: json.current_page, lastPage: json.last_page, from: json.from ?? 0, to: json.to ?? 0 };

        renderTable(json.data);
        renderPagination();
        document.getElementById('total-label').textContent = `${json.total} total records`;
    } catch {
        toast('Failed to load activities.', 'danger');
    } finally {
        document.getElementById('table-spinner').classList.remove('show');
    }
}

// ── Fetch and update stat counts ──────────────────────────────────────────
async function loadStats() {
    try {
        const [c, u, d] = await Promise.all([
            fetch('/api/activities?event=created&per_page=1', { headers:{'X-CSRF-TOKEN':CSRF} }).then(r=>r.json()),
            fetch('/api/activities?event=updated&per_page=1', { headers:{'X-CSRF-TOKEN':CSRF} }).then(r=>r.json()),
            fetch('/api/activities?event=deleted&per_page=1', { headers:{'X-CSRF-TOKEN':CSRF} }).then(r=>r.json()),
        ]);
        document.getElementById('stat-created').textContent = c.total ?? 0;
        document.getElementById('stat-updated').textContent = u.total ?? 0;
        document.getElementById('stat-deleted').textContent = d.total ?? 0;
    } catch {}
}

// ── Render table body ─────────────────────────────────────────────────────
function renderTable(data) {
    const tbody = document.getElementById('tbody');
    if (!data.length) {
        tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state">
            <i class="bi bi-clipboard-x"></i>No activity records found.</div></td></tr>`;
        return;
    }
    tbody.innerHTML = data.map(a => buildRow(a)).join('');
}

// ── Render pagination ─────────────────────────────────────────────────────
function renderPagination() {
    document.getElementById('page-info').textContent = meta.total
        ? `Showing ${meta.from}–${meta.to} of ${meta.total}`
        : 'No results';

    const ul = document.getElementById('pagination');
    if (meta.lastPage <= 1) { ul.innerHTML = ''; return; }

    let html = `<li class="page-item ${meta.currentPage===1?'disabled':''}">
        <a class="page-link" href="#" onclick="loadPage(${meta.currentPage-1});return false;">&laquo;</a></li>`;

    const start = Math.max(1, meta.currentPage-2);
    const end   = Math.min(meta.lastPage, meta.currentPage+2);
    if (start > 1) html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
    for (let p = start; p <= end; p++)
        html += `<li class="page-item ${p===meta.currentPage?'active':''}">
            <a class="page-link" href="#" onclick="loadPage(${p});return false;">${p}</a></li>`;
    if (end < meta.lastPage) html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;

    html += `<li class="page-item ${meta.currentPage===meta.lastPage?'disabled':''}">
        <a class="page-link" href="#" onclick="loadPage(${meta.currentPage+1});return false;">&raquo;</a></li>`;
    ul.innerHTML = html;
}

// ── Confirm modal (restore / revert) ──────────────────────────────────────
window.confirmAction = function(type, activityId, name, values, currentValues) {
    const isRestore = type === 'restore';
    const FIELDS    = { name:'Name', role:'Role', contact_number:'Contact', address:'Address' };

    document.getElementById('confirm-title').textContent =
        isRestore ? `Restore "${name}"` : `Revert "${name}" to previous values`;
    document.getElementById('confirm-desc').textContent = isRestore
        ? 'Recreate the deleted employee with these details:'
        : 'These values will replace the current ones:';

    let preview = '';
    for (const [k, label] of Object.entries(FIELDS))
        if (values[k] !== undefined)
            preview += `<div><span style="color:#64748b;min-width:90px;display:inline-block">${label}:</span> ${esc(values[k])}</div>`;
    document.getElementById('confirm-preview').innerHTML = preview;

    const diffWrap = document.getElementById('confirm-diff-wrap');
    if (!isRestore && currentValues) {
        let diff = '';
        for (const [k, label] of Object.entries(FIELDS))
            if (values[k] !== undefined)
                diff += `<div><span style="color:#64748b;min-width:90px;display:inline-block">${label}:</span>
                    <span style="color:#b91c1c;text-decoration:line-through">${esc(currentValues[k]??'')}</span>
                    <span style="color:#94a3b8;padding:0 .3rem">→</span>
                    <span style="color:#15803d;font-weight:600">${esc(values[k])}</span></div>`;
        document.getElementById('confirm-diff').innerHTML = diff;
        diffWrap.style.display = '';
    } else {
        diffWrap.style.display = 'none';
    }

    document.getElementById('confirm-form').action = `/activities/${activityId}/${type}`;
    const btn = document.getElementById('confirm-btn');
    btn.textContent = isRestore ? 'Yes, Restore' : 'Yes, Revert';
    btn.className   = `btn btn-sm ${isRestore ? 'btn-success' : 'btn-warning'}`;
    bsConfirm.show();
};

// ── Filter listeners ──────────────────────────────────────────────────────
document.getElementById('f-search').addEventListener('input', e => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { state.search = e.target.value.trim(); loadPage(1); }, 400);
});
document.getElementById('f-event').addEventListener('change', e => {
    state.event = e.target.value;
    loadPage(1);
});

window.resetFilters = function() {
    state = { search: '', event: '', page: 1 };
    document.getElementById('f-search').value = '';
    document.getElementById('f-event').value  = '';
    loadPage(1);
};

// ── WebSocket — live activity feed ────────────────────────────────────────
window.Echo.channel('activities')
    .listen('.activity.logged', ({ event, properties, created_at, id }) => {
        // Update stat counters
        const statEl = document.getElementById(`stat-${event}`);
        if (statEl) statEl.textContent = parseInt(statEl.textContent || 0) + 1;

        // If on page 1 and no active filters: prepend new row to top
        if (state.page === 1 && !state.search && !state.event) {
            const tbody = document.getElementById('tbody');

            // Remove empty-state row if present
            const emptyRow = tbody.querySelector('td[colspan]')?.closest('tr');
            if (emptyRow) emptyRow.remove();

            // Build and prepend the new row
            const activity = { id, event, properties, created_at };
            tbody.insertAdjacentHTML('afterbegin', buildRow(activity, true));

            // Update totals
            meta.total = (meta.total ?? 0) + 1;
            document.getElementById('total-label').textContent = `${meta.total} total records`;

            toast(`New activity: Employee ${event}`);
        } else {
            // On deeper pages or with filters: just refresh
            loadPage(state.page);
            toast(`New activity: Employee ${event}`);
        }
    })
    .subscribed(() => {
        const b = document.getElementById('ws-badge');
        b.className = 'badge rounded-pill bg-success-subtle text-success-emphasis';
        b.innerHTML = '<i class="bi bi-circle-fill me-1" style="font-size:.45rem"></i>Live';
    });

window.Echo.connector.pusher.connection.bind('state_change', ({ current }) => {
    const b = document.getElementById('ws-badge');
    const m = {
        connected:    ['bg-success-subtle text-success-emphasis', 'Live'],
        connecting:   ['bg-warning-subtle text-warning-emphasis', 'Connecting'],
        reconnecting: ['bg-warning-subtle text-warning-emphasis', 'Reconnecting…'],
    };
    const [cls, label] = m[current] ?? ['bg-danger-subtle text-danger-emphasis', 'Disconnected'];
    b.className = `badge rounded-pill ${cls}`;
    b.innerHTML = `<i class="bi bi-circle-fill me-1" style="font-size:.45rem"></i>${label}`;
});

// ── Init ──────────────────────────────────────────────────────────────────
loadPage(1);
loadStats();

// Refresh time-ago labels every minute
setInterval(() => {
    document.querySelectorAll('#tbody tr[id^="act-"]').forEach(row => {
        const timeCell = row.querySelector('.time-cell span');
        if (timeCell) {
            const iso = timeCell.title.replace(/(\w+ \d+, \d+ .*)/, '');
            // Re-render would be complex; just reload if on page 1
        }
    });
}, 60_000);
</script>
@endpush
