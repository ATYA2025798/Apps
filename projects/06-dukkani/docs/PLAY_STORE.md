# Google Play listing draft — دكاني

> Do not publish from the build environment. The owner publishes with his own developer account and keystore.

- **App name (≤30):** دكاني — بيع ودفتر ديون
- **Short description (≤80):** نقطة بيع ودفتر ديون لمحلك يعمل بدون إنترنت، بالشيكل والدولار
- **Category:** Business · **Tags:** POS, credit book, grocery, inventory
- **Package:** `com.atya.dukkani` · minSdk 24 · targetSdk 36

## Full description (AR)
دكاني يحوّل دفتر الديون الورقي إلى دفتر لا يضيع: كل بيع بالدين يُسجل على الزبون تلقائياً كقيد، والرصيد دائماً مجموع القيود، ولا شيء يُمحى.
• بيع سريع: ابحث أو امسح الباركود بالكاميرا، أصناف بالوزن، خصم، ودفع نقدي أو دين أو مختلط.
• يعمل بدون إنترنت بالكامل، ويرفع كل شيء عند عودة الشبكة دون تكرار الفواتير.
• حد ائتمان لكل زبون، وتجاوزه يحتاج رمز صاحب المحل.
• كشف حساب للزبون برابط وزر واتساب.
• الشيكل والدولار بسعر صرف يومي.
• المخزون وتنبيه النفاد، وتقرير اليوم والأرباح لصاحب المحل.
يعمل مع لوحة تحكم دكاني على الويب.

## Full description (EN)
Dukkani turns the paper credit notebook into a book that cannot get lost: every credit sale is posted to the customer as a ledger entry and the balance is always the sum of entries. Fast till with camera barcode scanning, weighed goods, discounts and cash / credit / mixed payments. Works fully offline and syncs without duplicates. Per-customer credit limit with owner PIN, customer statement link and WhatsApp button, shekels and dollars, stock alerts and a daily profit report for the owner.

## Data safety (draft answers)
| Question | Answer |
|---|---|
| Collects personal info | Yes: staff name/phone (sign-in); customers' names and optional phone entered by the shop |
| Financial info | Purchase history and balances **of the shop's customers**, entered by the shop (not the device user's own finances) |
| Location / contacts / photos / audio | No (camera is used only to read barcodes; no images are stored) |
| Shared with third parties | No (WhatsApp messages are opened by the shopkeeper on his own phone) |
| Encrypted in transit | Yes (HTTPS required in production) |
| Users can request deletion | Yes, through the shop owner |
| Ads | No |

Privacy policy: `docs/PRIVACY_POLICY.ar.md` (host it at a public URL before submitting).

## Screenshots to capture (phone, 1080×1920)
1. The till (product grid + cart bar)
2. Checkout (payment buttons, customer, USD)
3. Owner PIN dialog over the credit limit
4. Receipt image
5. Debts list with balances
6. Customer page with statement
7. Today's report (owner)

## Closed testing plan
12+ testers (2–3 shop owners, their cashiers, a few customers opening statement links) for 14 days on a closed track, as Google Play requires for new personal developer accounts. Check: selling offline for a full day then syncing, credit-limit PIN flow, barcode scanning on low-end phones, receipt sharing, Arabic/English, dark mode.
