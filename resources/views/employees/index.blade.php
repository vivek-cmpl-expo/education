@extends('layouts.app')

@section('title', 'Employees')
@section('page-title', 'Employees')

@section('topbar-right')
    <span id="ws-badge" class="badge rounded-pill bg-warning-subtle text-warning-emphasis" style="font-size:.72rem">
        <i class="bi bi-circle-fill me-1" style="font-size:.45rem"></i>Connecting
    </span>
@endsection

@push('styles')
<style>
    .card  { border: none; border-radius: .75rem; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
    thead th {
        background: #f8fafc;
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #64748b;
        border-bottom: 2px solid #e2e8f0;
    }
    tbody tr { transition: background .15s; }
    tbody tr:hover { background: #f8fafc; }

    @keyframes flash-green  { 0%,100%{background:white} 50%{background:#d1fae5} }
    @keyframes flash-yellow { 0%,100%{background:white} 50%{background:#fef9c3} }
    @keyframes flash-red    { 0%,100%{background:white} 50%{background:#fee2e2} }
    .flash-created { animation: flash-green  .8s ease; }
    .flash-updated { animation: flash-yellow .8s ease; }
    .flash-deleted { animation: flash-red    .5s ease; }
    #table-spinner { display:none; }
    #table-spinner.show { display:block; }
</style>
@endpush

@section('content')

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h5 class="mb-0 fw-bold">Employee List</h5>
        <small class="text-muted" id="total-label"></small>
    </div>
    <button class="btn btn-primary btn-sm" onclick="openModal()">
        <i class="bi bi-plus-lg me-1"></i>Add Employee
    </button>
</div>

{{-- Filters --}}
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="f-search" class="form-control"
                           placeholder="Search name, role, contact, address…">
                </div>
            </div>
            <div class="col-md-3">
                <select id="f-role" class="form-select form-select-sm">
                    <option value="">All Roles</option>
                    @foreach(['Manager','Developer','Designer','HR','Accountant','Sales','Support'] as $role)
                        <option value="{{ $role }}">{{ $role }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select id="f-per-page" class="form-select form-select-sm">
                    <option value="10">10 / page</option>
                    <option value="25">25 / page</option>
                    <option value="50">50 / page</option>
                    <option value="100">100 / page</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-secondary btn-sm w-100" onclick="resetFilters()">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Table --}}
<div class="card">
    <div class="card-body p-0">
        <div id="table-spinner" class="text-center py-4">
            <div class="spinner-border spinner-border-sm text-primary me-2"></div>
            <span class="text-muted small">Loading…</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:55px">#</th>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Contact</th>
                        <th>Address</th>
                        <th style="width:130px;text-align:center">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbody"></tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white border-top d-flex align-items-center justify-content-between py-2 px-3">
        <small class="text-muted" id="page-info">—</small>
        <nav><ul class="pagination pagination-sm mb-0" id="pagination"></ul></nav>
    </div>
</div>

{{-- Modal --}}
<div class="modal fade" id="empModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" id="modal-title">Add Employee</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="emp-form" novalidate>
                    <input type="hidden" id="f-id">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Name</label>
                        <input type="text" id="f-name" class="form-control form-control-sm" placeholder="Full name" required>
                        <div class="invalid-feedback">Name is required.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Role</label>
                        <select id="f-role-modal" class="form-select form-select-sm" required>
                            <option value="">— Select role —</option>
                            @foreach(['Manager','Developer','Designer','HR','Accountant','Sales','Support'] as $role)
                                <option value="{{ $role }}">{{ $role }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback">Role is required.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Contact Number</label>
                        <input type="text" id="f-contact" class="form-control form-control-sm" placeholder="e.g. 09171234567" required>
                        <div class="invalid-feedback">Contact is required.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Address</label>
                        <textarea id="f-address" class="form-control form-control-sm" rows="3" placeholder="Full address" required></textarea>
                        <div class="invalid-feedback">Address is required.</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success btn-sm" id="submit-btn" onclick="submitForm()">
                    <i class="bi bi-check-lg me-1"></i>Save
                </button>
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
{{-- type="module" ensures this runs AFTER the @vite bundle (which sets window.Echo) --}}
<script type="module">
const CSRF = document.querySelector('meta[name="csrf-token"]').content;

const bsModal = new bootstrap.Modal(document.getElementById('empModal'));
const bsToast = new bootstrap.Toast(document.getElementById('toast'), { delay: 3000 });

let state = { search: '', role: '', perPage: 10, page: 1 };
let meta  = {};
let searchTimer;

async function api(url, method = 'GET', body = null) {
    return fetch(url, {
        method,
        headers: { 'Content-Type':'application/json', 'X-Requested-With':'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
        ...(body ? { body: JSON.stringify(body) } : {}),
    });
}

const esc = s => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');

window.loadPage = async function loadPage(page = 1) {
    state.page = page;
    document.getElementById('table-spinner').classList.add('show');
    const params = new URLSearchParams({ search: state.search, role: state.role, per_page: state.perPage, page });
    try {
        const res  = await api(`/api/employees?${params}`);
        const json = await res.json();
        meta = { total: json.total, currentPage: json.current_page, lastPage: json.last_page, from: json.from ?? 0, to: json.to ?? 0 };
        renderTable(json.data);
        renderPagination();
        document.getElementById('total-label').textContent = `${json.total} employees`;

        // Update sidebar badge
        const badge = document.getElementById('sidebar-emp-count');
        if (badge) { badge.textContent = json.total; badge.style.display = ''; }
    } catch {
        toast('Failed to load data.', 'danger');
    } finally {
        document.getElementById('table-spinner').classList.remove('show');
    }
}

function renderTable(data) {
    const tbody = document.getElementById('tbody');
    if (!data.length) {
        tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4"><i class="bi bi-inbox fs-4 d-block mb-1"></i>No employees found.</td></tr>`;
        return;
    }
    tbody.innerHTML = data.map(e => `
        <tr id="row-${e.id}">
            <td class="text-muted small">${e.id}</td>
            <td class="fw-semibold">${esc(e.name)}</td>
            <td><span class="badge rounded-pill text-bg-light border">${esc(e.role)}</span></td>
            <td>${esc(e.contact_number)}</td>
            <td class="text-muted small">${esc(e.address)}</td>
            <td class="text-center">
                <button class="btn btn-outline-warning btn-sm py-0 px-2 me-1" onclick="openModal(${e.id})">
                    <i class="bi bi-pencil"></i>
                </button>
                <button class="btn btn-outline-danger btn-sm py-0 px-2" id="del-${e.id}" onclick="deleteEmployee(${e.id})">
                    <i class="bi bi-trash3"></i>
                </button>
            </td>
        </tr>`).join('');
}

function renderPagination() {
    document.getElementById('page-info').textContent = meta.total
        ? `Showing ${meta.from}–${meta.to} of ${meta.total}`
        : 'No results';
    const ul = document.getElementById('pagination');
    if (meta.lastPage <= 1) { ul.innerHTML = ''; return; }
    let html = '';
    html += `<li class="page-item ${meta.currentPage===1?'disabled':''}"><a class="page-link" href="#" onclick="loadPage(${meta.currentPage-1});return false;">&laquo;</a></li>`;
    const start = Math.max(1, meta.currentPage-2), end = Math.min(meta.lastPage, meta.currentPage+2);
    if (start > 1) html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
    for (let p = start; p <= end; p++)
        html += `<li class="page-item ${p===meta.currentPage?'active':''}"><a class="page-link" href="#" onclick="loadPage(${p});return false;">${p}</a></li>`;
    if (end < meta.lastPage) html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
    html += `<li class="page-item ${meta.currentPage===meta.lastPage?'disabled':''}"><a class="page-link" href="#" onclick="loadPage(${meta.currentPage+1});return false;">&raquo;</a></li>`;
    ul.innerHTML = html;
}

function flashRow(id, type) {
    const row = document.getElementById(`row-${id}`);
    if (!row) return;
    row.classList.remove('flash-created','flash-updated','flash-deleted');
    void row.offsetWidth;
    row.classList.add(`flash-${type}`);
    row.addEventListener('animationend', () => row.classList.remove(`flash-${type}`), { once: true });
}

function toast(msg, bg = 'success') {
    const el = document.getElementById('toast');
    el.className = `toast align-items-center border-0 text-white bg-${bg}`;
    document.getElementById('toast-body').textContent = msg;
    bsToast.show();
}

window.openModal = async function openModal(id = null) {
    const form = document.getElementById('emp-form');
    form.classList.remove('was-validated');
    ['f-id','f-name','f-contact','f-address'].forEach(i => document.getElementById(i).value = '');
    document.getElementById('f-role-modal').value = '';
    document.getElementById('modal-title').textContent = id ? 'Edit Employee' : 'Add Employee';
    document.getElementById('submit-btn').innerHTML = id
        ? '<i class="bi bi-check-lg me-1"></i>Update'
        : '<i class="bi bi-check-lg me-1"></i>Save';

    if (id) {
        try {
            const e = await (await api(`/api/employees/${id}`)).json();
            document.getElementById('f-id').value       = e.id;
            document.getElementById('f-name').value     = e.name;
            document.getElementById('f-role-modal').value = e.role;
            document.getElementById('f-contact').value  = e.contact_number;
            document.getElementById('f-address').value  = e.address;
        } catch { toast('Could not load employee.', 'danger'); return; }
    }
    bsModal.show();
    document.getElementById('f-name').focus();
}

window.submitForm = async function submitForm() {
    const form = document.getElementById('emp-form');
    form.classList.add('was-validated');
    if (!form.checkValidity()) return;
    const id  = document.getElementById('f-id').value;
    const payload = {
        name:           document.getElementById('f-name').value.trim(),
        role:           document.getElementById('f-role-modal').value,
        contact_number: document.getElementById('f-contact').value.trim(),
        address:        document.getElementById('f-address').value.trim(),
    };
    const btn = document.getElementById('submit-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving…';
    try {
        const res = await api(id ? `/api/employees/${id}` : '/api/employees', id ? 'PUT' : 'POST', payload);
        if (res.ok) { bsModal.hide(); }
        else {
            const data = await res.json();
            toast(data.errors ? Object.values(data.errors).flat().join(' ') : (data.message ?? 'Error'), 'danger');
        }
    } catch { toast('Network error.', 'danger'); }
    finally {
        btn.disabled = false;
        btn.innerHTML = id ? '<i class="bi bi-check-lg me-1"></i>Update' : '<i class="bi bi-check-lg me-1"></i>Save';
    }
}

window.deleteEmployee = async function deleteEmployee(id) {
    if (!confirm('Delete this employee? This cannot be undone.')) return;
    const btn = document.getElementById(`del-${id}`);
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    try {
        const res = await api(`/api/employees/${id}`, 'DELETE');
        if (!res.ok) {
            toast('Delete failed.', 'danger');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-trash3"></i>'; }
        }
    } catch {
        toast('Network error.', 'danger');
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-trash3"></i>'; }
    }
}

document.getElementById('f-search').addEventListener('input', e => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { state.search = e.target.value.trim(); loadPage(1); }, 400);
});
document.getElementById('f-role').addEventListener('change', e => { state.role = e.target.value; loadPage(1); });
document.getElementById('f-per-page').addEventListener('change', e => { state.perPage = parseInt(e.target.value); loadPage(1); });

window.resetFilters = function resetFilters() {
    state = { search: '', role: '', perPage: 10, page: 1 };
    document.getElementById('f-search').value   = '';
    document.getElementById('f-role').value     = '';
    document.getElementById('f-per-page').value = '10';
    loadPage(1);
}

// WebSocket — single source of truth
window.Echo.channel('employees')
    .listen('.employee.created', ({ employee }) => { loadPage(1); toast(`✓ ${employee.name} added`); })
    .listen('.employee.updated', ({ employee }) => { loadPage(state.page); flashRow(employee.id, 'updated'); toast(`✓ ${employee.name} updated`); })
    .listen('.employee.deleted', () => { loadPage(meta.from === meta.to && state.page > 1 ? state.page - 1 : state.page); toast('✓ Employee deleted'); })
    .subscribed(() => {
        const b = document.getElementById('ws-badge');
        b.className = 'badge rounded-pill bg-success-subtle text-success-emphasis';
        b.innerHTML = '<i class="bi bi-circle-fill me-1" style="font-size:.45rem"></i>Live';
    });

window.Echo.connector.pusher.connection.bind('state_change', ({ current }) => {
    const b = document.getElementById('ws-badge');
    const m = { connected:['bg-success-subtle text-success-emphasis','Live'], connecting:['bg-warning-subtle text-warning-emphasis','Connecting'], reconnecting:['bg-warning-subtle text-warning-emphasis','Reconnecting…'] };
    const [cls, label] = m[current] ?? ['bg-danger-subtle text-danger-emphasis','Disconnected'];
    b.className = `badge rounded-pill ${cls}`;
    b.innerHTML = `<i class="bi bi-circle-fill me-1" style="font-size:.45rem"></i>${label}`;
});

loadPage(1);
</script>
@endpush
