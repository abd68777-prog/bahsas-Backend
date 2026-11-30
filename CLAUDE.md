# CLAUDE.md — Backend API · نظام مجموعة بحصاص

هذا الملف لقسم **الباك إند** فقط: Laravel REST API وقاعدة بيانات MySQL.

لوحة التحكم (Next.js) وتطبيق الموبايل (Expo) يبنيهما فريق آخر، ويستهلكان هذا الـ API. **العقد بيننا هو الـ API.** لا تعدّل كود الواجهات، وأي تغيير في شكل endpoint أو استجابته يُبلَّغ به فريق الواجهات قبل الدمج.

## المراجع
عند أي تعارض، المرجع بهذا الترتيب:
1. `docs/DeepCode-Bahsas-Requirements-v1.4.pdf` — وثيقة المتطلبات، النسخة النهائية المعتمدة (نصّها يُستخرج بـ `pdftotext -enc UTF-8`)
2. `docs/bahsas-schema-v1.0.sql` — مخطط قاعدة البيانات (44 جدولًا)، مرجع قابل للتعديل (انظر §9)، وشرحه في `DeepCode-Bahsas-Database-Schema-v1.0.pdf`
3. `Bahsas-UserFlow-0X-*.pdf` — تدفق كل دور، ومنه رسائل الرفض المطلوبة
4. `Bahsas-Privacy-Policy-v1.1.pdf`

كل متطلب له رقم ثابت (`BIL-07`, `BR-04`, `AC-09` …). اذكر الرقم في التعليقات والاختبارات ورسائل الـ commit.

---

## 1. البيئة والحزم

| البند | القرار |
|---|---|
| اللغة والإطار | PHP 8.3+ · Laravel (آخر إصدار مستقر) |
| قاعدة البيانات | MySQL 8 · InnoDB · utf8mb4_unicode_ci |
| الخادم | VPS صغير (نحو 15$ شهريًا). تجنّب أي حزمة ثقيلة على الذاكرة |
| الطوابير | `database` queue driver (لا Redis في البداية) |
| المال | `brick/math` (BigDecimal). **ممنوع float** |
| Excel | `maatwebsite/excel` (الرصيد الافتتاحي، وقالب الجرد، وتصدير التقارير) |
| PDF | *مقترح:* `mpdf/mpdf` لدعمه العربية ومقاس A5. يُحسم قبل بناء الفاتورة |
| Push | Firebase Cloud Messaging (FCM HTTP v1) عبر `kreait/laravel-firebase`، لأندرويد وiOS معًا (مفتاح APNs يُرفع في مشروع Firebase) |
| النسخ الاحتياطي | `spatie/laravel-backup` |
| الاختبارات | Pest مع `RefreshDatabase` على MySQL حقيقي (`bahsas_testing`)، **وليس SQLite**، لأن الأقفال والـ ENUM تختلف |
| التنسيق | Pint بإعداد `laravel` (`pint.json`) |
| التحليل الثابت | Larastan، المستوى 8 في `phpstan.neon`. يُرفع ولا يُخفَّض، ولا `@phpstan-ignore` ولا baseline دون سبب مكتوب |
| أدوات الوكيل | Laravel Boost: إرشاداته تُضاف تلقائيًا أسفل هذا الملف، وعند التعارض **هذا القسم العلوي هو المرجع** |

- لا تضف حزمة صلاحيات (مثل spatie/permission). الأدوار ثابتة، والصلاحيات تُكتب في Policies.
- البنود الموسومة «مقترح» تحتاج تأكيدًا قبل الاعتماد عليها.

---

## 2. هيكل الكود

```
app/
  Enums/            PHP backed enums تطابق قيم ENUM في القاعدة حرفيًا
  Models/
  Http/
    Middleware/     VerifyClerkToken, EnsureActiveUser
    Controllers/Api/V1/   رقيقة: تستقبل → تستدعي Service → تُرجع Resource
    Requests/       كل التحقق من المدخلات هنا
    Resources/      مخرجات منفصلة حسب الجمهور (انظر §4)
  Policies/         كل قرار صلاحية هنا
  Services/         كل منطق العمل
  Exceptions/       ErrorCode وBusinessRuleException وApiExceptionRenderer (شكل الخطأ الموحد)
  Support/          Money (تنسيق المال بـ brick/math) وQuantity (القطع ← packages)
  Jobs/  Notifications/
database/migrations/    مشتقة من bahsas-schema-v1.0.sql
tests/Feature/  tests/Unit/
```

