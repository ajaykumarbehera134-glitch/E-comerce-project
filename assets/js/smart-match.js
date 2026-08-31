/**
 * STARK TECHNOLOGIES — STARK SMART MATCH ⚡ & Setup Builder Engine
 */

window.STARK = window.STARK || {};

STARK.SmartMatch = {
  state: {
    budget: 5000,
    purpose: 'Gaming',
    style: 'Neon'
  },

  init() {
    const wizard = document.querySelector('#smart-match-wizard');
    if (!wizard) return;

    // Budget selectors
    wizard.querySelectorAll('.budget-option').forEach(opt => {
      opt.addEventListener('click', () => {
        wizard.querySelectorAll('.budget-option').forEach(o => o.classList.remove('active'));
        opt.classList.add('active');
        this.state.budget = parseInt(opt.dataset.budget);
        STARK.Sound.playClick();
      });
    });

    // Purpose selectors
    wizard.querySelectorAll('.purpose-option').forEach(opt => {
      opt.addEventListener('click', () => {
        wizard.querySelectorAll('.purpose-option').forEach(o => o.classList.remove('active'));
        opt.classList.add('active');
        this.state.purpose = opt.dataset.purpose;
        STARK.Sound.playClick();
      });
    });

    // Style selectors
    wizard.querySelectorAll('.style-option').forEach(opt => {
      opt.addEventListener('click', () => {
        wizard.querySelectorAll('.style-option').forEach(o => o.classList.remove('active'));
        opt.classList.add('active');
        this.state.style = opt.dataset.style;
        STARK.Sound.playClick();
      });
    });

    // Match Button
    const matchBtn = wizard.querySelector('#btn-run-smart-match');
    if (matchBtn) {
      matchBtn.addEventListener('click', (e) => {
        e.preventDefault();
        this.calculateMatch();
      });
    }

    // Auto-run if URL params exist or run default
    this.calculateMatch();
  },

  calculateMatch() {
    const resultsContainer = document.querySelector('#smart-match-results');
    if (!resultsContainer) return;

    resultsContainer.innerHTML = `
      <div style="text-align:center; padding: 4rem; font-family:var(--font-mono); color:var(--neon-lime);">
        <div style="font-size:2rem; animation:blink 0.8s infinite;">⚡ EVALUATING ENERGY & AESTHETIC COMPATIBILITY...</div>
      </div>
    `;

    fetch(`${window.STARK_BASE_URL || ''}/api/recommendations.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(this.state)
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          this.renderResults(data, resultsContainer);
          STARK.Sound.playSuccess();
        } else {
          resultsContainer.innerHTML = `<div class="stark-alert stark-alert-error">${data.message}</div>`;
        }
      })
      .catch(err => {
        resultsContainer.innerHTML = `<div class="stark-alert stark-alert-error">Failed to compute recommendations.</div>`;
      });
  },

  renderResults(data, container) {
    const products = data.products || [];
    let itemsHtml = '';
    const productIds = [];

    products.forEach(p => {
      productIds.push(p.id);
      itemsHtml += `
        <div class="stark-card" style="display:flex; flex-direction:column; padding:1.2rem; background:var(--bg-card); border:2px solid var(--border-strong);">
          <div style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
            <span class="stark-badge badge-lime">${p.match_reason || 'PERFECT FIT'}</span>
            <span class="energy-meter-pill" style="--meter-color:var(--neon-lime);">⚡ ${p.energy_score}/100</span>
          </div>
          <div style="background:#090a10; padding:1rem; text-align:center; margin-bottom:0.8rem;">
            <img src="${p.image}" alt="${p.name}" style="height:140px; margin:0 auto;">
          </div>
          <h4 style="font-family:var(--font-display); font-size:1.15rem; margin-bottom:0.3rem;">${p.name}</h4>
          <p style="font-size:0.8rem; color:var(--text-muted); margin-bottom:0.8rem;">${p.short_desc}</p>
          <div style="margin-top:auto; display:flex; justify-content:space-between; align-items:center; border-top:1px dashed var(--border-subtle); padding-top:0.6rem;">
            <div style="font-family:var(--font-mono); font-size:1.1rem; color:var(--neon-lime); font-weight:bold;">${p.formatted_price}</div>
            <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--cyber-cyan);">${p.power_consumption}W</div>
          </div>
        </div>
      `;
    });

    container.innerHTML = `
      <div style="border:3px solid var(--neon-lime); box-shadow:8px 8px 0px #000; background:#0e0f18; padding:2.5rem; margin-top:2rem;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1.5rem; margin-bottom:2rem; border-bottom:2px solid var(--border-subtle); padding-bottom:1.5rem;">
          <div>
            <div class="stark-badge badge-cyan">RULE-BASED MATCH ENGINE // 99.4% FIT</div>
            <h2 style="font-family:var(--font-display); font-size:2.4rem; font-weight:900; text-transform:uppercase; margin-top:0.5rem;">YOUR STARK SETUP</h2>
            <p style="color:var(--text-muted); font-size:1rem;">Optimized for <strong style="color:var(--neon-lime);">${this.state.purpose}</strong> with <strong style="color:var(--cyber-cyan);">${this.state.style}</strong> aesthetic.</p>
          </div>
          <div style="text-align:right;">
            <div style="font-family:var(--font-mono); font-size:0.8rem; color:var(--text-dim);">TOTAL BUNDLE VALUE</div>
            <div style="font-family:var(--font-display); font-size:2.2rem; font-weight:900; color:var(--neon-lime);">${data.formatted_total}</div>
            <div style="font-family:var(--font-mono); font-size:0.8rem; color:var(--cyber-cyan);">EST. BUNDLE SAVINGS: ${data.formatted_savings}</div>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1.5rem; margin-bottom:2.5rem;">
          ${itemsHtml}
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1.5rem; background:#000; border:2px solid var(--border-strong); padding:1.5rem;">
          <div style="font-family:var(--font-mono); font-size:0.85rem; color:var(--text-muted);">
            ⚡ TOTAL POWER: <strong style="color:var(--neon-lime);">${data.total_watts}W</strong> | AVERAGE EFFICIENCY: <strong style="color:var(--cyber-cyan);">${data.avg_energy_score}/100</strong>
          </div>
          <button type="button" class="btn-stark btn-stark-cyan" id="btn-add-entire-setup" data-product-ids='${JSON.stringify(productIds)}'>
            BUILD THIS SETUP & ADD ALL TO CART →
          </button>
        </div>
      </div>
    `;

    // Bind Add Entire Setup button
    const addAllBtn = container.querySelector('#btn-add-entire-setup');
    if (addAllBtn) {
      addAllBtn.addEventListener('click', () => {
        this.addBundleToCart(productIds, addAllBtn);
      });
    }
  },

  addBundleToCart(productIds, btn) {
    btn.disabled = true;
    btn.textContent = 'ADDING ALL GEAR...';

    // Sequential or batch add
    const promises = productIds.map(id => {
      return fetch(`${window.STARK_BASE_URL || ''}/api/cart.php?action=add`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: id, quantity: 1 })
      }).then(r => r.json());
    });

    Promise.all(promises).then(results => {
      btn.disabled = false;
      btn.textContent = 'SETUP ADDED // COMPLETE';
      STARK.toast('COMPLETE STARK SETUP ADDED TO CART!', 'lime');
      STARK.Sound.playSuccess();
      if (STARK.Cart) {
        STARK.Cart.refreshDrawer();
        STARK.Cart.openDrawer();
      }
    }).catch(err => {
      btn.disabled = false;
      btn.textContent = 'BUILD THIS SETUP & ADD ALL TO CART →';
      STARK.toast('Failed to add some items', 'error');
    });
  }
};

// ==========================================================================
// SETUP BUILDER (SLOT-BASED & BUNDLE SELECTOR)
// ==========================================================================
STARK.SetupBuilder = {
  selectedSlots: {},

  init() {
    const builder = document.querySelector('#setup-builder-app');
    if (!builder) return;

    // Preset bundle buttons
    builder.querySelectorAll('.preset-bundle-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const bundleKey = btn.dataset.bundle;
        builder.querySelectorAll('.preset-bundle-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        this.loadPresetBundle(bundleKey);
      });
    });

    // Slot product select dropdowns
    builder.querySelectorAll('.slot-select').forEach(select => {
      select.addEventListener('change', () => {
        this.recalculate();
      });
    });

    // Add Setup to Cart button
    const addSetupBtn = builder.querySelector('#btn-add-custom-setup');
    if (addSetupBtn) {
      addSetupBtn.addEventListener('click', () => {
        const ids = [];
        builder.querySelectorAll('.slot-select').forEach(s => {
          if (s.value) ids.push(parseInt(s.value));
        });
        if (ids.length === 0) {
          STARK.toast('Please select at least 1 appliance.', 'error');
          return;
        }
        STARK.SmartMatch.addBundleToCart(ids, addSetupBtn);
      });
    }

    this.recalculate();
  },

  loadPresetBundle(bundleKey) {
    const presets = {
      'STUDY_MODE': [1, 2, 14], // LUMA + BREEZE + AIR
      'COFFEE_MODE': [3, 8, 10], // BREW + FROTH + FLOW
      'GAMER_MODE': [1, 5, 6, 15] // LUMA + BEAT + GLOW + CORE
    };

    const targetIds = presets[bundleKey] || [];
    const selects = document.querySelectorAll('.slot-select');
    selects.forEach((sel, idx) => {
      if (targetIds[idx]) {
        sel.value = targetIds[idx];
      }
    });

    STARK.Sound.playClick();
    this.recalculate();
  },

  recalculate() {
    let subtotal = 0;
    let totalWatts = 0;
    let count = 0;

    document.querySelectorAll('.slot-select').forEach(select => {
      const opt = select.selectedOptions[0];
      if (opt && opt.value) {
        const price = parseFloat(opt.dataset.price || 0);
        const watts = parseInt(opt.dataset.watts || 0);
        subtotal += price;
        totalWatts += watts;
        count++;
      }
    });

    const bundleDiscountPercent = count >= 3 ? 15 : (count >= 2 ? 10 : 0);
    const discountAmount = (subtotal * bundleDiscountPercent) / 100;
    const finalTotal = subtotal - discountAmount;

    const subtotalEl = document.querySelector('#builder-subtotal');
    const discountEl = document.querySelector('#builder-discount');
    const totalEl = document.querySelector('#builder-total');
    const wattsEl = document.querySelector('#builder-watts');

    if (subtotalEl) subtotalEl.textContent = '₹' + Math.round(subtotal).toLocaleString();
    if (discountEl) discountEl.textContent = `-${bundleDiscountPercent}% (₹${Math.round(discountAmount).toLocaleString()})`;
    if (totalEl) totalEl.textContent = '₹' + Math.round(finalTotal).toLocaleString();
    if (wattsEl) wattsEl.textContent = `${totalWatts}W`;
  }
};

document.addEventListener('DOMContentLoaded', () => {
  STARK.SmartMatch.init();
  STARK.SetupBuilder.init();
});
