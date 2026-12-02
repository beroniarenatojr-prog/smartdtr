@extends('layouts.app')

@section('body_class', '')
@section('main_class', '')
@section('hide_footer', true)
@section('title', 'Forgot Password - SMARTDTR')

@section('content')
<div class="auth-shell">
    <div class="auth-card">
        <div class="auth-logo-wrap">
            <div class="auth-logo-badge"><x-logo size="xl" class="auth-logo-img" /></div>
            <div class="auth-logo">SMART-DTR</div>
            <p class="auth-subtitle">Enter the Gmail on your account. We will send a 6-digit code so you can choose a new password.</p>
        </div>

        <form method="POST" action="{{ route('password.email.code') }}" class="space-y-4">
            @csrf
            <div class="form-group">
                <label class="form-label" for="email">Gmail</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    autocomplete="email" class="form-input @error('email') form-input-error @enderror"
                    placeholder="name@gmail.com">
                @error('email')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary w-full py-3">Send code</button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-500">
            <a href="{{ route('login') }}" class="auth-link">← Back to Sign In</a>
        </p>
    </div>
</div>
@endsection
