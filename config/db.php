<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * Bluehost MySQL Database Configuration
 */

// Prevent multiple includes
if (defined('PONTPONT_DB_CONFIG_LOADED')) {
    return;
}
define('PONTPONT_DB_CONFIG_LOADED', true);

// Start session if not started (can be skipped for static/crawler endpoints like sitemap.php)
if (!defined('PONTPONT_SKIP_SESSION') && session_status() === PHP_SESSION_NONE) {
    // 7 days session lifetime with secure cookie settings
    ini_set('session.cookie_lifetime', 604800);
    ini_set('session.gc_maxlifetime', 604800);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
               || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
               || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    if ($isHttps) {
        ini_set('session.cookie_secure', 1);
    }
    ini_set('session.cookie_samesite', 'Lax');

    session_start();
}

// ============================================================
// BLUEHOST DATABASE SETTINGS (Bluehost cPanel Database အချက်အလက်များ)
// ============================================================
// Bluehost cPanel > MySQL Databases တွင် ဖန်တီးထားသော အချက်အလက်များကို ဖြည့်ပါ။
// Bluehost shared hosting တွင် Host သည် ပုံမှန်အားဖြင့် 'localhost' ဖြစ်ပါသည်။
// Database Name နှင့် User တွင် cPanel prefix (ဥပမာ- 'myusername_pontpont') ပါဝင်တတ်ပါသည်။

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'fgkijemy_pontpont');
define('DB_USER', getenv('DB_USER') ?: 'fgkijemy_WPufm');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : ')Hm?{qxauzp3ces=');
define('DB_CHARSET', 'utf8mb4');

// Secret key for HMAC token signing (can be customized)
define('APP_SECRET_KEY', getenv('APP_SECRET_KEY') ?: '6b2cd5e9e97a11a0915621128fdd2a45721c9935f715eceab354ade9905d973d');

/**
 * Automatically update database schema with new tables and columns if missing
 */
