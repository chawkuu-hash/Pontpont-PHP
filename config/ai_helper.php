<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * AI Assistant & Facebook Messenger Integration Helper
 */

// Safe UTF-8 polyfills in case ext-mbstring is not enabled in PHP runtime
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($str, $encoding = 'UTF-8') {
        return strtolower((string)$str);
    }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($str, $encoding = 'UTF-8') {
        return preg_match_all('/./us', (string)$str);
    }
}
if (!function_exists('mb_strpos')) {
    function mb_strpos($haystack, $needle, $offset = 0, $encoding = 'UTF-8') {
        return strpos((string)$haystack, (string)$needle, (int)$offset);
    }
}
if (!function_exists('mb_substr')) {
    function mb_substr($str, $start, $length = null, $encoding = 'UTF-8') {
        preg_match_all('/./us', (string)$str, $m);
        $chars = $m[0] ?? [];
        $slice = ($length === null) ? array_slice($chars, (int)$start) : array_slice($chars, (int)$start, (int)$length);
        return implode('', $slice);
    }
}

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
 * Helper: Convert Myanmar numerals (၀-၉) to ASCII digits (0-9) for reliable code & price matching
 */
if (!function_exists('normalizeMyanmarDigits')) {
    function normalizeMyanmarDigits($str) {
        $mm = ['၀', '၁', '၂', '၃', '၄', '၅', '၆', '၇', '၈', '၉'];
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($mm, $en, (string)$str);
    }
}

/**
 * Helper: Check whether an image path/URL is empty or just the default shop placeholder logo
 */
if (!function_exists('isPlaceholderProductImage')) {
    function isPlaceholderProductImage($imgUrl) {
        $img = trim((string)$imgUrl);
        if ($img === '') {
            return true;
        }
        if (stripos($img, 'pontpont_logo') !== false || stripos($img, 'pontpont-logo') !== false) {
            return true;
        }
        return false;
    }
}

/**
 * Helper: Normalize a raw `products` DB row with exact ID codes, per-color codes/photos, hidePrice, and real photo status
 */
if (!function_exists('normalizeProductRowForAI')) {
    function normalizeProductRowForAI(array $p) {
        $colorsRaw = json_decode((string)($p['colorsJson'] ?? '[]'), true);
        if (!is_array($colorsRaw)) {
            $colorsRaw = [];
        }

        $mainImg = trim((string)($p['image'] ?? ''));
        $hasMainPhoto = !isPlaceholderProductImage($mainImg);

        $allCodes = [];
        $rawProductCode = trim((string)($p['productCode'] ?? ''));
        if ($rawProductCode !== '') {
            foreach (explode(',', $rawProductCode) as $part) {
                $cTrim = trim($part);
                if ($cTrim !== '' && !in_array($cTrim, $allCodes, true)) {
                    $allCodes[] = $cTrim;
                }
            }
        }
        $rawNewProductCode = trim((string)($p['newProductCode'] ?? ''));
        if ($rawNewProductCode !== '') {
            foreach (explode(',', $rawNewProductCode) as $part) {
                $cTrim = trim($part);
                if ($cTrim !== '' && !in_array($cTrim, $allCodes, true)) {
                    $allCodes[] = $cTrim;
                }
            }
        }

        $colorsDetail = [];
        $firstColorPhoto = '';
        $namedColorCount = 0;
        $oosColorCount = 0;

        foreach ($colorsRaw as $c) {
            if (!is_array($c)) continue;
            $cName = trim((string)($c['name'] ?? ''));
            $cCode = trim((string)($c['code'] ?? ''));
            $cNewCode = trim((string)($c['newCode'] ?? ''));
            $cOos  = !empty($c['outOfStock']);
            $cImgRaw = trim((string)($c['image'] ?? ''));
            $cRealImg = !isPlaceholderProductImage($cImgRaw) ? $cImgRaw : '';

            if ($cCode !== '' && !in_array($cCode, $allCodes, true)) {
                $allCodes[] = $cCode;
            }
            if ($cNewCode !== '' && !in_array($cNewCode, $allCodes, true)) {
                $allCodes[] = $cNewCode;
            }
            if ($cRealImg !== '' && $firstColorPhoto === '') {
                $firstColorPhoto = $cRealImg;
            }
            if ($cName !== '') {
                $namedColorCount++;
                if ($cOos) $oosColorCount++;
            }

            $colorsDetail[] = [
                'name'       => $cName !== '' ? $cName : 'Standard',
                'hex'        => trim((string)($c['hex'] ?? '')),
                'code'       => $cCode !== '' ? $cCode : null,
                'newCode'    => $cNewCode !== '' ? $cNewCode : null,
                'outOfStock' => $cOos,
                'image'      => $cRealImg !== '' ? $cRealImg : null,
                'hasPhoto'   => ($cRealImg !== ''),
            ];
        }

        $realImage = $hasMainPhoto ? $mainImg : $firstColorPhoto;
        $hasPhoto = ($realImage !== '');

        $isOutOfStock = isset($p['outOfStock']) ? ((int)$p['outOfStock'] === 1) : ((int)($p['stock'] ?? 1) <= 0);
        if ($namedColorCount > 0 && $oosColorCount === $namedColorCount) {
            $isOutOfStock = true;
        }

        $hidePrice = !empty($p['hidePrice']);
        $priceInt = (int)($p['price'] ?? 0);
        $origPriceInt = !empty($p['originalPrice']) ? (int)$p['originalPrice'] : null;
        $wsPriceInt = !empty($p['wholesalePrice']) ? (int)$p['wholesalePrice'] : null;

        if ($hidePrice || $priceInt <= 0) {
            $priceText = 'ဈေးနှုန်း ဖုန်းဖြင့် ဆက်သွယ်မေးမြန်းရန် (📞 09-963000502)';
        } else {
            $priceText = number_format($priceInt) . ' Ks';
        }

        $displayCode = $rawProductCode !== '' ? $rawProductCode : (!empty($allCodes) ? implode(', ', $allCodes) : null);
        $hoverVideo = trim((string)($p['hoverVideo'] ?? ''));

        return [
            'id'               => (string)($p['id'] ?? ''),
            'productCode'      => $displayCode,
            'newProductCode'   => $rawNewProductCode !== '' ? $rawNewProductCode : null,
            'code'             => $displayCode,
            'allCodes'         => $allCodes,
            'nameEn'           => trim((string)($p['nameEn'] ?? '')),
            'nameMm'           => trim((string)($p['nameMm'] ?? '')),
            'name'             => trim((string)(($p['nameMm'] ?? '') !== '' ? $p['nameMm'] : ($p['nameEn'] ?? ''))),
            'category'         => trim((string)($p['category'] ?? '')),
            'categoryMm'       => trim((string)($p['categoryMm'] ?? '')),
            'badge'            => !empty($p['badge']) ? trim((string)$p['badge']) : null,
            'price'            => $priceInt,
            'hidePrice'        => $hidePrice,
            'priceText'        => $priceText,
            'originalPrice'    => (!$hidePrice && $origPriceInt && $origPriceInt > $priceInt) ? $origPriceInt : null,
            'wholesalePrice'   => (!$hidePrice && $wsPriceInt && $wsPriceInt > 0) ? $wsPriceInt : null,
            'isPromotion'      => !empty($p['isPromotion']),
            'promotionEndDate' => !empty($p['promotionEndDate']) ? trim((string)$p['promotionEndDate']) : null,
            'stock'            => $isOutOfStock ? 0 : max(1, (int)($p['stock'] ?? 1)),
            'outOfStock'       => $isOutOfStock,
            'material'         => trim((string)($p['material'] ?? '')),
            'dimensions'       => trim((string)($p['dimensions'] ?? '')),
            'descriptionEn'    => trim((string)($p['descriptionEn'] ?? '')),
            'descriptionMm'    => trim((string)($p['descriptionMm'] ?? '')),
            'colors'           => $colorsDetail,
            'hasUploadedImage' => $hasPhoto,
            'image'            => $hasPhoto ? $realImage : '',
            'hoverVideo'       => $hoverVideo !== '' ? $hoverVideo : null,
            'sortOrder'        => (int)($p['sortOrder'] ?? 0),
        ];
    }
}

