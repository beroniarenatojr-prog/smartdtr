@extends('layouts.app')

@section('body_class', 'landing-body')
@section('main_class', '')
@section('hide_footer', true)
@section('title', 'Who Timed In - SMARTDTR')

@section('content')
<div class="landing-page board-shell" x-data="attendanceBoard()">
    <x-landing-background />

    <header class="landing-nav">
        <div class="landing-nav-inner">
            <a href="{{ route('home') }}" class="landing-brand">
                <x-logo size="md" variant="light" class="landing-brand-logo" />
                <span class="landing-brand-text">SMART-DTR</span>
            </a>
            <nav class="landing-nav-links">
                <a href="{{ route('attendance.board') }}" class="landing-nav-btn landing-nav-btn-solid">Who Timed In</a>
                <a href="{{ route('login') }}" class="landing-nav-btn landing-nav-btn-ghost">Sign In</a>
                <a href="{{ route('staff.register') }}" class="landing-nav-btn landing-nav-btn-ghost">Sign Up</a>
            </nav>
        </div>
    </header>

    <section class="board-hero">
        <div class="board-hero-inner">
            <div class="landing-hero-badge">
                <span class="landing-hero-badge-dot"></span>
                Live attendance · INHS
            </div>
            <h1 class="board-hero-title">
                Who timed in
                <span class="landing-hero-highlight">today</span>
            </h1>
            <p class="board-hero-desc">
                {{ $today }} · {{ $timedInCount }} of {{ $cards->count() }} already timed in.
                Tap a portrait to see time in and time out.
            </p>
            <label class="board-search">
                <span class="sr-only">Search employee</span>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input id="employee-search" type="search" placeholder="Search employee" autocomplete="off"
                    x-model="query" @input="filterCards()">
            </label>
        </div>
    </section>

    <section class="board-section">
        <div class="board-section-inner">
            @if($cards->isEmpty())
                <p class="board-empty">No active employees yet.</p>
            @else
                <div class="board-grid" id="employee-grid">
                    @foreach($cards as $card)
                        <button
                            type="button"
                            class="person-card {{ $card['timed_in'] ? 'person-card-in' : '' }}"
                            data-employee="{{ mb_strtolower($card['name']) }}"
                            @click="openCard(@js($card))"
                        >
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
                        </button>
                    @endforeach
                </div>
                <p class="board-empty" id="employee-empty" x-show="noMatches" x-cloak>No employee matches that search.</p>
            @endif
        </div>
    </section>

    <footer class="landing-footer">
        <div class="landing-footer-inner">
            <div class="landing-footer-brand">
                <x-logo size="md" variant="light" class="landing-brand-logo" />
                <span>SMART-DTR</span>
            </div>
            <p class="landing-footer-text">Smart Daily Time Record System &bull; Isabela National High School</p>
            <p class="landing-footer-copy">&copy; {{ date('Y') }} Isabela National High School. All rights reserved.</p>
        </div>
    </footer>

    <div class="board-modal" x-show="open" x-cloak x-transition.opacity @keydown.escape.window="open = false">
        <div class="board-modal-backdrop" @click="open = false"></div>
        <div class="board-modal-card" role="dialog" aria-modal="true" :aria-label="selected?.name"
            x-show="open" x-transition.scale.origin.center>
            <template x-if="selected">
                <div>
                    <div class="board-modal-accent"></div>
                    <div class="board-modal-portrait">
                        <img :src="selected.photo || selected.portrait" alt="" class="board-modal-photo">
                    </div>
                    <h2 class="board-modal-name" x-text="selected.name"></h2>
                    <p class="board-modal-date">{{ $today }}</p>
                    <div class="board-modal-times">
                        <div class="board-modal-time">
                            <span class="board-modal-label">Time in</span>
                            <strong x-text="selected.time_in || 'Not yet'"></strong>
                        </div>
                        <div class="board-modal-time">
                            <span class="board-modal-label">Time out</span>
                            <strong x-text="selected.time_out || 'Not yet'"></strong>
                        </div>
                    </div>
                    <button type="button" class="board-modal-close" @click="open = false">Close</button>
                </div>
            </template>
        </div>
    </div>
</div>

