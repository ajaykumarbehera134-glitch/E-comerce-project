<!-- STARK//HOME Slide-Out Quick Cart Drawer -->
<div class="cart-drawer-overlay">
    <aside class="cart-drawer" aria-label="Shopping Cart Drawer">
        <div class="drawer-header">
            <div class="drawer-title">STARK//SETUP CART</div>
            <button type="button" class="drawer-close" aria-label="Close Cart">✕</button>
        </div>
        <div class="drawer-body">
            <!-- Dynamic Cart Items Injected via JS -->
            <div style="text-align:center; padding:3rem; font-family:var(--font-mono); color:var(--neon-lime);">
                [SCANNING CART MATRIX...]
            </div>
        </div>
        <div class="drawer-footer">
            <div class="drawer-subtotal-row">
                <span>SUBTOTAL</span>
                <span class="drawer-subtotal-val val">₹0</span>
            </div>
            <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--text-dim); margin-bottom:1rem;">
                ⚡ FREE DELIVERY ON ORDERS OVER <?= format_price(FREE_DELIVERY_THRESHOLD) ?>
            </div>
            <div style="display:flex; gap:0.75rem;">
                <a href="<?= BASE_URL ?>/cart.php" class="btn-stark btn-stark-outline" style="flex:1; font-size:0.9rem;">
                    VIEW CART
                </a>
                <a href="<?= BASE_URL ?>/checkout.php" class="btn-stark" style="flex:1.4; font-size:0.9rem;">
                    CHECKOUT →
                </a>
            </div>
        </div>
    </aside>
</div>
