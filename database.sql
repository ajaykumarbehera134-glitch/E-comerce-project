-- ==========================================================
-- STARK TECHNOLOGIES — E-COMMERCE DATABASE SCHEMA & SEED
-- Platform: STARK//HOME | Tagline: POWER THE FUTURE.
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `stark_technologies` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `stark_technologies`;

-- 1. USERS TABLE
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `wishlist`;
DROP TABLE IF EXISTS `cart`;
DROP TABLE IF EXISTS `addresses`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('customer', 'admin') DEFAULT 'customer',
    `phone` VARCHAR(20) NULL,
    `avatar` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. CATEGORIES TABLE
CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `icon` VARCHAR(50) DEFAULT 'zap',
    `badge` VARCHAR(50) DEFAULT 'TECH',
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. PRODUCTS TABLE
CREATE TABLE `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(150) NOT NULL UNIQUE,
    `sku` VARCHAR(50) NOT NULL UNIQUE,
    `category_id` INT NOT NULL,
    `tagline` VARCHAR(255) NULL,
    `description` TEXT NOT NULL,
    `short_desc` VARCHAR(255) NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    `discount_price` DECIMAL(10, 2) NULL,
    `stock` INT NOT NULL DEFAULT 10,
    `rating` DECIMAL(3, 2) DEFAULT 5.00,
    `review_count` INT DEFAULT 0,
    `power_consumption` INT NOT NULL COMMENT 'Power in Watts',
    `energy_score` INT NOT NULL DEFAULT 85 COMMENT 'Energy score 0-100',
    `voltage` VARCHAR(50) DEFAULT '220-240V ~ 50Hz',
    `dimensions` VARCHAR(100) DEFAULT 'Compact',
    `weight` VARCHAR(50) DEFAULT '1.2 kg',
    `features` TEXT NULL COMMENT 'JSON or newline separated features',
    `specs` TEXT NULL COMMENT 'JSON key-values of tech specifications',
    `vibes` VARCHAR(255) DEFAULT 'GAMER,STUDY MODE' COMMENT 'Comma-separated vibe tags',
    `image` VARCHAR(255) NOT NULL,
    `is_featured` TINYINT(1) DEFAULT 0,
    `is_drop` TINYINT(1) DEFAULT 0,
    `drop_ends_at` DATETIME NULL,
    `badge_text` VARCHAR(50) DEFAULT 'NEW DROP',
    `badge_color` VARCHAR(30) DEFAULT 'lime',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. PRODUCT IMAGES TABLE
CREATE TABLE `product_images` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `image_url` VARCHAR(255) NOT NULL,
    `is_primary` TINYINT(1) DEFAULT 0,
    `sort_order` INT DEFAULT 0,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. ADDRESSES TABLE
CREATE TABLE `addresses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `address_line1` VARCHAR(255) NOT NULL,
    `address_line2` VARCHAR(255) NULL,
    `city` VARCHAR(100) NOT NULL,
    `state` VARCHAR(100) NOT NULL,
    `postal_code` VARCHAR(20) NOT NULL,
    `is_default` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. CART TABLE
CREATE TABLE `cart` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `session_id` VARCHAR(100) NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. WISHLIST TABLE
CREATE TABLE `wishlist` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_user_product` (`user_id`, `product_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. ORDERS TABLE
CREATE TABLE `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(50) NOT NULL UNIQUE,
    `user_id` INT NULL,
    `customer_name` VARCHAR(100) NOT NULL,
    `customer_email` VARCHAR(150) NOT NULL,
    `customer_phone` VARCHAR(20) NOT NULL,
    `shipping_address` TEXT NOT NULL,
    `payment_method` ENUM('cod', 'upi_demo', 'card_demo') DEFAULT 'upi_demo',
    `payment_status` ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
    `order_status` ENUM('PROCESSING', 'CONFIRMED', 'SHIPPED', 'DELIVERED') DEFAULT 'PROCESSING',
    `subtotal` DECIMAL(10, 2) NOT NULL,
    `discount` DECIMAL(10, 2) DEFAULT 0.00,
    `delivery_fee` DECIMAL(10, 2) DEFAULT 0.00,
    `total_amount` DECIMAL(10, 2) NOT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. ORDER ITEMS TABLE
CREATE TABLE `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `product_id` INT NULL,
    `product_name` VARCHAR(150) NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    `quantity` INT NOT NULL,
    `total` DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 10. REVIEWS TABLE
