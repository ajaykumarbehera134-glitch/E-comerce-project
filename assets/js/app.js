/**
 * STARK TECHNOLOGIES — Core Application JavaScript
 * Brand: STARK TECHNOLOGIES | Store: STARK//HOME
 */

window.STARK = window.STARK || {};

// ==========================================================================
// 1. SYNTHESIZED WEB AUDIO CYBER SOUND EFFECTS
// ==========================================================================
STARK.Sound = {
  enabled: localStorage.getItem('stark_sound_enabled') === 'true',
  ctx: null,

  init() {
    try {
      const AudioContext = window.AudioContext || window.webkitAudioContext;
      if (AudioContext) {
        this.ctx = new AudioContext();
      }
    } catch (e) {
      console.log('Web Audio not supported');
    }
  },

  toggle() {
    this.enabled = !this.enabled;
    localStorage.setItem('stark_sound_enabled', this.enabled);
    const btn = document.querySelector('.btn-sound-toggle');
    if (btn) {
      btn.classList.toggle('active', this.enabled);
      btn.querySelector('.sound-status').textContent = this.enabled ? 'ON' : 'OFF';
    }
    if (this.enabled) {
      this.playBeep(880, 0.05, 'sine');
      STARK.toast('CYBER AUDIO ENABLED // ONLINE', 'cyan');
    } else {
      STARK.toast('AUDIO MUTED // SILENT', 'error');
    }
  },

  playBeep(freq = 600, duration = 0.08, type = 'sine') {
    if (!this.enabled) return;
    if (!this.ctx) this.init();
    if (!this.ctx) return;
    if (this.ctx.state === 'suspended') this.ctx.resume();

    try {
      const osc = this.ctx.createOscillator();
      const gain = this.ctx.createGain();
      osc.type = type;
      osc.frequency.setValueAtTime(freq, this.ctx.currentTime);
      gain.gain.setValueAtTime(0.12, this.ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + duration);

      osc.connect(gain);
      gain.connect(this.ctx.destination);
      osc.start();
      osc.stop(this.ctx.currentTime + duration);
    } catch (e) {}
  },

  playSuccess() {
    if (!this.enabled) return;
    this.playBeep(587, 0.06, 'triangle');
    setTimeout(() => this.playBeep(880, 0.12, 'sine'), 70);
  },

  playClick() {
    this.playBeep(1200, 0.03, 'square');
  }
};

// ==========================================================================
// 2. TOAST NOTIFICATION SYSTEM
// ==========================================================================
STARK.toast = function(message, type = 'lime', duration = 3500) {
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  toast.className = `stark-toast toast-${type}`;
  toast.innerHTML = `
    <span class="toast-badge">${type === 'error' ? 'ERR//' : 'SYS//'}</span>
    <span class="toast-text">${message}</span>
  `;

  container.appendChild(toast);
  STARK.Sound.playClick();

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(100%)';
    toast.style.transition = 'all 0.3s ease';
    setTimeout(() => toast.remove(), 300);
  }, duration);
};

