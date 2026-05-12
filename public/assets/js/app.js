// app.js — Interactions et validation côté client
'use strict';

document.addEventListener('DOMContentLoaded', function () {

  // ── Navbar scroll effect ──────────────────────────────────────────────────
  const navbar = document.querySelector('.site-header');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 50);
    });
  }
  // ── Landing page animations ───────────────────────────────────────────────
  if (document.getElementById('landing-page')) {
    createParticles();
    animateStats();
    initVideo();
  }
  // ── Validation montant : autoriser chiffres, virgule, point ───────────────
  document.querySelectorAll('input[name="amount"], input[name="limit_amount"]').forEach(input => {
    input.addEventListener('input', function () {
      const val = this.value.replace(',', '.');
      if (this.value !== '' && (isNaN(parseFloat(val)) || parseFloat(val) <= 0)) {
        this.setCustomValidity('Veuillez entrer un montant positif (ex : 45,50).');
      } else {
        this.setCustomValidity('');
      }
    });
  });

  // ── Validation cohérence date début / date fin ─────────────────────────────
  const startInput = document.querySelector('input[name="period_start"]');
  const endInput   = document.querySelector('input[name="period_end"]');
  if (startInput && endInput) {
    function checkDates() {
      if (startInput.value && endInput.value && startInput.value > endInput.value) {
        endInput.setCustomValidity('La date de fin doit être postérieure à la date de début.');
      } else {
        endInput.setCustomValidity('');
      }
    }
    startInput.addEventListener('change', checkDates);
    endInput.addEventListener('change', checkDates);
  }

  // ── Mise en majuscule automatique du champ devise ─────────────────────────
  const currencyInput = document.querySelector('input[name="currency"]');
  if (currencyInput) {
    currencyInput.addEventListener('input', function () {
      const pos = this.selectionStart;
      this.value = this.value.toUpperCase();
      this.setSelectionRange(pos, pos);
    });
  }

  // ── Confirmation de suppression par bouton ────────────────────────────────
  // (remplacement des onclick="return confirm(...)" inline pour les navigateurs modernes)
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(this.dataset.confirm)) {
        e.preventDefault();
      }
    });
  });

  // ── Afficher/masquer le mot de passe ──────────────────────────────────────
  document.querySelectorAll('input[type="password"]').forEach(input => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.textContent = '👁';
    btn.title = 'Afficher / masquer';
    btn.style.cssText = 'margin-left:6px;background:none;border:none;cursor:pointer;font-size:16px;padding:0;vertical-align:middle;';
    btn.addEventListener('click', () => {
      input.type = input.type === 'password' ? 'text' : 'password';
    });
    input.insertAdjacentElement('afterend', btn);
  });

  // ── Flash message auto-disparition ───────────────────────────────────────
  const flash = document.querySelector('.success');
  if (flash) {
    setTimeout(() => {
      flash.style.transition = 'opacity .5s';
      flash.style.opacity = '0';
      setTimeout(() => flash.remove(), 500);
    }, 4000);
  }

});

// ── Landing page functions ─────────────────────────────────────────────────

function createParticles() {
  const c = document.getElementById('particles');
  if (!c) return;
  const s = ['💰', '€', '📈', '💳', '🪙', '💎'];
  for (let i = 0; i < 16; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    const sz = Math.random() * 14 + 10;
    Object.assign(p.style, {
      width: sz + 'px',
      height: sz + 'px',
      left: Math.random() * 100 + '%',
      background: 'none',
      fontSize: sz + 'px',
      animationDuration: (Math.random() * 12 + 8) + 's',
      animationDelay: (Math.random() * 8) + 's'
    });
    p.textContent = s[Math.floor(Math.random() * s.length)];
    c.appendChild(p);
  }
}

function animateStats() {
  const stats = document.querySelectorAll('.stat-num');
  stats.forEach(stat => {
    const target = parseInt(stat.getAttribute('data-target'));
    const suffix = stat.getAttribute('data-suffix') || '';
    let current = 0;
    const increment = target / 100;
    const timer = setInterval(() => {
      current += increment;
      if (current >= target) {
        current = target;
        clearInterval(timer);
      }
      stat.textContent = Math.floor(current) + suffix;
    }, 30);
  });
}

function initVideo() {
  const vid = document.getElementById('hero-video');
  const hero = document.querySelector('.hero');
  if (!vid) return;
  const sources = [
    'https://assets.mixkit.co/videos/4010/4010-720.mp4',
    'https://assets.mixkit.co/videos/3362/3362-720.mp4',
  ];
  let idx = 0;
  function tryNext() {
    if (idx >= sources.length) {
      vid.parentElement.style.display = 'none';
      return;
    }
    vid.src = sources[idx++];
    vid.load();
    vid.play().then(() => {
      vid.classList.add('loaded');
      if (hero) hero.classList.add('video-playing');
    }).catch(() => setTimeout(tryNext, 400));
  }
  vid.addEventListener('error', () => setTimeout(tryNext, 200));
  setTimeout(tryNext, 600);
}

let menuOpen = false;
function toggleMenu() {
  menuOpen = !menuOpen;
  const nc = document.querySelector('.nav-center'), na = document.querySelector('.nav-actions');
  const style = menuOpen ? 'display:flex;flex-direction:column;position:fixed;top:68px;left:0;right:0;background:rgba(8,12,16,.98);padding:1.5rem;gap:1.2rem;z-index:199;border-bottom:1px solid rgba(201,168,76,.2)' : '';
  if (nc) nc.style.cssText = style;
  if (na) na.style.cssText = menuOpen ? style.replace('1.2rem;z-index', '1rem;z-index').replace('top:68px', 'top:260px') : '';
}