CREATE TABLE `reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `user_id` INT NULL,
    `user_name` VARCHAR(100) NOT NULL,
    `rating` INT NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
    `title` VARCHAR(150) NOT NULL,
    `comment` TEXT NOT NULL,
    `status` ENUM('approved', 'pending') DEFAULT 'approved',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 11. COUPONS TABLE
CREATE TABLE `coupons` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `discount_percent` INT NOT NULL,
    `max_discount` DECIMAL(10, 2) DEFAULT 1000.00,
    `min_order` DECIMAL(10, 2) DEFAULT 500.00,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ==========================================================
-- SEED DATA
-- ==========================================================

-- USERS (Default password: password_hash('stark2026', PASSWORD_DEFAULT))
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `phone`) VALUES
(1, 'Stark Admin', 'admin@stark.tech', '$2y$10$w6M6YgG18i.6G.wL3jO47.rVd1o2h9eTf5pL0tKx7pB7Kx5jXq7qK', 'admin', '+91 98765 43210'),
(2, 'Alex Rivera', 'alex@example.com', '$2y$10$w6M6YgG18i.6G.wL3jO47.rVd1o2h9eTf5pL0tKx7pB7Kx5jXq7qK', 'customer', '+91 98765 12345'),
(3, 'Maya Chen', 'maya@example.com', '$2y$10$w6M6YgG18i.6G.wL3jO47.rVd1o2h9eTf5pL0tKx7pB7Kx5jXq7qK', 'customer', '+91 98765 67890');

-- CATEGORIES
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon`, `badge`, `sort_order`) VALUES
(1, 'DESK//TECH', 'desk-tech', 'RGB lighting, precision light bars, ultra-quiet desk turbines, and compact modular power hubs.', 'monitor', 'DESK', 1),
(2, 'KITCHEN//TECH', 'kitchen-tech', 'High-efficiency thermal extraction coffee gear, vortex air fryers, induction cookers, and USB blenders.', 'coffee', 'KITCHEN', 2),
(3, 'ROOM//ENERGY', 'room-energy', 'Atmospheric RGB audio, dynamic smart lighting, mini coolers, and space-transforming electronics.', 'zap', 'ROOM', 3),
(4, 'COMFORT//TECH', 'comfort-tech', 'High-velocity negative-ion hair dryers, personal micro-climate fans, and sonic personal care appliances.', 'wind', 'COMFORT', 4),
(5, 'SMART//LIFE', 'smart-life', 'Connected micro-appliances, sonic wellness tech, GaN power distribution, and multi-mode devices.', 'cpu', 'SMART', 5);

-- PRODUCTS (15 Comprehensive Realistic Appliances)
INSERT INTO `products` (`id`, `name`, `slug`, `sku`, `category_id`, `tagline`, `description`, `short_desc`, `price`, `discount_price`, `stock`, `rating`, `review_count`, `power_consumption`, `energy_score`, `voltage`, `dimensions`, `weight`, `features`, `specs`, `vibes`, `image`, `is_featured`, `is_drop`, `drop_ends_at`, `badge_text`, `badge_color`) VALUES
(1, 'STARK LUMA', 'stark-luma', 'STK-LUM-01', 1, 'LIGHT DIFFERENT.', 
'The STARK LUMA is an architectural-grade RGB desk lamp designed for extreme focus and aesthetic dominance. Featuring 16 million colors, 1200 Lumens of CRI>95 daylight-accurate illumination, capacitive touch sliders, and STARK//SYNC wireless app integration. Engineered with aerospace anodized aluminum and zero-flicker optical diffusers to eliminate eye strain during long gaming or coding marathons.', 
'Smart architectural RGB desk lamp with 1200 Lumens CRI>95 illumination & capacitive touch.', 
3499.00, 2799.00, 24, 4.95, 128, 12, 92, '100-240V ~ 50/60Hz', '420 x 140 x 480 mm', '1.15 kg', 
'1200 Lumens Daylight Tunable (2700K - 6500K)\n16M RGB Reactive Backlight with Music Sync\nZero-Flicker DC Optical Shield\nCapacitive Cyber Glide Dimmer Bar\nSTARK//SYNC App & Smart Home Integration', 
'{"Power":"12 Watts","Lumens":"1200 LM","CRI":">95 Ra","Connectivity":"Wi-Fi 2.4GHz + Bluetooth 5.2 LE","Control":"Capacitive Touch Slider + App","Material":"Anodized Aerospace Aluminum","Cable Length":"1.8m Braided USB-C"}', 
'GAMER,STUDY MODE,NIGHT OWL,MINIMAL', 'assets/images/products/stark-luma.svg', 1, 1, DATE_ADD(NOW(), INTERVAL 3 DAY), 'NEW DROP', 'lime'),