**الخدمات الأساسية:** كل خدمة مسؤولة وحدها عن جداولها، ولا يكتب غيرها فيها.

| الخدمة | مسؤوليتها |
|---|---|
| `StockService` | **الوحيدة** التي تكتب في `stock_balances` و `stock_movements` |
| `InvoiceService` + `InvoiceCalculator` | الإصدار والتعديل والإلغاء، وحساب الصافي (دالة نقية قابلة للاختبار) |
| `InvoiceNumberingService` | حجز الرقم من `invoice_sequences` |
| `TransferService`, `SupplyRequestService`, `ContainerService`, `StocktakeService`, `ReturnService` | كل منها لمستنده |
| `OrderService`, `DistributionService` | الطلبات، وتحديد محل اليوم |
| `SalesRepSyncService` | استقبال طلبات المندوب ومزامنة الكتالوج |
| `PricingService` | الأسعار، والتعديل الجماعي، وسعر الصرف |
| `CustomerService`, `ClerkService`, `PdfService`, `NotificationService`, `AuditLogger` | — |

---

## 3. المصادقة والصلاحيات

### التحقق من الهوية
- `VerifyClerkToken` يتحقق من JWT بمفاتيح Clerk العامة (JWKS، مخزّنة في الكاش)، ويتحقق من `exp` و `iss` و `azp`.
- ثم يجلب المستخدم من `users` بـ `clerk_user_id`.
- `EnsureActiveUser` يرفض `status != 'active'`.
- **الدور والموقع من جدول `users` فقط، وليس من claims التوكن** (`USR-09`).

### إنشاء الحسابات
- **حسابات الموظفين:** المالك فقط يستدعي `POST /v1/users`. الخادم ينشئ المستخدم في Clerk عبر Backend API ثم يحفظ السطر.
  - إن فشل الحفظ في القاعدة بعد الإنشاء في Clerk، يُحذف من Clerk (عملية تعويضية).
  - لا endpoint لتسجيل موظف ذاتيًا (`AC-28`).
- **الزبون:** يسجّل في Clerk من التطبيق (مع تحقق الإيميل)، ثم يستدعي `POST /v1/me/register` بالاسم والهاتف، فيُنشأ سطره بدور `customer`.
  - لا يُقبل أي دور آخر من هذا الـ endpoint.

### الإيقاف والحذف
- **إيقاف الحساب:** `status = suspended` في القاعدة + ban في Clerk + إبطال جلساته فورًا (`USR-02`).
- **حذف حساب الزبون** (`USR-07`):
  - في transaction واحدة: تفريغ الاسم والإيميل والهاتف و`clerk_user_id`، وجعل `status = deleted`، وحذف `favorites` و `device_tokens`.
  - ثم حذفه من Clerk.
  - الطلبات والفواتير تبقى كما هي.

### الصلاحيات
- **كل endpoint محمي بـ Policy.** المصدر هو مصفوفة الصلاحيات في القسم 3 من الوثيقة.
- القاعدة العامة: الدور مسموح له، **و** `user.location_id` يطابق موقع المستند للأدوار المرتبطة بموقع.
- **الحالات التي يجب أن تُرفض بـ 403** (كلها لها اختبار):
  - صاحب محل يقرأ أو يعدّل فاتورة أو رصيدًا أو جردًا أو فواتير زبون في محل آخر (`AC-16`, `AC-29`, `BR-27`)
  - مسؤول المستودع يرسل أي حقل سعر أو تكلفة، أو يعدّل منتجًا مسعّرًا أو منتجًا لم يضفه (`AC-27`, `BR-24`, `CAT-13`)
  - عامل المستودع يصل إلى أي شيء غير طلبات تزويد مستودعه، أو يغيّر غير الحالة `new→preparing→prepared` (`AC-24`, `BR-20`)
  - الأدمن يعدّل سعرًا أو سعر صرف أو فاتورة صادرة، أو يلغي فاتورة، أو يجرد، أو يدير المستخدمين والإعدادات، أو يطلب سعر التكلفة أو رأس المال
  - المندوب أو الزبون يرسل إضافة مفرق (`BR-25`)
