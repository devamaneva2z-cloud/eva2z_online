<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EVA2Z — GPS Vehicle Intelligence</title>

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* -----------------------------------------------
   FLUID TYPE SYSTEM
   Base font scales from 17px (mobile) ? 19px (desktop)
   via clamp so everything stays proportional.
   All sizes defined once as multipliers of that base.
   ----------------------------------------------- */


        .feat-icon i {
            font-size: 22px;
            color: var(--cyan);
        }

        .vn-icon i {
            font-size: 18px;
            color: var(--sub);
        }

        .check-mark i {
            color: var(--green);
        }

        .nf-icon i {
            font-size: 50px;
            color: var(--danger);
        }

        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        :root {
            /* colours */
            --bg: #04080f;
            --surface: #080e18;
            --card: #0b1422;
            --border: #162033;
            --border2: #1e3050;
            --cyan: #00d4ff;
            --cyan2: #00ffcc;
            --orange: #ff6b2b;
            --text: #ddeeff;
            --sub: #7a9bbf;
            --danger: #ff3d5a;
            --green: #00e87a;
            --radius: 16px;
        }

        /* Fluid root: 17px on 375px screen ? 19px on 1440px screen */
        html {
            font-size: clamp(17px, 1.2vw + 12.5px, 19px);
            scroll-behavior: smooth;
        }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Outfit', sans-serif;
            font-weight: 400;
            line-height: 1.65;
            overflow-x: hidden;
            min-height: 100vh;
            font-size: 1rem;
            /* = html root, scales with it */
        }

        /* grid bg */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(0, 212, 255, .025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 212, 255, .025) 1px, transparent 1px);
            background-size: 48px 48px;
            pointer-events: none;
            z-index: 0;
        }

        /* -- NAV --------------------------------------- */
        nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 99;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 5%;
            height: 70px;
            background: rgba(4, 8, 15, .9);
            backdrop-filter: blur(24px);
            border-bottom: 1px solid var(--border);
        }

        .logo {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(1.7rem, 2.2vw, 2.2rem);
            letter-spacing: .12em;
            background: linear-gradient(90deg, var(--cyan), var(--cyan2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
            align-items: center
        }

        .nav-links a {
            color: var(--sub);
            text-decoration: none;
            font-size: clamp(.9rem, 1.1vw, 1rem);
            font-weight: 500;
            letter-spacing: .03em;
            transition: color .2s;
        }

        .nav-links a:hover {
            color: var(--cyan)
        }

        .nav-btn {
            background: var(--cyan);
            color: var(--bg);
            padding: .5rem 1.3rem;
            border-radius: 8px;
            font-size: clamp(.88rem, 1vw, .95rem);
            font-weight: 700;
            text-decoration: none;
            transition: opacity .2s;
            white-space: nowrap;
        }

        .nav-btn:hover {
            opacity: .85
        }

        /* hamburger */
        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
            background: none;
            border: none;
            padding: .4rem;
        }

        .hamburger span {
            display: block;
            width: 24px;
            height: 2px;
            background: var(--text);
            border-radius: 2px;
            transition: all .3s
        }

        .mobile-menu {
            display: none;
            position: fixed;
            top: 70px;
            left: 0;
            right: 0;
            z-index: 98;
            background: rgba(4, 8, 15, .97);
            backdrop-filter: blur(24px);
            border-bottom: 1px solid var(--border);
            padding: 1.6rem 5%;
            flex-direction: column;
            gap: 1rem;
        }

        .mobile-menu.open {
            display: flex
        }

        .mobile-menu a {
            color: var(--text);
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: 500;
            padding: .5rem 0;
            border-bottom: 1px solid var(--border);
        }

        .mobile-menu .nav-btn {
            text-align: center;
            border-radius: 8px;
            margin-top: .4rem;
            border: none
        }

        /* -- HERO + LOOKUP COMBINED -------------------- */
        .hero-lookup {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 7rem 5% 3rem;
            position: relative;
            overflow: hidden;
            background: radial-gradient(ellipse 90% 70% at 50% 0%, rgba(0, 212, 255, .07) 0%, transparent 55%),
                var(--bg);
        }

        .hl-glow1 {
            position: absolute;
            width: min(600px, 60vw);
            height: min(600px, 60vw);
            right: -10%;
            top: -10%;
            background: radial-gradient(circle, rgba(0, 212, 255, .07) 0%, transparent 70%);
            pointer-events: none;
        }

        .hl-glow2 {
            position: absolute;
            width: 400px;
            height: 400px;
            left: -5%;
            bottom: -10%;
            background: radial-gradient(circle, rgba(255, 107, 43, .05) 0%, transparent 70%);
            pointer-events: none;
        }

        .hl-inner {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2rem;
        }

        /* branding block */
        .hl-brand {
            text-align: center;
        }

        .hl-brand h1 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(3rem, 7vw, 6rem);
            line-height: .95;
            letter-spacing: .05em;
            margin: 1rem 0 .8rem;
        }

        .hl-sub {
            color: var(--sub);
            font-size: clamp(1rem, 1.2vw, 1.12rem);
            max-width: 520px;
            margin: 0 auto;
            line-height: 1.7;
        }

        /* search card — now the hero centrepiece */
        .search-card {
            width: 100%;
            background: var(--card);
            border: 1px solid var(--border2);
            border-radius: 22px;
            padding: 2.6rem 2.4rem;
            box-shadow: 0 0 80px rgba(0, 212, 255, .07), 0 30px 60px rgba(0, 0, 0, .4);
        }

        .search-label {
            font-size: clamp(.85rem, .9vw, .95rem);
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--sub);
            margin-bottom: 1.1rem;
            display: block;
            text-align: center;
        }

        .search-row {
            display: flex;
            gap: 1rem
        }

        .vn-wrap {
            flex: 1;
            position: relative
        }

        .vn-icon {
            position: absolute;
            left: 1.1rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.3rem;
            pointer-events: none
        }

        input.vn {
            width: 100%;
            background: rgba(255, 255, 255, .05);
            border: 2px solid var(--border2);
            border-radius: 12px;
            color: var(--text);
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(1.3rem, 1.8vw, 1.7rem);
            letter-spacing: .14em;
            padding: 1rem 1rem 1rem 3.4rem;
            outline: none;
            transition: border-color .25s, box-shadow .25s;
            text-transform: uppercase;
        }

        input.vn::placeholder {
            color: rgba(255, 255, 255, .15);
            font-family: 'Outfit', sans-serif;
            font-size: 1rem;
            letter-spacing: .02em
        }

        input.vn:focus {
            border-color: var(--cyan);
            box-shadow: 0 0 0 4px rgba(0, 212, 255, .12)
        }

        input.vn.err {
            border-color: var(--danger);
            box-shadow: 0 0 0 4px rgba(255, 61, 90, .12)
        }

        button.search-btn {
            background: var(--cyan);
            color: var(--bg);
            border: none;
            border-radius: 12px;
            font-family: 'Outfit', sans-serif;
            font-size: clamp(.95rem, 1.1vw, 1.05rem);
            font-weight: 700;
            padding: 1rem 2.2rem;
            cursor: pointer;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: .6rem;
            transition: transform .2s, box-shadow .2s, opacity .2s;
            box-shadow: 0 4px 20px rgba(0, 212, 255, .3);
        }

        button.search-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 32px rgba(0, 212, 255, .5)
        }

        button.search-btn:disabled {
            opacity: .5;
            cursor: not-allowed
        }

        .hint {
            font-size: clamp(.85rem, .9vw, .9rem);
            color: var(--sub);
            margin-top: 1rem;
            line-height: 1.6;
            text-align: center;
        }

        .hint kbd {
            background: rgba(255, 255, 255, .07);
            border: 1px solid var(--border2);
            border-radius: 5px;
            padding: 2px 8px;
            font-family: monospace;
            font-size: .9em;
            color: var(--text);
        }

        /* stats strip inside hero */
        .hl-stats {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0;
            background: rgba(255, 255, 255, .03);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: .9rem 1.5rem;
            width: 100%;
        }

        .hls-item {
            flex: 1;
            text-align: center;
            display: flex;
            flex-direction: column;
            gap: 3px
        }

        .hls-n {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(1.4rem, 2vw, 1.9rem);
            letter-spacing: .04em;
            color: var(--cyan);
        }

        .hls-l {
            font-size: clamp(.75rem, .8vw, .82rem);
            color: var(--sub);
            letter-spacing: .04em
        }

        .hls-div {
            width: 1px;
            background: var(--border);
            align-self: stretch;
            margin: 0 .5rem
        }

        /* radar removed — no longer needed */
        .hero-right {
            display: none
        }

        /* loader */
        .loader {
            display: none;
            flex-direction: column;
            align-items: center;
            gap: .9rem;
            padding: 1.5rem;
            color: var(--sub);
            font-size: clamp(.9rem, 1vw, 1rem);
            width: 100%
        }

        .loader.on {
            display: flex
        }

        .loader-bar {
            width: 240px;
            height: 3px;
            background: var(--border);
            border-radius: 3px;
            overflow: hidden
        }

        .loader-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--cyan), var(--cyan2));
            animation: load 1.2s ease infinite;
            width: 40%
        }

        @keyframes load {
            0% {
                transform: translateX(-100%)
            }

            100% {
                transform: translateX(360%)
            }
        }

        .loader-dots {
            display: flex;
            gap: .5rem
        }

        .loader-dots span {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--cyan);
            opacity: .3;
            animation: dot 1.2s ease infinite
        }

        .loader-dots span:nth-child(2) {
            animation-delay: .2s
        }

        .loader-dots span:nth-child(3) {
            animation-delay: .4s
        }

        @keyframes dot {

            0%,
            80%,
            100% {
                opacity: .3
            }

            40% {
                opacity: 1
            }
        }

        /* result inside hero */
        #result {
            display: none;
            text-align: left;
            width: 100%
        }

        /* -- SHARED TYPOGRAPHY & BUTTONS -------------- */
        .pill {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            background: rgba(0, 212, 255, .08);
            border: 1px solid rgba(0, 212, 255, .22);
            color: var(--cyan);
            font-size: clamp(.7rem, .75vw, .8rem);
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            padding: .4rem 1rem;
            border-radius: 100px;
            margin-bottom: 1.2rem;
        }

        .pill-dot {
            width: 7px;
            height: 7px;
            background: var(--cyan);
            border-radius: 50%;
            animation: blink 1.6s ease infinite
        }

        @keyframes blink {

            0%,
            100% {
                opacity: 1
            }

            50% {
                opacity: .15
            }
        }

        h1 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(3rem, 7vw, 6rem);
            line-height: .93;
            letter-spacing: .05em;
        }

        h1 .hl {
            background: linear-gradient(135deg, var(--cyan) 0%, var(--cyan2) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .9rem 2.1rem;
            border-radius: 10px;
            font-size: clamp(.95rem, 1.1vw, 1.05rem);
            font-weight: 600;
            text-decoration: none;
            transition: transform .2s, box-shadow .2s;
            cursor: pointer;
            border: none;
        }

        .btn-main {
            background: var(--cyan);
            color: var(--bg);
            box-shadow: 0 0 30px rgba(0, 212, 255, .25)
        }

        .btn-main:hover {
            transform: translateY(-2px);
            box-shadow: 0 0 50px rgba(0, 212, 255, .5)
        }

        .btn-ghost {
            background: transparent;
            border: 1px solid var(--border2);
            color: var(--text)
        }

        .btn-ghost:hover {
            border-color: var(--cyan);
            background: rgba(0, 212, 255, .05)
        }

        /* -- SECTIONS ---------------------------------- */
        section {
            padding: 5rem 5%;
            position: relative;
            z-index: 1
        }

        .sec-tag {
            font-size: clamp(.72rem, .8vw, .82rem);
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--cyan);
            margin-bottom: .9rem;
        }

        .sec-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(2rem, 3.5vw, 3.4rem);
            letter-spacing: .04em;
            margin-bottom: .9rem;
        }

        .sec-sub {
            color: var(--sub);
            max-width: 520px;
            font-size: clamp(1rem, 1.1vw, 1.1rem);
            line-height: 1.72;
            margin-bottom: 3rem;
        }

        /* -- FEATURES ---------------------------------- */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
            gap: 1.5rem
        }

        .feat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 2rem;
            position: relative;
            overflow: hidden;
            transition: border-color .3s, transform .3s;
        }

        .feat-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--cyan), transparent);
            opacity: 0;
            transition: opacity .3s
        }

        .feat-card:hover {
            border-color: rgba(0, 212, 255, .3);
            transform: translateY(-4px)
        }

        .feat-card:hover::after {
            opacity: 1
        }

        .feat-icon {
            font-size: 1.8rem;
            width: 54px;
            height: 54px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 212, 255, .08);
            border-radius: 12px;
            margin-bottom: 1.1rem
        }

        .feat-card h3 {
            font-size: clamp(1rem, 1.1vw, 1.15rem);
            font-weight: 700;
            margin-bottom: .5rem
        }

        .feat-card p {
            font-size: clamp(.9rem, 1vw, 1rem);
            color: var(--sub);
            line-height: 1.65
        }

        .found-card {
            background: var(--card);
            border: 1px solid rgba(0, 212, 255, .18);
            border-radius: 22px;
            overflow: hidden;
            animation: slideIn .45s cubic-bezier(.22, 1, .36, 1);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px)
            }

            to {
                opacity: 1;
                transform: translateY(0)
            }
        }

        .card-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            padding: 1.7rem 2.2rem;
            background: linear-gradient(90deg, rgba(0, 212, 255, .08), rgba(0, 255, 204, .04));
            border-bottom: 1px solid var(--border);
        }

        .reg-label {
            font-size: clamp(.75rem, .82vw, .85rem);
            color: var(--sub);
            letter-spacing: .1em;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .vn-display {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(2rem, 3vw, 2.8rem);
            letter-spacing: .14em;
            color: var(--cyan);
            text-shadow: 0 0 30px rgba(0, 212, 255, .45);
        }

        .gps-badge {
            display: flex;
            align-items: center;
            gap: .5rem;
            padding: .5rem 1.1rem;
            border-radius: 100px;
            font-size: clamp(.78rem, .84vw, .88rem);
            font-weight: 700;
            letter-spacing: .06em;
        }

        .gps-on {
            background: rgba(0, 232, 122, .1);
            border: 1px solid rgba(0, 232, 122, .25);
            color: var(--green)
        }

        .gps-off {
            background: rgba(255, 61, 90, .1);
            border: 1px solid rgba(255, 61, 90, .25);
            color: var(--danger)
        }

        .gps-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
            animation: blink 1.4s ease infinite
        }

        .data-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1px;
            background: var(--border);
            border-bottom: 1px solid var(--border);
        }

        .data-cell {
            background: var(--card);
            padding: 1.2rem 1.6rem;
            transition: background .15s
        }

        .data-cell:hover {
            background: rgba(0, 212, 255, .03)
        }

        .dc-label {
            font-size: clamp(.74rem, .8vw, .82rem);
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--sub);
            margin-bottom: .38rem;
        }

        .dc-val {
            font-size: clamp(.95rem, 1.05vw, 1.05rem);
            font-weight: 600;
            color: var(--text);
            word-break: break-word;
        }

        .dc-warn {
            color: #ffb020
        }

        .dc-ok {
            color: var(--green)
        }

        .loc-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            padding: 1.5rem 2.2rem;
            border-bottom: 1px solid var(--border);
        }

        .loc-left {
            display: flex;
            align-items: center;
            gap: 1rem
        }

        .loc-pin {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            background: rgba(0, 212, 255, .1);
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .loc-name {
            font-weight: 600;
            font-size: clamp(1rem, 1.15vw, 1.15rem)
        }

        .loc-coords {
            font-size: clamp(.8rem, .88vw, .9rem);
            color: var(--sub);
            margin-top: 3px;
            font-family: monospace
        }

        .loc-right {
            text-align: right
        }

        .loc-speed {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(1.8rem, 2.4vw, 2.4rem);
            letter-spacing: .06em;
            color: var(--cyan);
        }

        .loc-speed-l {
            font-size: clamp(.75rem, .82vw, .84rem);
            color: var(--sub);
            letter-spacing: .06em;
            text-transform: uppercase
        }

        .map-btn {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            margin-top: .5rem;
            color: var(--cyan);
            font-size: clamp(.85rem, .95vw, .95rem);
            font-weight: 600;
            text-decoration: none;
            padding: .45rem 1rem;
            border: 1px solid rgba(0, 212, 255, .22);
            border-radius: 8px;
            transition: background .2s;
        }

        .map-btn:hover {
            background: rgba(0, 212, 255, .08)
        }

        .card-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .6rem;
            padding: 1.1rem 2.2rem;
            font-size: clamp(.82rem, .9vw, .92rem);
            color: var(--sub);
        }

        .demo-tag {
            background: rgba(255, 107, 43, .1);
            border: 1px solid rgba(255, 107, 43, .25);
            color: var(--orange);
            font-size: clamp(.74rem, .8vw, .8rem);
            font-weight: 700;
            letter-spacing: .06em;
            padding: .3rem .85rem;
            border-radius: 6px;
        }

        .notfound-card {
            background: rgba(255, 61, 90, .05);
            border: 1px solid rgba(255, 61, 90, .2);
            border-radius: 22px;
            padding: 3.5rem;
            text-align: center;
            animation: slideIn .4s ease;
        }

        .nf-icon {
            font-size: 3.5rem;
            margin-bottom: .9rem
        }

        .nf-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(1.6rem, 2.2vw, 2.2rem);
            letter-spacing: .06em;
            color: var(--danger);
            margin-bottom: .55rem;
        }

        .nf-msg {
            font-size: clamp(.95rem, 1.05vw, 1.05rem);
            color: var(--sub)
        }

        .nf-retry {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            margin-top: 1.5rem;
            background: rgba(255, 61, 90, .1);
            border: 1px solid rgba(255, 61, 90, .25);
            color: var(--danger);
            padding: .65rem 1.5rem;
            border-radius: 9px;
            font-weight: 600;
            font-size: clamp(.92rem, 1vw, 1rem);
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            transition: background .2s;
        }

        .nf-retry:hover {
            background: rgba(255, 61, 90, .18)
        }

        /* -- GPS SECTION ------------------------------- */
        .gps-split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center
        }

        .gps-map-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 22px;
            height: 420px;
            position: relative;
            overflow: hidden;
        }

        .gps-map-bg {
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(0, 212, 255, .06) 1px, transparent 1px), linear-gradient(90deg, rgba(0, 212, 255, .06) 1px, transparent 1px);
            background-size: 28px 28px;
        }

        .pin {
            position: absolute;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            animation: float 3s ease-in-out infinite
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0)
            }

            50% {
                transform: translateY(-8px)
            }
        }

        .pin-head {
            width: 34px;
            height: 34px;
            border-radius: 50% 50% 50% 0;
            transform: rotate(-45deg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
        }

        .pin-head i {
            transform: rotate(45deg);
        }

        .pin-head::after {
            content: attr(data-e);
            transform: rotate(45deg);
            display: block
        }

        .pin-label {
            background: var(--card);
            border: 1px solid var(--border2);
            padding: 2px 8px;
            border-radius: 4px;
            font-size: clamp(.7rem, .75vw, .78rem);
            font-weight: 700;
            white-space: nowrap;
        }

        .p1 .pin-head {
            background: var(--cyan);
            box-shadow: 0 0 18px rgba(0, 212, 255, .6)
        }

        .p1 .pin-label {
            color: var(--cyan)
        }

        .p2 .pin-head {
            background: var(--orange);
            box-shadow: 0 0 18px rgba(255, 107, 43, .6)
        }

        .p2 .pin-label {
            color: var(--orange)
        }

        .p2 {
            animation-delay: 1s
        }

        .p3 .pin-head {
            background: var(--green);
            box-shadow: 0 0 18px rgba(0, 232, 122, .6)
        }

        .p3 .pin-label {
            color: var(--green)
        }

        .p3 {
            animation-delay: 1.8s
        }

        .ripple {
            position: absolute;
            width: 54px;
            height: 54px;
            border: 1px solid rgba(0, 212, 255, .4);
            border-radius: 50%;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation: ripple 2.5s ease infinite
        }

        @keyframes ripple {
            from {
                transform: translate(-50%, -50%) scale(.5);
                opacity: 1
            }

            to {
                transform: translate(-50%, -50%) scale(2.5);
                opacity: 0
            }
        }

        .check-list {
            display: flex;
            flex-direction: column;
            gap: 1.1rem;
            margin-top: 2rem
        }

        .check-item {
            display: flex;
            align-items: flex-start;
            gap: .9rem;
            font-size: clamp(.95rem, 1.05vw, 1.05rem);
            color: var(--sub);
        }

        .check-mark {
            color: var(--green);
            font-size: 1.1rem;
            flex-shrink: 0;
            margin-top: .2rem
        }

        /* -- CTA BANNER -------------------------------- */
        .cta-banner {
            margin: 0 5% 5rem;
            background: linear-gradient(135deg, rgba(0, 212, 255, .07) 0%, rgba(0, 255, 204, .04) 100%);
            border: 1px solid rgba(0, 212, 255, .15);
            border-radius: 26px;
            padding: 5rem 2rem;
            text-align: center;
            position: relative;
            z-index: 1;
            overflow: hidden;
        }

        .cta-banner::before {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(0, 212, 255, .09), transparent 70%);
            top: -100px;
            right: -80px;
            pointer-events: none
        }

        .cta-banner h2 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(2rem, 3.5vw, 3.4rem);
            letter-spacing: .06em;
            margin-bottom: .9rem;
        }

        .cta-banner p {
            color: var(--sub);
            max-width: 460px;
            margin: 0 auto 2.2rem;
            font-size: clamp(1rem, 1.1vw, 1.1rem);
        }

        /* -- FOOTER ------------------------------------ */
        footer {
            border-top: 1px solid var(--border);
            padding: 2.2rem 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            position: relative;
            z-index: 1;
        }

        footer p {
            font-size: clamp(.85rem, .95vw, .95rem);
            color: var(--sub)
        }

        .foot-links {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap
        }

        .foot-links a {
            font-size: clamp(.85rem, .95vw, .95rem);
            color: var(--sub);
            text-decoration: none;
            transition: color .2s
        }

        .foot-links a:hover {
            color: var(--cyan)
        }

        /* -- RESPONSIVE ------------------------------- */

        @media(max-width:920px) {
            .gps-split {
                grid-template-columns: 1fr
            }

            .gps-map-card {
                height: 300px
            }

            .features-grid {
                grid-template-columns: repeat(2, 1fr)
            }
        }

        @media(max-width:680px) {

            /* Nav */
            .nav-links,
            .nav-btn {
                display: none
            }

            .hamburger {
                display: flex
            }

            nav {
                height: 62px
            }

            .mobile-menu {
                top: 62px
            }

            /* Hero-lookup */
            .hero-lookup {
                padding: 5.5rem 4% 2.5rem
            }

            .hl-inner {
                gap: 1.5rem
            }

            .hl-brand h1 {
                font-size: clamp(2.5rem, 11vw, 3.8rem)
            }

            .hl-sub {
                font-size: .95rem
            }

            /* Search card */
            .search-card {
                padding: 1.8rem 1.4rem
            }

            .search-row {
                flex-direction: column;
                gap: .8rem
            }

            button.search-btn {
                width: 100%;
                justify-content: center;
                padding: 1.1rem
            }

            input.vn {
                font-size: 1.2rem;
                padding: .9rem 1rem .9rem 3rem
            }

            /* Stats strip */
            .hl-stats {
                padding: .7rem 1rem
            }

            .hls-n {
                font-size: 1.3rem
            }

            /* Sections */
            section {
                padding: 3.5rem 5%
            }

            .features-grid {
                grid-template-columns: 1fr
            }

            /* Result */
            .card-strip {
                padding: 1.2rem 1.2rem
            }

            .data-grid {
                grid-template-columns: 1fr 1fr
            }

            .data-cell {
                padding: .9rem 1rem
            }

            .loc-row {
                flex-direction: column;
                align-items: flex-start;
                padding: 1.2rem 1.2rem
            }

            .loc-right {
                align-self: flex-start
            }

            .card-foot {
                padding: .8rem 1.2rem;
                flex-direction: column;
                align-items: flex-start
            }

            /* CTA & footer */
            .cta-banner {
                margin: 0 0 3rem;
                border-radius: 0;
                border-left: none;
                border-right: none
            }

            footer {
                flex-direction: column;
                text-align: center;
                align-items: center
            }

            .foot-links {
                justify-content: center
            }
        }

        @media(max-width:400px) {
            .data-grid {
                grid-template-columns: 1fr
            }

            .hl-stats {
                flex-wrap: wrap;
                gap: .5rem
            }

            .hls-div {
                display: none
            }

            .hls-item {
                flex: 1 1 40%
            }
        }
    </style>
