@extends('layouts.site')
@section('title', 'Staff access management')
@push('head')<meta name="robots" content="noindex,nofollow">@endpush
@section('content')
<section class="section"><div class="wrap dispatch-wrap">
    <div class="dispatch-heading"><div><p class="eyebrow">ADMINISTRATION</p><h1 class="page-title">Staff access</h1><p class="lead">Create dispatch accounts and assign least-privilege roles. Public website visitors do not need an account.</p></div><a class="btn alt" href="{{ route('dispatch.index') }}">← Back to dispatch</a></div>
    @if ($errors->any())<div class="flash error"><strong>Please check:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="card staff-create-card"><div><p class="eyebrow">NEW TEAM MEMBER</p><h2>Create staff account</h2><p class="note">Use a unique password of at least 12 characters. Give access only to the role required.</p></div>
        <form method="POST" action="{{ route('dispatch.staff.store') }}" class="form-grid staff-form">@csrf
            <div><label for="staff-name">Full name</label><input id="staff-name" name="name" value="{{ old('name') }}" required maxlength="160"></div>
            <div><label for="staff-email">Email</label><input id="staff-email" name="email" type="email" value="{{ old('email') }}" required></div>
            <div><label for="staff-role">Role</label><select id="staff-role" name="role"><option value="dispatcher">Dispatcher · recent 7 days</option><option value="admin">Administrator · all records</option></select></div>
            <div><label for="staff-password">Temporary password</label><input id="staff-password" name="password" type="password" minlength="12" autocomplete="new-password" required></div>
            <div><label for="staff-password-confirmation">Confirm password</label><input id="staff-password-confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required></div>
            <div class="form-actions staff-submit"><button class="btn" type="submit">Create account</button></div>
        </form>
    </div>
    <div class="staff-list-heading"><div><p class="eyebrow">ACCESS DIRECTORY</p><h2>Existing accounts</h2></div><span class="pill">{{ $staff->total() }} account(s)</span></div>
    <div class="staff-grid">
        @foreach ($staff as $member)
            <article class="card staff-card">
                <div class="staff-card-top"><div class="staff-avatar">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</div><div><h3>{{ $member->name }}</h3><p class="note">{{ $member->email }}</p></div><span class="role-chip {{ $member->role }}">{{ ucfirst($member->role) }}</span></div>
                <form method="POST" action="{{ route('dispatch.staff.update', $member) }}" class="staff-edit-form">@csrf @method('PUT')
                    <div class="form-grid"><div><label>Name</label><input name="name" value="{{ $member->name }}" required></div><div><label>Email</label><input name="email" type="email" value="{{ $member->email }}" required></div><div><label>Role</label><select name="role"><option value="dispatcher" @selected($member->role === 'dispatcher')>Dispatcher</option><option value="admin" @selected($member->role === 'admin')>Administrator</option></select></div><div><label>New password (optional)</label><input name="password" type="password" minlength="12" autocomplete="new-password" placeholder="Leave blank to keep current"></div><div class="full"><label>Confirm new password</label><input name="password_confirmation" type="password" minlength="12" autocomplete="new-password"></div></div>
                    <div class="staff-card-actions"><button class="btn small" type="submit">Save access</button></div>
                </form>
                @if ($member->id !== auth()->id())
                    <form method="POST" action="{{ route('dispatch.staff.destroy', $member) }}" data-confirm="Delete the account for {{ $member->name }}?" class="staff-remove-form">@csrf @method('DELETE')<button class="btn danger tiny" type="submit">Delete account</button></form>
                @else <p class="note">This is your current administrator account.</p>@endif
            </article>
        @endforeach
    </div>
    <div class="pagination-wrap">{{ $staff->links() }}</div>
</div></section>
@endsection