- حقول ممنوعة في الـ Request تُرفض صراحة (`prohibited`)، ولا تُتجاهل بصمت، حتى يظهر خطأ الواجهة مبكرًا.

---

## 4. اصطلاحات الـ API

### الشكل العام
- المسار `/api/v1/...`. JSON بصيغة snake_case. التواريخ ISO 8601 بتوقيت UTC.
- **القاعدة تخزّن UTC، وكل حساب مرتبط باليوم يتم بتوقيت `Asia/Damascus`.** هذا يشمل محل اليوم وسنة رقم الفاتورة وتقارير الفترات.
- **المال يُرسل نصًا** (`"12.50"`)، والكميات أعداد صحيحة بالقطع. مع كل كمية تُرجع `packages` محسوبة للعرض: القطع ÷ قطع الطرد برقم عشري بمنزلتين، مثل 1,804 ÷ 36 = `"50.11"`، والطرود الكاملة `"50.00"` (`UNT-06`). الإدخال بحقلين (طرود + فرط) عبر `Quantity::split()` (`UNT-05`).
- الترقيم بالصفحات (`page` / `per_page`، والحد الأقصى 100).

### الأخطاء
- رسالة الخطأ **عربية جاهزة للعرض**، ومعها `code` ثابت بالإنجليزية تبني عليه الواجهة:
  ```json
  { "message": "رصيد المستودع لا يكفي لهذا النقل", "code": "WAREHOUSE_STOCK_INSUFFICIENT", "errors": { ... } }
  ```
- الحالات:
  - `401` توكن غير صالح
  - `403` صلاحية
  - `404` غير موجود أو خارج نطاق المستخدم. لا تكشف وجود مستند في محل آخر
  - `409` تعارض أو تأكيد مطلوب
  - `422` تحقق أو قاعدة عمل
- **احتفظ بقائمة الأكواد في `app/Exceptions/ErrorCode.php`** وشاركها مع فريق الواجهات.
  - لا يُعاد تسمية كود منشور؛ يُضاف الجديد فقط.
  - توثيق الـ API بـ Scribe: `composer docs` يولّد `public/docs` (HTML وOpenAPI وPostman)، وجدول الأكواد فيه يُبنى من الـ enum تلقائيًا.
  - وثّق كل endpoint بـ docblock (`@group` و`@response`)، والعامة منها بـ `@unauthenticated`.

### المخرجات حسب الجمهور
| الجمهور | ما يحصل عليه |
|---|---|
| **الزبون** (Resources منفصلة) | سعر الجملة، و`available: true/false` للمتجر المختار ووحدة البيع فقط. **لا** كميات، ولا `internal_code`، ولا مكان التوفر، ولا تكلفة (`BR-10`, `AC-17`) |
| **المالك فقط** | `cost_price_usd` ورأس المال. لا يدخلان أي Resource آخر ولا أي PDF (`BR-11`, `AC-14`) |
| **عامل المستودع** | لا يحصل على أي رصيد |

- `available` = رصيد المتجر المختار ≥ `pieces_per_unit` للوحدة المختارة.
- المنتج `pricing_status = pending` أو المؤرشف لا يظهر في أي endpoint للتطبيق، ويُرفض في أي طلب أو فاتورة أو تسعيرة (`BR-13`, `BR-22`).

### التأكيد على البيع بلا رصيد (`INV-04`)
- يوجد endpoint فحص يرجع النواقص عند إضافة صنف للفاتورة.
- عند الإصدار، إن وُجد نقص في **محل** ولم يُرسل `confirm_negative_stock: true`، يُرجع الخادم `409 NEGATIVE_STOCK_CONFIRMATION_REQUIRED` مع قائمة الأصناف الناقصة.
- بعد التأكيد تصدر الفاتورة، ويُحفظ `negative_stock_approved = true`، وتُرجع الاستجابة **اقتراح طلب تزويد** بالنقص (`REQ-02`).
- النقص في **مستودع** يُرفض دائمًا بـ `422`، ولا يقبل تأكيدًا.

---

