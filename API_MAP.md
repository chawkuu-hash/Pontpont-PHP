# Pont Pont Handbag Shop — Complete API Map

**Base URL (Production):** `https://pontpontbagshop.com/api/` (or `https://fgk.ije.mybluehost.me/api/`)  
**Auth:** HMAC-SHA256 Cookie (`pontpont_session`) or `Authorization: Bearer <token>`  
**Roles:** `customer`, `sale_admin`, `admin`

---

## 1. Endpoints Overview

| File | Method(s) | Purpose | Auth Required |
| :--- | :--- | :--- | :--- |
| [`api/shop.php`](api/shop.php) | `GET`, `POST` | Core Storefront, Auth, Orders, Products, Settings, AI Chat | Mixed (Public / User / Admin) |
| [`api/social.php`](api/social.php) | `GET`, `POST` | Customer Social Network (Friends, Group/Private Chat, Moderation) | Logged-in User / Admin |
| [`api/export_products_excel.php`](api/export_products_excel.php) | `GET` | Export Products catalog to `.xlsx` | Admin |
| [`api/data_deletion.php`](api/data_deletion.php) | `POST`, `GET` | Facebook App Data Deletion callback & status check | Public (Signed Facebook Request) |
| [`api/webhook_telegram.php`](api/webhook_telegram.php) | `POST` | Telegram Bot AI auto-reply & order webhook | Secret Header |
| [`api/webhook_facebook.php`](api/webhook_facebook.php) | `GET`, `POST` | Facebook Messenger verification & AI auto-reply | Verify Token / App Secret |
| [`api/webhook_make.php`](api/webhook_make.php) | `POST` | Make.com (Integromat) automation webhook | Webhook Secret |
| [`api/webhook_manychat.php`](api/webhook_manychat.php) | `POST` | ManyChat AI assistant webhook | Webhook Secret |

---

## 2. Core Storefront & Admin API (`api/shop.php`)

### 2.1 Bootstrap (`GET`)
- `GET /api/shop.php` (or `?action=BOOTSTRAP`) — Returns scoped `products`, `categories`, `announcements`, `orders`, `coupons`, `settings`, `deliveryConfig`, `paymentMethods`, `currentUser`, `theme`, `chatbotConfig`, `traffic` (admin), `myChatHistory`.

### 2.2 Authentication & Profile (`POST`)
| Action | Payload Keys | Access | Description |
| :--- | :--- | :--- | :--- |
| `REGISTER` | `name`, `email`, `phone`, `password`, `address?` | Public | Create customer account & set session cookie |
| `LOGIN` | `email`, `password` | Public | Authenticate user (rate-limited) & set session cookie |
| `LOGOUT` | — | Public | Clear session cookie |
| `UPDATE_PROFILE` | `userId?`, `name`, `phone`, `address`, `password?` | Self / Admin | Update user profile details |
| `UPLOAD_AVATAR` | `image` (multipart) or `image_data` (base64), `userId?` | Self / Admin | Upload profile avatar |
| `REMOVE_AVATAR` | `userId?` | Self / Admin | Remove profile avatar |

### 2.3 Storefront Orders, Coupons & AI Chat (`POST`)
| Action | Payload Keys | Access | Description |
| :--- | :--- | :--- | :--- |
| `CREATE_ORDER` | `items[]`, `customerName`, `phone`, `city`, `address`, `paymentMethod`, `slipUrl?`, `couponCode?`, `notes?` | Public / User | Create order & trigger Telegram alert |
| `VALIDATE_COUPON` | `code`, `subtotal` | Public | Validate discount coupon |
| `UPLOAD_SLIP` | `image` or `image_data` | Public | Upload payment slip screenshot |
| `CHECK_VERSION` | — | Public | Mobile app version & update check |
| `CHAT_MESSAGE` | `message`, `sessionId?`, `history[]?` | Public / User | Send message to Pont Pont AI Assistant |

### 2.4 Admin Products & Categories (`POST` — Admin / Sale Admin)
| Action | Payload Keys | Access | Description |
| :--- | :--- | :--- | :--- |
| `ADD_PRODUCT` | `product { nameEn, nameMm, category, price, hidePrice?, outOfStock?, isPromotion?, promotionEndDate?, colors[], image, hoverVideo?, ... }` | Admin | Add new product |
| `UPDATE_PRODUCT` | `product { id, ... }` | Admin | Update existing product (supports `hidePrice`) |
| `TOGGLE_PRODUCT_OUT_OF_STOCK` | `productId`, `outOfStock` | Admin | Toggle whole-product stock status |
| `TOGGLE_COLOR_OUT_OF_STOCK` | `productId`, `colorIndex`, `outOfStock` | Admin | Toggle per-color stock status |
| `DELETE_PRODUCT` | `productId` | Admin | Delete product |
| `BACKUP_PRODUCTS` | — | Main Admin | Export full catalog JSON + media backup |
| `RESTORE_PRODUCTS_BACKUP` | `backup` | Main Admin | Restore catalog from backup JSON |
| `ADD_CATEGORY` | `category { id?, labelEn, labelMm }` | Admin | Add/update category |
| `DELETE_CATEGORY` | `categoryId` | Admin | Delete category |

