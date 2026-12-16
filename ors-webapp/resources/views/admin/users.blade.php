<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User approvals - ORS Records</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #f3f6fa; color: #172033; font: 15px system-ui, sans-serif; }
        main { max-width: 1000px; margin: 0 auto; padding: 24px; border: 1px solid #dbe3ec; border-radius: 12px; background: #fff; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; }
        h1 { margin: 0; color: #0f4c5c; font-size: 1.4rem; }
        nav { display: flex; gap: 10px; }
        nav a { color: #0f766e; font-weight: 650; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 11px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: middle; }
        th { background: #edf4f5; }
        select, button { padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; }
        button { border: 0; background: #0f766e; color: white; font-weight: 650; cursor: pointer; }
        .notice { margin: 12px 0; padding: 10px 12px; border-radius: 7px; background: #dcfce7; color: #166534; }
        .empty { color: #64748b; text-align: center; }
        .actions { display: flex; gap: 8px; }
        .pagination svg { width: 1.25rem; height: 1.25rem; vertical-align: middle; }
    </style>
</head>
<body>
<main>
    <header>
        <h1>Manage user approvals</h1>
        <nav><a href="{{ route('admin.settings.index') }}">Lookup settings</a><a href="{{ route('admin.checklists.index') }}">Edit ORS checklists</a><a href="{{ route('ors.index') }}">ORS index</a></nav>
    </header>
    @if (session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
    <p>Only approved accounts can access ORS records and exports. Administrators are managed from the command line.</p>
    <table>
        <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Requested</th><th>Status / action</th></tr></thead>
        <tbody>
        @forelse ($users as $user)
            <tr>
                <td>{{ $user->name }}</td><td>{{ $user->username ?: '—' }}</td><td>{{ $user->email }}</td>
                <td>{{ $user->created_at?->format('Y-m-d H:i') }}</td>
                <td>
                    <div>{{ ucfirst($user->approval_status) }}</div>
                    <form class="actions" method="post" action="{{ route('admin.users.update', $user) }}">
                        @csrf @method('PATCH')
                        <select name="approval_status" aria-label="Approval status for {{ $user->name }}">
                            <option value="approved" @selected($user->approval_status === 'pending')>Approve</option>
                            <option value="rejected" @selected($user->approval_status === 'rejected')>Reject</option>
                        </select>
                        <button type="submit">Save</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td class="empty" colspan="5">No pending or rejected accounts.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination">{{ $users->links() }}</div>
</main>
</body>
</html>
