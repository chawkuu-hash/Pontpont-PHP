<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * AI Assistant & Facebook Messenger Integration Helper
 */

if (!function_exists('isSafeExternalUrl')) {
    /**
     * Validate outbound URLs to prevent SSRF against localhost / private / link-local metadata networks
     */
    function isSafeExternalUrl($url) {
        $parts = @parse_url((string)$url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }
        $host = strtolower(trim($parts['host'], '[]'));
        if ($host === 'localhost' || substr($host, -6) === '.local') {
            return false;
        }
        // If host is already an IP literal, validate it directly
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }
        $resolved = @gethostbynamel($host);
        if (is_array($resolved) && !empty($resolved)) {
            foreach ($resolved as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    return false;
                }
            }
        }
        return true;
    }
}

if (!function_exists('makeHttpRequest')) {
    /**
     * Resilient HTTP requests using cURL or stream context with TLS verification enabled
     */
    function makeHttpRequest($url, $method = 'GET', $headers = [], $postData = null, $timeout = 20) {
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

            $headerList = [];
            foreach ($headers as $k => $v) {
                $headerList[] = is_numeric($k) ? $v : "$k: $v";
            }
            if (!empty($headerList)) {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headerList);
            }

            if (strtoupper($method) === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                if ($postData !== null) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($postData) ? json_encode($postData) : $postData);
                }
            }

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return [
                'status' => $httpCode,
                'body'   => $response !== false ? $response : null
            ];
        } else {
            $formattedHeaders = '';
            foreach ($headers as $k => $v) {
                $formattedHeaders .= (is_numeric($k) ? $v : "$k: $v") . "\r\n";
            }
            $options = [
                'http' => [
                    'method' => strtoupper($method),
                    'header' => $formattedHeaders,
                    'timeout' => $timeout,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ]
            ];
            if (strtoupper($method) === 'POST' && $postData !== null) {
                $options['http']['content'] = is_array($postData) ? json_encode($postData) : $postData;
            }
            $context = stream_context_create($options);
            $response = @file_get_contents($url, false, $context);
            $httpCode = 200;
            if (isset($http_response_header)) {
                foreach ($http_response_header as $hdr) {
                    if (preg_match('#HTTP/[0-9\.]+\s+([0-9]+)#', $hdr, $m)) {
                        $httpCode = (int)$m[1];
                        break;
                    }
                }
            }
            return [
                'status' => $httpCode,
                'body'   => $response !== false ? $response : null
            ];
        }
    }
}

/**
 * Get Base URL of Pont Pont Handbag Shop
 */
if (!function_exists('getShopBaseUrl')) {
    function getShopBaseUrl($pdo = null) {
        if (!empty($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            return $scheme . '://' . $_SERVER['HTTP_HOST'];
        }
        return 'https://pontpontbagshop.com';
    }
}

/**
 * Build compact live MySQL shop context (products, coupons, payment methods) for AI Chatbot
 */
if (!function_exists('buildLiveShopContextForAI')) {
    function buildLiveShopContextForAI($pdo) {
        $lines = ["[LIVE SHOP DATABASE - ALWAYS USE THESE EXACT PRICES, AVAILABILITY & DETAILS]"];

        // 1. Live Products
        try {
            $stmt = $pdo->query("SELECT id, productCode, nameEn, nameMm, category, categoryMm, badge, price, originalPrice, wholesalePrice, colorsJson, stock, outOfStock, material, dimensions, image, hoverVideo FROM products ORDER BY sortOrder ASC");
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($products)) {
                $lines[] = "\nProducts (" . count($products) . " items):";
                foreach ($products as $p) {
                    $colorsArr = json_decode($p['colorsJson'] ?: '[]', true);
                    $colorNames = [];
                    if (is_array($colorsArr)) {
                        foreach ($colorsArr as $c) {
                            if (!empty($c['name'])) {
                                $cLabel = !empty($c['code']) ? "{$c['name']} [ID: {$c['code']}]" : $c['name'];
                                if (!empty($c['outOfStock'])) {
                                    $cLabel .= ' (OUT OF STOCK)';
                                }
                                $colorNames[] = $cLabel;
                            }
                        }
                    }
                    $colorsStr = !empty($colorNames) ? implode(', ', $colorNames) : 'Standard';
                    $isOutOfStock = isset($p['outOfStock']) ? ((int)$p['outOfStock'] === 1) : ((int)$p['stock'] <= 0);
                    $stockStr = $isOutOfStock ? "OUT OF STOCK" : "In Stock (Available)";
                    $origStr = !empty($p['originalPrice']) ? " (Original: " . number_format((int)$p['originalPrice']) . " Ks)" : "";
                    $wsStr = !empty($p['wholesalePrice']) ? " | Wholesale (5+ pcs): " . number_format((int)$p['wholesalePrice']) . " Ks" : "";
                    $codeStr = !empty($p['productCode']) ? " | Product ID Code: {$p['productCode']}" : "";
                    $brandStr = !empty($p['badge']) ? " | Brand: {$p['badge']}" : "";
                    $videoStr = !empty($p['hoverVideo']) ? " | Hover Video: {$p['hoverVideo']}" : "";
                    $lines[] = "- [{$p['id']}]{$codeStr}{$brandStr} {$p['nameEn']} ({$p['nameMm']}) | Category: {$p['category']} ({$p['categoryMm']}) | Retail: " . number_format((int)$p['price']) . " Ks{$origStr}{$wsStr} | Availability: {$stockStr} | Colors: {$colorsStr} | Material: {$p['material']} | Size: {$p['dimensions']} | Image: {$p['image']}{$videoStr}";
                }
            }
        } catch (\Throwable $e) {}

        // 2. Active Coupons
        try {
            $cpnStmt = $pdo->query("SELECT code, discountType, discountValue, minOrderAmount FROM coupons WHERE isActive = 1 ORDER BY createdAt DESC");
            $coupons = $cpnStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($coupons)) {
                $cpnParts = [];
                foreach ($coupons as $c) {
                    $val = ($c['discountType'] === 'percent') ? "{$c['discountValue']}% OFF" : number_format((int)$c['discountValue']) . " Ks OFF";
                    $min = ((int)$c['minOrderAmount'] > 0) ? " (min order " . number_format((int)$c['minOrderAmount']) . " Ks)" : "";
                    $cpnParts[] = "{$c['code']}: {$val}{$min}";
                }
                $lines[] = "\nActive Coupons: " . implode(' | ', $cpnParts);
            }
        } catch (\Throwable $e) {}

        // 3. Active Payment Methods
        try {
            $pmStmt = $pdo->query("SELECT name, nameMm, accountName, accountNumber FROM payment_methods WHERE isActive = 1 ORDER BY sortOrder ASC");
            $pms = $pmStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($pms)) {
                $pmParts = [];
                foreach ($pms as $pm) {
                    $acc = !empty($pm['accountNumber']) ? " ({$pm['accountNumber']}" . (!empty($pm['accountName']) ? " - {$pm['accountName']}" : "") . ")" : "";
                    $pmParts[] = "{$pm['name']}{$acc}";
                }
                $lines[] = "\nPayment Methods: " . implode(' | ', $pmParts);
            }
        } catch (\Throwable $e) {}

        return implode("\n", $lines);
    }
}

/**
 * Intelligent Myanmar Rule-Based Chatbot Engine (Tailored to Pont Pont Handbag Shop)
 */
if (!function_exists('generateIntelligentBurmeseReply')) {
    function generateIntelligentBurmeseReply($message, $pdo = null) {
        $q = mb_strtolower(trim($message), 'UTF-8');

        // 1. Delivery, Bus Gates & Cities
        if (preg_match('/(ပို့|ကားဂိတ်|ဂိတ်|ကားလိုင်း|ပို့ခ|deli|delivery|ဘယ်မြို့|နယ်|ရန်ကုန်|တောင်ကြီး|နေပြည်တော်|မုံရွာ|ပဲခူး|စစ်ကိုင်း)/u', $q)) {
            return "ပို့ဆောင်ခ လေးတွေက နေရာဒေသအလိုက် ကွာခြားလို့ ဖုန်းလေးဆက်ပြီး မေးပေးပါနော် 📞 09-963000502";
        }

        // 2. Branches, Address & Location
        if (preg_match('/(လိပ်စာ|ဆိုင်|ဘယ်မှာ|ပင်မ|address|branch|လမ်း|နေရာ|တည်နေရာ)/u', $q)) {
            return "🏪 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေးမြို့) ဆိုင်ခွဲ (၃) ဆိုင် လိပ်စာများ:\n\n• ပင်မဆိုင်: ၆၅ လမ်း၊ ၁၀၇×၁၀၈ လမ်းကြား၊ မန္တလေးမြို့\n• ဆိုင်ခွဲ (၂): ၇၃ လမ်း၊ ၃၆×၃၇ လမ်းကြား၊ မန္တလေးမြို့\n• ဆိုင်ခွဲ (၃): ၇၈ လမ်း (ရန်ကုန်-မန္တလေးလမ်း)၊ တံခွန်တိုင်ဈေးအနီး\n\n⏰ ဆိုင်ဖွင့်ချိန်: နေ့စဉ် မနက် 8:00 AM မှ ည 7:00 PM အထိ ဆိုင်သို့ လာရောက်လေ့လာ ဝယ်ယူနိုင်ပါသည်ရှင်။";
        }

        // 3. Phone & Viber Contact
        if (preg_match('/(ဖုန်း|ဆက်သွယ်|phone|call|viber|contact)/u', $q)) {
            return "📞 ဆက်သွယ်ရန် ဖုန်းနံပါတ်များ:\n• 09-963000502 (ပင်မဖုန်း / Viber)\n• 09-750072752\n• 09-404448881\n\nနေ့စဉ် မနက် 8:00 မှ ည 7:00 အထိ စုံစမ်းမေးမြန်း အော်ဒါတင်နိုင်ပါတယ်ရှင်။";
        }

        // 4. Payment & Banking
        if (preg_match('/(ငွေ|kpay|wave|pay|ဘဏ်|လွှဲ|banking|acc|account|cod)/u', $q)) {
            return "💰 ငွေပေးချေမှု နည်းလမ်းများ:\n• KBZPay: 09-963000502 (Ma Pont Pont)\n• WavePay: 09-963000502 (Ma Pont Pont)\n• မန္တလေးမြို့တွင်း အိမ်အရောက်ငွေချေ (COD)\n• Mobile Banking (KBZ, CB, AYA)\n\n% ထပ်ဆောင်း ကောက်ခံခြင်း လုံးဝ မရှိပါရှင်။";
        }

        // 5. Wholesale
        if (preg_match('/(လက်ကား|လက္ကား|wholesale|ပြန်ရောင်း|အထည်)/u', $q)) {
            return "📦 လက်ကား မှာယူမှုများ (Wholesale):\nဆိုင်ရှင်များနှင့် ပြန်လည်ရောင်းချသူများအတွက် အထူးလက်ကားဈေးနှုန်း သီးသန့်ရှိပါသည် (အနည်းဆုံး ၅ လုံးမှ ၁၀ လုံးအထက်)။\nလက်ကား ကတ်တလောက်နှင့် ဈေးနှုန်းညှိနှိုင်းရန် ဖုန်း 09-963000502 (Viber) သို့ တိုက်ရိုက် ဆက်သွယ်စုံစမ်းနိုင်ပါသည်ရှင်။";
        }

        // 6. Products, Videos & Handbags
        if (preg_match('/(video|ဗီဒီယို|hover|မောက်|clip|mp4)/iu', $q)) {
            $text = "🎬 ပုံ့ပုံ့ အိတ်ဆိုင်ရှိ Mouse-Hover ဗီဒီယို ပါဝင်သော အိတ်ဒီဇိုင်းများ ဖြစ်ပါသည်ရှင့်:\n";
            if ($pdo) {
                try {
                    $vStmt = $pdo->query("SELECT id, nameMm, nameEn, price, hoverVideo FROM products WHERE hoverVideo IS NOT NULL AND hoverVideo != '' ORDER BY sortOrder ASC LIMIT 4");
                    $vProds = $vStmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($vProds as $vp) {
                        $text .= "\n• **{$vp['nameMm']}** ({$vp['nameEn']}) - " . number_format($vp['price']) . " Ks\n![Video: {$vp['nameMm']}]({$vp['hoverVideo']})\n";
                    }
                } catch (\Throwable $e) {}
            }
            $text .= "\nအောက်ပါ Card များမှ 'ကြည့်မည်' ကို နှိပ်၍လည်း ဗီဒီယိုနှင့် အရောင်အသေးစိတ် ကြည့်ရှုနိုင်ပါသည်ရှင်။";
            return $text;
        }

        if (preg_match('/(အိတ်|ပုံ|photo|pic|image|ဒီဇိုင်း|design|bag|price|ဈေး|လက်ဆွဲ|ကျောပိုး|ဘေးလွယ်|ပေါင်မုန့်|ဒလက်)/u', $q)) {
            $text = "👜 ပုံ့ပုံ့ အိတ်ဆိုင်၏ လူကြိုက်အများဆုံး အိတ်ဒီဇိုင်းများနှင့် ဓာတ်ပုံများ ဖြစ်ပါသည်ရှင့်:\n";
            if ($pdo) {
                try {
                    $pStmt = $pdo->query("SELECT id, nameMm, nameEn, price, image FROM products ORDER BY sortOrder ASC LIMIT 3");
                    $prods = $pStmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($prods as $p) {
                        $text .= "\n• **{$p['nameMm']}** ({$p['nameEn']}) - " . number_format($p['price']) . " Ks\n![{$p['nameMm']}]({$p['image']})\n";
                    }
                } catch (\Throwable $e) {}
            }
            $text .= "\nအိတ်တစ်လုံးချင်းစီ၏ အသေးစိတ်၊ အရောင်နှင့် လက်ကားဈေးနှုန်းများကို အောက်ဖော်ပြပါ Card များတွင် 'ကြည့်မည်' ကို နှိပ်၍ တိုက်ရိုက် Order တင်နိုင်ပါသည်ရှင်။";
            return $text;
        }

        // 7. General Services & Greetings
        if (preg_match('/(ဝန်ဆောင်မှု|service|မင်္ဂလာ|hello|hi|မေး|စုံစမ်း)/u', $q)) {
            return "မင်္ဂလာပါရှင့် 🙏 \"ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး\" (မန္တလေး) မှ ကြိုဆိုပါတယ်ရှင့်။\n\nကျွန်မတို့ဆိုင်မှ ပေးဆောင်သော ဝန်ဆောင်မှုများမှာ -\n၁။ ခေတ်မီ အရည်အသွေးမြင့် အိတ်အမျိုးမျိုး လက်လီ/လက်ကား ရောင်းချခြင်း\n၂။ မန္တလေးမြို့တွင်း အိမ်အရောက် ငွေချေ (COD) စနစ်\n၃။ နယ်မြို့များအားလုံးသို့ ကားဂိတ်/ပို့ဆောင်ရေးဖြင့် အမြန်ပို့စနစ်\n၄။ ငွေလွှဲ % ပေးရန်မလိုဘဲ KPay/WavePay ဖြင့် လွယ်ကူစွာ ငွေချေနိုင်ခြင်း\n\nအိတ်ဒီဇိုင်းများ၊ ဈေးနှုန်းနှင့် ဆိုင်လိပ်စာများကို စိတ်ကြိုက် မေးမြန်းနိုင်ပါသည်ရှင်။";
        }

        // Default Fallback
        return "မင်္ဂလာပါရှင့် 🙏 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်ရှင့်။\nဆိုင်လိပ်စာ၊ ဖုန်းနံပါတ်၊ ငွေပေးချေမှုနှင့် အိတ်ဒီဇိုင်း/ဈေးနှုန်းများကို အသေးစိတ် မေးမြန်းနိုင်ပါသည်ရှင်။ (ဖုန်း - 09-963000502)";
    }
}