### 2.5 Admin Orders, Announcements, Users & Media (`POST`)
| Action | Payload Keys | Access | Description |
| :--- | :--- | :--- | :--- |
| `UPDATE_ORDER_STATUS` | `orderId`, `status` | Admin | Update order status (`pending`, `confirmed`, `shipped`, `delivered`, `cancelled`) |
| `DELETE_ORDER` | `orderId` | Main Admin | Delete order |
| `ADD_ANNOUNCEMENT` | `announcement { title, content, image? }` | Admin | Create announcement |
| `DELETE_ANNOUNCEMENT` | `id` | Admin | Delete announcement |
| `UPDATE_ANNOUNCEMENT_IMAGE` | `id`, `image` | Admin | Update announcement image |
| `UPDATE_USER_ROLE` | `userId`, `role` | Main Admin | Change user role (`customer`, `sale_admin`, `admin`) |
| `DELETE_USER` | `userId` | Main Admin | Delete user account |
| `UPLOAD_IMAGE` | `image` / `image_data`, `folder` (`products`, `logos`, `banners`, `slips`, `announcements`) | Admin | Upload & auto-compress image (GD max 1600px) |
| `UPLOAD_VIDEO` | `video` (multipart MP4/WebM/MOV ≤ 25MB) | Admin | Upload product hover video |

### 2.6 Admin Settings, Theme, Payments, Coupons & Integrations (`POST` — Main Admin)
| Action | Payload Keys | Description |
| :--- | :--- | :--- |
| `UPDATE_THEME` | `theme` | Switch storefront theme (`luxury-gold`, `rose-velvet`, `emerald-jade`, `christmas-snow`, `charles-keith`) |
| `UPDATE_SETTINGS` | `settings { ... }` | Update branding, contact phones, social links, `social_box_*`, `community_*`, SEO, Telegram/FB/Make/ManyChat keys |
| `ADD_COUPON` / `DELETE_COUPON` | `coupon` / `couponId` | Manage discount coupons |
| `SAVE_PAYMENT_METHOD` / `DELETE_PAYMENT_METHOD` / `TOGGLE_PAYMENT_METHOD` | `method` / `id` | Manage payment methods |
| `UPDATE_CHATBOT_CONFIG` | `chatbotConfig` | Update AI provider, API key, model, system prompt |
| `FETCH_AI_MODELS` | `provider`, `apiKey` | Fetch available models from AI provider |
| `TEST_CHATBOT_CONNECTION` | `provider`, `apiKey`, `model` | Test AI chatbot API |
| `GET_CHAT_LOGS` / `DELETE_CHAT_SESSION` | `sessionId?` | View/delete AI chat logs |
| `TEST_TELEGRAM` / `SETUP_TELEGRAM_WEBHOOK` / `CHECK_TELEGRAM_WEBHOOK` | — | Manage Telegram bot webhook |
| `TEST_FACEBOOK_CONNECTION` | — | Test Facebook Messenger token |

---

## 3. Social Network & Moderation API (`api/social.php`)

All actions require an authenticated session (`401 authRequired` if not logged in, `403 banned` if user is banned, `403 communityDisabled` if disabled).

### 3.1 Member Actions (`POST` / `GET`)
| Action | Payload Keys | Description |
| :--- | :--- | :--- |
| `GET_BOOTSTRAP` | — | Load `currentUser`, `friends`, `incomingRequests`, `outgoingRequests`, `discoverUsers`, `groups`, `unreadTotal` |
| `SEND_FRIEND_REQUEST` | `targetUserId` | Send friend request (auto-accepts if mutual pending request exists) |
| `RESPOND_FRIEND_REQUEST` | `targetUserId`, `decision` (`accept` \| `reject`) | Accept or decline incoming friend request |
| `REMOVE_FRIEND` | `targetUserId` | Unfriend or cancel outgoing pending request |
| `CREATE_GROUP` | `name`, `description?`, `memberIds[]?` | Create group chat & add selected friends |
| `INVITE_TO_GROUP` | `groupId`, `targetUserId` | Invite an accepted friend into a group |
| `GET_GROUP_MESSAGES` | `groupId`, `afterId?` | Fetch group chat messages |
| `SEND_GROUP_MESSAGE` | `groupId`, `message` | Send group chat message (checks mute & blocked words) |
| `GET_PRIVATE_MESSAGES` | `friendId`, `afterId?` | Fetch private messages (accepted friends only; marks read) |
| `SEND_PRIVATE_MESSAGE` | `friendId`, `message` | Send private message (accepted friends only; checks mute & blocked words) |
| `REPORT_USER` | `targetUserId`, `messageType`, `messageId?`, `messagePreview?`, `reason` | Report rude/abusive user or message to admins |

### 3.2 Admin Moderation Actions (`POST` — `admin` / `sale_admin` only)
| Action | Payload Keys | Description |
| :--- | :--- | :--- |
| `ADMIN_GET_MODERATION_DATA` | — | Fetch all members (with ban/mute/online status), reports, and recent group messages |
| `ADMIN_BAN_USER` | `targetUserId`, `ban` (bool), `reason?`, `deleteMessages?` | Ban or unban a user from Community (and optionally delete their group messages) |
| `ADMIN_MUTE_USER` | `targetUserId`, `durationHours` (`0` = unmute) | Temporarily mute/unmute a user |
| `ADMIN_DELETE_GROUP_MESSAGE` | `messageId` | Delete a group chat message |
| `ADMIN_KICK_FROM_GROUP` | `groupId`, `targetUserId` | Remove a member from a group |
| `ADMIN_RESOLVE_REPORT` | `reportId`, `status` (`resolved` \| `dismissed`) | Mark a user report as resolved or dismissed |