<style>
    [x-cloak] { display: none !important; }
    .board-shell { position: relative; min-height: 100vh; }
    .board-hero {
        position: relative;
        z-index: 10;
        padding: 2.5rem 1.25rem 1.5rem;
    }
    .board-hero-inner {
        max-width: 48rem;
        margin: 0 auto;
        text-align: center;
    }
    .board-hero-title {
        margin: 0.85rem 0 0;
        font-size: clamp(2rem, 4vw, 3rem);
        font-weight: 800;
        letter-spacing: -0.04em;
        line-height: 1.1;
        color: var(--color-brand-text, #263238);
    }
    .board-hero-desc {
        margin: 0.85rem auto 0;
        max-width: 34rem;
        color: #607D8B;
        font-size: 0.98rem;
        line-height: 1.55;
    }
    .board-search {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        width: min(100%, 420px);
        margin: 1.35rem auto 0;
        height: 48px;
        padding: 0 1rem;
        border-radius: 999px;
        border: 1px solid rgba(196, 154, 64, 0.28);
        background: rgba(255, 255, 255, 0.82);
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
        color: #0D47A1;
        backdrop-filter: blur(10px);
    }
    .board-search input {
        flex: 1;
        border: 0;
        background: transparent;
        outline: none;
        font: inherit;
        color: #263238;
        min-width: 0;
    }
    .board-section {
        position: relative;
        z-index: 10;
        padding: 0.5rem 1rem 3.5rem;
    }
    .board-section-inner {
        max-width: 72rem;
        margin: 0 auto;
    }
    .board-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 1.1rem;
    }
    .person-card {
        text-align: center;
        min-width: 0;
        border: 1px solid rgba(13, 71, 161, 0.08);
        background: rgba(255, 255, 255, 0.72);
        padding: 1rem 0.7rem 1rem;
        border-radius: 1.25rem;
        cursor: pointer;
        font: inherit;
        color: inherit;
        backdrop-filter: blur(12px);
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.05);
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease, background-color .2s ease;
    }
    .person-card-in {
        border-color: rgba(27, 122, 58, 0.28);
        background: linear-gradient(180deg, rgba(236, 253, 245, 0.88), rgba(255, 255, 255, 0.78));
    }
    .person-card:hover,
    .person-card:focus-visible {
        transform: translateY(-8px) scale(1.03);
        background: rgba(255, 255, 255, 0.95);
        border-color: rgba(196, 154, 64, 0.45);
        box-shadow: 0 18px 34px rgba(13, 71, 161, 0.16);
        outline: none;
    }
    .person-card:active { transform: translateY(-3px) scale(1.01); }
    .person-portrait {
        position: relative;
        width: 104px;
        height: 104px;
        margin: 0 auto 0.7rem;
    }
    .person-icon, .person-photo {
        width: 104px;
        height: 104px;
        border-radius: 1.35rem;
        display: block;
        object-fit: cover;
        background: #F4F7FB;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        transition: box-shadow .2s ease, transform .2s ease;
    }
    .person-icon { object-fit: contain; }
    .person-card:hover .person-icon,
    .person-card:hover .person-photo,
    .person-card:focus-visible .person-icon,
    .person-card:focus-visible .person-photo {
        box-shadow: 0 12px 24px rgba(196, 154, 64, 0.28);
        transform: scale(1.02);
    }
    .person-badge {
        position: absolute;
        right: -2px;
        bottom: -2px;
        min-width: 24px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        background: linear-gradient(135deg, #1B7A3A, #2E9B52);
        color: #fff;
        font-size: 10px;
        font-weight: 800;
        line-height: 20px;
        letter-spacing: 0.02em;
        box-shadow: 0 4px 10px rgba(27, 122, 58, 0.35);
    }
    .person-name {
        margin: 0;
        font-size: 0.84rem;
        font-weight: 700;
        line-height: 1.3;
        word-break: break-word;
        color: #263238;
    }
    .person-state {
        margin: 0.3rem 0 0;
        font-size: 0.75rem;
        font-weight: 600;
        color: #78909C;
    }
    .person-state-in { color: #1B7A3A; }
    .board-empty {
        margin-top: 1.5rem;
        text-align: center;
        color: #78909C;
        font-weight: 600;
    }
    .board-modal {
        position: fixed;
        inset: 0;
        z-index: 80;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
    }
    .board-modal-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(6px);
    }
    .board-modal-card {
        position: relative;
        width: min(100%, 380px);
        overflow: hidden;
        background: rgba(255, 255, 255, 0.96);
        border: 1px solid rgba(196, 154, 64, 0.22);
        border-radius: 1.5rem;
        padding: 1.7rem 1.4rem 1.25rem;
        box-shadow: 0 28px 56px rgba(15, 23, 42, 0.28);
        text-align: center;
    }
    .board-modal-accent {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #0D47A1, #C49A40, #0D47A1);
        background-size: 200% 100%;
        animation: board-accent 3.5s linear infinite;
    }
    @keyframes board-accent {
        from { background-position: 0 0; }
        to { background-position: 200% 0; }
    }
    .board-modal-portrait { width: 118px; height: 118px; margin: 0.35rem auto 0.9rem; }
    .board-modal-photo {
        width: 118px;
        height: 118px;
        border-radius: 1.5rem;
        object-fit: contain;
        background: #F4F7FB;
        display: block;
        box-shadow: 0 10px 22px rgba(13, 71, 161, 0.14);
    }
    .board-modal-name {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #263238;
    }
    .board-modal-date { margin: 0.4rem 0 0; color: #78909C; font-size: 0.85rem; }
    .board-modal-times {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.75rem;
        margin: 1.35rem 0 1.1rem;
    }
    .board-modal-time {
        background: linear-gradient(180deg, #F8FAFC, #EEF3F8);
        border: 1px solid rgba(13, 71, 161, 0.08);
        border-radius: 1rem;
        padding: 0.9rem 0.65rem;
    }
    .board-modal-label {
        display: block;
        margin-bottom: 0.4rem;
        color: #78909C;
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .board-modal-time strong {
        font-size: 1.1rem;
        font-weight: 800;
        color: #0D47A1;
    }
    .board-modal-close {
        width: 100%;
        height: 46px;
        border: 0;
        border-radius: 0.9rem;
        background: linear-gradient(135deg, #0D47A1, #1565C0);
        color: #fff;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 10px 20px rgba(13, 71, 161, 0.25);
    }
    .board-modal-close:hover { filter: brightness(1.05); }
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
    @media (prefers-reduced-motion: reduce) {
        .person-card,
        .person-icon,
        .person-photo,
        .board-modal-accent { transition: none; animation: none; }
        .person-card:hover,
        .person-card:focus-visible { transform: none; }
    }
</style>

<script>
    function attendanceBoard() {
        return {
            open: false,
            selected: null,
            query: '',
            noMatches: false,
            openCard(card) {
                this.selected = card;
                this.open = true;
            },
            filterCards() {
                var query = this.query.trim().toLowerCase();
                var shown = 0;
                document.querySelectorAll('[data-employee]').forEach(function (card) {
                    var match = card.getAttribute('data-employee').indexOf(query) !== -1;
                    card.hidden = !match;
                    if (match) shown++;
                });
                this.noMatches = shown === 0;
            }
        };
    }
</script>
@endsection
