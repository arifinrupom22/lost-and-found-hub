(() => {
  'use strict';

  const publishableKeyMeta = document.querySelector('meta[name="clerk-publishable-key"]');
  const contextMeta = document.querySelector('meta[name="clerk-context"]');
  const authMount = document.getElementById('clerk-auth-mount');
  const profileMount = document.getElementById('clerk-profile');

  if (!publishableKeyMeta) {
    return;
  }

  const context = contextMeta ? contextMeta.content : 'guest';

  // A local admin is logged in; do not touch the local admin session.
  if (context === 'admin') {
    return;
  }

  // "Username" in Clerk is the student's Student ID for the Hub.
  const localization = {
    formFieldLabel__username: 'Student ID',
    formFieldInputPlaceholder__username: 'e.g. CS2405006',
    formFieldLabel__emailAddress_username: 'Email address or Student ID',
    formFieldInputPlaceholder__emailAddress_username: 'Enter email or Student ID',
    signIn: {
      start: {
        actionLink__use_username: 'Use Student ID',
        actionLink__use_email_username: 'Use email or Student ID'
      }
    },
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
    unstable__errors: {
      form_username_invalid_length: 'Your Student ID must be between {{min_length}} and {{max_length}} characters long.',
      form_username_invalid_character: 'Your Student ID contains characters that are not allowed.',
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
      colorInputBackground: '#ffffff',
      colorInputText: '#0f1b2d',
      colorNeutral: '#0f1b2d',
      colorDanger: '#b42318',
      borderRadius: '12px',
      fontFamily: "'DM Sans', system-ui, sans-serif"
    },
    elements: {
      rootBox: { width: '100%' },
      cardBox: { width: '100%', maxWidth: '100%', border: 0, borderWidth: 0, boxShadow: 'none', borderRadius: 0, background: 'transparent', overflow: 'visible', padding: 0 },
      card: { background: 'transparent', boxShadow: 'none', border: 0, width: '100%', maxWidth: '100%', padding: 0 },
      footer: { background: 'transparent' },
      footerItem: { display: 'none' },
      socialButtonsRoot: { display: 'none' },
      dividerRow: { display: 'none' },
      headerTitle: { color: '#0f1b2d', fontFamily: 'Manrope, sans-serif' },
      headerSubtitle: { color: '#4b5f78' },
      formFieldLabel: { color: '#24364d' },
      formFieldInput: { background: '#ffffff', borderColor: 'rgba(15, 42, 67, 0.22)', color: '#0f1b2d' },
      formButtonPrimary: { background: 'linear-gradient(135deg, #19b8b0, #2f7fe8)', color: '#04121f', fontWeight: 700 },
      socialButtonsBlockButton: { background: '#ffffff', borderColor: 'rgba(15, 42, 67, 0.18)', color: '#0f1b2d' },
      dividerText: { color: '#5b6f88' },
      footer: { background: 'transparent' },
      footerActionText: { color: '#4b5f78' },
      footerActionLink: { color: '#0e7c86' },
      navbar: { background: '#ffffff' },
      pageScrollBox: { background: 'transparent' },
      profilePage: { background: 'transparent' },
      modalContent: { background: '#ffffff' },
      modalBackdrop: { background: 'rgba(3, 8, 18, 0.72)' }
    }
  };

  let errorMessage = '';
  let syncPromise = null;
  let mountedAuth = false;
  let mountedProfile = false;
  let profileWatchStarted = false;
  let authWatchStarted = false;
  let clerkLoaded = false;

  async function ensureLoaded(clerk) {
    if (clerkLoaded) {
      return;
    }
    if (!window.__internal_ClerkUICtor) {
      throw new Error('Clerk UI bundle is not loaded.');
    }
    await clerk.load({
      ui: { ClerkUI: window.__internal_ClerkUICtor },
      localization: localization,
      appearance: appearance
    });
    clerkLoaded = true;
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

  function pageUrl(page, rawNext) {
    const next = rawNext && rawNext !== 'browse.php' ? '?next=' + encodeURIComponent(rawNext) : '';
    return new URL(page + next, window.location.href).href;
  }

  function showMountError(message) {
    const mount = authMount || profileMount;
    if (!mount) {
      return;
    }
    mount.innerHTML = '';
    const paragraph = document.createElement('p');
    paragraph.className = 'clerk-error';
    paragraph.setAttribute('role', 'alert');
    paragraph.textContent = message;
    mount.appendChild(paragraph);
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

  function watchAuthCompletion(clerk) {
    if (authWatchStarted || !authMount) {
      return;
    }
    authWatchStarted = true;

    clerk.addListener(async ({ user }) => {
      if (!user) {
        return;
      }
      const result = await syncSession(clerk);
      if (result) {
        window.location.replace(nextUrl(authMount.dataset.clerkNext || 'browse.php'));
      }
    });
  }

  function mountAuth(clerk) {
    if (!authMount || mountedAuth) {
      return;
    }

    const view = authMount.dataset.clerkView === 'signup' ? 'signup' : 'signin';
    const next = authMount.dataset.clerkNext || 'browse.php';
    const redirect = nextUrl(next);

    authMount.innerHTML = '';

    try {
      if (view === 'signup') {
        clerk.mountSignUp(authMount, {
          signInUrl: pageUrl('login.php', next),
          forceRedirectUrl: redirect,
          fallbackRedirectUrl: redirect,
          appearance: appearance
        });
      } else {
        clerk.mountSignIn(authMount, {
          signUpUrl: pageUrl('signup.php', next),
          signUpForceRedirectUrl: redirect,
          signUpFallbackRedirectUrl: redirect,
          forceRedirectUrl: redirect,
          fallbackRedirectUrl: redirect,
          appearance: appearance
        });
      }
      mountedAuth = true;
    } catch (error) {
      console.error('Clerk sign-in mount failed:', error);
      showMountError('Sign-in could not start. Refresh the page and try again.');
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
    } catch (error) {
      showMountError('Your profile settings could not be loaded. Refresh the page and try again.');
    }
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

  (async function init() {
    const clerk = await waitForClerk();
    if (!clerk) {
      showMountError('Secure sign-in is unavailable right now. Refresh the page to try again.');
      return;
    }

    try {
      await ensureLoaded(clerk);
    } catch (error) {
      console.error('Clerk load failed:', error);
      showMountError('Secure sign-in could not load. Refresh the page to try again.');
      return;
    }

    if (clerk.user) {
      if (profileMount) {
        mountProfile(clerk);
        watchProfileUpdates(clerk);
      }

      const result = await syncSession(clerk);
      if (!result) {
        if (authMount) {
          showMountError(errorMessage || 'We could not sign you in. Please try again.');
        } else if (profileMount) {
          showMountError(errorMessage || 'We could not load your profile.');
        }
        return;
      }

      if (authMount) {
        window.location.replace(nextUrl(authMount.dataset.clerkNext || 'browse.php'));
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

    if (authMount) {
      watchAuthCompletion(clerk);
      mountAuth(clerk);
      return;
    }

    if (context === 'student' || context === 'local-student') {
      clearStaleLocalSession();
    }
  })();
})();
