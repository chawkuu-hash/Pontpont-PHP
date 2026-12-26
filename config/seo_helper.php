<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * SEO Helper: Meta Tags, Open Graph, Twitter Cards, Canonical URLs & JSON-LD Schema
 */

if (defined('PONTPONT_SEO_HELPER_LOADED')) {
    return;
}
define('PONTPONT_SEO_HELPER_LOADED', true);

/**
 * Load shop settings safely from PDO as an associative array.
 */
function loadShopSeoSettings($pdo = null) {
    $settings = [];
    if (!$pdo) {
        return $settings;
    }
    try {
        $stmt = $pdo->query("SELECT `key`, `value` FROM settings");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['key']] = (string)$row['value'];
        }
    } catch (\Throwable $e) {
        // Ignore if settings table is not ready yet
    }
    return $settings;
}

/**
 * Resolve canonical base URL without trailing slash.
 */
function resolveSeoBaseUrl($pdo = null) {
    if (function_exists('getShopBaseUrl')) {
        $url = rtrim((string)getShopBaseUrl($pdo), '/');
        if ($url !== '') {
            return $url;
        }
    }
    if (!empty($_SERVER['HTTP_HOST'])) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                   || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
                   || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        return ($isHttps ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
    }
    return 'https://pontpontbagshop.com';
}

/**
 * Convert a relative asset path or URL into an absolute URL for OG / Schema tags.
 */
function toAbsoluteSeoUrl($pathOrUrl, $baseUrl) {
    $val = trim((string)$pathOrUrl);
    if ($val === '') {
        return rtrim($baseUrl, '/') . '/assets/images/pontpont_logo.jpg';
    }
    if (preg_match('#^https?://#i', $val)) {
        return $val;
    }
    return rtrim($baseUrl, '/') . '/' . ltrim($val, '/');
}

/**
 * Safely encode JSON-LD payload for <script type="application/ld+json">.
 */
function encodeJsonLd($data) {
    return json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
}

/**
 * Truncate text cleanly without breaking UTF-8 Myanmar characters.
 */
function seoTruncateText($text, $maxLen = 160) {
    $clean = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$text)));
    if ($clean === '') {
        return '';
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($clean, 'UTF-8') <= $maxLen) {
            return $clean;
        }
        return rtrim(mb_substr($clean, 0, $maxLen - 1, 'UTF-8')) . '…';
    }
    if (strlen($clean) <= $maxLen) {
        return $clean;
    }
    return rtrim(substr($clean, 0, $maxLen - 3)) . '...';
}

/**
 * Build complete SEO context (meta tags + JSON-LD schemas) for storefront pages.
 */
