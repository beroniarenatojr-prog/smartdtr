@extends('layouts.app')

@section('main_class', 'page-shell-wide')
@section('hide_footer', true)
@section('title', 'Who Timed In - SMARTDTR')

@section('content')
<div class="board-page" x-data="attendanceBoard()">
    <div class="board-top">
        <div>
            <a href="{{ route('home') }}" class="board-back">← Back to home</a>
            <h1 class="board-title">Who timed in</h1>
            <p class="board-date">{{ $today }} · {{ $timedInCount }} of {{ $cards->count() }} timed in</p>
        </div>
        <label class="board-search">
            <span class="sr-only">Search employee</span>
            <input id="employee-search" type="search" placeholder="Search employee" autocomplete="off"
                x-model="query" @input="filterCards()">
        </label>
    </div>

    @if($cards->isEmpty())
        <p class="board-empty">No active employees yet.</p>
    @else
        <div class="board-grid" id="employee-grid">
            @foreach($cards as $card)
                <button
                    type="button"
                    class="person-card"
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

    <div class="board-modal" x-show="open" x-cloak @keydown.escape.window="open = false">
        <div class="board-modal-backdrop" @click="open = false"></div>
        <div class="board-modal-card" role="dialog" aria-modal="true" :aria-label="selected?.name">
            <template x-if="selected">
                <div>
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
    .person-card {
        text-align: center;
        min-width: 0;
        border: 0;
        background: transparent;
        padding: 10px 8px 12px;
        border-radius: 18px;
        cursor: pointer;
        font: inherit;
        color: inherit;
        transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease;
    }
    .person-card:hover,
    .person-card:focus-visible {
        transform: translateY(-6px) scale(1.03);
        background: rgba(255, 255, 255, 0.92);
        box-shadow: 0 14px 28px rgba(38, 50, 56, 0.14);
        outline: none;
    }
    .person-card:active { transform: translateY(-2px) scale(1.01); }
    .person-portrait { position: relative; width: 104px; height: 104px; margin: 0 auto 10px; }
    .person-icon, .person-photo {
        width: 104px;
        height: 104px;
        border-radius: 22px;
        display: block;
        object-fit: cover;
        background: #F4F7FB;
        transition: box-shadow .18s ease;
    }
    .person-icon { object-fit: contain; }
    .person-card:hover .person-icon,
    .person-card:hover .person-photo,
    .person-card:focus-visible .person-icon,
    .person-card:focus-visible .person-photo {
        box-shadow: 0 8px 18px rgba(13, 71, 161, 0.18);
    }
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
    .board-modal {
        position: fixed;
        inset: 0;
        z-index: 80;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .board-modal-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.42);
        backdrop-filter: blur(3px);
    }
    .board-modal-card {
        position: relative;
        width: min(100%, 360px);
        background: #fff;
        border-radius: 22px;
        padding: 28px 24px 22px;
        box-shadow: 0 24px 48px rgba(15, 23, 42, 0.22);
        text-align: center;
    }
    .board-modal-portrait { width: 112px; height: 112px; margin: 0 auto 14px; }
    .board-modal-photo {
        width: 112px;
        height: 112px;
        border-radius: 24px;
        object-fit: contain;
        background: #F4F7FB;
        display: block;
    }
    .board-modal-name { margin: 0; font-size: 20px; font-weight: 800; letter-spacing: -0.02em; }
    .board-modal-date { margin: 6px 0 0; color: #78909C; font-size: 13px; }
    .board-modal-times {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin: 22px 0 18px;
    }
    .board-modal-time {
        background: #F5F7FA;
        border-radius: 14px;
        padding: 14px 10px;
    }
    .board-modal-label {
        display: block;
        margin-bottom: 6px;
        color: #78909C;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .board-modal-time strong { font-size: 18px; font-weight: 800; color: #263238; }
    .board-modal-close {
        width: 100%;
        height: 44px;
        border: 0;
        border-radius: 12px;
        background: #0D47A1;
        color: #fff;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
    }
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
