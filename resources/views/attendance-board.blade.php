@extends('layouts.app')

@section('main_class', 'page-shell-wide')
@section('hide_footer', true)
@section('title', 'Who Timed In - SMARTDTR')

@section('content')
<div class="board-page">
    <div class="board-top">
        <div>
            <a href="{{ route('home') }}" class="board-back">← Back to home</a>
            <h1 class="board-title">Who timed in</h1>
            <p class="board-date">{{ $today }} · {{ $timedInCount }} of {{ $cards->count() }} timed in</p>
        </div>
        <label class="board-search">
            <span class="sr-only">Search employee</span>
            <input id="employee-search" type="search" placeholder="Search employee" autocomplete="off">
        </label>
    </div>

    @if($cards->isEmpty())
        <p class="board-empty">No active employees yet.</p>
    @else
        <div class="board-grid" id="employee-grid">
            @foreach($cards as $card)
                <article class="person-card" data-employee="{{ mb_strtolower($card['name']) }}">
                    <div class="person-portrait">
                        @if($card['photo'])
                            <img src="{{ $card['photo'] }}" alt="" class="person-photo">
                        @else
                            <img src="{{ asset('images/portrait-'.$card['sex'].'.png') }}" alt="" class="person-icon">
                        @endif
                        @if($card['timed_in'])
                            <span class="person-badge">In</span>
                        @endif
                    </div>
                    <h2 class="person-name">{{ $card['name'] }}</h2>
                    @if($card['timed_in'])
                        <p class="person-state person-state-in">Timed in · {{ $card['time_in'] }}</p>
                    @else
                        <p class="person-state">Not yet</p>
                    @endif
                </article>
            @endforeach
        </div>
        <p class="board-empty" id="employee-empty" hidden>No employee matches that search.</p>
    @endif
</div>

<style>
    .board-page { color: #263238; }
    .board-top {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 28px;
    }
    .board-back {
        display: inline-block;
        margin-bottom: 8px;
        color: #0D47A1;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
    }
    .board-title { margin: 0; font-size: 28px; font-weight: 800; letter-spacing: -0.03em; }
    .board-date { margin: 6px 0 0; color: #607D8B; font-size: 14px; }
    .board-search { flex: 1 1 260px; max-width: 420px; }
    .board-search input {
        width: 100%;
        height: 46px;
        border: 1px solid #D6DEE6;
        border-radius: 12px;
        padding: 0 14px;
        font: inherit;
        background: #fff;
    }
    .board-search input:focus { outline: 2px solid rgba(13, 71, 161, 0.25); border-color: #0D47A1; }
    .board-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(148px, 1fr));
        gap: 28px 18px;
    }
    .person-card { text-align: center; min-width: 0; }
    .person-portrait { position: relative; width: 104px; height: 104px; margin: 0 auto 10px; }
    .person-icon, .person-photo {
        width: 104px;
        height: 104px;
        border-radius: 22px;
        display: block;
        object-fit: cover;
        background: #F4F7FB;
    }
    .person-icon { object-fit: contain; }
    .person-badge {
        position: absolute;
        right: -2px;
        bottom: -2px;
        min-width: 22px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        background: #1B7A3A;
        color: #fff;
        font-size: 10px;
        font-weight: 800;
        line-height: 18px;
        letter-spacing: 0.02em;
    }
    .person-name {
        margin: 0;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.3;
        word-break: break-word;
    }
    .person-state { margin: 4px 0 0; font-size: 12px; font-weight: 600; color: #78909C; }
    .person-state-in { color: #1B7A3A; }
    .board-empty { margin-top: 28px; text-align: center; color: #78909C; }
    .sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        border: 0;
    }
</style>

<script>
    (function () {
        var input = document.getElementById('employee-search');
        var empty = document.getElementById('employee-empty');
        if (!input) return;
        input.addEventListener('input', function () {
            var query = input.value.trim().toLowerCase();
            var shown = 0;
            document.querySelectorAll('[data-employee]').forEach(function (card) {
                var match = card.getAttribute('data-employee').indexOf(query) !== -1;
                card.hidden = !match;
                if (match) shown++;
            });
            if (empty) empty.hidden = shown !== 0;
        });
    })();
</script>
@endsection