/**
 * Unified AI Chatbot Query Processor
 * Used by both Web Live Chat (api/shop.php) and Facebook Messenger (api/webhook_facebook.php)
 *
 * @param PDO $pdo
 * @param string $message
 * @param array $history Optional history turn list: [['role' => 'user'|'bot', 'text' => '...']]
 * @return array ['ok' => bool, 'reply' => string, 'provider' => string, 'model' => string, 'products' => array, 'fallback' => bool]
 */
if (!function_exists('processAiChatbotQuery')) {
    function processAiChatbotQuery($pdo, $message, $history = [], $overrideConfig = null) {
        $message = trim((string)$message);
        if ($message === '') {
            return ['ok' => false, 'reply' => 'မေးခွန်း မတွေ့ရှိပါ။', 'products' => []];
        }

        // 1. Get bot config from database (optionally merged with admin test override)
        $cfg = null;
        try {
            $cfgStmt = $pdo->query("SELECT * FROM chatbot_config WHERE id = 1 LIMIT 1");
            $cfg = $cfgStmt->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {}

        if (is_array($overrideConfig)) {
            $cfg = is_array($cfg) ? $cfg : [];
            if (!empty($overrideConfig['provider'])) $cfg['provider'] = trim((string)$overrideConfig['provider']);
            if (!empty($overrideConfig['apiKey'])) $cfg['apiKey'] = trim((string)$overrideConfig['apiKey']);
            if (isset($overrideConfig['apiUrl']) && trim((string)$overrideConfig['apiUrl']) !== '') $cfg['apiUrl'] = trim((string)$overrideConfig['apiUrl']);
            if (!empty($overrideConfig['region'])) $cfg['region'] = trim((string)$overrideConfig['region']);
            if (!empty($overrideConfig['model'])) $cfg['model'] = trim((string)$overrideConfig['model']);
            if (isset($overrideConfig['systemPrompt']) && trim((string)$overrideConfig['systemPrompt']) !== '') $cfg['systemPrompt'] = trim((string)$overrideConfig['systemPrompt']);
            $cfg['enabled'] = 1;
        }

        if (!$cfg || empty($cfg['enabled'])) {
            return [
                'ok' => false,
                'disabled' => true,
                'reply' => 'Chatbot ဝန်ဆောင်မှု ခေတ္တပိတ်ထားပါသည်ရှင်။',
                'products' => []
            ];
        }

        $provider = $cfg['provider'] ?? 'mock';
        $apiKey = trim($cfg['apiKey'] ?? '');
        $apiUrl = trim($cfg['apiUrl'] ?? '');
        $model = trim($cfg['model'] ?? 'gemini-flash-lite-latest');
        $systemPrompt = trim($cfg['systemPrompt'] ?? '');
        $liveShopContext = buildLiveShopContextForAI($pdo);

        // 2. Query matching products from MySQL database for bag/picture/video queries
        $matchingProducts = [];
        $askedForVideo = (bool)preg_match('/(video|ဗီဒီယို|hover|မောက်|clip|mp4|webm)/iu', $message);
        if ($askedForVideo || preg_match('/(အိတ်|ပုံ|photo|pic|image|ဒီဇိုင်း|design|တုတ်|tote|sling|လွယ်အိတ်|ကျောပိုး|backpack|wallet|ပိုက်ဆံအိတ်|clutch|ပစ္စည်း|ကြည့်|ရှာ|ဈေး|price|ရောင်းအား|best|အသစ်)/iu', $message)) {
            try {
                $whereParts = [];
                if (preg_match('/(tote|တုတ်|ရုံးတက်|လက်ဆွဲ)/iu', $message)) {
                    $whereParts[] = "(category LIKE '%Tote%' OR categoryMm LIKE '%လက်ဆွဲ%')";
                } elseif (preg_match('/(sling|crossbody|ဘေးလွယ်)/iu', $message)) {
                    $whereParts[] = "(category LIKE '%Crossbody%' OR categoryMm LIKE '%ဘေးလွယ်%')";
                } elseif (preg_match('/(shoulder|ပုခုံး)/iu', $message)) {
                    $whereParts[] = "(category LIKE '%Shoulder%' OR categoryMm LIKE '%ပုခုံး%')";
                } elseif (preg_match('/(backpack|ကျောပိုး)/iu', $message)) {
                    $whereParts[] = "(category LIKE '%Backpack%' OR categoryMm LIKE '%ကျောပိုး%')";
                } elseif (preg_match('/(wallet|clutch|ပိုက်ဆံအိတ်|ပွဲတက်)/iu', $message)) {
                    $whereParts[] = "(category LIKE '%Clutch%' OR category LIKE '%Wallet%' OR categoryMm LIKE '%ပိုက်ဆံအိတ်%')";
                }
                if ($askedForVideo) {
                    $whereParts[] = "(hoverVideo IS NOT NULL AND hoverVideo != '')";
                }
                $catWhere = !empty($whereParts) ? ('WHERE ' . implode(' AND ', $whereParts)) : '';
                $mStmt = $pdo->query("SELECT id, nameEn, nameMm, category, categoryMm, price, originalPrice, wholesalePrice, image, hoverVideo, badge FROM products {$catWhere} ORDER BY sortOrder ASC LIMIT 6");
                $matchingProducts = $mStmt->fetchAll(PDO::FETCH_ASSOC);
                if ($askedForVideo && empty($matchingProducts)) {
                    $mStmt = $pdo->query("SELECT id, nameEn, nameMm, category, categoryMm, price, originalPrice, wholesalePrice, image, hoverVideo, badge FROM products WHERE hoverVideo IS NOT NULL AND hoverVideo != '' ORDER BY sortOrder ASC LIMIT 6");
                    $matchingProducts = $mStmt->fetchAll(PDO::FETCH_ASSOC);
                }
            } catch (\Throwable $t) {}
        }

        $imageInstructions = "\n\nPRODUCT IMAGES & VIDEOS INSTRUCTION:\n"
            . "1. When the customer asks to see bag pictures, photos, or designs (e.g. 'အိတ်ပုံ', 'ဒီဇိုင်းတွေ', 'ပုံပြပါ'), you MUST display the matching bag pictures using Markdown syntax: ![Bag Name](image_url)\n"
            . "2. When the customer asks to see bag videos or mouse hover videos (e.g. 'video', 'ဗီဒီယို', 'mouse hover video'), NEVER say that chat cannot play videos—if a product has a 'Hover Video' field in the Live Shop Database above, you MUST display it directly using Markdown syntax: ![Video: Bag Name](hover_video_url) (using the exact Hover Video path/URL from the database). The chat UI renders an inline playable video player directly to the user!";
        $fullSystemPrompt = ($systemPrompt !== '' ? $systemPrompt . "\n\n" : '') . $liveShopContext . $imageInstructions;

        // Sanitize chat history (last 8 turns)
        $cleanHistory = [];
        if (is_array($history)) {
            $rawHistory = array_slice($history, -8);
            foreach ($rawHistory as $h) {
                if (!is_array($h)) continue;
                $hText = trim((string)($h['text'] ?? ''));
                if ($hText === '') continue;
                $hRole = (($h['role'] ?? '') === 'user') ? 'user' : 'bot';
                $cleanHistory[] = ['role' => $hRole, 'text' => mb_substr($hText, 0, 1500)];
            }
        }

        $lastAiError = null;

        // Gemini AI Provider (supports both AIzaSy... and AQ.... Google AI keys)
        if ($provider === 'gemini' && $apiKey) {
            $modelsToTry = array_values(array_unique(array_filter([
                $model,
                'gemini-flash-lite-latest',
                'gemini-3.1-flash-lite',
                'gemini-3-flash-preview',
                'gemini-3.1-flash-lite-preview'
            ])));
            $geminiContents = [];
            foreach ($cleanHistory as $h) {
                $geminiContents[] = [
                    'role' => $h['role'] === 'user' ? 'user' : 'model',
                    'parts' => [['text' => $h['text']]]
                ];
            }
            $geminiContents[] = [
                'role' => 'user',
                'parts' => [['text' => $message]]
            ];

            $payload = [
                'systemInstruction' => [
                    'parts' => [['text' => $fullSystemPrompt]]
                ],
                'contents' => $geminiContents,
                'generationConfig' => [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 4096
                ]
            ];

            foreach ($modelsToTry as $tryModel) {
                if (empty($tryModel)) continue;
                $geminiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$tryModel}:generateContent?key=" . urlencode($apiKey);
                $res = makeHttpRequest($geminiUrl, 'POST', [
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey
                ], $payload, 14);
                if ($res['status'] >= 200 && $res['status'] < 300 && $res['body']) {
                    $data = json_decode($res['body'], true);
                    $parts = $data['candidates'][0]['content']['parts'] ?? [];
                    $replyParts = [];
                    foreach ($parts as $part) {
                        if (empty($part['thought']) && isset($part['text'])) {
                            $replyParts[] = $part['text'];
                        }
                    }
                    $reply = !empty($replyParts) ? implode('', $replyParts) : null;
                    if ($reply) {
                        if ($tryModel !== $model && !is_array($overrideConfig)) {
                            try {
                                $upd = $pdo->prepare("UPDATE chatbot_config SET model = ? WHERE id = 1");
                                $upd->execute([$tryModel]);
                            } catch (\Throwable $t) {}
                        }
                        return [
                            'ok' => true,
                            'reply' => $reply,
                            'model' => $tryModel,
                            'provider' => 'gemini',
                            'products' => $matchingProducts,
                            'fallback' => false
                        ];
                    }
                } else {
                    $errDec = json_decode($res['body'] ?? '', true);
                    $errMsg = $errDec['error']['message'] ?? ($res['body'] ?: 'Connection failed or timed out');
                    $lastAiError = "Google Gemini API Error (HTTP {$res['status']}, {$tryModel}): {$errMsg}";
                }
            }
        }

        // Amazon Bedrock Provider (Bearer Token / Converse API)
        if ($provider === 'bedrock' && $apiKey) {
            $bedrockRegion = !empty($cfg['region']) ? $cfg['region'] : 'us-east-1';
            $bedrockModel = !empty($model) && $model !== 'built-in-rules' ? $model : 'amazon.nova-lite-v1:0';
            $endpoint = "https://bedrock-runtime.{$bedrockRegion}.amazonaws.com/model/{$bedrockModel}/converse";

            $bedrockMessages = [];
            foreach ($cleanHistory as $h) {
                $bRole = ($h['role'] === 'user') ? 'user' : 'assistant';
                $bedrockMessages[] = [
                    'role' => $bRole,
                    'content' => [['text' => $h['text']]]
                ];
            }
            $bedrockMessages[] = [
                'role' => 'user',
                'content' => [['text' => $message]]
            ];

            $payload = [
                'system' => [
                    ['text' => $fullSystemPrompt]
                ],
                'messages' => $bedrockMessages,
                'inferenceConfig' => [
                    'maxTokens' => 2048,
                    'temperature' => 0.7
                ]
            ];

            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => "Bearer {$apiKey}"
            ];

            $res = makeHttpRequest($endpoint, 'POST', $headers, $payload, 25);
            if ($res['status'] >= 200 && $res['status'] < 300 && $res['body']) {
                $data = json_decode($res['body'], true);
                $reply = $data['output']['message']['content'][0]['text'] ?? null;
                if ($reply) {
                    return [
                        'ok' => true,
                        'reply' => $reply,
                        'model' => $bedrockModel,
                        'provider' => 'bedrock',
                        'products' => $matchingProducts,
                        'fallback' => false
                    ];
                }
            } else {
                $bodyDec = json_decode($res['body'], true);
                $msg = $bodyDec['message'] ?? $bodyDec['Message'] ?? ($res['body'] ?: 'Request failed');
                $lastAiError = "Amazon Bedrock Error (HTTP {$res['status']}): {$msg}";
            }
        }

        // OpenAI or Groq AI Provider
        if (($provider === 'openai' || $provider === 'groq') && $apiKey) {
            $endpoint = ($provider === 'groq')
                ? 'https://api.groq.com/openai/v1/chat/completions'
                : 'https://api.openai.com/v1/chat/completions';

            $defaultModel = ($provider === 'groq') ? 'llama-3.3-70b-versatile' : 'gpt-4o-mini';
            $openAiMessages = [['role' => 'system', 'content' => $fullSystemPrompt]];
            foreach ($cleanHistory as $h) {
                $openAiMessages[] = ['role' => $h['role'] === 'user' ? 'user' : 'assistant', 'content' => $h['text']];
            }
            $openAiMessages[] = ['role' => 'user', 'content' => $message];

            $payload = [
                'model' => $model ?: $defaultModel,
                'messages' => $openAiMessages,
                'temperature' => 0.7,
                'max_tokens' => 2048
            ];
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => "Bearer {$apiKey}"
            ];
            $res = makeHttpRequest($endpoint, 'POST', $headers, $payload, 20);
            if ($res['status'] >= 200 && $res['status'] < 300 && $res['body']) {
                $data = json_decode($res['body'], true);
                $reply = $data['choices'][0]['message']['content'] ?? null;
                if ($reply) {
                    return [
                        'ok' => true,
                        'reply' => $reply,
                        'model' => ($model ?: $defaultModel),
                        'provider' => $provider,
                        'products' => $matchingProducts,
                        'fallback' => false
                    ];
                }
            } else {
                $bodyDec = json_decode($res['body'], true);
                $msg = $bodyDec['error']['message'] ?? ($res['body'] ?: 'Request failed');
                $lastAiError = "{$provider} Error (HTTP {$res['status']}): {$msg}";
            }
        }

        // Custom OpenAI-Compatible Provider (OpenWebUI, Ollama, LM Studio, etc.)
        if ($provider === 'custom' && $apiUrl) {
            if (!isSafeExternalUrl($apiUrl)) {
                return [
                    'ok' => false,
                    'reply' => generateIntelligentBurmeseReply($message, $pdo),
                    'provider' => 'custom',
                    'model' => ($model ?: 'custom'),
                    'products' => $matchingProducts,
                    'fallback' => true,
                    'aiError' => 'Invalid or disallowed Custom API URL.'
                ];
            }
            $endpoint = (substr($apiUrl, -17) === '/chat/completions')
                ? $apiUrl
                : rtrim($apiUrl, '/') . '/chat/completions';

            $headers = ['Content-Type' => 'application/json'];
            if ($apiKey) {
                $headers['Authorization'] = "Bearer {$apiKey}";
            }

            $customMessages = [['role' => 'system', 'content' => $fullSystemPrompt]];
            foreach ($cleanHistory as $h) {
                $customMessages[] = ['role' => $h['role'] === 'user' ? 'user' : 'assistant', 'content' => $h['text']];
            }
            $customMessages[] = ['role' => 'user', 'content' => $message];

            $payload = [
                'model' => $model ?: 'gpt-3.5-turbo',
                'messages' => $customMessages,
                'temperature' => 0.7,
                'max_tokens' => 2048
            ];
            $res = makeHttpRequest($endpoint, 'POST', $headers, $payload, 25);
            if ($res['status'] >= 200 && $res['status'] < 300 && $res['body']) {
                $data = json_decode($res['body'], true);
                $reply = $data['choices'][0]['message']['content'] ?? null;
                if ($reply) {
                    return [
                        'ok' => true,
                        'reply' => $reply,
                        'model' => ($model ?: 'custom'),
                        'provider' => 'custom',
                        'products' => $matchingProducts,
                        'fallback' => false
                    ];
                }
            } else {
                $bodyDec = json_decode($res['body'], true);
                $msg = $bodyDec['error']['message'] ?? ($res['body'] ?: 'Request failed');
                $lastAiError = "Custom API Error (HTTP {$res['status']}): {$msg}";
            }
        }

        // Intelligent Myanmar Rule-based Knowledge Engine fallback
        $reply = generateIntelligentBurmeseReply($message, $pdo);
        $result = [
            'ok' => true,
            'reply' => $reply,
            'fallback' => true,
            'provider' => 'mock',
            'model' => 'built-in-rules',
            'products' => $matchingProducts
        ];
        if (!empty($lastAiError)) {
            $result['aiError'] = $lastAiError;
        }
        return $result;
    }
}

