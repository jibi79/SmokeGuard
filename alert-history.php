<?php
// Require an authenticated app session before displaying private alert history.
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'session.php';
requireAuthenticatedSession();
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SmokeGuard — Alert History</title>
    <link rel="icon" type="image/png" href="assets/smokeguard-logo.png" />
    <style>
      /* Shared colors and base page layout. */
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
        --orange: #ff5b35;
        --red: #f14545;
        --green: #34d582;
        --yellow: #f0c870;
      }

      * { box-sizing: border-box; }
      html, body {
        margin: 0;
        min-height: 100%;
        background: var(--bg);
        color: var(--text);
        font-family: Arial, Helvetica, sans-serif;
      }

      body { min-width: 320px; }
      a { color: inherit; text-decoration: none; }
      button, input { font: inherit; }

      .app {
        display: flex;
        min-height: 100vh;
        background: var(--bg);
      }

      /* Workspace navigation and account controls. */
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

      .workspace-select .carat { color: rgba(255,255,255,0.58); font-size: 1rem; }

      .workspace-select .carat { transition: transform 0.2s ease; }
      .workspace-select[aria-expanded="true"] .carat { transform: rotate(180deg); }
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
      .workspace-menu[hidden] { display: none; }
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

      .nav { display: grid; gap: 8px; }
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
      .icon-sensors::before {
        content: "";
        position: absolute;
        inset: 2px;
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
      .icon-clock::before,
      .icon-clock::after { content: ""; position: absolute; }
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
      .profile-meta { display: flex; flex-direction: column; }
      .profile-name { font-size: 0.9rem; font-weight: 700; }
      .profile-role {
        color: rgba(255,255,255,0.52);
        font-size: 0.62rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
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
        gap: 18px;
      }
      .page-title {
        font-size: 1rem;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.7);
        font-weight: 800;
      }
      .big-title {
        font-size: clamp(2.8rem, 4vw, 4.4rem);
        line-height: 0.95;
        letter-spacing: -0.07em;
        font-weight: 900;
        margin: 0;
      }

      /* History filters, pagination, and alert rows. */
      .history-panel {
        background: rgba(255,255,255,0.02);
        border: 1px solid var(--line);
        border-radius: 22px;
        overflow: hidden;
      }
      .history-controls {
        display: flex;
        flex-wrap: wrap;
        align-items: end;
        justify-content: space-between;
        gap: 14px;
        padding: 16px 20px;
        border-bottom: 1px solid var(--line);
      }
      .history-filters,
      .history-pagination {
        display: flex;
        flex-wrap: wrap;
        align-items: end;
        gap: 12px;
      }
      .history-control {
        display: grid;
        gap: 6px;
        color: var(--muted);
        font-size: 0.76rem;
        font-weight: 700;
      }
      .history-control select,
      .history-control input,
      .history-pagination button {
        min-height: 38px;
        padding: 7px 10px;
        border: 1px solid var(--line);
        border-radius: 9px;
        background: #181d22;
        color: var(--text);
      }
      .history-pagination button {
        cursor: pointer;
      }
      .history-pagination button:disabled {
        cursor: not-allowed;
        opacity: 0.45;
      }
      .history-page-status {
        min-width: 130px;
        color: var(--muted);
        font-size: 0.8rem;
        text-align: center;
      }
      .history-month-control[hidden] { display: none; }
      .history-list {
        display: grid;
        gap: 0;
      }
      .history-item {
        display: grid;
        grid-template-columns: 1.1fr 0.9fr 0.7fr 0.9fr;
        gap: 18px;
        align-items: center;
        padding: 18px 20px;
        border-bottom: 1px solid var(--line);
      }
      .history-item:last-child { border-bottom: none; }
      .history-time {
        color: rgba(255,255,255,0.74);
        font-size: 0.8rem;
        letter-spacing: 0.06em;
        text-transform: uppercase;
      }
      .history-room {
        font-size: 1.1rem;
        font-weight: 800;
      }
      .history-trigger {
        color: rgba(255,255,255,0.8);
        font-size: 0.9rem;
      }
      .status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: fit-content;
        padding: 7px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        font-weight: 800;
      }
      .status-escalated { background: rgba(255, 91, 53, 0.12); color: #ffc2b2; border: 1px solid rgba(255,91,53,0.25); }
      .status-resolved { background: rgba(52,213,130,0.12); color: #d5fce8; border: 1px solid rgba(52,213,130,0.22); }
      .status-clear { background: rgba(240,200,112,0.12); color: #fbe7b7; border: 1px solid rgba(240,200,112,0.22); }

      .history-message {
        color: rgba(255,255,255,0.72);
        font-size: 0.9rem;
        line-height: 1.5;
      }

      /* Keep navigation and history rows readable on smaller screens. */
      @media (max-width: 820px) {
        .app { display: block; }
        .sidebar {
          width: 100%;
          border-right: none;
          border-bottom: 1px solid var(--line);
        }
        .nav { grid-template-columns: repeat(2, minmax(120px, 1fr)); }
        .content { padding: 18px 16px 14px; }
        .history-item {
          grid-template-columns: 1fr;
          gap: 10px;
          padding: 16px 14px;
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
          <a href="home.php" class="nav-item">
            <span class="nav-icon icon-dashboard" aria-hidden="true"></span>
            <span>Dashboard</span>
          </a>
          <a href="sensors.php" class="nav-item">
            <span class="nav-icon icon-sensors" aria-hidden="true"></span>
            <span>Sensors</span>
          </a>
          <a href="alert-history.php" class="nav-item active">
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

      <!-- Filterable, paginated alert-history view. -->
      <main class="main">
        <header class="topbar">
          <div class="crumb">Workspace / My Home / Alert history</div>
          <div class="status-chip">Monitoring normal</div>
        </header>

        <div class="content">
          <div class="page-title">Recent activity</div>
          <h1 class="big-title">Alert history</h1>

          <section class="history-panel" aria-label="Alert history list">
            <div class="history-controls">
              <div class="history-filters">
                <label class="history-control" for="historyPeriod">
                  Time period
                  <select id="historyPeriod">
                    <option value="all">All time</option>
                    <option value="7">Last 7 days</option>
                    <option value="30">Last 30 days</option>
                    <option value="90">Last 90 days</option>
                    <option value="month">Choose a month</option>
                  </select>
                </label>
                <label class="history-control history-month-control" id="historyMonthControl" for="historyMonth" hidden>
                  Month
                  <input id="historyMonth" type="month" />
                </label>
                <label class="history-control" for="historySort">
                  Sort
                  <select id="historySort">
                    <option value="newest">Newest first</option>
                    <option value="oldest">Oldest first</option>
                  </select>
                </label>
              </div>
              <div class="history-pagination" aria-label="History pages">
                <button id="previousPage" type="button" disabled>Previous</button>
                <span class="history-page-status" id="historyPageStatus" aria-live="polite"></span>
                <button id="nextPage" type="button" disabled>Next</button>
              </div>
            </div>
            <div class="history-list" id="alertList"></div>
          </section>
        </div>
      </main>
    </div>

    <!-- Load shared authentication and data helpers before this page's controls. -->
    <script src="node_modules/@supabase/supabase-js/dist/umd/supabase.js"></script>
    <script src="assets/js/auth.js?v=9"></script>
    <script>
      // Cache filter controls and track the current page of results.
      const alertList = document.getElementById('alertList');
      const periodFilter = document.getElementById('historyPeriod');
      const monthFilter = document.getElementById('historyMonth');
      const monthControl = document.getElementById('historyMonthControl');
      const sortControl = document.getElementById('historySort');
      const previousPageButton = document.getElementById('previousPage');
      const nextPageButton = document.getElementById('nextPage');
      const pageStatus = document.getElementById('historyPageStatus');
      const pageSize = 10;
      let currentPage = 1;
      let totalCount = 0;

      function getSelectedDateRange() {
        // Convert the selected period or month into the database query's date bounds.
        const period = periodFilter.value;
        if (period === 'all') return { from: null, to: null };

        if (period === 'month') {
          const match = /^(\d{4})-(\d{2})$/.exec(monthFilter.value);
          if (!match) return null;

          const year = Number(match[1]);
          const month = Number(match[2]);
          if (month < 1 || month > 12) return null;

          return {
            from: new Date(year, month - 1, 1).toISOString(),
            to: new Date(year, month, 1).toISOString()
          };
        }

        const to = new Date();
        const from = new Date(to);
        from.setDate(from.getDate() - Number(period));
        return { from: from.toISOString(), to: to.toISOString() };
      }

      async function renderAlertHistory() {
        // Fetch the selected page and update the list and pagination controls.
        const dateRange = getSelectedDateRange();
        if (!dateRange) {
          alertList.textContent = 'Choose a month to view its alert history.';
          pageStatus.textContent = 'Select a month';
          previousPageButton.disabled = true;
          nextPageButton.disabled = true;
          return;
        }

        alertList.textContent = 'Loading alert history...';
        const { alerts, totalCount: matchingCount } = await getAlertHistory({
          ...dateRange,
          page: currentPage,
          limit: pageSize,
          ascending: sortControl.value === 'oldest'
        });
        totalCount = matchingCount;

        const firstItem = totalCount === 0 ? 0 : (currentPage - 1) * pageSize + 1;
        const lastItem = Math.min(currentPage * pageSize, totalCount);
        pageStatus.textContent = `Showing ${firstItem}-${lastItem} of ${totalCount}`;
        previousPageButton.disabled = currentPage <= 1;
        nextPageButton.disabled = currentPage * pageSize >= totalCount;

        if (!alerts.length) {
          alertList.innerHTML = '<div class="empty-state">No alerts found for this time period.</div>';
          return;
        }

        alertList.innerHTML = alerts.map((alert) => {
          const statusClass = String(alert.status || 'clear').toLowerCase().replace(/\s+/g, '-');
          const formattedTime = new Date(alert.time).toLocaleString([], {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: 'numeric',
            minute: '2-digit'
          });
          return `
            <article class="history-item">
              <div>
                <div class="history-time">${escapeHtml(formattedTime)}</div>
                <div class="history-room">${escapeHtml(alert.room)}</div>
              </div>
              <div class="history-trigger">${escapeHtml(alert.trigger)}</div>
              <div>
                <span class="status-pill status-${escapeHtml(statusClass)}">${escapeHtml(alert.status)}</span>
              </div>
              <div class="history-message">${escapeHtml(alert.message)}</div>
            </article>
          `;
        }).join('');
      }

      async function initializeAlertHistoryPage() {
        // Require sign-in, attach filter/pagination handlers, and load the first page.
        const session = await requireLogin();
        if (!session) return;

        const profileName = document.querySelector('.profile-name');
        const logoutButton = document.getElementById('logoutButton');
        if (profileName) profileName.textContent = session.fullName;

        if (logoutButton) {
          logoutButton.addEventListener('click', async () => {
            try {
              await confirmLogout();
            } catch (error) {
              console.error('Could not sign out:', error);
              alertList.textContent = 'Could not sign out. Please try again.';
            }
          });
        }

        periodFilter.addEventListener('change', () => {
          currentPage = 1;
          monthControl.hidden = periodFilter.value !== 'month';
          renderAlertHistory().catch(showHistoryError);
        });
        monthFilter.addEventListener('change', () => {
          currentPage = 1;
          renderAlertHistory().catch(showHistoryError);
        });
        sortControl.addEventListener('change', () => {
          currentPage = 1;
          renderAlertHistory().catch(showHistoryError);
        });
        previousPageButton.addEventListener('click', () => {
          if (currentPage <= 1) return;
          currentPage -= 1;
          renderAlertHistory().catch(showHistoryError);
        });
        nextPageButton.addEventListener('click', () => {
          if (currentPage * pageSize >= totalCount) return;
          currentPage += 1;
          renderAlertHistory().catch(showHistoryError);
        });

        await renderAlertHistory();
      }

      function showHistoryError(error) {
        // Present load failures in the page and disable navigation until retry.
        console.error('Could not load alert history:', error);
        alertList.textContent = error.message || 'Could not load alert history. Please try again.';
        pageStatus.textContent = 'Could not load history';
        previousPageButton.disabled = true;
        nextPageButton.disabled = true;
      }

      initializeAlertHistoryPage().catch((error) => {
        showHistoryError(error);
      });
    </script>
  </body>
</html>
