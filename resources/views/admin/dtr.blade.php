@extends('layouts.admin')

@section('title', 'DTR Export - SMARTDTR')

@section('content')
<x-page-header title="DepEd DTR Export" subtitle="Civil Service Form No. 48 — the blank form printed to PDF, landscape long bond (8.5 × 13 in)" />

<div class="grid md:grid-cols-2 gap-6 max-w-4xl">
    <div class="app-card md:col-span-2">
        <div class="app-card-header">
            <h2 class="app-card-title">Print All DTRs</h2>
        </div>
        <div class="app-card-body">
            <p class="text-sm text-slate-500 mb-4">
                Open every employee on the blank Form 48 sheet. Each page has two employees, two copies each. You can view it and print it from the next page.
            </p>
            <form method="GET" action="{{ route('admin.dtr.view-all') }}" target="_blank" class="grid sm:grid-cols-[1fr_1fr] gap-4 items-end">
                <div class="form-group mb-0">
                    <label class="form-label">Month</label>
                    <input type="month" name="month" value="{{ now()->format('Y-m') }}" required class="form-input">
                </div>
                <button type="submit" class="btn-primary w-full">View &amp; Print All</button>
            </form>
        </div>
    </div>

    <div class="app-card md:col-span-2">
        <div class="app-card-header">
            <h2 class="app-card-title">Single Employee</h2>
        </div>
        <div class="app-card-body">
            <p class="text-sm text-slate-500 mb-4">
                One employee with two copies on the left. The right side of the page is left blank. You can view it and print it from the next page.
            </p>
            <form method="GET" action="{{ route('admin.dtr.view') }}" target="_blank" class="space-y-4">
                <div class="form-group">
                    <label class="form-label">Employee</label>
                    <select name="personnel_id" required class="form-select">
                        @foreach($personnel as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->employee_number ?? 'N/A' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Month</label>
                    <input type="month" name="month" value="{{ now()->format('Y-m') }}" required class="form-input">
                </div>
                <button type="submit" class="btn-primary w-full">View &amp; Print</button>
            </form>
        </div>
    </div>
</div>
@endsection