/**
 * --------------------------------------------------------------------------
 * META FACEBOOK MESSENGER GRAPH API HELPERS
 * --------------------------------------------------------------------------
 */

/**
 * Send Facebook Messenger Message Payload via Meta Graph API Send API
 *
 * @param string $recipientId User PSID (Page-Scoped ID)
 * @param array $messagePayload ['text' => '...'] or ['attachment' => [...]]
 * @param string $pageAccessToken
 * @return array ['ok' => bool, 'status' => int, 'body' => mixed]
 */
if (!function_exists('sendFacebookMessage')) {
    function sendFacebookMessage($recipientId, $messagePayload, $pageAccessToken) {
        $endpoint = 'https://graph.facebook.com/v19.0/me/messages?access_token=' . urlencode($pageAccessToken);
        $payload = [
            'recipient' => ['id' => (string)$recipientId],
            'message'   => $messagePayload,
            'messaging_type' => 'RESPONSE'
        ];

        $res = makeHttpRequest($endpoint, 'POST', ['Content-Type' => 'application/json'], $payload, 15);
        $isOk = ($res['status'] >= 200 && $res['status'] < 300);
        return [
            'ok'     => $isOk,
            'status' => $res['status'],
            'body'   => json_decode($res['body'] ?? '', true) ?: $res['body']
        ];
    }
}

/**
 * Send Facebook Messenger Simple Text Message
 */
if (!function_exists('sendFacebookTextMessage')) {
    function sendFacebookTextMessage($recipientId, $text, $pageAccessToken) {
        return sendFacebookMessage($recipientId, ['text' => $text], $pageAccessToken);
    }
}

/**
 * Send Facebook Messenger Sender Action (typing_on, typing_off, mark_seen)
 */
if (!function_exists('sendFacebookSenderAction')) {
    function sendFacebookSenderAction($recipientId, $action, $pageAccessToken) {
        $endpoint = 'https://graph.facebook.com/v19.0/me/messages?access_token=' . urlencode($pageAccessToken);
        $payload = [
            'recipient'     => ['id' => (string)$recipientId],
            'sender_action' => $action
        ];
        return makeHttpRequest($endpoint, 'POST', ['Content-Type' => 'application/json'], $payload, 10);
    }
}

/**
 * Resolve a Facebook Messenger sender's display name (checks local logs first, then Graph API)
 */
if (!function_exists('getFacebookSenderName')) {
    function getFacebookSenderName($psid, $pageAccessToken, $pdo = null) {
        $psid = trim((string)$psid);
        $fallback = 'Facebook (' . $psid . ')';
        if ($psid === '') {
            return $fallback;
        }

        // Reuse previously resolved name from ai_chat_logs to avoid extra Graph API calls
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("SELECT `userName` FROM `ai_chat_logs` WHERE `sessionId` = ? AND `userName` IS NOT NULL AND `userName` != '' AND `userName` NOT LIKE 'Facebook (%' ORDER BY `id` DESC LIMIT 1");
                $stmt->execute(['fb-' . $psid]);
                $cached = $stmt->fetchColumn();
                if ($cached && trim((string)$cached) !== '') {
                    return trim((string)$cached);
                }
            } catch (\Throwable $e) {}
        }

        if (trim((string)$pageAccessToken) === '') {
            return $fallback;
        }

        $endpoint = 'https://graph.facebook.com/v19.0/' . rawurlencode($psid) . '?fields=first_name,last_name,name&access_token=' . urlencode($pageAccessToken);
        $res = makeHttpRequest($endpoint, 'GET', [], null, 6);
        if ($res['status'] >= 200 && $res['status'] < 300 && !empty($res['body'])) {
            $data = json_decode($res['body'], true);
            if (is_array($data)) {
                $name = trim((string)($data['name'] ?? ''));
                if ($name === '') {
                    $name = trim((string)($data['first_name'] ?? '') . ' ' . (string)($data['last_name'] ?? ''));
                }
                if ($name !== '') {
                    return $name;
                }
            }
        }
        return $fallback;
    }
}

/**
 * Format AI Markdown reply cleanly for Facebook Messenger / Comments (plain text)
 */
if (!function_exists('formatFacebookPlainText')) {
    function formatFacebookPlainText($text) {
        $plain = (string)$text;
        $plain = preg_replace('/!\[([^\]]*)\]\([^)]+\)/u', '', $plain);
        $plain = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/u', '$1 ($2)', $plain);
        $plain = str_replace(['**', '__', '`'], '', $plain);
        $plain = preg_replace("/\n{3,}/u", "\n\n", $plain);
        return trim($plain);
    }
}

/**
 * Split text into UTF-8 safe chunks within Facebook's 2000-character message limit
 */
