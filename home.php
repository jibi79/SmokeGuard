<?php
// Protect the private dashboard with the shared server-side session check.
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'session.php';
requireAuthenticatedSession();
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SmokeGuard — My Home</title>
    <link rel="icon" type="image/png" href="assets/smokeguard-logo.png" />
    <style>
      /* Shared colors and base dashboard layout. */
      :root {
        --bg: #121417;
        --bg-2: #181d22;
        --sidebar: #121417;
        --panel: rgba(255,255,255,0.03);
        --panel-2: rgba(255,255,255,0.045);
        --line: rgba(255,255,255,0.08);
        --line-soft: rgba(255,255,255,0.06);
        --text: #f4efe9;
        --muted: rgba(255,255,255,0.66);
        --muted-2: rgba(255,255,255,0.52);
        --orange: #ff5b35;
        --orange-2: #ff6c45;
        --red: #f14545;
        --red-2: #ff5b5b;
        --green: #34d582;
        --green-soft: rgba(52,213,130,0.12);
        --yellow: #f0c870;
        --shadow: rgba(0,0,0,0.35);
      }

      * { box-sizing: border-box; }
      html, body {
        margin: 0;
        min-height: 100%;
        background: var(--bg);
        color: var(--text);
        font-family: Arial, Helvetica, sans-serif;
      }

      body {
        min-width: 320px;
      }

      a { color: inherit; text-decoration: none; }
      button { font: inherit; }

      .app {
        display: flex;
        min-height: 100vh;
        background: var(--bg);
      }

      /* Sidebar workspace navigation and account controls. */
      .sidebar {
        width: 280px;
        border-right: 1px solid var(--line);
        background: rgba(18,20,23,0.96);
        padding: 18px 16px 12px;
        display: flex;
        flex-direction: column;
      }

      .brand {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 2px 6px 18px;
        font-weight: 900;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        font-size: 0.95rem;
      }

      .brand-logo {
        width: 34px;
        height: 34px;
        object-fit: contain;
      }

      .brand-mark {
        display: inline-block;
        width: 18px;
        height: 18px;
        border-radius: 6px 7px 7px 5px;
        transform: rotate(-45deg);
        position: relative;
        background: linear-gradient(145deg, var(--orange), #d84d2b);
        box-shadow: inset 0 0 0 1px rgba(0,0,0,0.18);
      }

      .brand-mark::before {
        content: "";
        position: absolute;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: rgba(255,255,255,0.18);
        top: 5px;
        left: 5px;
      }

      .workspace-label {
        margin: 12px 6px 10px;
        color: rgba(255,255,255,0.52);
        font-size: 0.68rem;
        letter-spacing: 0.16em;
        text-transform: uppercase;
        font-weight: 800;
      }

      .workspace-picker {
        position: relative;
        margin-bottom: 18px;
      }

      .workspace-select {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        width: 100%;
        margin: 0;
        padding: 10px 12px;
        border-radius: 12px;
        background: rgba(255,255,255,0.015);
        border: 1px solid var(--line-soft);
        color: #f5f1ee;
        font: inherit;
        font-weight: 700;
        text-align: left;
        cursor: pointer;
        transition: background 0.2s ease, border-color 0.2s ease;
      }

      .workspace-select:hover,
      .workspace-select[aria-expanded="true"] {
        background: rgba(255,255,255,0.06);
        border-color: rgba(255,255,255,0.16);
      }

      .workspace-select:focus-visible,
      .workspace-menu a:focus-visible {
        outline: 2px solid var(--orange);
        outline-offset: 2px;
      }

      .workspace-select .carat {
        color: rgba(255,255,255,0.58);
        font-size: 1rem;
        transition: transform 0.2s ease;
      }

      .workspace-select[aria-expanded="true"] .carat {
        transform: rotate(180deg);
      }

      .workspace-menu {
        position: absolute;
        z-index: 20;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        padding: 8px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: #181d22;
        box-shadow: 0 16px 32px rgba(0,0,0,0.35);
      }

      .workspace-menu[hidden] {
        display: none;
      }

      .workspace-menu-title {
        padding: 7px 10px 9px;
        color: rgba(255,255,255,0.5);
        font-size: 0.65rem;
        font-weight: 800;
        letter-spacing: 0.12em;
        text-transform: uppercase;
      }

      .workspace-menu a {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 10px;
        border-radius: 9px;
        color: rgba(255,255,255,0.84);
        font-size: 0.82rem;
        transition: background 0.2s ease, color 0.2s ease;
      }

      .workspace-menu a:hover,
      .workspace-menu a[aria-current="page"] {
        background: rgba(255,90,46,0.12);
        color: #fff;
      }

      .workspace-menu a span {
        color: rgba(255,255,255,0.48);
        font-size: 0.68rem;
      }

      .nav {
        display: grid;
        gap: 8px;
      }

      .nav-item {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 42px;
        padding: 10px 12px;
        border-radius: 12px;
        color: rgba(255,255,255,0.8);
        font-size: 0.96rem;
        transition: 0.2s ease;
      }

      .nav-item.active {
        background: rgba(255, 90, 46, 0.12);
        color: #fff;
        border: 1px solid rgba(255,90,46,0.22);
      }

      .nav-icon {
        width: 16px;
        height: 16px;
        opacity: 0.9;
        display: inline-block;
        position: relative;
      }

      .icon-dashboard::before {
        content: "";
        position: absolute;
        inset: 2px;
        border-radius: 4px;
        border: 2px solid rgba(255,255,255,0.8);
      }

      .icon-clock::before,
      .icon-clock::after {
        content: "";
        position: absolute;
      }

      .icon-clock::before {
        inset: 2px;
        border: 2px solid rgba(255,255,255,0.8);
        border-radius: 50%;
      }

      .icon-clock::after {
        width: 2px;
        height: 5px;
        background: rgba(255,255,255,0.8);
        left: 7px;
        top: 4px;
        box-shadow: 4px 3px 0 0 rgba(255,255,255,0.8);
      }

      .icon-sensors::before {
        content: "";
        position: absolute;
        inset: 2px 3px;
        border: 2px solid rgba(255,255,255,0.8);
        border-radius: 4px;
      }

      .icon-sensors::after {
        content: "";
        position: absolute;
        width: 4px;
        height: 4px;
        left: 6px;
        top: 6px;
        border-radius: 50%;
        background: rgba(255,255,255,0.8);
      }

      .icon-contacts::before {
        content: "";
        position: absolute;
        left: 2px;
        top: 2px;
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background: rgba(255,255,255,0.8);
        box-shadow: 7px 0 0 0 rgba(255,255,255,0.8);
      }

      .icon-contacts::after {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        bottom: 2px;
        height: 6px;
        border-radius: 5px;
        background: rgba(255,255,255,0.14);
      }

      .profile {
        margin-top: auto;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 8px 6px;
        border-top: 1px solid var(--line);
      }

      .avatar {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: linear-gradient(135deg, #f9d9c6, #b9bbc2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #1e2024;
        font-weight: 800;
        font-size: 0.72rem;
      }

      .profile-meta {
        display: flex;
        flex-direction: column;
      }

      .profile-name {
        font-size: 0.9rem;
        font-weight: 700;
      }

      .profile-role {
        color: rgba(255,255,255,0.52);
        font-size: 0.62rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
      }

      /* Dashboard panels, sensor cards, and status indicators. */
      .main {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-width: 0;
      }

      .topbar {
        height: 88px;
        border-bottom: 1px solid var(--line);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 32px 0 28px;
      }

      .crumb {
        color: rgba(255,255,255,0.68);
        font-size: 0.9rem;
      }

      .status-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 1px solid rgba(255,255,255,0.12);
        border-radius: 999px;
        background: rgba(255,255,255,0.02);
        color: rgba(255,255,255,0.84);
        padding: 7px 12px;
        font-size: 0.76rem;
        letter-spacing: 0.04em;
      }

      .logout-button {
        margin-top: 12px;
        width: 100%;
        border: 1px solid rgba(255,255,255,0.12);
        border-radius: 999px;
        background: rgba(255,255,255,0.02);
        color: var(--text);
        min-height: 40px;
        cursor: pointer;
        font-weight: 700;
      }

      .status-chip::before {
        content: "";
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--green);
        box-shadow: 0 0 0 4px rgba(52,213,130,0.12);
      }

      .content {
        padding: 28px 28px 18px;
        display: flex;
        flex-direction: column;
        gap: 12px;
      }

      .page-title {
        font-size: 1rem;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.7);
        font-weight: 800;
      }

      .big-title {
        font-size: clamp(3.1rem, 5vw, 6rem);
        line-height: 0.9;
        letter-spacing: -0.07em;
        font-weight: 900;
        margin: 0 0 8px;
      }

      .alert-box {
        border-radius: 18px;
        background: linear-gradient(180deg, #f75d46, #ea4534);
        border: 1px solid rgba(255,255,255,0.08);
        box-shadow: inset 0 0 0 1px rgba(255,255,255,0.04);
        padding: 18px 22px 14px;
      }

      .alert-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
      }

      .alert-badge {
        color: rgba(255,255,255,0.86);
        text-transform: uppercase;
        letter-spacing: 0.18em;
        font-size: 0.7rem;
        font-weight: 800;
      }

      .alert-time {
        color: rgba(255,255,255,0.85);
        font-size: 0.78rem;
        letter-spacing: 0.06em;
        font-weight: 700;
      }

      .alert-row {
        display: flex;
        align-items: flex-end;
        gap: 24px;
        margin-top: 6px;
      }

      .alert-value {
        font-size: clamp(4.2rem, 7vw, 7.2rem);
        line-height: 0.72;
        letter-spacing: -0.08em;
        font-weight: 900;
      }

      .alert-meta {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 8px;
      }

      .alert-meta-row {
        display: flex;
        align-items: flex-start;
        gap: 14px;
      }

      .alert-meta-label {
        color: rgba(255,255,255,0.82);
        font-size: 0.67rem;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        font-weight: 800;
      }

      .alert-meta-value {
        color: rgba(255,255,255,0.92);
        font-size: 0.78rem;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        font-weight: 800;
      }

      .alert-note {
        margin-top: 12px;
        color: rgba(255,255,255,0.9);
        font-size: 1.15rem;
        line-height: 1.4;
      }

      .alert-actions {
        margin-top: 22px;
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
      }

      .button {
        border: none;
        border-radius: 999px;
        padding: 12px 18px;
        min-height: 42px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        cursor: pointer;
        letter-spacing: 0.01em;
      }

      .button.primary {
        background: rgba(255,255,255,0.9);
        color: #171b20;
      }

      .button.secondary {
        background: rgba(17,17,17,0.26);
        color: #fff;
        border: 1px solid rgba(255,255,255,0.2);
      }

      .button:active {
        transform: translateY(1px);
      }

      .status-chip.safe {
        border-color: rgba(52,213,130,0.3);
        background: rgba(52,213,130,0.08);
        color: #dbffe9;
      }

      .status-chip.safe::before {
        background: var(--green);
      }

      .status-chip.alerting {
        border-color: rgba(255, 90, 46, 0.3);
        background: rgba(255, 90, 46, 0.08);
        color: #ffe1d9;
      }

      .status-chip.alerting::before {
        background: var(--orange);
      }

      .room-card {
        cursor: pointer;
        transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
      }

      .room-card:hover,
      .room-card:focus-visible,
      .room-card.selected {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        border-color: rgba(255,255,255,0.15);
      }

      .alert-box.acknowledged {
        background: linear-gradient(180deg, #1b6a52, #0d4939);
      }

      .alert-box.cleared {
        background: linear-gradient(180deg, #1f473d, #173f38);
      }

      .alert-box.stale {
        background: linear-gradient(180deg, #59472c, #40341f);
      }

      .notification-banner {
        display: none;
        margin-top: 12px;
        padding: 10px 12px;
        border-radius: 10px;
        border: 1px solid rgba(255,255,255,0.08);
        background: rgba(255,255,255,0.03);
        color: rgba(255,255,255,0.82);
        font-size: 0.8rem;
      }

      .notification-banner.visible {
        display: block;
      }

      .stats-bar {
        display: grid;
        grid-template-columns: repeat(4, minmax(120px, 1fr));
        gap: 0;
        border-top: 1px solid var(--line);
        border-bottom: 1px solid var(--line);
        background: rgba(255,255,255,0.015);
      }

      .stat-box {
        padding: 12px 16px;
        border-right: 1px solid var(--line);
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-height: 60px;
      }

      .stat-box:last-child {
        border-right: none;
      }

      .stat-label {
        color: rgba(255,255,255,0.62);
        font-size: 0.7rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        font-weight: 700;
      }

      .stat-value {
        color: rgba(255,255,255,0.85);
        font-weight: 700;
        font-size: 0.95rem;
      }

      .stat-value.active {
        color: #ffd7c9;
      }

      .chart-panel {
        background: rgba(255,255,255,0.02);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 18px 20px 12px;
      }

      .chart-title {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
      }

      .chart-description {
        margin: 6px 0 0;
        color: rgba(255,255,255,0.62);
        font-size: 0.8rem;
      }

      #alertActivityChart {
        width: 100%;
        height: 300px;
      }

      .chart-message {
        min-height: 1.2em;
        margin: 0;
        color: rgba(255,255,255,0.62);
        font-size: 0.78rem;
      }

      .status-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.8fr) minmax(300px, 0.9fr);
        gap: 18px;
        align-items: start;
      }

      .room-panel {
        background: rgba(255,255,255,0.02);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 12px 12px 10px;
      }

      .device-panel-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin: 4px 4px 14px;
      }

      .device-panel-header p {
        margin: 5px 0 0;
        color: var(--muted);
        font-size: 0.78rem;
        line-height: 1.45;
      }

      .device-manage-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        border: 1px solid rgba(255,255,255,0.16);
        border-radius: 10px;
        background: rgba(255,255,255,0.04);
        color: var(--text);
        padding: 9px 12px;
        font-weight: 700;
        cursor: pointer;
      }

      .device-manage-button:hover,
      .device-manage-button:focus-visible {
        border-color: var(--orange);
        background: rgba(255,90,46,0.1);
      }

      .room-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
      }

      .room-card {
        border-radius: 14px;
        background: rgba(255,255,255,0.02);
        border: 1px solid rgba(255,255,255,0.06);
        min-height: 170px;
        padding: 16px 16px 12px;
        position: relative;
      }

      .room-card .top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 18px;
        color: rgba(255,255,255,0.8);
      }

      .room-card .live {
        font-size: 0.7rem;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.58);
      }

      .room-card .value {
        font-size: clamp(2.2rem, 4vw, 4rem);
        line-height: 1;
        font-weight: 900;
        letter-spacing: -0.07em;
        margin: 0;
      }

      .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 14px;
        font-size: 0.7rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        font-weight: 800;
      }

      .status-badge::before {
        content: "";
        display: inline-block;
        width: 7px;
        height: 7px;
        border-radius: 50%;
      }

      .danger .value,
      .danger .status-badge {
        color: #ff7b6a;
      }

      .danger .status-badge::before {
        background: var(--red);
      }

      .safe .status-badge {
        color: var(--green);
      }

      .safe .status-badge::before {
        background: var(--green);
      }

      .room-card .value-row {
        display: flex;
        align-items: end;
        justify-content: space-between;
        gap: 14px;
      }

      .reading-unit {
        color: rgba(255,255,255,0.55);
        font-size: 0.72rem;
        margin-top: 6px;
      }

      .danger .room-card {
        border-color: rgba(255, 88, 68, 0.4);
      }

      .safe .room-card {
        border-color: rgba(52,213,130,0.32);
      }

      .danger .room-bar {
        position: absolute;
        left: 16px;
        right: 16px;
        bottom: 0;
        height: 3px;
        border-radius: 999px;
        background: linear-gradient(90deg, rgba(255, 108, 98, 0.95), rgba(255, 108, 98, 0.4));
      }

      .safe .room-bar {
        position: absolute;
        left: 16px;
        right: 16px;
        bottom: 0;
        height: 3px;
        border-radius: 999px;
        background: linear-gradient(90deg, rgba(52,213,130,0.9), rgba(52,213,130,0.4));
      }

      .escalation-panel {
        border-radius: 18px;
        background: rgba(255,255,255,0.02);
        border: 1px solid rgba(255, 90, 46, 0.5);
        padding: 16px 18px 14px;
        min-height: 100%;
      }

      .escalation-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
      }

      .escalation-title {
        margin: 0;
        font-size: 0.72rem;
        letter-spacing: 0.16em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.62);
      }

      .escalation-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 999px;
        border: 1px solid rgba(255, 90, 46, 0.45);
        background: rgba(255,90,46,0.03);
        padding: 6px 10px;
        color: #ff8d7e;
        font-size: 0.62rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        font-weight: 800;
      }

      .escalation-pill::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--orange);
      }

      .timer {
        margin-top: 18px;
        color: #ff8d7e;
        font-size: clamp(2.5rem, 4vw, 4rem);
        line-height: 1;
        letter-spacing: -0.06em;
        font-weight: 900;
      }

      .timer small {
        font-size: 0.42em;
        letter-spacing: 0.08em;
        text-transform: lowercase;
      }

      .escalation-copy {
        margin-top: 14px;
        color: rgba(255,255,255,0.82);
        font-size: 0.86rem;
        line-height: 1.5;
      }

      .contact-list {
        margin-top: 18px;
        display: grid;
        gap: 8px;
        color: rgba(255,255,255,0.72);
        font-size: 0.82rem;
        line-height: 1.4;
      }

      .contact-list div {
        display: flex;
        justify-content: space-between;
        gap: 10px;
      }

      .contact-list strong {
        font-weight: 700;
      }

      .note-box {
        margin-top: 20px;
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 16px;
        background: rgba(255,255,255,0.02);
        padding: 10px 12px;
        color: rgba(255,255,255,0.72);
        font-size: 0.74rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        line-height: 1.6;
      }

      .footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 10px 0 0;
        border-top: 1px solid var(--line);
        margin-top: 12px;
        color: rgba(255,255,255,0.56);
        font-size: 0.72rem;
      }

      /* Responsive layout adjustments for tablet and phone widths. */
      @media (max-width: 1024px) {
        .sidebar {
          width: 220px;
        }

        .status-grid {
          grid-template-columns: 1fr;
        }

        .topbar {
          padding-left: 20px;
          padding-right: 20px;
        }
      }

      @media (max-width: 760px) {
        .app {
          display: block;
        }

        .sidebar {
          width: 100%;
          border-right: none;
          border-bottom: 1px solid var(--line);
        }

        .nav {
          grid-template-columns: repeat(2, minmax(120px, 1fr));
        }

        .profile {
          margin-top: 18px;
        }

        .content {
          padding: 18px 16px 14px;
        }

        .room-grid {
          grid-template-columns: 1fr;
        }

        .device-panel-header {
          grid-template-columns: 1fr;
        }

        .device-panel-header {
          align-items: stretch;
          flex-direction: column;
        }

        .device-panel-header .device-manage-button {
          align-self: flex-start;
        }

        .stats-bar {
          grid-template-columns: repeat(2, minmax(120px, 1fr));
        }
      }
    </style>
  </head>
  <body>
    <div class="app">
      <!-- Shared navigation for the authenticated workspace. -->
      <aside class="sidebar">
        <div class="brand">
          <img class="brand-logo" src="assets/smokeguard-logo.png" alt="" />
          <span>SmokeGuard</span>
        </div>

        <div class="workspace-label">Your workspace</div>
        <div class="workspace-picker">
          <button class="workspace-select" type="button" aria-expanded="false" aria-controls="workspaceMenu">
            <span>My Home</span>
            <span class="carat" aria-hidden="true">▾</span>
          </button>
          <nav class="workspace-menu" id="workspaceMenu" aria-label="My Home shortcuts" hidden>
            <div class="workspace-menu-title">Quick navigation</div>
            <a href="home.php">Dashboard <span>Home status</span></a>
            <a href="sensors.php">Sensors <span>Device management</span></a>
            <a href="alert-history.php">Alert history <span>Past events</span></a>
            <a href="contacts.php">Contacts <span>Alert recipients</span></a>
          </nav>
        </div>

        <nav class="nav" aria-label="Sidebar navigation">
          <a href="home.php" class="nav-item active">
            <span class="nav-icon icon-dashboard" aria-hidden="true"></span>
            <span>Dashboard</span>
          </a>
          <a href="sensors.php" class="nav-item">
            <span class="nav-icon icon-sensors" aria-hidden="true"></span>
            <span>Sensors</span>
          </a>
          <a href="alert-history.php" class="nav-item">
            <span class="nav-icon icon-clock" aria-hidden="true"></span>
            <span>Alert history</span>
          </a>
          <a href="contacts.php" class="nav-item">
            <span class="nav-icon icon-contacts" aria-hidden="true"></span>
            <span>Contacts</span>
          </a>
        </nav>

        <div class="profile">
          <div class="avatar">JL</div>
          <div class="profile-meta">
            <span class="profile-name">Jamie Lee</span>
            <span class="profile-role">Home owner</span>
          </div>
        </div>

        <button class="logout-button" id="logoutButton" type="button">Logout</button>
      </aside>

      <!-- Live monitoring, alert activity, registered sensors, and contacts. -->
      <main class="main">
        <header class="topbar">
          <div class="crumb">Workspace / My Home / Dashboard</div>
          <div class="status-chip" id="deviceStatusChip">Waiting for sensor</div>
        </header>

        <div class="content">
          <div class="page-title">Your space. Sensor monitoring.</div>

          <h1 class="big-title">My Home</h1>

          <div class="notification-banner" id="notificationBanner">Browser notifications are available. You will receive alerts here when permitted.</div>

          <!-- Current sensor alarm and actions for notifying contacts or resolving an alert. -->
          <section class="alert-box stale" aria-label="Smoke alert panel">
            <div class="alert-head">
              <div class="alert-badge" id="sensorAlertBadge">No active sensor alert</div>
              <div class="alert-time" id="sensorAlertTime">Waiting for device data</div>
            </div>

            <div class="alert-row">
              <div class="alert-value" id="sensorAlertReading">--</div>
              <div class="alert-meta">
                <div class="alert-meta-row">
                  <span class="alert-meta-label">MQ-2 raw ADC</span>
                  <span class="alert-meta-value" id="sensorAlertThreshold">Threshold not reported</span>
                </div>
                <div class="alert-meta-row">
                  <span class="alert-meta-label">Buzzer</span>
                  <span class="alert-meta-value" id="sensorBuzzerState">Waiting for sensor</span>
                </div>
              </div>
            </div>

            <div class="alert-note">
              Waiting for the ESP32. MQ-2 readings are not a substitute for a certified smoke alarm.
            </div>

            <div class="alert-actions">
              <button class="button primary" type="button">Notify Contacts</button>
              <button class="button secondary" type="button">I’m safe / False alarm</button>
            </div>
          </section>

          <div class="stats-bar" aria-label="System status bar">
            <div class="stat-box">
              <span class="stat-label">Alarm threshold</span>
              <span class="stat-value" id="alarmThresholdValue">Not reported</span>
            </div>
            <div class="stat-box">
              <span class="stat-label">Buzzer</span>
              <span class="stat-value" id="buzzerStatusValue">Waiting for sensor</span>
            </div>
            <div class="stat-box">
              <span class="stat-label">Wi‑Fi</span>
              <span class="stat-value" id="deviceWifiValue">Waiting for device</span>
            </div>
            <div class="stat-box">
              <span class="stat-label">Alerts sent to</span>
              <span class="stat-value" id="alertsStatusValue">On sensor alarm</span>
            </div>
          </div>

          <!-- Recent alert counts are plotted from saved history. -->
          <section class="chart-panel" aria-labelledby="alertActivityTitle">
            <h2 class="chart-title" id="alertActivityTitle">Alert activity</h2>
            <p class="chart-description">Alerts recorded each day over the last 7 days.</p>
            <div id="alertActivityChart" aria-label="Column chart showing alerts recorded each day over the last 7 days"></div>
            <p class="chart-message" id="alertActivityMessage" role="status">Loading alert activity...</p>
          </section>

          <!-- Current sensor cards and the contact-notification summary. -->
          <section class="status-grid">
            <div class="room-panel">
              <div class="device-panel-header" id="devicePanel">
                <div>
                  <h2 class="chart-title">Your sensors</h2>
                  <p>Latest readings from your registered sensors.</p>
                </div>
                <a class="device-manage-button" href="sensors.php">Manage sensors</a>
              </div>
              <div class="room-grid" id="deviceCards">
                <div class="device-empty-state">Loading registered sensors...</div>
              </div>
            </div>

            <aside class="escalation-panel" aria-label="Escalation section">
              <div class="escalation-head">
                <h2 class="escalation-title">Contact notifications</h2>
                <span class="escalation-pill">Device notifications</span>
              </div>

              <div class="timer">Ready</div>

              <div class="escalation-copy">
                Sensor alarms are recorded automatically. The server processes saved-contact notifications; delivery is simulated unless providers are configured.
              </div>

              <div class="contact-list">
                <div><span>Saved emergency contacts</span><strong>Configured in Contacts</strong></div>
              </div>

              <div class="note-box">
                Contact alerts do not call emergency services. Call the fire department if you need help.
              </div>
            </aside>
          </section>

          <div class="footer">
            <div>This incident</div>
            <div id="deviceEventSummary">Waiting for a device event.</div>
          </div>
        </div>
      </main>
    </div>

    <!-- Shared authentication/data functions and Highcharts are used by dashboard logic. -->
    <script src="node_modules/@supabase/supabase-js/dist/umd/supabase.js"></script>
    <script src="node_modules/highcharts/highcharts.js"></script>
    <script src="assets/js/auth.js?v=9"></script>
    <script>
      // Start the dashboard only after the signed-in user and page controls are available.
      async function initializeHomePage() {
      const session = await requireLogin();
      if (!session) return;
      const navItems = document.querySelectorAll('.nav-item');
      const deviceCards = document.getElementById('deviceCards');
      const alertBox = document.querySelector('.alert-box');
      const alertBadge = document.querySelector('.alert-badge');
      const alertTime = document.querySelector('.alert-time');
      const alertNote = document.querySelector('.alert-note');
      const statusChip = document.getElementById('deviceStatusChip');
      const pageTitle = document.querySelector('.page-title');
      const primaryButton = document.querySelector('.button.primary');
      const secondaryButton = document.querySelector('.button.secondary');
      const notificationBanner = document.getElementById('notificationBanner');
      const logoutButton = document.getElementById('logoutButton');
      const profileName = document.querySelector('.profile-name');
      const chartMessage = document.getElementById('alertActivityMessage');
      const currentReading = document.getElementById('sensorAlertReading');
      const currentThreshold = document.getElementById('sensorAlertThreshold');
      const buzzerState = document.getElementById('sensorBuzzerState');
      const deviceEventSummary = document.getElementById('deviceEventSummary');
      let currentDeviceStatus = null;
      let selectedDeviceId = null;
      let lastReportedAlarmDeviceIds = null;
      const notificationApiUrl = new URL(
        'send_notification.php',
        window.location.href
      );
      const userFullName = session.fullName;

      // Build the seven-day chart from alert-history rows in the current account.
      async function refreshAlertActivityChart() {
        try {
          const today = new Date();
          today.setHours(0, 0, 0, 0);
          const dates = Array.from({ length: 7 }, (_, index) => {
            const date = new Date(today);
            date.setDate(today.getDate() - (6 - index));
            return date;
          });
          const { alerts } = await getAlertHistory({
            from: dates[0].toISOString()
          });
          const countsByDate = new Map(
            dates.map((date) => [
              `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}`,
              0
            ])
          );

          alerts.forEach((alert) => {
            const occurredAt = new Date(alert.time);
            if (Number.isNaN(occurredAt.getTime())) return;
            const dateKey = `${occurredAt.getFullYear()}-${occurredAt.getMonth()}-${occurredAt.getDate()}`;
            if (countsByDate.has(dateKey)) {
              countsByDate.set(dateKey, countsByDate.get(dateKey) + 1);
            }
          });

          const totalAlerts = Array.from(countsByDate.values())
            .reduce((total, count) => total + count, 0);
          Highcharts.chart('alertActivityChart', {
            chart: {
              type: 'column',
              backgroundColor: 'transparent',
              style: { fontFamily: 'Arial, Helvetica, sans-serif' }
            },
            title: { text: null },
            credits: { enabled: false },
            xAxis: {
              categories: dates.map((date) => date.toLocaleDateString([], {
                month: 'short',
                day: 'numeric'
              })),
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
            tooltip: { pointFormat: '<b>{point.y}</b> alert(s)' },
            plotOptions: {
              column: {
                color: '#ff5b35',
                borderRadius: 3,
                pointPadding: 0.12,
                groupPadding: 0.1
              }
            },
            series: [{
              name: 'Alerts',
              data: Array.from(countsByDate.values())
            }]
          });

          chartMessage.textContent = totalAlerts
            ? `Showing ${totalAlerts} alert${totalAlerts === 1 ? '' : 's'} from the last 7 days.`
            : 'No alerts recorded in the last 7 days.';
        } catch (error) {
          console.error('Could not load alert activity chart:', error);
          chartMessage.textContent = error.message || 'Could not load alert activity. Please try again.';
        }
      }

      // Treat readings older than 30 seconds as stale instead of showing them as live.
      function isDeviceStatusRecent(status) {
        const observedAt = new Date(status.observed_at).getTime();
        return Number.isFinite(observedAt) && Date.now() - observedAt <= 30000;
      }

      function formatDeviceTime(value) {
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? 'Unknown time' : date.toLocaleString();
      }

      // Merge registered devices with their latest readings and update dashboard states.
      async function refreshDeviceStatus() {
        const [devices, statuses] = await Promise.all([
          getDevices(),
          getDeviceStatuses()
        ]);
        const enabledDevices = devices.filter((device) => device.enabled);
        const statusesById = new Map(statuses.map((status) => [status.device_id, status]));
        const sensorStates = enabledDevices.map((device) => ({
          ...device,
          status: statusesById.get(device.id) || null
        }));

        deviceCards.innerHTML = sensorStates.length
          ? sensorStates.map((sensor) => {
            const status = sensor.status;
            const recent = status && isDeviceStatusRecent(status);
            const stateClass = status?.alarm ? 'danger' : (recent ? 'safe' : '');
            const liveLabel = !status ? 'Waiting' : (recent ? 'Live' : 'Stale');
            const badgeLabel = !status
              ? 'No data'
              : status.alarm
                ? (recent ? 'Alarm' : 'Alarm / stale')
                : (recent ? 'Safe' : 'Stale');

            return `
              <div class="room-card ${stateClass}" data-device-id="${escapeHtml(sensor.id)}" tabindex="0" role="button" aria-pressed="${sensor.id === selectedDeviceId}">
                <div class="top">
                  <span class="room-name">${escapeHtml(sensor.room)}</span>
                  <span class="live">${liveLabel}</span>
                </div>
                <div class="value-row">
                  <div class="value">${status ? Number(status.reading).toLocaleString() : '--'}</div>
                </div>
                <div class="reading-unit">MQ-2 raw ADC (0-4095)</div>
                <div class="status-badge">${badgeLabel}</div>
                <span class="room-bar"></span>
              </div>
            `;
          }).join('')
          : '<div class="device-empty-state">No sensors are registered yet. Use Manage sensors to add your first ESP32.</div>';

        deviceCards.querySelectorAll('.room-card').forEach((card) => {
          const selectDevice = () => {
            selectedDeviceId = card.dataset.deviceId;
            deviceCards.querySelectorAll('.room-card').forEach((item) => {
              item.classList.toggle('selected', item === card);
              item.setAttribute('aria-pressed', String(item === card));
            });
            const sensor = sensorStates.find((item) => item.id === selectedDeviceId);
            if (sensor) {
              currentDeviceStatus = {
                ...(sensor.status || {}),
                device_id: sensor.id,
                room: sensor.room
              };
              pageTitle.textContent = `Selected sensor: ${sensor.room}`;
            }
          };

          card.addEventListener('click', selectDevice);
          card.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
              event.preventDefault();
              selectDevice();
            }
          });
        });

        const reportedStatuses = sensorStates
          .filter((sensor) => sensor.status)
          .map((sensor) => ({ ...sensor.status, device_id: sensor.id, room: sensor.room }))
          .sort((left, right) => new Date(right.updated_at) - new Date(left.updated_at));
        const activeAlarms = reportedStatuses.filter((status) => status.alarm);
        const latestStatus = activeAlarms[0] || reportedStatuses[0] || null;
        const selectedSensor = sensorStates.find((sensor) => sensor.id === selectedDeviceId);
        const selectedStatus = selectedSensor
          ? { ...(selectedSensor.status || {}), device_id: selectedSensor.id, room: selectedSensor.room }
          : null;
        currentDeviceStatus = selectedStatus || latestStatus;

        if (!latestStatus) {
          if (lastReportedAlarmDeviceIds === null) lastReportedAlarmDeviceIds = new Set();
          statusChip.textContent = enabledDevices.length ? 'Waiting for sensor' : 'No sensors configured';
          statusChip.classList.remove('alerting', 'safe');
          alertBox.classList.remove('cleared');
          alertBox.classList.add('stale');
          alertBadge.textContent = 'No active sensor alert';
          alertTime.textContent = enabledDevices.length ? 'Waiting for device data' : 'Add a sensor to begin monitoring';
          alertNote.textContent = 'Waiting for the ESP32. MQ-2 readings are not a substitute for a certified smoke alarm.';
          currentReading.textContent = '--';
          currentThreshold.textContent = 'Threshold not reported';
          buzzerState.textContent = 'Waiting for sensor';
          deviceEventSummary.textContent = 'Waiting for a device event.';
          document.getElementById('alarmThresholdValue').textContent = 'Not reported';
          document.getElementById('buzzerStatusValue').textContent = 'Waiting for sensor';
          document.getElementById('deviceWifiValue').textContent = 'Waiting for device';
          document.getElementById('alertsStatusValue').textContent = 'On sensor alarm';
          return;
        }

        const recent = isDeviceStatusRecent(latestStatus);
        const alarmStatus = activeAlarms[0] || null;
        const displayStatus = alarmStatus || latestStatus;
        const displayRecent = isDeviceStatusRecent(displayStatus);
        const activeAlarmDeviceIds = new Set(activeAlarms.map((status) => status.device_id));
        if (lastReportedAlarmDeviceIds !== null) {
          activeAlarms
            .filter((status) => !lastReportedAlarmDeviceIds.has(status.device_id))
            .forEach((status) => {
              showBrowserNotification(
                'SmokeGuard sensor alarm',
                `The MQ-2 sensor reported an alarm in ${status.room || 'your home'}. Check safely.`
              );
            });
        }
        lastReportedAlarmDeviceIds = activeAlarmDeviceIds;
        currentReading.textContent = Number(displayStatus.reading).toLocaleString();
        currentThreshold.textContent = displayStatus.threshold === null
          ? 'Threshold not reported'
          : `Threshold ${Number(displayStatus.threshold).toLocaleString()}`;
        buzzerState.textContent = displayRecent
          ? (displayStatus.alarm ? 'Sounding' : 'Off')
          : 'Unknown';
        document.getElementById('alarmThresholdValue').textContent = displayStatus.threshold === null
          ? 'Not reported'
          : Number(displayStatus.threshold).toLocaleString();
        document.getElementById('buzzerStatusValue').textContent = buzzerState.textContent;
        document.getElementById('deviceWifiValue').textContent = reportedStatuses.some(isDeviceStatusRecent)
          ? 'Connected'
          : 'No recent signal';
        document.getElementById('alertsStatusValue').textContent = 'On sensor alarm';
        deviceEventSummary.textContent = `${displayStatus.room || 'Device'} • ${displayRecent ? 'Live' : 'Stale'} • Updated ${formatDeviceTime(displayStatus.observed_at)}`;
        alertTime.textContent = `Last reading ${formatDeviceTime(displayStatus.observed_at)}`;

        if (alarmStatus) {
          statusChip.textContent = `Sensor alarm / ${alarmStatus.room || 'Unknown room'}`;
          statusChip.classList.remove('safe');
          statusChip.classList.add('alerting');
          alertBox.classList.remove('cleared', 'stale');
          alertBadge.textContent = `Sensor alarm / ${alarmStatus.room || 'Unknown room'}`;
          alertNote.textContent = 'If you see smoke or fire, leave the space and contact your local fire department from a safe location.';
        } else if (recent) {
          statusChip.textContent = 'Monitoring normal';
          statusChip.classList.remove('alerting');
          statusChip.classList.add('safe');
          alertBox.classList.remove('stale');
          alertBox.classList.add('cleared');
          alertBadge.textContent = 'No active sensor alert';
          alertNote.textContent = 'No active alarm is reported by the device. Keep certified smoke alarms installed.';
        } else {
          statusChip.textContent = 'Device data is stale';
          statusChip.classList.remove('alerting', 'safe');
          alertBox.classList.remove('cleared');
          alertBox.classList.add('stale');
          alertBadge.textContent = 'No recent device update';
          alertNote.textContent = 'The last device reading is stale. Check the ESP32 Wi-Fi connection; do not assume the area is safe.';
        }
      }

      // Load initial data, then poll sensor status every five seconds.
      await refreshAlertActivityChart();

      refreshDeviceStatus().catch((error) => {
        console.error('Could not load device status:', error);
        statusChip.textContent = 'Could not load sensor status';
        alertNote.textContent = error.message || 'Could not load sensor status.';
      });
      setInterval(() => {
        refreshDeviceStatus().catch((error) => {
          console.error('Could not refresh device status:', error);
          statusChip.textContent = 'Could not load sensor status';
        });
      }, 5000);

      if (profileName) {
        profileName.textContent = userFullName;
      }

      if (logoutButton) {
        logoutButton.addEventListener('click', async () => {
          try {
            await confirmLogout();
          } catch (error) {
            console.error('Could not sign out:', error);
            alertNote.textContent = 'Could not sign out. Please try again.';
          }
        });
      }

      const welcome = document.querySelector('.page-title');
      if (welcome) {
        welcome.textContent = `Welcome back, ${session.fullName.split(' ')[0]}.`;
      }

      const notificationPermission = requestNotificationPermission();
      if (notificationPermission) {
        notificationBanner.classList.add('visible');
        notificationBanner.textContent = 'Browser notifications are enabled for new sensor alarms while this page is open.';
      } else if (window.Notification) {
        notificationBanner.classList.add('visible');
        notificationBanner.textContent = 'Allow browser notifications to see new sensor alarms while this page is open.';
      }

      navItems.forEach((item) => {
        item.addEventListener('click', () => {
          navItems.forEach((nav) => nav.classList.remove('active'));
          item.classList.add('active');
        });
      });

      let notificationInProgress = false;

      // Ask the backend to notify the selected user's saved email contacts.
      async function sendAlertNotifications() {
        if (notificationInProgress) {
          return { success: false, duplicate: true, simulated: false };
        }

        notificationInProgress = true;
        primaryButton.disabled = true;
        primaryButton.textContent = 'Sending...';

        try {
          const contacts = await getContacts();
          const emailContacts = contacts.filter((contact) =>
            contact.email &&
            /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(contact.email).trim())
          );

          if (!emailContacts.length) {
            alertNote.textContent = 'Add an emergency contact before sending notifications.';
            return { success: false, simulated: false };
          }

          const accessToken = await getSupabaseAccessToken();
          if (!accessToken) {
            throw new Error('Your session expired. Please sign in again.');
          }

          const idempotencyKey = (window.crypto && typeof window.crypto.randomUUID === 'function')
            ? window.crypto.randomUUID().replace(/-/g, '')
            : `${Date.now()}${Math.random().toString(36).slice(2)}`
              .replace(/[^A-Za-z0-9]/g, '')
              .slice(0, 64);

          const response = await fetch(notificationApiUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${accessToken}`,
              'Idempotency-Key': idempotencyKey
            },
            body: JSON.stringify({
              room: currentDeviceStatus?.room || 'Monitored area',
              contactIds: emailContacts.map((contact) => contact.id)
            })
          });

          const result = await response.json();
          if (!response.ok) {
            throw new Error(result.error || 'Notification request failed.');
          }

          if (typeof result.success !== 'boolean' || !Array.isArray(result.results)) {
            throw new Error('The notification service returned an invalid response.');
          }

          console.log('Contact notification request processed:', result);
          return {
            success: result.success,
            simulated: false,
            sentCount: result.sentCount || 0,
            failureCount: result.failureCount || 0,
            message: result.message
          };
        } catch (error) {
          console.error('Could not send notifications:', error);
          alertNote.textContent = error.message || 'Could not send emergency notifications.';
          return { success: false, simulated: false };
        } finally {
          notificationInProgress = false;
          primaryButton.disabled = false;
          primaryButton.textContent = 'Notify Contacts';
        }
      }

      // Save dashboard actions to history so they appear in the activity chart and history page.
      async function recordAlert(status, message) {
        try {
          await saveAlertHistory({
            room: currentDeviceStatus?.room || 'Monitored area',
            trigger: 'Manual dashboard action',
            level: Number.isFinite(currentDeviceStatus?.reading) ? String(currentDeviceStatus.reading) : '',
            status,
            message
          });
          await refreshAlertActivityChart();
        } catch (error) {
          console.error('Could not save alert history:', error);
          alertNote.textContent = 'The alert status changed, but its history could not be saved.';
        }
      }

      primaryButton.addEventListener('click', async () => {
        if (notificationInProgress) return;

        alertBox.classList.remove('cleared');
        alertBox.classList.add('acknowledged');
        alertBadge.textContent = 'Contact notifications in progress';
        alertTime.textContent = 'Contact notification requested just now';
        alertNote.textContent = 'Sending email notifications to your saved emergency contacts.';
        statusChip.textContent = 'Contact notifications in progress';
        statusChip.classList.remove('safe');
        statusChip.classList.add('alerting');
        const notificationResult = await sendAlertNotifications();
        const notificationSucceeded = notificationResult.success;
        const notificationStatus = notificationSucceeded
          ? 'Email notification request processed'
          : 'Contact notification request failed';
        alertBadge.textContent = notificationSucceeded
          ? notificationStatus
          : 'Contact notification request failed';
        statusChip.textContent = notificationSucceeded
          ? notificationStatus
          : 'Contact notification failed';
        if (notificationSucceeded) {
          const sentCount = Number(notificationResult.sentCount || 0);
          const failureCount = Number(notificationResult.failureCount || 0);
          const deliveryNotice = failureCount > 0
            ? `${sentCount} email notification${sentCount === 1 ? '' : 's'} sent; ${failureCount} failed.`
            : `${sentCount} email notification${sentCount === 1 ? '' : 's'} sent successfully.`;
          alertNote.textContent = deliveryNotice;
          showBrowserNotification(
            notificationStatus,
            deliveryNotice
          );
        } else {
          alertNote.textContent = notificationResult.message ||
            'No email notifications could be sent. Check the selected contacts and try again.';
          showBrowserNotification(
            'Contact notification request failed',
            alertNote.textContent
          );
        }
        await recordAlert(
          notificationSucceeded ? 'Email notification processed' : 'Contact notification failed',
          notificationSucceeded
            ? `${notificationResult.sentCount || 0} email notification(s) sent; ${notificationResult.failureCount || 0} failed.`
            : 'No email notification could be delivered.'
        );
      });

      secondaryButton.addEventListener('click', async () => {
        alertBox.classList.remove('acknowledged');
        alertBox.classList.add('cleared');
        alertBadge.textContent = 'False alarm / system cleared';
        alertTime.textContent = 'Status updated just now';
        alertNote.textContent = 'The alert has been marked as resolved. The home is now considered safe.';
        statusChip.textContent = 'System normal';
        statusChip.classList.remove('alerting');
        statusChip.classList.add('safe');
        showBrowserNotification('SmokeGuard status updated', 'The alarm has been cleared and the system is now normal.');
        await recordAlert('Resolved', 'The alert was marked as resolved from the SmokeGuard dashboard.');
      });

      }

      initializeHomePage().catch((error) => {
        console.error('Could not initialize SmokeGuard dashboard:', error);
        const statusChip = document.querySelector('.status-chip');
        const alertNote = document.querySelector('.alert-note');
        if (statusChip) statusChip.textContent = 'Database connection error';
        if (alertNote) alertNote.textContent = error.message || 'Could not connect to SmokeGuard. Please try again.';
      });
    </script>
  </body>
</html>