(2, 'STARK BREEZE', 'stark-breeze', 'STK-BRZ-02', 3, 'TURBO CHARGED AIRFLOW.', 
'Engineered with twin counter-rotating turbine impellers, the STARK BREEZE delivers focused aerodynamic air circulation up to 7 meters while operating at a whisper-quiet 22dB. Features 5-speed digital magnetic control, natural vortex wind emulation, 90° oscillation, and ambient base glow.', 
'Whisper-quiet twin turbine air circulator with aerodynamic vortex throw.', 
2499.00, 1999.00, 18, 4.88, 94, 24, 88, '220-240V ~ 50Hz', '220 x 210 x 310 mm', '1.45 kg', 
'Dual Counter-Rotating Turbine Blades\nUltra-Quiet Magnetic Brushless DC Motor (22dB)\n5-Speed Fluid Vortex Air Throw (up to 7m)\n90° Multi-Axis Motorized Oscillation\nSoft Ambient Neon Undercarriage Glow', 
'{"Power":"24 Watts","Noise Level":"22 dB (Quiet Mode)","Speed Levels":"5 Speeds + Natural Wind","Air Throw":"7.2 Meters","Oscillation":"90° Horizontal, 45° Tilt","Motor":"Brushless DC Magnetic"}', 
'STUDY MODE,GAMER,MINIMAL,ROOM SETUP', 'assets/images/products/stark-breeze.svg', 1, 0, NULL, 'HOT PICK', 'cyan'),

(3, 'STARK BREW', 'stark-brew', 'STK-BRW-03', 2, 'PRECISION THERMAL EXTRACTION.', 
'Elevate your daily ritual with STARK BREW. A compact, cyber-engineered pour-over precision coffee maker with PID micro-temperature regulation (92°C - 96°C) and pulsed thermal extraction. Brews a golden-ratio single cup in under 180 seconds into an included double-wall stainless travel tumbler.', 
'Portable precision coffee maker with PID micro-temp extraction & insulated tumbler.', 
4999.00, 3999.00, 15, 4.92, 112, 650, 85, '220-240V ~ 50Hz', '165 x 135 x 280 mm', '1.80 kg', 
'PID Precision Thermal Control (93°C Extraction)\nPulsed Showerhead for Uniform Extraction\nDouble-Wall Vacuum 380ml Tumbler Included\nWashable Titanium-Coated Permanent Micro-Filter\nOne-Touch Instant 180s Flash Brew', 
'{"Power":"650 Watts","Capacity":"380 ml (12.8 oz)","Brew Time":"180 Seconds","Filter":"Titanium Permanent Micro-Mesh","Temperature":"93°C ± 0.5°C","Auto Shutoff":"Yes (Immediate)"}', 
'COFFEE CORE,STUDY MODE,MINIMAL', 'assets/images/products/stark-brew.svg', 1, 1, DATE_ADD(NOW(), INTERVAL 2 DAY), 'STARK PICK', 'yellow'),

