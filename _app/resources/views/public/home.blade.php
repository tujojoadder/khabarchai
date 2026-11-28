<!doctype html>
<html lang="bn">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="KhabarChai">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="format-detection" content="telephone=no">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/app-icon-v2-192.png') }}">
    @if (file_exists(public_path('manifest.json')))
        <link rel="manifest" href="{{ asset('manifest.json') }}">
    @endif
    @php
        $seo['robots'] = $seo['robots'] ?? 'index, follow, max-image-preview:large';
    @endphp
    @include('shared.seo')
    <meta name="theme-color" content="#e95b20">
    <link rel="icon" href="{{ asset('assets/images/favicon-v2.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@600;700;800&family=Hind+Siliguri:wght@400;500;600&display=swap"
        media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@600;700;800&family=Hind+Siliguri:wght@400;500;600&display=swap">
    </noscript>
    <style>
        @font-face {
            font-family: Bangla;
            src: url("{{ asset('assets/user/fonts/SolaimanLipi.ttf') }}");
            font-display: swap
        }

        :root {
            --ink: #11291c;
            --ink-2: #1b3d2a;
            --leaf: #2e7d4f;
            --lime: #d6ee7e;
            --orange: #e95b20;
            --orange-d: #cf430c;
            --sage: #f2f6ec;
            --muted: #52645a;
            --line: #d9e3d0;
            --r-lg: 28px;
            --ease: cubic-bezier(.2, .8, .2, 1);
            --header-h: 84px;
            --font-body: "Hind Siliguri", Bangla, system-ui, sans-serif;
            --font-display: "Anek Bangla", "Hind Siliguri", Bangla, system-ui, sans-serif
        }

        * {
            box-sizing: border-box
        }

        html {
            scroll-padding-top: calc(var(--header-h) + 12px)
        }

        @media (prefers-reduced-motion:no-preference) {
            html {
                scroll-behavior: smooth
            }
        }

        body {
            margin: 0;
            background: var(--sage);
            color: var(--ink);
            font: 400 17px/1.8 var(--font-body);
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility
        }

        a {
            color: inherit;
            text-decoration: none
        }

        h1,
        h2,
        h3,
        p {
            margin: 0
        }

        h1,
        h2,
        h3 {
            font-family: var(--font-display);
            font-weight: 700;
            line-height: 1.3;
            text-wrap: balance
        }

        img {
            max-width: 100%;
            display: block
        }

        .wrap {
            max-width: 1200px;
            margin: auto;
            padding: 0 32px
        }

        .ico {
            width: 20px;
            height: 20px;
            flex: none
        }

        .site-header {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(242, 246, 236, .82);
            -webkit-backdrop-filter: blur(14px);
            backdrop-filter: blur(14px);
            transition: background .3s, box-shadow .3s
        }

        .site-header.is-stuck {
            background: rgba(255, 255, 255, .9);
            box-shadow: 0 1px 0 var(--line), 0 12px 28px -20px rgba(17, 41, 28, .35)
        }

        .header {
            height: var(--header-h);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            position: relative
        }

        .logo {
            width: 240px;
            height: auto
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 16px
        }

        .nav a {
            padding: 8px 16px;
            border-radius: 999px;
            transition: background .25s, color .25s
        }

        .nav a:not(.login):hover {
            background: rgba(17, 41, 28, .07)
        }

        .nav .login {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-left: 10px;
            padding: 10px 22px;
            background: var(--orange-d);
            color: #fff;
            box-shadow: 0 10px 20px -12px rgba(207, 67, 12, .8)
        }

        .nav .login .ico {
            width: 18px;
            height: 18px;
            transition: transform .3s var(--ease)
        }

        .nav .login:hover {
            background: #b83a08
        }

        .nav .login:hover .ico {
            transform: scale(1.15) rotate(-8deg)
        }

        .menu-toggle {
            display: none;
            width: 46px;
            height: 46px;
            padding: 0;
            border-radius: 14px;
            border: 1px solid var(--line);
            background: #fff;
            cursor: pointer;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 5px
        }

        .menu-toggle span {
            display: block;
            width: 20px;
            height: 2px;
            border-radius: 2px;
            background: var(--ink);
            transition: transform .3s var(--ease), opacity .2s
        }

        .menu-toggle[aria-expanded="true"] span:nth-child(1) {
            transform: translateY(7px) rotate(45deg)
        }

        .menu-toggle[aria-expanded="true"] span:nth-child(2) {
            opacity: 0
        }

        .menu-toggle[aria-expanded="true"] span:nth-child(3) {
            transform: translateY(-7px) rotate(-45deg)
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 14px 28px;
            border-radius: 999px;
            border: 1.5px solid transparent;
            font-size: 17px;
            font-weight: 500;
            line-height: 1.5;
            transition: transform .3s var(--ease), background .25s, color .25s, border-color .25s, box-shadow .3s
        }

        .btn .ico {
            transition: transform .35s var(--ease)
        }

        .btn:hover .ico {
            transform: scale(1.15) rotate(-8deg)
        }

        .btn-primary {
            background: var(--orange-d);
            color: #fff;
            box-shadow: 0 14px 28px -14px rgba(207, 67, 12, .8)
        }

        .btn-primary:hover {
            background: #b83a08;
            transform: translateY(-2px);
            box-shadow: 0 18px 30px -14px rgba(207, 67, 12, .9)
        }

        .btn-ghost {
            background: #fff;
            border-color: var(--leaf);
            color: var(--ink-2)
        }

        .btn-ghost:hover {
            background: var(--leaf);
            border-color: var(--leaf);
            color: #fff
        }

        .btn-light {
            background: #fff;
            color: var(--ink)
        }

        .btn-light:hover {
            background: var(--lime);
            transform: translateY(-2px)
        }

        .hero {
            padding: clamp(28px, 4vw, 64px) 0 clamp(44px, 6vw, 80px)
        }

        .hero-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.02fr) minmax(0, .98fr);
            gap: clamp(36px, 4vw, 72px);
            align-items: center
        }

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 6px 18px 6px 12px;
            border-radius: 999px;
            background: var(--lime);
            border: 1px solid rgba(17, 41, 28, .1);
            font-size: 14.5px;
            line-height: 1.6;
            color: var(--ink)
        }

        .pill .ico {
            width: 18px;
            height: 18px;
            color: var(--ink-2)
        }

        .pill b {
            font-weight: 600;
            margin-left: 2px;
            padding: 0 12px;
            border-radius: 99px;
            background: var(--orange-d);
            color: #fff
        }

        .hero h1 {
            font-size: clamp(2.2rem, 4.3vw, 3.6rem);
            line-height: 1.3;
            margin: 22px 0 20px
        }

        .hero h1 .line {
            display: block
        }

        .hero h1 .c-green {
            color: #1f7a45
        }

        .hero h1 .c-orange {
            color: var(--orange-d)
        }

        .hero h1 .mark {
            padding: 0 6px;
            margin: 0 -6px;
            background: linear-gradient(var(--lime), var(--lime)) 0 92%/100% 40% no-repeat;
            -webkit-box-decoration-break: clone;
            box-decoration-break: clone;
            animation: mark-in .9s var(--ease) 1s both
        }

        .hero-lead {
            max-width: 33em;
            color: var(--muted);
            font-size: clamp(17px, 1.5vw, 19px)
        }

        .hero-lead b {
            font-weight: 600
        }

        .hero-lead .c-orange {
            color: var(--orange-d)
        }

        .hero-lead .c-green {
            color: #1f7a45
        }

        .cta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 30px
        }

        .micro {
            list-style: none;
            padding: 0;
            margin: 26px 0 0;
            display: flex;
            flex-wrap: wrap;
            gap: 6px 22px;
            color: var(--muted);
            font-size: 14.5px
        }

        .micro li {
            display: flex;
            align-items: center;
            gap: 8px
        }

        .micro .ico {
            width: 24px;
            height: 24px;
            padding: 5px;
            border-radius: 50%;
            background: #dff1e4;
            color: #1f6b43
        }

        .micro li:nth-child(1) .ico {
            background: #ffe5d6;
            color: #c2410c
        }

        .micro li:nth-child(3) .ico {
            background: #fff0b3;
            color: #8a6a00
        }

        .hero-visual {
            position: relative;
            padding-bottom: 34px
        }

        .hero-visual::before {
            content: "";
            position: absolute;
            left: 24px;
            right: -18px;
            top: 24px;
            bottom: 12px;
            background: var(--lime);
            border-radius: var(--r-lg);
            transform: rotate(3.5deg)
        }

        .hero-visual::after {
            content: "";
            position: absolute;
            left: -26px;
            top: -26px;
            width: 96px;
            height: 96px;
            border-radius: 50%;
            background: var(--orange)
        }

        .photo {
            position: relative;
            z-index: 1;
            margin: 0;
            border-radius: var(--r-lg);
            overflow: hidden;
            aspect-ratio: 11/10;
            background: var(--ink-2);
            box-shadow: 0 34px 60px -34px rgba(17, 41, 28, .6)
        }

        .photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: 50% 45%;
            animation: settle 1.8s var(--ease) both
        }

        .note {
            position: absolute;
            z-index: 2;
            left: -14px;
            bottom: 0;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 22px 12px 12px;
            background: #fff;
            border-radius: 18px;
            text-align: left;
            box-shadow: 0 22px 36px -20px rgba(17, 41, 28, .5);
            translate: calc(var(--px, 0) * -.8px) calc(var(--py, 0) * -.8px);
            transition: translate .6s var(--ease);
            animation: note-in .8s var(--ease) 1.2s both
        }

        .note-icon {
            width: 44px;
            height: 44px;
            flex: none;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: var(--lime)
        }

        .note-icon svg {
            width: 22px;
            height: 22px
        }

        .note-icon path {
            stroke-dasharray: 24;
            stroke-dashoffset: 0;
            animation: draw .6s ease 1.7s both
        }

        .note strong,
        .note small {
            display: block
        }

        .note strong {
            font-weight: 600;
            line-height: 1.5
        }

        .note small {
            font-size: 13px;
            line-height: 1.5;
            color: var(--muted)
        }

        .chip {
            position: absolute;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px 8px 12px;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.5;
            box-shadow: 0 14px 26px -14px rgba(17, 41, 28, .55);
            animation: chip-in .6s var(--ease) 1.5s both, bob 5s ease-in-out 2.2s infinite alternate
        }

        .chip .ico {
            width: 18px;
            height: 18px
        }

        .chip-tag {
            top: 20px;
            right: -14px;
            background: #ffd54a;
            color: var(--ink)
        }

        .chip-pin {
            top: 40%;
            left: -18px;
            background: var(--orange-d);
            color: #fff;
            animation-delay: 1.7s, 2.6s
        }

        .rise {
            animation: rise .8s var(--ease) both;
            animation-delay: calc(var(--i, 0) * 80ms)
        }

        @keyframes rise {
            from {
                opacity: 0;
                transform: translateY(22px)
            }

            to {
                opacity: 1;
                transform: none
            }
        }

        @keyframes settle {
            from {
                transform: scale(1.12)
            }

            to {
                transform: scale(1)
            }
        }

        @keyframes note-in {
            from {
                opacity: 0;
                transform: translateX(-26px)
            }

            to {
                opacity: 1;
                transform: none
            }
        }

        @keyframes chip-in {
            from {
                opacity: 0;
                transform: scale(.7)
            }

            to {
                opacity: 1;
                transform: none
            }
        }

        @keyframes bob {
            from {
                translate: 0 0
            }

            to {
                translate: 0 -7px
            }
        }

        @keyframes mark-in {
            from {
                background-size: 0% 40%
            }

            to {
                background-size: 100% 40%
            }
        }

        @keyframes draw {
            from {
                stroke-dashoffset: 24
            }

            to {
                stroke-dashoffset: 0
            }
        }

        .perks {
            padding-bottom: clamp(36px, 5vw, 56px)
        }

        .perks-band {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px
        }

        .perk {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px 22px;
            border-radius: 22px;
            background: #ffeadb;
            transition: transform .35s var(--ease), box-shadow .35s
        }

        .perk:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 30px -20px rgba(17, 41, 28, .5)
        }

        .perk-icon {
            width: 52px;
            height: 52px;
            flex: none;
            display: grid;
            place-items: center;
            border-radius: 16px;
            background: #fff;
            color: #c2410c;
            transition: transform .4s var(--ease)
        }

        .perk-shop {
            background: #dff1e4
        }

        .perk-pickup {
            background: #f3f9c9
        }

        .perk:hover .perk-icon {
            transform: rotate(-6deg) scale(1.06)
        }

        .perk-shop .perk-icon {
            color: #1f6b43
        }

        .perk-pickup .perk-icon {
            color: #566810
        }

        .perk-icon svg {
            width: 28px;
            height: 28px
        }

        .perk strong,
        .perk small {
            display: block
        }

        .perk strong {
            font-weight: 600;
            font-size: 17.5px;
            line-height: 1.5
        }

        .perk small {
            font-size: 14px;
            line-height: 1.5;
            color: var(--muted)
        }

        .how {
            padding-bottom: clamp(36px, 5vw, 56px)
        }

        .how-panel {
            position: relative;
            overflow: hidden;
            background: var(--ink);
            color: #f1f6ea;
            border-radius: 24px;
            padding: clamp(24px, 3.6vw, 40px)
        }

        .how-panel::before {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(rgba(214, 238, 126, .16) 1.2px, transparent 1.5px) 0 0/26px 26px;
            -webkit-mask: linear-gradient(115deg, transparent 35%, #000);
            mask: linear-gradient(115deg, transparent 35%, #000);
            pointer-events: none
        }

        .how-panel>* {
            position: relative
        }

        .how h2 {
            font-size: clamp(1.5rem, 2.7vw, 2.1rem);
            color: #fff;
            max-width: 16em
        }

        .steps {
            --gap: 32px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: var(--gap);
            margin-top: clamp(22px, 3vw, 30px)
        }

        .step {
            position: relative
        }

        .step-badge {
            position: relative;
            z-index: 1;
            width: 48px;
            height: 48px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: var(--lime);
            color: var(--ink);
            font: 700 18px/1 var(--font-display)
        }

        .step-body {
            margin-top: 14px
        }

        .step:nth-child(2) .step-badge {
            background: #ff8a4c
        }

        .step:nth-child(3) .step-badge {
            background: #ffd54a
        }

        .step h3 {
            font-size: 19px;
            margin-bottom: 4px;
            color: #fff
        }

        .step p {
            font-size: 15px;
            line-height: 1.7;
            color: #c3d3bd
        }

        .step:not(:last-child)::after {
            content: "";
            position: absolute;
            top: 23px;
            left: 60px;
            width: calc(100% + var(--gap) - 72px);
            height: 2px;
            background: linear-gradient(var(--lime), var(--lime)) left center/100% 100% no-repeat, rgba(255, 255, 255, .16);
            transition: background-size .9s var(--ease) calc(var(--d, 0s) + .35s)
        }

        .step:nth-child(2) {
            --d: .55s
        }

        .step:nth-child(3) {
            --d: 1.1s
        }

        .faq {
            padding-bottom: clamp(36px, 5vw, 56px)
        }

        .faq-grid {
            display: grid;
            grid-template-columns: .7fr 1.3fr;
            gap: clamp(24px, 5vw, 56px);
            align-items: start
        }

        .faq h2 {
            font-size: clamp(1.5rem, 2.7vw, 2.1rem);
            position: sticky;
            top: calc(var(--header-h) + 28px)
        }

        .faq-list {
            display: grid;
            gap: 12px
        }

        .faq details {
            padding: 0 22px;
            border-radius: 20px;
            background: #ffeadb;
            transition: box-shadow .3s
        }

        .faq details:nth-child(2) {
            background: #dff1e4
        }

        .faq details:nth-child(3) {
            background: #f3f9c9
        }

        .faq details[open] {
            box-shadow: 0 18px 30px -22px rgba(17, 41, 28, .55)
        }

        .faq summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 16px 0;
            cursor: pointer;
            list-style: none;
            font-size: 17px;
            font-weight: 600;
            line-height: 1.55
        }

        .faq summary::-webkit-details-marker {
            display: none
        }

        .plus {
            position: relative;
            width: 30px;
            height: 30px;
            flex: none;
            border-radius: 50%;
            border: 1.5px solid rgba(17, 41, 28, .22);
            background: #fff;
            transition: background .3s, border-color .3s, transform .45s var(--ease)
        }

        .plus::before,
        .plus::after {
            content: "";
            position: absolute;
            left: 50%;
            top: 50%;
            width: 10px;
            height: 2px;
            margin: -1px 0 0 -5px;
            border-radius: 2px;
            background: var(--ink);
            transition: transform .4s var(--ease), background .3s
        }

        .plus::after {
            transform: rotate(90deg)
        }

        .faq summary:hover .plus {
            border-color: var(--ink)
        }

        .faq details[open] .plus {
            background: var(--ink);
            border-color: var(--ink);
            transform: rotate(180deg)
        }

        .faq details[open] .plus::before,
        .faq details[open] .plus::after {
            background: #fff
        }

        .faq details[open] .plus::after {
            transform: rotate(0)
        }

        .faq details p {
            max-width: 60ch;
            padding: 0 40px 18px 0;
            font-size: 15.5px;
            line-height: 1.75;
            color: var(--ink-2)
        }

        @supports (interpolate-size:allow-keywords) {
            :root {
                interpolate-size: allow-keywords
            }

            .faq details::details-content {
                block-size: 0;
                overflow: clip;
                transition: block-size .4s var(--ease), content-visibility .4s allow-discrete
            }

            .faq details[open]::details-content {
                block-size: auto
            }
        }

        .cta {
            padding-bottom: clamp(32px, 4vw, 48px)
        }

        .cta-panel {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: clamp(22px, 3.4vw, 34px) clamp(24px, 4vw, 44px);
            background: var(--orange-d);
            color: #fff;
            border-radius: 24px
        }

        .cta-panel::before {
            content: "";
            position: absolute;
            right: -120px;
            top: -150px;
            width: 380px;
            height: 380px;
            border-radius: 50%;
            background: repeating-radial-gradient(circle, transparent 0 30px, rgba(255, 255, 255, .14) 30px 32px);
            pointer-events: none
        }

        .cta-panel::after {
            content: "";
            position: absolute;
            right: -34px;
            bottom: -72px;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: #ffd54a;
            pointer-events: none
        }

        .cta-panel>* {
            position: relative;
            z-index: 1
        }

        .cta h2 {
            font-size: clamp(1.4rem, 2.6vw, 2rem)
        }

        .cta p {
            margin-top: 2px;
            font-size: 16px;
            color: #ffe9de
        }

        .cta .btn {
            flex: none;
            padding: 12px 24px
        }

        .footer {
            position: relative;
            margin-top: 4px;
            padding: 40px 0 22px;
            background: var(--ink);
            color: #d7e4d1;
            border-radius: 32px 32px 0 0;
            overflow: hidden
        }

        .footer::before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--lime) 0 33.4%, var(--orange) 33.4% 66.7%, #ffd54a 66.7%)
        }

        .footer-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 28px
        }

        .footer-logo {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 16px;
            background: #fff
        }

        .footer-logo img {
            width: 128px;
            height: auto
        }

        .footer p {
            margin-top: 12px;
            font-size: 15px;
            line-height: 1.7;
            color: #b9ccb5
        }

        .footer-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 10px
        }

        .footer-nav a {
            padding: 9px 20px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, .22);
            font-size: 15px;
            color: #eaf3e4;
            transition: background .25s, color .25s, border-color .25s, transform .3s var(--ease)
        }

        .footer-nav a:hover {
            background: var(--lime);
            border-color: var(--lime);
            color: var(--ink);
            transform: translateY(-2px)
        }

        .footer-nav .footer-cta {
            background: var(--orange-d);
            border-color: var(--orange-d);
            color: #fff
        }

        .footer-nav .footer-cta:hover {
            background: #ffd54a;
            border-color: #ffd54a;
            color: var(--ink)
        }

        .footer small {
            display: block;
            margin-top: 28px;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, .12);
            font-size: 13px;
            color: #9fb5a6
        }

        .skip {
            position: absolute;
            left: -9999px
        }

        .skip:focus {
            left: 10px;
            top: 10px;
            background: #fff;
            padding: 8px 14px;
            border-radius: 8px;
            z-index: 60
        }

        a:focus-visible,
        button:focus-visible,
        summary:focus-visible {
            outline: 3px solid var(--orange-d);
            outline-offset: 4px;
            border-radius: 8px
        }

        .motion-ready .reveal {
            opacity: 0;
            transform: translateY(18px);
            transition: opacity .7s var(--ease), transform .8s var(--ease);
            transition-delay: var(--delay, 0ms)
        }

        .motion-ready .reveal.is-visible {
            opacity: 1;
            transform: none
        }

        .motion-ready .step .step-badge,
        .motion-ready .step .step-body {
            opacity: 0;
            transform: translateY(14px);
            transition: opacity .6s var(--ease), transform .7s var(--ease);
            transition-delay: var(--d, 0s)
        }

        .motion-ready .step.is-visible .step-badge,
        .motion-ready .step.is-visible .step-body {
            opacity: 1;
            transform: none
        }

        .motion-ready .step:not(.is-visible)::after {
            background-size: 0% 100%
        }

        @media (max-width:980px) {
            .hero-grid {
                grid-template-columns: 1fr
            }

            .hero-visual {
                max-width: 640px
            }

            .faq-grid {
                grid-template-columns: 1fr
            }

            .faq h2 {
                position: static
            }
        }

        @media (max-width:700px) {
            :root {
                --header-h: 68px
            }

            .wrap {
                padding: 0 20px
            }

            .logo {
                width: 190px
            }

            .menu-toggle {
                display: flex
            }

            .nav {
                position: absolute;
                top: calc(100% - 6px);
                left: 0;
                right: 0;
                flex-direction: column;
                align-items: stretch;
                gap: 2px;
                padding: 10px;
                background: #fff;
                border: 1px solid var(--line);
                border-radius: 20px;
                box-shadow: 0 26px 40px -22px rgba(17, 41, 28, .5);
                opacity: 0;
                visibility: hidden;
                transform: translateY(-8px);
                transition: opacity .25s, transform .3s var(--ease), visibility 0s .3s
            }

            .nav.is-open {
                opacity: 1;
                visibility: visible;
                transform: none;
                transition-delay: 0s
            }

            .nav a {
                padding: 13px 16px;
                border-radius: 12px
            }

            .nav .login {
                justify-content: center;
                margin: 6px 0 0
            }

            .hero h1 {
                font-size: 2.3rem
            }

            .cta-row .btn {
                flex: 1 1 auto;
                justify-content: center
            }

            .note {
                left: 8px
            }

            .hero-visual::before {
                right: -8px;
                left: 16px
            }

            .hero-visual::after {
                left: -10px;
                top: -14px;
                width: 60px;
                height: 60px
            }

            .chip {
                font-size: 12.5px;
                padding: 6px 12px 6px 9px
            }

            .chip-tag {
                right: -6px;
                top: 14px
            }

            .chip-pin {
                left: -8px
            }

            .note small {
                font-size: 12px
            }

            .perks-band {
                grid-template-columns: 1fr
            }

            .perk {
                padding: 16px 18px
            }

            .steps {
                --gap: 26px;
                grid-template-columns: 1fr;
                margin-top: 22px
            }

            .step {
                display: grid;
                grid-template-columns: 48px 1fr;
                gap: 0 16px
            }

            .step-body {
                margin-top: 2px
            }

            .step:not(:last-child)::after {
                top: 60px;
                left: 23px;
                width: 2px;
                height: calc(100% + var(--gap) - 72px);
                background: linear-gradient(var(--lime), var(--lime)) top center/100% 100% no-repeat, rgba(255, 255, 255, .16)
            }

            .motion-ready .step:not(.is-visible)::after {
                background-size: 100% 0%
            }

            .faq summary {
                font-size: 16.5px
            }

            .faq details p {
                padding-right: 0
            }

            .cta-panel {
                flex-direction: column;
                align-items: flex-start
            }

            .cta .btn {
                width: 100%;
                justify-content: center
            }

            .footer-top {
                flex-direction: column;
                align-items: flex-start
            }

            .footer {
                border-radius: 26px 26px 0 0
            }
        }

        @media (prefers-reduced-motion:reduce) {

            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important
            }
        }

        /* ===== Design refresh ===== */
        body {
            background:
                radial-gradient(900px 520px at 100% 0, rgba(214, 238, 126, .45), transparent 70%),
                radial-gradient(700px 480px at 0 38%, rgba(233, 91, 32, .08), transparent 70%),
                var(--sage)
        }

        .hero {
            position: relative;
            padding: clamp(32px, 5vw, 72px) 0 clamp(88px, 10vw, 132px)
        }

        .hero::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            background: radial-gradient(rgba(17, 41, 28, .13) 1.2px, transparent 1.6px) 0 0/28px 28px;
            -webkit-mask: radial-gradient(60% 70% at 85% 30%, #000, transparent 75%);
            mask: radial-gradient(60% 70% at 85% 30%, #000, transparent 75%);
            pointer-events: none
        }

        .pill {
            background: rgba(255, 255, 255, .85);
            border: 1px solid var(--line);
            box-shadow: 0 10px 24px -16px rgba(17, 41, 28, .45)
        }

        .hero h1 {
            font-size: clamp(2.4rem, 5vw, 4.1rem);
            letter-spacing: -.01em
        }

        .hero-lead {
            font-size: clamp(17px, 1.6vw, 20px)
        }

        .btn {
            padding: 15px 30px
        }

        .btn-primary {
            background: linear-gradient(135deg, #f26a2e, var(--orange-d));
            box-shadow: 0 18px 32px -16px rgba(207, 67, 12, .9), inset 0 1px 0 rgba(255, 255, 255, .25)
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #e95b20, #b83a08)
        }

        .btn-ghost {
            border-color: rgba(46, 125, 79, .45);
            background: rgba(255, 255, 255, .7)
        }

        .micro li {
            padding: 6px 14px 6px 8px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .75);
            border: 1px solid var(--line)
        }

        .hero-visual {
            padding-bottom: 0
        }

        .hero-visual::before {
            left: 30px;
            right: -22px;
            top: 30px;
            bottom: -18px;
            background: linear-gradient(145deg, var(--lime), #b9dc5a);
            border-radius: 40px;
            transform: rotate(4deg)
        }

        .hero-visual::after {
            width: 84px;
            height: 84px;
            left: -22px;
            top: -22px;
            background: radial-gradient(circle at 30% 30%, #ff8a4c, var(--orange));
            box-shadow: 0 18px 30px -14px rgba(233, 91, 32, .8)
        }

        .photo {
            aspect-ratio: 1/1;
            border-radius: 36px;
            border: 6px solid #fff;
            box-shadow: 0 50px 80px -40px rgba(17, 41, 28, .65)
        }

        .photo img {
            object-position: 50% 50%
        }

        .note {
            left: auto;
            bottom: auto;
            right: -16px;
            top: 26px;
            background: rgba(255, 255, 255, .88);
            -webkit-backdrop-filter: blur(12px);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, .9);
            animation-name: chip-in
        }

        .perks {
            position: relative;
            z-index: 3;
            margin-top: calc(-1 * clamp(44px, 5vw, 64px));
            padding-bottom: clamp(44px, 6vw, 72px)
        }

        .perk,
        .perk-shop,
        .perk-pickup {
            background: #fff;
            border: 1px solid var(--line);
            box-shadow: 0 28px 46px -32px rgba(17, 41, 28, .5)
        }

        .perk {
            padding: 22px 24px;
            border-radius: 24px
        }

        .perk-icon {
            width: 56px;
            height: 56px;
            border-radius: 18px;
            background: #ffeadb
        }

        .perk-shop .perk-icon {
            background: #dff1e4
        }

        .perk-pickup .perk-icon {
            background: #f3f9c9
        }

        .how-panel {
            border-radius: 32px;
            padding: clamp(28px, 4.4vw, 56px);
            background:
                radial-gradient(600px 300px at 100% 0, rgba(233, 91, 32, .22), transparent 70%),
                linear-gradient(160deg, #163523, var(--ink))
        }

        .how h2 {
            font-size: clamp(1.7rem, 3.2vw, 2.5rem)
        }

        .step-badge {
            width: 54px;
            height: 54px;
            box-shadow: 0 0 0 6px rgba(255, 255, 255, .08)
        }

        .step:not(:last-child)::after {
            top: 26px
        }

        .step h3 {
            font-size: 20px
        }

        .step p {
            font-size: 15.5px
        }

        .faq h2 {
            font-size: clamp(1.7rem, 3.2vw, 2.5rem)
        }

        .faq details,
        .faq details:nth-child(2),
        .faq details:nth-child(3) {
            background: #fff;
            border: 1px solid var(--line);
            border-left: 5px solid var(--orange);
            border-radius: 18px
        }

        .faq details:nth-child(2) {
            border-left-color: var(--leaf)
        }

        .faq details:nth-child(3) {
            border-left-color: #ffd54a
        }

        .faq details[open] {
            box-shadow: 0 22px 36px -26px rgba(17, 41, 28, .5)
        }

        .cta-panel {
            border-radius: 32px;
            padding: clamp(28px, 4vw, 48px) clamp(26px, 5vw, 56px);
            background: linear-gradient(120deg, #f26a2e, var(--orange-d) 55%, #b83a08)
        }

        .cta h2 {
            font-size: clamp(1.6rem, 3vw, 2.4rem)
        }

        .cta .btn {
            padding: 14px 28px
        }

        @media (max-width:980px) {
            .photo {
                aspect-ratio: 11/10
            }
        }

        @media (max-width:700px) {
            .hero h1 {
                font-size: 2.4rem
            }

            .hero {
                padding-bottom: 80px
            }

            .perks {
                margin-top: -36px
            }

            .note {
                right: 8px;
                top: 14px;
                padding: 8px 14px 8px 8px
            }

            .note-icon {
                width: 36px;
                height: 36px
            }

            .note small {
                display: none
            }

            .photo {
                border-width: 4px;
                border-radius: 28px
            }

            .micro li {
                font-size: 13.5px
            }

            .how-panel,
            .cta-panel {
                border-radius: 26px
            }
        }

        /* ===== Hero copy v2 ===== */
        .pill {
            padding: 7px 16px 7px 14px
        }

        .pill .dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #2fb463;
            box-shadow: 0 0 0 4px rgba(47, 180, 99, .2);
            animation: pulse 2s ease-in-out infinite
        }

        @keyframes pulse {
            50% {
                box-shadow: 0 0 0 8px rgba(47, 180, 99, 0)
            }
        }

        .hero h1 {
            margin: 24px 0 22px;
            line-height: 1.12
        }

        .hero h1 .line:not(.sub) {
            font-size: clamp(3rem, 6.6vw, 5.2rem);
            font-weight: 800
        }

        .hero h1 .sub {
            margin-top: 14px;
            font-family: var(--font-body);
            font-size: clamp(1.15rem, 2vw, 1.5rem);
            font-weight: 600;
            line-height: 1.5;
            color: var(--ink-2)
        }

        .squiggle {
            position: relative;
            display: inline-block;
            padding-bottom: 8px
        }

        .squiggle::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 12px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 60 12' preserveAspectRatio='none'%3E%3Cpath d='M0 6q7.5-8 15 0t15 0 15 0 15 0' fill='none' stroke='%23ffd54a' stroke-width='4' stroke-linecap='round'/%3E%3C/svg%3E") 0 0/100% 100% no-repeat;
            transform-origin: left;
            animation: mark-wipe .9s var(--ease) 1s both
        }

        @keyframes mark-wipe {
            from {
                transform: scaleX(0)
            }

            to {
                transform: scaleX(1)
            }
        }

        .cta-row {
            align-items: center;
            gap: 14px 22px;
            margin-top: 32px
        }

        .finder {
            display: flex;
            align-items: center;
            gap: 12px;
            width: min(100%, 500px);
            padding: 8px 8px 8px 22px;
            border-radius: 999px;
            background: #fff;
            border: 1px solid var(--line);
            box-shadow: 0 26px 44px -26px rgba(17, 41, 28, .55);
            transition: transform .3s var(--ease), box-shadow .3s
        }

        .finder:hover {
            transform: translateY(-3px);
            box-shadow: 0 32px 50px -26px rgba(207, 67, 12, .55)
        }

        .finder>.ico {
            width: 22px;
            height: 22px;
            color: var(--orange-d)
        }

        .finder-text {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: var(--muted);
            font-size: 16.5px
        }

        .finder-go {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 24px;
            border-radius: 999px;
            background: linear-gradient(135deg, #f26a2e, var(--orange-d));
            color: #fff;
            font-weight: 600;
            white-space: nowrap;
            box-shadow: 0 14px 24px -14px rgba(207, 67, 12, .9)
        }

        .finder-go .ico {
            width: 18px;
            height: 18px;
            transition: transform .3s var(--ease)
        }

        .finder:hover .finder-go .ico {
            transform: translateX(4px)
        }

        .link-how {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: var(--ink-2);
            padding: 8px 2px;
            border-bottom: 2px solid var(--lime)
        }

        .link-how .ico {
            width: 18px;
            height: 18px;
            animation: bob 1.6s ease-in-out infinite alternate
        }

        .link-how:hover {
            border-color: var(--orange-d)
        }

        @media (max-width:700px) {
            .hero h1 .line:not(.sub) {
                font-size: 2.9rem
            }
        }

        /* ===== Hero photo overlap fix ===== */
        .hero-visual {
            padding-bottom: 34px
        }

        .photo,
        .photo img {
            aspect-ratio: 1/1
        }

        .note {
            top: auto;
            left: auto;
            right: 22px;
            bottom: 0
        }

        @media (max-width:980px) {
            .photo {
                aspect-ratio: 1/1
            }
        }

        @media (max-width:700px) {
            .hero-visual {
                padding-bottom: 30px
            }

            .note {
                top: auto;
                right: 12px;
                bottom: 0;
                padding: 8px 16px 8px 8px
            }

            .note small {
                display: none
            }
        }

        /* ===== Compact "how" + mobile overflow fix ===== */
        main,
        body {
            overflow-x: clip
        }

        .how {
            padding-bottom: clamp(28px, 4vw, 44px)
        }

        .how-panel {
            border-radius: 24px;
            padding: clamp(20px, 3vw, 30px) clamp(22px, 3.4vw, 36px)
        }

        .how h2 {
            font-size: clamp(1.3rem, 2.3vw, 1.75rem)
        }

        .steps {
            --gap: 24px;
            margin-top: clamp(14px, 2vw, 20px)
        }

        .step-badge {
            width: 42px;
            height: 42px;
            font-size: 16px;
            box-shadow: 0 0 0 4px rgba(255, 255, 255, .08)
        }

        .step:not(:last-child)::after {
            top: 21px;
            left: 54px;
            width: calc(100% + var(--gap) - 66px)
        }

        .step-body {
            margin-top: 10px
        }

        .step h3 {
            font-size: 20.5px;
            margin-bottom: 2px
        }

        .step p {
            font-size: 14.5px;
            line-height: 1.6
        }

        @media (max-width:700px) {
            .hero-visual::before {
                right: -4px
            }

            .how-panel {
                padding: 20px 20px 22px;
                border-radius: 22px
            }

            .steps {
                --gap: 16px;
                margin-top: 14px
            }

            .step {
                grid-template-columns: 42px 1fr;
                gap: 0 14px
            }

            .step-body {
                margin-top: 0
            }

            .step:not(:last-child)::after {
                top: 48px;
                left: 20px;
                width: 2px;
                height: calc(100% + var(--gap) - 56px)
            }
        }

        /* ===== Hero final ===== */
        .hero {
            padding: clamp(24px, 4vw, 56px) 0 clamp(76px, 8vw, 112px)
        }

        .hero h1 {
            margin: 20px 0 18px
        }

        .hero h1 .line:not(.sub) {
            font-size: clamp(2.7rem, 5.2vw, 4.4rem);
            line-height: 1.15
        }

        .hero h1 .sub {
            margin-top: 12px;
            font-size: clamp(1.1rem, 1.8vw, 1.35rem)
        }

        .hero-lead {
            max-width: 30em;
            font-size: clamp(16.5px, 1.45vw, 18.5px);
            line-height: 1.8
        }

        .cta-row {
            margin-top: 26px
        }

        .micro {
            margin-top: 28px;
            gap: 8px 14px;
            align-items: center
        }

        .micro li {
            padding: 0;
            border: 0;
            background: none;
            gap: 8px;
            font-weight: 500;
            color: var(--ink-2)
        }

        .micro li:not(:last-child)::after {
            content: "";
            width: 22px;
            height: 2px;
            margin-left: 6px;
            border-radius: 2px;
            background: linear-gradient(90deg, var(--orange), transparent)
        }

        @media (max-width:700px) {
            .hero h1 .line:not(.sub) {
                font-size: 2.7rem
            }

            .micro {
                gap: 8px 10px
            }

            .micro li {
                font-size: 13.5px
            }

            .micro li:not(:last-child)::after {
                width: 12px;
                margin-left: 2px
            }
        }

        /* ===== Hero: image first on md/sm ===== */
        @media (max-width:980px) {
            .hero-visual {
                order: -1;
                width: 100%;
                margin: 0 auto 8px
            }
        }

        /* ===== PWA / app-like UI ===== */
        html {
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
            scroll-padding-top: calc(var(--header-h) + env(safe-area-inset-top, 0px) + 12px)
        }

        a,
        button,
        summary {
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation
        }

        .site-header {
            padding-top: env(safe-area-inset-top, 0px)
        }

        .wrap {
            padding-left: max(32px, env(safe-area-inset-left, 0px));
            padding-right: max(32px, env(safe-area-inset-right, 0px))
        }

        .menu-toggle {
            width: 48px;
            height: 48px
        }

        .nav a,
        .footer-nav a,
        .link-how {
            min-height: 44px;
            display: inline-flex;
            align-items: center
        }

        .faq summary {
            min-height: 56px
        }

        .btn:active,
        .footer-nav a:active,
        .perk:active {
            transform: scale(.97)
        }

        .dock {
            display: none;
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 45;
            padding: 10px max(16px, env(safe-area-inset-right, 0px)) calc(10px + env(safe-area-inset-bottom, 0px)) max(16px, env(safe-area-inset-left, 0px));
            background: rgba(255, 255, 255, .92);
            -webkit-backdrop-filter: blur(14px);
            backdrop-filter: blur(14px);
            border-top: 1px solid var(--line);
            box-shadow: 0 -14px 28px -22px rgba(17, 41, 28, .5);
            transform: translateY(110%);
            transition: transform .35s var(--ease)
        }

        .dock.is-on {
            transform: none
        }

        .dock .btn {
            width: 100%;
            justify-content: center
        }

        @media (max-width:700px) {
            .wrap {
                padding-left: max(20px, env(safe-area-inset-left, 0px));
                padding-right: max(20px, env(safe-area-inset-right, 0px))
            }

            .dock {
                display: block
            }

            .footer {
                padding-bottom: calc(24px + env(safe-area-inset-bottom, 0px))
            }
        }

        @media (display-mode: standalone) {
            body {
                overscroll-behavior-y: none;
                -webkit-user-select: none;
                user-select: none
            }

            .footer {
                padding-bottom: calc(24px + env(safe-area-inset-bottom, 0px))
            }
        }

        /* ===== App shell: tab bar + app bar ===== */
        .app-search {
            display: none
        }

        @media (max-width:700px) {

            .menu-toggle,
            .nav {
                display: none
            }

            .app-search {
                display: grid;
                place-items: center;
                width: 46px;
                height: 46px;
                border-radius: 50%;
                background: linear-gradient(135deg, #f26a2e, var(--orange-d));
                color: #fff;
                box-shadow: 0 12px 22px -12px rgba(207, 67, 12, .9);
                transition: transform .25s var(--ease)
            }

            .app-search:active {
                transform: scale(.92)
            }

            .perks-band {
                display: flex;
                gap: 12px;
                overflow-x: auto;
                scroll-snap-type: x mandatory;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                margin: 0 -20px;
                padding: 4px 20px 26px;
                scroll-padding: 0 20px
            }

            .perks-band::-webkit-scrollbar {
                display: none
            }

            .perk {
                flex: 0 0 82%;
                scroll-snap-align: start
            }

            .dock {
                display: grid;
                grid-template-columns: 1fr 1fr 1fr 1.35fr 1fr;
                align-items: center;
                gap: 4px;
                left: 12px;
                right: 12px;
                bottom: calc(10px + env(safe-area-inset-bottom, 0px));
                padding: 8px;
                border-radius: 26px;
                border: 1px solid rgba(217, 227, 208, .9);
                box-shadow: 0 20px 40px -18px rgba(17, 41, 28, .55);
                transform: none
            }

            .dock a {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 2px;
                min-height: 52px;
                border-radius: 18px;
                font-size: 12px;
                font-weight: 600;
                line-height: 1.3;
                color: var(--muted);
                transition: background .25s, color .25s, transform .2s var(--ease)
            }

            .dock a:active {
                transform: scale(.94)
            }

            .dock svg {
                width: 22px;
                height: 22px
            }

            .dock a.is-active {
                color: var(--ink);
                background: var(--sage)
            }

            .dock a.is-active svg {
                color: var(--orange-d)
            }

            .dock .tab-cta {
                flex-direction: row;
                gap: 5px;
                font-size: 14px;
                color: #fff;
                background: linear-gradient(135deg, #f26a2e, var(--orange-d));
                box-shadow: 0 12px 22px -12px rgba(207, 67, 12, .9)
            }

            .dock .tab-cta svg {
                width: 18px;
                height: 18px
            }

            .footer {
                padding-bottom: calc(24px + 92px + env(safe-area-inset-bottom, 0px))
            }
        }

        /* ===== Final UI polish ===== */
        :root {
            color-scheme: light;
            --section-gap: clamp(36px, 5vw, 60px)
        }

        ::selection {
            background: var(--lime);
            color: var(--ink)
        }

        p,
        li {
            text-wrap: pretty
        }

        /* consistent vertical rhythm */
        .perks {
            padding-bottom: var(--section-gap)
        }

        .how,
        .faq {
            padding-bottom: var(--section-gap)
        }

        .cta {
            padding-bottom: clamp(28px, 4vw, 44px)
        }

        /* cards: one border + hover language */
        .perk,
        .faq details {
            border: 1px solid var(--line)
        }

        .perk:hover {
            border-color: rgba(233, 91, 32, .35)
        }

        .faq details {
            transition: box-shadow .3s, border-color .3s, transform .3s var(--ease)
        }

        .faq details:hover {
            transform: translateY(-2px)
        }

        .faq details[open] {
            border-color: rgba(17, 41, 28, .18)
        }

        /* header: crisper edge + active link feel */
        .site-header {
            border-bottom: 1px solid transparent;
            transition: background .3s, box-shadow .3s, border-color .3s
        }

        .site-header.is-stuck {
            border-bottom-color: var(--line)
        }

        .nav a:not(.login) {
            color: var(--ink-2);
            font-weight: 500
        }

        /* buttons: unified focus + pressed states */
        .btn-primary:active {
            transform: translateY(0) scale(.98)
        }

        .btn-primary:focus-visible,
        .nav .login:focus-visible {
            outline-color: var(--ink);
            outline-offset: 3px
        }

        /* hero polish */
        .hero-copy {
            align-self: center
        }

        .hero-lead {
            color: #3f544a
        }

        .note strong {
            font-size: 16px
        }

        .photo {
            background: #fff
        }

        /* footer */
        .footer {
            padding: 44px 0 26px
        }

        .footer-nav a:focus-visible {
            outline-color: var(--lime)
        }

        /* tablet: align hero column, tidy perks */
        @media (max-width:980px) {
            .hero-copy {
                width: 100%;
                max-width: 640px;
                margin: 0 auto
            }

            .perks-band {
                gap: 12px
            }

            .perk {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
                padding: 20px
            }
        }

        /* phone: perks go back to icon-left swipe cards, calmer spacing */
        @media (max-width:700px) {
            .perk {
                flex-direction: row;
                align-items: center;
                gap: 14px;
                padding: 16px 18px
            }

            .hero-copy {
                max-width: none
            }

            .hero-lead {
                font-size: 16.5px
            }

            .cta-row {
                margin-top: 22px
            }

            .cta-row .btn {
                min-height: 52px
            }

            .cta-panel {
                gap: 18px
            }
        }

        @media (hover:none) {

            .perk:hover,
            .faq details:hover {
                transform: none
            }
        }

        /* ===== Login button ===== */
        .nav .signin {
            margin-left: 10px;
            padding: 9px 22px;
            border: 1.5px solid var(--leaf);
            color: var(--ink-2);
            font-weight: 600;
            background: rgba(255, 255, 255, .7);
            transition: background .25s, color .25s, border-color .25s
        }

        .nav .signin:hover {
            background: var(--leaf);
            border-color: var(--leaf);
            color: #fff
        }

        .nav .signin+.login {
            margin-left: 4px
        }

        @media (max-width:700px) {
            .app-search {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                width: auto;
                height: 44px;
                padding: 0 20px;
                border-radius: 999px;
                font-size: 15.5px;
                font-weight: 600;
                line-height: 1
            }

            .app-search .ico {
                width: 18px;
                height: 18px
            }
        }

        /* ===== No nested vertical scroll ===== */
        @media (max-width:700px) {
            .perks-band {
                overflow-y: hidden;
                overscroll-behavior: auto;
                touch-action: pan-x pan-y
            }
        }

        /* ===== Perks: stacked cards on phone (no scroll) ===== */
        @media (max-width:700px) {
            .perks-band {
                display: grid;
                grid-template-columns: 1fr;
                gap: 12px;
                overflow: visible;
                scroll-snap-type: none;
                margin: 0;
                padding: 0;
                scroll-padding: 0;
                touch-action: auto
            }

            .perk {
                flex: none;
                width: 100%;
                gap: 16px;
                padding: 16px 18px;
                border-left: 5px solid var(--orange);
                border-radius: 20px
            }

            .perk-shop {
                border-left-color: var(--leaf)
            }

            .perk-pickup {
                border-left-color: #ffd54a
            }

            .perk-icon {
                width: 52px;
                height: 52px
            }

            .perks {
                padding-bottom: 36px
            }
        }
    </style>
    @if (request()->routeIs('public.home'))
        <script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@graph'=>[
        ['@type'=>'Organization','@id'=>\App\Support\Seo::url().'#organization','name'=>'KhabarChai','url'=>\App\Support\Seo::url()],
        ['@type'=>'WebSite','@id'=>\App\Support\Seo::url().'#website','name'=>'KhabarChai','alternateName'=>['খাবার চাই','Khabar Chai'],'url'=>\App\Support\Seo::url(),'inLanguage'=>'bn-BD','publisher'=>['@id'=>\App\Support\Seo::url().'#organization']]
    ]], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
    @endif
    @stack('schema')
</head>

<body><a class="skip" href="#main">মূল বিষয়বস্তুতে যান</a>
    <header class="site-header">
        <div class="wrap">
            <div class="header">
                <a href="{{ route('public.home') }}" aria-label="KhabarChai হোম"><img class="logo"
                        src="{{ asset('assets/images/home-logo-v2.png') }}" alt="KhabarChai" width="948"
                        height="280"></a>
                <a class="app-search"
                    href="{{ \Illuminate\Support\Facades\Route::has('user.login') ? route('user.login') : route('user.home') }}"><svg
                        class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4" />
                        <path d="M4 20c1.5-4 4.5-6 8-6s6.5 2 8 6" />
                    </svg><span>লগ ইন</span></a>
                <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="home-nav"
                    aria-label="মেনু খুলুন"><span></span><span></span><span></span></button>
                <nav class="nav" id="home-nav" aria-label="প্রধান নেভিগেশন">
                    <a href="{{ route('policy.terms') }}">শর্তাবলী</a>
                    <a href="#how-it-works">যেভাবে কাজ করে</a>
                    <a href="#questions">প্রশ্ন ও উত্তর</a>

                    <a class="login" href="{{ route('user.home') }}">লগইন
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="8" r="4" />
                            <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" />
                        </svg></a>
                </nav>
            </div>
        </div>
    </header>
    <main id="main">
        <section class="hero" id="home">
            <div class="wrap hero-grid">
                <div class="hero-copy">
                    <span class="pill rise" style="--i:0"><span class="dot" aria-hidden="true"></span>আপনার বাজেটের
                        বন্ধু <b>KhabarChai</b></span>
                    <h1><span class="line rise" style="--i:1"><span class="c-green">ভালো খাবার।</span></span><span
                            class="line rise" style="--i:2"><span class="c-orange squiggle">কম
                                খরচ।</span></span><span class="line sub rise" style="--i:3">প্রতিদিন, আপনার
                            কাছেই।</span></h1>
                    <p class="hero-lead rise" style="--i:4">ব্যস্ত জীবনে—কাছের দোকানের বাড়তি
                        ভালো খাবার খুঁজুন <b class="c-orange">সাশ্রয়ী দামে</b>। আপনার সাশ্রয় হোক, <b
                            class="c-green">খাবারের অপচয়ও কমুক</b>।</p>
                    <div class="cta-row rise" style="--i:5">
                        <a class="btn btn-primary" href="{{ route('user.home') }}">খাবার খুঁজুন
                            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m20 20-3.5-3.5" />
                            </svg></a>

                    </div>
                </div>
                <div class="hero-visual">
                    <figure class="photo"><img src="{{ asset('assets/images/home-pickup.webp') }}" width="1200"
                            height="900" fetchpriority="high"
                            alt="দোকান থেকে takeaway bag সংগ্রহ করছেন দুই শিক্ষার্থী">
                    </figure>
                    <div class="note"><span class="note-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="m5 12.5 4.5 4.5L19 7.5" />
                            </svg></span>
                        <div><strong>বুক করুন। সংগ্রহ করুন।</strong><small>সাশ্রয় আপনার, ভালো উদ্যোগ সবার।</small>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section class="perks">
            <div class="wrap">
                <div class="perks-band" aria-label="KhabarChai-এর সুবিধা">
                    <div class="perk perk-student"><span class="perk-icon" aria-hidden="true"><svg
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 9 9-5 9 5-9 5-9-5Z" />
                                <path d="M6 11v6c4 3 8 3 12 0v-6M21 9v7" />
                            </svg></span>
                        <div><strong>ছাত্র ও মেসের জীবনের জন্য</strong><small>প্রতিদিনের বাজেটে একটু স্বস্তি</small>
                        </div>
                    </div>
                    <div class="perk perk-shop"><span class="perk-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path
                                    d="M4 10v10h16V10M3 10l2-6h14l2 6M3 10c0 3 4 3 4 0 0 3 5 3 5 0 0 3 5 3 5 0 0 3 4 3 4 0M9 20v-6h6v6" />
                            </svg></span>
                        <div><strong>কাছের দোকানের অফার</strong><small>আপনার লোকেশনে খাবারের খোঁজ</small></div>
                    </div>
                    <div class="perk perk-pickup"><span class="perk-icon" aria-hidden="true"><svg
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 8h14l1 13H4L5 8Z" />
                                <path d="M9 8V6a3 3 0 0 1 6 0v2M9 14l2 2 4-4" />
                            </svg></span>
                        <div><strong>দোকান থেকে নিজে সংগ্রহ</strong><small>নির্ধারিত সময়ে সহজ pickup</small></div>
                    </div>
                </div>
            </div>
        </section>
        <section class="how" id="how-it-works">
            <div class="wrap">
                <div class="how-panel">
                    <div class="section-head">
                        <h2>সহজ তিন ধাপে আপনার খাবার।</h2>
                    </div>
                    <div class="steps">
                        <article class="step"><span class="step-badge" aria-hidden="true">০১</span>
                            <div class="step-body">
                                <h3>লোকেশন দিন</h3>
                                <p>লগইন করে লোকেশন বেছে নিন। কাছের খাবারের অফার দেখুন।</p>
                            </div>
                        </article>
                        <article class="step"><span class="step-badge" aria-hidden="true">০২</span>
                            <div class="step-body">
                                <h3>খাবার বুক করুন</h3>
                                <p>দাম ও সংগ্রহের সময় দেখে বাছুন। দেখানো অগ্রিম টাকা দিন।</p>
                            </div>
                        </article>
                        <article class="step"><span class="step-badge" aria-hidden="true">০৩</span>
                            <div class="step-body">
                                <h3>সংগ্রহ করে নিন</h3>
                                <p>সময়মতো দোকানে pickup code দেখান। বাকি মূল্য দিয়ে খাবার নিন।</p>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>
        <section class="faq" id="questions">
            <div class="wrap faq-grid">
                <h2>কিছু প্রশ্নের উত্তর।</h2>
                <div class="faq-list">
                    <details>
                        <summary>এটি কি শুধু ছাত্রদের জন্য?<span class="plus" aria-hidden="true"></span></summary>
                        <p>সবাই ব্যবহার করতে পারেন। ছাত্র, মেসে থাকা মানুষ এবং সাশ্রয়ে খাবার খুঁজছেন এমন সবার কথা ভেবেই
                            KhabarChai।</p>
                    </details>
                    <details>
                        <summary>বাড়তি খাবার বলতে কী বোঝায়?<span class="plus" aria-hidden="true"></span></summary>
                        <p>দোকানে বিক্রির জন্য তৈরি ভালো খাবার কখনো বাড়তি থেকে যায়। সেই খাবারের অফার খুঁজে পেতে
                            সাহায্য করে
                            KhabarChai। অফার অনুযায়ী খাবার ও প্রাপ্যতা বদলাবে।</p>
                    </details>
                    <details>
                        <summary>ডেলিভারি আছে? কত টাকা আগে দিতে হবে?<span class="plus" aria-hidden="true"></span>
                        </summary>
                        <p>বর্তমানে খাবার নিজে দোকান থেকে সংগ্রহ করতে হয়। Checkout-এ অগ্রিম, বাকি টাকা ও প্রযোজ্য
                            charge
                            দেখানো হবে। বুক করার আগে বিবরণ, ঠিকানা ও সংগ্রহের সময় দেখুন।</p>
                    </details>
                </div>
            </div>
        </section>
        <section class="cta">
            <div class="wrap">
                <div class="cta-panel">
                    <div>
                        <h2>পরের বেলাটা সাশ্রয়ে হোক।</h2>
                        <p>ভালো খাবার বেছে নিন। অপচয় কমাতে পাশে থাকুন। </p>
                    </div>
                    <a class="btn btn-light" href="{{ route('user.home') }}">কাছের খাবার দেখুন
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21Z" />
                            <circle cx="12" cy="9.5" r="2.5" />
                        </svg></a>
                </div>
            </div>
        </section>
    </main>
    <footer class="footer">
        <div class="wrap">
            <div class="footer-top">
                <div><a class="footer-logo" href="{{ route('public.home') }}"><img
                            src="{{ asset('assets/images/home-logo-v2.png') }}" alt="KhabarChai" width="948"
                            height="280" loading="lazy"></a>
                    <p>সাশ্রয়ে ভালো খাবার, অপচয় কমানোর অঙ্গীকার।</p>
                </div>
                <nav class="footer-nav" aria-label="ফুটার নেভিগেশন"><a href="#how-it-works">যেভাবে কাজ করে</a><a
                        href="#questions">প্রশ্ন ও উত্তর</a><a href="{{ route('policy.terms') }}">Terms &amp;
                        Conditions</a><a href="{{ route('policy.refund') }}">Return &amp; Refund Policy</a><a
                        href="{{ route('policy.privacy') }}">Privacy Policy</a><a
                        href="{{ route('policy.delivery') }}">Delivery Policy</a><a class="footer-cta"
                        href="{{ route('user.home') }}">খাবার খুঁজুন</a></nav>
            </div>

        </div>
    </footer>
    <div class="dock" role="navigation" aria-label="অ্যাপ নেভিগেশন">
        <a href="{{ route('policy.terms') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M7 3h7l5 5v13H7z" />
                <path d="M14 3v5h5M10 13h6M10 17h6" />
            </svg><span>শর্তাবলী</span></a>
        <a href="#how-it-works" data-spy="how-it-works"><svg viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01" />
            </svg><span>যেভাবে</span></a>
        <a href="#questions" data-spy="questions"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 .9-1 1.7M12 17h.01" />
            </svg><span>প্রশ্ন</span></a>
        <a class="tab-cta" href="{{ route('user.home') }}"><svg viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <circle cx="11" cy="11" r="7" />
                <path d="m20 20-3.5-3.5" />
            </svg><span>খুঁজুন</span></a>
        <a href="#home" data-spy="home" class="is-active" aria-current="true"><svg viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path d="M3 11.5 12 4l9 7.5M5 10v10h5v-6h4v6h5V10" />
            </svg><span>হোম</span></a>
    </div>
    <script>
        (function() {
            var tabs = document.querySelectorAll('.dock a[data-spy]');
            if (!tabs.length || !('IntersectionObserver' in window)) return;
            var map = {};
            tabs.forEach(function(a) {
                map[a.getAttribute('data-spy')] = a;
            });
            var io = new IntersectionObserver(function(entries) {
                entries.forEach(function(e) {
                    if (!e.isIntersecting) return;
                    tabs.forEach(function(a) {
                        a.classList.remove('is-active');
                        a.removeAttribute('aria-current');
                    });
                    var a = map[e.target.id];
                    if (a) {
                        a.classList.add('is-active');
                        a.setAttribute('aria-current', 'true');
                    }
                });
            }, {
                rootMargin: '-40% 0px -55% 0px'
            });
            Object.keys(map).forEach(function(id) {
                var el = document.getElementById(id);
                if (el) io.observe(el);
            });
        })();
    </script>
    <script>
        (function() {
            var root = document.documentElement;

            var header = document.querySelector('.site-header');
            if (header) {
                var onScroll = function() {
                    header.classList.toggle('is-stuck', window.scrollY > 8);
                };
                onScroll();
                window.addEventListener('scroll', onScroll, {
                    passive: true
                });
            }

            var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
            if ((reduce && reduce.matches) || !('IntersectionObserver' in window)) return;

            var observer;
            try {
                observer = new IntersectionObserver(function(entries) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, {
                    threshold: 0.12
                });
                document.querySelectorAll('.perks-band, .how .section-head, .step, .faq h2, .faq details, .cta-panel')
                    .forEach(function(element, index) {
                        if (!element.classList.contains('step')) {
                            element.classList.add('reveal');
                            if (element.tagName === 'DETAILS') {
                                var siblings = Array.prototype.indexOf.call(element.parentNode.children, element);
                                element.style.setProperty('--delay', siblings * 90 + 'ms');
                            }
                        }
                        observer.observe(element);
                    });
                root.classList.add('motion-ready');
                if (reduce && reduce.addEventListener) reduce.addEventListener('change', function(event) {
                    if (event.matches) {
                        root.classList.remove('motion-ready');
                        observer.disconnect();
                    }
                });
            } catch (error) {
                root.classList.remove('motion-ready');
                if (observer) observer.disconnect();
            }

            var visual = document.querySelector('.hero-visual');
            var fine = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)');
            if (visual && fine && fine.matches) {
                var frame;
                visual.addEventListener('pointermove', function(event) {
                    var box = visual.getBoundingClientRect();
                    var x = (event.clientX - box.left) / box.width - 0.5;
                    var y = (event.clientY - box.top) / box.height - 0.5;
                    cancelAnimationFrame(frame);
                    frame = requestAnimationFrame(function() {
                        visual.style.setProperty('--px', (x * 16).toFixed(1));
                        visual.style.setProperty('--py', (y * 12).toFixed(1));
                    });
                });
                visual.addEventListener('pointerleave', function() {
                    visual.style.setProperty('--px', 0);
                    visual.style.setProperty('--py', 0);
                });
            }
        })();
    </script>
    <script>
        (function() {
            var button = document.querySelector('.menu-toggle');
            var nav = document.getElementById('home-nav');
            if (!button || !nav) return;

            function setOpen(open) {
                button.setAttribute('aria-expanded', String(open));
                button.setAttribute('aria-label', open ? 'মেনু বন্ধ করুন' : 'মেনু খুলুন');
                nav.classList.toggle('is-open', open);
            }
            button.addEventListener('click', function() {
                setOpen(button.getAttribute('aria-expanded') !== 'true');
            });
            nav.addEventListener('click', function(event) {
                if (event.target.closest('a')) setOpen(false);
            });
            document.addEventListener('click', function(event) {
                if (!nav.contains(event.target) && !button.contains(event.target)) setOpen(false);
            });
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
                    setOpen(false);
                    button.focus();
                }
            });
            var media = window.matchMedia('(min-width: 701px)');
            if (media.addEventListener) media.addEventListener('change', function() {
                setOpen(false);
            });
        })();
    </script><noscript>
        <style>
            @media(max-width:700px) {
                .menu-toggle {
                    display: none
                }

                .header {
                    flex-wrap: wrap;
                    height: auto;
                    padding: 14px 0
                }

                .nav {
                    position: static;
                    visibility: visible;
                    opacity: 1;
                    transform: none;
                    box-shadow: none;
                    border: 0;
                    padding: 0;
                    width: 100%;
                    flex-direction: row;
                    flex-wrap: wrap;
                    background: transparent
                }
            }
        </style>
    </noscript>
</body>

</html>
