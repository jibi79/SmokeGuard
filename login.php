<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SmokeGuard — Login</title>
    <link rel="icon" type="image/png" href="assets/smokeguard-logo.png" />
    <style>
      /* Shared colors and base login-page styles. */
      :root {
        --bg: #121417;
        --bg-2: #171b1f;
        --panel: rgba(255, 255, 255, 0.05);
        --line: rgba(255,255,255,0.08);
        --text: #f6f0ea;
        --muted: rgba(255,255,255,0.7);
        --orange: #ff5a2e;
        --orange-strong: #ff643d;
      }

      * { box-sizing: border-box; }
      html, body {
        margin: 0;
        min-height: 100%;
        font-family: Arial, Helvetica, sans-serif;
        background: var(--bg);
        color: var(--text);
      }

      body {
        min-width: 320px;
      }

      a { text-decoration: none; color: inherit; }
      button, input { font: inherit; }

      .page {
        width: min(1280px, calc(100% - 96px));
        margin: 0 auto;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
      }

      .topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        min-height: 88px;
        padding-top: 16px;
      }

      .brand {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-weight: 900;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        font-size: 0.95rem;
      }

      .brand-logo {
        width: 34px;
        height: 34px;
        object-fit: contain;
      }

      .brand-mark {
        width: 18px;
        height: 18px;
        display: inline-block;
        position: relative;
        border-radius: 6px 7px 7px 5px;
        transform: rotate(-45deg);
        background: linear-gradient(145deg, var(--orange), #d84d2b);
      }

      .brand-mark::before {
        content: "";
        position: absolute;
        width: 8px;
        height: 8px;
        background: rgba(255,255,255,0.18);
        border-radius: 50%;
        top: 5px;
        left: 5px;
      }

      .sign-up {
        border: 1px solid rgba(255,255,255,0.16);
        background: rgba(255,255,255,0.02);
        color: var(--text);
        border-radius: 999px;
        padding: 11px 22px;
        min-width: 96px;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
      }

      .content {
        flex: 1;
        display: grid;
        grid-template-columns: 1.1fr 0.9fr;
        align-items: center;
        gap: 48px;
        padding: 18px 0 24px;
      }

      .hero {
        padding-left: 12px;
      }

      .mini-tag {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 32px;
        padding: 0 16px;
        border: 1px solid rgba(255,255,255,0.15);
        border-radius: 999px;
        color: rgba(255,255,255,0.8);
        font-size: 0.76rem;
        letter-spacing: 0.02em;
        background: rgba(255,255,255,0.01);
      }

      .headline {
        margin-top: 26px;
        font-size: clamp(4.2rem, 8vw, 12rem);
        line-height: 0.8;
        font-weight: 900;
        letter-spacing: -0.09em;
        text-transform: uppercase;
        margin-bottom: 0;
      }

      .headline .orange {
        color: var(--orange);
        display: block;
      }

      .subtitle {
        max-width: 560px;
        margin-top: 20px;
        color: rgba(255,255,255,0.72);
        font-size: 1.02rem;
        line-height: 1.45;
      }

      .guard-row {
        margin-top: 42px;
        display: flex;
        align-items: center;
        gap: 18px;
      }

      .guard-mark {
        width: 62px;
        height: 62px;
        border-radius: 50%;
        border: 3px solid var(--orange);
        box-shadow: 0 0 0 7px rgba(255, 90, 46, 0.12);
        background: rgba(255,255,255,0.02);
        position: relative;
        flex-shrink: 0;
      }

      .guard-mark::before {
        content: "";
        position: absolute;
        inset: 10px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(255,255,255,0.1), transparent);
      }

      .guard-row strong {
        display: block;
        font-size: 1.02rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
      }

      .guard-row p {
        margin: 6px 0 0;
        color: rgba(255,255,255,0.7);
        font-size: 1rem;
        line-height: 1.45;
      }

      .panel {
        width: min(100%, 520px);
        margin-left: auto;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 28px;
        box-shadow: inset 0 0 0 1px rgba(255,255,255,0.02), 0 18px 42px rgba(0,0,0,0.22);
        padding: 26px 28px 22px;
      }

      .panel h2 {
        margin: 0;
        font-size: clamp(2rem, 3vw, 3rem);
        line-height: 1.1;
        font-weight: 800;
        letter-spacing: -0.05em;
      }

      .panel .sub {
        margin-top: 8px;
        color: rgba(255,255,255,0.66);
        font-size: 0.96rem;
      }

      .form {
        margin-top: 22px;
      }

      .field {
        margin-bottom: 16px;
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
        padding: 15px 16px;
        color: var(--text);
        outline: none;
        font-size: 1rem;
      }

      .field input::placeholder {
        color: rgba(255,255,255,0.42);
      }

      .field input:focus {
        border-color: rgba(255, 90, 46, 0.7);
        box-shadow: 0 0 0 3px rgba(255, 90, 46, 0.08);
      }

      .submit {
        width: 100%;
        border: 0;
        border-radius: 999px;
        background: linear-gradient(180deg, var(--orange-strong), var(--orange));
        color: #fff;
        min-height: 48px;
        font-size: 1rem;
        font-weight: 800;
        letter-spacing: 0.01em;
        cursor: pointer;
        box-shadow: 0 12px 24px rgba(255, 90, 46, 0.2);
      }

      .submit:disabled {
        opacity: 0.8;
        cursor: wait;
      }

      .form-status {
        display: none;
        margin-bottom: 16px;
        padding: 10px 12px;
        border-radius: 10px;
        font-size: 0.82rem;
        line-height: 1.4;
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

      .field input.invalid {
        border-color: rgba(241, 87, 87, 0.8);
        box-shadow: 0 0 0 3px rgba(241, 87, 87, 0.08);
      }

      .signup-link {
        margin-top: 18px;
        text-align: center;
        color: rgba(255,255,255,0.75);
        font-size: 0.92rem;
      }

      .signup-link a {
        color: var(--orange);
        font-weight: 700;
      }

      footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 18px;
        min-height: 62px;
        color: rgba(255,255,255,0.54);
        font-size: 0.72rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        border-top: 1px solid rgba(255,255,255,0.08);
      }

      /* Stack the introduction and login card on smaller screens. */
      @media (max-width: 980px) {
        .content {
          grid-template-columns: 1fr;
          align-items: flex-start;
          gap: 32px;
          padding-top: 20px;
        }

        .hero {
          padding-left: 0;
        }

        .panel {
          margin-left: 0;
          width: min(100%, 620px);
        }
      }

      @media (max-width: 620px) {
        .page {
          width: min(100% - 28px, 1200px);
        }

        .headline {
          font-size: clamp(3.2rem, 20vw, 6rem);
        }

        .panel {
          padding: 22px 18px 18px;
        }

        footer {
          flex-direction: column;
          justify-content: center;
          align-items: flex-start;
          padding: 16px 0 10px;
        }
      }
    </style>
  </head>
  <body>
    <div class="page">
      <!-- Header links new users to account creation. -->
      <header class="topbar">
        <div class="brand" aria-label="SmokeGuard brand">
          <img class="brand-logo" src="assets/smokeguard-logo.png" alt="" />
          <span>SmokeGuard</span>
        </div>

        <button class="sign-up" type="button" onclick="window.location.href='register.php'">Create account</button>
      </header>

      <!-- Product introduction and sign-in form. -->
      <main class="content">
        <section class="hero" aria-labelledby="heading">
          <div class="mini-tag">IoT smoke detection and early warning</div>

          <h1 class="headline" id="heading">
            <span>Welcome</span>
            <span class="orange">Back.</span>
          </h1>

          <div class="subtitle">
            Your space. Your people. A faster check-in for safer everyday living.
          </div>

          <div class="guard-row" aria-label="Guard statement">
            <div class="guard-mark" aria-hidden="true"></div>
            <div>
              <strong>Always on guard.</strong>
              <p>A sensor on site. A buzzer when it matters. A heads-up wherever you are.</p>
            </div>
          </div>
        </section>

        <!-- Login form and inline status messages. -->
        <aside class="panel" aria-label="Login form">
          <h2>Sign in</h2>
          <div class="sub">Use your email address to continue.</div>

          <form class="form" id="loginForm" novalidate>
            <div class="form-status" id="form-status" role="alert" aria-live="polite"></div>

            <div class="field">
              <label for="identifier">Email address</label>
              <input id="identifier" name="identifier" type="email" placeholder="name@example.com" />
            </div>

            <div class="field">
              <label for="login-password">Password</label>
              <input id="login-password" name="password" type="password" placeholder="••••••••••" autocomplete="current-password" />
            </div>

            <button class="submit" type="submit">Sign in</button>

            <div class="signup-link">Need an account? <a href="register.php">Create one</a></div>
          </form>
        </aside>
      </main>

      <footer>
        <div>© 2026 SmokeGuard.</div>
        <div>Small device. Big heads-up.</div>
      </footer>
    </div>

    <!-- Load shared authentication functions before checking or submitting credentials. -->
    <script src="node_modules/@supabase/supabase-js/dist/umd/supabase.js"></script>
    <script src="assets/js/auth.js?v=9"></script>
    <script>
      // Cache the form fields, submit button, and status message.
      const loginForm = document.getElementById('loginForm');
      const formStatus = document.getElementById('form-status');
      const submitButton = loginForm.querySelector('.submit');
      const identifierInput = document.getElementById('identifier');
      const passwordInput = document.getElementById('login-password');

      function setStatus(message, type) {
        formStatus.textContent = message;
        formStatus.className = `form-status ${type}`;
      }

      (async () => {
        // Restore an existing login and its matching server-side session before redirecting.
        try {
          const session = await getSession();
          if (!session) return;

          const accessToken = await getSupabaseAccessToken();
          if (!accessToken) return;
          await updateServerSession(accessToken);

          setStatus('You are already signed in. Redirecting...', 'success');
          window.location.replace('home.php');
        } catch (error) {
          console.error('Could not restore the login session:', error);
          setStatus(error.message || 'Could not restore your login session.', 'error');
        }
      })();

      loginForm.addEventListener('submit', async (event) => {
        // Validate the required fields, sign in through Supabase, then open the dashboard.
        event.preventDefault();
        const identifier = identifierInput.value.trim();
        const password = passwordInput.value.trim();

        if (!identifier || !password) {
          setStatus('Email and password are required.', 'error');
          return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'Signing in...';

        try {
          const result = await loginUser(identifier, password);
          if (!result.success) {
            setStatus(result.message, 'error');
            return;
          }

          setStatus('Login successful. Redirecting...', 'success');
          setTimeout(() => {
            window.location.href = 'home.php';
          }, 700);
        } catch (error) {
          console.error('Could not sign in:', error);
          setStatus(error.message || 'Could not sign in. Please try again.', 'error');
        } finally {
          if (!formStatus.classList.contains('success')) {
            submitButton.disabled = false;
            submitButton.textContent = 'Sign in';
          }
        }
      });
    </script>
  </body>
</html>