(4, 'STARK CRISP', 'stark-crisp', 'STK-CSP-04', 2, 'CRISP WITHOUT COMPROMISE.', 
'Compact 3.2L high-velocity vortex air fryer designed for modern studio apartments and dorm setups. Features 360° thermo-cyclone rapid heating up to 200°C with 85% less energy than standard ovens. Equipped with a matte OLED digital HUD and 8 one-touch Gen-Z meal presets.', 
'Compact 3.2L 360° vortex air fryer with OLED digital HUD & rapid heating.', 
5999.00, 4499.00, 12, 4.89, 86, 1200, 84, '220-240V ~ 50Hz', '240 x 240 x 300 mm', '3.10 kg', 
'360° Cyclone Air Crisp Circulation\nOLED Cyber Matrix Control Interface\n8 Smart Presets: Fries, Wings, Veggies, Reheat & more\nCeramic Non-Stick PFAS-Free Basket\nAuto-Pause Safety Sensor', 
'{"Power":"1200 Watts","Capacity":"3.2 Liters","Temp Range":"80°C - 200°C","Timer":"1 - 60 Mins","Display":"High-Contrast OLED Matrix","Coating":"PFAS-Free Non-Stick Ceramic"}', 
'COFFEE CORE,PARTY MODE,KITCHEN', 'assets/images/products/stark-crisp.svg', 1, 0, NULL, 'LIMITED', 'pink'),

(5, 'STARK BEAT', 'stark-beat', 'STK-BAT-05', 3, 'PUMP PURE FREQUENCY.', 
'Dual 48mm neodymium drivers paired with dual passive bass radiators pumping 18W RMS high-fidelity sound. Features a dynamic 360° RGB visualizer with 7 beat-reactive lighting modes, IPX7 waterproof silicone chassis, and up to 24 hours of nonstop playback with USB-C fast charge.', 
'18W RMS Bluetooth speaker with 360° RGB sound visualizer & IPX7 waterproof chassis.', 
2999.00, 2299.00, 30, 4.96, 210, 18, 94, '5V = 2A (USB-C)', '85 x 85 x 195 mm', '0.62 kg', 
'18W RMS High-Excursion Acoustic Drivers\n360° Neo-Pixel Music Spectrum Visualizer\nIPX7 Waterproof & Shock-Absorbent Exo-Skeleton\n24-Hour Battery Life with 5200mAh Cell\nTWS Dual-Speaker Wireless Stereo Pairing', 
'{"Power":"18W RMS (25W Peak)","Frequency Response":"55Hz - 20kHz","Bluetooth":"v5.3 with AAC/SBC","Battery":"5200mAh (Up to 24 Hours)","Waterproof":"IPX7 Submersible","RGB Modes":"7 Audio-Reactive Patterns"}', 
'GAMER,PARTY MODE,NIGHT OWL', 'assets/images/products/stark-beat.svg', 1, 1, DATE_ADD(NOW(), INTERVAL 5 DAY), 'DROP 001', 'lime'),

(6, 'STARK GLOW', 'stark-glow', 'STK-GLW-06', 1, 'ZERO GLARE. PURE IMMERSION.', 
'Asymmetric optical light bar that mounts onto any curved or flat monitor in seconds. Illuminates your desk workspace without reflecting off the screen surface. Equipped with dual-zone lighting: forward high-CRI white light plus rear ambient RGB gaming aura, controlled via wireless desktop puck.', 
'Asymmetric monitor LED light bar with wireless desktop control puck & rear RGB.', 
2999.00, 2399.00, 20, 4.91, 145, 8, 96, '5V = 2A (USB-C)', '460 x 22 x 20 mm', '0.48 kg', 
'Asymmetric Optical Anti-Glare Reflection Cut\nDual-Zone: Front Workspace + Rear RGB Ambient Glow\nWireless 2.4GHz Rotary Puck Controller\nRa>97 Studio Grade Color Accuracy\nFits Monitors from 10mm to 55mm Thickness', 
'{"Power":"8 Watts","Lumens":"800 LM","Color Temp":"2700K - 6500K Stepless","CRI":">97 Ra","Controller":"Wireless 2.4GHz Rotary Dial","Mount":"Weighted Counterbalance Clamp"}', 
'GAMER,STUDY MODE,MINIMAL', 'assets/images/products/stark-glow.svg', 1, 0, NULL, 'TRENDING', 'cyan'),

