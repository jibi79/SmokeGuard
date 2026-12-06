<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SmokeGuard — Register</title>
    <link rel="icon" type="image/png" href="assets/smokeguard-logo.png" />
    <style>
      /* Shared colors used across the registration page. */
      :root {
        --bg: #121417;
        --bg-2: #171b1f;
        --panel: rgba(255, 255, 255, 0.04);
        --panel-strong: rgba(255, 255, 255, 0.06);
        --line: rgba(255, 255, 255, 0.07);
        --line-strong: rgba(255, 255, 255, 0.12);
        --text: #f6f0ea;
        --muted: rgba(255, 255, 255, 0.7);
        --muted-2: rgba(255, 255, 255, 0.56);
        --orange: #ff5a2e;
        --orange-strong: #ff643d;
        --orange-soft: rgba(255, 90, 46, 0.14);
        --shadow: rgba(0, 0, 0, 0.35);
      }

      /* Base page styles and shared layout. */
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
        width: min(1480px, calc(100% - 64px));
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
        box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.2);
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

      /* Sign-in link in the page header. */
      .sign-in {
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

      /* Main content: introduction on the left, registration form on the right. */
      .content {
        flex: 1;
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(430px, 0.85fr);
        align-items: center;
        gap: 56px;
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
        position: relative;
        box-shadow: 0 0 0 7px rgba(255, 90, 46, 0.12);
        background: rgba(255,255,255,0.02);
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
        width: min(100%, 470px);
        margin-left: auto;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 28px;
        box-shadow: inset 0 0 0 1px rgba(255,255,255,0.02), 0 18px 42px rgba(0,0,0,0.22);
        padding: 32px 36px 28px;
      }

      .panel h2 {
        margin: 0;
        font-size: clamp(2.4rem, 3vw, 3.25rem);
        line-height: 1.1;
        font-weight: 800;
        letter-spacing: -0.05em;
      }

      .panel .sub {
        margin-top: 10px;
        color: rgba(255,255,255,0.66);
        font-size: 1rem;
      }

      /* Form fields, validation feedback, and submit button. */
      .form {
        margin-top: 24px;
      }

      .field {
        margin-bottom: 18px;
      }

      .field label {
        display: block;
        margin-bottom: 8px;
        color: rgba(255,255,255,0.8);
        font-size: 0.88rem;
        font-weight: 700;
      }

      .field input {
        width: 100%;
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 12px;
        background: rgba(255,255,255,0.04);
        padding: 16px 18px;
        color: var(--text);
        outline: none;
        font-size: 1.05rem;
      }

      .field input::placeholder {
        color: rgba(255,255,255,0.42);
      }

      .field input:focus {
        border-color: rgba(255, 90, 46, 0.7);
        box-shadow: 0 0 0 3px rgba(255, 90, 46, 0.08);
      }

      .field-help {
        margin: 8px 0 0;
        color: var(--muted-2);
        font-size: 0.78rem;
        line-height: 1.45;
      }

      .checkbox-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 12px 0 18px;
        color: rgba(255,255,255,0.7);
        font-size: 0.87rem;
      }

      .checkbox-wrap input {
        appearance: none;
        -webkit-appearance: none;
        width: 18px;
        height: 18px;
        border: 1px solid rgba(255,255,255,0.22);
        border-radius: 5px;
        background: rgba(255,255,255,0.02);
        display: inline-block;
        position: relative;
        margin: 0;
      }

      .checkbox-wrap input:checked {
        background: var(--orange);
        border-color: var(--orange);
      }

      .checkbox-wrap input:checked::after {
        content: "";
        position: absolute;
        left: 5px;
        top: 2px;
        width: 5px;
        height: 9px;
        border: solid #fff;
        border-width: 0 2px 2px 0;
        transform: rotate(45deg);
      }

      .checkbox-wrap a {
        color: var(--orange);
        text-decoration: none;
      }

      .submit {
        width: 100%;
        border: 0;
        border-radius: 999px;
        background: linear-gradient(180deg, var(--orange-strong), var(--orange));
        color: #fff;
        min-height: 52px;
        font-size: 1.05rem;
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

      .login-link {
        margin-top: 18px;
        text-align: center;
        color: rgba(255,255,255,0.75);
        font-size: 0.92rem;
      }

      .login-link a {
        color: var(--orange);
        font-weight: 700;
      }

      /* Footer and layouts for smaller screens. */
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
          width: min(100%, 560px);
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
      <!-- Header: SmokeGuard branding and a shortcut for existing users. -->
      <header class="topbar">
        <div class="brand" aria-label="SmokeGuard brand">
          <img class="brand-logo" src="assets/smokeguard-logo.png" alt="" />
          <span>SmokeGuard</span>
        </div>

        <button class="sign-in" type="button">Sign in</button>
      </header>

      <!-- Main area: brief product introduction and the account form. -->
      <main class="content">
        <section class="hero" aria-labelledby="heading">
          <div class="mini-tag">IoT smoke detection and early warning</div>

          <h1 class="headline" id="heading">
            <span>Join</span>
            <span class="orange">SmokeGuard.</span>
          </h1>

          <div class="subtitle">
            Your space. Your people. One step closer to a safer everyday.
          </div>

          <div class="guard-row" aria-label="Guard statement">
            <div class="guard-mark" aria-hidden="true"></div>
            <div>
              <strong>Always on guard.</strong>
              <p>A sensor on site. A buzzer when it matters. A heads-up wherever you are.</p>
            </div>
          </div>
        </section>

        <aside class="panel" aria-label="Create account form">
          <h2>Create account</h2>
          <div class="sub">Get connected. Keep your space in view.</div>

          <form class="form" id="registerForm" novalidate>
            <div class="form-status" id="form-status" role="alert" aria-live="polite"></div>

            <!-- Account details collected before creating the user in Supabase. -->
            <div class="field">
              <label for="full-name">Full name</label>
              <input id="full-name" name="fullName" type="text" placeholder="Enter your full name" />
            </div>

            <div class="field">
              <label for="email">Email address</label>
              <input id="email" name="email" type="email" placeholder="name@example.com" />
            </div>

            <div class="field">
              <label for="phone">Phone number</label>
              <input id="phone" name="phone" type="tel" placeholder="+63 9XX XXX XXXX" />
            </div>

            <div class="field">
              <label for="password">Password</label>
              <input id="password" name="password" type="password" placeholder="At least 12 characters" minlength="12" autocomplete="new-password" aria-describedby="password-help" required />
              <p class="field-help" id="password-help">Use at least 12 characters and choose a unique passphrase. Spaces are allowed.</p>
            </div>

            <div class="field">
              <label for="confirm-password">Confirm password</label>
              <input id="confirm-password" name="confirmPassword" type="password" placeholder="Re-enter your password" minlength="12" autocomplete="new-password" required />
            </div>

            <label class="checkbox-wrap">
              <input id="terms" type="checkbox" />
              <span>I agree to the <a href="#">Terms</a> and <a href="#">Conditions</a></span>
            </label>

            <button class="submit" type="submit">Create account</button>

            <div class="login-link">Already have an account? <a href="login.php">Sign in</a></div>
          </form>
        </aside>
      </main>

      <footer>
        <div>© 2026 SmokeGuard.</div>
        <div>Small device. Big heads-up.</div>
      </footer>
    </div>

    <!-- Load Supabase and the shared authentication functions before this form's script. -->
    <script src="node_modules/@supabase/supabase-js/dist/umd/supabase.js"></script>
    <script src="assets/js/auth.js?v=9"></script>
    <script>
      // Cache the form controls so validation and submission use the same elements.
      const form = document.getElementById('registerForm');
      const formStatus = document.getElementById('form-status');
      const formFields = Array.from(form.querySelectorAll('input:not([type="checkbox"])'));
      const submitButton = form.querySelector('.submit');
      const termsCheckbox = document.getElementById('terms');
      const passwordInput = document.getElementById('password');
      const confirmPasswordInput = document.getElementById('confirm-password');

      // Display form-wide messages, such as a signup error or confirmation notice.
      function setStatus(message, type) {
        formStatus.textContent = message;
        formStatus.className = `form-status ${type}`;
      }

      function markInvalid(input, isInvalid) {
        input.classList.toggle('invalid', isInvalid);
        input.setAttribute('aria-invalid', String(isInvalid));
      }

      // Validate one field; passwords are not trimmed so spaces remain part of the password.
      function validateField(input) {
        const isPassword = input.id === 'password' || input.id === 'confirm-password';
        const value = isPassword ? input.value : input.value.trim();
        let valid = true;

        switch (input.id) {
          case 'full-name':
            valid = value.length >= 2;
            break;
          case 'email':
            valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
            break;
          case 'phone':
            valid = /^\+?[0-9\s().-]{7,}$/.test(value);
            break;
          case 'password':
            valid = isSignupPasswordAllowed(value);
            break;
          case 'confirm-password':
            valid = isSignupPasswordAllowed(value) && value === passwordInput.value;
            break;
          default:
            valid = true;
        }

        markInvalid(input, !valid);
        return valid;
      }

      // Update validation as the user types, including matching confirmation after password edits.
      formFields.forEach((field) => {
        field.addEventListener('input', () => {
          validateField(field);
          if (field === passwordInput && confirmPasswordInput.value) {
            validateField(confirmPasswordInput);
          }
          if (formStatus.classList.contains('error')) {
            setStatus('', '');
          }
        });
      });

      termsCheckbox.addEventListener('change', () => {
        if (formStatus.classList.contains('error')) {
          setStatus('', '');
        }
      });

      // Check the whole form, create the account, then show the result or redirect.
      form.addEventListener('submit', async (event) => {
        event.preventDefault();

        let isValid = true;
        formFields.forEach((field) => {
          if (!validateField(field)) isValid = false;
        });

        if (!termsCheckbox.checked) {
          isValid = false;
          setStatus('Please accept the Terms and Conditions before continuing.', 'error');
          return;
        }

        // Do not call Supabase until all fields and the terms checkbox are valid.
        if (!isValid) {
          setStatus('Please review the highlighted fields and try again.', 'error');
          return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'Creating account...';

        let redirecting = false;
        try {
          // registerUser() handles the Supabase signup request and returns its result.
          const result = await registerUser({
            fullName: document.getElementById('full-name').value,
            email: document.getElementById('email').value,
            phone: document.getElementById('phone').value,
            password: passwordInput.value
          });

          if (!result.success) {
            setStatus(result.message, 'error');
            return;
          }

          setStatus(result.message, 'success');
          if (result.requiresEmailConfirmation) {
            return;
          }

          redirecting = true;
          setTimeout(() => {
            window.location.href = 'home.php';
          }, 900);
        } catch (error) {
          console.error('Could not create account:', error);
          setStatus(error.message || 'Could not create your account. Please try again.', 'error');
        } finally {
          // Keep the button disabled only while a successful signup is redirecting.
          if (!redirecting) {
            submitButton.disabled = false;
            submitButton.textContent = 'Create account';
          }
        }
      });
    </script>
  </body>
</html>
