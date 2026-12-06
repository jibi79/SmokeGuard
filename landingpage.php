<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SmokeGuard</title>
    <link rel="icon" type="image/png" href="assets/smokeguard-logo.png" />
    <style>
      /* Shared colors and visual styles for the public landing page. */
      :root {
        --bg: #14161a;
        --bg-soft: #1b1f23;
        --card: rgba(255,255,255,0.02);
        --card-2: rgba(255,255,255,0.04);
        --line: rgba(255,255,255,0.09);
        --text: #f5f0ea;
        --muted: rgba(255,255,255,0.7);
        --orange: #ff5a2e;
        --orange-soft: #ff6d41;
        --yellow: #f0bc56;
        --green: #5ad495;
      }

      * { box-sizing: border-box; }
      html {
        scroll-behavior: smooth;
        color-scheme: dark;
      }
      body {
        margin: 0;
        background: var(--bg);
        color: var(--text);
        font-family: Arial, Helvetica, sans-serif;
        line-height: 1.35;
        min-width: 320px;
        overflow-x: hidden;
      }

      a { text-decoration: none; color: inherit; }
      button { font: inherit; }

      .page {
        width: min(1218px, calc(100% - 64px));
        margin: 0 auto;
        padding: 18px 0 26px;
      }

      .topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 4px 0 14px;
        border-bottom: 1px solid var(--line);
      }

      .brand {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-weight: 900;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        font-size: 0.9rem;
      }

      .brand-logo {
        width: 34px;
        height: 34px;
        object-fit: contain;
      }

      .brand-mark {
        width: 18px;
        height: 18px;
        background: linear-gradient(145deg, var(--orange), #d84d2b);
        border-radius: 7px 8px 8px 6px;
        position: relative;
        transform: rotate(-45deg);
        box-shadow: inset 0 0 0 1px rgba(0,0,0,0.18);
      }

      .brand-mark::before {
        content: "";
        position: absolute;
        width: 9px;
        height: 9px;
        background: rgba(255,255,255,0.17);
        border-radius: 50%;
        left: 5px;
        top: 5px;
      }

      .sign-in {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255,255,255,0.18);
        background: transparent;
        color: var(--text);
        border-radius: 999px;
        padding: 9px 18px;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        line-height: 1;
        cursor: pointer;
      }

      .hero {
        padding-top: 12px;
      }

      .meta-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        color: rgba(255,255,255,0.68);
        font-size: 0.7rem;
        letter-spacing: 0.15em;
        text-transform: uppercase;
        font-weight: 700;
        margin-bottom: 12px;
      }

      .headline {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 20px;
      }

      .headline h1 {
        margin: 0;
        font-size: clamp(5rem, 9vw, 15rem);
        line-height: 0.8;
        font-weight: 950;
        letter-spacing: -0.06em;
        text-transform: uppercase;
        white-space: nowrap;
      }

      .light {
        color: var(--text);
      }

      .highlight {
        color: var(--orange);
        display: inline-block;
      }

      .signal {
        width: 150px;
        height: 150px;
        min-width: 150px;
        position: relative;
        margin-right: 10px;
      }

      .signal::before,
      .signal::after {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: 50%;
      }

      .signal::before {
        border: 3px solid rgba(255, 90, 46, 0.98);
        box-shadow: 0 0 0 14px rgba(255,90,46,0.08);
      }

      .signal::after {
        inset: 58px;
        background: var(--orange);
        box-shadow: 0 0 0 12px rgba(255,90,46,0.18);
      }

      .subhead {
        margin-top: 12px;
        color: rgba(255,255,255,0.72);
        font-size: 1.1rem;
        font-weight: 400;
        letter-spacing: -0.03em;
      }

      .cta-row {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-top: 18px;
      }

      .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: 0 24px;
        border-radius: 999px;
        border: 1px solid rgba(255,255,255,0.22);
        background: var(--orange);
        color: var(--text);
        text-decoration: none;
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.02em;
      }

      .btn.secondary {
        background: transparent;
      }

      .ticker {
        position: relative;
        margin-top: 16px;
        background: var(--orange);
        color: #1c1f23;
        font-size: 0.8rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        font-weight: 900;
        padding: 12px 18px;
      }

      .ticker-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
      }

      .ticker-inner span:last-child {
        opacity: 0.8;
      }

      .feature-grid {
        display: grid;
        grid-template-columns: 1.05fr 0.95fr;
        gap: 24px;
        margin-top: 30px;
      }

      .reveal {
        opacity: 0;
        transform: translateY(32px) scale(0.98);
        transition: opacity 0.9s ease, transform 0.9s cubic-bezier(0.2, 0.75, 0.2, 1);
      }

      .reveal.is-visible {
        opacity: 1;
        transform: translateY(0) scale(1);
      }

      .reveal[data-delay="1"] { transition-delay: 0.08s; }
      .reveal[data-delay="2"] { transition-delay: 0.16s; }
      .reveal[data-delay="3"] { transition-delay: 0.24s; }
      .reveal[data-delay="4"] { transition-delay: 0.32s; }

      .stack {
        display: grid;
        gap: 24px;
      }

      .panel {
        background: rgba(255,255,255,0.02);
        border: 1px solid rgba(255,255,255,0.07);
        border-radius: 22px;
        min-height: 258px;
        position: relative;
        perspective: 1200px;
      }

      .flip-card {
        display: block;
        height: 100%;
        min-height: 258px;
      }

      .flip-card-inner {
        position: relative;
        width: 100%;
        height: 100%;
        min-height: 258px;
        transform-style: preserve-3d;
        transition: transform 0.9s cubic-bezier(0.2, 0.75, 0.2, 1);
      }

      .flip-card:hover .flip-card-inner,
      .flip-card:focus-within .flip-card-inner {
        transform: rotateY(180deg);
      }

      .card-face {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        padding: 22px 22px 18px;
        border-radius: 22px;
        border: 1px solid rgba(255,255,255,0.07);
        background: linear-gradient(180deg, rgba(255,255,255,0.03), rgba(255,255,255,0.02));
        backface-visibility: hidden;
        overflow: hidden;
      }

      .card-face::before {
        content: "";
        position: absolute;
        inset: 0 auto auto 0;
        width: 100%;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.18), transparent);
      }

      .card-back {
        transform: rotateY(180deg);
        background: linear-gradient(135deg, rgba(255,90,46,0.12), rgba(255,255,255,0.03));
      }

      .card-back .chip-row {
        margin-top: auto;
      }

      .panel-title {
        margin: 0;
        font-size: clamp(2.1rem, 4vw, 4.7rem);
        line-height: 0.8;
        letter-spacing: -0.08em;
        text-transform: uppercase;
        font-weight: 900;
      }

      .panel-label {
        color: rgba(255,255,255,0.68);
        font-size: 0.68rem;
        letter-spacing: 0.15em;
        text-transform: uppercase;
        font-weight: 800;
        margin-bottom: 10px;
        display: inline-block;
      }

      .panel-copy {
        color: rgba(255,255,255,0.72);
        font-size: 1rem;
        max-width: 520px;
        margin-top: 16px;
        line-height: 1.28;
      }

      .chip-row {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
        margin-top: 20px;
      }

      .chip {
        border: 1px solid rgba(255,255,255,0.18);
        border-radius: 999px;
        padding: 7px 11px;
        font-size: 0.7rem;
        font-weight: 700;
        color: rgba(255,255,255,0.8);
        letter-spacing: 0.04em;
        text-transform: uppercase;
      }

      .status-panel {
        background: rgba(255,255,255,0.03);
        padding: 20px 20px 18px;
      }

      .status-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        min-height: 30px;
        margin-bottom: 8px;
      }

      .kitchen-title {
        margin: 0;
        font-size: clamp(2.1rem, 3vw, 3.4rem);
        line-height: 1;
        letter-spacing: -0.06em;
        font-weight: 900;
      }

      .warning-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.1);
        color: #f0d7a7;
        border-radius: 999px;
        padding: 7px 10px;
        font-size: 0.64rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        font-weight: 800;
      }

      .warning-pill::before {
        content: "";
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--yellow);
        box-shadow: 0 0 0 5px rgba(240,188,86,0.14);
      }

      .reading {
        margin-top: 2px;
        display: flex;
        align-items: baseline;
      }

      .reading-value {
        font-size: clamp(3.4rem, 5vw, 6rem);
        line-height: 0.85;
        letter-spacing: -0.08em;
        font-weight: 900;
      }

      .meter-wrap {
        margin-top: 12px;
      }

      .meter-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 0.7rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.7);
        font-weight: 800;
      }

      .meter {
        width: 100%;
        height: 10px;
        background: rgba(255,255,255,0.08);
        border-radius: 999px;
        margin-top: 8px;
        overflow: hidden;
      }

      .meter > span {
        display: block;
        height: 100%;
        width: 67%;
        border-radius: inherit;
        background: linear-gradient(90deg, #f0b657 0%, var(--orange) 100%);
      }

      .mini-list {
        margin-top: 18px;
        border-top: 1px solid rgba(255,255,255,0.08);
      }

      .mini-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-top: 10px;
        margin-top: 8px;
        color: rgba(255,255,255,0.72);
        font-size: 0.7rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        font-weight: 800;
      }

      .mini-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        padding: 6px 10px;
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.08);
        color: var(--text);
      }

      .mini-pill::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--green);
        display: inline-block;
        margin-right: 7px;
      }

      .home-panel {
        background: rgba(255,255,255,0.02);
        padding: 20px 20px 18px;
      }

      .chart-preview {
        margin-top: 30px;
        padding: 22px 24px 16px;
        border: 1px solid rgba(255,255,255,0.09);
        border-radius: 22px;
        background: rgba(255,255,255,0.02);
      }

      .chart-preview-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 18px;
      }

      .chart-preview-label {
        color: rgba(255,255,255,0.68);
        font-size: 0.68rem;
        letter-spacing: 0.15em;
        text-transform: uppercase;
        font-weight: 800;
      }

      .chart-preview-title {
        margin: 8px 0 0;
        font-size: clamp(2rem, 4vw, 3.5rem);
        line-height: 0.95;
        letter-spacing: -0.07em;
        font-weight: 900;
      }

      .chart-preview-copy,
      .chart-preview-note {
        color: rgba(255,255,255,0.68);
        font-size: 0.84rem;
      }

      .chart-preview-copy {
        margin: 8px 0 0;
      }

      .sample-badge {
        flex: 0 0 auto;
        padding: 7px 10px;
        border: 1px solid rgba(255,255,255,0.16);
        border-radius: 999px;
        color: #ffd2c5;
        font-size: 0.65rem;
        font-weight: 800;
        letter-spacing: 0.1em;
        text-transform: uppercase;
      }

      #landingAlertActivityChart {
        width: 100%;
        height: 300px;
        margin-top: 8px;
      }

      .chart-preview-note {
        margin: 0;
        font-size: 0.72rem;
      }

      .home-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        min-height: 30px;
        margin-bottom: 10px;
      }

      .home-title {
        margin: 0;
        font-size: clamp(2rem, 3vw, 3rem);
        line-height: 1;
        letter-spacing: -0.06em;
        font-weight: 900;
      }

      .safe-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 10px;
        border-radius: 999px;
        border: 1px solid rgba(255,255,255,0.1);
        background: rgba(255,255,255,0.04);
        color: rgba(255,255,255,0.8);
        font-size: 0.62rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        font-weight: 800;
      }

      .safe-pill::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--green);
        box-shadow: 0 0 0 5px rgba(90,212,149,0.12);
      }

      .rooms {
        margin-top: 8px;
        display: grid;
        gap: 10px;
      }

      .room-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        padding: 10px 0;
        border-bottom: 1px solid rgba(255,255,255,0.08);
      }

      .room-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
      }

      .room-name {
        font-size: 1.08rem;
        font-weight: 600;
        color: rgba(255,255,255,0.86);
        letter-spacing: -0.04em;
      }

      .room-meta {
        display: flex;
        align-items: center;
        gap: 12px;
      }

      .room-value {
        font-size: 1.05rem;
        font-weight: 900;
      }

      .room-status {
        padding: 5px 8px;
        border-radius: 999px;
        font-size: 0.62rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        font-weight: 800;
      }

      .room-status.safe {
        background: rgba(90,212,149,0.12);
        color: #7ad8a6;
      }

      .room-status.warn {
        background: rgba(240,188,86,0.12);
        color: #f0c865;
      }

      .cta {
        margin-top: 28px;
      }

      .cta h2 {
        margin: 0;
        font-size: clamp(4rem, 8vw, 12rem);
        line-height: 0.82;
        letter-spacing: -0.1em;
        font-weight: 950;
        text-transform: uppercase;
      }

      .cta .btn {
        margin-top: 18px;
      }

      footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        border-top: 1px solid rgba(255,255,255,0.08);
        padding-top: 18px;
        margin-top: 22px;
        color: rgba(255,255,255,0.64);
        font-size: 0.72rem;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        font-weight: 800;
      }

      /* Adjust feature cards and chart layout for smaller screens. */
      @media (max-width: 980px) {
        .headline {
          display: block;
        }

        .headline h1 {
          white-space: normal;
        }

        .signal {
          margin-top: 10px;
          width: 120px;
          height: 120px;
          min-width: 120px;
        }

        .feature-grid {
          grid-template-columns: 1fr;
        }
      }

      @media (max-width: 620px) {
        .page {
          width: min(100% - 24px, 1200px);
        }

        .topbar {
          padding-top: 0;
        }

        .meta-row {
          display: block;
          font-size: 0.6rem;
          letter-spacing: 0.1em;
        }

        .meta-row span + span {
          display: block;
          margin-top: 5px;
        }

        .headline h1 {
          font-size: clamp(3.2rem, 18vw, 6.5rem);
          letter-spacing: -0.08em;
        }

        .subhead {
          font-size: 0.96rem;
        }

        .cta-row {
          flex-wrap: wrap;
        }

        .btn {
          width: 100%;
        }

        .ticker {
          font-size: 0.68rem;
          letter-spacing: 0.08em;
        }

        .ticker-inner {
          display: block;
        }

        .panel {
          padding: 20px 16px 16px;
        }

        .status-head,
        .home-head {
          display: block;
        }

        .warning-pill,
        .safe-pill {
          margin-top: 8px;
        }

        .mini-row,
        .room-row {
          flex-wrap: wrap;
        }

        .chart-preview {
          padding: 18px 14px 14px;
        }

        .chart-preview-head {
          display: block;
        }

        .sample-badge {
          display: inline-flex;
          margin-top: 12px;
        }

        #landingAlertActivityChart {
          height: 250px;
        }

        footer {
          flex-wrap: wrap;
          flex-direction: column;
          align-items: flex-start;
        }
      }
    </style>
  </head>
  <body>
    <div class="page">
      <!-- Public header with a direct route to sign in. -->
      <header class="topbar">
        <div class="brand">
          <img class="brand-logo" src="assets/smokeguard-logo.png" alt="" />
          <span>SmokeGuard</span>
        </div>
        <a class="sign-in" href="login.php" aria-label="Sign in">Sign in</a>
      </header>

      <!-- Hero section introduces SmokeGuard and links to account creation. -->
      <section class="hero reveal">
        <div class="meta-row">
          <span>IoT smoke detection and early warning</span>
          <span>Small device, big heads-up.</span>
        </div>

        <div class="headline">
          <h1>
            <span class="light">Smoke.</span><br>
            <span class="light">Caught</span><br>
            <span class="highlight">Early.</span>
          </h1>
          <div class="signal" aria-label="Smoke alert signal"></div>
        </div>

        <div class="subhead">A sensor on site. A buzzer when it matters. A heads-up whenever you are.</div>

        <div class="cta-row">
          <a class="btn" href="register.php">Get started</a>
          <a class="btn secondary" href="register.php">View demo</a>
        </div>
      </section>

      <div class="ticker reveal" data-delay="1">
        <div class="ticker-inner">
          <span>Scroll ↓</span>
          <span>For homes, small stores &amp; indoor spaces</span>
        </div>
      </div>

      <!-- Feature cards and illustrative dashboard previews. -->
      <section class="feature-grid reveal" data-delay="2">
        <div class="stack">
          <article class="panel flip-card reveal" data-delay="1" tabindex="0">
            <div class="flip-card-inner">
              <div class="card-face card-front">
                <span class="panel-label">01 / Your first line of defense</span>
                <h2 class="panel-title">The Sensor</h2>
                <div class="panel-copy">Small footprint. Loud when it counts. The sensor and microcontroller watch smoke levels, sound an on-site buzzer above the threshold, and send alerts over Wi‑Fi.</div>
                <div class="chip-row">
                  <span class="chip">Offline buzzer</span>
                  <span class="chip">Wi‑Fi</span>
                  <span class="chip">Low power</span>
                </div>
              </div>

              <div class="card-face card-back">
                <span class="panel-label">01 / What it does</span>
                <h2 class="panel-title">Fast alert</h2>
                <div class="panel-copy">Detects smoke early, triggers a local siren, and notifies the right people with enough time to react before conditions escalate.</div>
                <div class="chip-row">
                  <span class="chip">2.4s trigger</span>
                  <span class="chip">Battery backup</span>
                  <span class="chip">Local alarm</span>
                </div>
              </div>
            </div>
          </article>

          <article class="panel flip-card reveal" data-delay="3" tabindex="0">
            <div class="flip-card-inner">
              <div class="card-face card-front">
                <span class="panel-label">02 / Stay in the know</span>
                <h2 class="panel-title">The Dashboard</h2>
                <div class="panel-copy">Your whole space, one clear view. See live smoke levels, check room status, and keep your alert contacts close.</div>
                <div class="chip-row">
                  <span class="chip">Real-time</span>
                  <span class="chip">Email</span>
                  <span class="chip">Alerts</span>
                </div>
              </div>

              <div class="card-face card-back">
                <span class="panel-label">02 / Always on</span>
                <h2 class="panel-title">Live view</h2>
                <div class="panel-copy">Track room health instantly, review recent events, and keep your household or business informed from anywhere.</div>
                <div class="chip-row">
                  <span class="chip">Live data</span>
                  <span class="chip">History</span>
                  <span class="chip">Notifications</span>
                </div>
              </div>
            </div>
          </article>
        </div>

        <div class="stack">
          <article class="panel status-panel reveal" data-delay="4">
            <div class="status-head">
              <h3 class="kitchen-title">Kitchen</h3>
              <span class="warning-pill">Warning</span>
            </div>

            <div class="reading">
              <span class="reading-value">85</span>
            </div>

            <div class="meter-wrap">
              <div class="meter-label">
                <span>Smoke level</span>
                <span>300</span>
              </div>
              <div class="meter"><span></span></div>
            </div>

            <div class="mini-list">
              <div class="mini-row">
                <span>Wi‑Fi connected</span>
                <span class="mini-pill">Online</span>
              </div>
              <div class="mini-row">
                <span>Updated</span>
                <span>Just now</span>
              </div>
            </div>
          </article>

          <article class="panel home-panel reveal" data-delay="5">
            <div class="home-head">
              <h3 class="home-title">My Home</h3>
              <span class="safe-pill">All safe</span>
            </div>

            <div class="rooms">
              <div class="room-row">
                <span class="room-name">Living Room</span>
                <div class="room-meta">
                  <span class="room-value">24</span>
                  <span class="room-status safe">Safe</span>
                </div>
              </div>

              <div class="room-row">
                <span class="room-name">Bedroom</span>
                <div class="room-meta">
                  <span class="room-value">18</span>
                  <span class="room-status safe">Safe</span>
                </div>
              </div>

              <div class="room-row">
                <span class="room-name">Kitchen</span>
                <div class="room-meta">
                  <span class="room-value">85</span>
                  <span class="room-status warn">Warning</span>
                </div>
              </div>
            </div>
          </article>
        </div>
      </section>

      <!-- Sample chart only; it is not connected to a live sensor or user data. -->
      <section class="chart-preview reveal" aria-labelledby="activityChartTitle" data-delay="3">
        <div class="chart-preview-head">
          <div>
            <span class="chart-preview-label">03 / Trends at a glance</span>
            <h2 class="chart-preview-title" id="activityChartTitle">Alert activity</h2>
            <p class="chart-preview-copy">A weekly view of how alert history can be summarized in the SmokeGuard dashboard.</p>
          </div>
          <span class="sample-badge">Illustrative data</span>
        </div>
        <div id="landingAlertActivityChart" aria-label="Example column chart showing daily alert counts over one week"></div>
        <p class="chart-preview-note">Sample counts for demonstration only. This preview is not connected to a live smoke sensor.</p>
      </section>

      <!-- Final call to action and site footer. -->
      <section class="cta reveal" data-delay="6">
        <h2>Let's keep your<br>space safe.</h2>
        <a class="btn" href="register.php">Get started</a>
      </section>

      <footer class="reveal" data-delay="7">
        <div class="brand">
          <img class="brand-logo" src="assets/smokeguard-logo.png" alt="" style="width:28px;height:28px;" />
          <span>SmokeGuard</span>
        </div>
        <span>© 2026 SmokeGuard.</span>
      </footer>
    </div>

    <!-- Animate sections as they enter view and draw the illustrative weekly chart. -->
    <script src="node_modules/highcharts/highcharts.js"></script>
    <script>
      // Reveal each marked section once it scrolls into the viewport.
      const revealEls = document.querySelectorAll('.reveal');

      const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            revealObserver.unobserve(entry.target);
          }
        });
      }, {
        threshold: 0.12,
        rootMargin: '0px 0px -5% 0px'
      });

      revealEls.forEach((el) => revealObserver.observe(el));

      // Render sample counts for the landing-page preview (not live alert history).
      try {
        Highcharts.chart('landingAlertActivityChart', {
          chart: {
            type: 'column',
            backgroundColor: 'transparent',
            style: { fontFamily: 'Arial, Helvetica, sans-serif' }
          },
          title: { text: null },
          credits: { enabled: false },
          xAxis: {
            categories: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            lineColor: 'rgba(255,255,255,0.12)',
            tickColor: 'rgba(255,255,255,0.12)',
            labels: { style: { color: 'rgba(255,255,255,0.68)' } }
          },
          yAxis: {
            min: 0,
            allowDecimals: false,
            title: { text: 'Alerts', style: { color: 'rgba(255,255,255,0.68)' } },
            gridLineColor: 'rgba(255,255,255,0.08)',
            labels: { style: { color: 'rgba(255,255,255,0.68)' } }
          },
          legend: { enabled: false },
          tooltip: { pointFormat: '<b>{point.y}</b> sample alert(s)' },
          plotOptions: {
            column: {
              color: '#ff5a2e',
              borderRadius: 3,
              pointPadding: 0.12,
              groupPadding: 0.1
            }
          },
          series: [{
            name: 'Sample alerts',
            data: [0, 1, 0, 2, 1, 0, 1]
          }]
        });
      } catch (error) {
        console.error('Could not render landing page alert activity chart:', error);
        document.querySelector('.chart-preview-note').textContent = 'The chart preview could not be loaded.';
      }
    </script>
  </body>
</html>