if (!function_exists('splitFacebookMessageChunks')) {
    function splitFacebookMessageChunks($text, $maxLen = 1850) {
        $text = trim((string)$text);
        if ($text === '') {
            return [];
        }
        $hasMb = function_exists('mb_strlen') && function_exists('mb_substr');
        $strLen = static function ($s) use ($hasMb) {
            return $hasMb ? mb_strlen($s, 'UTF-8') : strlen($s);
        };
        $strSub = static function ($s, $start, $len = null) use ($hasMb) {
            if ($hasMb) {
                return $len === null ? mb_substr($s, $start, null, 'UTF-8') : mb_substr($s, $start, $len, 'UTF-8');
            }
            return $len === null ? substr($s, $start) : substr($s, $start, $len);
        };
        $strRpos = static function ($s, $needle) use ($hasMb) {
            return $hasMb ? mb_strrpos($s, $needle, 0, 'UTF-8') : strrpos($s, $needle);
        };

        $chunks = [];
        $remaining = $text;
        while ($strLen($remaining) > $maxLen) {
            $slice = $strSub($remaining, 0, $maxLen);
            $cut = $strRpos($slice, "\n");
            if ($cut === false || $cut < (int)($maxLen * 0.4)) {
                $cut = $strRpos($slice, ' ');
            }
            if ($cut === false || $cut < (int)($maxLen * 0.4)) {
                $cut = $maxLen;
            }
            $chunks[] = trim($strSub($remaining, 0, $cut));
            $remaining = ltrim($strSub($remaining, $cut));
        }
        if ($remaining !== '') {
            $chunks[] = $remaining;
        }
        return array_values(array_filter($chunks, static function ($c) { return $c !== ''; }));
    }
}

/**
 * Reply to a Facebook Page Post Comment via Meta Graph API
 */
if (!function_exists('replyFacebookComment')) {
    function replyFacebookComment($commentId, $message, $pageAccessToken) {
        $endpoint = 'https://graph.facebook.com/v19.0/' . rawurlencode((string)$commentId) . '/comments?access_token=' . urlencode($pageAccessToken);
        $res = makeHttpRequest($endpoint, 'POST', ['Content-Type' => 'application/json'], ['message' => (string)$message], 15);
        return [
            'ok'     => ($res['status'] >= 200 && $res['status'] < 300),
            'status' => $res['status'],
            'body'   => json_decode($res['body'] ?? '', true) ?: $res['body']
        ];
    }
}

/**
 * Build Facebook Messenger Generic Template Carousel with Live Product Images & Shop Link
 *
 * @param array $products
 * @param string $shopBaseUrl
 * @return array|null
 */
if (!function_exists('buildFacebookProductCarousel')) {
    function buildFacebookProductCarousel($products, $shopBaseUrl = 'https://pontpontbagshop.com') {
        if (empty($products) || !is_array($products)) {
            return null;
        }

        $shopBaseUrl = rtrim($shopBaseUrl, '/');
        $elements = [];

        // Meta Generic Template accepts up to 10 elements
        $items = array_slice($products, 0, 10);
        foreach ($items as $p) {
            $name = trim($p['nameMm'] ?: $p['nameEn'] ?: 'ပုံ့ပုံ့ အိတ်');
            // Title max 80 chars
            $title = mb_substr($name, 0, 75);

            // Price & details subtitle max 80 chars
            $priceStr = number_format((int)$p['price']) . ' Ks';
            $catStr = !empty($p['categoryMm']) ? " ({$p['categoryMm']})" : "";
            $wsStr = !empty($p['wholesalePrice']) ? " | လက်ကား: " . number_format((int)$p['wholesalePrice']) . " Ks" : "";
            $subtitle = mb_substr("ဈေးနှုန်း: {$priceStr}{$catStr}{$wsStr}", 0, 75);

            // Format full image URL
            $img = trim((string)($p['image'] ?? ''));
            if ($img !== '') {
                if (!preg_match('#^https?://#i', $img)) {
                    $img = $shopBaseUrl . '/' . ltrim($img, '/');
                }
            } else {
                $img = $shopBaseUrl . '/assets/images/pontpont-logo.jpg';
            }

            // Web URL to view bag
            $prodId = urlencode((string)($p['id'] ?? ''));
            $viewUrl = $shopBaseUrl . '/index.php?product=' . $prodId;

            $element = [
                'title'     => $title,
                'subtitle'  => $subtitle,
                'image_url' => $img,
                'buttons'   => [
                    [
                        'type'  => 'web_url',
                        'url'   => $viewUrl,
                        'title' => '🛍️ အိတ်ကြည့်မည်'
                    ],
                    [
                        'type'  => 'web_url',
                        'url'   => $shopBaseUrl . '/index.php',
                        'title' => '🏪 ဆိုင်သို့ သွားမည်'
                    ]
                ]
            ];

            $elements[] = $element;
        }

        if (empty($elements)) {
            return null;
        }

        return [
            'attachment' => [
                'type'    => 'template',
                'payload' => [
                    'template_type' => 'generic',
                    'elements'      => $elements
                ]
            ]
        ];
    }
}

/**
 * Verify Facebook Page Access Token via Meta Graph API
 *
 * @param string $pageAccessToken
 * @return array ['ok' => bool, 'page' => array|null, 'error' => string|null]
 */
if (!function_exists('verifyFacebookPageAccessToken')) {
    function verifyFacebookPageAccessToken($pageAccessToken) {
        $pageAccessToken = trim($pageAccessToken);
        if (!$pageAccessToken) {
            return ['ok' => false, 'error' => 'Page Access Token မထည့်ရသေးပါ'];
        }

        // Method 1: Try reading basic page info via Graph API /me
        $endpoint = 'https://graph.facebook.com/v19.0/me?fields=id,name,category&access_token=' . urlencode($pageAccessToken);
        $res = makeHttpRequest($endpoint, 'GET', [], null, 15);

        if ($res['status'] === 200 && $res['body']) {
            $data = json_decode($res['body'], true);
            if (!empty($data['id'])) {
                return ['ok' => true, 'page' => $data];
            }
        }

        // Method 2: Test Messenger Send API endpoint (handles tokens without pages_read_engagement)
        $msgEndpoint = 'https://graph.facebook.com/v19.0/me/messages?access_token=' . urlencode($pageAccessToken);
        $testPayload = [
            'recipient' => ['id' => '0'],
            'message'   => ['text' => 'ping']
        ];
        $msgRes = makeHttpRequest($msgEndpoint, 'POST', ['Content-Type' => 'application/json'], $testPayload, 15);
        $msgBody = json_decode($msgRes['body'] ?? '', true);

        if (isset($msgBody['error'])) {
            $code = (int)($msgBody['error']['code'] ?? 0);
            $msg = $msgBody['error']['message'] ?? '';
            // Code 100 ("You cannot send messages to this id") confirms the token is valid and authorized for Messenger!
            if ($code === 100 || strpos($msg, 'cannot send messages to this id') !== false || strpos($msg, 'Parameter error') !== false) {
                return [
                    'ok' => true,
                    'page' => [
                        'name' => 'Pont Pont Facebook Page',
                        'id'   => 'Connected & Ready for Messenger'
                    ]
                ];
            }
            if ($code === 190) {
                return ['ok' => false, 'error' => 'Token မမှန်ကန်ပါ သို့မဟုတ် သက်တမ်းကုန်ဆုံးသွားပါပြီ (' . $msg . ')'];
            }
            return ['ok' => false, 'error' => "Meta Error ({$code}): {$msg}"];
        }

        return ['ok' => true, 'page' => ['name' => 'Pont Pont Facebook Page', 'id' => 'Active']];
    }
}

/**
 * Enforce 10-day retention and max 200 Q&A lines (100 turns) per session on `ai_chat_logs`
 */
if (!function_exists('pruneAiChatLogs')) {
    function pruneAiChatLogs($pdo, $sessionId = null) {
        if (!$pdo) return;
        try {
            // 1. Delete chat logs older than 10 days
            $cutoff = gmdate('Y-m-d\TH:i:s\Z', time() - (10 * 86400));
            $delOld = $pdo->prepare("DELETE FROM `ai_chat_logs` WHERE `createdAt` < ?");
            $delOld->execute([$cutoff]);

            // 2. Keep at most 100 Q&A turns (200 lines: 100 user + 100 bot) per session
            if ($sessionId !== null && $sessionId !== '') {
                $boundStmt = $pdo->prepare("SELECT `id` FROM `ai_chat_logs` WHERE `sessionId` = ? ORDER BY `id` DESC LIMIT 1 OFFSET 99");
                $boundStmt->execute([$sessionId]);
                $boundary = $boundStmt->fetch(PDO::FETCH_ASSOC);
                if ($boundary && !empty($boundary['id'])) {
                    $delExcess = $pdo->prepare("DELETE FROM `ai_chat_logs` WHERE `sessionId` = ? AND `id` < ?");
                    $delExcess->execute([$sessionId, (int)$boundary['id']]);
                }
            }
        } catch (\Throwable $e) {
            error_log('AI chat log prune warning: ' . $e->getMessage());
        }
    }
}

/**
 * Persist a single AI Chatbot conversation turn into MySQL `ai_chat_logs`
 */
if (!function_exists('logAiChatTurn')) {
    function logAiChatTurn($pdo, $params) {
        if (!$pdo) return;
        try {
            $sessionId = mb_substr(trim((string)($params['sessionId'] ?? 'unknown')), 0, 80);
            if ($sessionId === '') $sessionId = 'unknown';
            $channel = mb_substr(trim((string)($params['channel'] ?? 'web')), 0, 20);
            $userId = !empty($params['userId']) ? mb_substr(trim((string)$params['userId']), 0, 50) : null;
            $userName = !empty($params['userName']) ? mb_substr(trim((string)$params['userName']), 0, 100) : null;
            $userEmail = !empty($params['userEmail']) ? mb_substr(trim((string)$params['userEmail']), 0, 150) : null;
            $userMessage = (string)($params['userMessage'] ?? '');
            $botReply = (string)($params['botReply'] ?? '');
            $provider = !empty($params['provider']) ? mb_substr(trim((string)$params['provider']), 0, 50) : null;
            $model = !empty($params['model']) ? mb_substr(trim((string)$params['model']), 0, 100) : null;
            $createdAt = gmdate('Y-m-d\TH:i:s\Z');

            $stmt = $pdo->prepare("INSERT INTO `ai_chat_logs` (`sessionId`, `channel`, `userId`, `userName`, `userEmail`, `userMessage`, `botReply`, `provider`, `model`, `createdAt`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $sessionId,
                $channel,
                $userId,
                $userName,
                $userEmail,
                $userMessage,
                $botReply,
                $provider,
                $model,
                $createdAt
            ]);

            pruneAiChatLogs($pdo, $sessionId);
        } catch (\Throwable $e) {
            error_log('AI chat log insert warning: ' . $e->getMessage());
        }
    }
}

/**
 * --------------------------------------------------------------------------
 * TELEGRAM BOT API HELPERS (AI Auto-Reply & Webhook Setup)
 * --------------------------------------------------------------------------
 */

/**
 * Call Telegram Bot API method via JSON POST
 *
 * @param string $botToken
 * @param string $method
 * @param array $payload
 * @param int $timeout
 * @return array ['ok' => bool, 'status' => int, 'data' => array|null, 'error' => string|null]
 */
if (!function_exists('sendTelegramBotRequest')) {
    function sendTelegramBotRequest($botToken, $method, $payload = [], $timeout = 15) {
        $botToken = trim((string)$botToken);
        if ($botToken === '') {
            return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'Telegram Bot Token မထည့်ရသေးပါ'];
        }
        $endpoint = "https://api.telegram.org/bot{$botToken}/{$method}";
        $res = makeHttpRequest($endpoint, 'POST', ['Content-Type' => 'application/json'], $payload, $timeout);
        $decoded = json_decode($res['body'] ?? '', true);
        $isOk = ($res['status'] >= 200 && $res['status'] < 300 && !empty($decoded['ok']));
        return [
            'ok'     => $isOk,
            'status' => $res['status'],
            'data'   => $decoded,
            'error'  => $isOk ? null : ($decoded['description'] ?? ($res['body'] ?: 'Telegram API connection failed'))
        ];
    }
}

/**
 * Send Telegram chat action (e.g. 'typing')
 */
if (!function_exists('sendTelegramChatAction')) {
    function sendTelegramChatAction($botToken, $chatId, $action = 'typing') {
        return sendTelegramBotRequest($botToken, 'sendChatAction', [
            'chat_id' => $chatId,
            'action'  => $action
        ], 8);
    }
}

/**
 * Format Markdown-ish AI text safely into Telegram HTML, with plain-text fallback
 */