## 5. المخزون — قواعد التنفيذ

- **الكميات `INT` بالقطعة دائمًا** (`BR-01`). القطع = طرود × قطع الطرد + الفرط، والفرط الزائد يتحول إلى طرود.
- **كل تغيير على رصيد يمر عبر `StockService::move()`:**
  - تكتب الحركة مع `balance_after` وتحدّث الرصيد في **نفس الـ transaction**.
  - تُنشئ سطر الرصيد إن لم يوجد.
- **التزامن** (`NFR-05`):
  - `DB::transaction()` + `lockForUpdate()` على صفوف `stock_balances` المعنية.
  - **اقفل الصفوف دائمًا مرتبة حسب `(variant_id, location_id)`** لتجنب الـ deadlock.
  - في الفاتورة: اقفل `invoice_sequences` أولًا، ثم الأرصدة.
- **المستودع لا ينزل تحت الصفر.** يُفحص بعد القفل وليس قبله. يشمل ذلك النقل، وتنفيذ التزويد، وفاتورة المستودع، وإلغاء النقل (`INV-10`, `BR-04`, `TRF-07`).
- **المحل قد يصبح سالبًا بالفاتورة فقط** وبعد التأكيد (§4).
- **أنواع الحركة** ومن يكتبها:

  | النوع | يكتبه |
  |---|---|
  | `opening` | الرصيد الافتتاحي |
  | `container_in` | تأكيد الحاوية |
  | `transfer_out` / `transfer_in` | تأكيد النقل، في اللحظة نفسها |
  | `transfer_cancel` | إلغاء النقل، بحركتين |
  | `sale` | إصدار الفاتورة |
  | `invoice_edit` | تعديل الفاتورة، **بالفرق فقط** (`BIL-11`) |
  | `invoice_cancel` | إلغاء الفاتورة، يعيد كل الكميات |
  | `return` | المرتجع، إلى محل الفاتورة الأصلية فقط (`BR-23`) |
  | `stocktake_adjust` | الفرق بين العد ورصيد النظام **لحظة التأكيد** (`STK-06`) |

- **الطلب لا يلمس المخزون أبدًا** (`BR-02`, `ORD-07`).
- **تنبيهات بعد الـ commit** (ليس داخل الـ transaction)، عبر Job:
  - الحد الأدنى
  - الرصيد السالب في المحل
  - 10% من الحد الأدنى في المستودع
- `pieces_per_unit` يُقفل (`locked_at`) مع أول حركة للمنتج.
  - الاستثناء: المالك يصحّحه ما دام المنتج `pending` ولم يُبع منه شيء (`UNT-08`).
- الحاوية `draft` قابلة للتعديل، و`confirmed` لا تُعدَّل ولا تُحذف (`CNT-05`).
- **أمر سلامة** `php artisan stock:verify`: يقارن مجموع الحركات بالرصيد لكل (مقاس، موقع)، ويُجدول يوميًا.

---

## 6. الفاتورة — قواعد التنفيذ

### الإصدار
- **رقم الفاتورة:**
  - `invoice_sequences` سطر لكل (محل، سنة دمشق)، ويُقفل ويُزاد داخل transaction الإصدار.
  - الصيغة `sprintf('%02d%05d', $year % 100, $seq)`، مثل `2600001`.
  - مستقل لكل محل حتى لو اشترك محلان في سجل واحد (`BR-07`, `AC-09`, `AC-19`).
- **النسخ لحظة الإصدار** (`BR-05`, `BR-19`, `BR-21`):
  - `exchange_rate`، و`commercial_register_no`، و`tax_no`، و`financial_no`
  - لكل سطر: سعر الجملة، والإضافة، والسعر النهائي، و`pieces_per_unit`، والاسم، والمقاس، والوحدة، والمنشأ
- **ربط الزبون:** إن كانت الفاتورة من طلب، تُربط بالزبون الذي له نفس الهاتف في `customers`. إن لم يوجد يُقترح إنشاؤه، **ولا يُنشأ زبون مكرر أبدًا** (`BR-26`, `AC-30`).
- `order_id` فريد في `invoices`، فالطلب لا يتحول مرتين (`BR-15`).