(7, 'STARK BLEND', 'stark-blend', 'STK-BLN-07', 2, 'POWER ON THE GO.', 
'High-RPM portable USB-C rechargeable blender built with an aircraft-grade 6-blade 3D titanium cutter spinning at 22,000 RPM. Crushes ice and frozen fruit in 30 seconds. Features a shatterproof Tritan BPA-free 450ml sports bottle with magnetic safety lock and neon carry strap.', 
'High-RPM portable USB-C blender with 6-blade 3D titanium cutter & Tritan flask.', 
1999.00, 1499.00, 35, 4.84, 98, 60, 90, '7.4V = (USB-C 5V/2A)', '80 x 80 x 240 mm', '0.52 kg', 
'22,000 RPM High-Torque Pure Copper Motor\n6-Blade 3D Titanium Serrated Cutter\n450ml Impact-Resistant Tritan Flask\nMagnetic Sensor Safety Interlock\n15+ Blends per Full USB-C Charge', 
'{"Power":"60 Watts (22,000 RPM)","Battery":"4000mAh Dual-Cell","Capacity":"450 ml","Blades":"SUS304 Titanium-Plated 6-Blade","Charging":"USB-C Fast Charge (2 hrs)","Safety":"Magnetic Induction Lock"}', 
'COFFEE CORE,PARTY MODE,MINIMAL', 'assets/images/products/stark-blend.svg', 0, 0, NULL, 'HOT', 'pink'),

(8, 'STARK FROTH', 'stark-froth', 'STK-FRT-08', 2, 'SILKY MICROFOAM IN 15S.', 
'Professional-grade handheld electric milk frother with 3 adjustable speed gears (8,000 / 10,000 / 12,000 RPM). Comes with dual interchangeable stainless whisks for velvet latte microfoam, matcha whisking, and protein shakes. Rechargeable via USB-C with charging dock.', 
'3-speed electric handheld milk & matcha frother with USB-C stand dock.', 
1299.00, 899.00, 40, 4.87, 76, 15, 95, '5V = 1A (USB-C)', '30 x 30 x 290 mm', '0.22 kg', 
'3 Digital Speed Modes (8k, 10k, 12k RPM)\nDual Whisk Attachments: Balloon & Spring Spiral\nUSB-C Charging Base Stand Included\nUltra-Quiet Operation < 30dB\nFood-Grade 304 Stainless Steel Shaft', 
'{"Power":"15 Watts","Speeds":"8000 / 10000 / 12000 RPM","Battery":"1200mAh Li-ion","Recharge":"USB-C Stand Dock","Attachments":"Spring Frother + Balloon Whisk"}', 
'COFFEE CORE,MINIMAL,STUDY MODE', 'assets/images/products/stark-froth.svg', 0, 0, NULL, 'DEAL', 'yellow'),

(9, 'STARK HEAT', 'stark-heat', 'STK-HET-09', 2, 'ULTRA-SLIM INDUCTION PRECISION.', 
'Futuristic 23mm ultra-thin single induction cooktop with full-surface black crystal glass and an intuitive rotary OLED dial. Offers 9 power levels up to 1800W and low-temperature continuous simmering (40°C - 100°C) with 95% thermal transfer efficiency.', 
'Ultra-slim 23mm smart induction cooktop with OLED rotary dial & 9 power stages.', 
4499.00, 3599.00, 14, 4.90, 68, 1800, 87, '220-240V ~ 50Hz', '290 x 280 x 23 mm', '2.10 kg', 
'23mm Ultra-Slim Profile with Unibody Crystal Glass\nOLED Central Dial with 9 Precise Power Levels\nContinuous Low-Temp Micro-Simmer (40°C - 100°C)\n95% High-Efficiency Electromagnetic Induction\nDual-Turbine Low-Noise Cooling Ducts', 
'{"Power":"1800 Watts","Thickness":"23 mm","Surface":"Microcrystalline Explosion-Proof Glass","Control":"Tactile OLED Rotary Encoder","Timer":"1 to 180 Mins","Safety":"Auto Pan Detection + Overheat Cutoff"}', 
'COFFEE CORE,MINIMAL,KITCHEN', 'assets/images/products/stark-heat.svg', 1, 0, NULL, 'PREMIUM', 'lime'),

