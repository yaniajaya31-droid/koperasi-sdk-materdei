//  TOAST SYSTEM
function toast(msg, type='success', duration=3500) {
  const container = document.getElementById('toast-container');
  if (!container) return;
  const t = document.createElement('div');
  t.className = `toast toast-${type}`;
  t.innerHTML = `<span>${msg}</span><button onclick="this.parentNode.remove()">✕</button>`;
  container.appendChild(t);
  setTimeout(() => t.classList.add('show'), 10);
  setTimeout(() => { t.classList.remove('show'); setTimeout(()=>t.remove(), 300); }, duration);
}
window.toast = toast;

// Helper umum
const $ = (s, c=document) => c.querySelector(s);
const $$ = (s, c=document) => Array.from(c.querySelectorAll(s));

const Loading = {
  show(){ const el=$('#loading-overlay'); if(el) el.hidden=false; },
  hide(){ const el=$('#loading-overlay'); if(el) el.hidden=true; }
};

// Konfirmasi hapus
document.addEventListener('click', e=>{
  const a = e.target.closest('[data-confirm]');
  if(a){
    if(!confirm(a.dataset.confirm || 'Yakin ingin menghapus?')) e.preventDefault();
  }
});

// AJAX wrapper
async function api(url, opts={}) {
  Loading.show();
  try {
    const res = await fetch(url, { headers:{'X-Requested-With':'XMLHttpRequest'}, ...opts });
    const json = await res.json();
    return json;
  } catch (err) {
    return { ok:false, msg: err.message };
  } finally {
    Loading.hide();
  }
}

// Validasi form dasar
document.addEventListener('submit', e=>{
  const form = e.target;
  if(!form.matches('form[data-validate]')) return;
  for(const inp of form.querySelectorAll('[required]')){
    if(!inp.value.trim()){
      e.preventDefault();
      alert('Field "' + (inp.dataset.label||inp.name) + '" wajib diisi');
      inp.focus();
      return;
    }
  }
});

// Format rupiah live
function rupiah(n){ return 'Rp ' + Number(n||0).toLocaleString('id-ID'); }
window.rupiah = rupiah;
window.api = api;
window.Loading = Loading;

//  PASSWORD STRENGTH & SHOW/HIDE 
function checkStrength(pwd) {
  let score = 0;
  if (pwd.length >= 8) score++;
  if (/[A-Z]/.test(pwd)) score++;
  if (/[0-9]/.test(pwd)) score++;
  if (/[@#$%^&*!]/.test(pwd)) score++;
  if (score <= 1) return { level: 'weak',   label: 'Lemah',   cls: 'strength-weak' };
  if (score <= 2) return { level: 'medium', label: 'Sedang',  cls: 'strength-medium' };
  return              { level: 'strong', label: 'Kuat',    cls: 'strength-strong' };
}

function initPasswordFields() {
  document.querySelectorAll('input[type=password]').forEach(inp => {
    // Wrap
    if (inp.parentNode.classList.contains('password-wrap')) return;
    const wrap = document.createElement('div');
    wrap.className = 'password-wrap';
    inp.parentNode.insertBefore(wrap, inp);
    wrap.appendChild(inp);

    // Tombol show/hide
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn-eye';
    btn.innerHTML = '👁';
    btn.title = 'Tampilkan/sembunyikan password';
    btn.addEventListener('click', () => {
      inp.type = inp.type === 'password' ? 'text' : 'password';
      btn.innerHTML = inp.type === 'password' ? '👁' : '🙈';
    });
    wrap.appendChild(btn);

    // Indikator kekuatan (hanya untuk field password baru)
    if (inp.name === 'new' || inp.name === 'password') {
      const bar  = document.createElement('div');
      const text = document.createElement('div');
      bar.className  = 'strength-bar';
      text.className = 'strength-text';
      wrap.appendChild(bar);
      wrap.appendChild(text);

      inp.addEventListener('input', () => {
        if (!inp.value) { bar.className = 'strength-bar'; text.textContent = ''; return; }
        const s = checkStrength(inp.value);
        bar.className  = 'strength-bar ' + s.cls;
        text.textContent = 'Kekuatan: ' + s.label;
        text.style.color = s.level === 'weak' ? 'var(--danger)' : s.level === 'medium' ? 'var(--warning)' : 'var(--success)';
      });
    }
  });
}

// Jalankan saat halaman siap
document.addEventListener('DOMContentLoaded', initPasswordFields);