function ensureSchemaUpdated($pdo) {
    static $checked = false;
    if ($checked) return;
    $checked = true;
    try {
        // 1. Ensure paymentSlip, slip verification columns, and couponCode exist in orders table
        $colStmt = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'paymentSlip'");
        if (!$colStmt->fetch()) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `paymentSlip` VARCHAR(255) DEFAULT NULL AFTER `transactionRef`");
        }
        $colSlipStatus = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'slipStatus'");
        if (!$colSlipStatus->fetch()) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `slipStatus` VARCHAR(30) DEFAULT NULL AFTER `paymentSlip`");
        }
        $colSlipVerifiedBy = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'slipVerifiedBy'");
        if (!$colSlipVerifiedBy->fetch()) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `slipVerifiedBy` VARCHAR(100) DEFAULT NULL AFTER `slipStatus`");
        }
        $colSlipVerifiedAt = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'slipVerifiedAt'");
        if (!$colSlipVerifiedAt->fetch()) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `slipVerifiedAt` VARCHAR(50) DEFAULT NULL AFTER `slipVerifiedBy`");
        }
        $colSlipNote = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'slipNote'");
        if (!$colSlipNote->fetch()) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `slipNote` VARCHAR(255) DEFAULT NULL AFTER `slipVerifiedAt`");
        }
        $colStmt2 = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'couponCode'");
        if (!$colStmt2->fetch()) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `couponCode` VARCHAR(50) DEFAULT NULL AFTER `paymentSlip`");
        }

        // 1b. Ensure avatar and facebookId columns exist in users table
        $colAvatar = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'avatar'")->fetch();
        if (!$colAvatar) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `avatar` VARCHAR(500) DEFAULT NULL AFTER `address`");
        } elseif (stripos((string)($colAvatar['Type'] ?? ''), 'varchar(255)') !== false) {
            $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `avatar` VARCHAR(500) DEFAULT NULL");
        }
        $colFbId = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'facebookId'");
        if (!$colFbId->fetch()) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `facebookId` VARCHAR(100) DEFAULT NULL AFTER `avatar`, ADD INDEX `idx_users_fb_id` (`facebookId`)");
        }
        $colLastActive = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'lastActiveAt'");
        if (!$colLastActive->fetch()) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `lastActiveAt` VARCHAR(40) DEFAULT NULL AFTER `avatar`");
        }
        $colIsBanned = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'isBanned'");
        if (!$colIsBanned->fetch()) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `isBanned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `lastActiveAt`");
        }
        $colBanReason = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'banReason'");
        if (!$colBanReason->fetch()) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `banReason` VARCHAR(255) DEFAULT NULL AFTER `isBanned`");
        }
        $colBannedAt = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'bannedAt'");
        if (!$colBannedAt->fetch()) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `bannedAt` VARCHAR(40) DEFAULT NULL AFTER `banReason`");
        }
        $colMutedUntil = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'mutedUntil'");
        if (!$colMutedUntil->fetch()) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `mutedUntil` VARCHAR(40) DEFAULT NULL AFTER `bannedAt`");
        }

        // 1c. Ensure productCode, newProductCode, outOfStock and isPromotion columns exist in products table
        $colProdCode = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'productCode'")->fetch();
        if (!$colProdCode) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `productCode` VARCHAR(500) DEFAULT NULL AFTER `id`");
        } elseif (stripos((string)($colProdCode['Type'] ?? ''), 'varchar(100)') !== false || stripos((string)($colProdCode['Type'] ?? ''), 'varchar(255)') !== false) {
            $pdo->exec("ALTER TABLE `products` MODIFY COLUMN `productCode` VARCHAR(500) DEFAULT NULL");
        }
        $colNewProdCode = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'newProductCode'");
        if (!$colNewProdCode->fetch()) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `newProductCode` TEXT DEFAULT NULL AFTER `productCode`");
        }
        $colOutOfStock = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'outOfStock'");
        if (!$colOutOfStock->fetch()) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `outOfStock` TINYINT(1) NOT NULL DEFAULT 0 AFTER `stock`");
            $pdo->exec("UPDATE `products` SET `outOfStock` = 1 WHERE `stock` <= 0");
        }
        $colIsPromo = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'isPromotion'");
        if (!$colIsPromo->fetch()) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `isPromotion` TINYINT(1) NOT NULL DEFAULT 0 AFTER `outOfStock`");
        }
        $colPromoEnd = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'promotionEndDate'");
        if (!$colPromoEnd->fetch()) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `promotionEndDate` VARCHAR(30) DEFAULT NULL AFTER `isPromotion`");
        }
        $colHidePrice = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'hidePrice'");
        if (!$colHidePrice->fetch()) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `hidePrice` TINYINT(1) NOT NULL DEFAULT 0 AFTER `promotionEndDate`");
        }
        $colHoverVideo = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'hoverVideo'");
        if (!$colHoverVideo->fetch()) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `hoverVideo` VARCHAR(500) DEFAULT NULL AFTER `image`");
        }
        $colProdCreated = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'createdAt'");
        if (!$colProdCreated->fetch()) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `createdAt` VARCHAR(50) DEFAULT NULL AFTER `sortOrder`");
        }
        $colProdUpdated = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'updatedAt'");
        if (!$colProdUpdated->fetch()) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `updatedAt` VARCHAR(50) DEFAULT NULL AFTER `createdAt`");
        }
        $colProdUpdatedBy = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'updatedBy'");
        if (!$colProdUpdatedBy->fetch()) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `updatedBy` VARCHAR(100) DEFAULT NULL AFTER `updatedAt`");
        }
        $colProdLastAction = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'lastAction'");
        if (!$colProdLastAction->fetch()) {
            $pdo->exec("ALTER TABLE `products` ADD COLUMN `lastAction` VARCHAR(20) DEFAULT NULL AFTER `updatedBy`");
        }

        // 1d. Ensure product_records table exists (Daily product upload/edit record log)
        $pdo->exec("CREATE TABLE IF NOT EXISTS `product_records` (
            `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `productId` VARCHAR(50) NOT NULL,
            `productCode` VARCHAR(255) DEFAULT NULL,
            `nameEn` VARCHAR(255) NOT NULL,
            `nameMm` VARCHAR(255) NOT NULL,
            `category` VARCHAR(50) NOT NULL,
            `categoryMm` VARCHAR(100) DEFAULT NULL,
            `price` INT NOT NULL DEFAULT 0,
            `image` TEXT NOT NULL,
            `hasUploadedImage` TINYINT(1) NOT NULL DEFAULT 0,
            `actionType` VARCHAR(20) NOT NULL DEFAULT 'added',
            `recordDate` VARCHAR(10) NOT NULL,
            `actorName` VARCHAR(100) DEFAULT NULL,
            `actorEmail` VARCHAR(150) DEFAULT NULL,
            `createdAt` VARCHAR(50) NOT NULL,
            UNIQUE KEY `uniq_pr_product_date` (`productId`, `recordDate`),
            INDEX `idx_pr_date` (`recordDate`),
            INDEX `idx_pr_product` (`productId`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 1e. One-time smart backfill for previously uploaded products (extracts timestamp from uploaded image filenames or filemtime)
        try {
            $bfStmt = $pdo->prepare("SELECT `value` FROM `settings` WHERE `key` = 'product_records_backfilled_v1' LIMIT 1");
            $bfStmt->execute();
            if ($bfStmt->fetchColumn() !== '1') {
                $pRows = $pdo->query("SELECT id, productCode, nameEn, nameMm, category, categoryMm, price, image, colorsJson, createdAt, updatedAt FROM products")->fetchAll(PDO::FETCH_ASSOC);
                $updProdTs = $pdo->prepare("UPDATE products SET createdAt = COALESCE(createdAt, ?), updatedAt = COALESCE(updatedAt, ?), lastAction = COALESCE(lastAction, ?) WHERE id = ?");
                $insRec = $pdo->prepare("INSERT IGNORE INTO product_records (productId, productCode, nameEn, nameMm, category, categoryMm, price, image, hasUploadedImage, actionType, recordDate, actorName, actorEmail, createdAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $rootDir = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');
                $nowMax = time() + 86400;

                foreach ($pRows as $pr) {
                    $img = trim((string)($pr['image'] ?? ''));
                    $colors = json_decode((string)($pr['colorsJson'] ?? '[]'), true);
                    if (!is_array($colors)) $colors = [];

                    $imgCandidates = [];
                    if ($img !== '' && stripos($img, 'pontpont_logo.jpg') === false) {
                        $imgCandidates[] = $img;
                    }
                    foreach ($colors as $c) {
                        $cImg = trim((string)($c['image'] ?? ''));
                        if ($cImg !== '' && stripos($cImg, 'pontpont_logo.jpg') === false) {
                            $imgCandidates[] = $cImg;
                        }
                    }

                    if (empty($imgCandidates)) {
                        continue; // Placeholder logo only (unedited Excel import)
                    }

                    $bestTs = 0;
                    foreach ($imgCandidates as $cand) {
                        if (preg_match('/_(\d{10})\.(?:jpg|jpeg|png|webp|gif)(?:\?.*)?$/i', $cand, $m)) {
                            $ts = (int)$m[1];
                            if ($ts > 1600000000 && $ts <= $nowMax && $ts > $bestTs) {
                                $bestTs = $ts;
                            }
                        } elseif (strpos($cand, 'assets/uploads/') === 0) {
                            $fullPath = $rootDir . '/' . ltrim($cand, '/');
                            if (is_file($fullPath)) {
                                $mt = (int)@filemtime($fullPath);
                                if ($mt > 1600000000 && $mt <= $nowMax && $mt > $bestTs) {
                                    $bestTs = $mt;
                                }
                            }
                        }
                    }

                    if ($bestTs === 0 && preg_match('/^pp-bag-(\d{10,13})$/', (string)$pr['id'], $m)) {
                        $rawTs = (int)$m[1];
                        if ($rawTs > 9999999999) $rawTs = (int)floor($rawTs / 1000);
                        if ($rawTs > 1600000000 && $rawTs <= $nowMax) {
                            $bestTs = $rawTs;
                        }
                    }

                    if ($bestTs > 0) {
                        $isoUtc = gmdate('Y-m-d\TH:i:s\Z', $bestTs);
                        $mmDate = gmdate('Y-m-d', $bestTs + 23400);
                        $actType = (strpos((string)$pr['id'], 'pp-item-') === 0) ? 'edited' : 'added';
                        $updProdTs->execute([$isoUtc, $isoUtc, $actType, (string)$pr['id']]);
                        $insRec->execute([
                            (string)$pr['id'],
                            !empty($pr['productCode']) ? (string)$pr['productCode'] : null,
                            (string)($pr['nameEn'] ?? ''),
                            (string)($pr['nameMm'] ?? ''),
                            (string)($pr['category'] ?? ''),
                            (string)($pr['categoryMm'] ?? ''),
                            (int)($pr['price'] ?? 0),
                            $img !== '' ? $img : $imgCandidates[0],
                            1,
                            $actType,
                            $mmDate,
                            'Admin',
                            null,
                            $isoUtc
                        ]);
                    }
                }

                $pdo->exec("INSERT INTO `settings` (`key`, `value`) VALUES ('product_records_backfilled_v1', '1') ON DUPLICATE KEY UPDATE `value` = '1'");
            }
        } catch (\Throwable $bfErr) {}

        // 2. Ensure coupons table exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS `coupons` (
            `id` VARCHAR(50) NOT NULL PRIMARY KEY,
            `code` VARCHAR(50) NOT NULL UNIQUE,
            `discountType` VARCHAR(20) NOT NULL DEFAULT 'percent',
            `discountValue` INT NOT NULL,
            `minOrderAmount` INT NOT NULL DEFAULT 0,
            `usageLimit` INT NOT NULL DEFAULT 0,
            `usedCount` INT NOT NULL DEFAULT 0,
            `expiresAt` VARCHAR(50) DEFAULT NULL,
            `isActive` TINYINT(1) NOT NULL DEFAULT 1,
            `createdAt` VARCHAR(50) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Seed default coupons if none exist
        $cntCoupons = $pdo->query("SELECT COUNT(*) as c FROM coupons")->fetch();
        if ($cntCoupons && (int)$cntCoupons['c'] === 0) {
            $pdo->exec("INSERT INTO `coupons` (`id`, `code`, `discountType`, `discountValue`, `minOrderAmount`, `usageLimit`, `usedCount`, `expiresAt`, `isActive`, `createdAt`) VALUES
            ('cpn-01', 'PONTPONT10', 'percent', 10, 0, 0, 0, NULL, 1, '2026-11-23T00:00:00Z'),
            ('cpn-02', 'PONTWELCOME', 'fixed', 5000, 30000, 100, 0, NULL, 1, '2026-11-23T00:00:00Z'),
            ('cpn-03', 'VIPLUXURY', 'percent', 15, 100000, 50, 0, NULL, 1, '2026-11-23T00:00:00Z')");
        }

        // 3. Ensure chatbot_config table exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS `chatbot_config` (
          `id` INT NOT NULL PRIMARY KEY DEFAULT 1,
          `provider` VARCHAR(50) NOT NULL DEFAULT 'mock',
          `apiUrl` TEXT DEFAULT NULL,
          `region` VARCHAR(50) DEFAULT 'us-east-1',
          `apiKey` TEXT DEFAULT NULL,
          `model` VARCHAR(100) NOT NULL DEFAULT 'gemini-flash-lite-latest',
          `systemPrompt` TEXT NOT NULL,
          `botName` VARCHAR(100) NOT NULL DEFAULT 'ပုံ့ပုံ့ AI အကူအညီ',
          `welcomeMessageMm` TEXT NOT NULL,
          `welcomeMessageEn` TEXT NOT NULL,
          `enabled` TINYINT(1) NOT NULL DEFAULT 1,
          `updatedAt` VARCHAR(50) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $colRegion = $pdo->query("SHOW COLUMNS FROM `chatbot_config` LIKE 'region'");
        if (!$colRegion->fetch()) {
            $pdo->exec("ALTER TABLE `chatbot_config` ADD COLUMN `region` VARCHAR(50) DEFAULT 'us-east-1' AFTER `apiUrl`");
        }

        $cntBot = $pdo->query("SELECT COUNT(*) as c FROM chatbot_config")->fetch();
        if ($cntBot && (int)$cntBot['c'] === 0) {
            $pdo->exec("INSERT INTO `chatbot_config` (`id`, `provider`, `apiUrl`, `region`, `apiKey`, `model`, `systemPrompt`, `botName`, `welcomeMessageMm`, `welcomeMessageEn`, `enabled`, `updatedAt`) VALUES
            (1, 'mock', '', 'us-east-1', '', 'gemini-flash-lite-latest', 'You are \"Pont Pont AI\" (ပုံ့ပုံ့ AI အကူအညီ), the polite, friendly customer assistant for \"Pont Pont Handbag Shop\" (ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး) based in Mandalay, Myanmar.', 'ပုံ့ပုံ့ AI အကူအညီ', 'မင်္ဂလာပါရှင် 👋 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်။ ဘာများ ကူညီပေးရမလဲရှင်။', 'Hello! Welcome to Pont Pont Handbag Shop Mandalay.', 1, '2026-11-23T00:00:00Z')");
        }

        // 3b. Ensure marketing_plans & marketing_media tables exist for Admin AI Digital Marketing Tools
        $pdo->exec("CREATE TABLE IF NOT EXISTS `marketing_plans` (
          `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `toolType` VARCHAR(50) NOT NULL,
          `title` VARCHAR(255) NOT NULL,
          `promptSummary` TEXT DEFAULT NULL,
          `content` LONGTEXT NOT NULL,
          `model` VARCHAR(100) DEFAULT '',
          `createdBy` VARCHAR(150) DEFAULT '',
          `createdAt` VARCHAR(50) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `marketing_media` (
          `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `mediaType` VARCHAR(20) NOT NULL,
          `title` VARCHAR(255) NOT NULL,
          `prompt` TEXT NOT NULL,
          `filePath` VARCHAR(500) NOT NULL,
          `mimeType` VARCHAR(100) DEFAULT '',
          `aspectRatio` VARCHAR(20) DEFAULT '',
          `model` VARCHAR(100) DEFAULT '',
          `createdBy` VARCHAR(150) DEFAULT '',
          `createdAt` VARCHAR(50) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 4. Ensure telegram, facebook and app settings exist
        $pdo->exec("INSERT IGNORE INTO `settings` (`key`, `value`) VALUES 
            ('telegram_bot_token', ''),
            ('telegram_chat_id', ''),
            ('telegram_enabled', '0'),
            ('telegram_ai_enabled', '0'),
            ('telegram_group_cmds_enabled', '1'),
            ('telegram_webhook_secret', ''),
            ('facebook_messenger_enabled', '0'),
            ('facebook_page_access_token', ''),
            ('facebook_verify_token', 'pontpont_fb_verify_2026'),
            ('facebook_app_id', '1008552955061918'),
            ('facebook_login_config_id', ''),
            ('facebook_app_secret', ''),
            ('app_version', '1.2.0'),
            ('app_min_version', '1.0.0'),
            ('app_download_url', 'https://pontpont.com/download'),
            ('tiktok_enabled', '1'),
            ('tiktok_videos', '[]'),
            ('social_links', '[]'),
            ('seo_title', ''),
            ('seo_description', 'မန္တလေးမြို့၏ နာမည်ကျော် အမျိုးသမီးနှင့် အမျိုးသား လက်ကိုင်အိတ်၊ ဘေးလွယ်အိတ်၊ ကျောပိုးအိတ်၊ ပွဲတက်အိတ် လက်လီ/လက်ကား ရောင်းဝယ်ရေး။ မြန်မာနိုင်ငံအနှံ့ ကားဂိတ်မှ နေ့ချင်းပို့ဆောင်ပေးပါသည်။'),
            ('seo_keywords', 'Pont Pont Handbag Shop, ပုံ့ပုံ့ အိတ်ဆိုင်, မန္တလေး အိတ်ဆိုင်, လက်ကိုင်အိတ်, ဘေးလွယ်အိတ်, ကျောပိုးအိတ်, ပွဲတက်အိတ်, လက်ကားအိတ်, handbag Mandalay, wholesale bags Myanmar'),
            ('seo_og_image', ''),
            ('google_site_verification', ''),
            ('facebook_domain_verification', '')");

        // Ensure facebook_app_id uses a valid numeric App ID (replaces empty, previous App ID, or browser-autofilled email)
        $pdo->exec("UPDATE `settings` SET `value` = '1008552955061918' WHERE `key` = 'facebook_app_id' AND (`value` = '' OR `value` = '1682127363554400' OR `value` NOT REGEXP '^[0-9]+$')");

        $seedSettingsStmt = $pdo->prepare("INSERT IGNORE INTO `settings` (`key`, `value`) VALUES (?, ?)");
        $seedSettingsStmt->execute([
            'contact_phones',
            json_encode([
                ['label' => 'ပင်မဖုန်း (၁)', 'number' => '09-963000502'],
                ['label' => 'ဆိုင်ဖုန်း (၂)', 'number' => '09-750072752'],
                ['label' => 'ဆိုင်ဖုန်း (၃)', 'number' => '09-404448881'],
            ], JSON_UNESCAPED_UNICODE)
        ]);

        // 5. Ensure payment_methods table exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS `payment_methods` (
          `id` VARCHAR(50) NOT NULL PRIMARY KEY,
          `code` VARCHAR(50) NOT NULL,
          `name` VARCHAR(100) NOT NULL,
          `nameMm` VARCHAR(100) NOT NULL,
          `type` VARCHAR(30) NOT NULL DEFAULT 'transfer',
          `accountName` VARCHAR(100) DEFAULT NULL,
          `accountNumber` VARCHAR(100) DEFAULT NULL,
          `instructions` TEXT DEFAULT NULL,
          `qrCodeUrl` VARCHAR(255) DEFAULT NULL,
          `requiresSlip` TINYINT(1) NOT NULL DEFAULT 1,
          `isActive` TINYINT(1) NOT NULL DEFAULT 1,
          `sortOrder` INT NOT NULL DEFAULT 0,
          `createdAt` VARCHAR(50) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $cntPay = $pdo->query("SELECT COUNT(*) as c FROM payment_methods")->fetch();
        if ($cntPay && (int)$cntPay['c'] === 0) {
            $pdo->exec("INSERT INTO `payment_methods` (`id`, `code`, `name`, `nameMm`, `type`, `accountName`, `accountNumber`, `instructions`, `qrCodeUrl`, `requiresSlip`, `isActive`, `sortOrder`, `createdAt`) VALUES
            ('pm-kpay', 'KPay', 'KBZPay', 'KBZPay (ငွေလွှဲ)', 'transfer', 'Ma Pont Pont (မပုံ့)', '09963000502', 'KBZPay ဖြင့် ငွေလွှဲပြီးပါက ပြေစာ Screenshot တင်ပေးပါရန်', NULL, 1, 1, 1, '2026-11-23T00:00:00Z'),
            ('pm-wave', 'WavePay', 'WavePay', 'WavePay (ငွေလွှဲ)', 'transfer', 'Ma Pont Pont (မပုံ့)', '09963000502', 'WavePay ဖြင့် ငွေလွှဲပြီးပါက ပြေစာ Screenshot တင်ပေးပါရန်', NULL, 1, 1, 2, '2026-11-23T00:00:00Z'),
            ('pm-cod', 'COD', 'Cash on Delivery', 'အိမ်အရောက်ငွေချေ (COD)', 'cod', '', '', 'မန္တလေးမြို့တွင်း ပစ္စည်းရောက်မှ ငွေချေစနစ် ဖြစ်ပါသည်', NULL, 0, 1, 3, '2026-11-23T00:00:00Z'),
            ('pm-aya', 'AYAPay', 'AYA Pay / Banking', 'AYA Pay / ဘဏ်ငွေလွှဲ', 'banking', 'Daw Pont Pont', '09963000502', 'AYA Pay သို့မဟုတ် AYA Bank ဖြင့် လွှဲပေးနိုင်ပါသည်', NULL, 1, 1, 4, '2026-11-23T00:00:00Z')");
        }

        // 6. Ensure web traffic analytics tables exist
        $pdo->exec("CREATE TABLE IF NOT EXISTS `traffic_daily` (
          `visitDate` DATE NOT NULL PRIMARY KEY,
          `pageViews` INT NOT NULL DEFAULT 0,
          `uniqueVisitors` INT NOT NULL DEFAULT 0,
          `homeViews` INT NOT NULL DEFAULT 0,
          `promoViews` INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `traffic_visitors` (
          `visitDate` DATE NOT NULL,
          `visitorHash` VARCHAR(64) NOT NULL,
          `firstSeenAt` VARCHAR(50) NOT NULL,
          PRIMARY KEY (`visitDate`, `visitorHash`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 7. Ensure Facebook Meta data deletion requests log table exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS `data_deletion_requests` (
          `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `confirmation_code` VARCHAR(40) NOT NULL UNIQUE,
          `fb_user_id` VARCHAR(128) NOT NULL,
          `status` VARCHAR(30) NOT NULL DEFAULT 'completed',
          `details` TEXT DEFAULT NULL,
          `requested_at` VARCHAR(50) NOT NULL,
          `completed_at` VARCHAR(50) DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 8. Ensure AI chat history logs table exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS `ai_chat_logs` (
          `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `sessionId` VARCHAR(80) NOT NULL,
          `channel` VARCHAR(20) NOT NULL DEFAULT 'web',
          `userId` VARCHAR(50) DEFAULT NULL,
          `userName` VARCHAR(100) DEFAULT NULL,
          `userEmail` VARCHAR(150) DEFAULT NULL,
          `userMessage` TEXT NOT NULL,
          `botReply` MEDIUMTEXT NOT NULL,
          `provider` VARCHAR(50) DEFAULT NULL,
          `model` VARCHAR(100) DEFAULT NULL,
          `createdAt` VARCHAR(50) NOT NULL,
          INDEX `idx_chat_session` (`sessionId`),
          INDEX `idx_chat_created` (`createdAt`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 7. Social Network & Community Chat Tables
        $pdo->exec("CREATE TABLE IF NOT EXISTS `social_friendships` (
          `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `requesterId` VARCHAR(50) NOT NULL,
          `addresseeId` VARCHAR(50) NOT NULL,
          `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
          `createdAt` VARCHAR(40) NOT NULL,
          `updatedAt` VARCHAR(40) NOT NULL,
          UNIQUE KEY `uniq_friend_pair` (`requesterId`, `addresseeId`),
          INDEX `idx_friend_addressee` (`addresseeId`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `social_groups` (
          `id` VARCHAR(50) NOT NULL PRIMARY KEY,
          `name` VARCHAR(120) NOT NULL,
          `description` TEXT DEFAULT NULL,
          `createdBy` VARCHAR(50) NOT NULL,
          `isDefault` TINYINT(1) NOT NULL DEFAULT 0,
          `createdAt` VARCHAR(40) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `social_group_members` (
          `groupId` VARCHAR(50) NOT NULL,
          `userId` VARCHAR(50) NOT NULL,
          `role` VARCHAR(20) NOT NULL DEFAULT 'member',
          `joinedAt` VARCHAR(40) NOT NULL,
          PRIMARY KEY (`groupId`, `userId`),
          INDEX `idx_sgm_user` (`userId`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `social_group_messages` (
          `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `groupId` VARCHAR(50) NOT NULL,
          `senderId` VARCHAR(50) NOT NULL,
          `message` TEXT NOT NULL,
          `createdAt` VARCHAR(40) NOT NULL,
          INDEX `idx_sgmsg_group` (`groupId`, `id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `social_private_messages` (
          `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `senderId` VARCHAR(50) NOT NULL,
          `receiverId` VARCHAR(50) NOT NULL,
          `message` TEXT NOT NULL,
          `isRead` TINYINT(1) NOT NULL DEFAULT 0,
          `createdAt` VARCHAR(40) NOT NULL,
          INDEX `idx_spm_pair` (`senderId`, `receiverId`, `id`),
          INDEX `idx_spm_recv` (`receiverId`, `isRead`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `social_reports` (
          `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `reporterId` VARCHAR(50) NOT NULL,
          `targetUserId` VARCHAR(50) NOT NULL,
          `messageType` VARCHAR(20) NOT NULL DEFAULT 'group',
          `messageId` INT DEFAULT NULL,
          `messagePreview` TEXT DEFAULT NULL,
          `reason` VARCHAR(255) NOT NULL,
          `status` VARCHAR(20) NOT NULL DEFAULT 'open',
          `createdAt` VARCHAR(40) NOT NULL,
          INDEX `idx_srep_status` (`status`, `id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $grpCount = (int)$pdo->query("SELECT COUNT(*) FROM `social_groups`")->fetchColumn();
        if ($grpCount === 0) {
            $nowIso = gmdate('c');
            $pdo->prepare("INSERT IGNORE INTO `social_groups` (`id`, `name`, `description`, `createdBy`, `isDefault`, `createdAt`) VALUES (?, ?, ?, ?, 1, ?)")
                ->execute([
                    'grp_pontpont_lounge',
                    '👜 Pont Pont VIP Lounge (အိတ်ချစ်သူများ)',
                    'အိတ်ဒီဇိုင်းအသစ်များ၊ review များနှင့် အရောင်းအဝယ် အတွေ့အကြုံများ မျှဝေဆွေးနွေးရာ Group Chat',
                    'system',
                    $nowIso
                ]);
        }
    } catch (\Throwable $e) {
        // Silently skip if database or tables do not exist yet (e.g. before install)
    }
}

/**
 * Get the PDO Database connection
 * @return PDO
 */
function getDb() {
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensureSchemaUpdated($pdo);
        return $pdo;
    } catch (PDOException $e) {
        // Log detailed error for system administrator
        error_log("Database connection error: " . $e->getMessage());

        // If calling from API, return generic error (do not leak DB credentials/path)
        $isApi = (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/api/') !== false)
                 || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

        if ($isApi) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'error' => 'Database connection failed. Please check server configuration.',
                'hint' => 'Please configure config/db.php with your Bluehost MySQL database credentials.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Friendly HTML error page for browser
        die("<!DOCTYPE html>
        <html lang='my'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Database Connection Error - Pont Pont Shop</title>
            <script src='https://cdn.tailwindcss.com'></script>
        </head>
        <body class='bg-stone-50 min-h-screen flex items-center justify-center p-4'>
            <div class='bg-white max-w-lg w-full rounded-2xl shadow-xl border border-red-200 p-6 md:p-8'>
                <div class='flex items-center gap-3 text-red-600 mb-4'>
                    <svg class='w-8 h-8' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'></path></svg>
                    <h2 class='text-xl font-bold'>Database ချိတ်ဆက်မှု မအောင်မြင်ပါ</h2>
                </div>
                <p class='text-stone-600 text-sm mb-4 leading-relaxed'>
                    MySQL Database သို့ ချိတ်ဆက်၍ မရပါ။ Bluehost cPanel တွင် Database ဖန်တီးပြီး <code>config/db.php</code> ဖိုင်တွင် အချက်အလက်များ မှန်ကန်စွာ ဖြည့်သွင်းပေးပါ။
                </p>
                <div class='bg-amber-50 border border-amber-200 p-4 rounded-xl text-xs text-amber-900 mb-6 space-y-1.5'>
                    <p class='font-bold'>📌 Bluehost cPanel တွင် လုပ်ဆောင်ရန် အဆင့်များ -</p>
                    <p>၁။ Bluehost cPanel > <strong>MySQL Databases</strong> သို့သွားပါ။</p>
                    <p>၂။ Database အသစ်တစ်ခုနှင့် User တစ်ခု ဖန်တီးပြီး <strong>ALL PRIVILEGES</strong> ပေးပါ။</p>
                    <p>၃။ <code>config/db.php</code> ထဲရှိ DB_NAME, DB_USER, DB_PASS များကို ပြင်ဆင်ပါ။</p>
                    <p>၄။ <strong>phpMyAdmin</strong> မှ <code>database/pontpont_db.sql</code> ကို Import လုပ်ပါ (သို့မဟုတ် အောက်ပါ Install ခလုတ်ကို နှိပ်ပါ)။</p>
                </div>
                <div class='flex gap-3'>
                    <a href='install.php' class='flex-1 text-center bg-amber-600 hover:bg-amber-700 text-white font-semibold py-2.5 px-4 rounded-xl text-sm transition'>
                        🚀 Web Installer သို့ သွားမည်
                    </a>
                    <button onclick='window.location.reload()' class='px-4 py-2.5 bg-stone-200 hover:bg-stone-300 text-stone-800 font-semibold rounded-xl text-sm transition'>
                        ပြန်လည်စစ်ဆေးမည်
                    </button>
                </div>
            </div>
        </body>
        </html>");
    }
}
