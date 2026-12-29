/* ==========================================================================
   Lost & Found Hub — static HTML edition
   Client-side demo data store. No PHP, no server. Everything is saved in
   the browser with localStorage so the site works from any static host.
   ========================================================================== */

window.LFH = (() => {
  'use strict';

  const STORE_KEY = 'lfh_static_v2';
  const SESSION_KEY = 'lfh_static_session';
  const POPUP_KEY = 'lfh_static_popup_seen';

  const CATEGORIES = [
    { name: 'Electronics',        hint: 'Phones, earbuds, chargers',       icon: 'electronics', tone: 'blue',   svg: '<rect x="7" y="4" width="18" height="24" rx="4"/><path d="M12 8h8M14 24h4"/>' },
    { name: 'ID Cards',           hint: 'Student and access cards',        icon: 'id-cards',    tone: 'lilac',  svg: '<rect x="4" y="7" width="24" height="18" rx="4"/><circle cx="11" cy="15" r="3"/><path d="M8 21c1.8-3 4.7-3 6.5 0M18 14h6m-6 4h6"/>' },
    { name: 'Bags & Accessories', hint: 'Backpacks, hoodies, umbrellas',   icon: 'bags',        tone: 'peach',  svg: '<rect x="5" y="11" width="22" height="17" rx="5"/><path d="M11 12V9a5 5 0 0 1 10 0v3M5 18h22M13 18v3h6v-3"/>' },
    { name: 'Books & Notes',      hint: 'Textbooks, handouts, notebooks',  icon: 'books',       tone: 'mint',   svg: '<path d="M5 7h9a4 4 0 0 1 4 4v15a4 4 0 0 0-4-4H5V7Zm22 0h-9v19a4 4 0 0 1 4-4h5V7Z"/><path d="M8 11h5m-5 4h5m6-4h5m-5 4h5"/>' },
    { name: 'Wallets',            hint: 'Wallets, purses, card holders',   icon: 'wallets',     tone: 'yellow', svg: '<rect x="4" y="8" width="24" height="18" rx="5"/><path d="M5 12h18a4 4 0 0 1 4 4v1H19a3 3 0 0 1 0-6h8M21 16h.1"/>' },
    { name: 'Keys',               hint: 'Key rings, bike keys, tags',      icon: 'keys',        tone: 'sky',    svg: '<circle cx="11" cy="12" r="6"/><circle cx="11" cy="12" r="2"/><path d="m15 16 11 11m-4-4 3-3m-7-1 3-3"/>' },
    { name: 'Other Items',        hint: 'Bottles, stationery, everything', icon: 'other',       tone: 'gray',   svg: '<path d="M6 11l10-5 10 5v11l-10 5-10-5V11Z"/><path d="M6 11l10 5 10-5M16 16v11"/>' },
  ];

  /* ---------- Date helpers ---------- */
  function isoDaysAgo(days) {
    const d = new Date();
    d.setHours(10, 30, 0, 0);
    d.setDate(d.getDate() - days);
    return d.toISOString();
  }
  function dateDaysAgo(days) {
    const d = new Date();
    d.setDate(d.getDate() - days);
    return d.toISOString().slice(0, 10);
  }

  /* ---------- Seed data ---------- */
  function buildSeed() {
    const users = [
      { id: 1, name: 'Arifin Rupom', email: 'arifin@niter.edu.bd', studentId: 'CS 2405006', password: 'student123', role: 'member' },
      { id: 2, name: 'Campus Admin', email: 'admin@niter.edu.bd', studentId: '', password: 'admin123', role: 'admin' },
      { id: 3, name: 'Campus Community', email: 'community@niter.edu.bd', studentId: 'DEMO-0001', password: 'community', role: 'member' },
    ];

    const rawItems = [
      { title: 'Black Wireless Earbuds', type: 'lost', category: 'Electronics', location: 'Near the library', description: 'Left a black charging case with two earbuds on the second-floor reading table. The case has a small scratch near the hinge.', days: 2, image: '' },
      { title: 'Student ID Card', type: 'found', category: 'ID Cards', location: 'Main academic building', description: 'Handed in at the security desk of the main academic building. The name on the card is partially worn, so please describe it to claim.', days: 3, image: 'assets/uploads/id_card.jpg' },
      { title: 'Blue Backpack', type: 'lost', category: 'Bags & Accessories', location: 'Near the cafeteria', description: 'Navy blue backpack with a front zip pocket and a small pin. Most likely left after lunch on the cafeteria terrace.', days: 4, image: 'assets/uploads/backpack.jpg' },
      { title: 'Scientific Calculator', type: 'found', category: 'Electronics', location: 'Engineering block', description: 'Casio-style scientific calculator found on a lab bench in the engineering block. It works fine.', days: 5, image: '' },
      { title: 'Stainless Steel Water Bottle', type: 'lost', category: 'Other Items', location: 'Near the sports ground', description: 'Plain silver bottle, 750 ml, with a black lid. Left on the bench beside the sports ground.', days: 6, image: '' },
      { title: 'Notes and Lecture Handouts', type: 'found', category: 'Books & Notes', location: 'Arts building lobby', description: 'A bundle of printed handouts tied with a red string, left on a bench in the arts building lobby.', days: 7, image: 'assets/uploads/notebook.jpg' },
      { title: 'Brown Leather Wallet', type: 'found', category: 'Wallets', location: 'Central library entrance', description: 'A brown wallet with two cards and a few folded notes was handed in at the library entrance desk.', days: 8, image: 'assets/uploads/black_wallet.jpg' },
      { title: 'Bike Key with Blue Tag', type: 'lost', category: 'Keys', location: 'Behind the CSE department', description: 'Single bike key on a blue plastic tag, lost somewhere behind the CSE department building.', days: 9, image: 'assets/uploads/keys.jpg' },
      { title: 'Grey Hoodie', type: 'found', category: 'Bags & Accessories', location: 'Behind the student centre', description: 'Grey hoodie with a small embroidered logo on the chest, found behind the student centre seating.', days: 10, image: '', state: 'reunited' },
      { title: 'Power Bank', type: 'lost', category: 'Electronics', location: 'Exam hall B', description: 'Small black 10,000 mAh power bank with a short cable wrapped around it.', days: 11, image: '' },
      { title: 'Calculus Textbook', type: 'found', category: 'Books & Notes', location: 'Reading room, level 2', description: 'A calculus textbook with a name written inside the front cover was left on a reading room desk.', days: 12, image: 'assets/uploads/notebook.jpg' },
      { title: 'White Earbuds Case', type: 'lost', category: 'Electronics', location: 'Bus stop, gate 2', description: 'White earbud charging case with a small sticker on the lid, left at the bus stop near gate 2.', days: 13, image: '' },
    ];

    const items = rawItems.map((it, i) => ({
      id: i + 1,
      type: it.type,
      title: it.title,
      category: it.category,
      location: it.location,
      happenedOn: dateDaysAgo(it.days),
      createdAt: isoDaysAgo(it.days),
      description: it.description,
      image: it.image,
      ownerId: 3,
      state: it.state || 'open',
    }));

    const claims = [
      { id: 1, itemId: 7, userId: 1, proof: 'It has my library card in the left slot and a small photo of my motorcycle folded behind it. My initials are written inside the fold.', status: 'Pending', remark: '', createdAt: isoDaysAgo(1) },
      { id: 2, itemId: 2, userId: 1, proof: 'My Student ID card. The name is worn out because of my bag, and the photo in the corner is mine.', status: 'Approved', remark: 'Verified at the security desk. Please collect it there.', createdAt: isoDaysAgo(2) },
    ];

    return { users, items, claims, nextItemId: 13, nextUserId: 4, nextClaimId: 3 };
  }

  /* ---------- Storage ---------- */
  let state = null;

  function load() {
    if (state) return state;
    try {
      const raw = localStorage.getItem(STORE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && Array.isArray(parsed.items) && Array.isArray(parsed.users) && Array.isArray(parsed.claims)) {
          state = parsed;
          return state;
        }
      }
    } catch (e) { /* ignore corrupt data */ }
    state = buildSeed();
    save();
    return state;
  }

  function save() {
    try { localStorage.setItem(STORE_KEY, JSON.stringify(state)); } catch (e) { /* storage full */ }
  }

  function reset() {
    state = buildSeed();
    save();
    try { localStorage.removeItem(SESSION_KEY); } catch (e) {}
    return state;
  }

  /* ---------- Small helpers ---------- */
  function esc(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function timeAgo(iso) {
    const then = new Date(iso).getTime();
    if (!Number.isFinite(then)) return 'recently';
    const diff = Math.max(0, Date.now() - then);
    const mins = Math.floor(diff / 60000);
    if (mins < 1) return 'just now';
    if (mins < 60) return mins + ' min ago';
    const hours = Math.floor(mins / 60);
    if (hours < 24) return hours + (hours === 1 ? ' hour ago' : ' hours ago');
    const days = Math.floor(hours / 24);
    if (days === 1) return 'yesterday';
    if (days < 30) return days + ' days ago';
    const months = Math.floor(days / 30);
    return months + (months === 1 ? ' month ago' : ' months ago');
  }

  function formatDate(ymd) {
    if (!ymd) return '—';
    const d = new Date(ymd + 'T00:00:00');
    if (Number.isNaN(d.getTime())) return ymd;
    return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
  }

  /* ---------- Users & session ---------- */
  function currentUser() {
    try {
      const id = Number(localStorage.getItem(SESSION_KEY) || 0);
      if (!id) return null;
      return load().users.find((u) => u.id === id) || null;
    } catch (e) { return null; }
  }

  function login(email, password) {
    const s = load();
    const user = s.users.find((u) => u.email.toLowerCase() === String(email).trim().toLowerCase());
    if (!user) return { ok: false, error: 'No account found with this email.' };
    if (user.password !== password) return { ok: false, error: 'Wrong password. Please try again.' };
    localStorage.setItem(SESSION_KEY, String(user.id));
    return { ok: true, user };
  }

  function signup(data) {
    const s = load();
    const email = String(data.email || '').trim().toLowerCase();
    const name = String(data.name || '').trim();
    const studentId = String(data.studentId || '').trim().replace(/\s+/g, '');
    if (name.length < 2) return { ok: false, field: 'name', error: 'Please enter your full name.' };
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return { ok: false, field: 'email', error: 'Please enter a valid email address.' };
    if (s.users.some((u) => u.email.toLowerCase() === email)) return { ok: false, field: 'email', error: 'An account with this email already exists.' };
    if (!/^[A-Za-z0-9-]{4,}$/.test(studentId)) return { ok: false, field: 'studentId', error: 'Student ID must have at least 4 letters or numbers.' };
    if (s.users.some((u) => u.studentId && u.studentId.toLowerCase() === studentId.toLowerCase())) return { ok: false, field: 'studentId', error: 'This Student ID is already registered.' };
    if (String(data.password || '').length < 6) return { ok: false, field: 'password', error: 'Password must be at least 6 characters.' };
    const user = { id: s.nextUserId++, name, email, studentId, password: data.password, role: 'member' };
    s.users.push(user);
    save();
    localStorage.setItem(SESSION_KEY, String(user.id));
    return { ok: true, user };
  }

  function logout() {
    try { localStorage.removeItem(SESSION_KEY); } catch (e) {}
  }

  function updateProfile(userId, data) {
    const s = load();
    const user = s.users.find((u) => u.id === userId);
    if (!user) return { ok: false, error: 'Account not found.' };
    const name = String(data.name || '').trim();
    const studentId = String(data.studentId || '').trim().replace(/\s+/g, '');
    if (name.length < 2) return { ok: false, field: 'name', error: 'Please enter your full name.' };
    if (studentId && !/^[A-Za-z0-9-]{4,}$/.test(studentId)) return { ok: false, field: 'studentId', error: 'Student ID must have at least 4 letters or numbers.' };
    if (studentId && s.users.some((u) => u.id !== userId && u.studentId && u.studentId.toLowerCase() === studentId.toLowerCase())) {
      return { ok: false, field: 'studentId', error: 'This Student ID is already used by another account.' };
    }
    user.name = name;
    user.studentId = studentId;
    save();
    return { ok: true, user };
  }

  function changePassword(userId, current, next) {
    const s = load();
    const user = s.users.find((u) => u.id === userId);
    if (!user) return { ok: false, error: 'Account not found.' };
    if (user.password !== current) return { ok: false, field: 'current', error: 'Current password is wrong.' };
    if (String(next || '').length < 6) return { ok: false, field: 'next', error: 'New password must be at least 6 characters.' };
    user.password = next;
    save();
    return { ok: true };
  }

  function userById(id) {
    return load().users.find((u) => u.id === Number(id)) || null;
  }

  /* ---------- Items ---------- */
  function getItems() {
    return load().items.slice().sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
  }

  function getItem(id) {
    return load().items.find((i) => i.id === Number(id)) || null;
  }

  function listItems(filters) {
    const f = filters || {};
    const q = String(f.search || '').trim().toLowerCase();
    return getItems().filter((item) => {
      if (f.category && item.category !== f.category) return false;
      if (f.status && item.type !== f.status) return false;
      if (f.state && item.state !== f.state) return false;
      if (q) {
        const hay = (item.title + ' ' + item.description + ' ' + item.location + ' ' + item.category).toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });
  }

  function createItem(data, ownerId) {
    const s = load();
    const item = {
      id: s.nextItemId++,
      type: data.type === 'found' ? 'found' : 'lost',
      title: String(data.title || '').trim(),
      category: String(data.category || '').trim(),
      location: String(data.location || '').trim(),
      happenedOn: data.happenedOn || new Date().toISOString().slice(0, 10),
      createdAt: new Date().toISOString(),
      description: String(data.description || '').trim(),
      image: data.image || '',
      ownerId: Number(ownerId),
      state: 'open',
    };
    s.items.push(item);
    save();
    return item;
  }

  function updateItemState(id, nextState) {
    const item = getItem(id);
    if (!item) return false;
    item.state = nextState === 'reunited' ? 'reunited' : 'open';
    save();
    return true;
  }

  function deleteItem(id) {
    const s = load();
    s.items = s.items.filter((i) => i.id !== Number(id));
    s.claims = s.claims.filter((c) => c.itemId !== Number(id));
    save();
  }

  /* ---------- Claims ---------- */
  function getClaims() {
    return load().claims.slice().sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
  }
  function claimsForItem(itemId) {
    return getClaims().filter((c) => c.itemId === Number(itemId));
  }
  function claimsByUser(userId) {
    return getClaims().filter((c) => c.userId === Number(userId));
  }
  function userClaimForItem(itemId, userId) {
    return getClaims().find((c) => c.itemId === Number(itemId) && c.userId === Number(userId)) || null;
  }
  function createClaim(itemId, userId, proof) {
    const s = load();
    const item = getItem(itemId);
    if (!item || item.type !== 'found') return { ok: false, error: 'Claims are only accepted on found item listings.' };
    if (item.state !== 'open') return { ok: false, error: 'This item has already been reunited.' };
    if (userClaimForItem(itemId, userId)) return { ok: false, error: 'You have already submitted a claim for this item.' };
    if (String(proof || '').trim().length < 15) return { ok: false, error: 'Please describe the item in a little more detail (at least 15 characters).' };
    s.claims.push({ id: s.nextClaimId++, itemId: Number(itemId), userId: Number(userId), proof: String(proof).trim(), status: 'Pending', remark: '', createdAt: new Date().toISOString() });
    save();
    return { ok: true };
  }
  function setClaimStatus(claimId, status, remark) {
    const claim = load().claims.find((c) => c.id === Number(claimId));
    if (!claim) return false;
    claim.status = status;
    claim.remark = String(remark || '').trim();
    if (status === 'Approved') {
      const item = getItem(claim.itemId);
      if (item) item.state = 'reunited';
    }
    save();
    return true;
  }

  /* ---------- Stats ---------- */
  function getStats() {
    const s = load();
    const items = s.items;
    return {
      lost: items.filter((i) => i.type === 'lost').length,
      found: items.filter((i) => i.type === 'found').length,
      reunited: items.filter((i) => i.state === 'reunited').length,
      members: s.users.filter((u) => u.role === 'member').length,
      total: items.length,
      pendingClaims: s.claims.filter((c) => c.status === 'Pending').length,
    };
  }

  return {
    CATEGORIES, load, save, reset, esc, timeAgo, formatDate,
    currentUser, login, signup, logout, updateProfile, changePassword, userById,
    getItems, getItem, listItems, createItem, updateItemState, deleteItem,
    getClaims, claimsForItem, claimsByUser, userClaimForItem, createClaim, setClaimStatus,
    getStats, STORE_KEY, SESSION_KEY, POPUP_KEY,
  };
})();