/**
 * Helper: Load all normalized products from MySQL `products` table
 */
if (!function_exists('loadAllNormalizedProductsForAI')) {
    function loadAllNormalizedProductsForAI($pdo) {
        if (!$pdo) return [];
        $rows = [];
        try {
            $stmt = $pdo->query("SELECT id, productCode, newProductCode, nameEn, nameMm, category, categoryMm, badge, price, originalPrice, wholesalePrice, hidePrice, isPromotion, promotionEndDate, colorsJson, stock, outOfStock, material, dimensions, descriptionEn, descriptionMm, image, hoverVideo, sortOrder FROM products ORDER BY sortOrder ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            try {
                $stmt = $pdo->query("SELECT * FROM products ORDER BY sortOrder ASC");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (\Throwable $e2) {
                return [];
            }
        }
        $normalized = [];
        foreach ($rows as $r) {
            $normalized[] = normalizeProductRowForAI($r);
        }
        return $normalized;
    }
}

/**
 * Helper: Deterministic multi-signal search over all live DB products (ID codes, color codes, names, brands, categories, prices, photos/videos)
 */
if (!function_exists('searchDatabaseProductsForChat')) {
    function searchDatabaseProductsForChat(array $allProducts, $message, array $history = []) {
        $normMsg = normalizeMyanmarDigits(trim((string)$message));
        $qLower = mb_strtolower($normMsg, 'UTF-8');

        $askedForVideo = (bool)preg_match('/(video|ဗီဒီယို|hover|မောက်|clip|mp4|webm)/iu', $qLower);
        $askedForPhoto = (bool)preg_match('/(ပုံ|ဓာတ်ပုံ|photo|pic|image|picture)/iu', $qLower);
        $askedForPromo = (bool)preg_match('/(promo|promotion|ပရိုမိုးရှင်း|လျှော့ဈေး|discount|sale)/iu', $qLower);

        // 1. Extract explicit ID code candidates (e.g. 700062, 700062-1, PP-001, pp-item-700062, pp-bag-01)
        $codeCandidates = [];
        if (preg_match_all('/\b(?:pp-(?:item|bag)-[a-z0-9\-]+|\d{4}-[a-z0-9&]{1,5}-[a-z0-9&]{1,6}-[a-z0-9]{2,12}(?:-\d{1,3})?|[a-z]{1,6}[-_]\d{2,8}(?:-\d{1,4})?|\d{4,10}(?:-\d{1,4})?)\b/iu', $normMsg, $cMatches)) {
            foreach ($cMatches[0] as $cand) {
                $candTrim = trim($cand);
                // Skip numbers immediately followed by currency/price markers (e.g. "45000 ကျပ်", "50000 တန်")
                $escapedCand = preg_quote($candTrim, '/');
                if (preg_match('/^\d+$/', $candTrim) && preg_match('/' . $escapedCand . '\s*(?:ကျပ်|ks|kyats?|mmk|တန်|ဝန်းကျင်|အောက်|အထက်)/iu', $normMsg)) {
                    continue;
                }
                // Skip phone numbers starting with 09
                if (preg_match('/^09\d{7,9}$/', $candTrim)) {
                    continue;
                }
                $codeCandidates[] = mb_strtolower($candTrim, 'UTF-8');
            }
        }
        $codeCandidates = array_values(array_unique($codeCandidates));

        // 2. Detect explicit price / budget filter
        $targetPrice = null;
        $priceOp = 'around'; // 'under', 'over', 'around'
        if (preg_match('/(\d+(?:\.\d+)?)\s*သောင်း(?:\s*(ခွဲ))?/u', $normMsg, $tm)) {
            $targetPrice = (int)round(((float)$tm[1]) * 10000) + (!empty($tm[2]) ? 5000 : 0);
        } elseif (preg_match('/(\d{4,7})\s*(?:ကျပ်|ks|kyats?|mmk|တန်)/iu', str_replace(',', '', $normMsg), $pm)) {
            $targetPrice = (int)$pm[1];
        }
        if ($targetPrice !== null) {
            if (preg_match('/(အောက်|မကျော်|အတွင်း|under|below|less)/iu', $qLower)) {
                $priceOp = 'under';
            } elseif (preg_match('/(အထက်|ကျော်|over|above|more)/iu', $qLower)) {
                $priceOp = 'over';
            }
        }

        // 3. Category intent
        $categoryFilter = null;
        if (preg_match('/(tote|တုတ်|ရုံးတက်|လက်ဆွဲအိတ်)/iu', $qLower)) {
            $categoryFilter = 'tote';
        } elseif (preg_match('/(sling|crossbody|ဘေးလွယ်)/iu', $qLower)) {
            $categoryFilter = 'crossbody';
        } elseif (preg_match('/(shoulder|ပုခုံးလွယ်|ချိုင်းလွယ်)/iu', $qLower)) {
            $categoryFilter = 'shoulder';
        } elseif (preg_match('/(backpack|ကျောပိုး)/iu', $qLower)) {
            $categoryFilter = 'backpack';
        } elseif (preg_match('/(wallet|clutch|purse|ပိုက်ဆံအိတ်|ပွဲတက်အိတ်)/iu', $qLower)) {
            $categoryFilter = 'clutch';
        }

        // 4. Clean conversational filler to isolate actual product name/brand/color tokens
        $cleaned = preg_replace('/[,?!။၊()\[\]"\'`]+/u', ' ', $qLower);
        $stopPhrases = [
            'မင်္ဂလာပါ', 'ကျေးဇူးပြု၍', 'တစ်ချက်လောက်', 'သိချင်ပါတယ်', 'သိချင်တယ်', 'ကြည့်ချင်ပါတယ်', 'ကြည့်ချင်တယ်',
            'မေးချင်ပါတယ်', 'မေးချင်တယ်', 'ပြပေးပါဦး', 'ပြပေးပါ', 'ပြောပြပေးပါ', 'ပြောပြပါ', 'ရှာပေးပါ',
            'ဈေးနှုန်းလေး', 'စျေးနှုန်းလေး', 'ဈေးနှုန်း', 'စျေးနှုန်း', 'ဈေးဘယ်လောက်လဲ', 'စျေးဘယ်လောက်လဲ',
            'ဘယ်လောက်လဲ', 'ဘယ်ဈေးလဲ', 'ဘယ်စျေးလဲ', 'ရှိသေးလား', 'ရှိပါသလား', 'ရှိလား', 'ရနိုင်လား', 'ရမလား',
            'ပုံမရှိသေးဘူးလား', 'ပုံရှိလား', 'ဓာတ်ပုံ', 'အတိအကျ', 'ဘာတွေရှိလဲ', 'ဝယ်ချင်တယ်', 'လိုချင်တယ်',
            'product', 'code', 'id', 'price', 'photo', 'picture', 'image', 'pic', 'show', 'please', 'how', 'much',
            'ကုဒ်နံပါတ်', 'ကုဒ်', 'နံပါတ်', 'ဈေး', 'စျေး', 'ပုံ', 'ပြပါ', 'ရှင့်', 'ရှင်', 'ဗျာ', 'နော်', 'လေး', 'တွေ', 'များ'
        ];
        foreach ($stopPhrases as $sp) {
            $cleaned = str_replace($sp, ' ', $cleaned);
        }
        $rawTokens = preg_split('/\s+/u', trim($cleaned)) ?: [];
        $keywords = [];
        $genericWords = ['အိတ်', 'bag', 'bags', 'handbag', 'handbags', 'ပစ္စည်း', 'ဒီဇိုင်း', 'design', 'designs', 'the', 'and', 'for', 'with', 'က', 'ကို', 'မှာ', 'နဲ့', 'နှင့်', '၏', 'ရဲ့', 'လဲ', 'လား'];
        foreach ($rawTokens as $tk) {
            $tk = trim($tk);
            if ($tk === '' || in_array($tk, $genericWords, true)) continue;
            if (mb_strlen($tk, 'UTF-8') < 2) continue;
            $keywords[] = $tk;
        }

        // Expand Burmese <-> English product synonyms
        $synonymMap = [
            'နာရီ' => ['watch'],
            'watch' => ['နာရီ'],
            'ထီး' => ['umbrella'],
            'စောင်' => ['blanket'],
            'ပိုက်ဆံအိတ်' => ['wallet', 'clutch', 'ခေါက်တို', 'ခေါက်ရှည်', 'ဇစ်ရှည်', 'ဇစ်တို'],
            'wallet' => ['ပိုက်ဆံအိတ်', 'ခေါက်တို', 'ခေါက်ရှည်', 'ဇစ်ရှည်', 'ဇစ်တို'],
            'ကျောပိုး' => ['backpack'],
            'ဘေးလွယ်' => ['crossbody', 'sling'],
            'ပုခုံး' => ['shoulder', 'ချိုင်းလွယ်'],
            'အနက်' => ['နက်', 'black'],
            'အဖြူ' => ['ဖြူ', 'white'],
            'အနီ' => ['နီ', 'red'],
            'အပြာ' => ['ပြာ', 'blue', 'navy'],
            'အစိမ်း' => ['စိမ်း', 'green'],
            'အဝါ' => ['ဝါ', 'yellow', 'gold'],
            'အညို' => ['ညို', 'brown'],
            'ပန်းရောင်' => ['ပန်း', 'pink'],
            'မီးခိုး' => ['ခဲ', 'grey', 'gray'],
        ];
        $expandedSynonyms = [];
        foreach ($keywords as $kw) {
            foreach ($synonymMap as $src => $targets) {
                if (mb_strpos($kw, $src, 0, 'UTF-8') !== false) {
                    foreach ($targets as $tg) {
                        $expandedSynonyms[] = $tg;
                    }
                }
            }
        }
        $expandedSynonyms = array_values(array_unique($expandedSynonyms));

        // 5. Follow-up context from last 2 history turns if current query has no specific code/keyword
        $historyCodes = [];
        $historyKeywords = [];
        if (empty($codeCandidates) && empty($keywords) && !empty($history)) {
            $recentTurns = array_slice($history, -2);
            foreach ($recentTurns as $ht) {
                $hTxt = normalizeMyanmarDigits((string)($ht['text'] ?? ''));
                if (preg_match_all('/\b(?:\d{5,8}(?:-\d{1,3})?|pp-(?:item|bag)-[a-z0-9\-]+)\b/iu', $hTxt, $hm)) {
                    foreach ($hm[0] as $hc) {
                        $historyCodes[] = mb_strtolower($hc, 'UTF-8');
                    }
                }
            }
            $historyCodes = array_values(array_unique($historyCodes));
        }

        $matchedCodesSet = [];
        $scored = [];

        foreach ($allProducts as $p) {
            $score = 0;
            $pIdLower = mb_strtolower($p['id'], 'UTF-8');
            $pNameMmLower = mb_strtolower($p['nameMm'], 'UTF-8');
            $pNameEnLower = mb_strtolower($p['nameEn'], 'UTF-8');
            $pCatLower = mb_strtolower($p['category'] . ' ' . $p['categoryMm'], 'UTF-8');
            $pBadgeLower = mb_strtolower((string)($p['badge'] ?? ''), 'UTF-8');
            $pDescLower = mb_strtolower($p['material'] . ' ' . $p['descriptionMm'] . ' ' . $p['descriptionEn'], 'UTF-8');

            $pCodesLower = array_map(static function ($c) {
                return mb_strtolower($c, 'UTF-8');
            }, $p['allCodes']);
            $colorNamesLower = implode(' ', array_map(static function ($c) {
                return mb_strtolower((string)($c['name'] ?? ''), 'UTF-8');
            }, $p['colors']));

            // A. Code matching (Highest Authority)
            foreach ($codeCandidates as $cand) {
                if ($pIdLower === $cand || in_array($cand, $pCodesLower, true)) {
                    $score += 2000;
                    $matchedCodesSet[$cand] = true;
                } else {
                    foreach ($pCodesLower as $pc) {
                        // Base code match, e.g. user asks "700062" and product has "700062-1"
                        if (strpos($pc, $cand . '-') === 0 || $pc === $cand) {
                            $score += 1600;
                            $matchedCodesSet[$cand] = true;
                            break;
                        } elseif (strlen($cand) >= 4 && strpos($pc, $cand) !== false) {
                            $score += 800;
                            $matchedCodesSet[$cand] = true;
                            break;
                        }
                    }
                    if ($pIdLower === 'pp-item-' . $cand) {
                        $score += 1800;
                        $matchedCodesSet[$cand] = true;
                    }
                }
            }

            // Follow-up history code boost
            foreach ($historyCodes as $hc) {
                if ($pIdLower === $hc || $pIdLower === 'pp-item-' . $hc || in_array($hc, $pCodesLower, true)) {
                    $score += 500;
                } else {
                    foreach ($pCodesLower as $pc) {
                        if (strpos($pc, $hc . '-') === 0) {
                            $score += 450;
                            break;
                        }
                    }
                }
            }

            // B. Multi-word phrase match on name
            if (count($keywords) >= 2) {
                $phrase = implode(' ', $keywords);
                if ($phrase !== '' && (mb_strpos($pNameMmLower, $phrase, 0, 'UTF-8') !== false || mb_strpos($pNameEnLower, $phrase, 0, 'UTF-8') !== false)) {
                    $score += 600;
                }
            }

            // C. Individual keyword matching
            $kwMatchedCount = 0;
            foreach ($keywords as $kw) {
                $hit = false;
                if ($pNameMmLower === $kw || $pNameEnLower === $kw) {
                    $score += 400;
                    $hit = true;
                } elseif (mb_strpos($pNameMmLower, $kw, 0, 'UTF-8') !== false || mb_strpos($pNameEnLower, $kw, 0, 'UTF-8') !== false) {
                    $score += 180;
                    $hit = true;
                } elseif ($pBadgeLower !== '' && mb_strpos($pBadgeLower, $kw, 0, 'UTF-8') !== false) {
                    $score += 160;
                    $hit = true;
                } elseif ($colorNamesLower !== '' && mb_strpos($colorNamesLower, $kw, 0, 'UTF-8') !== false) {
                    $score += 90;
                    $hit = true;
                } elseif (mb_strpos($pCatLower, $kw, 0, 'UTF-8') !== false) {
                    $score += 70;
                    $hit = true;
                } elseif ($pDescLower !== '' && mb_strpos($pDescLower, $kw, 0, 'UTF-8') !== false) {
                    $score += 45;
                    $hit = true;
                }
                if ($hit) {
                    $kwMatchedCount++;
                }
            }
            if ($kwMatchedCount >= 2) {
                $score += ($kwMatchedCount * 90);
            }

            // Synonym matches
            foreach ($expandedSynonyms as $syn) {
                if (mb_strpos($pNameMmLower, $syn, 0, 'UTF-8') !== false || mb_strpos($pNameEnLower, $syn, 0, 'UTF-8') !== false) {
                    $score += 110;
                } elseif ($colorNamesLower !== '' && mb_strpos($colorNamesLower, $syn, 0, 'UTF-8') !== false) {
                    $score += 45;
                }
            }

            // D. Category filter
            if ($categoryFilter !== null) {
                if (mb_strpos($pCatLower, $categoryFilter, 0, 'UTF-8') !== false) {
                    $score += 80;
                }
            }

            // E. Promotion & Video filters
            if ($askedForPromo && !empty($p['isPromotion'])) {
                $score += 150;
            }
            if ($askedForVideo) {
                if (!empty($p['hoverVideo'])) {
                    $score += 250;
                } else {
                    $score -= 100;
                }
            }

            // F. Price range filter
            if ($targetPrice !== null && empty($p['hidePrice']) && $p['price'] > 0) {
                if ($priceOp === 'under' && $p['price'] <= $targetPrice) {
                    $score += 120;
                } elseif ($priceOp === 'over' && $p['price'] >= $targetPrice) {
                    $score += 120;
                } elseif ($priceOp === 'around') {
                    $diff = abs($p['price'] - $targetPrice);
                    if ($diff === 0) $score += 260;
                    elseif ($diff <= 5000) $score += 140;
                    elseif ($diff <= 10000) $score += 70;
                }
            }

            if ($score > 0) {
                $scored[] = ['score' => $score, 'product' => $p];
            }
        }

        usort($scored, static function ($a, $b) {
            if ($b['score'] !== $a['score']) {
                return $b['score'] <=> $a['score'];
            }
            // Tie-breaker: items with real uploaded photos first, then sortOrder
            $aPhoto = !empty($a['product']['hasUploadedImage']) ? 1 : 0;
            $bPhoto = !empty($b['product']['hasUploadedImage']) ? 1 : 0;
            if ($bPhoto !== $aPhoto) {
                return $bPhoto <=> $aPhoto;
            }
            return ($a['product']['sortOrder'] ?? 0) <=> ($b['product']['sortOrder'] ?? 0);
        });

        $unmatchedCodes = [];
        foreach ($codeCandidates as $cand) {
            if (empty($matchedCodesSet[$cand])) {
                $unmatchedCodes[] = $cand;
            }
        }

        $hasSpecificTarget = !empty($codeCandidates) || !empty($keywords) || !empty($historyCodes) || $targetPrice !== null || $askedForPromo;
        $exactMatches = array_map(static function ($entry) {
            return $entry['product'];
        }, array_slice($scored, 0, 35));

        // Determine interactive product cards (top 6)
        $cardProducts = [];
        $isGeneralBrowse = !$hasSpecificTarget && ($askedForPhoto || $askedForVideo || $categoryFilter !== null || (bool)preg_match('/(အိတ်|bag|ပစ္စည်း|ဒီဇိုင်း|design|ရောင်းအား|best|အသစ်)/iu', $qLower));

        if (!empty($exactMatches) && empty($unmatchedCodes)) {
            $cardProducts = array_slice($exactMatches, 0, 6);
        } elseif (!empty($exactMatches) && count($codeCandidates) > count($unmatchedCodes)) {
            $cardProducts = array_slice($exactMatches, 0, 6);
        } elseif ($isGeneralBrowse) {
            $pool = $allProducts;
            if ($askedForVideo) {
                $pool = array_values(array_filter($pool, static function ($p) { return !empty($p['hoverVideo']); }));
            } else {
                // For generic "show me bag photos", prefer products that actually have uploaded photos
                $withPhotos = array_values(array_filter($pool, static function ($p) { return !empty($p['hasUploadedImage']); }));
                if (!empty($withPhotos)) {
                    $pool = $withPhotos;
                }
            }
            $cardProducts = array_slice($pool, 0, 6);
        }

        return [
            'exactMatches'      => $exactMatches,
            'cardProducts'      => $cardProducts,
            'unmatchedCodes'    => $unmatchedCodes,
            'hasSpecificTarget' => $hasSpecificTarget,
            'askedForPhoto'     => $askedForPhoto,
            'askedForVideo'     => $askedForVideo,
        ];
    }
}

/**
 * Helper: Format a single normalized product in verbose authoritative detail for AI grounding
 */
if (!function_exists('formatAuthoritativeProductDetailForAI')) {
    function formatAuthoritativeProductDetailForAI(array $p) {
        $nameDisplay = $p['nameMm'] !== '' && $p['nameEn'] !== '' && $p['nameMm'] !== $p['nameEn']
            ? "{$p['nameMm']} ({$p['nameEn']})"
            : ($p['nameMm'] ?: $p['nameEn']);
        $codeDisplay = !empty($p['productCode']) ? $p['productCode'] : 'Code မသတ်မှတ်ထားသေးပါ';
        $stockDisplay = $p['outOfStock'] ? 'OUT OF STOCK (ပစ္စည်းပြတ်နေပါသည်)' : 'In Stock (ဝယ်ယူရရှိနိုင်ပါသည်)';

        $priceLine = $p['priceText'];
        if (!$p['hidePrice'] && $p['price'] > 0) {
            if (!empty($p['originalPrice'])) {
                $priceLine .= ' (မူရင်းဈေး: ' . number_format((int)$p['originalPrice']) . ' Ks)';
            }
            if (!empty($p['wholesalePrice'])) {
                $priceLine .= ' | လက်ကားဈေး (5+ လုံး): ' . number_format((int)$p['wholesalePrice']) . ' Ks';
            }
        }

        $colorLines = [];
        foreach ($p['colors'] as $c) {
            $cPart = $c['name'];
            if (!empty($c['code'])) {
                $cPart .= " [Code: {$c['code']}]";
            }
            $cPart .= !empty($c['outOfStock']) ? ' (ပစ္စည်းပြတ်)' : ' (In Stock)';
            if (!empty($c['hasPhoto']) && !empty($c['image'])) {
                $cPart .= " [Photo: {$c['image']}]";
            } else {
                $cPart .= " [Photo: ပုံမရှိသေးပါ]";
            }
            $colorLines[] = $cPart;
        }
        $colorsSummary = !empty($colorLines) ? implode(' ; ', $colorLines) : 'Standard';

        $photoLine = $p['hasUploadedImage']
            ? "HAS_PHOTO -> Exact Image URL: {$p['image']}"
            : "NO_PHOTO_YET -> လက်ရှိ ဤပစ္စည်းအတွက် ဓာတ်ပုံ မရှိသေးပါ (ပုံမတင်ရသေးပါ) — DO NOT output any ![...](...) image tag for this item!";

        $lines = [
            "• Product: {$nameDisplay}",
            "  - Database System ID: {$p['id']}",
            "  - Exact ID Code(s): {$codeDisplay}",
            "  - Exact Price: {$priceLine}",
            "  - Category: {$p['category']} ({$p['categoryMm']})" . (!empty($p['badge']) ? " | Brand/Badge: {$p['badge']}" : ""),
            "  - Availability: {$stockDisplay}",
            "  - Colors & Color Codes: {$colorsSummary}",
            "  - Photo Status: {$photoLine}",
        ];
        if (!empty($p['hoverVideo'])) {
            $lines[] = "  - Hover Video URL: {$p['hoverVideo']}";
        }
        if ($p['material'] !== '' || $p['dimensions'] !== '') {
            $lines[] = "  - Specs: " . trim(($p['material'] !== '' ? "Material: {$p['material']} " : '') . ($p['dimensions'] !== '' ? "Size: {$p['dimensions']}" : ''));
        }
        return implode("\n", $lines);
    }
}

/**
 * Helper: Remove placeholder logo or non-existent hallucinated image URLs from AI Markdown reply
 */
if (!function_exists('sanitizeAiReplyAgainstDatabase')) {
    function sanitizeAiReplyAgainstDatabase($replyText, array $allProducts) {
        $text = (string)$replyText;
        if ($text === '' || strpos($text, '![') === false) {
            return $text;
        }

        $validMediaUrls = [];
        foreach ($allProducts as $p) {
            if (!empty($p['hasUploadedImage']) && !empty($p['image'])) {
                $validMediaUrls[ltrim($p['image'], '/')] = true;
            }
            if (!empty($p['hoverVideo'])) {
                $validMediaUrls[ltrim($p['hoverVideo'], '/')] = true;
            }
            foreach ($p['colors'] ?? [] as $c) {
                if (!empty($c['hasPhoto']) && !empty($c['image'])) {
                    $validMediaUrls[ltrim($c['image'], '/')] = true;
                }
            }
        }

        $sanitized = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/u', static function ($m) use ($validMediaUrls) {
            $alt = trim($m[1]);
            $rawUrl = trim($m[2]);
            if (isPlaceholderProductImage($rawUrl)) {
                return '*(📷 လက်ရှိ ဓာတ်ပုံ မရှိသေးပါ)*';
            }
            // Normalize local domain prefix if AI prepended https://pontpontbagshop.com/
            $relUrl = preg_replace('#^https?://[^/]+/#i', '', $rawUrl);
            $relUrl = ltrim(preg_replace('/\?.*$/', '', $relUrl), '/');

            if (isset($validMediaUrls[$relUrl]) || isset($validMediaUrls[ltrim($rawUrl, '/')])) {
                return $m[0];
            }
            // External image stored verbatim in DB (e.g. unsplash seed products)
            foreach ($validMediaUrls as $validKey => $_) {
                if (stripos($rawUrl, $validKey) !== false) {
                    return $m[0];
                }
            }
            // Hallucinated URL not in database -> strip fake image tag
            return $alt !== '' ? "*({$alt} — 📷 လက်ရှိ ဓာတ်ပုံ မရှိသေးပါ)*" : '*(📷 လက်ရှိ ဓာတ်ပုံ မရှိသေးပါ)*';
        }, $text);

        return $sanitized;
    }
}