// ==========================================================================
// 3. LIVE SEARCH AUTOCOMPLETE
// ==========================================================================
STARK.Search = {
  init() {
    const searchInputs = document.querySelectorAll('.stark-search-input');
    searchInputs.forEach(input => {
      let timeout = null;
      const resultsDropdown = input.parentElement.querySelector('.search-results-dropdown');

      input.addEventListener('input', (e) => {
        const query = e.target.value.trim();
        clearTimeout(timeout);

        if (query.length < 2) {
          if (resultsDropdown) resultsDropdown.classList.remove('active');
          return;
        }

        timeout = setTimeout(() => {
          fetch(`${window.STARK_BASE_URL || ''}/api/search.php?q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
              if (resultsDropdown && data.success) {
                if (data.results.length === 0) {
                  resultsDropdown.innerHTML = `<div class="search-no-results">NO APPLIANCES MATCHING "${query}"</div>`;
                } else {
                  let html = '';
                  data.results.forEach(item => {
                    html += `
                      <a href="${item.url}" class="search-result-item">
                        <img src="${item.image}" alt="${item.name}" class="search-thumb">
                        <div class="search-item-info">
                          <div class="search-item-title">${item.name}</div>
                          <div class="search-item-cat">${item.category} // ${item.power_consumption}W</div>
                        </div>
                        <div class="search-item-price">${item.formatted_price}</div>
                      </a>
                    `;
                  });
                  resultsDropdown.innerHTML = html;
                }
                resultsDropdown.classList.add('active');
              }
            })
            .catch(err => console.error('Search API error:', err));
        }, 220);
      });

      // Close on outside click
      document.addEventListener('click', (e) => {
        if (!input.parentElement.contains(e.target) && resultsDropdown) {
          resultsDropdown.classList.remove('active');
        }
      });
    });
  }
};

// ==========================================================================
// 4. QUICK VIEW MODAL
// ==========================================================================
STARK.QuickView = {
  init() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('.btn-quick-view');
      if (btn) {
        e.preventDefault();
        const productId = btn.dataset.productId;
        this.open(productId);
      }
    });

    const modalBackdrop = document.querySelector('.quickview-modal-backdrop');
    if (modalBackdrop) {
      modalBackdrop.addEventListener('click', (e) => {
        if (e.target === modalBackdrop || e.target.closest('.modal-close')) {
          this.close();
        }
      });
    }
  },

  open(productId) {
    const modalBackdrop = document.querySelector('.quickview-modal-backdrop');
    const modalContent = document.querySelector('.quickview-modal-content');
    if (!modalBackdrop || !modalContent) return;

    modalContent.innerHTML = `<div style="text-align:center; padding:3rem; font-family:var(--font-mono); color:var(--neon-lime);">[INITIALIZING NEURAL TELEMETRY...]</div>`;
    modalBackdrop.classList.add('active');
    STARK.Sound.playClick();

    fetch(`${window.STARK_BASE_URL || ''}/api/quick_view.php?id=${productId}`)
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          const p = data.product;
          modalContent.innerHTML = `
            <div style="display:grid; grid-template-columns: 1fr 1.2fr; gap: 2rem; align-items: center;">
              <div style="background:#090a10; border:2px solid var(--border-strong); padding:1.5rem; text-align:center;">
                <img src="${p.image}" alt="${p.name}" style="max-height:280px; margin:0 auto;">
                <div style="margin-top:1rem;">
                  <span class="stark-badge badge-lime">${p.badge_text || 'NEW DROP'}</span>
                </div>
              </div>
              <div>
                <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--cyber-cyan); text-transform:uppercase;">${p.category_name}</div>
                <h2 style="font-family:var(--font-display); font-size:2rem; margin:0.3rem 0 0.8rem;">${p.name}</h2>
                <div style="font-family:var(--font-mono); color:var(--neon-lime); font-size:1.6rem; font-weight:900; margin-bottom:1rem;">${p.formatted_price}</div>
                <p style="color:var(--text-muted); font-size:0.95rem; line-height:1.5; margin-bottom:1.5rem;">${p.description}</p>
                <div style="background:#000; border:1px solid var(--border-strong); padding:0.8rem; margin-bottom:1.5rem; font-family:var(--font-mono); font-size:0.8rem; display:flex; justify-content:space-between;">
                  <span>POWER: <strong style="color:var(--neon-lime);">${p.power_consumption}W</strong></span>
                  <span>ENERGY SCORE: <strong style="color:var(--cyber-cyan);">${p.energy_score}/100</strong></span>
                </div>
                <div style="display:flex; gap:1rem;">
                  <button type="button" class="btn-stark btn-add-to-cart" data-product-id="${p.id}" style="flex:1;">
                    ADD TO SETUP +
                  </button>
                  <a href="${p.url}" class="btn-stark btn-stark-outline" style="padding:0.8rem 1rem;">
                    SPECS →
                  </a>
                </div>
              </div>
            </div>
          `;
        } else {
          modalContent.innerHTML = `<div style="color:var(--hot-pink); padding:2rem;">Failed to load product.</div>`;
        }
      })
      .catch(err => {
        modalContent.innerHTML = `<div style="color:var(--hot-pink); padding:2rem;">Network error.</div>`;
      });
  },

  close() {
    const modalBackdrop = document.querySelector('.quickview-modal-backdrop');
    if (modalBackdrop) modalBackdrop.classList.remove('active');
    STARK.Sound.playClick();
  }
};

// ==========================================================================
// 5. WISHLIST TOGGLE
// ==========================================================================
STARK.Wishlist = {
  init() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('.btn-wishlist-toggle');
      if (btn) {
        e.preventDefault();
        const productId = btn.dataset.productId;
        this.toggle(productId, btn);
      }
    });
  },

  toggle(productId, btnElement) {
    fetch(`${window.STARK_BASE_URL || ''}/api/wishlist.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ product_id: productId })
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          if (data.action === 'added') {
            btnElement.classList.add('active');
            btnElement.querySelector('span').textContent = '♥';
            STARK.toast('SAVED TO WISHLIST ♡', 'pink');
            STARK.Sound.playSuccess();
          } else {
            btnElement.classList.remove('active');
            btnElement.querySelector('span').textContent = '♡';
            STARK.toast('REMOVED FROM WISHLIST', 'lime');
          }
          const badge = document.querySelector('.wishlist-counter');
          if (badge && data.count !== undefined) {
            badge.textContent = data.count;
          }
        } else {
          STARK.toast(data.message || 'Action failed', 'error');
        }
      })
      .catch(err => STARK.toast('Network error', 'error'));
  }
};

// ==========================================================================
// 6. FLASH DROPS COUNTDOWN TIMER
// ==========================================================================
STARK.Drops = {
  init() {
    const timerElements = document.querySelectorAll('.countdown-timer-box');
    timerElements.forEach(box => {
      // Default to 18 hours 42 mins 09 secs if no target date specified
      let secondsLeft = box.dataset.seconds ? parseInt(box.dataset.seconds) : (18 * 3600 + 42 * 60 + 9);

      const daysEl = box.querySelector('.timer-days');
      const hoursEl = box.querySelector('.timer-hours');
      const minsEl = box.querySelector('.timer-mins');
      const secsEl = box.querySelector('.timer-secs');

      function update() {
        if (secondsLeft <= 0) {
          secondsLeft = 24 * 3600; // Reset demo loop
        }
        const d = Math.floor(secondsLeft / (3600 * 24));
        const h = Math.floor((secondsLeft % (3600 * 24)) / 3600);
        const m = Math.floor((secondsLeft % 3600) / 60);
        const s = Math.floor(secondsLeft % 60);

        if (daysEl) daysEl.textContent = String(d).padStart(2, '0');
        if (hoursEl) hoursEl.textContent = String(h).padStart(2, '0');
        if (minsEl) minsEl.textContent = String(m).padStart(2, '0');
        if (secsEl) secsEl.textContent = String(s).padStart(2, '0');

        secondsLeft--;
      }

      update();
      setInterval(update, 1000);
    });
  }
};

// ==========================================================================
// 7. INITIALIZE ON DOM READY
// ==========================================================================
document.addEventListener('DOMContentLoaded', () => {
  STARK.Sound.init();
  STARK.Search.init();
  STARK.QuickView.init();
  STARK.Wishlist.init();
  STARK.Drops.init();

  // Mobile Menu Toggle
  const mobileToggle = document.querySelector('.mobile-menu-toggle');
  const mobileDrawer = document.querySelector('.mobile-nav-drawer');
  if (mobileToggle && mobileDrawer) {
    mobileToggle.addEventListener('click', () => {
      mobileDrawer.classList.toggle('active');
      STARK.Sound.playClick();
    });
  }

  // Audio Toggle Button
  const soundBtn = document.querySelector('.btn-sound-toggle');
  if (soundBtn) {
    soundBtn.addEventListener('click', () => STARK.Sound.toggle());
    if (STARK.Sound.enabled) soundBtn.classList.add('active');
  }

  // Button Click Feedback Sound
  document.addEventListener('click', (e) => {
    if (e.target.closest('.btn-stark, .vibe-pill, .nav-action-btn')) {
      STARK.Sound.playClick();
    }
  });
});