### `InvoiceCalculator` — دالة نقية، بحساب عشري، حسب `BR-16`
1. `final_unit = wholesale + markup`. الإضافة نسبة من الجملة أو مبلغ للوحدة، وهي ≥ 0.
2. `line_total = qty × final_unit − line_discount`. حسم السطر مبلغ أو نسبة من `qty × final_unit`.
3. `− أسطر الحسم التوضيحية`.
4. `− حسم الفاتورة` (مبلغ أو نسبة). فرق تعديل الصافي يدويًا يُضاف إليه (`BIL-10`).
5. `+ الرصيد السابق` = `net_total`.

**فاتورة الدولار:**
- الأسعار بمنزلتين عشريتين.
- `net_total_syp = round(net × rate, -2)`. مثال: 170.00 × 15,100 = 2,567,000 (`AC-21`).

**فاتورة الليرة:**
- `wholesale_syp = round(usd × rate)` رقم صحيح.
- الإضافة بالليرة.
- الصافي يُقرَّب لأقرب 100.
- لا كلمة «دولار» في الـ PDF (`BIL-15`, `BIL-17`, `AC-22`).

**ما بعد الإصدار:**
- **التقارير بالدولار.** فاتورة الليرة تدخلها مقسومة على سعر صرفها المحفوظ (`RPT-08`).
- **المرتجع:** بالسعر النهائي بعد الحسومات موزعة بالتناسب، وبعملة الفاتورة الأصلية. مجموع المرتجع لكل سطر ≤ المباع ناقص ما أُرجع سابقًا (`RET-02`, `RET-04`, `BR-08`).

### التعديل والإلغاء
- للمالك، ولصاحب المحل على فواتير محله فقط.
- **السبب إلزامي**.
- يُحفظ سطر في `invoice_revisions` بالنسخة القديمة والجديدة.
- الفواتير لا تُحذف.

### `payment_status`
- للمتابعة فقط، ويمكن تغييره لعدة فواتير دفعة واحدة.
- **لا يوجد أي حقل لمبلغ مدفوع أو رصيد دين** (`CUS-08`).

---

## 7. المندوب دون إنترنت — عقد المزامنة

### `GET /v1/sync/catalog?since=<ts>`
- يُرجع: المنتجات والمقاسات والوحدات وأسعار الجملة وروابط الصور المصغرة المتغيرة منذ `since`، والمؤرشف كقائمة معرّفات محذوفة.
- مع `server_time` لمقارنة ساعة الجهاز (`OFL-07`).
- يحدّث `users.last_sync_at`.

### `POST /v1/sync/orders`
- يستقبل دفعة طلبات، لكل منها `client_uuid` و `device_created_at`.
- **idempotent:** `client_uuid` مكرر يُرجع نتيجة الطلب الموجود دون إنشاء جديد (`OFL-04`, `AC-03`).
- يُرجع نتيجة لكل `client_uuid` على حدة. فشل طلب واحد لا يُسقط الدفعة.

### محل اليوم
- يُحدَّد من `device_created_at` بتوقيت دمشق، **وليس من وقت الاستلام** (`OFL-05`):
  1. `schedule_exceptions` للتاريخ
  2. ثم `distribution_schedule` لليوم
- محل غير متوفر أو موقوف → `location_id = NULL` و`status = awaiting_distribution`، مع تنبيه للمالك (`SCH-04`, `AC-04`).

### الأسعار والتحقق
- أسعار طلب المندوب للمرجع فقط. السعر الملزم سعر الفاتورة عند التحويل (`OFL-06`).
- منتج تأرشف أو تغيّر سعره بعد إنشاء الطلب **يُقبل كما هو**، ويُعالج بين الأطراف خارج النظام.
- ارفض `device_created_at` في المستقبل بأكثر من هامش صغير (مثلًا 10 دقائق).
- قفل الـ 24 ساعة يفرضه التطبيق. **الخادم يسجّل `last_sync_at` فقط** ولا يرفض الطلبات القديمة.

---

## 8. قواعد عمل أخرى يطبّقها الخادم

### الطلبات (`ORD`, `BR-14`)
| من | ما يستطيعه |
|---|---|
| المندوب | يعدّل طلبه حتى حالة `ready` فقط |
| الزبون | يلغي طلبه في `awaiting_preparation` فقط |
| المالك والأدمن | إعادة التوزيع على محل آخر، وتُسجَّل في `order_status_history` |

