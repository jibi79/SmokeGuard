<?php
// Prevent sensor-management actions unless the visitor has a valid app session.
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'session.php';
requireAuthenticatedSession();
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SmokeGuard — Sensors</title>
    <link rel="icon" type="image/png" href="assets/smokeguard-logo.png" />
    <style>
      /* Shared colors and base page layout. */
      :root {
        --bg: #121417;
        --sidebar: #121417;
        --panel: rgba(255,255,255,0.03);
        --line: rgba(255,255,255,0.08);
        --text: #f4efe9;
        --muted: rgba(255,255,255,0.66);
        --orange: #ff5b35;
        --green: #34d582;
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
      button, input, textarea { font: inherit; }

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
        border: 1px solid rgba(255,255,255,0.06);
        color: #f5f1ee;
        font: inherit;
        font-weight: 700;
        text-align: left;
        cursor: pointer;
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
        transition: transform 0.2s ease;
      }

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
      }

      .workspace-menu a:hover,
      .workspace-menu a[aria-current="page"] {
        background: rgba(255,90,46,0.12);
        color: #fff;
      }

      .workspace-menu a span {
        color: rgba(255,255,255,0.62);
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
        transition: background 0.2s ease, color 0.2s ease;
      }

      .nav-item:hover,
      .nav-item:focus-visible {
        background: rgba(255,255,255,0.05);
        color: #fff;
      }

      .nav-item:focus-visible { outline: 2px solid var(--orange); outline-offset: 2px; }

      .nav-item.active {
        background: rgba(255,90,46,0.12);
        color: #fff;
        border: 1px solid rgba(255,90,46,0.22);
      }

      .nav-icon {
        width: 16px;
        height: 16px;
        opacity: 0.9;
        display: inline-block;
        position: relative;
        flex: 0 0 16px;
      }

      .icon-dashboard::before,
      .icon-sensors::before {
        content: "";
        position: absolute;
        inset: 2px;
        border-radius: 4px;
        border: 2px solid rgba(255,255,255,0.8);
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

      .profile-name { font-size: 0.9rem; font-weight: 700; }

      .profile-role {
        color: rgba(255,255,255,0.62);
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

      .logout-button:hover,
      .logout-button:focus-visible {
        border-color: var(--orange);
        outline: 2px solid var(--orange);
        outline-offset: 2px;
      }

      .logout-status {
        margin: 8px 0 0;
        color: #ff9a8f;
        font-size: 0.78rem;
        line-height: 1.4;
      }

      /* Sensor registration, one-time setup token, and device list. */
      .main {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-width: 0;
      }

      .topbar {
        min-height: 88px;
        border-bottom: 1px solid var(--line);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 18px 32px 18px 28px;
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
        white-space: nowrap;
      }

      .status-chip::before {
        content: "";
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--orange);
      }

      .content {
        width: min(1120px, 100%);
        padding: 28px;
        display: grid;
        align-content: start;
        gap: 20px;
      }

      .page-heading h1 {
        margin: 0;
        font-size: 2rem;
        line-height: 1.15;
      }

      .page-heading p {
        max-width: 68ch;
        margin: 8px 0 0;
        color: var(--muted);
        font-size: 0.9rem;
        line-height: 1.5;
      }

      .sensor-section {
        padding: 20px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: var(--panel);
      }

      .sensor-section h2 {
        margin: 0;
        font-size: 1.1rem;
      }

      .section-description {
        margin: 6px 0 16px;
        color: var(--muted);
        font-size: 0.82rem;
        line-height: 1.5;
      }

      .device-create-form {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: end;
        gap: 12px;
      }

      .device-create-form label,
      .device-entry label {
        display: grid;
        gap: 7px;
        color: var(--muted);
        font-size: 0.76rem;
        font-weight: 700;
      }

      .device-create-form input,
      .device-entry input {
        width: 100%;
        min-height: 42px;
        border: 1px solid rgba(255,255,255,0.16);
        border-radius: 9px;
        outline: none;
        background: rgba(0,0,0,0.18);
        color: var(--text);
        padding: 10px 11px;
      }

      .device-create-form input:focus,
      .device-entry input:focus,
      .device-entry-actions button:focus-visible,
      .device-setup-code:focus-visible,
      .device-copy-button:focus-visible {
        outline: 2px solid var(--orange);
        outline-offset: 2px;
      }

      .action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: 9px 13px;
        border: 1px solid rgba(255,255,255,0.16);
        border-radius: 9px;
        background: rgba(255,255,255,0.05);
        color: var(--text);
        font-weight: 700;
        cursor: pointer;
      }

      .action-button:hover,
      .device-entry-actions button:hover,
      .device-copy-button:hover {
        border-color: var(--orange);
        background: rgba(255,90,46,0.1);
      }

      button:disabled {
        cursor: wait;
        opacity: 0.58;
      }

      .sensor-message {
        min-height: 1.3em;
        margin: 12px 0;
        color: var(--muted);
        font-size: 0.82rem;
      }

      .sensor-message.error { color: #ff9a8f; }
      .sensor-message.success { color: #7ee6ad; }

      .device-list {
        display: grid;
      }

      .device-entry {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(200px, 0.8fr) auto;
        align-items: end;
        gap: 12px 16px;
        padding: 16px 0;
        border-bottom: 1px solid var(--line);
      }

      .device-entry:last-child { border-bottom: 0; }

      .device-entry-heading {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
      }

      .device-entry-heading strong { overflow-wrap: anywhere; }

      .device-state {
        color: var(--muted);
        font-size: 0.76rem;
      }

      .device-entry-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 8px;
      }

      .device-entry-actions button,
      .device-copy-button {
        min-height: 38px;
        padding: 8px 10px;
        border: 1px solid rgba(255,255,255,0.16);
        border-radius: 9px;
        background: rgba(255,255,255,0.04);
        color: var(--text);
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
      }

      .device-empty-state {
        padding: 16px 0 4px;
        color: var(--muted);
        font-size: 0.84rem;
      }

      .device-setup {
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid rgba(255,90,46,0.35);
      }

      .device-setup h3 {
        margin: 0;
        font-size: 0.95rem;
      }

      .device-setup p {
        margin: 7px 0 12px;
        color: var(--muted);
        font-size: 0.8rem;
        line-height: 1.5;
      }

      .device-setup-code {
        display: block;
        width: 100%;
        min-height: 94px;
        resize: vertical;
        border: 1px solid var(--line);
        border-radius: 9px;
        background: rgba(0,0,0,0.3);
        color: #f5f1ee;
        padding: 11px;
        font: 0.78rem/1.5 Consolas, monospace;
      }

      .device-setup[hidden] { display: none; }

      /* Reflow the sidebar and sensor controls on smaller screens. */
      @media (max-width: 1024px) {
        .sidebar { width: 220px; }
      }

      @media (max-width: 760px) {
        .app { display: block; }
        .sidebar {
          width: 100%;
          border-right: none;
          border-bottom: 1px solid var(--line);
        }
        .nav { grid-template-columns: repeat(2, minmax(120px, 1fr)); }
        .profile { margin-top: 18px; }
        .topbar { padding: 16px; }
        .content { padding: 20px 16px; }
        .device-create-form,
        .device-entry { grid-template-columns: 1fr; }
        .device-entry-heading { grid-column: auto; }
        .device-entry-actions { justify-content: flex-start; }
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
        <div class="workspace-picker" id="workspacePicker">
          <button class="workspace-select" id="workspaceSelect" type="button" aria-expanded="false" aria-controls="workspaceMenu">
            <span>My Home</span>
            <span class="carat" aria-hidden="true">▾</span>
          </button>
          <nav class="workspace-menu" id="workspaceMenu" aria-label="My Home shortcuts" hidden>
            <div class="workspace-menu-title">Quick navigation</div>
            <a href="home.php">Dashboard <span>Home status</span></a>
            <a href="sensors.php" aria-current="page">Sensors <span>Device management</span></a>
            <a href="alert-history.php">Alert history <span>Past events</span></a>
            <a href="contacts.php">Contacts <span>Alert recipients</span></a>
          </nav>
        </div>

        <nav class="nav" aria-label="Sidebar navigation">
          <a href="home.php" class="nav-item">
            <span class="nav-icon icon-dashboard" aria-hidden="true"></span>
            <span>Dashboard</span>
          </a>
          <a href="sensors.php" class="nav-item active" aria-current="page">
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
          <div class="avatar" id="profileAvatar" aria-hidden="true">SG</div>
          <div class="profile-meta">
            <span class="profile-name">Home owner</span>
            <span class="profile-role">Home owner</span>
          </div>
        </div>

        <p class="logout-status" id="logoutStatus" role="status" aria-live="polite" hidden></p>
        <button class="logout-button" id="logoutButton" type="button">Logout</button>
      </aside>

      <!-- Sensor creation and management controls. -->
      <main class="main">
        <header class="topbar">
          <div class="crumb">Workspace / My Home / Sensors</div>
          <div class="status-chip">Device management</div>
        </header>

        <div class="content">
          <header class="page-heading">
            <h1>Sensors</h1>
            <p>Add ESP32 devices, assign monitored locations, and manage each sensor's setup token. Live readings remain on the dashboard.</p>
          </header>

          <section class="sensor-section" aria-labelledby="addSensorTitle">
            <h2 id="addSensorTitle">Add a sensor</h2>
            <p class="section-description">Choose a room or location, then save the one-time token into that sensor's firmware.</p>
            <form class="device-create-form" id="deviceCreateForm">
              <label for="newDeviceRoom">
                Room or location
                <input id="newDeviceRoom" name="room" type="text" maxlength="80" placeholder="Storage Room" required />
              </label>
              <button class="action-button" id="addDeviceButton" type="submit">Add sensor</button>
            </form>
            <p class="sensor-message" id="sensorMessage" role="status" aria-live="polite"></p>
            <section class="device-setup" id="deviceSetup" hidden aria-labelledby="deviceSetupTitle">
              <h3 id="deviceSetupTitle">Save this sensor token now</h3>
              <p>It is shown only once. Add it to the ESP32 firmware and keep it private. Replacing the token immediately disables the old one.</p>
              <textarea class="device-setup-code" id="deviceSetupCode" rows="4" readonly aria-label="ESP32 setup values"></textarea>
              <button class="device-copy-button" id="copyDeviceSetup" type="button">Copy setup values</button>
            </section>
          </section>

          <section class="sensor-section" aria-labelledby="registeredSensorsTitle">
            <h2 id="registeredSensorsTitle">Registered sensors</h2>
            <p class="section-description">Rename a sensor to change the room shown for future readings and alerts. Disabling a sensor revokes its token but keeps its history.</p>
            <div class="device-list" id="deviceList" aria-live="polite">
              <div class="device-empty-state">Loading registered sensors...</div>
            </div>
          </section>
        </div>
      </main>
    </div>

    <!-- Load shared Supabase and authentication helpers before page logic. -->
    <script src="node_modules/@supabase/supabase-js/dist/umd/supabase.js"></script>
    <script src="assets/js/auth.js?v=9"></script>
    <script>
      // Cache the sensor list, creation form, and one-time setup display.
      const deviceList = document.getElementById('deviceList');
      const deviceCreateForm = document.getElementById('deviceCreateForm');
      const newDeviceRoom = document.getElementById('newDeviceRoom');
      const addDeviceButton = document.getElementById('addDeviceButton');
      const sensorMessage = document.getElementById('sensorMessage');
      const deviceSetup = document.getElementById('deviceSetup');
      const deviceSetupCode = document.getElementById('deviceSetupCode');

      function setSensorMessage(message, type = '') {
        sensorMessage.textContent = message;
        sensorMessage.className = `sensor-message ${type}`.trim();
      }

      function showDeviceSetup(device, token, action) {
        // The raw token is shown only when created or rotated; the database stores its hash.
        deviceSetupCode.value = [
          'const char* smokeGuardEventUrl = "http://YOUR_PC_LAN_IP:3000/api/device/event";',
          `const char* smokeGuardDeviceToken = "${token}";`
        ].join('\n');
        deviceSetup.hidden = false;
        document.getElementById('deviceSetupTitle').textContent = `${action}: ${device.room}`;
        setSensorMessage('Copy the setup values and save them in the matching ESP32 firmware.', 'success');
        deviceSetup.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }

      async function renderDevices() {
        // Load the current user's devices and rebuild the management list.
        deviceList.innerHTML = '<div class="device-empty-state">Loading registered sensors...</div>';

        try {
          const devices = await getDevices();
          if (!devices.length) {
            deviceList.innerHTML = '<div class="device-empty-state">No sensors are registered yet. Add one above to create a setup token.</div>';
            return;
          }

          deviceList.innerHTML = devices.map((device) => `
            <article class="device-entry" data-device-id="${escapeHtml(device.id)}">
              <div class="device-entry-heading">
                <strong>${escapeHtml(device.room)}</strong>
                <span class="device-state">${device.enabled ? 'Enabled' : 'Disabled'}</span>
              </div>
              <label>
                Room or location
                <input class="device-room-input" type="text" maxlength="80" value="${escapeHtml(device.room)}" aria-label="Room or location for ${escapeHtml(device.room)}" />
              </label>
              <div class="device-entry-actions">
                <button type="button" data-device-action="rename">Save name</button>
                <button type="button" data-device-action="rotate">New token</button>
                <button type="button" data-device-action="toggle">${device.enabled ? 'Disable sensor' : 'Enable sensor'}</button>
              </div>
            </article>
          `).join('');
        } catch (error) {
          console.error('Could not load sensors:', error);
          deviceList.innerHTML = '<div class="device-empty-state">Could not load sensors.</div>';
          setSensorMessage(error.message || 'Could not load sensors. Apply the device registry migration and try again.', 'error');
        }
      }

      deviceCreateForm.addEventListener('submit', async (event) => {
        // Create a device and immediately show its one-time firmware setup values.
        event.preventDefault();
        addDeviceButton.disabled = true;
        addDeviceButton.textContent = 'Adding...';
        setSensorMessage('');

        try {
          const result = await createDevice(newDeviceRoom.value);
          if (!result.success) {
            setSensorMessage(result.message, 'error');
            return;
          }

          deviceCreateForm.reset();
          showDeviceSetup(result.device, result.token, 'Sensor added');
          await renderDevices();
        } catch (error) {
          console.error('Could not add sensor:', error);
          setSensorMessage(error.message || 'Could not add the sensor. Please try again.', 'error');
        } finally {
          addDeviceButton.disabled = false;
          addDeviceButton.textContent = 'Add sensor';
        }
      });

      deviceList.addEventListener('click', async (event) => {
        // Delegate rename, token rotation, and enable/disable actions from the device list.
        if (!(event.target instanceof Element)) return;
        const button = event.target.closest('button[data-device-action]');
        if (!button) return;

        const entry = button.closest('.device-entry');
        const deviceId = entry?.dataset.deviceId;
        if (!deviceId) return;

        const action = button.dataset.deviceAction;
        const roomInput = entry.querySelector('.device-room-input');
        button.disabled = true;
        setSensorMessage('');

        try {
          if (action === 'rename') {
            await renameDevice(deviceId, roomInput.value);
            setSensorMessage('Sensor location updated.', 'success');
          } else {
            const devices = await getDevices();
            const device = devices.find((item) => item.id === deviceId);
            if (!device) throw new Error('Sensor not found.');

            if (action === 'rotate') {
              if (!window.confirm('Replace this sensor token? The old token will stop working immediately.')) return;
              const token = await rotateDeviceToken(deviceId);
              showDeviceSetup(device, token, 'New token generated');
            } else if (action === 'toggle') {
              const enabled = !device.enabled;
              if (!enabled && !window.confirm('Disable this sensor? It will no longer be allowed to send readings.')) return;
              await setDeviceEnabled(deviceId, enabled);
              setSensorMessage(enabled ? 'Sensor enabled.' : 'Sensor disabled. Its alert history is kept.', 'success');
            }
          }

          await renderDevices();
        } catch (error) {
          console.error('Could not update sensor:', error);
          setSensorMessage(error.message || 'Could not update the sensor. Please try again.', 'error');
        } finally {
          button.disabled = false;
        }
      });

      document.getElementById('copyDeviceSetup').addEventListener('click', async () => {
        // Copy the generated firmware values, with a manual-selection fallback.
        try {
          await navigator.clipboard.writeText(deviceSetupCode.value);
          setSensorMessage('Setup values copied.', 'success');
        } catch (error) {
          console.error('Could not copy sensor setup values:', error);
          deviceSetupCode.focus();
          deviceSetupCode.select();
          setSensorMessage('Copy was blocked. Select and copy the setup values manually.', 'error');
        }
      });

      async function initializeSensorsPage() {
        // Protect the page, personalize the workspace, and load registered devices.
        const session = await requireLogin();
        if (!session) return;

        const profileName = document.querySelector('.profile-name');
        if (profileName) profileName.textContent = session.fullName;
        document.getElementById('profileAvatar').textContent = session.fullName
          .split(/\s+/)
          .filter(Boolean)
          .slice(0, 2)
          .map((part) => part.charAt(0).toUpperCase())
          .join('');

        document.getElementById('logoutButton').addEventListener('click', async () => {
          try {
            await confirmLogout();
          } catch (error) {
            console.error('Could not sign out:', error);
            const logoutStatus = document.getElementById('logoutStatus');
            logoutStatus.textContent = 'Could not sign out. Please try again.';
            logoutStatus.hidden = false;
          }
        });

        const workspacePicker = document.getElementById('workspacePicker');
        const workspaceSelect = document.getElementById('workspaceSelect');
        const workspaceMenu = document.getElementById('workspaceMenu');
        workspaceSelect.addEventListener('click', () => {
          const expanded = workspaceSelect.getAttribute('aria-expanded') === 'true';
          workspaceSelect.setAttribute('aria-expanded', String(!expanded));
          workspaceMenu.hidden = expanded;
        });
        document.addEventListener('click', (event) => {
          if (!workspacePicker.contains(event.target)) {
            workspaceSelect.setAttribute('aria-expanded', 'false');
            workspaceMenu.hidden = true;
          }
        });

        await renderDevices();
      }

      initializeSensorsPage().catch((error) => {
        console.error('Could not initialize sensors page:', error);
        setSensorMessage(error.message || 'Could not load sensor management. Please try again.', 'error');
      });
    </script>
  </body>
</html>