if (!function_exists('sendTelegramTextReply')) {
    function sendTelegramTextReply($botToken, $chatId, $text, $replyToMessageId = null) {
        // Strip Markdown image tags since product photos are sent separately via sendPhoto
        $clean = preg_replace('/!\[.*?\]\(.*?\)/u', '', (string)$text);
        $clean = trim(preg_replace("/\n{3,}/u", "\n\n", $clean));
        if ($clean === '') {
            return ['ok' => false, 'error' => 'Empty message'];
        }

        // Split cleanly by UTF-8 characters under Telegram's 4096 char limit
        $hasMb = function_exists('mb_strlen');
        $strLen = static function ($s) use ($hasMb) {
            return $hasMb ? mb_strlen($s, 'UTF-8') : strlen($s);
        };
        $strSub = static function ($s, $start, $len = null) use ($hasMb) {
            if ($hasMb) {
                return $len === null ? mb_substr($s, $start, null, 'UTF-8') : mb_substr($s, $start, $len, 'UTF-8');
            }
            return $len === null ? substr($s, $start) : substr($s, $start, $len);
        };
        $strRpos = static function ($s, $needle) use ($hasMb) {
            return $hasMb ? mb_strrpos($s, $needle, 0, 'UTF-8') : strrpos($s, $needle);
        };

        $chunks = [];
        $remaining = $clean;
        while ($strLen($remaining) > 3900) {
            $slice = $strSub($remaining, 0, 3900);
            $lastNewline = $strRpos($slice, "\n");
            if ($lastNewline !== false && $lastNewline > 2000) {
                $slice = $strSub($slice, 0, $lastNewline);
            }
            $chunks[] = trim($slice);
            $remaining = ltrim($strSub($remaining, $strLen($slice)));
        }
        if ($remaining !== '') {
            $chunks[] = $remaining;
        }

        $lastRes = ['ok' => true];
        foreach ($chunks as $idx => $chunk) {
            $escaped = htmlspecialchars($chunk, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            // Convert **bold** to <b>bold</b> safely on escaped text
            $htmlText = preg_replace('/\*\*(.+?)\*\*/su', '<b>$1</b>', $escaped);

            $payload = [
                'chat_id'                  => $chatId,
                'text'                     => $htmlText,
                'parse_mode'               => 'HTML',
                'disable_web_page_preview' => true
            ];
            if ($idx === 0 && $replyToMessageId) {
                $payload['reply_to_message_id'] = $replyToMessageId;
            }

            $res = sendTelegramBotRequest($botToken, 'sendMessage', $payload, 15);
            if (!$res['ok']) {
                // Fallback to plain text if HTML formatting was rejected
                $plainPayload = [
                    'chat_id'                  => $chatId,
                    'text'                     => str_replace('**', '', $chunk),
                    'disable_web_page_preview' => true
                ];
                if ($idx === 0 && $replyToMessageId) {
                    $plainPayload['reply_to_message_id'] = $replyToMessageId;
                }
                $res = sendTelegramBotRequest($botToken, 'sendMessage', $plainPayload, 15);
            }
            $lastRes = $res;
        }
        return $lastRes;
    }
}

/**
 * Send matching product cards with photos & inline website links to Telegram
 */
if (!function_exists('sendTelegramProductCards')) {
    function sendTelegramProductCards($botToken, $chatId, $products, $shopBaseUrl = 'https://pontpontbagshop.com') {
        if (empty($products) || !is_array($products)) {
            return;
        }
        $shopBaseUrl = rtrim($shopBaseUrl, '/');
        $items = array_slice($products, 0, 5);

        foreach ($items as $p) {
            $name = trim($p['nameMm'] ?: $p['nameEn'] ?: 'ပုံ့ပုံ့ အိတ်');
            $priceStr = number_format((int)($p['price'] ?? 0)) . ' Ks';
            $catStr = !empty($p['categoryMm']) ? " ({$p['categoryMm']})" : '';
            $wsStr = !empty($p['wholesalePrice']) ? "\n📦 လက်ကားဈေး: " . number_format((int)$p['wholesalePrice']) . ' Ks' : '';

            $caption = "👜 <b>" . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</b>"
                . htmlspecialchars($catStr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . "\n💰 ဈေးနှုန်း: <b>{$priceStr}</b>{$wsStr}";

            $img = trim((string)($p['image'] ?? ''));
            if ($img !== '' && !preg_match('#^https?://#i', $img)) {
                $img = $shopBaseUrl . '/' . ltrim($img, '/');
            }
            $vid = trim((string)($p['hoverVideo'] ?? ''));
            if ($vid !== '' && !preg_match('#^https?://#i', $vid)) {
                $vid = $shopBaseUrl . '/' . ltrim($vid, '/');
            }

            $prodId = urlencode((string)($p['id'] ?? ''));
            $viewUrl = $shopBaseUrl . '/index.php?product=' . $prodId;
            $replyMarkup = [
                'inline_keyboard' => [[
                    ['text' => '🛍️ ဝဘ်ဆိုက်တွင် ကြည့်မည် / မှာယူမည်', 'url' => $viewUrl]
                ]]
            ];

            $safeCaption = function_exists('mb_substr') ? mb_substr($caption, 0, 1000, 'UTF-8') : substr($caption, 0, 1000);
            if ($vid !== '' && preg_match('#^https?://#i', $vid)) {
                $vidRes = sendTelegramBotRequest($botToken, 'sendVideo', [
                    'chat_id'           => $chatId,
                    'video'             => $vid,
                    'caption'           => $safeCaption,
                    'parse_mode'        => 'HTML',
                    'supports_streaming'=> true,
                    'reply_markup'      => $replyMarkup
                ], 20);
                if ($vidRes['ok']) {
                    continue;
                }
            }

            if ($img !== '' && preg_match('#^https?://#i', $img)) {
                $photoRes = sendTelegramBotRequest($botToken, 'sendPhoto', [
                    'chat_id'      => $chatId,
                    'photo'        => $img,
                    'caption'      => $safeCaption,
                    'parse_mode'   => 'HTML',
                    'reply_markup' => $replyMarkup
                ], 15);
                if ($photoRes['ok']) {
                    continue;
                }
            }

            // Fallback to text card if photo URL isn't reachable by Telegram
            sendTelegramBotRequest($botToken, 'sendMessage', [
                'chat_id'                  => $chatId,
                'text'                     => $caption,
                'parse_mode'               => 'HTML',
                'disable_web_page_preview' => true,
                'reply_markup'             => $replyMarkup
            ], 12);
        }
    }
}

/**
 * Load recent conversation history from `ai_chat_logs` for multi-turn context (Telegram, Facebook, etc.)
 */
if (!function_exists('getRecentChatHistory')) {
    function getRecentChatHistory($pdo, $sessionId, $limit = 6) {
        if (!$pdo || $sessionId === '') {
            return [];
        }
        $history = [];
        try {
            $limit = max(1, min(10, (int)$limit));
            $stmt = $pdo->prepare("SELECT `userMessage`, `botReply` FROM `ai_chat_logs` WHERE `sessionId` = ? ORDER BY `id` DESC LIMIT {$limit}");
            $stmt->execute([$sessionId]);
            $rows = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));
            foreach ($rows as $row) {
                if (!empty($row['userMessage'])) {
                    $history[] = ['role' => 'user', 'text' => (string)$row['userMessage']];
                }
                if (!empty($row['botReply'])) {
                    $history[] = ['role' => 'bot', 'text' => (string)$row['botReply']];
                }
            }
        } catch (\Throwable $e) {}
        return $history;
    }
}

/**
 * Load recent Telegram conversation history from `ai_chat_logs` for multi-turn context
 */
if (!function_exists('getRecentTelegramChatHistory')) {
    function getRecentTelegramChatHistory($pdo, $sessionId, $limit = 6) {
        return getRecentChatHistory($pdo, $sessionId, $limit);
    }
}

/**
 * Verify Telegram Bot Token via `getMe` and register Webhook via `setWebhook`
 */
if (!function_exists('setupTelegramBotWebhook')) {
    function setupTelegramBotWebhook($botToken, $webhookUrl, $secretToken = '') {
        $botToken = trim((string)$botToken);
        if ($botToken === '') {
            return ['ok' => false, 'error' => 'Telegram Bot Token မထည့်ရသေးပါ'];
        }

        $meRes = sendTelegramBotRequest($botToken, 'getMe', [], 15);
        if (!$meRes['ok']) {
            return ['ok' => false, 'error' => 'Telegram Bot Token မမှန်ကန်ပါ: ' . ($meRes['error'] ?? 'Unknown error')];
        }
        $botInfo = $meRes['data']['result'] ?? [];

        $webhookPayload = [
            'url'             => $webhookUrl,
            'allowed_updates' => ['message']
        ];
        if (trim((string)$secretToken) !== '') {
            $webhookPayload['secret_token'] = trim((string)$secretToken);
        }

        $setRes = sendTelegramBotRequest($botToken, 'setWebhook', $webhookPayload, 15);
        if (!$setRes['ok']) {
            return [
                'ok'    => false,
                'bot'   => $botInfo,
                'error' => 'Webhook ချိတ်ဆက်မှု မအောင်မြင်ပါ: ' . ($setRes['error'] ?? 'setWebhook failed')
            ];
        }

        $infoRes = sendTelegramBotRequest($botToken, 'getWebhookInfo', [], 10);
        return [
            'ok'          => true,
            'bot'         => $botInfo,
            'webhookUrl'  => $webhookUrl,
            'webhookInfo' => $infoRes['data']['result'] ?? null
        ];
    }
}

/**
 * Inspect current Telegram Bot info (`getMe`) and Webhook status (`getWebhookInfo`)
 */
if (!function_exists('getTelegramBotWebhookStatus')) {
    function getTelegramBotWebhookStatus($botToken) {
        $botToken = trim((string)$botToken);
        if ($botToken === '') {
            return ['ok' => false, 'error' => 'Telegram Bot Token မထည့်ရသေးပါ'];
        }
        $meRes = sendTelegramBotRequest($botToken, 'getMe', [], 15);
        if (!$meRes['ok']) {
            return ['ok' => false, 'error' => 'Telegram Bot Token မမှန်ကန်ပါ: ' . ($meRes['error'] ?? 'Unknown error')];
        }
        $infoRes = sendTelegramBotRequest($botToken, 'getWebhookInfo', [], 15);
        return [
            'ok'          => true,
            'bot'         => $meRes['data']['result'] ?? [],
            'webhookInfo' => $infoRes['data']['result'] ?? null
        ];
    }
}

/**
 * Check if a Telegram user is an administrator or creator in a Telegram group/supergroup.
 */
if (!function_exists('isTelegramGroupAdmin')) {
    function isTelegramGroupAdmin($botToken, $chatId, $userId) {
        $res = sendTelegramBotRequest($botToken, 'getChatMember', [
            'chat_id' => $chatId,
            'user_id' => $userId
        ], 10);
        if (!$res['ok']) return false;
        $status = $res['data']['result']['status'] ?? '';
        return in_array($status, ['creator', 'administrator'], true);
    }
}

/**
 * Execute Telegram Group moderation commands (ban, unban, mute, unmute, kick, del, pin, unpin)
 * using the Telegram Bot API.
 */