### المواقع (`BR-12`)
- المحل غير المتوفر (`location_availability`) أو الموقوف:
  - لا يستقبل طلبات ولا نقلًا
  - لا يظهر في قائمة متاجر الزبون

### التزويد (`REQ`)
- يُوجَّه تلقائيًا إلى `supplying_warehouse_id` للموقع الطالب.
- مسؤول المستودع يحدد لكل سطر: `full` أو `partial` بكمية، أو `unavailable`.
- التأكيد ينشئ نقلًا بالمتوفر فقط، ويحدد الحالة النهائية: `fulfilled` أو `partially_fulfilled` أو `unavailable`.

### الأسعار (`PRC`)
- المالك فقط.
- كل تغيير يكتب `price_history`، والتعديل الجماعي يربط سطوره بـ `bulk_price_changes`.
- endpoint **معاينة** للتعديل الجماعي لا يحفظ شيئًا (`PRC-05`).
- التعديل الجماعي يشمل الأسعار الخاصة للوحدات.

### البحث (`NFR-07`)
- `products.search_text` نص مطبَّع يُحدَّث عند الحفظ: دون همزات (أ إ آ → ا، ى → ي، ة → ه) ودون تشكيل.
- طبّق التطبيع نفسه على نص البحث.
- البحث بالرمز الداخلي للمستخدمين الداخليين فقط.

### الحذف (`BR-06`)
- لا حذف نهائي للمستندات المالية والمخزنية. لا `SoftDeletes` عليها.
- الإلغاء حالة + سبب + مستخدم + وقت.

### سجل العمليات (`BR-18`, `NFR-10`)
- كل تغيير في سعر أو رصيد أو فاتورة أو سعر صرف أو حساب يكتب في `audit_logs` عبر `AuditLogger`.
- لا endpoint يعدّل السجل أو يحذفه.

### الإشعارات
- فقط `NTF-01` – `NTF-07`، وتُرسل عبر الطابور بـ Firebase Cloud Messaging.
- `device_tokens.token` هو **رمز FCM الأصلي للجهاز**، وليس رمز Expo. يحصل عليه التطبيق بـ `getDevicePushTokenAsync()`، ويُبلَّغ فريق الموبايل بذلك.
- الرمز الذي يرد عليه FCM بأنه غير صالح (`UNREGISTERED` أو `INVALID_ARGUMENT`) يُحذف من `device_tokens` تلقائيًا.
- ملف حساب خدمة Firebase (service account JSON) سرّ: يُقرأ من مسار في `.env`، ولا يُرفع إلى المستودع.
- **لا بيانات شخصية في نص Push.**
- `NTF-07` (منتج بانتظار التسعير) تنبيه داخل اللوحة فقط، دون Push.

### ملفات PDF
- كلها من الخادم (`PDF-01`):
  - الفاتورة A5 حسب نموذج القسم 13، دون إظهار إضافة المفرق
  - المرتجع
  - مستند النقل بقيمة الجملة
  - تقرير الجرد
  - كشف الزبون
  - التسعيرات بالعربية أو الإنجليزية أو كليهما، وبالدولار أو الليرة
- الهدف أقل من ثانيتين للفاتورة (`NFR-02`).
- الزبون لا يصدّر أي PDF (`PDF-03`).

### الصور
- عند الرفع: ضغط + thumbnail (`CAT-08`).

### النسخ الاحتياطي (`NFR-06`)
- مجدول الساعة 12:00 و18:00 بتوقيت دمشق، وقبل كل نشر.
- الاحتفاظ: 14 يومًا + نسخة أسبوعية لمدة شهرين.
- نسخة مشفرة خارج الخادم.
- endpoint للمالك لتنزيل نسخة مشفرة.

---

## 9. قاعدة البيانات

