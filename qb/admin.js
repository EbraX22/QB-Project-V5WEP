const loginBox = document.getElementById('loginBox');
const adminBox = document.getElementById('adminBox');
const spec = document.getElementById('spec');
const year = document.getElementById('year');
const subject = document.getElementById('subject');
const form = document.getElementById('uploadForm');
const logBox = document.getElementById('log');
const goBtn = document.getElementById('goBtn');

let CSRF = '';
let subjects = [];

// ---------- Session / login ----------
async function checkStatus() {
  const res = await fetch('api_admin.php?action=status');
  const s = await res.json();
  CSRF = s.csrf;
  if (s.loggedIn) { showAdmin(); } else { loginBox.hidden = false; adminBox.hidden = true; }
}

async function showAdmin() {
  loginBox.hidden = true;
  adminBox.hidden = false;

  const res = await fetch('api_catalog.php');
  const data = await res.json();
  subjects = data.subjects;
  spec.innerHTML = '<option value="">-- Select --</option>';
  data.specializations.forEach(s => spec.add(new Option(s.name, s.id)));
}

async function adminPost(action, body) {
  const res = await fetch('api_admin.php?action=' + action, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ ...body, csrf: CSRF }),
  });
  return { ok: res.ok, data: await res.json() };
}

document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const err = document.getElementById('loginError');
  err.hidden = true;
  const r = await adminPost('login', { password: document.getElementById('password').value });
  if (r.ok) {
    CSRF = r.data.csrf;
    document.getElementById('password').value = '';
    showAdmin();
  } else {
    err.hidden = false;
    err.textContent = r.data.error || 'Login failed';
  }
});

document.getElementById('logoutLink').addEventListener('click', async () => {
  await adminPost('logout', {});
  location.reload();
});

// ---------- Subject dropdown (locked until specialization + year are chosen) ----------
function updateSubjects() {
  subject.innerHTML = '';
  if (!spec.value || !year.value) {
    subject.disabled = true;
    subject.add(new Option('-- Select specialization and year first --', ''));
    return;
  }
  const list = subjects.filter(s =>
    String(s.specialization_id) === spec.value && String(s.academic_year) === year.value);
  if (list.length === 0) {
    subject.disabled = true;
    subject.add(new Option('-- No subjects available --', ''));
    return;
  }
  subject.disabled = false;
  subject.add(new Option('-- Select --', ''));
  list.forEach(s => subject.add(new Option(s.name, s.id)));
}
spec.addEventListener('change', updateSubjects);
year.addEventListener('change', updateSubjects);

// ---------- Upload ----------
function addRow(text, cls) {
  const div = document.createElement('div');
  div.className = 'row ' + (cls || '');
  div.textContent = text;           // textContent => no XSS
  logBox.appendChild(div);
  return div;
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const files = document.getElementById('images').files;
  if (!files.length) return;

  goBtn.disabled = true;
  logBox.innerHTML = '';

  // Send images one by one (each request = one AI call)
  for (const file of files) {
    const row = addRow(`${file.name}: processing...`);

    const fd = new FormData();
    fd.append('csrf', CSRF);
    fd.append('subject', subject.value);
    fd.append('year', year.value);
    fd.append('image', file);

    try {
      const res = await fetch('api_extract.php', { method: 'POST', body: fd });
      const r = await res.json();

      if (r.error) {
        row.textContent = `${file.name}: ❌ ${r.error}`;
        row.classList.add('bad');
        if (res.status === 401) { setTimeout(() => location.reload(), 1500); break; }
        continue;
      }

      let msg = `${file.name}: found ${r.found} | saved ${r.saved}`;
      if (r.pending)    msg += ` | pending ${r.pending} (no correct answer in image)`;
      if (r.duplicates) msg += ` | duplicates ${r.duplicates}`;
      if (r.invalid)    msg += ` | invalid ${r.invalid}`;
      if (r.truncated)  msg += ' | ⚠️ image has too many questions, split it into smaller images';
      row.textContent = msg;
      row.classList.add(r.saved || r.pending ? 'ok' : 'bad');
    } catch (err) {
      row.textContent = `${file.name}: ❌ network error`;
      row.classList.add('bad');
    }
  }

  goBtn.disabled = false;
});

checkStatus();
