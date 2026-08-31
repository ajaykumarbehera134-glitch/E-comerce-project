/**
 * STARK TECHNOLOGIES — Cart & Drawer Engine
 */

window.STARK = window.STARK || {};

STARK.Cart = {
  drawerOverlay: null,
  drawerBody: null,
  drawerSubtotal: null,
  badgeCount: null,

  init() {
    this.drawerOverlay = document.querySelector('.cart-drawer-overlay');
    this.drawerBody = document.querySelector('.drawer-body');
    this.drawerSubtotal = document.querySelector('.drawer-subtotal-val');
    this.badgeCount = document.querySelectorAll('.cart-counter');

    // Trigger Cart Drawer from Navbar
    document.querySelectorAll('.btn-cart-trigger').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        this.openDrawer();
      });
    });

    // Close Drawer
    document.querySelectorAll('.drawer-close, .cart-drawer-overlay').forEach(el => {
      el.addEventListener('click', (e) => {
        if (e.target === el || e.target.closest('.drawer-close')) {
          this.closeDrawer();
        }
      });
    });

    // Global Add to Cart listener
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('.btn-add-to-cart');
      if (btn) {
        e.preventDefault();
        const productId = btn.dataset.productId;
        const qtyInput = document.querySelector('.product-qty-input');
        const quantity = qtyInput ? parseInt(qtyInput.value) || 1 : 1;
        this.addItem(productId, quantity, btn);
      }
    });

    // Full Cart Page Coupon form
    const couponForm = document.querySelector('#coupon-form');
    if (couponForm) {
      couponForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const code = couponForm.querySelector('input[name="coupon_code"]').value.trim();
        this.applyCoupon(code);
      });
    }
  },

  openDrawer() {
    if (!this.drawerOverlay) return;
    this.drawerOverlay.classList.add('active');
    this.refreshDrawer();
    STARK.Sound.playClick();
  },

  closeDrawer() {
    if (!this.drawerOverlay) return;
    this.drawerOverlay.classList.remove('active');
  },

  addItem(productId, quantity = 1, btnElement = null) {
    if (btnElement) {
      btnElement.classList.add('loading');
      btnElement.disabled = true;
    }

    fetch(`${window.STARK_BASE_URL || ''}/api/cart.php?action=add`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ product_id: productId, quantity: quantity })
    })
      .then(res => res.json())
      .then(data => {
        if (btnElement) {
          btnElement.classList.remove('loading');
          btnElement.disabled = false;
        }

        if (data.success) {
          STARK.toast(`+${quantity} ITEM ADDED TO SETUP`, 'lime');
          STARK.Sound.playSuccess();
          this.updateCount(data.total_count);
          this.openDrawer();
        } else {
          STARK.toast(data.message || 'Could not add to cart', 'error');
        }
      })
      .catch(err => {
        if (btnElement) {
          btnElement.classList.remove('loading');
          btnElement.disabled = false;
        }
        STARK.toast('Network connection error', 'error');
      });
  },

  updateQuantity(productId, newQty) {
    fetch(`${window.STARK_BASE_URL || ''}/api/cart.php?action=update`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ product_id: productId, quantity: newQty })
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          this.updateCount(data.total_count);
          this.refreshDrawer();
          // If on cart.php page, refresh the table
          if (window.location.pathname.includes('cart.php')) {
            window.location.reload();
          }
        } else {
          STARK.toast(data.message || 'Update failed', 'error');
        }
      });
  },

  removeItem(productId) {
    fetch(`${window.STARK_BASE_URL || ''}/api/cart.php?action=remove`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ product_id: productId })
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          STARK.toast('ITEM REMOVED', 'pink');
          this.updateCount(data.total_count);
          this.refreshDrawer();
          if (window.location.pathname.includes('cart.php')) {
            window.location.reload();
          }
        }
      });
  },

  refreshDrawer() {
    if (!this.drawerBody) return;

    fetch(`${window.STARK_BASE_URL || ''}/api/cart.php?action=get`)
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          if (!data.items || data.items.length === 0) {
            this.drawerBody.innerHTML = `
              <div style="text-align:center; padding: 4rem 1rem;">
                <div style="font-size:3rem; margin-bottom:1rem; opacity:0.6;">⚡</div>
                <div style="font-family:var(--font-display); font-size:1.2rem; font-weight:800; text-transform:uppercase;">YOUR SETUP IS EMPTY</div>
                <p style="color:var(--text-muted); font-size:0.85rem; margin:0.5rem 0 1.5rem;">Pick high-voltage gear to power your space.</p>
                <a href="${window.STARK_BASE_URL || ''}/shop.php" class="btn-stark btn-stark-sm">EXPLORE GEAR →</a>
              </div>
            `;
            if (this.drawerSubtotal) this.drawerSubtotal.textContent = '₹0';
          } else {
            let html = '';
            data.items.forEach(item => {
              html += `
                <div class="drawer-item" data-product-id="${item.product_id}">
                  <img src="${item.image}" alt="${item.name}" class="drawer-item-img">
                  <div>
                    <div class="drawer-item-title">${item.name}</div>
                    <div class="drawer-item-price">${item.formatted_price}</div>
                    <div class="qty-control" style="margin-top:0.4rem;">
                      <button type="button" class="qty-btn" onclick="STARK.Cart.updateQuantity(${item.product_id}, ${item.quantity - 1})">-</button>
                      <span class="qty-val">${item.quantity}</span>
                      <button type="button" class="qty-btn" onclick="STARK.Cart.updateQuantity(${item.product_id}, ${item.quantity + 1})">+</button>
                    </div>
                  </div>
                  <div>
                    <button type="button" class="btn-action" style="color:var(--hot-pink); border-color:var(--border-strong);" onclick="STARK.Cart.removeItem(${item.product_id})" title="Remove">✕</button>
                  </div>
                </div>
              `;
            });
            this.drawerBody.innerHTML = html;
            if (this.drawerSubtotal) this.drawerSubtotal.textContent = data.formatted_subtotal;
          }
        }
      });
  },

  updateCount(count) {
    this.badgeCount.forEach(el => {
      el.textContent = count;
      el.classList.add('bounce');
      setTimeout(() => el.classList.remove('bounce'), 300);
    });
  },

  applyCoupon(code) {
    fetch(`${window.STARK_BASE_URL || ''}/api/cart.php?action=coupon`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ code: code })
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          STARK.toast(`COUPON ${code} ACTIVATED! (-${data.discount_percent}%)`, 'lime');
          STARK.Sound.playSuccess();
          setTimeout(() => window.location.reload(), 600);
        } else {
          STARK.toast(data.message || 'Invalid coupon code', 'error');
        }
      });
  }
};

document.addEventListener('DOMContentLoaded', () => {
  STARK.Cart.init();
});
