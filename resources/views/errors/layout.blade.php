<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') - {{ config('app.name', 'RA Al Kautsar') }}</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
        <style>
            :root {
                --bg-base: #f8fafc;
                --text-main: #0f172a;
                --text-muted: #64748b;
                --card-bg: rgba(255, 255, 255, 0.82);
                --card-border: rgba(255, 255, 255, 0.8);
                --card-shadow: 0 25px 60px -15px rgba(2, 132, 199, 0.15), 0 0 0 1px rgba(186, 230, 253, 0.4);
                --dot-color: rgba(2, 132, 199, 0.12);
                --btn-bg: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
                --btn-glow: rgba(2, 132, 199, 0.35);
            }
            @media (prefers-color-scheme: dark) {
                :root {
                    --bg-base: #090d16;
                    --text-main: #f8fafc;
                    --text-muted: #94a3b8;
                    --card-bg: rgba(15, 23, 42, 0.78);
                    --card-border: rgba(255, 255, 255, 0.08);
                    --card-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(56, 189, 248, 0.2);
                    --dot-color: rgba(56, 189, 248, 0.14);
                    --btn-bg: linear-gradient(135deg, #0284c7 0%, #38bdf8 100%);
                    --btn-glow: rgba(56, 189, 248, 0.4);
                }
            }
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body {
                font-family: 'Nunito', system-ui, -apple-system, sans-serif;
                background-color: var(--bg-base);
                color: var(--text-main);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                overflow-x: hidden;
                position: relative;
                padding: 1.5rem;
            }

            /* Patterncraft Dot Matrix Grid */
            .bg-pattern {
                position: absolute;
                inset: 0;
                background-image: radial-gradient(var(--dot-color) 1.5px, transparent 1.5px);
                background-size: 28px 28px;
                mask-image: radial-gradient(circle at center, black 40%, transparent 85%);
                -webkit-mask-image: radial-gradient(circle at center, black 40%, transparent 85%);
                pointer-events: none;
                z-index: 1;
            }

            /* Feral UI & Neat Glowing Mesh Orbs */
            .orb {
                position: absolute;
                border-radius: 50%;
                filter: blur(80px);
                opacity: 0.65;
                pointer-events: none;
                z-index: 0;
                animation: floatOrb 12s ease-in-out infinite alternate;
            }
            .orb-1 {
                top: 10%;
                left: 15%;
                width: 380px;
                height: 380px;
                background: radial-gradient(circle, #38bdf8 0%, rgba(2, 132, 199, 0.4) 70%, transparent 100%);
            }
            .orb-2 {
                bottom: 12%;
                right: 15%;
                width: 420px;
                height: 420px;
                background: radial-gradient(circle, #fbbf24 0%, rgba(245, 158, 11, 0.35) 70%, transparent 100%);
                animation-delay: -5s;
            }
            .orb-3 {
                top: 45%;
                left: 55%;
                width: 300px;
                height: 300px;
                background: radial-gradient(circle, #818cf8 0%, rgba(99, 102, 241, 0.3) 70%, transparent 100%);
                animation-delay: -8s;
            }

            @keyframes floatOrb {
                0% { transform: translate(0, 0) scale(1); }
                50% { transform: translate(30px, -20px) scale(1.08); }
                100% { transform: translate(-20px, 30px) scale(0.95); }
            }

            /* Beautiful UI Bento & Frosted Glass Card */
            .glass-card {
                position: relative;
                z-index: 10;
                width: 100%;
                max-width: 520px;
                background: var(--card-bg);
                backdrop-filter: blur(28px);
                -webkit-backdrop-filter: blur(28px);
                border: 1px solid var(--card-border);
                box-shadow: var(--card-shadow);
                border-radius: 2.25rem;
                padding: 3rem 2.25rem;
                text-align: center;
                transition: transform 0.3s ease;
            }

            /* Badge pill */
            .status-pill {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                padding: 0.35rem 0.9rem;
                border-radius: 9999px;
                background: rgba(2, 132, 199, 0.08);
                border: 1px solid rgba(56, 189, 248, 0.3);
                font-family: 'Plus Jakarta Sans', sans-serif;
                font-size: 0.75rem;
                font-weight: 700;
                color: #0284c7;
                margin-bottom: 1.5rem;
            }
            @media (prefers-color-scheme: dark) {
                .status-pill {
                    background: rgba(56, 189, 248, 0.12);
                    color: #38bdf8;
                }
            }
            .status-dot {
                width: 8px;
                height: 8px;
                border-radius: 50%;
                background: #f59e0b;
                box-shadow: 0 0 10px #f59e0b;
                animation: pulseDot 2s infinite;
            }
            @keyframes pulseDot {
                0%, 100% { transform: scale(1); opacity: 1; }
                50% { transform: scale(1.3); opacity: 0.7; }
            }

            /* Futuristic Gradient Code */
            .kode {
                font-family: 'Plus Jakarta Sans', sans-serif;
                font-size: 6rem;
                font-weight: 900;
                line-height: 1;
                letter-spacing: -0.05em;
                background: linear-gradient(135deg, #0284c7 0%, #38bdf8 40%, #f59e0b 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                filter: drop-shadow(0 10px 20px rgba(2, 132, 199, 0.25));
                margin-bottom: 0.75rem;
            }

            h1 {
                font-family: 'Plus Jakarta Sans', sans-serif;
                font-size: 1.5rem;
                font-weight: 800;
                margin-bottom: 0.75rem;
                letter-spacing: -0.02em;
            }

            p.message {
                color: var(--text-muted);
                font-size: 0.95rem;
                line-height: 1.6;
                margin-bottom: 2rem;
            }

            /* Tactile Glowing Button (Uiverse style) */
            .btn-action {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.5rem;
                background: var(--btn-bg);
                color: #ffffff;
                text-decoration: none;
                font-family: 'Plus Jakarta Sans', sans-serif;
                font-weight: 700;
                font-size: 0.9rem;
                padding: 0.85rem 1.85rem;
                border-radius: 1.25rem;
                box-shadow: 0 10px 25px -5px var(--btn-glow);
                transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
                border: 1px solid rgba(255, 255, 255, 0.25);
            }
            .btn-action:hover {
                transform: translateY(-2px) scale(1.02);
                box-shadow: 0 16px 32px -4px var(--btn-glow);
            }
            .btn-action:active {
                transform: translateY(1px) scale(0.99);
            }

            .footer-info {
                margin-top: 2rem;
                font-size: 0.75rem;
                color: var(--text-muted);
                letter-spacing: 0.02em;
            }
        </style>
    </head>
    <body>
        <div class="bg-pattern"></div>
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>

        <main class="glass-card">
            <div class="status-pill">
                <span class="status-dot"></span>
                <span>TELAGA v2 &bull; RA Al Kautsar</span>
            </div>

            <div class="kode">@yield('code', '404')</div>
            <h1>@yield('title')</h1>
            <p class="message">@yield('message')</p>

            <a href="{{ url('/') }}" class="btn-action">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                <span>Kembali ke Beranda</span>
            </a>

            <div class="footer-info">
                Pendidikan Anak Usia Dini &bull; Berbasis Sentra & Karakter Islami
            </div>
        </main>
    </body>
</html>
