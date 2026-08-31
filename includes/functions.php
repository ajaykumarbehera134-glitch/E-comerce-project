<?php
/**
 * STARK TECHNOLOGIES — Core Helper Functions
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

/**
 * Safe HTML escaping
 */
function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format currency with symbol
 */
function format_price(float|int|string $price): string {
    $num = (float)$price;
    return CURRENCY_SYMBOL . number_format($num, 0, '.', ',');
}

/**
 * Calculate percentage discount
 */
function calculate_discount_percent(float $original, float $discounted): int {
    if ($original <= 0 || $discounted >= $original) return 0;
    return (int)round((($original - $discounted) / $original) * 100);
}

/**
 * CSRF Token Generation
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output hidden CSRF input field
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify CSRF Token
 */
function verify_csrf_token(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Flash Message Setter
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message,
        'timestamp' => time()
    ];
}

/**
 * Flash Message Getter & Clearer
 */
function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Render Flash Message Alert Box
 */
function render_flash(): string {
    $flash = get_flash();
    if (!$flash) return '';
    $type = e($flash['type']);
    $msg = e($flash['message']);
    $badge = match ($type) {
        'success' => 'SUCCESS // OK',
        'error' => 'SYSTEM ALERT // ERROR',
        'warning' => 'CAUTION // NOTICE',
        default => 'STARK // INFO'
    };
    return "
    <div class='stark-alert stark-alert-{$type}'>
        <span class='alert-badge'>{$badge}</span>
        <span class='alert-msg'>{$msg}</span>
        <button class='alert-close' onclick='this.parentElement.remove()'>✕</button>
    </div>";
}

/**
 * Calculate estimated energy usage in kWh
 */
function calculate_energy_kwh(int $watts, float $hoursPerDay = 4.0): float {
    return ($watts * $hoursPerDay) / 1000;
}

/**
 * Calculate estimated monthly cost in ₹
 */
function calculate_monthly_cost(int $watts, float $hoursPerDay = 4.0, float $tariff = DEFAULT_ELECTRICITY_TARIFF): float {
    $dailyKwh = calculate_energy_kwh($watts, $hoursPerDay);
    return round($dailyKwh * 30 * $tariff, 2);
}

/**
 * Format energy score rating color
 */
function get_energy_color(int $score): string {
    if ($score >= 90) return 'var(--neon-lime)';
    if ($score >= 80) return 'var(--cyber-cyan)';
    if ($score >= 70) return 'var(--acid-yellow)';
    return 'var(--hot-pink)';
}

/**
 * Render energy score meter badge
 */
function render_energy_badge(int $score, int $watts): string {
    $color = get_energy_color($score);
    return "
    <div class='energy-meter-pill' style='--meter-color: {$color};' title='Energy Efficiency Score: {$score}/100 | Power: {$watts}W'>
        <span class='meter-icon'>⚡</span>
        <span class='meter-score'>{$score}</span>
        <span class='meter-total'>/100</span>
        <span class='meter-watts'>{$watts}W</span>
    </div>";
}

/**
 * Render neo-brutalist rating stars
 */
