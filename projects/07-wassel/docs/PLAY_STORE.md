# Google Play listing draft — وصّل (Wassel Driver)

- **Package:** `com.atya.wassel` · **Category:** Business (or Maps & Navigation) · **Audience:** 18+ (drivers of a delivery company) · **Ads:** none · **Price:** free.
- **Title (≤30):** وصّل — تطبيق السائق / Wassel Driver
- **Short description (≤80):**
  - AR: طلباتك، خطوات التسليم، إثبات بالصورة، وعهدتك النقدية — حتى بدون إنترنت.
  - EN: Your deliveries, proof photos and daily cash custody — even offline.
- **Full description (AR):** تطبيق السائقين في شركات التوصيل التي تستخدم نظام وصّل. يعرض الطلبات المعيّنة لك مع وصف العنوان
  بخط كبير وزر اتصال بالزبون والمتجر، ويتيح تحريك الطلب خطوة بخطوة، وتصوير إثبات التسليم، وتسجيل سبب تعذّر التسليم. يحسب عهدتك
  النقدية اليومية (المحصّل، عمولتك، المطلوب تسليمه). يعمل بدون إنترنت ويرسل التغييرات عند عودة الاتصال. يشارك موقعك **فقط** أثناء
  توصيل طلب، مع إشعار ظاهر طوال المشاركة. يتطلب حساباً من شركة التوصيل.
- **Full description (EN):** Driver app for delivery companies running Wassel. Assigned orders with the address description in large type,
  call buttons, step-by-step status, proof-of-delivery photo, failure reasons and daily cash custody. Works offline and syncs later.
  Shares your location **only while delivering an order**, with a visible notification. Requires an account from your delivery company.

## Permissions & declarations
| Permission | Why | Declaration |
|---|---|---|
| Location (fine/coarse, foreground) | the customer's tracking link and the dispatcher's live map, **only while an order is on the way** | Location permission form: "foreground only"; no background location permission requested |
| FOREGROUND_SERVICE_LOCATION | keep sharing with the screen off during a delivery; ongoing notification | Foreground service declaration: type *location*, user-visible task "delivering an order" — video of the notification to be recorded |
| Camera (via system picker) | proof-of-delivery photo | — |
| Notifications | the ongoing "sharing location" notification, and orders assigned to or taken from the driver (Android 13+) | — |

## Data safety (draft)
- **Collected:** name and phone (account), precise location (only during deliveries; deleted from the server after 7 days), photos (proof of
  delivery), app activity (order status changes), device or other IDs (Firebase installation ID, for notifications only; the notification text passes
  through Google Firebase). **Not collected:** contacts, messages, files, financial accounts.
- **Purpose:** app functionality (deliveries, cash settlement), fraud prevention (delivery proof). **Not** advertising or analytics. **Not shared**
  with third parties (the merchant sees the order status; the customer sees the driver's first name, phone during delivery and approximate position).
- Encrypted in transit (HTTPS); users can ask the company to delete their account.

## Screenshots to take (phone, 1080×2400)
1. My orders with "I'm available" + location chip · 2. Order detail (description, call, maps) · 3. Proof of delivery · 4. Failure reasons ·
5. My cash today · 6. History · (+ dark mode, + English).

## Closed testing
12 testers × 14 days (Play requirement for new personal accounts): the company's drivers; checklist: login, availability, all steps offline/online,
proof photo upload, custody numbers vs the dispatcher's settlement, location stops after delivery.

Privacy policy: [`PRIVACY_POLICY.ar.md`](PRIVACY_POLICY.ar.md) (publish at a public URL before submission).