(10, 'STARK FLOW', 'stark-flow', 'STK-FLW-10', 2, 'AERODYNAMIC GOOSENECK PRECISION.', 
'Cyber-minimalist 0.9L gooseneck electric kettle built for precision pour-over extraction. Features Strix PID temperature controller with 1°C precision (40°C - 100°C), illuminated base LED display, 60-minute active heat hold, and a counterbalance handle for effortless water flow.', 
'Precision gooseneck electric kettle with Strix PID 1°C temp hold & LED base.', 
3799.00, 2999.00, 19, 4.93, 89, 1000, 89, '220-240V ~ 50Hz', '270 x 190 x 200 mm', '1.10 kg', 
'Patented Gooseneck Spout for Steady 90° Flow\nStrix PID Microcontroller with 1°C Tuning\nIntegrated Cyber Glow LED Base Display\n60-Minute Intelligent Temperature Hold\nFood-Grade 304 Stainless Interior (Zero Plastic Contact)', 
'{"Power":"1000 Watts","Capacity":"900 ml (0.9L)","Temp Range":"40°C - 100°C (1°C steps)","Controller":"Genuine British Strix PID","Hold Time":"60 Minutes","Material":"Food-Grade 304 Stainless Steel"}', 
'COFFEE CORE,STUDY MODE,MINIMAL', 'assets/images/products/stark-flow.svg', 1, 1, DATE_ADD(NOW(), INTERVAL 4 DAY), 'NEW DROP', 'cyan'),

(11, 'STARK DRY', 'stark-dry', 'STK-DRY-11', 4, '110,000 RPM IONIC SUPERSONIC.', 
'High-velocity brushless digital hair dryer generating 22m/s jet airflow. Infuses 200 million negative ions per cm³ to eradicate static frizz and seal hair cuticles in half the traditional drying time. Features 4 heat settings, 3 speed levels, and a cyber LED temperature ring.', 
'110,000 RPM brushless supersonic hair dryer with 200M negative ions & LED ring.', 
4299.00, 3299.00, 22, 4.94, 115, 1100, 86, '220-240V ~ 50Hz', '190 x 70 x 230 mm', '0.43 kg', 
'110,000 RPM Supersonic Brushless Motor (22 m/s Airflow)\n200M Negative Ion Plasma Anti-Frizz Generator\nSmart NTC Microprocessor Temp Monitoring (100x/sec)\nReal-time LED Thermal Ring Status Light\nMagnetic 360° Concentrator Styling Nozzle Included', 
'{"Power":"1100 Watts","Motor Speed":"110,000 RPM","Air Velocity":"22 m/s","Ion Output":"200 Million/cm³","Weight":"430 grams (Ultra-Light)","Noise":"59 dB Balanced Sound"}', 
'COMFORT,MINIMAL,NIGHT OWL', 'assets/images/products/stark-dry.svg', 1, 0, NULL, 'HOT PICK', 'pink'),