</head>

<body>

    <nav>
        <div class="logo">EVA2Z</div>
        <ul class="nav-links">
            <li><a href="#features">Features</a></li>
            <li><a href="#gps-section">GPS</a></li>
            <li><a href="#lookup">Vehicle Lookup</a></li>
        </ul>
        <a href="#lookup" class="nav-btn">Try Lookup</a>
        <button class="hamburger" id="ham" onclick="toggleMenu()" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
    </nav>
    <div class="mobile-menu" id="mobileMenu">
        <a href="#features" onclick="toggleMenu()">Features</a>
        <a href="#gps-section" onclick="toggleMenu()">GPS Tracking</a>
        <a href="#lookup" onclick="toggleMenu()">Vehicle Lookup</a>
        <a href="#lookup" class="nav-btn" onclick="toggleMenu()">Try Lookup</a>
    </div>

    <!-- --- HERO + LOOKUP COMBINED (first thing user sees) --- -->
    <section class="hero-lookup">
        <!-- animated background glows -->
        <div class="hl-glow1"></div>
        <div class="hl-glow2"></div>

        <div class="hl-inner">

            <!-- top: branding + tagline -->
            <div class="hl-brand">
                <div class="pill"><span class="pill-dot"></span>Real-Time GPS Vehicle Intelligence</div>
                <h1>VEHICLE <span class="hl">LOOKUP</span></h1>
                <p class="hl-sub">Enter any registration number — get instant owner details, vehicle info &amp; live GPS
                    location.</p>
            </div>

            <!-- centre: the search box (the star) -->
            <div class="search-card" id="lookup">
                <span class="search-label">Please enter the last four digits of vehicle plate number</span>
                <div class="search-row">
                    <div class="vn-wrap">
                        <span class="vn-icon">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" id="vn" class="vn" placeholder="e.g. MH12AB1234" maxlength="18"
                            autocomplete="off" spellcheck="false">
                    </div>
                    <button class="search-btn" id="searchBtn" onclick="doLookup()">
                        <span id="btnTxt">Search</span><span id="btnArrow"></span>
                    </button>
                </div>
                <p class="hint">Try <kbd>MH12AB1234</kbd> or <kbd>DL01CA5678</kbd> &nbsp;·&nbsp; Press
                    <kbd>Enter</kbd> to search
                </p>
            </div>

            <!-- loader -->
            <div class="loader" id="loader">
                <div class="loader-dots"><span></span><span></span><span></span></div>
                <div class="loader-bar">
                    <div class="loader-bar-fill"></div>
                </div>
                <span>Querying EVA2Z database…</span>
            </div>

            <!-- result appears here -->
            <div id="result"></div>

            <!-- bottom: quick stats strip -->
            <div class="hl-stats">
                <div class="hls-item"><span class="hls-n">50K+</span><span class="hls-l">Vehicles</span></div>
                <div class="hls-div"></div>
                <div class="hls-item"><span class="hls-n">99.9%</span><span class="hls-l">Uptime</span></div>
                <div class="hls-div"></div>
                <div class="hls-item"><span class="hls-n">2s</span><span class="hls-l">GPS Refresh</span></div>
                <div class="hls-div"></div>
                <div class="hls-item"><span class="hls-n">200+</span><span class="hls-l">Cities</span></div>
            </div>

        </div><!-- /.hl-inner -->
    </section>

    <!-- FEATURES -->
    <section id="features">
        <p class="sec-tag">Platform Capabilities</p>
        <h2 class="sec-title">Built for Fleets That Move Fast</h2>
        <p class="sec-sub">From one van to ten thousand trucks EVA2Z scales to your operation without complexity.</p>
        <div class="features-grid">
            <div class="feat-card">
                <div class="feat-icon">
                    <i class="fas fa-satellite-dish"></i>
                </div>
                <h3>Live GPS Tracking</h3>
                <p>Sub-2-second location updates across the country. See your fleet in real time, always.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon">
                    <i class="fas fa-magnifying-glass"></i>
                </div>
                <h3>Instant Vehicle Lookup</h3>
                <p>Enter any registration number and get full vehicle &amp; owner data from our database instantly.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon">
                    <i class="fas fa-bolt"></i>
                </div>
                <h3>Smart Geofencing</h3>
                <p>Draw virtual boundaries. Get alerted the moment a vehicle enters or exits a zone.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>Fleet Analytics</h3>
                <p>Trip history, fuel efficiency scores, driver behavior — make decisions backed by real data.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon">
                    <i class="fas fa-shield-halved"></i>
                </div>
                <h3>Anti-Theft</h3>
                <p>Remote engine immobilization, panic alerts, and 24/7 monitoring keep your assets safe.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon">
                    <i class="fas fa-plug"></i>
                </div>
                <h3>Open API</h3>
                <p>Full REST API access. Integrate EVA2Z data into your own workflows in minutes.</p>
            </div>
        </div>
    </section>

    <!-- GPS SECTION -->
    <section id="gps-section"
        style="background:var(--surface);border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
        <div class="gps-split">
            <div>
                <p class="sec-tag">GPS Technology</p>
                <h2 class="sec-title">PRECISION AT SCALE</h2>
                <p class="sec-sub">Our hybrid A-GPS + cellular triangulation network delivers reliable coverage even in
                    low-signal zones across India.</p>
                <div class="check-list">
                    <div class="check-item"><span class="check-mark">
                            <i class="fas fa-check"></i>
                        </span>Live tracking with 2-second position
                        refresh</div>
                    <div class="check-item"><span class="check-mark">
                            <i class="fas fa-check"></i>
                        </span>90-day historical playback with full
                        route replay</div>
                    <div class="check-item"><span class="check-mark">
                            <i class="fas fa-check"></i>
                        </span>Multi-GNSS: GPS + GLONASS + NavIC support
                    </div>
                    <div class="check-item"><span class="check-mark">
                            <i class="fas fa-check"></i>
                        </span>Tamper-proof hardware with AES-256
                        encrypted pipeline</div>
                    <div class="check-item"><span class="check-mark">
                            <i class="fas fa-check"></i>
                        </span>Offline buffering  no data lost in dead
                        zones</div>
                </div>
            </div>
            <div class="gps-map-card">
                <div class="gps-map-bg"></div>

                <div class="pin p1" style="top:22%;left:20%">
                    <div class="pin-head">
                        <i class="fas fa-car"></i>
                    </div>
                    <div class="pin-label">MH12AB1234</div>
                    <div class="ripple"></div>
                </div>

                <div class="pin p2" style="top:52%;left:58%">
                    <div class="pin-head">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="pin-label">DL01CA5678</div>
                </div>

                <div class="pin p3" style="top:68%;left:35%">
                    <div class="pin-head">
                        <i class="fas fa-van-shuttle"></i>
                    </div>
                    <div class="pin-label">KA03XY9900</div>
                </div>

            </div>
        </div>
    </section>

    <!-- CTA -->
    <div class="cta-banner" id="contact">
        <h2>READY TO TRACK YOUR FLEET</h2>
        <p>Join 5,000+ businesses protecting and optimizing their vehicles with EVA2Z.</p>
    </div>

    <div id="waModal"
        style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:999;align-items:center;justify-content:center">

        <div
            style="background:#0b1422;border:1px solid #162033;border-radius:16px;width:420px;padding:25px;color:#fff">

            <h3 style="margin-bottom:15px">Select Message</h3>

            <label style="display:block;margin-bottom:10px">
                <input type="checkbox" value="blocking">
                Vehicle blocking parking
            </label>

            <label style="display:block;margin-bottom:10px">
                <input type="checkbox" value="contact">
                Please contact regarding vehicle
            </label>

            <label style="display:block;margin-bottom:10px">
                <input type="checkbox" value="lights">
                Vehicle lights are ON
            </label>

            <label style="display:block;margin-bottom:10px">
                <input type="checkbox" value="alarm">
                Vehicle alarm active
            </label>

            <label style="display:block;margin-bottom:20px">
                <input type="checkbox" value="move">
                Move vehicle urgently
            </label>

            <div style="display:flex;gap:10px">

                <button onclick="sendWhatsapp()" class="search-btn" style="flex:1">
                    Send
                </button>

                <button onclick="closeWhatsapp()" class="search-btn" style="flex:1;background:#333">
                    Cancel
                </button>

            </div>

        </div>
    </div>

    <footer>
        <div class="logo" style="font-size:1.4rem">EVA2Z</div>
        <p>EVA2Z Technologies Pvt. Ltd. All rights reserved.</p>
        <div class="foot-links">
            <a href="#">Privacy</a><a href="#">Terms</a><a href="#">API Docs</a><a
                href="#">Support</a>
        </div>
    </footer>

    <script>
        function toggleMenu() {
            const m = document.getElementById('mobileMenu');
            m.classList.toggle('open');
        }
        // close menu on outside click
        document.addEventListener('click', e => {
            if (!e.target.closest('nav') && !e.target.closest('.mobile-menu'))
                document.getElementById('mobileMenu').classList.remove('open');
        });

        const inp = document.getElementById('vn');
        inp.addEventListener('keydown', e => e.key === 'Enter' && doLookup());
        inp.addEventListener('input', () => inp.classList.remove('err'));

        async function doLookup() {

            const val = inp.value.replace(/[^A-Za-z0-9]/g, '').toUpperCase();

            if (val.length < 4) {
                inp.classList.add('err');
                return;
            }

            const btn = document.getElementById('searchBtn');
            const loader = document.getElementById('loader');
            const result = document.getElementById('result');

            btn.disabled = true;
            loader.classList.add('on');
            result.style.display = 'none';

            try {

                const res = await fetch('/vehicle-search', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute('content')
                    },
                    body: JSON.stringify({
                        vn: val
                    })
                });

                const data = await res.json();
                console.log("Received:", data);

                renderResult(data);

            } catch (err) {

                renderResult({
                    ok: false,
                    msg: 'Network error. Please try again.'
                });

            } finally {

                btn.disabled = false;
                loader.classList.remove('on');
                document.getElementById('btnTxt').textContent = 'Search';
                document.getElementById('btnArrow').textContent = '?';
            }
        }

        // Sanitize output
        const h = s => String(s ?? '—').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

        // Color-code expiry dates
        function expCls(dateStr) {
            if (!dateStr || dateStr === '—') return '';
            const diff = (new Date(dateStr) - new Date()) / 864e5;
            return diff < 0 ? 'dc-warn' : diff < 60 ? 'dc-warn' : 'dc-ok';
        }

        function cell(label, val, cls = '') {
            return `<div class="data-cell"><div class="dc-label">${label}</div><div class="dc-val ${cls}">${h(val)}</div></div>`;
        }

        function renderResult(data) {

            const result = document.getElementById('result');
            result.style.display = 'block';
console.log(data);
            // ?? VEHICLE NOT FOUND
            if (!data || data.status === false) {

                result.innerHTML = `
        <div class="notfound-card">
            <div class="nf-icon">??</div>
            <div class="nf-title">Vehicle Not Registered</div>
            <div class="nf-msg">${data?.message ?? 'This vehicle is not registered in EVA2Z database.'}</div>
            <button class="nf-retry" onclick="resetSearch()">? Try Another Number</button>
        </div>`;

                return;
            }

            const user = data.user ?? {};
            const vehicle = data ?? {};

            result.innerHTML = `
    <div class="found-card">
        <div class="card-strip">
            <div>
                <div class="reg-label">Vehicle Number</div>
                <div class="vn-display">${vehicle.vehicle_number ?? '—'}</div>
            </div>
            <div class="gps-badge gps-on">
                <span class="gps-dot"></span> REGISTERED
            </div>
        </div>

        <div class="data-grid">
            ${cell('Owner Name', user.name)}
            ${cell(
           'Phone',
           vehicle.user_type == 1 ? maskPhone(user.phone) : user.phone
             )}
            ${cell('Email', user.email)}
            ${cell('Vehicle Type', vehicle.vehicle_type)}
            ${cell('User ID', user.id)}
            ${cell('Account Created', user.created_at)}
        </div>

         <!-- ?? CALL + WHATSAPP BUTTONS -->
        <div style="padding:20px;display:flex;gap:12px;flex-wrap:wrap">

            <a href="tel:${user.phone}" class="map-btn">
                <i class="fas fa-phone"></i> Call Owner
            </a>

            <button class="map-btn" onclick="openWhatsapp('${user.phone}','${vehicle.vehicle_number}')">
                <i class="fab fa-whatsapp"></i> WhatsApp Owner
            </button>

        </div>

        <div class="card-foot">
            <span>Source: EVA2Z Vehicle Registry</span>
        </div>
    </div>`;

            result.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest'
            });
        }

        function resetSearch() {
            const r = document.getElementById('result');
            r.style.display = 'none';
            inp.value = '';
            inp.focus();
        }


        let waPhone = '';
        let waVehicle = '';

        function openWhatsapp(phone, vehicle) {

            waPhone = phone;
            waVehicle = vehicle;

            document.getElementById("waModal").style.display = "flex";

            resetWhatsappChecks();

        }

        function closeWhatsapp() {

            document.getElementById("waModal").style.display = "none";

            resetWhatsappChecks();

        }

        function sendWhatsapp() {

            const checks = document.querySelectorAll("#waModal input[type='checkbox']:checked");

            if (checks.length === 0) {
                alert("Please select at least one message");
                return;
            }

            let messages = [];

            checks.forEach(c => {

                if (c.value === "blocking") {
                    messages.push("Hello, your vehicle " + waVehicle +
                        " is blocking the parking area. Please move it.");
                }

                if (c.value === "contact") {
                    messages.push("Hello, please contact me regarding your vehicle " + waVehicle + ".");
                }

                if (c.value === "lights") {
                    messages.push("Your vehicle " + waVehicle + " lights are ON. Please check.");
                }

                if (c.value === "alarm") {
                    messages.push("Your vehicle " + waVehicle + " alarm is active.");
                }

                if (c.value === "move") {
                    messages.push("Please move your vehicle " + waVehicle + " urgently.");
                }

            });

            const finalMessage = messages.join("\n\n");

            const url = `https://wa.me/${waPhone}?text=${encodeURIComponent(finalMessage)}`;

            window.open(url, '_blank');

            closeWhatsapp();




        }

        function resetWhatsappChecks() {

            const checks = document.querySelectorAll("#waModal input[type='checkbox']");

            checks.forEach(c => c.checked = false);

        }

         function maskPhone(phone) {

            if (!phone) return '—';

            phone = phone.toString();

            if (phone.length < 10) return phone;

            return phone.substring(0, 2) + "XXXXXX" + phone.substring(8);
        }
    </script>
</body>

</html>
