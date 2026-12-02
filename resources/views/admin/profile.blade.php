@extends('layouts.admin')

@section('title', 'My Profile - SMARTDTR')

@section('content')
<x-page-header title="My Profile" subtitle="Your admin account" />

<x-avatar-upload :user="$admin" guard="admin" />

<div class="app-card max-w-2xl">
    <div class="app-card-header">
        <h2 class="app-card-title">Account Details</h2>
    </div>
    <div class="app-card-body space-y-4">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div><span class="text-slate-500">Username</span><p class="font-medium">{{ $admin->username }}</p></div>
            <div><span class="text-slate-500">Email</span><p class="font-medium">{{ $admin->email ?? '—' }}</p></div>
            <div><span class="text-slate-500">Role</span><p class="font-medium">{{ $admin->roleLabel() }}</p></div>
        </div>
    </div>
</div>

<div class="app-card max-w-2xl mt-6">
    <div class="app-card-header">
        <h2 class="app-card-title">Change Gmail</h2>
    </div>
    <div class="app-card-body space-y-4">
        <p class="text-sm text-slate-500">
            This updates your own login Gmail right away. Use the new address the next time you sign in. Your username stays the same.
        </p>

        <form method="POST" action="{{ route('admin.profile.email') }}" class="space-y-4">
            @csrf
            <div>
                <label class="form-label" for="new_email">New Gmail</label>
                <input id="new_email" type="email" name="new_email" value="{{ old('new_email') }}" required
                       class="form-input" placeholder="name@gmail.com" autocomplete="email">
                @error('new_email')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="form-label" for="new_email_confirmation">Confirm new Gmail</label>
                <input id="new_email_confirmation" type="email" name="new_email_confirmation" required
                       class="form-input" placeholder="name@gmail.com" autocomplete="email">
            </div>
            <button type="submit" class="btn-primary">Save Gmail</button>
        </form>
    </div>
</div>
@endsection