(12, 'STARK CHILL', 'stark-chill', 'STK-CHL-12', 3, 'DESKTOP COLD STORAGE.', 
'Compact 4L thermoelectric personal appliance cooler designed for beverages, skincare, and snacks directly on your desk or bedroom console. Cools up to 20°C below ambient temp or heats up to 55°C. Features a mirrored tempered glass door with dimmable touch LED ring.', 
'4L personal thermoelectric desktop cooler with illuminated LED mirror door.', 
4999.00, 3899.00, 11, 4.82, 54, 45, 81, '100-240V AC / 12V DC', '190 x 260 x 280 mm', '2.40 kg', 
'4L Capacity (Holds 6 Standard 330ml Cans)\nDual Mode: Chill (20°C below ambient) / Heat (55°C)\nTouch-Dimmable Vanity LED Halo Mirror Door\nDual Power: AC Wall Plug + 12V DC Vehicle Port\nWhisper Eco-Mode at only 25dB', 
'{"Power":"45 Watts (Eco Mode 30W)","Capacity":"4 Liters","Cooling":"Up to 20°C below ambient","Heating":"Up to 55°C","Noise":"25 dB (Sleep Mode)","Door":"Tempered Mirror Glass with LED Light"}', 
'GAMER,ROOM SETUP,NIGHT OWL', 'assets/images/products/stark-chill.svg', 1, 0, NULL, 'LIMITED', 'yellow'),

(13, 'STARK PULSE', 'stark-pulse', 'STK-PLS-13', 5, 'SONIC CLEANING FREQUENCY.', 
'High-vibration sonic electric toothbrush delivering 42,000 micro-vibrations per minute with DuPont diamond bristles. Features 5 personalized brushing modes (Clean, White, Polish, Sensitive, Massage), 30-second interval timers, IPX8 full submersible waterproofing, and a 90-day battery life on a single wireless charge.', 
'42,000 VPM sonic electric toothbrush with 5 modes & 90-day wireless battery.', 
1799.00, 1299.00, 45, 4.97, 160, 3, 98, '5V = 1A (Wireless Qi)', '25 x 25 x 245 mm', '0.14 kg', 
'42,000 Vibrations/Min Maglev Sonic Engine\n5 Smart Micro-Frequency Modes\n90-Day Ultra-Long Battery Life\nIPX8 Full Submersion Waterproof\nDuPont Diamond-Cut Rounded Bristles', 
'{"Power":"3 Watts","Vibrations":"42,000 VPM","Battery Life":"90 Days (2 mins 2x daily)","Waterproof":"IPX8 Rated","Charging":"Magnetic Wireless Dock","Timer":"2 Min Auto + 30s Quad-Pacer"}', 
'MINIMAL,STUDY MODE,SMART', 'assets/images/products/stark-pulse.svg', 0, 0, NULL, 'STARK PICK', 'lime'),

(14, 'STARK AIR', 'stark-air', 'STK-AIR-14', 1, 'MAGNETIC MODULAR AIRFLOW.', 
'Featherweight magnetic USB desktop turbine fan. Attaches to monitor mounts, desk frames, or stands freely on its weighted hexagonal base. Delivers focused directional airflow with stepless dial control and RGB edge lighting.', 
'Ultra-compact magnetic modular USB desk turbine fan with stepless dial.', 
1299.00, 899.00, 50, 4.85, 92, 5, 97, '5V = 1A (USB-C)', '110 x 95 x 150 mm', '0.28 kg', 
'Neodymium Magnetic Mounting Base + Desktop Stand\nStepless Rotary Flow Dial (0 - 100%)\nDual High-Pitch Aerofoil Impellers\nRGB Ambient Perimeter Accent\nUSB-C Powered (Can run off laptop or powerbank)', 
'{"Power":"5 Watts","Speed Control":"Stepless Rotary Dial","Mount":"Dual Magnetic + Weighted Stand","Interface":"USB-C Input","Noise":"< 20 dB"}', 
'GAMER,STUDY MODE,MINIMAL', 'assets/images/products/stark-air.svg', 0, 0, NULL, 'HOT', 'cyan'),

