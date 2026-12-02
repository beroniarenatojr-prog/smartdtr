<div class="landing-bg" aria-hidden="true">
    <div class="landing-bg-wash"></div>
    <div class="landing-bg-gold landing-bg-gold-left"></div>
    <div class="landing-bg-gold landing-bg-gold-right"></div>
    <div class="landing-bg-glow"></div>

    <img
        src="{{ asset('images/inhs-logo.png') }}"
        alt=""
        class="landing-logo-watermark"
    >
    <img
        src="{{ asset('images/inhs-logo.png') }}"
        alt=""
        class="landing-logo-watermark landing-logo-watermark-features"
    >

    {{-- Circuit traces — left side --}}
    <svg class="landing-circuit landing-circuit-left" viewBox="0 0 560 1400" preserveAspectRatio="xMinYMid slice" xmlns="http://www.w3.org/2000/svg">
        <g class="landing-circuit-traces" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">
            <path d="M16 48h168l52 52v128"/>
            <path d="M64 48v88h118"/>
            <path d="M236 228h96l40-40h128"/>
            <path d="M156 118l64 64v112"/>
            <path d="M22 292h128l68 68h86"/>
            <path d="M78 292v108l50 50h148"/>
            <path d="M34 430h92l44 44h120"/>
            <path d="M178 520l78-78h164l50 50"/>
            <path d="M28 640h176l44-44h112"/>
            <path d="M88 640v128h210"/>
            <path d="M48 820h140l56-56h132"/>
            <path d="M120 820v96h168"/>
            <path d="M210 980l58-58h128l38 38"/>
            <path d="M36 1088h188l42 42h96"/>
            <path d="M72 1088v120h176"/>
            <path d="M198 1280l64-48h140"/>
            <path d="M110 370l92 92" opacity="0.7"/>
            <path d="M286 310l84 62" opacity="0.65"/>
            <path d="M250 710l70 48" opacity="0.7"/>
            <path d="M320 900l76 54" opacity="0.6"/>
            <path d="M40 200h70" opacity="0.55"/>
            <path d="M18 760h54" opacity="0.5"/>
            <rect x="188" y="248" width="46" height="28" rx="3" opacity="0.55"/>
            <rect x="96" y="548" width="58" height="22" rx="3" opacity="0.5"/>
            <rect x="230" y="868" width="52" height="24" rx="3" opacity="0.5"/>
        </g>
        <g class="landing-circuit-gold landing-circuit-signal" fill="none" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round">
            <path d="M40 86h96l28 28v64"/>
            <path d="M132 178h88l24-24h72"/>
            <path d="M64 388h118l36 36"/>
            <path d="M148 702h132l28-28h84"/>
            <path d="M92 944h108l40 40h96"/>
            <path d="M56 1184h150l34-34"/>
            <circle cx="16" cy="48" r="3.4" fill="currentColor"/>
            <circle cx="236" cy="228" r="3.1" fill="currentColor"/>
            <circle cx="500" cy="188" r="2.9" fill="currentColor"/>
            <circle cx="22" cy="292" r="2.9" fill="currentColor"/>
            <circle cx="264" cy="492" r="3" fill="currentColor"/>
            <circle cx="470" cy="492" r="2.8" fill="currentColor"/>
            <circle cx="28" cy="640" r="2.9" fill="currentColor"/>
            <circle cx="298" cy="768" r="2.8" fill="currentColor"/>
            <circle cx="476" cy="764" r="3" fill="currentColor"/>
            <circle cx="268" cy="960" r="2.8" fill="currentColor"/>
            <circle cx="36" cy="1088" r="2.9" fill="currentColor"/>
            <circle cx="402" cy="1232" r="2.8" fill="currentColor"/>
            <circle class="landing-circuit-pulse" cx="40" cy="86" r="4.2" fill="none"/>
            <circle class="landing-circuit-pulse" cx="148" cy="702" r="4" fill="none" style="animation-delay: 1.15s"/>
            <circle class="landing-circuit-pulse" cx="92" cy="944" r="4" fill="none" style="animation-delay: 2.3s"/>
        </g>
    </svg>

    {{-- Circuit traces — right side --}}
    <svg class="landing-circuit landing-circuit-right" viewBox="0 0 560 1400" preserveAspectRatio="xMaxYMid slice" xmlns="http://www.w3.org/2000/svg">
        <g class="landing-circuit-traces" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">
            <path d="M544 58h-168l-52 52v128"/>
            <path d="M496 58v88h-118"/>
            <path d="M324 238h-96l-40-40h-128"/>
            <path d="M404 128l-64 64v112"/>
            <path d="M538 302h-128l-68 68h-86"/>
            <path d="M482 302v108l-50 50h-148"/>
            <path d="M526 440h-92l-44 44h-120"/>
            <path d="M382 530l-78-78h-164l-50 50"/>
            <path d="M532 650h-176l-44-44h-112"/>
            <path d="M472 650v128h-210"/>
            <path d="M512 830h-140l-56-56h-132"/>
            <path d="M440 830v96h-168"/>
            <path d="M350 990l-58-58h-128l-38 38"/>
            <path d="M524 1098h-188l-42 42h-96"/>
            <path d="M488 1098v120h-176"/>
            <path d="M362 1290l-64-48h-140"/>
            <path d="M450 380l-92 92" opacity="0.7"/>
            <path d="M274 320l-84 62" opacity="0.65"/>
            <path d="M310 720l-70 48" opacity="0.7"/>
            <path d="M240 910l-76 54" opacity="0.6"/>
            <path d="M520 210h-70" opacity="0.55"/>
            <path d="M542 770h-54" opacity="0.5"/>
            <rect x="326" y="258" width="46" height="28" rx="3" opacity="0.55"/>
            <rect x="406" y="558" width="58" height="22" rx="3" opacity="0.5"/>
            <rect x="278" y="878" width="52" height="24" rx="3" opacity="0.5"/>
        </g>
        <g class="landing-circuit-gold landing-circuit-signal" fill="none" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round">
            <path d="M520 96h-96l-28 28v64"/>
            <path d="M428 188h-88l-24-24h-72"/>
            <path d="M496 398h-118l-36 36"/>
            <path d="M412 712h-132l-28-28h-84"/>
            <path d="M468 954h-108l-40 40h-96"/>
            <path d="M504 1194h-150l-34-34"/>
            <circle cx="544" cy="58" r="3.4" fill="currentColor"/>
            <circle cx="324" cy="238" r="3.1" fill="currentColor"/>
            <circle cx="60" cy="198" r="2.9" fill="currentColor"/>
            <circle cx="538" cy="302" r="2.9" fill="currentColor"/>
            <circle cx="296" cy="502" r="3" fill="currentColor"/>
            <circle cx="90" cy="502" r="2.8" fill="currentColor"/>
            <circle cx="532" cy="650" r="2.9" fill="currentColor"/>
            <circle cx="262" cy="778" r="2.8" fill="currentColor"/>
            <circle cx="84" cy="774" r="3" fill="currentColor"/>
            <circle cx="292" cy="970" r="2.8" fill="currentColor"/>
            <circle cx="524" cy="1098" r="2.9" fill="currentColor"/>
            <circle cx="158" cy="1242" r="2.8" fill="currentColor"/>
            <circle class="landing-circuit-pulse" cx="520" cy="96" r="4.2" fill="none" style="animation-delay: 0.6s"/>
            <circle class="landing-circuit-pulse" cx="412" cy="712" r="4" fill="none" style="animation-delay: 1.7s"/>
            <circle class="landing-circuit-pulse" cx="468" cy="954" r="4" fill="none" style="animation-delay: 2.8s"/>
        </g>
    </svg>
</div>