if (!function_exists('executeTelegramGroupModeration')) {
    function executeTelegramGroupModeration($botToken, $chatId, $cmd, $targetUserId = null, $hours = 24, $targetMessageId = null) {
        $botToken = trim((string)$botToken);
        $chatId = trim((string)$chatId);
        $cmd = strtolower(ltrim(trim((string)$cmd), '/'));

        if ($botToken === '' || $chatId === '') {
            return ['ok' => false, 'error' => 'Telegram Bot Token နှင့် Chat/Group ID လိုအပ်ပါသည်။'];
        }

        if ($cmd === 'ban') {
            if (!$targetUserId) return ['ok' => false, 'error' => 'Ban လုပ်မည့် Telegram User ID လိုအပ်ပါသည်။'];
            $res = sendTelegramBotRequest($botToken, 'banChatMember', [
                'chat_id' => $chatId,
                'user_id' => $targetUserId
            ], 12);
            return $res['ok']
                ? ['ok' => true, 'message' => "🚫 User ({$targetUserId}) ကို Telegram Group မှ Ban လိုက်ပါပြီ။"]
                : ['ok' => false, 'error' => $res['error'] ?? 'banChatMember failed'];
        }

        if ($cmd === 'unban') {
            if (!$targetUserId) return ['ok' => false, 'error' => 'Unban လုပ်မည့် Telegram User ID လိုအပ်ပါသည်။'];
            $res = sendTelegramBotRequest($botToken, 'unbanChatMember', [
                'chat_id'        => $chatId,
                'user_id'        => $targetUserId,
                'only_if_banned' => true
            ], 12);
            return $res['ok']
                ? ['ok' => true, 'message' => "✅ User ({$targetUserId}) ကို Telegram Group မှ Ban ပြန်ဖြုတ်ပေးပြီးပါပြီ။"]
                : ['ok' => false, 'error' => $res['error'] ?? 'unbanChatMember failed'];
        }

        if ($cmd === 'mute') {
            if (!$targetUserId) return ['ok' => false, 'error' => 'Mute လုပ်မည့် Telegram User ID လိုအပ်ပါသည်။'];
            $hours = max(1, min(8760, (int)$hours));
            $res = sendTelegramBotRequest($botToken, 'restrictChatMember', [
                'chat_id'     => $chatId,
                'user_id'     => $targetUserId,
                'until_date'  => time() + ($hours * 3600),
                'permissions' => [
                    'can_send_messages'         => false,
                    'can_send_audios'           => false,
                    'can_send_documents'        => false,
                    'can_send_photos'           => false,
                    'can_send_videos'           => false,
                    'can_send_video_notes'      => false,
                    'can_send_voice_notes'      => false,
                    'can_send_polls'            => false,
                    'can_send_other_messages'   => false,
                    'can_add_web_page_previews' => false
                ]
            ], 12);
            return $res['ok']
                ? ['ok' => true, 'message' => "🔇 User ({$targetUserId}) ကို {$hours} နာရီ စကားပြောခွင့် ပိတ် (Mute) လိုက်ပါပြီ။"]
                : ['ok' => false, 'error' => $res['error'] ?? 'restrictChatMember failed'];
        }

        if ($cmd === 'unmute') {
            if (!$targetUserId) return ['ok' => false, 'error' => 'Unmute လုပ်မည့် Telegram User ID လိုအပ်ပါသည်။'];
            $res = sendTelegramBotRequest($botToken, 'restrictChatMember', [
                'chat_id'     => $chatId,
                'user_id'     => $targetUserId,
                'permissions' => [
                    'can_send_messages'         => true,
                    'can_send_audios'           => true,
                    'can_send_documents'        => true,
                    'can_send_photos'           => true,
                    'can_send_videos'           => true,
                    'can_send_video_notes'      => true,
                    'can_send_voice_notes'      => true,
                    'can_send_polls'            => true,
                    'can_send_other_messages'   => true,
                    'can_add_web_page_previews' => true
                ]
            ], 12);
            return $res['ok']
                ? ['ok' => true, 'message' => "🔊 User ({$targetUserId}) ကို Mute ပြန်ဖွင့်ပေးလိုက်ပါပြီ။"]
                : ['ok' => false, 'error' => $res['error'] ?? 'restrictChatMember failed'];
        }

        if ($cmd === 'kick') {
            if (!$targetUserId) return ['ok' => false, 'error' => 'Kick လုပ်မည့် Telegram User ID လိုအပ်ပါသည်။'];
            $banRes = sendTelegramBotRequest($botToken, 'banChatMember', [
                'chat_id' => $chatId,
                'user_id' => $targetUserId
            ], 12);
            if (!$banRes['ok']) {
                return ['ok' => false, 'error' => $banRes['error'] ?? 'kick (banChatMember) failed'];
            }
            sendTelegramBotRequest($botToken, 'unbanChatMember', [
                'chat_id' => $chatId,
                'user_id' => $targetUserId
            ], 12);
            return ['ok' => true, 'message' => "👢 User ({$targetUserId}) ကို Telegram Group မှ Kick ထုတ်လိုက်ပါပြီ။"];
        }

        if ($cmd === 'del') {
            if (!$targetMessageId) return ['ok' => false, 'error' => 'ဖျက်မည့် Message ကို Reply ပြန်၍ /del ရိုက်ပါ။'];
            $res = sendTelegramBotRequest($botToken, 'deleteMessage', [
                'chat_id'    => $chatId,
                'message_id' => (int)$targetMessageId
            ], 10);
            return $res['ok']
                ? ['ok' => true, 'message' => '🗑️ မက်ဆေ့ချ်ကို ဖျက်လိုက်ပါပြီ။']
                : ['ok' => false, 'error' => $res['error'] ?? 'deleteMessage failed'];
        }

        if ($cmd === 'pin') {
            if (!$targetMessageId) return ['ok' => false, 'error' => 'Pin လုပ်မည့် Message ကို Reply ပြန်၍ /pin ရိုက်ပါ။'];
            $res = sendTelegramBotRequest($botToken, 'pinChatMessage', [
                'chat_id'    => $chatId,
                'message_id' => (int)$targetMessageId
            ], 10);
            return $res['ok']
                ? ['ok' => true, 'message' => '📌 မက်ဆေ့ချ်ကို Pin လုပ်လိုက်ပါပြီ။']
                : ['ok' => false, 'error' => $res['error'] ?? 'pinChatMessage failed'];
        }

        if ($cmd === 'unpin') {
            $payload = ['chat_id' => $chatId];
            if ($targetMessageId) $payload['message_id'] = (int)$targetMessageId;
            $res = sendTelegramBotRequest($botToken, 'unpinChatMessage', $payload, 10);
            return $res['ok']
                ? ['ok' => true, 'message' => '📍 Pin ဖြုတ်လိုက်ပါပြီ။']
                : ['ok' => false, 'error' => $res['error'] ?? 'unpinChatMessage failed'];
        }

        return ['ok' => false, 'error' => 'Unknown Telegram moderation command'];
    }
}

/**
 * Generate Digital Marketing Plans, Content Calendars, Ad Copies & Promo Strategies
 * using the Gemini API key already configured for AI Chat (`chatbot_config`).
 */
if (!function_exists('generateDigitalMarketingPlanWithGemini')) {
    function generateDigitalMarketingPlanWithGemini($pdo, $toolType, $params = []) {
        $cfg = null;
        try {
            $stmt = $pdo->query("SELECT provider, apiKey, model FROM chatbot_config WHERE id = 1 LIMIT 1");
            $cfg = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {}

        $apiKey = trim((string)($cfg['apiKey'] ?? ''));
        $savedModel = trim((string)($cfg['model'] ?? ''));

        if ($apiKey === '') {
            return [
                'ok'    => false,
                'error' => 'Chat အတွက် Gemini API Key မထည့်သွင်းရသေးပါ။ "AI Chatbot ဆက်တင်များ" Tab တွင် Gemini API Key ကို ဦးစွာ ဖြည့်သွင်းသိမ်းဆည်းပေးပါ။'
            ];
        }

        $allowedTools = ['full_plan', 'content_calendar', 'ad_copy', 'promo_strategy'];
        if (!in_array($toolType, $allowedTools, true)) {
            $toolType = 'full_plan';
        }

        $liveShopContext = buildLiveShopContextForAI($pdo);
        $shopBaseUrl = getShopBaseUrl($pdo);

        // Optional specific product lookup for richer focus
        $focusProductContext = '';
        $productId = trim((string)($params['productId'] ?? ''));
        if ($productId !== '' && $productId !== 'all') {
            try {
                $pStmt = $pdo->prepare("SELECT id, productCode, nameEn, nameMm, category, categoryMm, badge, price, originalPrice, wholesalePrice, material, dimensions, stock, outOfStock, descriptionMm, descriptionEn FROM products WHERE id = ? LIMIT 1");
                $pStmt->execute([$productId]);
                $pRow = $pStmt->fetch(PDO::FETCH_ASSOC);
                if ($pRow) {
                    $focusProductContext = "\n[SELECTED FOCUS PRODUCT]\n"
                        . "- Name: {$pRow['nameEn']} ({$pRow['nameMm']})\n"
                        . "- Category: {$pRow['category']} ({$pRow['categoryMm']})\n"
                        . "- Retail Price: " . number_format((int)$pRow['price']) . " Ks"
                        . (!empty($pRow['originalPrice']) ? " (Original: " . number_format((int)$pRow['originalPrice']) . " Ks)" : "")
                        . (!empty($pRow['wholesalePrice']) ? " | Wholesale (5+ pcs): " . number_format((int)$pRow['wholesalePrice']) . " Ks" : "")
                        . "\n- Material: {$pRow['material']} | Size: {$pRow['dimensions']}\n"
                        . (!empty($pRow['descriptionMm']) ? "- Description (MM): {$pRow['descriptionMm']}\n" : "")
                        . (!empty($pRow['descriptionEn']) ? "- Description (EN): {$pRow['descriptionEn']}\n" : "");
                }
            } catch (\Throwable $e) {}
        }

        $goal = trim((string)($params['goal'] ?? 'အရောင်းမြှင့်တင်ရန် (Sales Boost)'));
        $audience = trim((string)($params['audience'] ?? 'ရုံးဝန်ထမ်း အမျိုးသမီးများနှင့် ဖက်ရှင်စိတ်ဝင်စားသူများ (အသက် ၂၀-၄၀)'));
        $platforms = trim((string)($params['platforms'] ?? 'Facebook, TikTok, Telegram'));
        $duration = trim((string)($params['duration'] ?? '30 Days'));
        $budget = trim((string)($params['budget'] ?? 'Medium (300,000 - 800,000 Ks/month)'));
        $tone = trim((string)($params['tone'] ?? 'Friendly, Trendy & Trustworthy'));
        $language = trim((string)($params['language'] ?? 'my'));
        $extraNotes = trim((string)($params['extraNotes'] ?? ''));

        $langInstruction = ($language === 'en')
            ? "Write the entire response in clear, professional English."
            : (($language === 'bilingual')
                ? "Write primarily in natural, persuasive Myanmar (Burmese) language with key marketing terms and hashtags in English."
                : "Write the entire plan in natural, engaging, practical Myanmar (Burmese) language (use English only for standard marketing terms like CTA, ROI, Reel, KPI, Hashtags where natural).");

        $systemPrompt = "You are an expert Senior Digital Marketing Strategist specializing in Myanmar e-commerce, fashion & handbag retail/wholesale brands.\n"
            . "You are creating actionable marketing plans exclusively for \"Pont Pont Handbag Shop\" (ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး), based in Mandalay, Myanmar (Website: {$shopBaseUrl}).\n"
            . "CRITICAL RULES:\n"
            . "1. Always ground your recommendations in the shop's ACTUAL live products, exact MMK prices, wholesale prices, categories, active coupons, and payment methods provided below.\n"
            . "2. Never invent fake product names or fake prices.\n"
            . "3. Tailor strategies to Myanmar consumer behavior (Facebook Page + Messenger ordering, TikTok short videos/Lives, Telegram channel updates, KPay/WavePay/KBZ bank transfers, Mandalay local delivery & Yangon/nationwide highway express delivery).\n"
            . "4. Format output cleanly using Markdown headings (##, ###), bullet points, bold text, and tables where helpful.\n"
            . "5. {$langInstruction}\n\n"
            . $liveShopContext . $focusProductContext;

        if ($toolType === 'content_calendar') {
            $userPrompt = "Create a detailed Social Media Content Calendar for Pont Pont Handbag Shop.\n"
                . "- Duration: {$duration}\n"
                . "- Target Platforms: {$platforms}\n"
                . "- Target Audience: {$audience}\n"
                . "- Brand Tone: {$tone}\n"
                . ($extraNotes !== '' ? "- Special Focus / Notes: {$extraNotes}\n" : "")
                . "\nInclude:\n"
                . "1. Content Pillar breakdown (% Educational/Styling, % Product Showcase, % Social Proof/Reviews, % Promo/Urgency)\n"
                . "2. Day-by-day posting schedule (Markdown table or clear daily blocks) with: Day, Platform, Post Format (Reel/Video, Carousel, Photo, Live, Story), Hook/Headline, Caption Idea featuring real products/prices, Best Posting Time (Myanmar Time), and CTA.\n"
                . "3. Recommended Myanmar & English Hashtags.";
        } elseif ($toolType === 'ad_copy') {
            $userPrompt = "Write 3 high-converting Social Media Ad Copies & Captions for Pont Pont Handbag Shop.\n"
                . "- Target Platforms: {$platforms}\n"
                . "- Target Audience: {$audience}\n"
                . "- Tone / Style: {$tone}\n"
                . "- Campaign Goal: {$goal}\n"
                . ($extraNotes !== '' ? "- Special Offer / Notes: {$extraNotes}\n" : "")
                . "\nProvide 3 distinct ready-to-post variations:\n"
                . "1. **Variation 1: Emotional & Lifestyle Storytelling** (Relatable daily/office/event story)\n"
                . "2. **Variation 2: Feature, Quality & Value Breakdown** (Highlight material, size, retail & wholesale price, payment convenience)\n"
                . "3. **Variation 3: Urgent Promo / Direct Sales & TikTok Short Video Script** (Strong 3-second hook, body, scarcity/CTA to Messenger or website)\n"
                . "Each variation must include an attention-grabbing Headline, full post caption with tasteful emojis, clear CTA, and Hashtags.";
        } elseif ($toolType === 'promo_strategy') {
            $userPrompt = "Design a practical Sales Promotion & Revenue Boost Strategy for Pont Pont Handbag Shop.\n"
                . "- Primary Goal: {$goal}\n"
                . "- Target Audience: {$audience}\n"
                . "- Budget / Discount Scope: {$budget}\n"
                . "- Platforms: {$platforms}\n"
                . ($extraNotes !== '' ? "- Extra Context / Notes: {$extraNotes}\n" : "")
                . "\nInclude:\n"
                . "1. **3 Creative Promotion Mechanics** (e.g., Bundle Deal, Payday Flash Sale, Tiered Discount, Free Delivery threshold, or Wholesale 5+ pcs push) using actual products & prices.\n"
                . "2. **Coupon Code & Urgency Ideas** (how to complement existing active coupons).\n"
                . "3. **Messenger / Telegram Broadcast Script** (ready-to-send message to existing customers).\n"
                . "4. **Execution Checklist & Expected Impact (KPIs)**.";
        } else {
            // full_plan
            $userPrompt = "Create a comprehensive Digital Marketing Plan for Pont Pont Handbag Shop.\n"
                . "- Campaign Goal: {$goal}\n"
                . "- Duration: {$duration}\n"
                . "- Target Audience: {$audience}\n"
                . "- Marketing Budget: {$budget}\n"
                . "- Primary Channels: {$platforms}\n"
                . "- Tone: {$tone}\n"
                . ($extraNotes !== '' ? "- Extra Notes / Special Offers: {$extraNotes}\n" : "")
                . "\nStructure the plan clearly with:\n"
                . "1. **Executive Summary & Campaign Objectives** (SMART goals)\n"
                . "2. **Target Customer Persona & Pain Points** (in Myanmar market)\n"
                . "3. **Product & Offer Positioning** (highlight specific real bags, retail vs. wholesale pricing, and active coupons)\n"
                . "4. **Channel Strategy & Content Pillars** (Facebook, TikTok, Telegram, Website)\n"
                . "5. **Week-by-Week Action Plan** (clear timeline)\n"
                . "6. **Ad Budget Allocation** (recommended % and MMK split across awareness, retargeting, and conversion)\n"
                . "7. **KPIs & Tracking Checklist** (how the shop owner should measure success).";
        }

        // Always use Gemini API with the chat Gemini API key
        $modelsToTry = [];
        if ($savedModel !== '' && stripos($savedModel, 'gemini') !== false) {
            $modelsToTry[] = $savedModel;
        }
        $modelsToTry = array_values(array_unique(array_merge($modelsToTry, [
            'gemini-flash-lite-latest',
            'gemini-3.1-flash-lite',
            'gemini-3-flash-preview',
            'gemini-3.1-flash-lite-preview'
        ])));

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]]
            ],
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [['text' => $userPrompt]]
                ]
            ],
            'generationConfig' => [
                'temperature'     => 0.75,
                'maxOutputTokens' => 8192
            ]
        ];

        $lastError = null;
        foreach ($modelsToTry as $tryModel) {
            if ($tryModel === '') continue;
            $geminiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$tryModel}:generateContent?key=" . urlencode($apiKey);
            $res = makeHttpRequest($geminiUrl, 'POST', [
                'Content-Type'   => 'application/json',
                'x-goog-api-key' => $apiKey
            ], $payload, 45);

            if ($res['status'] >= 200 && $res['status'] < 300 && !empty($res['body'])) {
                $data = json_decode($res['body'], true);
                $parts = $data['candidates'][0]['content']['parts'] ?? [];
                $replyParts = [];
                foreach ($parts as $part) {
                    if (empty($part['thought']) && isset($part['text'])) {
                        $replyParts[] = $part['text'];
                    }
                }
                $reply = trim(implode('', $replyParts));
                if ($reply !== '') {
                    return [
                        'ok'      => true,
                        'content' => $reply,
                        'model'   => $tryModel
                    ];
                }
            } else {
                $errDec = json_decode($res['body'] ?? '', true);
                $errMsg = $errDec['error']['message'] ?? ($res['body'] ?: 'Connection failed or timed out');
                $lastError = "Google Gemini API Error (HTTP {$res['status']}, {$tryModel}): {$errMsg}";
            }
        }

        return [
            'ok'    => false,
            'error' => $lastError ?: 'Gemini API မှ တုံ့ပြန်မှု မရရှိပါ (API Key နှင့် အင်တာနက်ချိတ်ဆက်မှုကို စစ်ဆေးပါ)'
        ];
    }
}