function buildStorefrontSeoContext($pdo = null, $options = []) {
    $settings = loadShopSeoSettings($pdo);
    $baseUrl = resolveSeoBaseUrl($pdo);

    $shopName = trim($settings['shop_name'] ?? '') ?: 'Pont Pont Handbag Shop';
    $shopNameMm = trim($settings['shop_name_mm'] ?? '') ?: 'ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး (မန္တလေး)';
    $defaultTitle = trim($settings['seo_title'] ?? '') ?: (trim($settings['title_bar'] ?? '') ?: ($shopName . ' | ' . $shopNameMm));
    $defaultDesc = trim($settings['seo_description'] ?? '')
        ?: 'မန္တလေးမြို့၏ နာမည်ကျော် အမျိုးသမီးနှင့် အမျိုးသား လက်ကိုင်အိတ်၊ ဘေးလွယ်အိတ်၊ ကျောပိုးအိတ်၊ ပွဲတက်အိတ် လက်လီ/လက်ကား ရောင်းဝယ်ရေး။ မြန်မာနိုင်ငံအနှံ့ ကားဂိတ်မှ နေ့ချင်းပို့ဆောင်ပေးပါသည်။';
    $defaultKeywords = trim($settings['seo_keywords'] ?? '')
        ?: 'Pont Pont Handbag Shop, ပုံ့ပုံ့ အိတ်ဆိုင်, မန္တလေး အိတ်ဆိုင်, လက်ကိုင်အိတ်, ဘေးလွယ်အိတ်, ကျောပိုးအိတ်, ပွဲတက်အိတ်, လက်ကားအိတ်, handbag Mandalay, wholesale bags Myanmar, tote bag, crossbody bag, shoulder bag';

    $logoRel = trim($settings['shop_logo'] ?? '') ?: 'assets/images/pontpont_logo.jpg';
    $logoAbs = toAbsoluteSeoUrl($logoRel, $baseUrl);
    $defaultOgRel = file_exists(__DIR__ . '/../assets/images/og_share_banner.jpg') ? 'assets/images/og_share_banner.jpg' : $logoRel;
    $ogImage = toAbsoluteSeoUrl(trim($settings['seo_og_image'] ?? '') ?: $defaultOgRel, $baseUrl);

    $isPromoPage = !empty($options['isPromoPage']);
    $productId = trim((string)($options['productId'] ?? ''));
    $categoryId = trim((string)($options['categoryId'] ?? ''));
    $searchQ = trim((string)($options['searchQuery'] ?? ''));

    // Fetch catalog items for Product/ItemList JSON-LD & <noscript> SEO links
    $allProducts = [];
    $allCategories = [];
    $focusedProduct = null;
    $focusedCategory = null;

    if ($pdo) {
        try {
            $catStmt = $pdo->query("SELECT id, labelEn, labelMm FROM categories ORDER BY sortOrder ASC");
            $allCategories = $catStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {}

        try {
            $prodSql = "SELECT id, productCode, nameEn, nameMm, category, categoryMm, price, originalPrice, wholesalePrice, image, badge, rating, reviewsCount, stock, outOfStock, isPromotion, material, dimensions, descriptionEn, descriptionMm FROM products ORDER BY sortOrder ASC";
            $prodStmt = $pdo->query($prodSql);
            $allProducts = $prodStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {}

        if ($productId !== '') {
            foreach ($allProducts as $prod) {
                if ((string)$prod['id'] === $productId) {
                    $focusedProduct = $prod;
                    break;
                }
            }
        }
        if ($categoryId !== '' && strcasecmp($categoryId, 'All') !== 0) {
            foreach ($allCategories as $cat) {
                if (strcasecmp((string)$cat['id'], $categoryId) === 0) {
                    $focusedCategory = $cat;
                    break;
                }
            }
        }
    }

    // Determine page-specific metadata
    $title = $defaultTitle;
    $description = $defaultDesc;
    $canonical = $baseUrl . '/';
    $ogType = 'website';
    $robots = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

    if ($focusedProduct) {
        $prodTitlePart = trim($focusedProduct['nameEn']) . ' (' . trim($focusedProduct['nameMm']) . ')';
        $title = $prodTitlePart . ' | ' . $shopName;
        $priceText = number_format((int)$focusedProduct['price']) . ' Ks';
        $wsText = !empty($focusedProduct['wholesalePrice']) ? (' • လက်ကား ' . number_format((int)$focusedProduct['wholesalePrice']) . ' Ks') : '';
        $rawDesc = trim($focusedProduct['descriptionMm']) ?: trim($focusedProduct['descriptionEn']);
        $description = seoTruncateText($prodTitlePart . ' - ' . $priceText . $wsText . '. ' . $rawDesc, 160);
        $canonical = $baseUrl . '/?product=' . rawurlencode($focusedProduct['id']);
        $ogImage = toAbsoluteSeoUrl($focusedProduct['image'], $baseUrl);
        $ogType = 'product';
    } elseif ($isPromoPage) {
        $title = 'Promotions & Special Deals | ' . $shopName;
        $description = 'ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) ၏ အထူး Promotion လျှော့ဈေးအိတ်များ၊ Coupon ကုဒ်များနှင့် လက်ကားအထူးဈေးနှုန်းများ။';
        $canonical = $baseUrl . '/promotions.php';
    } elseif ($focusedCategory) {
        $catLabel = trim($focusedCategory['labelEn']) . (!empty($focusedCategory['labelMm']) ? ' (' . trim($focusedCategory['labelMm']) . ')' : '');
        $title = $catLabel . ' | ' . $shopName;
        $description = seoTruncateText($shopNameMm . ' မှ ' . $catLabel . ' ဒီဇိုင်းသစ်များကို လက်လီ/လက်ကား မှာယူနိုင်ပါသည်။ ' . $defaultDesc, 160);
        $canonical = $baseUrl . '/?category=' . rawurlencode($focusedCategory['id']);
    } elseif ($searchQ !== '') {
        $title = 'Search: ' . $searchQ . ' | ' . $shopName;
        $canonical = $baseUrl . '/';
        $robots = 'noindex, follow';
    }

    // Collect contact phones & social links for Schema.org
    $telephones = [];
    if (!empty($settings['contact_phones'])) {
        $decodedPhones = json_decode($settings['contact_phones'], true);
        if (is_array($decodedPhones)) {
            foreach ($decodedPhones as $ph) {
                if (!empty($ph['number'])) {
                    $telephones[] = trim((string)$ph['number']);
                }
            }
        }
    }
    if (empty($telephones)) {
        if (!empty($settings['phone_1'])) $telephones[] = trim($settings['phone_1']);
        if (!empty($settings['phone_2'])) $telephones[] = trim($settings['phone_2']);
    }
    if (empty($telephones)) {
        $telephones = ['09-963000502', '09-750072752', '09-404448881'];
    }

    $sameAs = [];
    if (!empty($settings['social_links'])) {
        $decodedSocials = json_decode($settings['social_links'], true);
        if (is_array($decodedSocials)) {
            foreach ($decodedSocials as $soc) {
                $u = trim((string)($soc['url'] ?? ''));
                if ($u !== '' && preg_match('#^https?://#i', $u)) {
                    $sameAs[] = $u;
                }
            }
        }
    }

    // Build Structured Data (@graph)
    $graph = [];

    $storeSchema = [
        '@type' => ['Store', 'LocalBusiness'],
        '@id' => $baseUrl . '/#organization',
        'name' => $shopName,
        'alternateName' => $shopNameMm,
        'url' => $baseUrl . '/',
        'logo' => [
            '@type' => 'ImageObject',
            'url' => $logoAbs,
        ],
        'image' => $ogImage,
        'description' => $defaultDesc,
        'telephone' => $telephones[0],
        'priceRange' => '10000 MMK - 100000 MMK',
        'currenciesAccepted' => 'MMK',
        'paymentAccepted' => 'Cash, KBZPay, WavePay, AYA Pay, Bank Transfer',
        'areaServed' => [
            ['@type' => 'City', 'name' => 'Mandalay'],
            ['@type' => 'Country', 'name' => 'Myanmar'],
        ],
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => '65th Street, Between 107th & 108th Streets',
            'addressLocality' => 'Mandalay',
            'addressRegion' => 'Mandalay Region',
            'addressCountry' => 'MM',
        ],
        'openingHoursSpecification' => [
            [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => '08:00',
                'closes' => '19:00',
            ],
        ],
    ];
    if (count($telephones) > 1) {
        $storeSchema['contactPoint'] = array_map(function ($tel) {
            return [
                '@type' => 'ContactPoint',
                'telephone' => $tel,
                'contactType' => 'customer service',
                'areaServed' => 'MM',
                'availableLanguage' => ['my', 'en'],
            ];
        }, $telephones);
    }
    if (!empty($sameAs)) {
        $storeSchema['sameAs'] = array_values(array_unique($sameAs));
    }
    $graph[] = $storeSchema;

    $graph[] = [
        '@type' => 'WebSite',
        '@id' => $baseUrl . '/#website',
        'url' => $baseUrl . '/',
        'name' => $shopName,
        'alternateName' => $shopNameMm,
        'inLanguage' => ['my', 'en'],
        'publisher' => ['@id' => $baseUrl . '/#organization'],
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => $baseUrl . '/?q={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ];

    if ($focusedProduct) {
        $isOutOfStock = isset($focusedProduct['outOfStock'])
            ? ((int)$focusedProduct['outOfStock'] === 1)
            : ((int)$focusedProduct['stock'] <= 0);
        $productSchema = [
            '@type' => 'Product',
            '@id' => $canonical . '#product',
            'name' => trim($focusedProduct['nameEn']) . ' (' . trim($focusedProduct['nameMm']) . ')',
            'image' => [toAbsoluteSeoUrl($focusedProduct['image'], $baseUrl)],
            'description' => trim($focusedProduct['descriptionEn']) ?: trim($focusedProduct['descriptionMm']),
            'sku' => !empty($focusedProduct['productCode']) ? (string)$focusedProduct['productCode'] : (string)$focusedProduct['id'],
            'category' => trim($focusedProduct['category']),
            'material' => trim($focusedProduct['material']),
            'brand' => [
                '@type' => 'Brand',
                'name' => $shopName,
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => $canonical,
                'priceCurrency' => 'MMK',
                'price' => (string)(int)$focusedProduct['price'],
                'availability' => $isOutOfStock ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@id' => $baseUrl . '/#organization'],
            ],
        ];
        if ((int)$focusedProduct['reviewsCount'] > 0 && (float)$focusedProduct['rating'] > 0) {
            $productSchema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (string)round((float)$focusedProduct['rating'], 2),
                'reviewCount' => (string)(int)$focusedProduct['reviewsCount'],
            ];
        }
        $graph[] = $productSchema;

        $graph[] = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => $baseUrl . '/',
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => trim($focusedProduct['category']),
                    'item' => $baseUrl . '/?category=' . rawurlencode($focusedProduct['category']),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => trim($focusedProduct['nameEn']),
                    'item' => $canonical,
                ],
            ],
        ];
    } else {
        // Filter list items appropriately for promotions or category view
        $catalogProducts = $allProducts;
        if ($isPromoPage) {
            $catalogProducts = array_values(array_filter($allProducts, function ($p) {
                return ((int)($p['isPromotion'] ?? 0) === 1)
                    || (!empty($p['originalPrice']) && (int)$p['originalPrice'] > (int)$p['price']);
            }));
        } elseif ($focusedCategory) {
            $catId = $focusedCategory['id'];
            $catalogProducts = array_values(array_filter($allProducts, function ($p) use ($catId) {
                return strcasecmp((string)$p['category'], (string)$catId) === 0;
            }));
        }

        if (!empty($catalogProducts)) {
            $listItems = [];
            foreach (array_slice($catalogProducts, 0, 24) as $idx => $prod) {
                $isOutOfStock = isset($prod['outOfStock'])
                    ? ((int)$prod['outOfStock'] === 1)
                    : ((int)$prod['stock'] <= 0);
                $prodUrl = $baseUrl . '/?product=' . rawurlencode($prod['id']);
                $listItems[] = [
                    '@type' => 'ListItem',
                    'position' => $idx + 1,
                    'url' => $prodUrl,
                    'item' => [
                        '@type' => 'Product',
                        'name' => trim($prod['nameEn']),
                        'image' => toAbsoluteSeoUrl($prod['image'], $baseUrl),
                        'url' => $prodUrl,
                        'offers' => [
                            '@type' => 'Offer',
                            'priceCurrency' => 'MMK',
                            'price' => (string)(int)$prod['price'],
                            'availability' => $isOutOfStock ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
                        ],
                    ],
                ];
            }
            $graph[] = [
                '@type' => 'ItemList',
                'name' => $isPromoPage ? 'Promotions & Special Deals' : ($focusedCategory ? $focusedCategory['labelEn'] : 'Handbag Catalog'),
                'numberOfItems' => count($catalogProducts),
                'itemListElement' => $listItems,
            ];
        }

        if ($isPromoPage || $focusedCategory) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Home',
                        'item' => $baseUrl . '/',
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => $isPromoPage ? 'Promotions' : $focusedCategory['labelEn'],
                        'item' => $canonical,
                    ],
                ],
            ];
        }
    }

    return [
        'title' => $title,
        'description' => $description,
        'keywords' => $defaultKeywords,
        'canonical' => $canonical,
        'robots' => $robots,
        'ogType' => $ogType,
        'ogImage' => $ogImage,
        'logoAbs' => $logoAbs,
        'shopName' => $shopName,
        'shopNameMm' => $shopNameMm,
        'baseUrl' => $baseUrl,
        'googleSiteVerification' => trim($settings['google_site_verification'] ?? ''),
        'facebookDomainVerification' => trim($settings['facebook_domain_verification'] ?? ''),
        'facebookAppId' => preg_match('/^\d+$/', trim($settings['facebook_app_id'] ?? '')) ? trim($settings['facebook_app_id']) : '1008552955061918',
        'facebookLoginConfigId' => preg_match('/^\d+$/', trim($settings['facebook_login_config_id'] ?? '')) ? trim($settings['facebook_login_config_id']) : '',
        'focusedProduct' => $focusedProduct,
        'products' => $allProducts,
        'categories' => $allCategories,
        'jsonLd' => encodeJsonLd([
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ]),
    ];
}