function render_stars(float $rating, int $reviewCount = 0, bool $showNumber = true): string {
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5 ? 1 : 0;
    $emptyStars = 5 - ($fullStars + $halfStar);

    $html = '<div class="stark-rating" title="' . number_format($rating, 1) . ' out of 5 stars">';
    $html .= '<span class="stars">';
    for ($i = 0; $i < $fullStars; $i++) {
        $html .= '<span class="star filled">★</span>';
    }
    if ($halfStar) {
        $html .= '<span class="star half">★</span>';
    }
    for ($i = 0; $i < $emptyStars; $i++) {
        $html .= '<span class="star empty">☆</span>';
    }
    $html .= '</span>';

    if ($showNumber) {
        $html .= '<span class="rating-val">' . number_format($rating, 1) . '</span>';
    }
    if ($reviewCount > 0) {
        $html .= '<span class="rating-count">(' . $reviewCount . ')</span>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Get Cart Items count (Unified for Session & DB)
 */
function get_cart_count(): int {
    $db = Database::getConnection();
    if (!$db) {
        // Fallback to session cart
        $count = 0;
        if (!empty($_SESSION['guest_cart'])) {
            foreach ($_SESSION['guest_cart'] as $item) {
                $count += (int)($item['quantity'] ?? 1);
            }
        }
        return $count;
    }

    if (!empty($_SESSION['user_id'])) {
        $stmt = $db->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return (int)($stmt->fetch()['total'] ?? 0);
    } else {
        $sessionId = session_id();
        $stmt = $db->prepare("SELECT SUM(quantity) as total FROM cart WHERE session_id = ? AND user_id IS NULL");
        $stmt->execute([$sessionId]);
        $count = (int)($stmt->fetch()['total'] ?? 0);
        
        // Also add any session memory items
        if (!empty($_SESSION['guest_cart'])) {
            $sessionCount = 0;
            foreach ($_SESSION['guest_cart'] as $item) {
                $sessionCount += (int)($item['quantity'] ?? 1);
            }
            return max($count, $sessionCount);
        }
        return $count;
    }
}

/**
 * Get Wishlist Items count
 */
function get_wishlist_count(): int {
    if (empty($_SESSION['user_id'])) {
        return count($_SESSION['guest_wishlist'] ?? []);
    }
    $db = Database::getConnection();
    if (!$db) return 0;

    $stmt = $db->prepare("SELECT COUNT(*) as total FROM wishlist WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return (int)($stmt->fetch()['total'] ?? 0);
}

/**
 * Render Neo-Brutalist Product Card HTML
 */
function render_product_card(array $p, string $extraClass = ''): string {
    $price = (float)$p['price'];
    $discountPrice = !empty($p['discount_price']) ? (float)$p['discount_price'] : null;
    $hasDiscount = $discountPrice !== null && $discountPrice < $price;
    $currentPrice = $hasDiscount ? $discountPrice : $price;
    $discountPercent = $hasDiscount ? calculate_discount_percent($price, $discountPrice) : 0;
    
    $badgeText = !empty($p['badge_text']) ? $p['badge_text'] : ($hasDiscount ? "-{$discountPercent}%" : 'NEW DROP');
    $badgeColor = !empty($p['badge_color']) ? $p['badge_color'] : 'lime';
    
    $inStock = (int)($p['stock'] ?? 0) > 0;
    $productUrl = BASE_URL . '/product.php?slug=' . urlencode($p['slug']);
    
    $imageUrl = !empty($p['image']) ? BASE_URL . '/' . ltrim($p['image'], '/') : BASE_URL . '/assets/images/products/stark-luma.svg';
    $energyScore = (int)($p['energy_score'] ?? 85);
    $power = (int)($p['power_consumption'] ?? 15);
    $energyBadge = render_energy_badge($energyScore, $power);
    $starsHtml = render_stars((float)($p['rating'] ?? 5.0), (int)($p['review_count'] ?? 0));

    return "
    <article class='stark-card product-card {$extraClass}' data-product-id='{$p['id']}' data-category-id='{$p['category_id']}'>
        <div class='card-header'>
            <span class='stark-badge badge-{$badgeColor}'>{$badgeText}</span>
            {$energyBadge}
        </div>
        <div class='card-media'>
            <a href='{$productUrl}' class='media-link' aria-label='View {$p['name']}'>
                <img src='{$imageUrl}' alt='" . e($p['name']) . "' class='product-thumb' loading='lazy'>
            </a>
            <div class='media-overlay-actions'>
                <button type='button' class='btn-action btn-quick-view' data-product-id='{$p['id']}' title='Quick View'>
                    <span>👁 QUICK VIEW</span>
                </button>
                <button type='button' class='btn-action btn-wishlist-toggle' data-product-id='{$p['id']}' title='Add to Wishlist'>
                    <span>♡</span>
                </button>
            </div>
        </div>
        <div class='card-body'>
            <div class='category-tag'>" . e($p['category_name'] ?? 'STARK//TECH') . "</div>
            <h3 class='product-title'>
                <a href='{$productUrl}'>" . e($p['name']) . "</a>
            </h3>
            <p class='product-short-desc'>" . e($p['short_desc'] ?? '') . "</p>
            {$starsHtml}
            <div class='card-footer'>
                <div class='price-block'>
                    <span class='price-current'>" . format_price($currentPrice) . "</span>
                    " . ($hasDiscount ? "<span class='price-original'>" . format_price($price) . "</span>" : "") . "
                </div>
                " . ($inStock ? "
                <button type='button' class='btn-stark btn-add-to-cart' data-product-id='{$p['id']}'>
                    <span class='btn-text'>ADD +</span>
                    <span class='btn-icon'>⚡</span>
                </button>
                " : "
                <button type='button' class='btn-stark btn-disabled' disabled>
                    <span class='btn-text'>SOLD OUT</span>
                </button>
                ") . "
            </div>
        </div>
    </article>";
}
