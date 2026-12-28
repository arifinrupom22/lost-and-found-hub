(() => {
  'use strict';

  const publishableKeyMeta = document.querySelector('meta[name="clerk-publishable-key"]');
  const contextMeta = document.querySelector('meta[name="clerk-context"]');
  const authForms = Array.from(document.querySelectorAll('[data-clerk-form]'));
  const profileMount = document.getElementById('clerk-profile');

  if (!publishableKeyMeta) {
    return;
  }

  const context = contextMeta ? contextMeta.content : 'guest';

  // A local admin is logged in; do not touch the local admin session.
  if (context === 'admin') {
    return;
  }

  // Profile settings still uses Clerk's prebuilt account panel.
  const localization = {
    userProfile: {
      start: {
        usernameSection: {
          title: 'Student ID',
          primaryButton__setUsername: 'Set Student ID',
          primaryButton__updateUsername: 'Update Student ID'
        }
      },
      usernamePage: {
        successMessage: 'Your Student ID has been updated.',
        title__set: 'Set Student ID',
        title__update: 'Update Student ID'
      }
    },
    formFieldLabel__username: 'Student ID',
    unstable__errors: {
      form_username_invalid_length: 'Your Student ID must be between {{min_length}} and {{max_length}} characters long.',
      form_username_invalid_character: 'Your Student ID can only use letters and numbers. Do not add spaces.',
      form_username_needs_non_number_char: 'Your Student ID must contain at least one letter.'
    }
  };

  const appearance = {
    options: {
      elevation: 'flush',
      unsafe_disableDevelopmentModeWarnings: true
    },
    variables: {
      colorPrimary: '#0e7c86',
      colorBackground: '#ffffff',
      colorText: '#0f1b2d',
      colorTextSecondary: '#4b5f78',
      colorInputBackground: '#fbfaf7',
      colorInputText: '#0f1b2d',
      colorNeutral: '#0f1b2d',
      colorDanger: '#b42318',
      borderRadius: '10px',
      fontFamily: "'DM Sans', system-ui, sans-serif"
    },
    elements: {
      rootBox: { width: '100%' },
      cardBox: { width: '100%', maxWidth: '100%', border: 0, borderWidth: 0, boxShadow: 'none', borderRadius: 0, background: 'transparent', overflow: 'visible', padding: 0 },
      card: { background: 'transparent', boxShadow: 'none', border: 0, width: '100%', maxWidth: '100%', padding: 0 },
      footer: { background: 'transparent' },
      footerItem: { display: 'none' },
      navbar: { background: '#ffffff' },
      pageScrollBox: { background: 'transparent' },
      profilePage: { background: 'transparent' },
      modalContent: { background: '#ffffff', borderRadius: '20px', boxShadow: '0 28px 70px rgba(3, 8, 18, 0.35)' },
      modalBackdrop: { background: 'rgba(3, 8, 18, 0.62)', backdropFilter: 'blur(3px)' }
    }
  };

  let errorMessage = '';
  let syncPromise = null;
  let mountedProfile = false;
  let profileWatchStarted = false;
  let clerkLoaded = false;
  let loadPromise = null;
  let verifyFlow = 'signup';
  let resetReturnKind = 'signin';

  async function ensureLoaded(clerk) {
    if (clerkLoaded) {
      return;
    }
    if (!window.__internal_ClerkUICtor) {
      throw new Error('Clerk UI bundle is not loaded.');
    }
    if (!loadPromise) {
      loadPromise = clerk.load({
        ui: { ClerkUI: window.__internal_ClerkUICtor },
        localization: localization,
        appearance: appearance
      }).then(() => {
        clerkLoaded = true;
      }).catch((error) => {
        loadPromise = null;
        throw error;
      });
    }
    await loadPromise;
  }

  // Wait for the Clerk script and finish loading it. Returns an error text
  // instead of failing silently, so the forms can show what went wrong.
  async function readyClerk() {
    const clerk = await waitForClerk(15000);
    if (!clerk) {
      return { clerk: null, error: 'Secure sign-in could not load. Check your internet connection and refresh the page.' };
    }
    try {
      await ensureLoaded(clerk);
    } catch (error) {
      return { clerk: null, error: 'Secure sign-in could not load. Refresh the page and try again.' };
    }
    return { clerk: clerk, error: '' };
  }

  function showErrorOnForms(message) {
    authForms.forEach((form) => {
      setFormError(form, message);
    });
  }

  function waitForClerk(timeoutMs = 12000) {
    return new Promise((resolve) => {
      const started = Date.now();
      const timer = window.setInterval(() => {
        if (window.Clerk) {
          window.clearInterval(timer);
          resolve(window.Clerk);
        } else if (Date.now() - started > timeoutMs) {
          window.clearInterval(timer);
          resolve(null);
        }
      }, 50);
    });
  }

  function nextUrl(raw) {
    try {
      return new URL(raw || 'browse.php', window.location.href).href;
    } catch (error) {
      return new URL('browse.php', window.location.href).href;
    }
  }

  function showMountError(message) {
    if (!profileMount) {
      return;
    }
    profileMount.innerHTML = '';
    const paragraph = document.createElement('p');
    paragraph.className = 'clerk-error';
    paragraph.setAttribute('role', 'alert');
    paragraph.textContent = message;
    profileMount.appendChild(paragraph);
  }

  function reloadOnce() {
    const key = 'lfh-clerk-reload';
    const last = window.parseInt(window.sessionStorage.getItem(key) || '0', 10) || 0;
    if (Date.now() - last < 5000) {
      return;
    }
    window.sessionStorage.setItem(key, String(Date.now()));
    window.location.reload();
  }

  async function syncSession(clerk) {
    if (!clerk || !clerk.session) {
      return null;
    }

    if (syncPromise) {
      return syncPromise;
    }

    syncPromise = (async () => {
      try {
        // Right after sign-in the Clerk session object can take a moment to appear.
        const waitUntil = Date.now() + 3000;
        while (!clerk.session && Date.now() < waitUntil) {
          await new Promise((resolve) => window.setTimeout(resolve, 50));
        }
        if (!clerk.session) {
          errorMessage = 'Your sign-in session is not ready. Please try again.';
          return null;
        }
        const token = await clerk.session.getToken();
        if (!token) {
          errorMessage = 'Your sign-in session is not ready. Please try again.';
          return null;
        }

        const response = await window.fetch('api/clerk-session.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'Authorization': 'Bearer ' + token
          },
          body: JSON.stringify({ token: token })
        });

        let data = null;
        try {
          data = await response.json();
        } catch (error) {
          data = null;
        }

        if (!response.ok || !data || !data.ok) {
          errorMessage = (data && data.message) || 'We could not sign you in. Please try again.';
          return null;
        }

        errorMessage = '';
        return data;
      } catch (error) {
        errorMessage = 'We could not reach the Hub server. Check your connection and try again.';
        return null;
      } finally {
        syncPromise = null;
      }
    })();

    return syncPromise;
  }

  function updateSummary(user) {
    if (!user) {
      return;
    }

    document.querySelectorAll('[data-profile-field]').forEach((element) => {
      const field = element.dataset.profileField;
      if (field && Object.prototype.hasOwnProperty.call(user, field)) {
        const value = String(user[field] || '—');
        element.textContent = value;
      }
    });

    const note = document.querySelector('[data-profile-sync-note]');
    if (note) {
      note.textContent = 'Synced with the Hub. Your changes are saved.';
      note.classList.remove('is-error');
    }
  }

  function mountProfile(clerk) {
    if (!profileMount || mountedProfile) {
      return;
    }

    profileMount.innerHTML = '';
    try {
      clerk.mountUserProfile(profileMount, { appearance: appearance });
      mountedProfile = true;
      stripSpacesFromUsername();
    } catch (error) {
      showMountError('Your profile settings could not be loaded. Refresh the page and try again.');
    }
  }

  // Clerk usernames cannot contain spaces. The Hub shows Student IDs as
  // "CS 2405006", so remove spaces while the student types in Settings.
  function stripSpacesFromUsername() {
    if (!profileMount) {
      return;
    }

    const nativeValue = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value');

    profileMount.addEventListener('input', (event) => {
      const field = event.target;
      if (!(field instanceof window.HTMLInputElement) || field.name !== 'username') {
        return;
      }
      const cleaned = field.value.replace(/\s+/g, '');
      if (cleaned === field.value) {
        return;
      }
      nativeValue.set.call(field, cleaned);
      field.dispatchEvent(new window.Event('input', { bubbles: true }));
    }, true);
  }

  function profileKey(user) {
    if (!user) {
      return '';
    }
    const email = user.primaryEmailAddress ? user.primaryEmailAddress.emailAddress : '';
    return [user.updatedAt, user.username, user.firstName, user.lastName, email].join('|');
  }

  function watchProfileUpdates(clerk) {
    if (profileWatchStarted) {
      return;
    }
    profileWatchStarted = true;

    let lastProfileKey = profileKey(clerk.user);
    clerk.addListener(async ({ user }) => {
      if (!user) {
        return;
      }

      const key = profileKey(user);
      if (key === lastProfileKey) {
        return;
      }
      lastProfileKey = key;

      const result = await syncSession(clerk);
      if (result) {
        updateSummary(result.user);
      } else {
        const note = document.querySelector('[data-profile-sync-note]');
        if (note) {
          note.textContent = errorMessage || 'Your changes were saved in Clerk, but the Hub could not sync them yet.';
          note.classList.add('is-error');
        }
      }
    });
  }

  async function clearStaleLocalSession() {
    const key = 'lfh-clerk-stale-logout';
    const last = window.parseInt(window.sessionStorage.getItem(key) || '0', 10) || 0;
    if (Date.now() - last < 6000) {
      return;
    }
    window.sessionStorage.setItem(key, String(Date.now()));

    try {
      await window.fetch('logout.php?local=1', { credentials: 'same-origin' });
    } catch (error) {
      // Even if the request fails, reloading lets the server decide.
    }
    window.location.reload();
  }

  // --- Custom student sign-in and sign-up forms (styled like the Hub) ------

  function setFormError(form, message) {
    const box = form.querySelector('[data-clerk-error]');
    if (!box) {
      return;
    }
    if (!message) {
      box.hidden = true;
      box.textContent = '';
      return;
    }
    box.textContent = message;
    box.hidden = false;
  }

  function clerkErrorText(error, fallback) {
    const list = error && error.errors;
    const first = Array.isArray(list) && list.length ? list[0] : null;
    const code = first && first.code ? String(first.code) : '';
    const known = {
      form_identifier_not_found: 'No account found for that email or Student ID. If you are new, create an account first.',
      form_password_incorrect: 'That password is not correct. Please try again.',
      form_password_pwned: 'That password has appeared in a data breach. Please use a different password.',
      form_password_length_is_too_short: 'Please use at least 15 characters for your password.',
      form_password_character_type_required: 'Please use a stronger password with letters and numbers.',
      form_username_invalid_character: 'Your Student ID can only use letters and numbers.',
      form_username_invalid_length: 'Your Student ID must be between 4 and 64 characters.',
      form_username_not_unique: 'This Student ID is already registered.',
      form_identifier_exists: 'An account already exists for this email or Student ID.',
      form_param_format_invalid: 'Please check the email address or Student ID and try again.',
      form_code_incorrect: 'That code is not correct. Please check the email and try again.',
      verification_expired: 'That code has expired. Please request a new one.',
      verification_failed: 'That code is not correct. Please check the email and try again.'
    };
    if (code && known[code]) {
      return known[code];
    }
    if (first && (first.longMessage || first.message)) {
      return first.longMessage || first.message;
    }
    return (error && error.message) || fallback;
  }

  function splitName(fullName) {
    const parts = fullName.trim().split(/\s+/);
    const firstName = parts.shift() || '';
    const lastName = parts.join(' ');
    return { firstName, lastName };
  }

  function cleanStudentId(raw) {
    // Clerk usernames cannot contain spaces, so "CS 2405006" becomes "CS2405006".
    return raw.trim().replace(/\s+/g, '');
  }

  async function activateSession(clerk, sessionId, next) {
    await clerk.setActive({ session: sessionId });
    const result = await syncSession(clerk);
    if (!result) {
      return errorMessage || 'We could not sign you in. Please try again.';
    }
    window.location.replace(nextUrl(next));
    return '';
  }

  function showResetForm() {
    if (authForms.length === 0) {
      return;
    }
    authForms.forEach((item) => {
      if (item.dataset.clerkForm !== 'reset-request') {
        if (!item.hidden && item.dataset.clerkForm !== 'verify' && item.dataset.clerkForm !== 'reset-confirm') {
          resetReturnKind = item.dataset.clerkForm || 'signin';
        }
        item.hidden = true;
      }
      setFormError(item, '');
    });
    const requestForm = authForms.find((item) => item.dataset.clerkForm === 'reset-request');
    if (requestForm) {
      requestForm.hidden = false;
      const input = requestForm.querySelector('[name="identifier"]');
      if (input) {
        input.focus();
      }
    }
  }

  function showReturnForm() {
    authForms.forEach((item) => {
      const kind = item.dataset.clerkForm;
      item.hidden = kind !== resetReturnKind;
      setFormError(item, '');
    });
  }

  function showVerifyForm(activeForm, email, flow) {
    const verifyForm = authForms.find((form) => form.dataset.clerkForm === 'verify');
    if (!verifyForm) {
      return;
    }
    verifyFlow = flow;
    const emailSlot = verifyForm.querySelector('[data-clerk-verify-email]');
    if (emailSlot) {
      emailSlot.textContent = email;
    }
    activeForm.hidden = true;
    verifyForm.hidden = false;
    const codeInput = verifyForm.querySelector('[name="code"]');
    if (codeInput) {
      codeInput.value = '';
      codeInput.focus();
    }
  }

  function wireAuthForms() {
    authForms.forEach((form) => {
      const kind = form.dataset.clerkForm;
      const next = form.dataset.clerkNext || 'browse.php';

      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        setFormError(form, '');

        const button = form.querySelector('[data-clerk-submit]');
        if (button) {
          button.disabled = true;
        }

        try {
          const ready = await readyClerk();
          const clerk = ready.clerk;
          if (!clerk) {
            setFormError(form, ready.error);
            return;
          }

          if (kind === 'signin') {
            const rawIdentifier = form.querySelector('[name="identifier"]').value.trim();
            const password = form.querySelector('[name="password"]').value;
            if (rawIdentifier === '' || password === '') {
              setFormError(form, 'Please enter your email or Student ID and your password.');
              return;
            }
            const identifier = rawIdentifier.indexOf('@') !== -1 ? rawIdentifier : cleanStudentId(rawIdentifier);
            const attempt = await clerk.client.signIn.create({ identifier: identifier, password: password });
            if (attempt.status === 'complete' && attempt.createdSessionId) {
              const failure = await activateSession(clerk, attempt.createdSessionId, next);
              if (failure) {
                setFormError(form, failure);
              }
              return;
            }
            if (attempt.status === 'needs_client_trust') {
              await attempt.prepareSecondFactor({ strategy: 'email_code' });
              const shown = identifier.indexOf('@') !== -1 ? identifier : 'the email linked to your Student ID';
              showVerifyForm(form, shown, 'signin');
              return;
            }
            setFormError(form, 'Sign-in needs another step that is not supported here. Please contact a campus admin.');
            return;
          }

          if (kind === 'signup') {
            const fullName = form.querySelector('[name="name"]').value.trim();
            const email = form.querySelector('[name="email"]').value.trim();
            const studentId = cleanStudentId(form.querySelector('[name="student_id"]').value);
            const password = form.querySelector('[name="password"]').value;

            if (fullName.length < 3) {
              setFormError(form, 'Please enter your full name.');
              return;
            }
            if (email === '' || email.indexOf('@') === -1) {
              setFormError(form, 'Please enter a valid email address.');
              return;
            }
            if (studentId.length < 4) {
              setFormError(form, 'Please enter your Student ID, for example CS 2405006.');
              return;
            }
            if (password.length < 15) {
              setFormError(form, 'Please use at least 15 characters for your password.');
              return;
            }

            const name = splitName(fullName);
            const signUp = await clerk.client.signUp.create({
              firstName: name.firstName,
              lastName: name.lastName,
              emailAddress: email,
              username: studentId,
              password: password
            });

            if (signUp.status === 'complete' && signUp.createdSessionId) {
              const failure = await activateSession(clerk, signUp.createdSessionId, next);
              if (failure) {
                setFormError(form, failure);
              }
              return;
            }

            await signUp.prepareEmailAddressVerification({ strategy: 'email_code' });
            showVerifyForm(form, email, 'signup');
            return;
          }

          if (kind === 'reset-request') {
            const rawReset = form.querySelector('[name="identifier"]').value.trim();
            if (rawReset === '') {
              setFormError(form, 'Please enter your email or Student ID.');
              return;
            }
            const resetIdentifier = rawReset.indexOf('@') !== -1 ? rawReset : cleanStudentId(rawReset);
            await clerk.client.signIn.create({
              strategy: 'reset_password_email_code',
              identifier: resetIdentifier
            });
            const confirmForm = authForms.find((item) => item.dataset.clerkForm === 'reset-confirm');
            const shown = resetIdentifier.indexOf('@') !== -1 ? resetIdentifier : 'the email linked to ' + resetIdentifier;
            if (confirmForm) {
              const slot = confirmForm.querySelector('[data-clerk-reset-email]');
              if (slot) {
                slot.textContent = shown;
              }
              form.hidden = true;
              confirmForm.hidden = false;
              setFormError(confirmForm, '');
              const codeInput = confirmForm.querySelector('[name="code"]');
              if (codeInput) {
                codeInput.value = '';
                codeInput.focus();
              }
            }
            return;
          }

          if (kind === 'reset-confirm') {
            const resetCode = form.querySelector('[name="code"]').value.trim();
            const newPassword = form.querySelector('[name="password"]').value;
            if (resetCode === '') {
              setFormError(form, 'Please enter the reset code from your email.');
              return;
            }
            if (newPassword.length < 15) {
              setFormError(form, 'Please use at least 15 characters for your new password.');
              return;
            }
            const resetAttempt = clerk.client.signIn;
            if (!resetAttempt || resetAttempt.status === null) {
              setFormError(form, 'Your reset session expired. Please send a new code.');
              return;
            }
            let resetResult = await resetAttempt.attemptFirstFactor({ strategy: 'reset_password_email_code', code: resetCode });
            if (resetResult.status === 'needs_new_password') {
              resetResult = await resetResult.resetPassword({ password: newPassword });
            }
            if (resetResult.status === 'complete' && resetResult.createdSessionId) {
              const failure = await activateSession(clerk, resetResult.createdSessionId, next);
              if (failure) {
                setFormError(form, failure);
              }
              return;
            }
            setFormError(form, 'Your password was not changed yet. Please check the code and try again.');
            return;
          }

          if (kind === 'verify') {
            const code = form.querySelector('[name="code"]').value.trim();
            if (code === '') {
              setFormError(form, 'Please enter the verification code from your email.');
              return;
            }
            if (verifyFlow === 'signin') {
              const signIn = clerk.client.signIn;
              if (!signIn || signIn.status === null) {
                setFormError(form, 'Your sign-in session expired. Please log in again.');
                return;
              }
              const result = await signIn.attemptSecondFactor({ strategy: 'email_code', code: code });
              if (result.status === 'complete' && result.createdSessionId) {
                const failure = await activateSession(clerk, result.createdSessionId, next);
                if (failure) {
                  setFormError(form, failure);
                }
                return;
              }
              setFormError(form, 'Verification is not complete yet. Please check the code and try again.');
              return;
            }
            const signUp = clerk.client.signUp;
            if (!signUp || signUp.status === null) {
              setFormError(form, 'Your sign-up session expired. Please create your account again.');
              return;
            }
            const result = await signUp.attemptEmailAddressVerification({ code: code });
            if (result.status === 'complete' && result.createdSessionId) {
              const failure = await activateSession(clerk, result.createdSessionId, next);
              if (failure) {
                setFormError(form, failure);
              }
              return;
            }
            setFormError(form, 'Verification is not complete yet. Please check the code and try again.');
          }
        } catch (error) {
          setFormError(form, clerkErrorText(error, 'Something went wrong. Please try again.'));
        } finally {
          if (button) {
            button.disabled = false;
          }
        }
      });
    });
  }

  document.addEventListener('click', (event) => {
    const element = event.target instanceof Element ? event.target : null;
    if (element && element.closest('[data-clerk-forgot]')) {
      event.preventDefault();
      showResetForm();
      return;
    }
    if (element && element.closest('[data-clerk-back-login]')) {
      event.preventDefault();
      showReturnForm();
    }
  });

  document.addEventListener('click', async (event) => {
    const target = event.target instanceof Element ? event.target.closest('[data-clerk-logout]') : null;
    if (!target) {
      return;
    }

    event.preventDefault();
    target.setAttribute('aria-disabled', 'true');

    try {
      const clerk = await waitForClerk(4000);
      if (clerk) {
        await ensureLoaded(clerk);
        await clerk.signOut();
      }
    } catch (error) {
      // The local logout still runs below.
    }

    window.location.href = 'logout.php?local=1';
  });

  // Attach the form handlers first, so a slow or failed Clerk script still
  // gives the student an error message instead of a silent page reload.
  if (authForms.length > 0) {
    wireAuthForms();
  }

  (async function init() {
    const ready = await readyClerk();
    const clerk = ready.clerk;
    if (!clerk) {
      console.error('Clerk load failed:', ready.error);
      showMountError(ready.error);
      showErrorOnForms(ready.error);
      return;
    }

    if (clerk.user) {
      if (profileMount) {
        mountProfile(clerk);
        watchProfileUpdates(clerk);
      }

      const result = await syncSession(clerk);
      if (!result) {
        if (profileMount) {
          showMountError(errorMessage || 'We could not sign you in. Please try again.');
        }
        return;
      }

      if (authForms.length > 0) {
        window.location.replace(nextUrl(authForms[0].dataset.clerkNext || 'browse.php'));
        return;
      }

      if (profileMount) {
        updateSummary(result.user);
      }

      if (context === 'guest' || result.changed || result.created) {
        reloadOnce();
      }
      return;
    }

    if (authForms.length > 0) {
      const params = new URLSearchParams(window.location.search);
      if (params.get('reset') === '1') {
        showResetForm();
      }
      return;
    }

    if (context === 'student' || context === 'local-student') {
      clearStaleLocalSession();
    }
  })();
})();