/**
 * Render standard SEO meta, Open Graph, Twitter Card, verification, favicon, and JSON-LD tags.
 */
function renderSeoHeadTags($seo) {
    $e = function ($val) {
        return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
    };
    $lines = [];
    $lines[] = '<title>' . $e($seo['title']) . '</title>';
    $lines[] = '<meta name="description" content="' . $e($seo['description']) . '">';
    if (!empty($seo['keywords'])) {
        $lines[] = '<meta name="keywords" content="' . $e($seo['keywords']) . '">';
    }
    $lines[] = '<meta name="robots" content="' . $e($seo['robots'] ?? 'index, follow') . '">';
    $lines[] = '<meta name="author" content="' . $e($seo['shopName']) . '">';
    $lines[] = '<meta name="theme-color" content="#d4a353">';
    if (!empty($seo['canonical'])) {
        $lines[] = '<link rel="canonical" href="' . $e($seo['canonical']) . '">';
    }
    if (!empty($seo['logoAbs'])) {
        $lines[] = '<link rel="icon" type="image/jpeg" href="' . $e($seo['logoAbs']) . '">';
        $lines[] = '<link rel="apple-touch-icon" href="' . $e($seo['logoAbs']) . '">';
    }
    if (!empty($seo['googleSiteVerification'])) {
        $lines[] = '<meta name="google-site-verification" content="' . $e($seo['googleSiteVerification']) . '">';
    }
    if (!empty($seo['facebookDomainVerification'])) {
        $lines[] = '<meta name="facebook-domain-verification" content="' . $e($seo['facebookDomainVerification']) . '">';
    }

    // Open Graph
    $fbAppIdMeta = (!empty($seo['facebookAppId']) && preg_match('/^\d+$/', trim((string)$seo['facebookAppId'])))
        ? trim((string)$seo['facebookAppId'])
        : '1008552955061918';
    if (!empty($fbAppIdMeta)) {
        $lines[] = '<meta property="fb:app_id" content="' . $e($fbAppIdMeta) . '">';
    }
    $lines[] = '<meta property="og:site_name" content="' . $e($seo['shopName']) . '">';
    $lines[] = '<meta property="og:type" content="' . $e($seo['ogType'] ?? 'website') . '">';
    $lines[] = '<meta property="og:title" content="' . $e($seo['title']) . '">';
    $lines[] = '<meta property="og:description" content="' . $e($seo['description']) . '">';
    $lines[] = '<meta property="og:locale" content="my_MM">';
    $lines[] = '<meta property="og:locale:alternate" content="en_US">';
    if (!empty($seo['canonical'])) {
        $lines[] = '<meta property="og:url" content="' . $e($seo['canonical']) . '">';
    }
    if (!empty($seo['ogImage'])) {
        $lines[] = '<meta property="og:image" content="' . $e($seo['ogImage']) . '">';
        $lines[] = '<meta property="og:image:alt" content="' . $e($seo['title']) . '">';
    }
    if (!empty($seo['focusedProduct'])) {
        $fp = $seo['focusedProduct'];
        $isOutOfStock = isset($fp['outOfStock']) ? ((int)$fp['outOfStock'] === 1) : ((int)$fp['stock'] <= 0);
        $lines[] = '<meta property="product:price:amount" content="' . $e((string)(int)$fp['price']) . '">';
        $lines[] = '<meta property="product:price:currency" content="MMK">';
        $lines[] = '<meta property="product:availability" content="' . ($isOutOfStock ? 'out of stock' : 'in stock') . '">';
    }

    // Twitter Cards
    $lines[] = '<meta name="twitter:card" content="summary_large_image">';
    $lines[] = '<meta name="twitter:title" content="' . $e($seo['title']) . '">';
    $lines[] = '<meta name="twitter:description" content="' . $e($seo['description']) . '">';
    if (!empty($seo['ogImage'])) {
        $lines[] = '<meta name="twitter:image" content="' . $e($seo['ogImage']) . '">';
    }

    if (!empty($seo['jsonLd'])) {
        $lines[] = '<script type="application/ld+json">' . $seo['jsonLd'] . '</script>';
    }

    return implode("\n    ", $lines);
}