/**
 * Ensure `assets/uploads/marketing/` directory exists and return [absDir, relPrefix].
 */
if (!function_exists('ensureMarketingUploadDir')) {
    function ensureMarketingUploadDir() {
        $rootDir = dirname(__DIR__);
        $relPrefix = 'assets/uploads/marketing';
        $absDir = $rootDir . '/' . $relPrefix;
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0755, true);
        }
        return [$absDir, $relPrefix];
    }
}

/**
 * Generate a Marketing Image using Gemini API (same API key as Chat).
 * Supports optional product context + reference product photo.
 */
if (!function_exists('generateMarketingImageWithGemini')) {
    function generateMarketingImageWithGemini($pdo, $params = []) {
        $apiKey = '';
        try {
            $stmt = $pdo->query("SELECT apiKey FROM chatbot_config WHERE id = 1 LIMIT 1");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $apiKey = trim((string)($row['apiKey'] ?? ''));
        } catch (\Throwable $e) {}

        if ($apiKey === '') {
            return [
                'ok'    => false,
                'error' => 'Chat အတွက် Gemini API Key မထည့်သွင်းရသေးပါ။ "AI Chatbot ဆက်တင်များ" Tab တွင် Gemini API Key ကို ဦးစွာ ဖြည့်သွင်းပေးပါ။'
            ];
        }

        $userPrompt = trim((string)($params['prompt'] ?? ''));
        $style = trim((string)($params['style'] ?? 'Luxury Studio Product Photography'));
        $aspectRatio = trim((string)($params['aspectRatio'] ?? '1:1'));
        if (!in_array($aspectRatio, ['1:1', '4:5', '9:16', '16:9', '3:4', '4:3'], true)) {
            $aspectRatio = '1:1';
        }
        $productId = trim((string)($params['productId'] ?? 'all'));
        $useProductImage = !empty($params['useProductImage']);

        $productContext = '';
        $refImageInline = null;
        if ($productId !== '' && $productId !== 'all') {
            try {
                $pStmt = $pdo->prepare("SELECT nameEn, nameMm, category, badge, price, material, image FROM products WHERE id = ? LIMIT 1");
                $pStmt->execute([$productId]);
                $pRow = $pStmt->fetch(PDO::FETCH_ASSOC);
                if ($pRow) {
                    $productContext = "Featured product: {$pRow['nameEn']} ({$pRow['category']}"
                        . (!empty($pRow['badge']) ? ", brand {$pRow['badge']}" : "")
                        . (!empty($pRow['material']) ? ", material {$pRow['material']}" : "")
                        . "). ";
                    if ($useProductImage && !empty($pRow['image'])) {
                        $imgRel = ltrim((string)$pRow['image'], '/');
                        $imgAbs = dirname(__DIR__) . '/' . $imgRel;
                        if (is_file($imgAbs) && is_readable($imgAbs) && filesize($imgAbs) <= 6 * 1024 * 1024) {
                            $rawBytes = @file_get_contents($imgAbs);
                            if ($rawBytes !== false) {
                                $ext = strtolower(pathinfo($imgAbs, PATHINFO_EXTENSION));
                                $mime = ($ext === 'png') ? 'image/png' : (($ext === 'webp') ? 'image/webp' : 'image/jpeg');
                                $refImageInline = [
                                    'mimeType' => $mime,
                                    'data'     => base64_encode($rawBytes)
                                ];
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        if ($userPrompt === '' && $productContext === '') {
            return ['ok' => false, 'error' => 'ပုံဖန်တီးရန် Prompt (မြင်ကွင်းဖော်ပြချက်) ရေးသားပေးပါ။'];
        }

        $finalPrompt = "Create a high-end commercial digital marketing visual for Pont Pont Handbag Shop. "
            . "Style: {$style}. Aspect ratio composition: {$aspectRatio}. "
            . $productContext
            . ($refImageInline ? "Use the provided reference handbag photo accurately while placing it into the new marketing scene. " : "")
            . ($userPrompt !== '' ? "Scene details: {$userPrompt}" : "Elegant boutique handbag showcase with warm studio lighting, crisp textures, and editorial luxury aesthetics.");

        $parts = [['text' => $finalPrompt]];
        if ($refImageInline) {
            $parts[] = ['inlineData' => $refImageInline];
        }

        $geminiImageModels = [];
        $imagenModels = [];
        $listModelsErr = null;

        // Dynamically discover image-capable Gemini & Imagen models available for this API key
        try {
            $mListRes = makeHttpRequest("https://generativelanguage.googleapis.com/v1beta/models?key=" . urlencode($apiKey), 'GET', ['x-goog-api-key' => $apiKey], null, 15);
            if ($mListRes['status'] === 200 && !empty($mListRes['body'])) {
                $mData = json_decode($mListRes['body'], true);
                if (!empty($mData['models']) && is_array($mData['models'])) {
                    foreach ($mData['models'] as $m) {
                        $mName = str_replace('models/', '', (string)($m['name'] ?? ''));
                        $methods = $m['supportedGenerationMethods'] ?? [];
                        if ($mName === '') continue;
                        if (in_array('generateContent', $methods, true) && preg_match('/(image|nano-banana)/i', $mName)) {
                            $geminiImageModels[] = $mName;
                        }
                        if (in_array('predict', $methods, true) && stripos($mName, 'imagen') !== false) {
                            $imagenModels[] = $mName;
                        }
                    }
                }
            } else {
                $errDec = json_decode($mListRes['body'] ?? '', true);
                $listModelsErr = $errDec['error']['message'] ?? ("ListModels HTTP " . $mListRes['status']);
            }
        } catch (\Throwable $e) {
            $listModelsErr = $e->getMessage();
        }

        $geminiImageModels = array_values(array_unique($geminiImageModels));
        $imagenModels = array_values(array_unique($imagenModels));

        if (empty($geminiImageModels) && empty($imagenModels)) {
            return [
                'ok'    => false,
                'error' => 'သင်၏ Gemini API Key တွင် Image Generation Model များ မတွေ့ရှိပါ။'
                    . ($listModelsErr ? " ({$listModelsErr})" : ' (Google AI Studio တွင် Billing / Image Generation Model ခွင့်ပြုချက်ကို စစ်ဆေးပါ)')
            ];
        }

        $payload = [
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => $parts
                ]
            ],
            'generationConfig' => [
                'responseModalities' => ['TEXT', 'IMAGE']
            ]
        ];

        $errors = [];
        foreach ($geminiImageModels as $tryModel) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$tryModel}:generateContent?key=" . urlencode($apiKey);
            $res = makeHttpRequest($url, 'POST', [
                'Content-Type'   => 'application/json',
                'x-goog-api-key' => $apiKey
            ], $payload, 60);

            if ($res['status'] >= 200 && $res['status'] < 300 && !empty($res['body'])) {
                $data = json_decode($res['body'], true);
                $candParts = $data['candidates'][0]['content']['parts'] ?? [];
                foreach ($candParts as $cp) {
                    $inline = $cp['inlineData'] ?? ($cp['inline_data'] ?? null);
                    if ($inline && !empty($inline['data'])) {
                        $mimeType = $inline['mimeType'] ?? ($inline['mime_type'] ?? 'image/png');
                        $ext = 'png';
                        if (strpos($mimeType, 'jpeg') !== false || strpos($mimeType, 'jpg') !== false) $ext = 'jpg';
                        elseif (strpos($mimeType, 'webp') !== false) $ext = 'webp';

                        $bin = base64_decode($inline['data']);
                        if ($bin !== false) {
                            [$absDir, $relPrefix] = ensureMarketingUploadDir();
                            $fname = 'mkt_img_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                            if (@file_put_contents($absDir . '/' . $fname, $bin) !== false) {
                                return [
                                    'ok'          => true,
                                    'filePath'    => $relPrefix . '/' . $fname,
                                    'mimeType'    => $mimeType,
                                    'aspectRatio' => $aspectRatio,
                                    'model'       => $tryModel,
                                    'prompt'      => $finalPrompt
                                ];
                            }
                        }
                    }
                }
                $errors[] = "{$tryModel}: returned no image data";
            } else {
                $errDec = json_decode($res['body'] ?? '', true);
                $errMsg = $errDec['error']['message'] ?? ($res['body'] ?: 'Connection failed or timed out');
                $errors[] = "{$tryModel} (HTTP {$res['status']}): {$errMsg}";
            }
        }

        // Try discovered Imagen :predict models if native Gemini image models failed (and no inline reference image)
        if (!$refImageInline && !empty($imagenModels)) {
            $imagenPayload = [
                'instances' => [['prompt' => $finalPrompt]],
                'parameters' => [
                    'sampleCount' => 1,
                    'aspectRatio' => in_array($aspectRatio, ['1:1', '3:4', '4:3', '9:16', '16:9'], true) ? $aspectRatio : '1:1'
                ]
            ];
            foreach ($imagenModels as $imModel) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$imModel}:predict?key=" . urlencode($apiKey);
                $res = makeHttpRequest($url, 'POST', [
                    'Content-Type'   => 'application/json',
                    'x-goog-api-key' => $apiKey
                ], $imagenPayload, 60);
                if ($res['status'] >= 200 && $res['status'] < 300 && !empty($res['body'])) {
                    $data = json_decode($res['body'], true);
                    $b64 = $data['predictions'][0]['bytesBase64Encoded'] ?? '';
                    $mimeType = $data['predictions'][0]['mimeType'] ?? 'image/png';
                    if ($b64 !== '') {
                        $bin = base64_decode($b64);
                        if ($bin !== false) {
                            [$absDir, $relPrefix] = ensureMarketingUploadDir();
                            $ext = (strpos($mimeType, 'jpeg') !== false) ? 'jpg' : 'png';
                            $fname = 'mkt_img_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                            if (@file_put_contents($absDir . '/' . $fname, $bin) !== false) {
                                return [
                                    'ok'          => true,
                                    'filePath'    => $relPrefix . '/' . $fname,
                                    'mimeType'    => $mimeType,
                                    'aspectRatio' => $aspectRatio,
                                    'model'       => $imModel,
                                    'prompt'      => $finalPrompt
                                ];
                            }
                        }
                    }
                } else {
                    $errDec = json_decode($res['body'] ?? '', true);
                    $errMsg = $errDec['error']['message'] ?? ($res['body'] ?: 'Connection failed');
                    $errors[] = "{$imModel} (HTTP {$res['status']}): {$errMsg}";
                }
            }
        }

        return [
            'ok'    => false,
            'error' => !empty($errors) ? implode(' | ', $errors) : 'Gemini API ဖြင့် ပုံဖန်တီး၍ မရရှိပါ'
        ];
    }
}

