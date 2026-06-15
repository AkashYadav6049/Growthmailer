<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Outreach CRM')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f6f7f9; }
        .sidebar { width: 245px; min-height: 100vh; background: #111827; }
        .sidebar a { color: #d1d5db; text-decoration: none; display: block; padding: .72rem 1rem; border-radius: .4rem; }
        .sidebar a.active, .sidebar a:hover { background: #1f2937; color: #fff; }
        .content { min-width: 0; }
        .table td, .table th { vertical-align: middle; }
        .status-badge { white-space: nowrap; }
        textarea.form-control { min-height: 150px; }
    </style>
</head>
<body>
<div class="d-flex">
    <aside class="sidebar p-3">
        <div class="text-white fw-semibold fs-5 mb-4">Outreach CRM</div>
        <nav class="d-grid gap-1">
            @auth
                @if(auth()->user()->hasRole(['admin', 'super_admin']))
                    <a class="{{ request()->routeIs('outreach.dashboard') ? 'active' : '' }}" href="{{ route('outreach.dashboard') }}">Dashboard</a>
                    <a class="{{ request()->routeIs('outreach.leads.*') ? 'active' : '' }}" href="{{ route('outreach.leads.index') }}">Leads</a>
                    <a class="{{ request()->routeIs('outreach.email-finder.*') ? 'active' : '' }}" href="{{ route('outreach.email-finder.index') }}">Email Finder <span class="small text-secondary">Single + Bulk</span></a>
                    <a class="{{ request()->routeIs('outreach.campaigns.*') ? 'active' : '' }}" href="{{ route('outreach.campaigns.index') }}">Campaigns</a>
                    <a class="{{ request()->routeIs('outreach.automations.*') ? 'active' : '' }}" href="{{ route('outreach.automations.index') }}">Automations</a>
                    <a class="{{ request()->routeIs('outreach.follow-ups.*') ? 'active' : '' }}" href="{{ route('outreach.follow-ups.index') }}">Follow Ups</a>
                    <a class="{{ request()->routeIs('outreach.inbox.*') ? 'active' : '' }}" href="{{ route('outreach.inbox.index') }}">Inbox</a>
                    <a class="{{ request()->routeIs('outreach.templates.index') ? 'active' : '' }}" href="{{ route('outreach.templates.index') }}">Template List</a>
                    <a class="{{ request()->routeIs('outreach.templates.generator') ? 'active' : '' }}" href="{{ route('outreach.templates.generator') }}">Template Generator</a>
                    <a class="{{ request()->routeIs('admin.template-builder.*') ? 'active' : '' }}" href="{{ route('admin.template-builder.index') }}">Template Builder</a>
                    <a class="{{ request()->routeIs('outreach.assets.*') ? 'active' : '' }}" href="{{ route('outreach.assets.index') }}">Assets</a>
                    <a href="{{ route('outreach.leads.index') }}#csv">CSV Import</a>
                    <a class="{{ request()->routeIs('outreach.settings.smtp') ? 'active' : '' }}" href="{{ route('outreach.settings.smtp') }}">SMTP Settings</a>
                    <a class="{{ request()->routeIs('outreach.settings.imap') ? 'active' : '' }}" href="{{ route('outreach.settings.imap') }}">IMAP Settings</a>
                    <a class="{{ request()->routeIs('outreach.settings.ai') ? 'active' : '' }}" href="{{ route('outreach.settings.ai') }}">AI Settings</a>
                    <a class="{{ request()->routeIs('outreach.billing.*') ? 'active' : '' }}" href="{{ route('outreach.billing.plan') }}">Billing / Plan</a>
                    <a class="{{ request()->routeIs('outreach.docs') ? 'active' : '' }}" href="{{ route('outreach.docs') }}">Docs / Flow</a>
                @endif

                @if(auth()->user()->isSuperAdmin())
                    <hr class="border-secondary">
                    <a class="{{ request()->routeIs('super-admin.users.*') ? 'active' : '' }}" href="{{ route('super-admin.users.index') }}">User Management</a>
                    <a class="{{ request()->routeIs('admin.saas.tenants.*') ? 'active' : '' }}" href="{{ route('admin.saas.tenants.index') }}">Admin Tenants</a>
                    <a class="{{ request()->routeIs('admin.saas.plans.*') ? 'active' : '' }}" href="{{ route('admin.saas.plans.index') }}">Admin Plans</a>
                @endif
            @endauth
        </nav>
    </aside>

    <main class="content flex-grow-1">
        <nav class="navbar bg-white border-bottom px-4">
            <span class="navbar-brand mb-0">@yield('title', 'Outreach CRM')</span>
            <div class="d-flex align-items-center gap-2">
                @auth
                    <span class="badge text-bg-{{ auth()->user()->isSuperAdmin() ? 'danger' : 'secondary' }}">
                        {{ auth()->user()->isSuperAdmin() ? 'Super Admin' : 'Admin' }}
                    </span>
                    <span class="text-muted small">{{ auth()->user()->email }}</span>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary">Logout</button>
                    </form>
                @endauth
            </div>
        </nav>
        <div class="p-4">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <strong>Please fix these fields:</strong>
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('submit', function (event) {
        const message = event.target.getAttribute('data-confirm');
        if (message && !confirm(message)) {
            event.preventDefault();
        }
    });
    function copyGeneratedText(id) {
        const el = document.getElementById(id);
        if (el) navigator.clipboard.writeText(el.value || el.innerText);
    }
</script>
</body>
</html>
