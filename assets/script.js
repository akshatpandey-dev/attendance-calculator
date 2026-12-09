/* Attendance Calculator — frontend logic */

const $ = id => document.getElementById(id);

/* ---------- Sound (Web Audio API, no files) ---------- */
let audioCtx = null;
function getAudioContext() {
  if (!audioCtx) {
    try { audioCtx = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) {}
  }
  return audioCtx;
}
function playTone(freq, duration = 0.15, volume = 0.3, type = 'sine') {
  try {
    const ctx = getAudioContext(); if (!ctx) return;
    const osc = ctx.createOscillator(), gain = ctx.createGain();
    osc.type = type; osc.frequency.value = freq;
    gain.gain.setValueAtTime(volume, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
    osc.connect(gain); gain.connect(ctx.destination);
    osc.start(ctx.currentTime); osc.stop(ctx.currentTime + duration);
  } catch (e) {}
}
const sounds = {
  success: () => { playTone(800, 0.1); setTimeout(() => playTone(1000, 0.15), 120); },
  error:   () => { playTone(300, 0.3); setTimeout(() => playTone(200, 0.3), 250); },
  click:   () => playTone(600, 0.05, 0.15),
};
function playSound(key) {
  if (localStorage.getItem('attendanceSound') === 'off') return;
  const fn = sounds[key]; if (fn) { try { fn(); } catch (e) {} }
}
document.addEventListener('click', () => { try { getAudioContext(); } catch (e) {} }, { once: true });

/* ---------- Toast ---------- */
function toast(msg) {
  const el = $('toast'); if (!el) return;
  el.textContent = msg; el.classList.add('show');
  clearTimeout(window.__toastTimer);
  window.__toastTimer = setTimeout(() => el.classList.remove('show'), 2400);
}

/* ---------- Sound toggle ---------- */
function updateSoundButton() {
  const enabled = localStorage.getItem('attendanceSound') !== 'off';
  const btn = $('soundBtn'); if (!btn) return;
  btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
  btn.innerHTML = enabled ? '<i class="fas fa-volume-up"></i>' : '<i class="fas fa-volume-mute"></i>';
}
if ($('soundBtn')) {
  $('soundBtn').onclick = () => {
    const enabled = localStorage.getItem('attendanceSound') !== 'off';
    localStorage.setItem('attendanceSound', enabled ? 'off' : 'on');
    updateSoundButton();
    if (!enabled) setTimeout(() => playSound('success'), 200);
  };
}

/* ---------- Theme & palette ---------- */
let currentMode    = localStorage.getItem('attendanceMode')    || 'light';
let currentPalette = localStorage.getItem('attendancePalette') || 'ocean';

function applyAppearance() {
  const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
  const shouldDark = currentMode === 'dark' || (currentMode === 'system' && systemDark);
  document.body.classList.toggle('dark', shouldDark);
  document.body.classList.toggle('plum', currentPalette === 'plum');
  document.body.classList.toggle('teal', currentPalette === 'teal');
  document.querySelectorAll('.mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === currentMode));
  document.querySelectorAll('.palette').forEach(b => b.classList.toggle('active', b.dataset.palette === currentPalette));
  const t = $('themeBtn');
  if (t) t.innerHTML = shouldDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
  localStorage.setItem('attendanceMode', currentMode);
  localStorage.setItem('attendancePalette', currentPalette);
}
document.querySelectorAll('.mode-btn').forEach(b => b.onclick = () => { currentMode = b.dataset.mode; applyAppearance(); playSound('click'); });
document.querySelectorAll('.palette').forEach(b => b.onclick = () => { currentPalette = b.dataset.palette; applyAppearance(); playSound('click'); });
if ($('themeBtn')) {
  $('themeBtn').onclick = () => {
    const sysDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const actualDark = currentMode === 'dark' || (currentMode === 'system' && sysDark);
    currentMode = actualDark ? 'light' : 'dark';
    applyAppearance(); playSound('click');
  };
}
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
  if (currentMode === 'system') applyAppearance();
});

/* ---------- Banner rotation ---------- */
const BANNERS = [
  'Attendance calculate kar lo — bunk karne se pehle maths zaroori hai.',
  '75% se neeche = Red Alert!',
  '75% se upar = Safe Zone!',
  'Bunk karne se pehle socho, degree ka kya hoga?',
  'Attendance ka graph upar jaana chahiye, stock market nahi!',
];
let bannerIndex = 0;
setInterval(() => {
  bannerIndex = (bannerIndex + 1) % BANNERS.length;
  const el = $('bannerText'); if (!el) return;
  el.style.opacity = '0';
  setTimeout(() => { el.textContent = BANNERS[bannerIndex]; el.style.opacity = '1'; }, 120);
}, 5000);

/* ---------- Target / Bunk (GET) ---------- */
function getFormValues() {
  return {
    previousTotal:    Number($('previousTotal')?.value)    || 0,
    previousAttended: Number($('previousAttended')?.value) || 0,
    newHeld:          Number($('newHeld')?.value)          || 0,
    newAttended:      Number($('newAttended')?.value)      || 0,
  };
}
if ($('targetBtn')) {
  $('targetBtn').onclick = () => {
    const target = Number($('target').value);
    if (!Number.isFinite(target) || target <= 0 || target > 100) { toast('Target 1–100% ke beech rakho.'); return; }
    const v = getFormValues();
    const params = new URLSearchParams({ action: 'target', target, ...v });
    window.location.href = window.location.pathname + '?' + params.toString();
  };
}
if ($('bunkBtn')) {
  $('bunkBtn').onclick = () => {
    const upcoming = Number($('upcoming').value) || 0;
    const bunks    = Number($('bunks').value) || 0;
    if (bunks > upcoming) { toast('Bunk count upcoming classes se zyada nahi ho sakta.'); playSound('error'); return; }
    const v = getFormValues();
    const params = new URLSearchParams({ action: 'bunk', upcoming, bunks, ...v });
    window.location.href = window.location.pathname + '?' + params.toString();
  };
}

/* ---------- Action buttons ---------- */
if ($('copy')) {
  $('copy').onclick = async () => {
    const txt = document.querySelector('.meme')?.textContent || 'Pehle calculate karo.';
    const pct = document.querySelector('.percent')?.textContent || '';
    try { await navigator.clipboard.writeText(`Attendance: ${pct} — ${txt}`); toast('Result copied.'); playSound('success'); }
    catch { toast('Clipboard permission nahi mili.'); playSound('error'); }
  };
}
if ($('share')) {
  $('share').onclick = async () => {
    const txt = document.querySelector('.meme')?.textContent || 'Pehle calculate karo.';
    const pct = document.querySelector('.percent')?.textContent || '';
    const data = `Attendance: ${pct} — ${txt}`;
    if (navigator.share) { try { await navigator.share({ title: 'Attendance Result', text: data }); } catch (e) {} }
    else { try { await navigator.clipboard.writeText(data); toast('Result copied.'); } catch { toast('Sharing unavailable.'); } }
  };
}
if ($('print')) $('print').onclick = () => { window.print(); playSound('click'); };
if ($('reset')) $('reset').onclick = () => { if (confirm('Reset kar dein?')) window.location.href = window.location.pathname; };

/* ---------- Init ---------- */
updateSoundButton();
applyAppearance();