/**
 * Start a Marketing Video Generation job using Google Veo via Gemini API (:predictLongRunning).
 */
if (!function_exists('startMarketingVideoWithVeo')) {
    function startMarketingVideoWithVeo($pdo, $params = []) {
        $apiKey = '';
        try {
            $stmt = $pdo->query("SELECT apiKey FROM chatbot_config WHERE id = 1 LIMIT 1");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $apiKey = trim((string)($row['apiKey'] ?? ''));
        } catch (\Throwable $e) {}

        if ($apiKey === '') {
            return [
                'ok'    => false,
                'error' => 'Chat အတွက် Gemini API Key မထည့်သွင်းရသေးပါ။ "AI Chatbot ဆက်တင်များ" Tab တွင် Gemini API Key ကို ဦးစွာ ဖြည့်သွင်းပေးပါ။'
            ];
        }

        $userPrompt = trim((string)($params['prompt'] ?? ''));
        $style = trim((string)($params['style'] ?? 'Cinematic Luxury Commercial'));
        $aspectRatio = trim((string)($params['aspectRatio'] ?? '9:16'));
        if (!in_array($aspectRatio, ['9:16', '16:9'], true)) {
            $aspectRatio = '9:16';
        }
        $durationSeconds = (int)($params['durationSeconds'] ?? 8);
        if (!in_array($durationSeconds, [5, 6, 8], true)) {
            $durationSeconds = 8;
        }
        $productId = trim((string)($params['productId'] ?? 'all'));

        $productContext = '';
        if ($productId !== '' && $productId !== 'all') {
            try {
                $pStmt = $pdo->prepare("SELECT nameEn, category, badge, material FROM products WHERE id = ? LIMIT 1");
                $pStmt->execute([$productId]);
                $pRow = $pStmt->fetch(PDO::FETCH_ASSOC);
                if ($pRow) {
                    $productContext = "Featuring a luxury {$pRow['nameEn']} ({$pRow['category']}"
                        . (!empty($pRow['material']) ? ", {$pRow['material']}" : "")
                        . "). ";
                }
            } catch (\Throwable $e) {}
        }

        if ($userPrompt === '' && $productContext === '') {
            return ['ok' => false, 'error' => 'ဗီဒီယိုဖန်တီးရန် Prompt (မြင်ကွင်းဖော်ပြချက်) ရေးသားပေးပါ။'];
        }

        $finalPrompt = "Commercial marketing video for a luxury women's handbag boutique. "
            . "Style: {$style}. "
            . $productContext
            . ($userPrompt !== '' ? $userPrompt : "Smooth slow-motion orbital camera shot of a stylish women's handbag on a marble pedestal with warm golden hour sunlight and soft bokeh.");

        $veoModels = [];
        $availableVideoModels = [];
        try {
            $mListRes = makeHttpRequest("https://generativelanguage.googleapis.com/v1beta/models?key=" . urlencode($apiKey), 'GET', ['x-goog-api-key' => $apiKey], null, 15);
            if ($mListRes['status'] === 200 && !empty($mListRes['body'])) {
                $mData = json_decode($mListRes['body'], true);
                if (!empty($mData['models']) && is_array($mData['models'])) {
                    foreach ($mData['models'] as $m) {
                        $mName = str_replace('models/', '', (string)($m['name'] ?? ''));
                        $methods = $m['supportedGenerationMethods'] ?? [];
                        if ($mName !== '' && (in_array('predictLongRunning', $methods, true) || stripos($mName, 'veo') !== false)) {
                            $availableVideoModels[] = $mName;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {}

        if (!empty($availableVideoModels)) {
            $veoModels = array_values(array_unique($availableVideoModels));
        } else {
            return [
                'ok'    => false,
                'error' => 'သင်၏ Gemini API Key တွင် Veo Video Generation (predictLongRunning) Model များ မတွေ့ရှိပါ။ (Google AI Studio တွင် Veo ကို အသုံးပြုရန် Paid / Billing Enabled API Key လိုအပ်ပါသည်။ Image Generation နှင့် Marketing Plan Tools များကိုမူ ပုံမှန်အတိုင်း အသုံးပြုနိုင်ပါသည်။)'
            ];
        }

        $payload = [
            'instances' => [
                ['prompt' => $finalPrompt]
            ],
            'parameters' => [
                'sampleCount'     => 1,
                'aspectRatio'     => $aspectRatio,
                'durationSeconds' => $durationSeconds
            ]
        ];

        $errors = [];
        foreach ($veoModels as $tryModel) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$tryModel}:predictLongRunning";
            $res = makeHttpRequest($url, 'POST', [
                'Content-Type'   => 'application/json',
                'x-goog-api-key' => $apiKey
            ], $payload, 30);

            if ($res['status'] >= 200 && $res['status'] < 300 && !empty($res['body'])) {
                $data = json_decode($res['body'], true);
                if (!empty($data['name'])) {
                    return [
                        'ok'            => true,
                        'operationName' => $data['name'],
                        'model'         => $tryModel,
                        'aspectRatio'   => $aspectRatio,
                        'prompt'        => $finalPrompt
                    ];
                }
            } else {
                $errDec = json_decode($res['body'] ?? '', true);
                $errMsg = $errDec['error']['message'] ?? ($res['body'] ?: 'Connection failed');
                $errors[] = "{$tryModel} (HTTP {$res['status']}): {$errMsg}";
            }
        }

        return [
            'ok'    => false,
            'error' => !empty($errors) ? implode(' | ', $errors) : 'Veo Video API ဖြင့် စတင်၍ မရရှိပါ'
        ];
    }
}

/**
 * Poll a Veo long-running operation and download the finished MP4 into `assets/uploads/marketing/`.
 */
if (!function_exists('pollMarketingVideoWithVeo')) {
    function pollMarketingVideoWithVeo($pdo, $operationName) {
        $operationName = trim((string)$operationName);
        if ($operationName === '' || !preg_match('/^[a-zA-Z0-9_\-\/\.]+$/', $operationName)) {
            return ['ok' => false, 'done' => true, 'error' => 'Invalid operation name'];
        }

        $apiKey = '';
        try {
            $stmt = $pdo->query("SELECT apiKey FROM chatbot_config WHERE id = 1 LIMIT 1");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $apiKey = trim((string)($row['apiKey'] ?? ''));
        } catch (\Throwable $e) {}

        if ($apiKey === '') {
            return ['ok' => false, 'done' => true, 'error' => 'Gemini API Key not configured'];
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/" . ltrim($operationName, '/');
        $res = makeHttpRequest($url, 'GET', [
            'x-goog-api-key' => $apiKey
        ], null, 20);

        if ($res['status'] < 200 || $res['status'] >= 300 || empty($res['body'])) {
            return ['ok' => false, 'done' => false, 'error' => 'Operation status check failed (HTTP ' . $res['status'] . ')'];
        }

        $data = json_decode($res['body'], true);
        if (empty($data['done'])) {
            return ['ok' => true, 'done' => false];
        }

        if (!empty($data['error'])) {
            return [
                'ok'    => false,
                'done'  => true,
                'error' => $data['error']['message'] ?? 'Video generation failed'
            ];
        }

        $videoUri = $data['response']['generateVideoResponse']['generatedSamples'][0]['video']['uri']
            ?? ($data['response']['generatedVideos'][0]['video']['uri'] ?? '');

        if ($videoUri === '') {
            return [
                'ok'    => false,
                'done'  => true,
                'error' => 'Video generation finished but no video URI was returned.'
            ];
        }

        // Download MP4 binary using curl with x-goog-api-key header
        if (!isSafeExternalUrl($videoUri)) {
            return ['ok' => false, 'done' => true, 'error' => 'Unsafe video download URI'];
        }

        [$absDir, $relPrefix] = ensureMarketingUploadDir();
        $fname = 'mkt_vid_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.mp4';
        $destPath = $absDir . '/' . $fname;

        $fp = @fopen($destPath, 'wb');
        if (!$fp) {
            return ['ok' => false, 'done' => true, 'error' => 'Cannot write video file to uploads directory'];
        }

        $ch = curl_init($videoUri);
        curl_setopt_array($ch, [
            CURLOPT_FILE           => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_HTTPHEADER     => ['x-goog-api-key: ' . $apiKey]
        ]);
        curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);
        fclose($fp);

        if ($httpCode < 200 || $httpCode >= 300 || !is_file($destPath) || filesize($destPath) < 1024) {
            @unlink($destPath);
            return [
                'ok'    => false,
                'done'  => true,
                'error' => 'Video download failed (HTTP ' . $httpCode . ($curlErr ? ": {$curlErr}" : '') . ')'
            ];
        }

        return [
            'ok'       => true,
            'done'     => true,
            'filePath' => $relPrefix . '/' . $fname,
            'mimeType' => 'video/mp4'
        ];
    }
}
