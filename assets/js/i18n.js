/**
 * Pont Pont Handbag Shop - Bilingual (Myanmar / English) Storefront i18n
 */
(function (global) {
    'use strict';

    const STORAGE_KEY = 'pontpont_lang';
    const SUPPORTED_LANGS = ['my', 'en'];

    const TRANSLATIONS = {
        my: {
            // Top announcement & header
            'top.promoBadge': 'Promotion',
            'top.defaultAnnouncement': '✨ PONTPONT10 ကူပွန်ဖြင့် 10% OFF • နေ့ချင်း ကားဂိတ်ပို့',
            'top.branchesBadge': 'မန္တလေးမြို့ ဆိုင်ခွဲ (၃) ဆိုင်',
            'brand.subtitle': 'ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး',
            'search.desktopPlaceholder': 'အိတ်အမည်၊ အမျိုးအစား ရှာဖွေရန်...',
            'search.mobilePlaceholder': 'အိတ်အမည် ရှာရန်...',
            'nav.home': 'ပင်မစာမျက်နှာ',
            'nav.promotions': 'Promotions',
            'nav.adminDashboard': 'Admin Dashboard',
            'nav.login': 'အကောင့်ဝင်ရန်',
            'nav.cart': 'ခြင်းတောင်း',

            // Hero Banner (Home & Promotions)
            'hero.title': 'Pont Pont Bag Shop',
            'hero.desc': 'ရုံးတက်၊ ကျောင်းတက်၊ ပွဲတက်နှင့် နေ့စဉ်သုံး လက်ကိုင်အိတ်၊ ဘေးလွယ်အိတ်၊ ကျောပိုးအိတ်များကို မန္တလေးမြို့ ဆိုင်ခွဲ (၃) ဆိုင်မှ လက်လီ/လက်ကား စိတ်ကြိုက်ရွေးချယ် မှာယူနိုင်ပါပြီ။',
            'hero.pillShipping': 'ကားဂိတ်ပို့',
            'hero.pillWholesale': 'လက်ကား (၅) လုံး+',
            'hero.pillPayment': 'KPay / Wave / COD',
            'hero.ctaPromos': 'Promotion ပစ္စည်းများ',
            'hero.ctaBestSellers': 'အရောင်းရဆုံးများ',
            'hero.ctaAndroidApk': 'Android App (APK)',
            'hero.ctaWindowsApp': 'Windows App (ZIP)',

            'promoHero.badge': 'အထူး Promotion နှင့် Discount ပစ္စည်းများ',
            'promoHero.title': '🔥 Promotion Items & Special Deals',
            'promoHero.desc': 'လျှော့ဈေးပေးထားသော အိတ်များနှင့် Promotion ပစ္စည်းများအားလုံးကို တစ်နေရာတည်းတွင် ရွေးချယ်မှာယူနိုင်ပါပြီ။ Checkout တွင် Active Coupon ကုဒ်များကိုလည်း ထပ်မံအသုံးပြုနိုင်ပါသည်။',
            'promoHero.backHome': 'ပင်မစာမျက်နှာ (ပစ္စည်းအားလုံး) သို့ ပြန်သွားမည်',

            // Menu Bar below Hero Banner
            'menu.title': 'မီနူး (Menu)',
            'menu.home': 'ပင်မ',
            'menu.categories': 'အမျိုးအစားများ',
            'menu.allBags': 'အိတ်အားလုံး',
            'menu.bestSellers': 'အရောင်းရဆုံး',
            'menu.promotions': 'Promotions',
            'menu.announcements': 'သတင်းနှင့် အစီအစဉ်',
            'menu.tiktok': 'TikTok ဗီဒီယို',
            'menu.branches': 'ဆိုင်ခွဲများနှင့် ဆက်သွယ်ရန်',
            'menu.openHoursShort': 'နေ့စဉ် 8:00 AM - 7:00 PM',
            'menu.itemsCount': '{count} မျိုး',
            'ck.navNewIn': 'အသစ်ရောက်',
            'ck.navBags': 'အိတ်အမျိုးအစားများ',
            'ck.navBestSellers': 'အရောင်းရဆုံး',
            'ck.navPromotions': 'Promotion များ',
            'ck.navTiktok': 'TikTok',
            'ck.navStores': 'ဆိုင်ခွဲများ',
            'ck.shopByCategory': 'အမျိုးအစားအလိုက် ရွေးချယ်ရန်',
            'ck.featuredEdits': 'အထူးရွေးချယ်မှုများ',
            'ck.viewAllBags': 'အိတ်အားလုံး ကြည့်ရန်',
            'ck.wholesaleHighlight': 'လက်ကား (၅) လုံးနှင့်အထက်',

            // Sections
            'tiktok.title': '🎵 TikTok ဗီဒီယိုများ',
            'tiktok.subtitle': 'အိတ်ဒီဇိုင်းအသစ်များနှင့် အပြင်ပုံစံ ဗီဒီယိုများကို တိုက်ရိုက်ကြည့်ရှုပါ',
            'tiktok.followBtn': 'TikTok Follow လုပ်မည်',
            'tiktok.watchDefault': 'TikTok ဗီဒီယို ကြည့်ရှုရန်',
            'tiktok.openBtn': 'TikTok တွင် ဖွင့်ကြည့်မည် ↗',

            'ann.title': 'ဆိုင်သတင်းနှင့် အထူးအစီအစဉ်များ',
            'ann.prevTitle': 'ရှေ့သို့',
            'ann.nextTitle': 'နောက်သို့',
            'ann.callBtn': '{phone} သို့ ဖုန်းခေါ်မည်',
            'ann.chatBtn': 'Live Chat မေးမြန်းမည်',

            'best.title': '🔥 အရောင်းရဆုံး အိတ်များ (Best Sellers)',
            'best.subtitle': 'အော်ဒါအတက်ဆုံး Top 10 ဒီဇိုင်းများ (Slideshow)',
            'best.soldCount': '{count} ခု',

            'catSlide.subtitle': 'စုစုပေါင်း ({total}) မျိုးထဲမှ အထူးရွေးချယ်ထားသော ဒီဇိုင်းများ (Slideshow)',
            'catSlide.viewAll': 'အားလုံးကြည့်မည် ({total})',

            'homePromo.title': '🎁 Promotion ပေးထားသော အိတ်များ',
            'homePromo.subtitle': 'အထူးလျှော့ဈေးနှင့် Promotion ပေးထားသော ဒီဇိုင်းများ',
            'homePromo.viewAll': 'ဆက်လက်ကြည့်ရှုရန်',

            'catalog.title': 'ပစ္စည်းအမျိုးအစားများ',
            'catalog.promoTitle': 'Promotion ပေးထားသော ကုန်ပစ္စည်းများ',
            'catalog.sortLabel': 'အစီအစဉ် -',
            'catalog.sortFeatured': 'အထူးအကြံပြု (Featured)',
            'catalog.sortPriceAsc': 'ဈေးနှုန်း: အနိမ့်မှ အမြင့်',
            'catalog.sortPriceDesc': 'ဈေးနှုန်း: အမြင့်မှ အနိမ့်',
            'catalog.sortRating': 'သုံးသပ်ချက် အများဆုံး',
            'catalog.allBags': 'အားလုံး',
            'catalog.emptyTitle': 'ရှာဖွေထားသော အိတ် မတွေ့ရှိပါ',
            'catalog.emptyDesc': 'အခြား အမည် သို့မဟုတ် အမျိုးအစားတစ်ခုခုကို ရွေးချယ်ကြည့်ပါ။',

            // Product Card & Modal
            'product.wholesaleBadge': 'လက်ကား: {price} Ks (၅+)',
            'product.wholesaleModal': 'လက်ကားဈေး - {price} Ks (၅ လုံးနှင့်အထက် မှာယူပါက)',
            'product.viewPriceDetails': 'ဈေးနှုန်းနှင့် အသေးစိတ်ကြည့်ရန်',
            'product.viewPriceShort': 'ဈေးနှုန်းကြည့်ရန်',
            'product.addToCart': 'ခြင်းတောင်းထဲ ထည့်မည်',
            'product.buyNow': 'တန်းဝယ်မည်',
            'product.outOfStock': 'Out of Stock',
            'product.outOfStockModal': 'Out of Stock (ပစ္စည်းပြတ်နေပါသည်)',
            'product.outOfStockBtn': 'Out of Stock (ပစ္စည်းပြတ်)',
            'product.inStockModal': 'ပစ္စည်းအသင့်ရှိပါသည် (In Stock)',
            'product.selectColor': 'အရောင် ရွေးချယ်ရန် (Colors) - ',
            'product.materialLabel': 'သားရေအမျိုးအစား:',
            'product.dimensionsLabel': 'ဆိုဒ်အတိုင်းအတာ:',
            'product.stockLabel': 'ပစ္စည်းအခြေအနေ:',

            // Footer
            'footer.about': 'မန္တလေးမြို့၏ နာမည်ကျော် အမျိုးသမီးနှင့် အမျိုးသား လက်ကိုင်အိတ်၊ ဘေးလွယ်အိတ်၊ ကျောပိုးအိတ် လက်လီ/လက်ကား အရောင်းဆိုင်ကြီး။',
            'footer.hours': 'ဆိုင်ဖွင့်ချိန်: နေ့စဉ် မနက် 8:00 AM မှ ည 7:00 PM အထိ',
            'footer.branchesTitle': 'မန္တလေး ဆိုင်ခွဲ (၃) ဆိုင်',
            'footer.b1Name': 'ပင်မဆိုင် - ၆၅ လမ်း',
            'footer.b1Addr': '၆၅ လမ်း၊ ၁၀၇ လမ်းနှင့် ၁၀၈ လမ်းကြား၊ မန္တလေးမြို့။',
            'footer.b2Name': 'ဆိုင်ခွဲ (၂) - ၇၃ လမ်း',
            'footer.b2Addr': '၇၃ လမ်း၊ ၃၆ လမ်းနှင့် ၃၇ လမ်းကြား၊ မန္တလေးမြို့။',
            'footer.b3Name': 'ဆိုင်ခွဲ (၃) - တံခွန်တိုင်',
            'footer.b3Addr': '၇၈ လမ်း (ရန်ကုန်-မန္တလေး လမ်းမကြီး)၊ တံခွန်တိုင်ဈေးအနီး၊ မန္တလေးမြို့။',
            'footer.phonesTitle': 'ဆက်သွယ်ရန် ဖုန်းနံပါတ်များ',
            'footer.socialsTitle': 'Social Media Accounts',
            'footer.paymentsTitle': 'ငွေပေးချေမှု နည်းလမ်းများ',
            'footer.codBadge': 'COD အိမ်ရောက်ငွေချေ',
            'footer.wholesaleTitle': 'လက်ကား မှာယူလိုသူများအတွက်',
            'footer.wholesaleDesc': 'နယ်ဝေးမှ ပြန်လည်ရောင်းချလိုသော လက်ကားမိတ်ဆွေများအတွက် အိတ် (၅) လုံးနှင့်အထက် လက်ကားဈေးနှုန်း သီးသန့်ဖြင့် မန္တလေးမှ နေ့ချင်း ကားဂိတ်တင်ပေးပါသည်။',
            'footer.wholesaleNote': '✨ လက်ကားဈေးနှုန်းများကို အိတ်တစ်ခုချင်းစီတွင် ကြည့်ရှုနိုင်ပါသည်။',
            'footer.copyright': '© 2027 Pont Pont bag Shop (မန္တလေး). All rights reserved.',
            'footer.privacy': 'Privacy Policy',
            'footer.dataDeletion': 'User Data Deletion',

            // Cart & Checkout
            'cart.title': 'ဝယ်ယူမည့် ခြင်းတောင်း',
            'cart.checkoutTitle': 'အော်ဒါ အချက်အလက် ဖြည့်ရန်',
            'cart.empty': 'ခြင်းတောင်းထဲတွင် ပစ္စည်းမရှိသေးပါ',
            'cart.colorLabel': 'အရောင်:',
            'cart.promoLabel': 'လျှော့ဈေးကူပွန် ကုဒ် (Promo Code)',
            'cart.promoPlaceholder': 'ဥပမာ: PONTPONT10',
            'cart.promoApply': 'Apply',
            'cart.promoSuccess': '✅ {discount} လျှော့ဈေး အောင်မြင်စွာ ရရှိပါသည်!',
            'cart.promoInvalid': 'ကူပွန်ကုဒ် မှားယွင်းနေပါသည်။',
            'cart.promoError': '❌ ကူပွန် စစ်ဆေး၍ မရပါ',
            'cart.subtotalLabel': 'ပစ္စည်းစုစုပေါင်း:',
            'cart.discountLabel': 'ကူပွန်လျှော့ဈေး:',
            'cart.totalLabel': 'ကျသင့်ငွေ စုစုပေါင်း:',
            'cart.proceedBtn': 'ငွေရှင်းမည် (Proceed to Checkout)',
            'cart.confirmBtn': 'အော်ဒါ အတည်ပြုမည် (Confirm Order)',
            'cart.backToCart': 'ခြင်းတောင်းသို့ ပြန်သွားမည်',
            'cart.shippingHeading': 'ပို့ဆောင်ရမည့် လိပ်စာ ဖြည့်စွက်ပါ',
            'cart.nameLabel': 'အမည် (Customer Name) *',
            'cart.namePlaceholder': 'မပုံ့ပုံ့',
            'cart.phoneLabel': 'ဖုန်းနံပါတ် (Phone Number) *',
            'cart.cityLabel': 'မြို့နယ် (City) *',
            'cart.addressLabel': 'အသေးစိတ် လိပ်စာ / အိမ်နံပါတ် / လမ်း *',
            'cart.addressPlaceholder': 'အမှတ် (၁၂)၊ ၇၃ လမ်း၊ ...',
            'cart.noteLabel': 'မှတ်ချက် (Optional Note)',
            'cart.notePlaceholder': 'ကားဂိတ်တင်ပေးရန် သို့မဟုတ် ဆက်သွယ်ရန်အချိန်',
            'cart.paymentMethodLabel': 'ငွေပေးချေမှု နည်းလမ်း ရွေးချယ်ပါ *',
            'cart.paySubTransfer': 'ငွေလွှဲ',
            'cart.paySubCod': 'အိမ်ရောက်ချေ',
            'cart.paySubBank': 'ဘဏ်ချေ',
            'cart.codTitle': 'COD အိမ်ရောက်ငွေချေ စနစ်',
            'cart.codDesc': 'ပစ္စည်းရောက်မှ ငွေချေပေးပါရှင်',
            'cart.accountTitle': '{name} အကောင့်နံပါတ်',
            'cart.copyAccBtn': '📋 Copy နံပါတ်',
            'cart.copyAccAlert': 'အကောင့်နံပါတ် {acc} ကို ကူးယူပြီးပါပြီ။',
            'cart.couponCopyAlert': 'ကူပွန်ကုဒ် {code} ကို Copy ကူးပြီးပါပြီ! Checkout တွင် ထည့်သုံးနိုင်ပါသည်။',
            'cart.accountNamePrefix': 'Account Name:',
            'cart.qrHeading': 'QR Code Scan ၍ ပေးချေနိုင်ပါသည်',
            'cart.qrViewFull': 'ပုံကြီးကြည့်ရန် ↗',
            'cart.txRefRequired': 'ငွေလွှဲပြေစာ နောက်ဆုံး (၆) လုံး (Transaction Ref) *',
            'cart.txRefOptional': 'ငွေလွှဲပြေစာ နောက်ဆုံး (၆) လုံး (Transaction Ref - Optional)',
            'cart.txRefPlaceholder': 'ဥပမာ: 849201',
            'cart.slipLabel': 'ငွေလွှဲပြေစာ Screenshot ပုံတင်ရန် (Payment Slip)',
            'cart.slipTooLarge': 'ပုံအရွယ်အစားသည် 5MB ထက် မကျော်ရပါ',
            'cart.validationMissing': 'အမည်၊ ဖုန်းနံပါတ်နှင့် လိပ်စာ အားလုံး ဖြည့်စွက်ပေးပါ။',
            'cart.validationSlip': 'ငွေလွှဲပြေစာ နောက်ဆုံး ၆ လုံး (Transaction Ref) သို့မဟုတ် ပြေစာ Screenshot တင်ပေးပါရန်။',
            'cart.networkError': 'အင်တာနက် သို့မဟုတ် ဆာဗာ ချိတ်ဆက်မှု အဆင်မပြေပါ: ',
            'cart.successTitle': 'အော်ဒါမှာယူမှု အောင်မြင်ပါသည်! 🎉',
            'cart.successDesc': 'ပုံ့ပုံ့ အိတ်ဆိုင်အား အားပေးမှုကို ကျေးဇူးတင်ရှိပါသည်။ ဆိုင်ဝန်ထမ်းမှ မကြာမီ ဖုန်းဆက်သွယ်ပြီး အော်ဒါအတည်ပြုပေးပါမည်။',
            'cart.successOrderId': 'Order ID:',
            'cart.successTotal': 'စုစုပေါင်း ကျသင့်ငွေ:',
            'cart.successPayment': 'ငွေပေးချေမှု:',
            'cart.continueShopping': 'ဈေးဝယ်ခြင်း ဆက်လုပ်မည်',

            // Auth Modal
            'auth.tabLogin': 'အကောင့်ဝင်ရန် (Login)',
            'auth.tabRegister': 'အကောင့်သစ်ဖွင့်ရန် (Sign Up)',
            'auth.email': 'အီးမေးလ် သို့မဟုတ် ဖုန်းနံပါတ် (Email / Phone)',
            'auth.password': 'စကားဝှက် (Password)',
            'auth.demoTitle': '🔑 စမ်းသပ်ရန် Demo Accounts:',
            'auth.fill': 'Fill',
            'auth.loginBtn': 'အကောင့်ဝင်မည်',
            'auth.regName': 'အမည် (Full Name) *',
            'auth.regEmail': 'အီးမေးလ် (Email - မထည့်လည်းရပါသည်)',
            'auth.regPassword': 'စကားဝှက် (Password - အနည်းဆုံး ၆ လုံး) *',
            'auth.regPhone': 'ဖုန်းနံပါတ် (Phone Number) *',
            'auth.regCity': 'မြို့ (City)',
            'auth.regAddress': 'လိပ်စာ (Address)',
            'auth.regBtn': 'အကောင့်သစ် ဖွင့်မည်',
            'auth.loginSuccess': 'မင်္ဂလာပါ {name}၊ အကောင့်အောင်မြင်စွာ ဝင်ရောက်ပြီးပါပြီ။',
            'auth.loginError': 'အီးမေးလ်/ဖုန်းနံပါတ် သို့မဟုတ် စကားဝှက် မှားယွင်းနေပါသည်။',
            'auth.regSuccess': 'အကောင့်အသစ် အောင်မြင်စွာ ဖွင့်ပြီးပါပြီ။',
            'auth.regError': 'အကောင့်ဖွင့်ခြင်း မအောင်မြင်ပါ။',
            'auth.fbLoginBtn': 'Facebook ဖြင့် အကောင့်ဝင်မည်',
            'auth.fbOrEmail': 'သို့မဟုတ် အီးမေးလ် / ဖုန်းဖြင့်',
            'auth.fbConnecting': 'Facebook ဖြင့် ချိတ်ဆက်နေပါသည်...',
            'auth.fbSdkBlocked': 'Facebook SDK ချိတ်ဆက်၍ မရသေးပါ။ Ad-Blocker ပိတ်ထားကြောင်း စစ်ဆေးပြီး ထပ်မံကြိုးစားပေးပါ။',
            'auth.fbCancelled': 'Facebook Login အတည်ပြုမှု မပြီးမြောက်သေးပါ။',

            // Live Chat Widget
            'chat.toggleTitle': 'Live Chat ဖွင့်ရန် နှိပ်ပါ (မောက်စ်ဖြင့် ဖိဆွဲ၍ နေရာရွှေ့နိုင်ပါသည်)',
            'chat.onlineStatus': 'အွန်လိုင်းရှိပါသည် • မေးမြန်းနိုင်ပါသည်',
            'chat.clearTitle': 'စကားဝိုင်းအသစ်စမည်',
            'chat.welcomeDefault': 'မင်္ဂလာပါရှင် 👋 ပုံ့ပုံ့ အိတ်ဆိုင် Live Chat မှ ကြိုဆိုပါတယ်။ အိတ်ဒီဇိုင်းများ၊ ဈေးနှုန်း၊ ပို့ဆောင်ခ၊ ဆိုင်လိပ်စာနှင့် ဖုန်းနံပါတ်များ စိတ်ကြိုက်မေးမြန်းနိုင်ပါတယ်ရှင်။',
            'chat.quickAddrLabel': '📍 ပင်မဆိုင်လိပ်စာ',
            'chat.quickAddrPrompt': '📍 ပင်မဆိုင်လိပ်စာ',
            'chat.quickBagsLabel': '👜 အိတ်ပုံများ ကြည့်မည်',
            'chat.quickBagsPrompt': '👜 အိတ်ပုံများနှင့် ဒီဇိုင်းများ ကြည့်မည်',
            'chat.quickDeliLabel': '🚚 ပို့ဆောင်ခ',
            'chat.quickDeliPrompt': '🚚 ပို့ဆောင်ခနှင့် ကားဂိတ်',
            'chat.quickPhoneLabel': '📞 ဖုန်းနံပါတ်',
            'chat.quickPhonePrompt': '📞 ဆက်သွယ်ရန်ဖုန်း',
            'chat.inputPlaceholder': 'အိတ်များ၊ ဆိုင်လိပ်စာ၊ ပို့ဆောင်ခ မေးပါ...',
            'chat.sendBtn': 'Send',
            'chat.typing': 'Live Chat စာပြန်နေပါသည်...',
            'chat.productsHeading': 'ဆိုင်ရှိ အိတ်ပုံများနှင့် ဈေးနှုန်းများ',
            'chat.viewBtn': 'ကြည့်မည်',
            'chat.wholesaleTag': 'လက်ကား {price} Ks',

            // Profile Page (profile.php)
            'profile.backShop': 'ဆိုင်သို့ ပြန်သွားမည်',
            'profile.backShopShort': 'ဆိုင်သို့',
            'profile.adminShort': 'Admin',
            'profile.logoutShort': 'ထွက်မည်',
            'profile.loading': 'အချက်အလက်များ ဖတ်ယူနေပါသည်...',
            'profile.loadError': 'ဒေတာ ဖတ်ယူရာတွင် အမှားဖြစ်ပေါ်နေပါသည်။',
            'profile.guestTitle': 'အကောင့်ဝင်ရန် လိုအပ်ပါသည်',
            'profile.guestDesc': 'သင့်ကိုယ်ရေးအချက်အလက်၊ ပို့ဆောင်ရန်လိပ်စာနှင့် မှာယူထားသော အော်ဒါမှတ်တမ်းများကို ကြည့်ရှုရန် ကျေးဇူးပြု၍ အကောင့်ဝင်ပေးပါ။',
            'profile.guestLoginBtn': 'ပင်မစာမျက်နှာသို့ သွား၍ အကောင့်ဝင်မည်',
            'profile.avatarChangeTitle': 'ပုံတင်ရန် / ပြောင်းရန်',
            'profile.removeAvatar': 'ပုံဖျက်မည်',
            'profile.statOrders': 'စုစုပေါင်း အော်ဒါ',
            'profile.statDelivered': 'ပို့ဆောင်ပြီး (Delivered)',
            'profile.statSpent': 'စုစုပေါင်း ဝယ်ယူငွေ',
            'profile.tabOrders': 'တင်ခဲ့သော အော်ဒါများ',
            'profile.tabInfo': 'ကိုယ်ရေးအချက်အလက်',
            'profile.tabAddress': 'ပို့ဆောင်ရန် လိပ်စာ',
            'profile.ordersHeading': 'မှာယူခဲ့သော အော်ဒါမှတ်တမ်းများ (Order History)',
            'profile.ordersSub': 'သင့်အကောင့်ဖြင့် တင်ခဲ့သော အော်ဒါများ၏ အခြေအနေကို စစ်ဆေးနိုင်ပါသည်။',
            'profile.filterAll': 'အားလုံး (All)',
            'profile.ordersEmpty': 'ဤအခြေအနေတွင် အော်ဒါမှတ်တမ်း မရှိသေးပါ။',
            'profile.browseBags': 'အိတ်များ သွားရောက်ကြည့်ရှုရန် →',
            'profile.viewSlip': 'ငွေလွှဲပြေစာ ကြည့်ရန်',
            'profile.shipAddressLabel': 'ပို့ဆောင်မည့်လိပ်စာ:',
            'profile.phoneLabel': 'ဖုန်း:',
            'profile.noteLabel': 'မှတ်ချက်:',
            'profile.paymentLabel': 'ငွေချေစနစ်:',
            'profile.discountLabel': 'လျှော့ဈေး',
            'profile.deliveryFeeLabel': 'ပို့ဆောင်ခ:',
            'profile.totalLabel': 'စုစုပေါင်း:',
            'profile.infoHeading': 'ကိုယ်ရေးအချက်အလက်နှင့် လုံခြုံရေး',
            'profile.infoSub': 'အမည်၊ ဖုန်းနံပါတ်နှင့် စကားဝှက်များကို ပြင်ဆင်နိုင်ပါသည်။',
            'profile.labelName': 'အမည် (Full Name) *',
            'profile.labelPhone': 'ဖုန်းနံပါတ် (Phone) *',
            'profile.labelEmail': 'အီးမေးလ် (Email)',
            'profile.pwdSectionTitle': 'စကားဝှက် ပြောင်းလဲရန် (Optional)',
            'profile.pwdSectionSub': 'စကားဝှက် မပြောင်းလိုပါက အောက်ပါအကွက်များကို အလွတ်ထားပါ။',
            'profile.pwdCurrent': 'လက်ရှိစကားဝှက်',
            'profile.pwdNew': 'စကားဝှက်အသစ်',
            'profile.pwdNewPlaceholder': 'အနည်းဆုံး ၆ လုံး',
            'profile.pwdConfirm': 'စကားဝှက်အသစ် အတည်ပြုရန်',
            'profile.pwdConfirmPlaceholder': 'ထပ်မံရိုက်ထည့်ပါ',
            'profile.saveInfoBtn': 'အချက်အလက် သိမ်းဆည်းမည်',
            'profile.addressHeading': 'ပို့ဆောင်ရန် လိပ်စာ (Delivery Address)',
            'profile.addressSub': 'ဤနေရာတွင် သိမ်းဆည်းထားသော လိပ်စာသည် ဈေးဝယ်ယူသည့်အခါ (Checkout) တွင် အလိုအလျောက် ဖြည့်သွင်းပေးပါမည်။',
            'profile.cityZoneLabel': 'မြို့နယ် / ပို့ဆောင်မည့်ဇုန် (City / Delivery Zone) *',
            'profile.customCityOption': 'အခြားမြို့အမည် ကိုယ်တိုင်ရိုက်ထည့်မည် (Custom)',
            'profile.customCityLabel': 'မြို့အမည် ရိုက်ထည့်ပါ *',
            'profile.customCityPlaceholder': 'ဥပမာ - ပဲခူး / မော်လမြိုင်',
            'profile.detailAddrLabel': 'အသေးစိတ် လိပ်စာ (အိမ်နံပါတ်၊ လမ်း၊ ရပ်ကွက်/မြို့နယ်) *',
            'profile.saveAddressBtn': 'လိပ်စာ သိမ်းဆည်းမည်',
            'profile.toastUploading': 'ပုံတင်နေပါသည်...',
            'profile.toastUploadOk': 'Profile ပုံ တင်ပြီးပါပြီ ✓',
            'profile.toastUploadFail': 'ပုံတင်မှု မအောင်မြင်ပါ',
            'profile.toastServerFail': 'ဆာဗာ ချိတ်ဆက်မှု မအောင်မြင်ပါ',
            'profile.confirmRemoveAvatar': 'Profile ပုံကို ဖျက်လိုပါသလား?',
            'profile.toastRemoveOk': 'Profile ပုံကို ဖျက်ပြီးပါပြီ',
            'profile.toastRemoveFail': 'ဖျက်မှု မအောင်မြင်ပါ',
            'profile.pwdMinLen': 'စကားဝှက်အသစ်သည် အနည်းဆုံး ၆ လုံး ရှိရပါမည်',
            'profile.pwdMismatch': 'စကားဝှက်အသစ် နှစ်ခု တူညီမှု မရှိပါ',
            'profile.pwdNeedCurrent': 'လက်ရှိစကားဝှက်ကို ထည့်သွင်းပေးပါ',
            'profile.toastInfoSaved': 'ကိုယ်ရေးအချက်အလက်များ သိမ်းဆည်းပြီးပါပြီ ✓',
            'profile.toastSaveFail': 'သိမ်းဆည်းမှု မအောင်မြင်ပါ',
            'profile.addrRequired': 'မြို့နယ်နှင့် လိပ်စာအပြည့်အစုံ ဖြည့်သွင်းပေးပါ',
            'profile.toastAddrSaved': 'ပို့ဆောင်ရန် လိပ်စာ သိမ်းဆည်းပြီးပါပြီ ✓'
        },

        en: {
            // Top announcement & header
            'top.promoBadge': 'Promotion',
            'top.defaultAnnouncement': '✨ 10% OFF with code PONTPONT10 • Same-day Bus Gate Shipping',
            'top.branchesBadge': '3 Branches in Mandalay',
            'brand.subtitle': 'Pont Pont Handbag Shop • Mandalay',
            'search.desktopPlaceholder': 'Search bags by name, category, or code...',
            'search.mobilePlaceholder': 'Search bags...',
            'nav.home': 'Home',
            'nav.promotions': 'Promotions',
            'nav.adminDashboard': 'Admin Dashboard',
            'nav.login': 'Sign In',
            'nav.cart': 'Cart',

            // Hero Banner (Home & Promotions)
            'hero.title': 'Pont Pont Bag Shop',
            'hero.desc': 'Discover stylish handbags, crossbody bags, shoulder bags, and backpacks for office, campus, events, and everyday wear — available for retail & wholesale from our 3 branches in Mandalay.',
            'hero.pillShipping': 'Bus Gate Delivery',
            'hero.pillWholesale': 'Wholesale (5+ pcs)',
            'hero.pillPayment': 'KPay / Wave / COD',
            'hero.ctaPromos': 'Promotion Items',
            'hero.ctaBestSellers': 'Best Sellers',
            'hero.ctaAndroidApk': 'Android App (APK)',
            'hero.ctaWindowsApp': 'Windows App (ZIP)',

            'promoHero.badge': 'Special Promotions & Discount Deals',
            'promoHero.title': '🔥 Promotion Items & Special Deals',
            'promoHero.desc': 'Browse all discounted handbags and special promotion offers in one place. Apply active coupon codes at checkout for extra savings.',
            'promoHero.backHome': 'Back to Home (All Products)',

            // Menu Bar below Hero Banner
            'menu.title': 'Menu',
            'menu.home': 'Home',
            'menu.categories': 'Categories',
            'menu.allBags': 'All Bags',
            'menu.bestSellers': 'Best Sellers',
            'menu.promotions': 'Promotions',
            'menu.announcements': 'News & Deals',
            'menu.tiktok': 'TikTok Videos',
            'menu.branches': 'Branches & Contact',
            'menu.openHoursShort': 'Daily 8:00 AM - 7:00 PM',
            'menu.itemsCount': '{count}',
            'ck.navNewIn': 'New In',
            'ck.navBags': 'Bags',
            'ck.navBestSellers': 'Best Sellers',
            'ck.navPromotions': 'Promotions',
            'ck.navTiktok': 'TikTok',
            'ck.navStores': 'Stores',
            'ck.shopByCategory': 'Shop By Category',
            'ck.featuredEdits': 'Featured Edits',
            'ck.viewAllBags': 'View All Bags',
            'ck.wholesaleHighlight': 'Wholesale (5+ Pieces)',

            // Sections
            'tiktok.title': '🎵 TikTok Videos',
            'tiktok.subtitle': 'Watch new arrivals and real-life bag showcases directly',
            'tiktok.followBtn': 'Follow on TikTok',
            'tiktok.watchDefault': 'Watch TikTok Video',
            'tiktok.openBtn': 'Open in TikTok ↗',

            'ann.title': 'Shop News & Special Offers',
            'ann.prevTitle': 'Previous',
            'ann.nextTitle': 'Next',
            'ann.callBtn': 'Call {phone}',
            'ann.chatBtn': 'Ask Live Chat',

            'best.title': '🔥 Best Selling Bags',
            'best.subtitle': 'Top 10 Most Ordered Designs (Slideshow)',
            'best.soldCount': '{count} sold',

            'catSlide.subtitle': 'Featured designs from {total} items (Slideshow)',
            'catSlide.viewAll': 'View All ({total})',

            'homePromo.title': '🎁 Promotion Items',
            'homePromo.subtitle': 'Handbags with special discounts and limited deals',
            'homePromo.viewAll': 'View All',

            'catalog.title': 'Shop by Category',
            'catalog.promoTitle': 'Promotion Products',
            'catalog.sortLabel': 'Sort by -',
            'catalog.sortFeatured': 'Featured',
            'catalog.sortPriceAsc': 'Price: Low to High',
            'catalog.sortPriceDesc': 'Price: High to Low',
            'catalog.sortRating': 'Top Rated',
            'catalog.allBags': 'All Bags',
            'catalog.emptyTitle': 'No bags found',
            'catalog.emptyDesc': 'Try searching a different keyword or selecting another category.',

            // Product Card & Modal
            'product.wholesaleBadge': 'Wholesale: {price} Ks (5+)',
            'product.wholesaleModal': 'Wholesale Price - {price} Ks (for 5+ pieces)',
            'product.viewPriceDetails': 'Tap for price & details',
            'product.viewPriceShort': 'View price',
            'product.addToCart': 'Add to Cart',
            'product.buyNow': 'Buy Now',
            'product.outOfStock': 'Out of Stock',
            'product.outOfStockModal': 'Out of Stock',
            'product.outOfStockBtn': 'Out of Stock',
            'product.inStockModal': 'In Stock (Ready to Ship)',
            'product.selectColor': 'Select Color - ',
            'product.materialLabel': 'Material:',
            'product.dimensionsLabel': 'Dimensions:',
            'product.stockLabel': 'Availability:',

            // Footer
            'footer.about': 'Mandalay’s trusted retail & wholesale handbag boutique for women and men — handbags, crossbody bags, tote bags, and backpacks.',
            'footer.hours': 'Open Daily: 8:00 AM to 7:00 PM',
            'footer.branchesTitle': 'Mandalay Branches (3)',
            'footer.b1Name': 'Main Branch - 65th Street',
            'footer.b1Addr': '65th Street, Between 107th & 108th Streets, Mandalay.',
            'footer.b2Name': 'Branch (2) - 73rd Street',
            'footer.b2Addr': '73rd Street, Between 36th & 37th Streets, Mandalay.',
            'footer.b3Name': 'Branch (3) - Takhun Taing',
            'footer.b3Addr': '78th Street (Yangon-Mandalay Hwy), Near Takhun Taing Market, Mandalay.',
            'footer.phonesTitle': 'Contact Phone Numbers',
            'footer.socialsTitle': 'Social Media Accounts',
            'footer.paymentsTitle': 'Payment Methods',
            'footer.codBadge': 'Cash on Delivery (COD)',
            'footer.wholesaleTitle': 'For Wholesale Buyers',
            'footer.wholesaleDesc': 'Special wholesale prices are available for resellers ordering 5+ bags, with same-day bus gate dispatch from Mandalay across Myanmar.',
            'footer.wholesaleNote': '✨ Check each bag listing for wholesale pricing details.',
            'footer.copyright': '© 2027 Pont Pont bag Shop (Mandalay). All rights reserved.',
            'footer.privacy': 'Privacy Policy',
            'footer.dataDeletion': 'User Data Deletion',

            // Cart & Checkout
            'cart.title': 'Shopping Cart',
            'cart.checkoutTitle': 'Checkout & Shipping Details',
            'cart.empty': 'Your shopping cart is empty',
            'cart.colorLabel': 'Color:',
            'cart.promoLabel': 'Promo Code',
            'cart.promoPlaceholder': 'e.g. PONTPONT10',
            'cart.promoApply': 'Apply',
            'cart.promoSuccess': '✅ {discount} discount applied!',
            'cart.promoInvalid': 'Invalid or expired coupon code.',
            'cart.promoError': '❌ Unable to validate coupon',
            'cart.subtotalLabel': 'Subtotal:',
            'cart.discountLabel': 'Coupon Discount:',
            'cart.totalLabel': 'Total:',
            'cart.proceedBtn': 'Proceed to Checkout',
            'cart.confirmBtn': 'Confirm Order',
            'cart.backToCart': 'Back to Cart',
            'cart.shippingHeading': 'Enter Delivery Details',
            'cart.nameLabel': 'Customer Name *',
            'cart.namePlaceholder': 'Full Name',
            'cart.phoneLabel': 'Phone Number *',
            'cart.cityLabel': 'City / Township *',
            'cart.addressLabel': 'Street Address / House No. *',
            'cart.addressPlaceholder': 'No. 12, 73rd Street, ...',
            'cart.noteLabel': 'Order Note (Optional)',
            'cart.notePlaceholder': 'Bus gate preference or preferred call time',
            'cart.paymentMethodLabel': 'Select Payment Method *',
            'cart.paySubTransfer': 'Transfer',
            'cart.paySubCod': 'Pay on Delivery',
            'cart.paySubBank': 'Bank Transfer',
            'cart.codTitle': 'Cash on Delivery (COD)',
            'cart.codDesc': 'Please pay in cash when your order arrives.',
            'cart.accountTitle': '{name} Account Number',
            'cart.copyAccBtn': '📋 Copy Number',
            'cart.copyAccAlert': 'Account number {acc} copied to clipboard.',
            'cart.couponCopyAlert': 'Coupon code {code} copied! You can apply it at checkout.',
            'cart.accountNamePrefix': 'Account Name:',
            'cart.qrHeading': 'Scan QR Code to Pay',
            'cart.qrViewFull': 'View Full QR ↗',
            'cart.txRefRequired': 'Transaction Reference (Last 6 Digits) *',
            'cart.txRefOptional': 'Transaction Reference (Last 6 Digits - Optional)',
            'cart.txRefPlaceholder': 'e.g. 849201',
            'cart.slipLabel': 'Upload Payment Slip Screenshot',
            'cart.slipTooLarge': 'Image size must not exceed 5MB',
            'cart.validationMissing': 'Please fill in your name, phone number, and delivery address.',
            'cart.validationSlip': 'Please enter the last 6 digits of your Transaction Ref or upload a payment slip screenshot.',
            'cart.networkError': 'Network or server error: ',
            'cart.successTitle': 'Order Placed Successfully! 🎉',
            'cart.successDesc': 'Thank you for shopping with Pont Pont Handbag Shop. Our staff will contact you shortly to confirm your order.',
            'cart.successOrderId': 'Order ID:',
            'cart.successTotal': 'Total Amount:',
            'cart.successPayment': 'Payment Method:',
            'cart.continueShopping': 'Continue Shopping',

            // Auth Modal
            'auth.tabLogin': 'Sign In (Login)',
            'auth.tabRegister': 'Create Account (Sign Up)',
            'auth.email': 'Email or Phone Number',
            'auth.password': 'Password',
            'auth.demoTitle': '🔑 Demo Accounts for Testing:',
            'auth.fill': 'Fill',
            'auth.loginBtn': 'Sign In',
            'auth.regName': 'Full Name *',
            'auth.regEmail': 'Email (Optional)',
            'auth.regPassword': 'Password (Min 6 characters) *',
            'auth.regPhone': 'Phone Number *',
            'auth.regCity': 'City',
            'auth.regAddress': 'Address',
            'auth.regBtn': 'Create Account',
            'auth.loginSuccess': 'Welcome back, {name}! Signed in successfully.',
            'auth.loginError': 'Invalid email or password.',
            'auth.regSuccess': 'Account created successfully!',
            'auth.regError': 'Registration failed.',
            'auth.fbLoginBtn': 'Continue with Facebook',
            'auth.fbOrEmail': 'or continue with email',
            'auth.fbConnecting': 'Connecting with Facebook...',
            'auth.fbSdkBlocked': 'Facebook SDK could not load. Please check any ad-blocker and try again.',
            'auth.fbCancelled': 'Facebook Login was cancelled or not authorized.',

            // Live Chat Widget
            'chat.toggleTitle': 'Click to open Live Chat (Drag to move)',
            'chat.onlineStatus': 'Online • Ask us anything',
            'chat.clearTitle': 'Start New Conversation',
            'chat.welcomeDefault': 'Hello! 👋 Welcome to Pont Pont Handbag Shop Live Chat. Feel free to ask about bag designs, prices, delivery fees, branch addresses, or wholesale orders.',
            'chat.quickAddrLabel': '📍 Main Address',
            'chat.quickAddrPrompt': '📍 Main store address',
            'chat.quickBagsLabel': '👜 Browse Bags',
            'chat.quickBagsPrompt': '👜 Show me bag designs and photos',
            'chat.quickDeliLabel': '🚚 Delivery Fees',
            'chat.quickDeliPrompt': '🚚 Delivery fees & bus gate shipping',
            'chat.quickPhoneLabel': '📞 Phone',
            'chat.quickPhonePrompt': '📞 Contact phone numbers',
            'chat.inputPlaceholder': 'Ask about bags, address, or delivery...',
            'chat.sendBtn': 'Send',
            'chat.typing': 'Typing reply...',
            'chat.productsHeading': 'Available Bags & Prices',
            'chat.viewBtn': 'View',
            'chat.wholesaleTag': 'Wholesale {price} Ks',

            // Profile Page (profile.php)
            'profile.backShop': 'Back to Shop',
            'profile.backShopShort': 'Shop',
            'profile.adminShort': 'Admin',
            'profile.logoutShort': 'Logout',
            'profile.loading': 'Loading your profile...',
            'profile.loadError': 'Failed to load profile data.',
            'profile.guestTitle': 'Sign In Required',
            'profile.guestDesc': 'Please sign in to view your profile details, saved delivery address, and order history.',
            'profile.guestLoginBtn': 'Go to Home Page to Sign In',
            'profile.avatarChangeTitle': 'Upload / Change Photo',
            'profile.removeAvatar': 'Remove Photo',
            'profile.statOrders': 'Total Orders',
            'profile.statDelivered': 'Delivered',
            'profile.statSpent': 'Total Spent',
            'profile.tabOrders': 'My Orders',
            'profile.tabInfo': 'Personal Info',
            'profile.tabAddress': 'Delivery Address',
            'profile.ordersHeading': 'Order History',
            'profile.ordersSub': 'Track the status of orders placed with your account.',
            'profile.filterAll': 'All',
            'profile.ordersEmpty': 'No orders found for this status.',
            'profile.browseBags': 'Browse Handbags →',
            'profile.viewSlip': 'View Payment Slip',
            'profile.shipAddressLabel': 'Delivery Address:',
            'profile.phoneLabel': 'Phone:',
            'profile.noteLabel': 'Note:',
            'profile.paymentLabel': 'Payment:',
            'profile.discountLabel': 'Discount',
            'profile.deliveryFeeLabel': 'Delivery Fee:',
            'profile.totalLabel': 'Total:',
            'profile.infoHeading': 'Personal Info & Security',
            'profile.infoSub': 'Update your name, phone number, or password.',
            'profile.labelName': 'Full Name *',
            'profile.labelPhone': 'Phone Number *',
            'profile.labelEmail': 'Email',
            'profile.pwdSectionTitle': 'Change Password (Optional)',
            'profile.pwdSectionSub': 'Leave these fields blank if you do not want to change your password.',
            'profile.pwdCurrent': 'Current Password',
            'profile.pwdNew': 'New Password',
            'profile.pwdNewPlaceholder': 'At least 6 characters',
            'profile.pwdConfirm': 'Confirm New Password',
            'profile.pwdConfirmPlaceholder': 'Re-enter new password',
            'profile.saveInfoBtn': 'Save Changes',
            'profile.addressHeading': 'Delivery Address',
            'profile.addressSub': 'Your saved address will automatically fill in during checkout.',
            'profile.cityZoneLabel': 'City / Delivery Zone *',
            'profile.customCityOption': 'Other City (Enter Manually)',
            'profile.customCityLabel': 'Enter City Name *',
            'profile.customCityPlaceholder': 'e.g. Bago / Mawlamyine',
            'profile.detailAddrLabel': 'Detailed Address (House No., Street, Ward/Township) *',
            'profile.saveAddressBtn': 'Save Address',
            'profile.toastUploading': 'Uploading photo...',
            'profile.toastUploadOk': 'Profile photo updated ✓',
            'profile.toastUploadFail': 'Photo upload failed',
            'profile.toastServerFail': 'Server connection failed',
            'profile.confirmRemoveAvatar': 'Remove your profile photo?',
            'profile.toastRemoveOk': 'Profile photo removed',
            'profile.toastRemoveFail': 'Failed to remove photo',
            'profile.pwdMinLen': 'New password must be at least 6 characters',
            'profile.pwdMismatch': 'New passwords do not match',
            'profile.pwdNeedCurrent': 'Please enter your current password',
            'profile.toastInfoSaved': 'Profile information saved ✓',
            'profile.toastSaveFail': 'Failed to save changes',
            'profile.addrRequired': 'Please provide both city and full address',
            'profile.toastAddrSaved': 'Delivery address saved ✓'
        }
    };

    function detectInitialLang() {
        try {
            const urlLang = new URLSearchParams(window.location.search).get('lang');
            if (urlLang && SUPPORTED_LANGS.includes(urlLang.toLowerCase())) {
                const norm = urlLang.toLowerCase();
                localStorage.setItem(STORAGE_KEY, norm);
                return norm;
            }
            const stored = localStorage.getItem(STORAGE_KEY);
            if (stored && SUPPORTED_LANGS.includes(stored)) {
                return stored;
            }
        } catch (e) {}
        return 'my';
    }

    let currentLang = detectInitialLang();

    function getLang() {
        return currentLang;
    }

    function t(key, vars = null) {
        const dict = TRANSLATIONS[currentLang] || TRANSLATIONS.my;
        let str = (key in dict) ? dict[key] : ((key in TRANSLATIONS.my) ? TRANSLATIONS.my[key] : key);
        if (vars && typeof vars === 'object') {
            Object.keys(vars).forEach((k) => {
                str = str.replace(new RegExp('\\{' + k + '\\}', 'g'), String(vars[k]));
            });
        }
        return str;
    }

    function updateLangSwitcherButtons() {
        const activeCls = 'bg-amber-600 text-white shadow-xs';
        const inactiveCls = 'text-stone-600 hover:text-stone-900';

        [
            ['langBtnMy', 'langBtnEn'],
            ['sideLangBtnMy', 'sideLangBtnEn']
        ].forEach(([idMy, idEn]) => {
            const btnMy = document.getElementById(idMy);
            const btnEn = document.getElementById(idEn);
            if (btnMy) {
                btnMy.className = `px-2 py-1 rounded-lg transition cursor-pointer ${currentLang === 'my' ? activeCls : inactiveCls}`;
                btnMy.setAttribute('aria-pressed', currentLang === 'my' ? 'true' : 'false');
            }
            if (btnEn) {
                btnEn.className = `px-2 py-1 rounded-lg transition cursor-pointer ${currentLang === 'en' ? activeCls : inactiveCls}`;
                btnEn.setAttribute('aria-pressed', currentLang === 'en' ? 'true' : 'false');
            }
        });
    }

    function applyTranslations(root = document) {
        if (document.documentElement) {
            document.documentElement.lang = currentLang;
        }
        updateLangSwitcherButtons();

        root.querySelectorAll('[data-i18n]').forEach((el) => {
            const key = el.getAttribute('data-i18n');
            if (key) el.textContent = t(key);
        });
        root.querySelectorAll('[data-i18n-placeholder]').forEach((el) => {
            const key = el.getAttribute('data-i18n-placeholder');
            if (key) el.placeholder = t(key);
        });
        root.querySelectorAll('[data-i18n-title]').forEach((el) => {
            const key = el.getAttribute('data-i18n-title');
            if (key) el.title = t(key);
        });
    }

    function setLang(lang) {
        const normalized = String(lang || '').toLowerCase();
        if (!SUPPORTED_LANGS.includes(normalized)) return;
        currentLang = normalized;
        try {
            localStorage.setItem(STORAGE_KEY, currentLang);
        } catch (e) {}
        applyTranslations(document);
        if (typeof global.onPontPontLangChange === 'function') {
            global.onPontPontLangChange(currentLang);
        }
    }

    global.pontPontI18n = {
        getLang,
        setLang,
        t,
        applyTranslations,
        TRANSLATIONS
    };

    global.setSiteLang = setLang;
    global.t = t;
})(window);