- نقطة البداية `docs/bahsas-schema-v1.0.sql`، وهو **مرجع وليس عقدًا ملزمًا**. الـ migrations الأولى مطابقة له، ويجوز تغيير المخطط إذا احتاجت ميزة ذلك.
- أي تغيير في المخطط:
  - migration جديدة (لا تعدّل migration منشورة)
  - سبب التغيير ورقم المتطلب في الـ migration ورسالة الـ commit
  - تحديث ملف المخطط ليبقى مطابقًا للـ migrations
  - ذكر التغيير في الـ PR، وإبلاغ فريق الواجهات إن مسّ شكل الـ API
  - إن كان التغيير ناتجًا عن متطلب غير محسوم: اسأل أولًا
- **Seeders:**
  - الوحدات: قطعة، علبة، دزينة، طرد
  - السجلات التجارية: 69375، و94539، و85366
  - المحلات الأربعة: مناخلية 1 و2 و3، وزقاق الجن، بعناوينها وهواتفها من القسم 13
  - المستودع المركزي
  - حساب المالك
  - سطر `settings`
- **Enums:** قيم PHP backed enums تطابق قيم ENUM في القاعدة، ولا تُكتب أي قيمة حالة كنص حرّ في الكود.

---

## 10. الاختبارات

- **كل قاعدة `BR-01` – `BR-27` لها اختبار Feature.**
- **كل سيناريو قبول `AC-01` – `AC-30`** يخص الخادم له اختبار برقمه، مثل `test_AC09_concurrent_invoices_get_distinct_sequential_numbers`.
- **`InvoiceCalculator`:** اختبارات Unit بأمثلة الوثيقة (`AC-08`, `AC-21`, `AC-22`, `AC-25`) وحالات التقريب.
- **التزامن:** اختبار يصدر فاتورتين في اللحظة نفسها لنفس المحل، واختبار نقلين متزامنين من مستودع رصيده لا يكفي إلا لواحد.
- **الصلاحيات:** لكل endpoint اختبار بدور غير مسموح يتوقع `403`، واختبار بموقع آخر يتوقع `403` أو `404`.
- **Clerk وFirebase:** يُستبدلان بـ fake في الاختبارات. لا اتصال حقيقي بخدمة خارجية.
- أي تغيير في المخزون أو الفواتير أو الأسعار أو الصلاحيات **لا يُدمج دون اختبار ناجح**.

---

## 11. خارج النطاق — لا تبنِه في الـ API

إذا طُلب أي بند من هذه القائمة، نبّه أنه خارج النطاق (القسم 10 من الوثيقة):

- الدفعات والديون والصندوق
- الدفع الإلكتروني
- عملات أخرى، وجلب سعر الصرف آليًا
- التوصيل والتتبع
- حجز المخزون عند الطلب
- استيراد المنتجات من ملف
- الباركود
- أكثر من مستوى سعر، أو سعر لكل زبون
- دمج الزبائن آليًا
- جدول توزيع لكل مندوب
- إشعارات غير `NTF`
- SMS وواتساب الآلي وOTP على الهاتف
- الدخول الاجتماعي والتحقق بخطوتين
- تقارير غير `RPT`
- أدوار إضافية
- endpoints لاستيراد Excel من الموبايل

---

## 12. طريقة العمل

- **قبل أي ميزة:**
  1. حدد أرقام المتطلبات والقواعد التي تخصها، واقرأها من الوثيقة
  2. راجع مصفوفة الصلاحيات
  3. اكتب الاختبار مع الكود
- **إذا لم تحسم الوثيقة نقطة:** توقف واسأل، ولا تخترع سلوكًا. البنود الموسومة «مقترح» تُطبَّق كما هي (القسم 14 من الوثيقة).
- **نقاط مفتوحة معروفة:**
  - صيغة ترقيم المرتجعات والنقل والتزويد والطلبات. حاليًا رقم تسلسلي عام لكل نوع
  - مكتبة PDF
- **قبل كل commit:** `composer check` (Pint بوضع الفحص، ثم Larastan، ثم Pest) يجب أن ينجح. `composer lint` يصلح التنسيق.
- **رسائل الـ commit:** بأرقام المتطلبات، مثل `feat(invoices): per-shop yearly numbering [BIL-07, BR-07]`.
- **تغيير شكل endpoint:** يُوثَّق ويُبلَّغ به فريق الواجهات.
- **لا ترفع أسرارًا:** `.env`، ومفاتيح Clerk، وملف حساب خدمة Firebase، وبيانات الخادم والنسخ الاحتياطي.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