(15, 'STARK CORE', 'stark-core', 'STK-COR-15', 5, 'NEURAL POWER & DESK STATION.', 
'The nerve center of any modern setup. 140W GaN fast-charging station with 3x USB-C PD 3.1, 2x USB-A QC 4.0, integrated wireless fast-charging pad, real-time OLED wattage status monitor, and built-in ambient RGB glow. Protects all connected gear with 12-layer active thermal safety.', 
'140W GaN multi-port desk charging station with live OLED wattage telemetry HUD.', 
4499.00, 3499.00, 25, 4.98, 184, 30, 93, '100-240V ~ 50/60Hz', '130 x 110 x 42 mm', '0.56 kg', 
'140W Total GaN III Fast Power Delivery\nLive OLED Real-Time Voltage/Wattage Telemetry Display\n3x USB-C PD 3.1 (Single port up to 140W) + 2x USB-A\n15W Magnetic Wireless Charging Pad on Top\n12-Point Active AI Thermal & Surge Protection', 
'{"Power":"140W Max Output","Display":"Live Real-Time OLED Power HUD","Ports":"3x USB-C, 2x USB-A, 1x 15W Qi Wireless","Technology":"Gallium Nitride (GaN III)","Safety":"12-Layer Dynamic Thermal Shield"}', 
'GAMER,STUDY MODE,NIGHT OWL,MINIMAL', 'assets/images/products/stark-core.svg', 1, 1, DATE_ADD(NOW(), INTERVAL 6 DAY), 'STARK PICK', 'lime');

-- REVIEWS SEED DATA
INSERT INTO `reviews` (`product_id`, `user_id`, `user_name`, `rating`, `title`, `comment`, `status`) VALUES
(1, 2, 'Alex Rivera', 5, 'Insane build quality and lighting!', 'This desk lamp completely changed my setup. The touch glide slider is so satisfying and the RGB backlighting syncs with my vibe effortlessly. Zero flicker.', 'approved'),
(1, 3, 'Maya Chen', 5, 'Perfect for late night coding', 'The daylight accurate CRI is real. My eyes feel so much less fatigued after 8 hours of work. Worth every single rupee.', 'approved'),
(3, 2, 'Alex Rivera', 5, 'Best pour-over machine for mornings', 'Brews a proper thermal cup in exactly 3 minutes. The included travel tumbler is genuinely vacuum sealed. Big win.', 'approved'),
(4, 3, 'Maya Chen', 5, 'Compact and powerful air fryer', 'Fits nicely on my small counter. The OLED display looks super futuristic and fries come out ultra crispy with barely any oil.', 'approved'),
(5, 2, 'Alex Rivera', 5, 'Bass hits way above its weight', 'The 360 visualizer turns my room into a mini festival. 24 hour battery easily held up during our weekend hangout.', 'approved'),
(6, 3, 'Maya Chen', 5, 'Cleanest screen bar on the market', 'Zero glare on my 27 inch monitor and the wireless puck dial feels weighty and premium. The rear RGB backlight gives a sick wall wash.', 'approved'),
(15, 2, 'Alex Rivera', 5, 'The OLED wattage screen is addictive', 'Seeing the exact watts drawn by my laptop and phone in real time is so cool. Powers my entire desk without getting hot.', 'approved');

-- COUPONS SEED DATA
INSERT INTO `coupons` (`code`, `discount_percent`, `max_discount`, `min_order`, `is_active`) VALUES
('STARK20', 20, 1500.00, 2000.00, 1),
('GENZ10', 10, 800.00, 1000.00, 1),
('POWERUP', 15, 1200.00, 1500.00, 1);

-- DEMO ORDERS
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `shipping_address`, `payment_method`, `payment_status`, `order_status`, `subtotal`, `discount`, `delivery_fee`, `total_amount`) VALUES
(1, 'STK-2026-00124', 2, 'Alex Rivera', 'alex@example.com', '+91 98765 12345', 'Flat 402, Cyber Tower A, Hitech City, Hyderabad, 500081', 'upi_demo', 'completed', 'CONFIRMED', 5098.00, 1019.60, 0.00, 4078.40),
(2, 'STK-2026-00125', 3, 'Maya Chen', 'maya@example.com', '+91 98765 67890', '12B Silicon Avenue, Indiranagar, Bangalore, 560038', 'card_demo', 'completed', 'SHIPPED', 3499.00, 349.90, 0.00, 3149.10);

INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `price`, `quantity`, `total`) VALUES
(1, 1, 'STARK LUMA', 2799.00, 1, 2799.00),
(1, 5, 'STARK BEAT', 2299.00, 1, 2299.00),
(2, 15, 'STARK CORE', 3499.00, 1, 3499.00);
