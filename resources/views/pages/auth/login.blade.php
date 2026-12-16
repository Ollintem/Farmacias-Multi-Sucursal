<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head', ['title' => __('Iniciar sesión')])
    <style>
        /* ==========================================================================
           Login FarmaERP · split screen con panel petróleo, tarjeta de cristal y
           acentos esmeralda. Todo el estilo vive aquí porque la pantalla es
           autónoma (no usa layout) y así no contamina el CSS global.
           ========================================================================== */

        :root {
            --lg-bg: #e9efec;
            --lg-bg-soft: #dfe9e4;
            --lg-card: rgba(255, 255, 255, 0.86);
            --lg-card-border: rgba(15, 118, 110, 0.14);
            --lg-title: #102b26;
            --lg-muted: #5c716b;
            --lg-label: #314a44;
            --lg-input-bg: #ffffff;
            --lg-input-border: #d3e2dc;
            --lg-input-text: #122520;
            --lg-icon: #7b918b;
            --lg-ring: rgba(14, 147, 132, 0.18);
            --lg-card-shadow: 0 40px 90px -35px rgba(11, 59, 53, 0.45);
            --lg-chip-bg: rgba(16, 185, 129, 0.10);
            --lg-chip-border: rgba(16, 185, 129, 0.26);
            --lg-chip-text: #0a7a68;
        }

        html.dark {
            --lg-bg: #0a141a;
            --lg-bg-soft: #0d1a21;
            --lg-card: rgba(15, 29, 36, 0.82);
            --lg-card-border: rgba(94, 234, 212, 0.16);
            --lg-title: #f1fbf8;
            --lg-muted: #94aaa4;
            --lg-label: #c6d8d3;
            --lg-input-bg: rgba(9, 21, 27, 0.72);
            --lg-input-border: rgba(148, 163, 184, 0.28);
            --lg-input-text: #eefaf7;
            --lg-icon: #7f9a95;
            --lg-ring: rgba(16, 185, 129, 0.22);
            --lg-card-shadow: 0 50px 100px -40px rgba(0, 0, 0, 0.85);
            --lg-chip-bg: rgba(16, 185, 129, 0.14);
            --lg-chip-border: rgba(52, 211, 153, 0.32);
            --lg-chip-text: #6ee7b7;
        }

        * { box-sizing: border-box; }

        html, body { min-height: 100%; }

        .login-body {
            margin: 0;
            min-height: 100vh;
            min-height: 100svh;
            background: var(--lg-bg);
            color: var(--lg-title);
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .login-shell {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            min-height: 100vh;
            min-height: 100svh;
        }

        /* ---------------------------------------------------------------- Aside */
        .login-aside {
            position: relative;
            display: none;
            overflow: hidden;
            isolation: isolate;
            color: #ffffff;
            background:
                radial-gradient(120% 90% at 0% 0%, #1d6d68 0%, transparent 55%),
                radial-gradient(110% 85% at 100% 100%, #0d4b50 0%, transparent 62%),
                linear-gradient(155deg, #0d3b3f 0%, #0a2c32 52%, #07232a 100%);
        }

        .login-aside::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160' viewBox='0 0 160 160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='160' height='160' filter='url(%23n)' opacity='0.045'/%3E%3C/svg%3E");
            mix-blend-mode: soft-light;
        }

        .login-fondo { position: absolute; inset: 0; z-index: 0; pointer-events: none; }
        .login-capa { position: absolute; will-change: transform; }

        .login-reticula {
            inset: -2rem;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.055) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.055) 1px, transparent 1px);
            background-size: 46px 46px;
            -webkit-mask-image: radial-gradient(ellipse 85% 75% at 45% 30%, #000 20%, transparent 76%);
            mask-image: radial-gradient(ellipse 85% 75% at 45% 30%, #000 20%, transparent 76%);
            opacity: 0.7;
        }

        .login-aurora { border-radius: 9999px; filter: blur(60px); }

        .login-aurora-a {
            top: -14rem;
            left: -10rem;
            width: 32rem;
            height: 32rem;
            background: radial-gradient(circle, rgba(45, 212, 191, 0.42) 0%, transparent 68%);
            animation: login-flotar-a 18s ease-in-out infinite alternate;
        }

        .login-aurora-b {
            right: -12rem;
            bottom: -10rem;
            width: 30rem;
            height: 30rem;
            background: radial-gradient(circle, rgba(34, 197, 217, 0.26) 0%, transparent 70%);
            animation: login-flotar-b 22s ease-in-out infinite alternate;
        }

        .login-aurora-c {
            top: 38%;
            left: 30%;
            width: 18rem;
            height: 18rem;
            background: radial-gradient(circle, rgba(110, 231, 183, 0.20) 0%, transparent 70%);
            animation: login-flotar-a 26s ease-in-out infinite alternate-reverse;
        }

        .login-aro {
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 9999px;
        }

        .login-aro-1 { top: 18%; right: 8%; width: 13rem; height: 13rem; }
        .login-aro-2 { bottom: 29%; left: 58%; width: 6rem; height: 6rem; border-color: rgba(94, 234, 212, 0.28); }
        .login-aro-3 { top: 46%; right: 24%; width: 3.4rem; height: 3.4rem; border-color: rgba(94, 234, 212, 0.16); }

        .login-punto { border-radius: 9999px; background: rgba(94, 234, 212, 0.55); box-shadow: 0 0 18px rgba(94, 234, 212, 0.65); }
        .login-punto-1 { top: 13%; left: 45%; width: 0.4rem; height: 0.4rem; }
        .login-punto-2 { bottom: 19%; right: 13%; width: 0.3rem; height: 0.3rem; opacity: 0.7; }

        @keyframes login-flotar-a {
            from { transform: translate3d(0, 0, 0) scale(1); }
            to { transform: translate3d(2.5rem, 1.8rem, 0) scale(1.08); }
        }

        @keyframes login-flotar-b {
            from { transform: translate3d(0, 0, 0) scale(1.05); }
            to { transform: translate3d(-2rem, -1.6rem, 0) scale(1); }
        }

        .login-aside-inner {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            gap: clamp(1.6rem, 4vh, 3rem);
            width: 100%;
            padding: clamp(2rem, 4vw, 3.5rem);
        }

        .login-brand { display: flex; align-items: center; gap: 1rem; }

        .login-logo {
            position: relative;
            display: grid;
            place-items: center;
            width: 3.4rem;
            height: 3.4rem;
            border-radius: 1.05rem;
            font-size: 1.35rem;
            font-weight: 900;
            letter-spacing: -0.03em;
            color: #ffffff;
            background: linear-gradient(145deg, #19c3ad 0%, #0e9384 55%, #0b6f66 100%);
            box-shadow:
                0 16px 34px -12px rgba(16, 185, 129, 0.85),
                inset 0 1px 0 rgba(255, 255, 255, 0.42);
            border: 1px solid rgba(255, 255, 255, 0.22);
        }

        .login-logo::before {
            content: "";
            position: absolute;
            inset: -5px;
            border-radius: 1.3rem;
            border: 1px solid rgba(94, 234, 212, 0.28);
            pointer-events: none;
        }

        .login-brand-name {
            font-size: 1.9rem;
            font-weight: 900;
            letter-spacing: -0.035em;
            line-height: 1.05;
        }

        .login-brand-sub {
            margin-top: 0.15rem;
            font-size: 0.78rem;
            font-weight: 500;
            letter-spacing: 0.02em;
            color: rgba(203, 226, 221, 0.78);
        }

        .login-hero { max-width: 34rem; }

        .login-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            margin-bottom: 1.35rem;
            padding: 0.42rem 0.9rem;
            border-radius: 9999px;
            border: 1px solid rgba(148, 233, 216, 0.24);
            background: rgba(255, 255, 255, 0.07);
            color: #c9f4ea;
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            backdrop-filter: blur(8px);
        }

        .login-eyebrow-dot {
            width: 0.45rem;
            height: 0.45rem;
            border-radius: 9999px;
            background: #34d399;
            box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.22);
            animation: login-pulso 2.4s ease-in-out infinite;
        }

        @keyframes login-pulso {
            0%, 100% { box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.20); }
            50% { box-shadow: 0 0 0 8px rgba(52, 211, 153, 0.05); }
        }

        .login-titulo {
            margin: 0;
            font-size: clamp(2.45rem, 3.6vw, 3.7rem);
            font-weight: 900;
            line-height: 0.98;
            letter-spacing: -0.055em;
            color: #ffffff;
        }

        .login-titulo-acento {
            background: linear-gradient(100deg, #8ff5e2 0%, #3dd9b8 45%, #b8f78d 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .login-bajada {
            margin: 1.7rem 0 0;
            max-width: 30rem;
            font-size: clamp(1rem, 1.15vw, 1.12rem);
            line-height: 1.75;
            color: #bcd4cf;
        }

        .login-features {
            display: grid;
            gap: 0.72rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .login-features li {
            display: flex;
            align-items: center;
            gap: 0.95rem;
            padding: 0.85rem 1rem;
            border-radius: 1.05rem;
            border: 1px solid rgba(255, 255, 255, 0.11);
            background: linear-gradient(120deg, rgba(255, 255, 255, 0.095), rgba(255, 255, 255, 0.028));
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.10);
            backdrop-filter: blur(10px) saturate(130%);
            transition: transform 0.25s ease, background 0.25s ease, border-color 0.25s ease;
        }

        .login-features li:hover {
            transform: translateX(4px);
            border-color: rgba(94, 234, 212, 0.32);
            background: linear-gradient(120deg, rgba(45, 212, 191, 0.16), rgba(255, 255, 255, 0.04));
        }

        .login-feature-icon {
            display: grid;
            place-items: center;
            flex: none;
            width: 2.55rem;
            height: 2.55rem;
            border-radius: 0.85rem;
            color: #9df3e1;
            border: 1px solid rgba(94, 234, 212, 0.30);
            background: linear-gradient(145deg, rgba(45, 212, 191, 0.28), rgba(14, 147, 132, 0.10));
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.18);
        }

        .login-feature-icon svg { width: 1.2rem; height: 1.2rem; }

        .login-feature-title {
            display: block;
            font-size: 0.98rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: #ffffff;
        }

        .login-feature-sub {
            display: block;
            margin-top: 0.12rem;
            font-size: 0.78rem;
            color: rgba(188, 212, 207, 0.82);
        }

        .login-aside-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
            padding-top: 0.25rem;
        }

        .login-aside-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.42rem 0.8rem;
            border-radius: 9999px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.055);
            color: rgba(220, 240, 236, 0.86);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }

        .login-aside-chip svg { width: 0.85rem; height: 0.85rem; color: #6ee7b7; }

        /* ----------------------------------------------------------------- Main */
        .login-main {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: clamp(1.5rem, 4vw, 3.5rem) clamp(1.1rem, 4vw, 3rem);
            background:
                radial-gradient(90% 60% at 100% 0%, rgba(16, 185, 129, 0.10) 0%, transparent 58%),
                radial-gradient(80% 60% at 0% 100%, rgba(14, 147, 132, 0.10) 0%, transparent 60%),
                linear-gradient(170deg, var(--lg-bg) 0%, var(--lg-bg-soft) 100%);
        }

        .login-main::before {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image: radial-gradient(rgba(15, 118, 110, 0.22) 1px, transparent 1px);
            background-size: 26px 26px;
            opacity: 0.28;
            -webkit-mask-image: radial-gradient(ellipse 70% 60% at 60% 40%, #000 10%, transparent 75%);
            mask-image: radial-gradient(ellipse 70% 60% at 60% 40%, #000 10%, transparent 75%);
        }

        html.dark .login-main::before {
            background-image: radial-gradient(rgba(94, 234, 212, 0.20) 1px, transparent 1px);
            opacity: 0.22;
        }

        .login-main::after {
            content: "";
            position: absolute;
            top: -18rem;
            right: -14rem;
            width: 38rem;
            height: 38rem;
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.16) 0%, transparent 65%);
            filter: blur(30px);
            pointer-events: none;
        }

        .login-main-inner {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 30rem;
        }

        .login-mobile-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.85rem;
            margin-bottom: 1.6rem;
        }

        .login-mobile-brand .login-logo {
            width: 2.9rem;
            height: 2.9rem;
            border-radius: 0.95rem;
            font-size: 1.15rem;
        }

        .login-mobile-brand-name {
            font-size: 1.45rem;
            font-weight: 900;
            letter-spacing: -0.03em;
            line-height: 1;
            color: var(--lg-title);
        }

        .login-mobile-brand-sub {
            margin-top: 0.2rem;
            font-size: 0.7rem;
            color: var(--lg-muted);
        }

        .login-card {
            position: relative;
            width: 100%;
            padding: clamp(1.7rem, 4vw, 2.6rem);
            border-radius: 1.75rem;
            border: 1px solid var(--lg-card-border);
            background: var(--lg-card);
            box-shadow: var(--lg-card-shadow);
            backdrop-filter: blur(18px) saturate(145%);
            -webkit-backdrop-filter: blur(18px) saturate(145%);
        }

        .login-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 12%;
            right: 12%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(16, 185, 129, 0.55), transparent);
            pointer-events: none;
        }

        .login-card-head { text-align: center; }

        .login-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.38rem 0.85rem;
            border-radius: 9999px;
            border: 1px solid var(--lg-chip-border);
            background: var(--lg-chip-bg);
            color: var(--lg-chip-text);
            font-size: 0.66rem;
            font-weight: 800;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .login-chip svg { width: 0.8rem; height: 0.8rem; }

        .login-card-title {
            margin: 1.15rem 0 0;
            font-size: clamp(1.95rem, 3vw, 2.45rem);
            font-weight: 900;
            line-height: 1.05;
            letter-spacing: -0.045em;
            color: var(--lg-title);
        }

        .login-card-sub {
            margin: 0.7rem auto 0;
            max-width: 24rem;
            font-size: 0.95rem;
            line-height: 1.6;
            color: var(--lg-muted);
        }

        .login-form { margin-top: 1.9rem; }

        .login-alert {
            display: flex;
            align-items: flex-start;
            gap: 0.55rem;
            margin-bottom: 1.25rem;
            padding: 0.8rem 0.95rem;
            border-radius: 0.9rem;
            border: 1px solid var(--lg-chip-border);
            background: var(--lg-chip-bg);
            color: var(--lg-chip-text);
            font-size: 0.85rem;
            font-weight: 600;
        }

        .login-alert svg { flex: none; width: 1.05rem; height: 1.05rem; margin-top: 0.05rem; }

        .login-field + .login-field { margin-top: 1.15rem; }

        .login-label {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            margin-bottom: 0.5rem;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            color: var(--lg-label);
        }

        .login-control { position: relative; }

        .login-control-icon {
            position: absolute;
            top: 50%;
            left: 1.05rem;
            width: 1.15rem;
            height: 1.15rem;
            color: var(--lg-icon);
            transform: translateY(-50%);
            pointer-events: none;
            transition: color 0.2s ease;
        }

        .login-input {
            width: 100%;
            height: 3.55rem;
            padding: 0 1rem 0 3rem;
            border-radius: 1rem;
            border: 1.5px solid var(--lg-input-border);
            background: var(--lg-input-bg);
            color: var(--lg-input-text);
            font-family: inherit;
            font-size: 0.98rem;
            font-weight: 500;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .login-input::placeholder { color: var(--lg-icon); opacity: 0.75; }

        .login-input:hover { border-color: rgba(14, 147, 132, 0.45); }

        .login-input:focus {
            border-color: #0e9384;
            box-shadow: 0 0 0 4px var(--lg-ring);
        }

        .login-control:focus-within .login-control-icon { color: #0e9384; }

        .login-input--password { padding-right: 3.35rem; }

        .login-eye {
            position: absolute;
            top: 50%;
            right: 0.7rem;
            display: grid;
            place-items: center;
            width: 2.2rem;
            height: 2.2rem;
            border: 0;
            border-radius: 0.7rem;
            background: transparent;
            color: var(--lg-icon);
            cursor: pointer;
            transform: translateY(-50%);
            transition: color 0.2s ease, background 0.2s ease;
        }

        .login-eye:hover {
            color: #0e9384;
            background: rgba(14, 147, 132, 0.08);
        }

        .login-eye svg { width: 1.15rem; height: 1.15rem; }

        .login-error {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            margin: 0.45rem 0 0;
            font-size: 0.8rem;
            font-weight: 600;
            color: #dc2626;
        }

        html.dark .login-error { color: #fca5a5; }

        .login-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-top: 1.2rem;
        }

        .login-remember {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.86rem;
            font-weight: 600;
            color: var(--lg-muted);
            cursor: pointer;
            user-select: none;
        }

        .login-remember input {
            width: 1.05rem;
            height: 1.05rem;
            margin: 0;
            border-radius: 0.35rem;
            accent-color: #0e9384;
            cursor: pointer;
        }

        .login-help {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--lg-muted);
        }

        .login-help a {
            color: var(--lg-chip-text);
            font-weight: 700;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .login-help a:hover {
            color: #0e9384;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        html.dark .login-help a:hover {
            color: #6ee7b7;
        }

        .login-submit {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            width: 100%;
            height: 3.55rem;
            margin-top: 1.45rem;
            overflow: hidden;
            border: 0;
            border-radius: 1rem;
            color: #ffffff;
            font-family: inherit;
            font-size: 1rem;
            font-weight: 800;
            letter-spacing: 0.01em;
            cursor: pointer;
            background: linear-gradient(115deg, #0e9384 0%, #10b981 55%, #0b9c74 100%);
            box-shadow:
                0 20px 38px -18px rgba(16, 185, 129, 0.9),
                inset 0 1px 0 rgba(255, 255, 255, 0.28);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }

        .login-submit::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, 0.30) 50%, transparent 70%);
            transform: translateX(-130%);
            transition: transform 0.7s ease;
            pointer-events: none;
        }

        .login-submit:hover {
            transform: translateY(-2px);
            filter: saturate(1.08);
            box-shadow:
                0 26px 46px -18px rgba(16, 185, 129, 0.95),
                inset 0 1px 0 rgba(255, 255, 255, 0.32);
        }

        .login-submit:hover::after { transform: translateX(130%); }

        .login-submit:active { transform: translateY(0) scale(0.99); }

        .login-submit:focus-visible {
            outline: 3px solid rgba(14, 147, 132, 0.45);
            outline-offset: 3px;
        }

        .login-submit svg { width: 1.1rem; height: 1.1rem; }

        /* --------------------------------------------------- Estado de carga */
        .login-card.is-loading {
            animation: login-tarjeta-pulso 2.2s ease-in-out infinite;
        }

        @keyframes login-tarjeta-pulso {
            0%, 100% { box-shadow: var(--lg-card-shadow); }
            50% {
                box-shadow:
                    var(--lg-card-shadow),
                    0 0 0 1px rgba(16, 185, 129, 0.30),
                    0 30px 80px -34px rgba(16, 185, 129, 0.60);
            }
        }

        .login-progress {
            position: absolute;
            top: -1px;
            left: 0;
            right: 0;
            height: 3px;
            overflow: hidden;
            border-radius: 1.75rem 1.75rem 0 0;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }

        .login-card.is-loading .login-progress { opacity: 1; }

        .login-progress span {
            display: block;
            width: 42%;
            height: 100%;
            border-radius: 9999px;
            background: linear-gradient(90deg, transparent, #10b981 32%, #6ee7b7 68%, transparent);
            animation: login-progreso 1.15s cubic-bezier(0.45, 0, 0.25, 1) infinite;
        }

        @keyframes login-progreso {
            from { transform: translateX(-120%); }
            to { transform: translateX(360%); }
        }

        /* Botón: capas que se cruzan al enviar el formulario */
        .login-submit-idle,
        .login-submit-loading {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            transition: opacity 0.24s ease, transform 0.24s ease;
        }

        .login-submit-loading {
            position: absolute;
            inset: 0;
            opacity: 0;
            transform: translateY(10px) scale(0.97);
            pointer-events: none;
        }

        .login-submit[data-loading="true"] {
            cursor: progress;
            pointer-events: none;
            background-size: 200% 100%;
            animation: login-boton-brillo 2.6s ease-in-out infinite;
            box-shadow:
                0 18px 34px -20px rgba(16, 185, 129, 0.80),
                inset 0 1px 0 rgba(255, 255, 255, 0.22);
        }

        @keyframes login-boton-brillo {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .login-submit[data-loading="true"] .login-submit-idle {
            opacity: 0;
            transform: translateY(-10px) scale(0.97);
        }

        .login-submit[data-loading="true"] .login-submit-loading {
            opacity: 1;
            transform: none;
        }

        .login-submit[data-loading="true"]::after { display: none; }
        .login-submit[data-loading="true"]:hover { transform: none; filter: none; }

        /* Anillo giratorio con degradado y halo */
        .login-spinner {
            flex: none;
            width: 1.25rem;
            height: 1.25rem;
            border-radius: 9999px;
            background: conic-gradient(
                from 90deg,
                rgba(255, 255, 255, 0.06) 0deg,
                rgba(255, 255, 255, 0.20) 120deg,
                #ffffff 330deg,
                #ffffff 360deg
            );
            -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 3px), #000 calc(100% - 3px));
            mask: radial-gradient(farthest-side, transparent calc(100% - 3px), #000 calc(100% - 3px));
            filter: drop-shadow(0 0 6px rgba(255, 255, 255, 0.35));
            animation: login-girar 0.7s linear infinite;
        }

        @keyframes login-girar {
            to { transform: rotate(360deg); }
        }

        .login-submit-loading-text {
            display: inline-flex;
            align-items: baseline;
            letter-spacing: 0.01em;
        }

        .login-dots {
            display: inline-flex;
            gap: 3px;
            margin-left: 1px;
        }

        .login-dots i {
            width: 4px;
            height: 4px;
            border-radius: 9999px;
            background: currentColor;
            opacity: 0.35;
            animation: login-punto 1.1s ease-in-out infinite;
        }

        .login-dots i:nth-child(2) { animation-delay: 0.15s; }
        .login-dots i:nth-child(3) { animation-delay: 0.3s; }

        @keyframes login-punto {
            0%, 80%, 100% { opacity: 0.32; transform: translateY(0); }
            40% { opacity: 1; transform: translateY(-3px); }
        }

        .login-form.is-loading .login-field,
        .login-form.is-loading .login-row {
            opacity: 0.5;
            pointer-events: none;
        }

        .login-form .login-field,
        .login-form .login-row { transition: opacity 0.25s ease; }

        /* Línea de estado bajo el botón */
        .login-status {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            overflow: hidden;
            max-height: 0;
            margin: 0;
            opacity: 0;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--lg-muted);
            transition: max-height 0.3s ease, opacity 0.3s ease, margin 0.3s ease;
        }

        .login-form.is-loading .login-status {
            max-height: 2.5rem;
            margin-top: 0.9rem;
            opacity: 1;
        }

        .login-status-dot {
            flex: none;
            width: 0.45rem;
            height: 0.45rem;
            border-radius: 9999px;
            background: #10b981;
            animation: login-latido 1.2s ease-out infinite;
        }

        @keyframes login-latido {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.45); }
            70% { box-shadow: 0 0 0 7px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        /* ------------------------------------------------ Overlay de carga */
        body.login-cargando { overflow: hidden; }

        .login-loading {
            position: fixed;
            inset: 0;
            z-index: 100;
            display: grid;
            place-items: center;
            padding: 1.5rem;
            opacity: 0;
            visibility: hidden;
            background:
                radial-gradient(70% 60% at 50% 20%, rgba(16, 185, 129, 0.16) 0%, transparent 60%),
                rgba(4, 15, 20, 0.78);
            -webkit-backdrop-filter: blur(16px) saturate(1.15);
            backdrop-filter: blur(16px) saturate(1.15);
            transition: opacity 0.35s ease, visibility 0s linear 0.35s;
        }

        .login-loading.is-visible {
            opacity: 1;
            visibility: visible;
            transition: opacity 0.35s ease, visibility 0s;
        }

        .login-loading-backdrop {
            position: absolute;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .login-loading-orb {
            position: absolute;
            border-radius: 9999px;
            filter: blur(55px);
            will-change: transform;
        }

        .login-loading-orb-1 {
            top: 12%;
            left: 14%;
            width: 17rem;
            height: 17rem;
            background: radial-gradient(circle, rgba(45, 212, 191, 0.38) 0%, transparent 70%);
            animation: login-orb-a 9s ease-in-out infinite alternate;
        }

        .login-loading-orb-2 {
            right: 12%;
            bottom: 8%;
            width: 21rem;
            height: 21rem;
            background: radial-gradient(circle, rgba(34, 197, 217, 0.26) 0%, transparent 70%);
            animation: login-orb-b 11s ease-in-out infinite alternate;
        }

        .login-loading-orb-3 {
            top: 42%;
            right: 34%;
            width: 11rem;
            height: 11rem;
            background: radial-gradient(circle, rgba(110, 231, 183, 0.22) 0%, transparent 70%);
            animation: login-orb-a 13s ease-in-out infinite alternate-reverse;
        }

        @keyframes login-orb-a {
            from { transform: translate3d(0, 0, 0) scale(1); }
            to { transform: translate3d(2rem, 1.5rem, 0) scale(1.12); }
        }

        @keyframes login-orb-b {
            from { transform: translate3d(0, 0, 0) scale(1.08); }
            to { transform: translate3d(-1.6rem, -1.4rem, 0) scale(1); }
        }

        .login-loading-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: min(23rem, 88vw);
            padding: 2.4rem 1.9rem 2rem;
            border-radius: 1.75rem;
            border: 1px solid rgba(94, 234, 212, 0.22);
            background: linear-gradient(165deg, rgba(13, 34, 40, 0.92) 0%, rgba(7, 22, 28, 0.96) 100%);
            box-shadow:
                0 40px 90px -30px rgba(0, 0, 0, 0.85),
                inset 0 1px 0 rgba(255, 255, 255, 0.08);
            opacity: 0;
            transform: translateY(18px) scale(0.94);
            transition: opacity 0.4s ease 0.05s, transform 0.5s cubic-bezier(0.22, 1, 0.36, 1) 0.05s;
        }

        .login-loading.is-visible .login-loading-panel {
            opacity: 1;
            transform: none;
        }

        .login-loading-panel::before {
            content: "";
            position: absolute;
            top: 0;
            left: 18%;
            right: 18%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(94, 234, 212, 0.6), transparent);
            pointer-events: none;
        }

        .login-loading-mark {
            position: relative;
            display: grid;
            place-items: center;
            width: 6.4rem;
            height: 6.4rem;
            margin-bottom: 0.25rem;
        }

        .login-loading-mark::before {
            content: "";
            position: absolute;
            inset: 0.15rem;
            border-radius: 9999px;
            border: 1px dashed rgba(94, 234, 212, 0.28);
            animation: login-girar 16s linear infinite;
        }

        .login-loading-glyph {
            position: relative;
            z-index: 2;
            display: grid;
            place-items: center;
            width: 3.9rem;
            height: 3.9rem;
            border-radius: 1.2rem;
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #ffffff;
            font-size: 1.55rem;
            font-weight: 900;
            letter-spacing: -0.03em;
            background: linear-gradient(145deg, #19c3ad 0%, #0e9384 55%, #0b6f66 100%);
            box-shadow:
                0 18px 38px -14px rgba(16, 185, 129, 0.9),
                inset 0 1px 0 rgba(255, 255, 255, 0.42);
            animation: login-glyph-pulse 2.4s ease-in-out infinite;
        }

        @keyframes login-glyph-pulse {
            0%, 100% {
                box-shadow:
                    0 18px 38px -14px rgba(16, 185, 129, 0.85),
                    0 0 0 0 rgba(52, 211, 153, 0.35);
            }
            50% {
                box-shadow:
                    0 18px 38px -14px rgba(16, 185, 129, 0.95),
                    0 0 0 12px rgba(52, 211, 153, 0);
            }
        }

        .login-loading-ring {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            border: 1px solid rgba(94, 234, 212, 0.5);
            opacity: 0;
            animation: login-onda 2.7s ease-out infinite;
        }

        .login-loading-ring-2 { animation-delay: 0.9s; }
        .login-loading-ring-3 { animation-delay: 1.8s; }

        @keyframes login-onda {
            0% { transform: scale(0.62); opacity: 0.85; }
            70% { opacity: 0.16; }
            100% { transform: scale(1.38); opacity: 0; }
        }

        .login-loading-orbit {
            position: absolute;
            inset: 0.8rem;
            border-radius: 9999px;
            animation: login-girar 3.6s linear infinite;
        }

        .login-loading-orbit::before {
            content: "";
            position: absolute;
            top: -2px;
            left: 50%;
            width: 0.5rem;
            height: 0.5rem;
            margin-left: -0.25rem;
            border-radius: 9999px;
            background: #6ee7b7;
            box-shadow: 0 0 14px rgba(110, 231, 183, 0.95);
        }

        .login-loading-title {
            margin: 0.6rem 0 0;
            font-size: 1.4rem;
            font-weight: 900;
            letter-spacing: -0.03em;
            color: #f1fbf8;
        }

        .login-loading-message {
            margin: 0.25rem 0 0;
            min-height: 1.35rem;
            font-size: 0.92rem;
            font-weight: 600;
            color: #b5d4cc;
            text-align: center;
        }

        .login-loading-message.is-swapping {
            animation: login-mensaje 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes login-mensaje {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: none; }
        }

        .login-loading-track {
            position: relative;
            width: 100%;
            max-width: 16rem;
            height: 4px;
            margin-top: 1.2rem;
            overflow: hidden;
            border-radius: 9999px;
            background: rgba(148, 163, 184, 0.18);
        }

        .login-loading-track span {
            position: absolute;
            top: 0;
            left: 0;
            width: 42%;
            height: 100%;
            border-radius: 9999px;
            background: linear-gradient(90deg, #0e9384 0%, #34d399 55%, #a7f3d0 100%);
            box-shadow: 0 0 12px rgba(52, 211, 153, 0.65);
            animation: login-progreso 1.15s cubic-bezier(0.45, 0, 0.25, 1) infinite;
        }

        .login-loading-hint {
            margin: 0.85rem 0 0;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            color: rgba(148, 186, 178, 0.72);
            text-align: center;
        }

        .login-footnote {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            margin-top: 1.5rem;
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--lg-muted);
            text-align: center;
        }

        .login-footnote svg { width: 0.9rem; height: 0.9rem; color: #0e9384; }

        html.dark .login-footnote svg { color: #34d399; }

        /* ------------------------------------------------------------- Responsive */
        @media (min-width: 1024px) {
            .login-shell { grid-template-columns: minmax(0, 46%) minmax(0, 1fr); }

            .login-aside {
                display: flex;
                animation: login-aparecer 0.6s ease both;
            }

            .login-mobile-brand { display: none; }

            .login-main-inner { max-width: 31rem; }
        }

        @media (min-width: 1440px) {
            .login-shell { grid-template-columns: minmax(0, 48%) minmax(0, 1fr); }
        }

        @keyframes login-aparecer {
            from { opacity: 0; transform: translateX(-14px); }
            to { opacity: 1; transform: none; }
        }

        @media (max-height: 760px) and (min-width: 1024px) {
            .login-aside-inner { gap: 1.35rem; padding-block: 1.8rem; }
            .login-titulo { font-size: clamp(2.1rem, 3vw, 2.9rem); }
            .login-bajada { margin-top: 1.1rem; }
            .login-features { gap: 0.5rem; }
            .login-features li { padding: 0.62rem 0.85rem; }
            .login-feature-sub { display: none; }
            .login-aside-footer { display: none; }
        }

        @media (prefers-reduced-motion: reduce) {
            .login-aurora,
            .login-eyebrow-dot,
            .login-aside,
            .login-card.is-loading,
            .login-submit[data-loading="true"],
            .login-dots i,
            .login-status-dot,
            .login-loading-orb,
            .login-loading-mark::before,
            .login-loading-glyph,
            .login-loading-ring,
            .login-loading-orbit,
            .login-loading-message.is-swapping { animation: none !important; }
            .login-features li,
            .login-submit,
            .login-submit::after,
            .login-loading-panel { transition: none !important; }
            .login-spinner { animation-duration: 1.6s; }
            .login-loading-track span { animation-duration: 2.2s; }
        }
    </style>
</head>
<body class="login-body">
    <div id="login-loading" class="login-loading" role="status" aria-live="polite" aria-hidden="true">
        <div class="login-loading-backdrop" aria-hidden="true">
            <span class="login-loading-orb login-loading-orb-1"></span>
            <span class="login-loading-orb login-loading-orb-2"></span>
            <span class="login-loading-orb login-loading-orb-3"></span>
        </div>

        <div class="login-loading-panel">
            <div class="login-loading-mark" aria-hidden="true">
                <span class="login-loading-ring login-loading-ring-1"></span>
                <span class="login-loading-ring login-loading-ring-2"></span>
                <span class="login-loading-ring login-loading-ring-3"></span>
                <span class="login-loading-glyph">Rx</span>
                <span class="login-loading-orbit"></span>
            </div>

            <p class="login-loading-title">Un momento</p>
            <p class="login-loading-message" data-loading-message>Validando tus credenciales…</p>

            <div class="login-loading-track" aria-hidden="true"><span></span></div>

            <p class="login-loading-hint">Verificamos tu acceso de forma segura</p>
        </div>
    </div>

    <div class="login-shell">
        <aside id="login-aside" class="login-aside" aria-label="Información de FarmaERP">
            <div class="login-fondo" aria-hidden="true">
                <div class="login-capa login-reticula" data-depth="0.012"></div>
                <div class="login-capa login-aurora login-aurora-a" data-depth="0.03"></div>
                <div class="login-capa login-aurora login-aurora-b" data-depth="0.05"></div>
                <div class="login-capa login-aurora login-aurora-c" data-depth="0.07"></div>
                <div class="login-capa login-aro login-aro-1" data-depth="0.09"></div>
                <div class="login-capa login-aro login-aro-2" data-depth="0.12"></div>
                <div class="login-capa login-aro login-aro-3" data-depth="0.06"></div>
                <div class="login-capa login-punto login-punto-1" data-depth="0.13"></div>
                <div class="login-capa login-punto login-punto-2" data-depth="0.10"></div>
            </div>

            <div class="login-aside-inner">
                <header class="login-brand">
                    <div class="login-logo" aria-hidden="true">Rx</div>
                    <div>
                        <div class="login-brand-name">FarmaERP</div>
                        <div class="login-brand-sub">Sistema de Gestión Farmacéutica</div>
                    </div>
                </header>

                <div class="login-hero">
                    <span class="login-eyebrow">
                        <span class="login-eyebrow-dot" aria-hidden="true"></span>
                        Plataforma integral
                    </span>

                    <h1 class="login-titulo">
                        Control total
                        <br />
                        de tu cadena
                        <br />
                        <span class="login-titulo-acento">de farmacias.</span>
                    </h1>

                    <p class="login-bajada">
                        Administra sucursales, inventario, ventas y reportes desde un solo lugar.
                        Seguro, rápido y confiable.
                    </p>
                </div>

                <ul class="login-features">
                    <li>
                        <span class="login-feature-icon" aria-hidden="true">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12h4l2 6 4-14 2 8h6" />
                            </svg>
                        </span>
                        <span>
                            <span class="login-feature-title">Multi-sucursal en tiempo real</span>
                            <span class="login-feature-sub">Stock y ventas sincronizadas al instante</span>
                        </span>
                    </li>
                    <li>
                        <span class="login-feature-icon" aria-hidden="true">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <span>
                            <span class="login-feature-title">Control de lotes y caducidades</span>
                            <span class="login-feature-sub">Alertas tempranas para evitar pérdidas</span>
                        </span>
                    </li>
                    <li>
                        <span class="login-feature-icon" aria-hidden="true">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M7 11h10M9 15h6M5 7l1 12h12l1-12" />
                            </svg>
                        </span>
                        <span>
                            <span class="login-feature-title">POS optimizado para cajeros</span>
                            <span class="login-feature-sub">Cobro ágil con lector de código de barras</span>
                        </span>
                    </li>
                </ul>

                <footer class="login-aside-footer">
                    <span class="login-aside-chip">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        Datos protegidos
                    </span>
                    <span class="login-aside-chip">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                        Operación en tiempo real
                    </span>
                    <span class="login-aside-chip">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0H5m14 0h2M5 21H3m4-14h10M9 11h6m-6 4h6" /></svg>
                        Multi-sucursal
                    </span>
                </footer>
            </div>
        </aside>

        <main class="login-main">
            <div class="login-main-inner">
                <div class="login-mobile-brand">
                    <div class="login-logo" aria-hidden="true">Rx</div>
                    <div>
                        <div class="login-mobile-brand-name">FarmaERP</div>
                        <div class="login-mobile-brand-sub">Gestión farmacéutica</div>
                    </div>
                </div>

                <section class="login-card" aria-labelledby="login-title">
                    <div class="login-progress" aria-hidden="true"><span></span></div>

                    <div class="login-card-head">
                        <span class="login-chip">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            Acceso seguro
                        </span>

                        <h2 id="login-title" class="login-card-title">Iniciar sesión</h2>
                        <p class="login-card-sub">Ingresa tus credenciales para acceder al sistema</p>
                    </div>

                    <form method="POST" action="{{ route('login') }}" class="login-form">
                        @csrf

                        @if (session('status'))
                            <div class="login-alert" role="status">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif

                        <div class="login-field">
                            <label for="email" class="login-label">Correo electrónico</label>
                            <div class="login-control">
                                <svg class="login-control-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    placeholder="correo@ejemplo.com"
                                    class="login-input"
                                    aria-describedby="email-error"
                                />
                            </div>
                            @error('email')
                                <p id="email-error" class="login-error" role="alert">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="login-field">
                            <label for="password" class="login-label">Contraseña</label>
                            <div class="login-control">
                                <svg class="login-control-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="••••••••"
                                    class="login-input login-input--password"
                                    aria-describedby="password-error"
                                />
                                <button
                                    type="button"
                                    class="login-eye"
                                    onclick="togglePasswordVisibility()"
                                    aria-label="Mostrar u ocultar contraseña"
                                >
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" data-visible aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg class="hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" data-hidden aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L3 3m8.278 8.278a2 2 0 012.829 0" />
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p id="password-error" class="login-error" role="alert">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="login-row">
                            <label for="remember" class="login-remember">
                                <input
                                    id="remember"
                                    name="remember"
                                    type="checkbox"
                                    value="1"
                                    {{ old('remember') ? 'checked' : '' }}
                                />
                                <span>Recordarme</span>
                            </label>

                            <span class="login-help">
                                <a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                            </span>
                        </div>

                        <button type="submit" class="login-submit" id="login-submit">
                            <span class="login-submit-idle">
                                <span>Iniciar sesión</span>
                                <svg class="login-submit-arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 12h14m-6-6l6 6-6 6" />
                                </svg>
                            </span>

                            <span class="login-submit-loading" aria-hidden="true">
                                <span class="login-spinner"></span>
                                <span class="login-submit-loading-text">
                                    Validando credenciales<span class="login-dots"><i></i><i></i><i></i></span>
                                </span>
                            </span>
                        </button>

                        <p class="login-status" role="status" aria-live="polite">
                            <span class="login-status-dot" aria-hidden="true"></span>
                            <span>Preparando tu sesión, un momento…</span>
                        </p>
                    </form>

                    <p class="login-footnote">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        Acceso restringido &middot; Solo personal autorizado
                    </p>
                </section>

                <p class="mt-6 text-center text-xs" style="color: var(--lg-muted);">
                    &copy; {{ date('Y') }} FarmaERP &middot; Plataforma multi-sucursal
                </p>
            </div>
        </main>
    </div>

    <script>
        function togglePasswordVisibility() {
            const input = document.getElementById('password');
            const visibleIcon = document.querySelector('[data-visible]');
            const hiddenIcon = document.querySelector('[data-hidden]');

            if (input.type === 'password') {
                input.type = 'text';
                visibleIcon.classList.add('hidden');
                hiddenIcon.classList.remove('hidden');
            } else {
                input.type = 'password';
                visibleIcon.classList.remove('hidden');
                hiddenIcon.classList.add('hidden');
            }
        }

        // Estado de carga del login: al enviar el formulario se cruzan las capas
        // del botón y se muestra un overlay a pantalla completa con el progreso
        // de la validación, bloqueando envíos duplicados mientras el servidor
        // comprueba las credenciales.
        (() => {
            const form = document.querySelector('.login-form');
            const card = document.querySelector('.login-card');
            const button = document.getElementById('login-submit');
            const overlay = document.getElementById('login-loading');
            if (!form || !button) return;

            const mensaje = overlay ? overlay.querySelector('[data-loading-message]') : null;
            const mensajes = [
                'Validando tus credenciales…',
                'Comprobando permisos de acceso…',
                'Preparando tu entorno de trabajo…',
            ];
            let indiceMensaje = 0;
            let cicloMensajes = null;

            function mostrarOverlay() {
                if (!overlay) return;

                overlay.classList.add('is-visible');
                overlay.setAttribute('aria-hidden', 'false');
                document.body.classList.add('login-cargando');

                if (!mensaje) return;

                indiceMensaje = 0;
                mensaje.textContent = mensajes[0];
                mensaje.classList.add('is-swapping');

                clearInterval(cicloMensajes);
                cicloMensajes = setInterval(() => {
                    indiceMensaje = (indiceMensaje + 1) % mensajes.length;
                    mensaje.classList.remove('is-swapping');
                    void mensaje.offsetWidth;
                    mensaje.textContent = mensajes[indiceMensaje];
                    mensaje.classList.add('is-swapping');
                }, 1800);
            }

            function ocultarOverlay() {
                if (!overlay) return;

                overlay.classList.remove('is-visible');
                overlay.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('login-cargando');

                clearInterval(cicloMensajes);
                cicloMensajes = null;
            }

            function activarCarga() {
                button.dataset.loading = 'true';
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                form.classList.add('is-loading');
                form.setAttribute('aria-busy', 'true');
                if (card) card.classList.add('is-loading');
                mostrarOverlay();
            }

            function restaurar() {
                button.dataset.loading = 'false';
                button.disabled = false;
                button.removeAttribute('aria-busy');
                form.classList.remove('is-loading');
                form.removeAttribute('aria-busy');
                if (card) card.classList.remove('is-loading');
                ocultarOverlay();
            }

            form.addEventListener('submit', (evento) => {
                if (button.dataset.loading === 'true') {
                    evento.preventDefault();
                    return;
                }

                activarCarga();
            });

            // Si el navegador restaura la página desde la caché (botón atrás),
            // se vuelve al estado normal para poder reintentar el inicio.
            window.addEventListener('pageshow', (evento) => {
                if (evento.persisted) restaurar();
            });
        })();

        // Parallax del panel lateral: desplazamiento máximo ~14px, con
        // interpolación para que el movimiento sea suave. Se desactiva con
        // prefers-reduced-motion y en táctil.
        (() => {
            const aside = document.getElementById('login-aside');
            if (!aside) return;
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

            const capas = aside.querySelectorAll('[data-depth]');
            if (!capas.length) return;

            let objetivoX = 0, objetivoY = 0, actualX = 0, actualY = 0, raf = null;

            function animar() {
                actualX += (objetivoX - actualX) * 0.06;
                actualY += (objetivoY - actualY) * 0.06;

                capas.forEach((capa) => {
                    const profundidad = parseFloat(capa.dataset.depth || '0');
                    const x = (actualX * profundidad * 220).toFixed(2);
                    const y = (actualY * profundidad * 220).toFixed(2);
                    capa.style.transform = `translate3d(${x}px, ${y}px, 0)`;
                });

                if (Math.abs(objetivoX - actualX) > 0.0005 || Math.abs(objetivoY - actualY) > 0.0005) {
                    raf = requestAnimationFrame(animar);
                } else {
                    raf = null;
                }
            }

            function solicitar() {
                if (!raf) raf = requestAnimationFrame(animar);
            }

            window.addEventListener('pointermove', (evento) => {
                if (evento.pointerType === 'touch') return;
                objetivoX = evento.clientX / window.innerWidth - 0.5;
                objetivoY = evento.clientY / window.innerHeight - 0.5;
                solicitar();
            }, { passive: true });

            document.addEventListener('pointerleave', () => {
                objetivoX = 0;
                objetivoY = 0;
                solicitar();
            });
        })();
    </script>

    @fluxScripts
</body>
</html>
