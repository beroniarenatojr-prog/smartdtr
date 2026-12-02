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

    {{-- Second circuit board — left, drifting the other way --}}
    <svg class="landing-circuit landing-circuit-left landing-circuit-back" viewBox="0 0 560 1400" preserveAspectRatio="xMinYMid slice" xmlns="http://www.w3.org/2000/svg">
        <g class="landing-circuit-traces" fill="none" stroke="currentColor" stroke-width="1.15" stroke-linecap="round" stroke-linejoin="round">
            <path d="M30 20h150l40 40v90"/>
            <path d="M90 20v70h130l24 24"/>
            <path d="M220 154h110l36-36h80"/>
            <path d="M40 250h120l48 48h100"/>
            <path d="M110 250v100l40 40h130"/>
            <path d="M18 430h150l32 32h90"/>
            <path d="M190 560l70-70h140l40 40"/>
            <path d="M50 680h160l36-36h100"/>
            <path d="M130 680v110h180"/>
            <path d="M24 860h150l50-50h120"/>
            <path d="M160 980l60-60h140l30 30"/>
            <path d="M40 1120h170l40 40h90"/>
            <path d="M200 1260l70-50h120"/>
            <path d="M300 90v120h90"/>
            <path d="M340 400h140v80"/>
            <path d="M280 760h160l28 28"/>
            <rect x="250" y="180" width="44" height="24" rx="3" opacity="0.5"/>
            <rect x="120" y="740" width="52" height="20" rx="3" opacity="0.45"/>
            <rect x="300" y="1040" width="48" height="22" rx="3" opacity="0.45"/>
        </g>
        <g class="landing-circuit-gold landing-circuit-signal landing-circuit-signal-fast" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
            <path d="M30 20h150l40 40"/>
            <path d="M40 250h120l48 48"/>
            <path d="M50 680h160l36-36"/>
            <path d="M24 860h150l50-50"/>
            <path d="M280 760h160l28 28"/>
            <path d="M40 1120h170l40 40"/>
            <circle cx="30" cy="20" r="3" fill="currentColor"/>
            <circle cx="220" cy="154" r="2.8" fill="currentColor"/>
            <circle cx="190" cy="560" r="2.8" fill="currentColor"/>
            <circle cx="310" cy="790" r="2.7" fill="currentColor"/>
            <circle cx="160" cy="980" r="2.8" fill="currentColor"/>
            <circle cx="390" cy="1210" r="2.7" fill="currentColor"/>
            <circle class="landing-circuit-pulse" cx="90" cy="90" r="4" fill="none" style="animation-delay: 0.4s"/>
            <circle class="landing-circuit-pulse" cx="130" cy="680" r="4" fill="none" style="animation-delay: 1.6s"/>
            <circle class="landing-circuit-pulse" cx="40" cy="1120" r="4" fill="none" style="animation-delay: 2.5s"/>
        </g>
    </svg>

    {{-- Second circuit board — right, drifting the other way --}}
    <svg class="landing-circuit landing-circuit-right landing-circuit-back" viewBox="0 0 560 1400" preserveAspectRatio="xMaxYMid slice" xmlns="http://www.w3.org/2000/svg">
        <g class="landing-circuit-traces" fill="none" stroke="currentColor" stroke-width="1.15" stroke-linecap="round" stroke-linejoin="round">
            <path d="M530 30h-150l-40 40v90"/>
            <path d="M470 30v70h-130l-24 24"/>
            <path d="M340 164h-110l-36-36h-80"/>
            <path d="M520 260h-120l-48 48h-100"/>
            <path d="M450 260v100l-40 40h-130"/>
            <path d="M542 440h-150l-32 32h-90"/>
            <path d="M370 570l-70-70h-140l-40 40"/>
            <path d="M510 690h-160l-36-36h-100"/>
            <path d="M430 690v110h-180"/>
            <path d="M536 870h-150l-50-50h-120"/>
            <path d="M400 990l-60-60h-140l-30 30"/>
            <path d="M520 1130h-170l-40 40h-90"/>
            <path d="M360 1270l-70-50h-120"/>
            <path d="M260 100v120h-90"/>
            <path d="M220 410h-140v80"/>
            <path d="M280 770h-160l-28 28"/>
            <rect x="266" y="190" width="44" height="24" rx="3" opacity="0.5"/>
            <rect x="388" y="750" width="52" height="20" rx="3" opacity="0.45"/>
            <rect x="212" y="1050" width="48" height="22" rx="3" opacity="0.45"/>
        </g>
        <g class="landing-circuit-gold landing-circuit-signal landing-circuit-signal-fast" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
            <path d="M530 30h-150l-40 40"/>
            <path d="M520 260h-120l-48 48"/>
            <path d="M510 690h-160l-36-36"/>
            <path d="M536 870h-150l-50-50"/>
            <path d="M280 770h-160l-28 28"/>
            <path d="M520 1130h-170l-40 40"/>
            <circle cx="530" cy="30" r="3" fill="currentColor"/>
            <circle cx="340" cy="164" r="2.8" fill="currentColor"/>
            <circle cx="370" cy="570" r="2.8" fill="currentColor"/>
            <circle cx="250" cy="800" r="2.7" fill="currentColor"/>
            <circle cx="400" cy="990" r="2.8" fill="currentColor"/>
            <circle cx="170" cy="1220" r="2.7" fill="currentColor"/>
            <circle class="landing-circuit-pulse" cx="470" cy="100" r="4" fill="none" style="animation-delay: 0.9s"/>
            <circle class="landing-circuit-pulse" cx="430" cy="690" r="4" fill="none" style="animation-delay: 1.9s"/>
            <circle class="landing-circuit-pulse" cx="520" cy="1130" r="4" fill="none" style="animation-delay: 2.9s"/>
        </g>
    </svg>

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
            <path d="M8 150h96l34 34v72"/>
            <path d="M210 40v86h140l28 28"/>
            <path d="M320 110h150v64"/>
            <path d="M12 510h150l28-28h80"/>
            <path d="M240 600v88h130l22 22"/>
            <path d="M360 470h120v70"/>
            <path d="M70 980h110l46 46v60"/>
            <path d="M300 1040h150l30-30"/>
            <path d="M110 370l92 92" opacity="0.7"/>
            <path d="M286 310l84 62" opacity="0.65"/>
            <path d="M250 710l70 48" opacity="0.7"/>
            <path d="M320 900l76 54" opacity="0.6"/>
            <path d="M40 200h70" opacity="0.55"/>
            <path d="M18 760h54" opacity="0.5"/>
            <rect x="188" y="248" width="46" height="28" rx="3" opacity="0.55"/>
            <rect x="96" y="548" width="58" height="22" rx="3" opacity="0.5"/>
            <rect x="230" y="868" width="52" height="24" rx="3" opacity="0.5"/>
            <rect x="360" y="140" width="42" height="22" rx="3" opacity="0.45"/>
            <rect x="168" y="1024" width="50" height="20" rx="3" opacity="0.45"/>
        </g>
        <g class="landing-circuit-gold landing-circuit-signal" fill="none" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round">
            <path d="M40 86h96l28 28v64"/>
            <path d="M132 178h88l24-24h72"/>
            <path d="M64 388h118l36 36"/>
            <path d="M148 702h132l28-28h84"/>
            <path d="M92 944h108l40 40h96"/>
            <path d="M56 1184h150l34-34"/>
            <path d="M8 150h96l34 34"/>
            <path d="M240 600v88h130"/>
            <path d="M70 980h110l46 46"/>
            <path d="M320 110h150"/>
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
            <circle class="landing-circuit-pulse" cx="240" cy="600" r="4" fill="none" style="animation-delay: 0.8s"/>
            <circle class="landing-circuit-pulse" cx="320" cy="110" r="4" fill="none" style="animation-delay: 1.9s"/>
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
            <path d="M552 160h-96l-34 34v72"/>
            <path d="M350 50v86h-140l-28 28"/>
            <path d="M240 120h-150v64"/>
            <path d="M548 520h-150l-28-28h-80"/>
            <path d="M320 610v88h-130l-22 22"/>
            <path d="M200 480h-120v70"/>
            <path d="M490 990h-110l-46 46v60"/>
            <path d="M260 1050h-150l-30-30"/>
            <path d="M450 380l-92 92" opacity="0.7"/>
            <path d="M274 320l-84 62" opacity="0.65"/>
            <path d="M310 720l-70 48" opacity="0.7"/>
            <path d="M240 910l-76 54" opacity="0.6"/>
            <path d="M520 210h-70" opacity="0.55"/>
            <path d="M542 770h-54" opacity="0.5"/>
            <rect x="326" y="258" width="46" height="28" rx="3" opacity="0.55"/>
            <rect x="406" y="558" width="58" height="22" rx="3" opacity="0.5"/>
            <rect x="278" y="878" width="52" height="24" rx="3" opacity="0.5"/>
            <rect x="158" y="150" width="42" height="22" rx="3" opacity="0.45"/>
            <rect x="342" y="1034" width="50" height="20" rx="3" opacity="0.45"/>
        </g>
        <g class="landing-circuit-gold landing-circuit-signal" fill="none" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round">
            <path d="M520 96h-96l-28 28v64"/>
            <path d="M428 188h-88l-24-24h-72"/>
            <path d="M496 398h-118l-36 36"/>
            <path d="M412 712h-132l-28-28h-84"/>
            <path d="M468 954h-108l-40 40h-96"/>
            <path d="M504 1194h-150l-34-34"/>
            <path d="M552 160h-96l-34 34"/>
            <path d="M320 610v88h-130"/>
            <path d="M490 990h-110l-46 46"/>
            <path d="M240 120h-150"/>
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
            <circle class="landing-circuit-pulse" cx="320" cy="610" r="4" fill="none" style="animation-delay: 0.35s"/>
            <circle class="landing-circuit-pulse" cx="240" cy="120" r="4" fill="none" style="animation-delay: 1.45s"/>
        </g>
    </svg>
</div>