/**
 * Build compact live MySQL shop context (products, coupons, payment methods) for AI Chatbot
 */
if (!function_exists('buildLiveShopContextForAI')) {
    function buildLiveShopContextForAI($pdo, $allProducts = null, $maxCatalogItems = 1600) {
        $lines = ["[LIVE SHOP DATABASE - STRICT SOURCE OF TRUTH FOR ALL CODES, PRICES, PHOTOS & STOCK]"];

        // 1. Live Products
        try {
            $products = is_array($allProducts) ? $allProducts : loadAllNormalizedProductsForAI($pdo);
            $totalCount = count($products);
            $withPhotoCount = count(array_filter($products, static function ($p) { return !empty($p['hasUploadedImage']); }));
            if ($totalCount > 0) {
                $slice = array_slice($products, 0, max(1, (int)$maxCatalogItems));
                $lines[] = "\nCatalog Summary: Total {$totalCount} products in database ({$withPhotoCount} with uploaded photos, " . ($totalCount - $withPhotoCount) . " without photo yet).";
                $lines[] = "Products (" . count($slice) . " of {$totalCount} items):";
                foreach ($slice as $p) {
                    $colorParts = [];
                    foreach ($p['colors'] as $c) {
                        $cStr = $c['name'];
                        if (!empty($c['code'])) {
                            $cStr .= "[Code:{$c['code']}]";
                        }
                        if (!empty($c['outOfStock'])) {
                            $cStr .= '(OOS)';
                        }
                        if (!empty($c['hasPhoto']) && !empty($c['image']) && $c['image'] !== $p['image']) {
                            $cStr .= "[Img:{$c['image']}]";
                        }
                        $colorParts[] = $cStr;
                    }
                    $colorsStr = !empty($colorParts) ? implode(', ', $colorParts) : 'Standard';
                    $stockStr = $p['outOfStock'] ? 'OUT_OF_STOCK' : 'InStock';
                    $codeStr = !empty($p['productCode']) ? $p['productCode'] : 'NONE';
                    $nameStr = ($p['nameMm'] !== '' && $p['nameEn'] !== '' && $p['nameMm'] !== $p['nameEn'])
                        ? "{$p['nameMm']} ({$p['nameEn']})"
                        : ($p['nameMm'] ?: $p['nameEn']);
                    $wsStr = !empty($p['wholesalePrice']) ? " | WS:" . number_format((int)$p['wholesalePrice']) . " Ks" : "";
                    $photoStr = $p['hasUploadedImage'] ? "Photo:{$p['image']}" : "Photo:NO_PHOTO_YET(ပုံမရှိသေးပါ)";
                    $videoStr = !empty($p['hoverVideo']) ? " | Video:{$p['hoverVideo']}" : "";
                    $lines[] = "- ID:{$p['id']} | Code:{$codeStr} | {$nameStr} | Cat:{$p['category']} | Price:{$p['priceText']}{$wsStr} | {$stockStr} | Colors:{$colorsStr} | {$photoStr}{$videoStr}";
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
 * Intelligent Myanmar Rule-Based Chatbot Engine (Exact Database Lookup Fallback)
 */
if (!function_exists('generateIntelligentBurmeseReply')) {
    function generateIntelligentBurmeseReply($message, $pdo = null, $precomputedSearch = null) {
        $q = mb_strtolower(normalizeMyanmarDigits(trim($message)), 'UTF-8');

        // Run exact database search first so product/code/price questions ALWAYS get exact DB answers
        if ($pdo) {
            $search = is_array($precomputedSearch)
                ? $precomputedSearch
                : searchDatabaseProductsForChat(loadAllNormalizedProductsForAI($pdo), $message, []);

            if (!empty($search['unmatchedCodes']) && empty($search['exactMatches'])) {
                $missingList = implode(', ', $search['unmatchedCodes']);
                return "လူကြီးမင်း မေးမြန်းထားသော Code (**{$missingList}**) ကို လက်ရှိ ဆိုင်၏ Database စာရင်းထဲတွင် ရှာမတွေ့ပါရှင့် 🙏\nCode နံပါတ် သို့မဟုတ် အိတ်အမည်ကို ပြန်လည်စစ်ဆေး၍ မေးမြန်းနိုင်ပါသည် (သို့မဟုတ် ဖုန်း 📞 09-963000502 သို့ ဆက်သွယ်စုံစမ်းနိုင်ပါသည်ရှင်)။";
            }

            if (!empty($search['exactMatches'])) {
                $topItems = array_slice($search['exactMatches'], 0, 5);
                $lines = ["👜 **Database စာရင်းအရ ကိုက်ညီသော ပစ္စည်းအချက်အလက် အတိအကျမှာ အောက်ပါအတိုင်း ဖြစ်ပါသည်ရှင့်:**\n"];
                if (!empty($search['unmatchedCodes'])) {
                    $lines[] = "*(မှတ်ချက် - Code `" . implode(', ', $search['unmatchedCodes']) . "` ကိုမူ Database ထဲတွင် ရှာမတွေ့ပါ)*\n";
                }
                foreach ($topItems as $p) {
                    $title = ($p['nameMm'] ?: $p['nameEn']);
                    $codeTxt = !empty($p['productCode']) ? $p['productCode'] : 'သတ်မှတ်ထားခြင်း မရှိသေးပါ';
                    $stockTxt = $p['outOfStock'] ? '❌ ပစ္စည်းပြတ်နေပါသည် (Out of Stock)' : '✅ ဝယ်ယူရရှိနိုင်ပါသည် (In Stock)';
                    $colorParts = [];
                    foreach ($p['colors'] as $c) {
                        $cp = $c['name'];
                        if (!empty($c['code'])) $cp .= " (Code: `{$c['code']}`)";
                        if (!empty($c['outOfStock'])) $cp .= " [ပစ္စည်းပြတ်]";
                        $colorParts[] = $cp;
                    }
                    $itemBlock = "• **{$title}**\n"
                        . "  - 🆔 **ID Code:** `{$codeTxt}`\n"
                        . "  - 💰 **ဈေးနှုန်း:** **{$p['priceText']}**"
                        . (!empty($p['wholesalePrice']) ? " (လက်ကား: " . number_format((int)$p['wholesalePrice']) . " Ks)" : "") . "\n"
                        . (!empty($colorParts) ? "  - 🎨 **အရောင်နှင့် Code:** " . implode('၊ ', $colorParts) . "\n" : "")
                        . "  - 📦 **လက်ကျန်အခြေအနေ:** {$stockTxt}\n";

                    if (!empty($p['hoverVideo']) && !empty($search['askedForVideo'])) {
                        $itemBlock .= "![Video: {$title}]({$p['hoverVideo']})\n";
                    } elseif (!empty($p['hasUploadedImage']) && !empty($p['image'])) {
                        $itemBlock .= "![{$title}]({$p['image']})\n";
                    } else {
                        $itemBlock .= "  - 📷 **ဓာတ်ပုံ:** လက်ရှိ ဤပစ္စည်းအတွက် ဓာတ်ပုံ မရှိသေးပါရှင် (ပုံမတင်ရသေးပါ)\n";
                    }
                    $lines[] = $itemBlock;
                }
                return trim(implode("\n", $lines));
            }
        }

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

        // 6. Products, Videos & Handbags (General Showcase)
        if (preg_match('/(video|ဗီဒီယို|hover|မောက်|clip|mp4)/iu', $q)) {
            $allProds = $pdo ? loadAllNormalizedProductsForAI($pdo) : [];
            $vProds = array_values(array_filter($allProds, static function ($vp) { return !empty($vp['hoverVideo']); }));
            if (empty($vProds)) {
                return "🎬 လက်ရှိတွင် ဗီဒီယို တင်ထားသော အိတ်ဒီဇိုင်း မရှိသေးပါရှင့်။";
            }
            $text = "🎬 ပုံ့ပုံ့ အိတ်ဆိုင်ရှိ Mouse-Hover ဗီဒီယို ပါဝင်သော အိတ်ဒီဇိုင်းများ ဖြစ်ပါသည်ရှင့်:\n";
            foreach (array_slice($vProds, 0, 4) as $vp) {
                $codePart = !empty($vp['productCode']) ? " [Code: `{$vp['productCode']}`]" : "";
                $text .= "\n• **{$vp['name']}**{$codePart} — **{$vp['priceText']}**\n![Video: {$vp['name']}]({$vp['hoverVideo']})\n";
            }
            return $text;
        }

        if (preg_match('/(အိတ်|ပုံ|photo|pic|image|ဒီဇိုင်း|design|bag|price|ဈေး|စျေး)/u', $q)) {
            $allProds = $pdo ? loadAllNormalizedProductsForAI($pdo) : [];
            $withPhotos = array_values(array_filter($allProds, static function ($p) { return !empty($p['hasUploadedImage']); }));
            $showcase = !empty($withPhotos) ? array_slice($withPhotos, 0, 3) : array_slice($allProds, 0, 3);
            $text = "👜 ပုံ့ပုံ့ အိတ်ဆိုင်ရှိ အိတ်ဒီဇိုင်းများ (Database စာရင်းအတိုင်း) ဖြစ်ပါသည်ရှင့်:\n";
            foreach ($showcase as $p) {
                $codePart = !empty($p['productCode']) ? " [Code: `{$p['productCode']}`]" : "";
                $photoLine = !empty($p['hasUploadedImage'])
                    ? "![{$p['name']}]({$p['image']})"
                    : "📷 ဓာတ်ပုံ: လက်ရှိ ပုံမရှိသေးပါ";
                $text .= "\n• **{$p['name']}**{$codePart} — **{$p['priceText']}**\n{$photoLine}\n";
            }
            $text .= "\nသိလိုသော အိတ်အမည် သို့မဟုတ် ID Code နံပါတ် ရိုက်ထည့်၍လည်း ဈေးနှုန်းနှင့် လက်ကျန်အတိအကျ မေးမြန်းနိုင်ပါသည်ရှင်။";
            return $text;
        }

        // 7. General Services & Greetings
        if (preg_match('/(ဝန်ဆောင်မှု|service|မင်္ဂလာ|hello|hi|မေး|စုံစမ်း)/u', $q)) {
            return "မင်္ဂလာပါရှင့် 🙏 \"ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး\" (မန္တလေး) မှ ကြိုဆိုပါတယ်ရှင့်။\n\nအိတ်အမည် သို့မဟုတ် **ID Code** နံပါတ်ဖြင့် မေးမြန်းပါက Database ထဲရှိ အတိအကျ ဈေးနှုန်း၊ အရောင် Code များနှင့် ဓာတ်ပုံရှိ/မရှိ တိုက်ရိုက် ဖြေကြားပေးပါသည်ရှင်။ (ဖုန်း - 09-963000502)";
        }

        // Default Fallback
        return "မင်္ဂလာပါရှင့် 🙏 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်ရှင့်။\nသိလိုသော အိတ်အမည် သို့မဟုတ် ID Code နံပါတ်၊ ဆိုင်လိပ်စာ၊ ဖုန်းနံပါတ်နှင့် ငွေပေးချေမှုများကို အသေးစိတ် မေးမြန်းနိုင်ပါသည်ရှင်။ (ဖုန်း - 09-963000502)";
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

        // Sanitize chat history (last 8 turns) first so product search can also resolve follow-up context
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

        // 2. Load all normalized live DB products & run deterministic search for exact codes, names, prices & photo status
        $allNormalizedProducts = loadAllNormalizedProductsForAI($pdo);
        $dbSearch = searchDatabaseProductsForChat($allNormalizedProducts, $message, $cleanHistory);
        $matchingProducts = $dbSearch['cardProducts'];

        // Build full catalog for Gemini (1M context) or compact top-200 slice for smaller-TPM providers
        $catalogLimit = ($provider === 'gemini') ? 2000 : 180;
        $liveShopContext = buildLiveShopContextForAI($pdo, $allNormalizedProducts, $catalogLimit);

        // Build Authoritative Exact Match Block pinned directly for this turn
        $authoritativeBlockLines = ["\n\n[AUTHORITATIVE DATABASE RECORDS FOR CURRENT USER QUESTION]"];
        if (!empty($dbSearch['unmatchedCodes'])) {
            $authoritativeBlockLines[] = "⚠️ CODE NOT FOUND IN DATABASE: Customer asked about code(s) [" . implode(', ', $dbSearch['unmatchedCodes']) . "], which DO NOT EXIST in the `products` database table. You MUST clearly state that this code is not found in the database, and NEVER invent or substitute another item's price/code as if it were that code.";
        }
        if (!empty($dbSearch['exactMatches'])) {
            $topExact = array_slice($dbSearch['exactMatches'], 0, 25);
            $authoritativeBlockLines[] = "Exact matching items found in MySQL `products` table (" . count($dbSearch['exactMatches']) . " total matches; showing top " . count($topExact) . "):";
            foreach ($topExact as $mp) {
                $authoritativeBlockLines[] = formatAuthoritativeProductDetailForAI($mp);
            }
        } elseif ($dbSearch['hasSpecificTarget'] && empty($dbSearch['unmatchedCodes'])) {
            $authoritativeBlockLines[] = "Note: No exact keyword match scored in pre-search; check the [LIVE SHOP DATABASE] catalog carefully. If the requested item/code does not exist in the catalog, state honestly that it is not found in the current database.";
        }
        $authoritativeBlock = implode("\n", $authoritativeBlockLines);

        $strictAccuracyRules = "\n\nMANDATORY DATABASE ACCURACY & PHOTO RULES (STRICTLY ENFORCED — ZERO HALLUCINATION):\n"
            . "1. EXACT CODES & PRICES ONLY: You MUST report Product ID Codes (`Code`), per-color codes, and prices (`Ks`) 100% EXACTLY as written in `[AUTHORITATIVE DATABASE RECORDS]` and `[LIVE SHOP DATABASE]`. NEVER guess, round, estimate, or invent any code, color, or price. Always include the item's exact ID Code(s) and exact price when answering about a product.\n"
            . "2. HIDDEN PRICES: If a product's price says `ဈေးနှုန်း ဖုန်းဖြင့် ဆက်သွယ်မေးမြန်းရန်`, tell the customer politely to inquire by phone (09-963000502) and NEVER guess a numeric price.\n"
            . "3. WHEN NO PHOTO EXISTS (`NO_PHOTO_YET` / `ပုံမရှိသေးပါ`): Many products in the database do NOT have an uploaded photo yet. Whenever a product's Photo Status is `NO_PHOTO_YET` (or `ပုံမရှိသေးပါ`), you MUST explicitly and clearly inform the customer that **လက်ရှိ ဤပစ္စည်းအတွက် ဓာတ်ပုံ မရှိသေးပါရှင် (ပုံမတင်ရသေးပါ)** — while still providing its exact ID Code, available colors, stock status, and exact database price! NEVER display `pontpont_logo.jpg` or invent any image URL!\n"
            . "4. REAL PHOTOS & VIDEOS: ONLY when a product has `HAS_PHOTO` with a real image path/URL in the database, display it with Markdown `![Bag Name](exact_image_url)` using the exact URL from the database. When asked for videos and a product has a `Hover Video URL`, display `![Video: Bag Name](exact_hover_video_url)`.\n"
            . "5. NOT IN DATABASE: If the customer asks for a code or item that does not exist in the database, clearly say it is not found in the current database (`Database စာရင်းထဲတွင် မရှိသေးပါ / ရှာမတွေ့ပါ`).";

        $fullSystemPrompt = ($systemPrompt !== '' ? $systemPrompt . "\n\n" : '')
            . $strictAccuracyRules . "\n\n"
            . $liveShopContext
            . $authoritativeBlock;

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
                    'temperature' => 0.1,
                    'maxOutputTokens' => 4096
                ]
            ];

            foreach ($modelsToTry as $tryModel) {
                if (empty($tryModel)) continue;
                $geminiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$tryModel}:generateContent?key=" . urlencode($apiKey);
                $res = makeHttpRequest($geminiUrl, 'POST', [
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey
                ], $payload, 18);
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
                        $reply = sanitizeAiReplyAgainstDatabase($reply, $allNormalizedProducts);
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
                    'temperature' => 0.1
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
                    $reply = sanitizeAiReplyAgainstDatabase($reply, $allNormalizedProducts);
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
                'temperature' => 0.1,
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
                    $reply = sanitizeAiReplyAgainstDatabase($reply, $allNormalizedProducts);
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
                'temperature' => 0.1,
                'max_tokens' => 2048
            ];
            $res = makeHttpRequest($endpoint, 'POST', $headers, $payload, 25);
            if ($res['status'] >= 200 && $res['status'] < 300 && $res['body']) {
                $data = json_decode($res['body'], true);
                $reply = $data['choices'][0]['message']['content'] ?? null;
                if ($reply) {
                    $reply = sanitizeAiReplyAgainstDatabase($reply, $allNormalizedProducts);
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

        // Intelligent Myanmar Rule-based Knowledge Engine fallback (uses exact database search results)
        $reply = generateIntelligentBurmeseReply($message, $pdo, $dbSearch);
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
            $codeTag = !empty($p['productCode']) ? " [{$p['productCode']}]" : '';
            // Title max 80 chars
            $title = mb_substr($name . $codeTag, 0, 75);

            // Price & details subtitle max 80 chars
            $hidePrice = !empty($p['hidePrice']) || ((int)($p['price'] ?? 0) <= 0);
            $priceStr = $hidePrice ? 'ဈေးနှုန်း ဖုန်းဆက်မေးရန်' : (number_format((int)$p['price']) . ' Ks');
            $rawImg = trim((string)($p['image'] ?? ''));
            $hasRealImg = !isPlaceholderProductImage($rawImg);
            $noPhotoNote = !$hasRealImg ? ' | ပုံမရှိသေးပါ' : '';
            $wsStr = (!$hidePrice && !empty($p['wholesalePrice'])) ? " | လက်ကား: " . number_format((int)$p['wholesalePrice']) . " Ks" : "";
            $subtitle = mb_substr("ဈေးနှုန်း: {$priceStr}{$wsStr}{$noPhotoNote}", 0, 75);

            // Format full image URL (Meta Generic Template requires a valid image_url)
            if ($hasRealImg) {
                $img = preg_match('#^https?://#i', $rawImg) ? $rawImg : ($shopBaseUrl . '/' . ltrim($rawImg, '/'));
            } else {
                $img = $shopBaseUrl . '/assets/images/pontpont_logo.jpg';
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
            $hidePrice = !empty($p['hidePrice']) || ((int)($p['price'] ?? 0) <= 0);
            $priceStr = $hidePrice ? 'ဖုန်းဖြင့် ဆက်သွယ်မေးမြန်းရန် (09-963000502)' : (number_format((int)($p['price'] ?? 0)) . ' Ks');
            $catStr = !empty($p['categoryMm']) ? " ({$p['categoryMm']})" : '';
            $codeStr = !empty($p['productCode']) ? "\n🆔 ID Code: <code>" . htmlspecialchars((string)$p['productCode'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</code>" : '';
            $wsStr = (!$hidePrice && !empty($p['wholesalePrice'])) ? "\n📦 လက်ကားဈေး: " . number_format((int)$p['wholesalePrice']) . ' Ks' : '';

            $rawImg = trim((string)($p['image'] ?? ''));
            $hasRealPhoto = !isPlaceholderProductImage($rawImg);
            $photoStatusLine = !$hasRealPhoto ? "\n📷 ဓာတ်ပုံ: လက်ရှိ ပုံမရှိသေးပါ" : '';

            $caption = "👜 <b>" . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</b>"
                . htmlspecialchars($catStr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . $codeStr
                . "\n💰 ဈေးနှုန်း: <b>{$priceStr}</b>{$wsStr}{$photoStatusLine}";

            $img = '';
            if ($hasRealPhoto) {
                $img = preg_match('#^https?://#i', $rawImg) ? $rawImg : ($shopBaseUrl . '/' . ltrim($rawImg, '/'));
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
