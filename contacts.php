<?php
// Keep the contacts page available only to signed-in users.
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'session.php';
requireAuthenticatedSession();
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SmokeGuard — Contacts</title>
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
      button, input, select { font: inherit; }

      .app {
        display: flex;
        min-height: 100vh;
        background: var(--bg);
      }

      /* Sidebar workspace selector, navigation, profile, and logout controls. */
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

      /* Main content panels, contact form, and saved-contact cards. */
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
        gap: 20px;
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

      .panel-grid {
        display: grid;
        grid-template-columns: minmax(300px, 360px) minmax(0, 1fr);
        gap: 18px;
      }
      .panel {
        background: rgba(255,255,255,0.02);
        border: 1px solid var(--line);
        border-radius: 22px;
        padding: 22px;
      }
      .panel h3 {
        margin: 0 0 12px;
        font-size: 1.1rem;
        letter-spacing: 0.02em;
      }
      .field {
        margin-bottom: 14px;
      }
      .field label {
        display: block;
        margin-bottom: 8px;
        color: rgba(255,255,255,0.8);
        font-size: 0.8rem;
        font-weight: 700;
      }
      .field input {
        width: 100%;
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 12px;
        background: rgba(255,255,255,0.04);
        padding: 12px 14px;
        color: var(--text);
        outline: none;
      }
      .field input:focus {
        border-color: rgba(255, 90, 46, 0.7);
        box-shadow: 0 0 0 3px rgba(255,90,46,0.08);
      }
      .submit {
        width: 100%;
        border: 0;
        border-radius: 999px;
        background: linear-gradient(180deg, #ff643d, var(--orange));
        color: #fff;
        min-height: 46px;
        font-weight: 800;
        cursor: pointer;
      }
      .form-status {
        display: none;
        margin-bottom: 14px;
        padding: 10px 12px;
        border-radius: 10px;
        font-size: 0.82rem;
      }
      .form-status.error {
        display: block;
        background: rgba(241, 87, 87, 0.12);
        border: 1px solid rgba(241, 87, 87, 0.32);
        color: #ffc4bf;
      }
      .form-status.success {
        display: block;
        background: rgba(53, 207, 130, 0.12);
        border: 1px solid rgba(53, 207, 130, 0.32);
        color: #caf9dd;
      }

      .contacts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 14px;
      }
      .contact-card {
        background: rgba(255,255,255,0.025);
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 16px;
      }
      .contact-card h4 {
        margin: 0 0 6px;
        font-size: 1.1rem;
      }
      .contact-meta {
        color: rgba(255,255,255,0.7);
        font-size: 0.8rem;
        margin-bottom: 10px;
      }
      .contact-details {
        display: grid;
        gap: 6px;
        font-size: 0.88rem;
        color: rgba(255,255,255,0.82);
      }
      .channel-stack {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 12px;
      }
      .channel-tag {
        padding: 5px 8px;
        border-radius: 999px;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.08);
        color: rgba(255,255,255,0.8);
        font-size: 0.7rem;
        letter-spacing: 0.05em;
        text-transform: uppercase;
      }
      .remove-btn {
        margin-top: 12px;
        width: 100%;
        border-radius: 999px;
        border: 1px solid rgba(255,255,255,0.12);
        background: rgba(255,255,255,0.02);
        color: var(--text);
        min-height: 36px;
        cursor: pointer;
      }
      .empty-state {
        color: rgba(255,255,255,0.7);
        padding: 18px 0;
      }

      /* Stack the sidebar and panels on narrow screens. */
      @media (max-width: 860px) {
        .app { display: block; }
        .sidebar {
          width: 100%;
          border-right: none;
          border-bottom: 1px solid var(--line);
        }
        .nav { grid-template-columns: repeat(2, minmax(120px, 1fr)); }
        .content { padding: 18px 16px 14px; }
        .panel-grid { grid-template-columns: 1fr; }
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
          <a href="alert-history.php" class="nav-item">
            <span class="nav-icon icon-clock" aria-hidden="true"></span>
            <span>Alert history</span>
          </a>
          <a href="contacts.php" class="nav-item active">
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

      <!-- Contact entry form and the list rendered from the user's saved contacts. -->
      <main class="main">
        <header class="topbar">
          <div class="crumb">Workspace / My Home / Contacts</div>
          <div class="status-chip">Emergency notifications ready</div>
        </header>

        <div class="content">
          <div class="page-title">Who gets the alert</div>
          <h1 class="big-title">Contacts</h1>

          <div class="panel-grid">
            <section class="panel" aria-label="Add contact form">
              <h3>Add a contact</h3>
              <div class="form-status" id="formStatus" role="alert" aria-live="polite"></div>
              <form id="contactForm" novalidate>
                <div class="field">
                  <label for="name">Name</label>
                  <input id="name" name="name" type="text" placeholder="Jordan Clark" />
                </div>
                <div class="field">
                  <label for="relationship">Relationship</label>
                  <input id="relationship" name="relationship" type="text" placeholder="Neighbor" />
                </div>
                <div class="field">
                  <label for="phone">Phone</label>
                  <input id="phone" name="phone" type="tel" placeholder="+1 (415) 555-0191" />
                </div>
                <div class="field">
                  <label for="email">Email</label>
                  <input id="email" name="email" type="email" placeholder="jordan@example.com" />
                </div>
                <button class="submit" type="submit">Add contact</button>
              </form>
            </section>

            <section class="panel" aria-label="Contacts list">
              <h3>Notification list</h3>
              <div class="contacts-grid" id="contactList"></div>
            </section>
          </div>
        </div>
      </main>
    </div>

    <!-- Shared auth/data helpers must load before this page's event handlers. -->
    <script src="node_modules/@supabase/supabase-js/dist/umd/supabase.js"></script>
    <script src="assets/js/auth.js?v=9"></script>
    <script>
      // Cache the form, list, and message area used by this page.
      const contactForm = document.getElementById('contactForm');
      const contactList = document.getElementById('contactList');
      const formStatus = document.getElementById('formStatus');

      function setStatus(message, type) {
        formStatus.textContent = message;
        formStatus.className = `form-status ${type}`;
      }

      // Fetch saved contacts and render safe, escaped card content.
      async function renderContacts() {
        const contacts = await getContacts();

        if (!contacts.length) {
          contactList.innerHTML = '<div class="empty-state">No emergency contacts added yet.</div>';
          return;
        }

        contactList.innerHTML = contacts.map((contact) => `
          <article class="contact-card">
            <h4>${escapeHtml(contact.name)}</h4>
            <div class="contact-meta">${escapeHtml(contact.relationship)}</div>
            <div class="contact-details">
              <div>${escapeHtml(contact.phone || 'No phone number')}</div>
              <div>${escapeHtml(contact.email || 'No email address')}</div>
            </div>
            <div class="channel-stack">
              ${(contact.channels || []).map((channel) => `<span class="channel-tag">${escapeHtml(channel)}</span>`).join('')}
            </div>
            <button type="button" class="remove-btn" data-contact-id="${escapeHtml(contact.id)}">Remove</button>
          </article>
        `).join('');
      }

      async function initializeContactsPage() {
        // Confirm the user is signed in before loading or changing contact data.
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
              setStatus('Could not sign out. Please try again.', 'error');
            }
          });
        }

        contactForm.addEventListener('submit', async (event) => {
          // Validate and save the submitted contact through the shared data helper.
          event.preventDefault();
          const formData = new FormData(contactForm);

          try {
            const result = await addContact({
              name: formData.get('name'),
              relationship: formData.get('relationship'),
              phone: formData.get('phone'),
              email: formData.get('email')
            });

            if (!result.success) {
              setStatus(result.message, 'error');
              return;
            }

            contactForm.reset();
            setStatus(result.message, 'success');
            await renderContacts();
          } catch (error) {
            console.error('Could not add contact:', error);
            setStatus(error.message || 'Could not add the contact. Please try again.', 'error');
          }
        });

        document.addEventListener('click', async (event) => {
          // Handle remove buttons added later when contact cards are rendered.
          if (!(event.target instanceof Element)) return;
          const button = event.target.closest('[data-contact-id]');
          if (!button) return;

          if (!window.confirm('Are you sure you want to delete this emergency contact?')) {
            return;
          }

          button.disabled = true;
          try {
            await removeContact(button.getAttribute('data-contact-id'));
            setStatus('Contact removed.', 'success');
            await renderContacts();
          } catch (error) {
            console.error('Could not remove contact:', error);
            button.disabled = false;
            setStatus(error.message || 'Could not remove the contact. Please try again.', 'error');
          }
        });

        await renderContacts();
      }

      initializeContactsPage().catch((error) => {
        console.error('Could not load contacts:', error);
        setStatus(error.message || 'Could not load contacts. Please try again.', 'error');
      });
    </script>
  </body>
</html>
