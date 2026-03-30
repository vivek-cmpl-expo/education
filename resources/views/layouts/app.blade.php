<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'App') — Education</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/js/app.js'])

    <style>
        :root {
            --sidebar-w: 240px;
            --sidebar-bg: #1e293b;
            --sidebar-hover: #334155;
            --sidebar-active: #2563eb;
            --brand-color: #60a5fa;
        }

        body { margin: 0; background: #f1f5f9; font-family: 'Segoe UI', sans-serif; }

        /* ── Sidebar ── */
        #sidebar {
            width: var(--sidebar-w);
            min-height: 100vh;
            background: var(--sidebar-bg);
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transition: transform .25s ease;
        }

        .sidebar-brand {
            padding: 1.25rem 1.25rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .sidebar-brand h5 {
            color: var(--brand-color);
            font-weight: 700;
            font-size: 1rem;
            margin: 0;
            letter-spacing: .02em;
        }
        .sidebar-brand small { color: #64748b; font-size: .7rem; }

        .sidebar-nav { padding: .75rem 0; flex: 1; }

        .nav-section-label {
            padding: .5rem 1.25rem .25rem;
            font-size: .65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #475569;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .6rem 1.25rem;
            color: #94a3b8;
            text-decoration: none;
            font-size: .85rem;
            font-weight: 500;
            border-left: 3px solid transparent;
            transition: background .15s, color .15s, border-color .15s;
        }
        .sidebar-link i { font-size: 1rem; flex-shrink: 0; }
        .sidebar-link:hover {
            background: var(--sidebar-hover);
            color: #e2e8f0;
        }
        .sidebar-link.active {
            background: rgba(37,99,235,.18);
            color: #60a5fa;
            border-left-color: var(--sidebar-active);
        }

        .sidebar-footer {
            padding: 1rem 1.25rem;
            border-top: 1px solid rgba(255,255,255,.06);
            color: #475569;
            font-size: .72rem;
        }

        /* ── Main ── */
        #main {
            margin-left: var(--sidebar-w);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ── Topbar ── */
        #topbar {
            background: white;
            border-bottom: 1px solid #e2e8f0;
            padding: .65rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        #topbar .page-title { font-weight: 600; font-size: .95rem; color: #1e293b; }
        .topbar-toggle { display: none; border: none; background: none; font-size: 1.2rem; color: #64748b; cursor: pointer; }

        /* ── Content ── */
        #content { padding: 1.5rem; flex: 1; }

        /* ── Responsive sidebar ── */
        @media (max-width: 768px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
            #main { margin-left: 0; }
            .topbar-toggle { display: inline-flex; }
            #sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.4); z-index: 999; }
            #sidebar-overlay.show { display: block; }
        }
    </style>

    @stack('styles')
</head>
<body>

{{-- Sidebar --}}
<nav id="sidebar">
    <div class="sidebar-brand">
        <h5><i class="bi bi-mortarboard-fill me-2"></i>EduApp</h5>
        <small>Management System</small>
    </div>

    <div class="sidebar-nav">
        <div class="nav-section-label">Main</div>

        <a href="{{ route('employees.view') }}"
           class="sidebar-link {{ request()->routeIs('employees.view') ? 'active' : '' }}">
            <i class="bi bi-people-fill"></i>
            Employees
            <span class="badge bg-primary ms-auto rounded-pill" id="sidebar-emp-count" style="display:none"></span>
        </a>

        <a href="{{ route('activities.index') }}"
           class="sidebar-link {{ request()->routeIs('activities.*') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i>
            Activity Log
        </a>
    </div>

    <div class="sidebar-footer">
        <i class="bi bi-circle-fill text-success me-1" style="font-size:.5rem"></i>
        System Online &nbsp;·&nbsp; Laravel {{ app()->version() }}
    </div>
</nav>

{{-- Mobile overlay --}}
<div id="sidebar-overlay" onclick="closeSidebar()"></div>

{{-- Main --}}
<div id="main">
    {{-- Topbar --}}
    <div id="topbar">
        <div class="d-flex align-items-center gap-2">
            <button class="topbar-toggle" onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
            </button>
            <span class="page-title">@yield('page-title', 'Dashboard')</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            @yield('topbar-right')
        </div>
    </div>

    {{-- Page content --}}
    <div id="content">
        @yield('content')
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('sidebar-overlay').classList.toggle('show');
    }
    function closeSidebar() {
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('sidebar-overlay').classList.remove('show');
    }
</script>

@stack('scripts')
</body>
</html>
