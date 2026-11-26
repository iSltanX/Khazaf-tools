<p align="center">
  <img src=".github/banner.png" width="772" alt="بانر Mizan Tools: كتل صادقة لمتاجر WooCommerce">
</p>

<h1 align="center">Mizan Tools · أدوات ميزان</h1>

<p align="center">
  إضافة مجانية لمتاجر WooCommerce، رفيقة قالب ميزان، وتعمل مع أي قالب كتل:<br>
  ستّ كتل صغيرة يطلبها كل متجر، بلا عدّادات مزيفة ولا أرقام تُكتب مرتين.
</p>

<p align="center">
  <a href="https://bysltan.com/themes/mizan-tools">صفحة الإضافة</a> ·
  <a href="LICENSE">الرخصة: GPLv2 أو أحدث</a> ·
  الإصدار 0.1.0
</p>

> [!NOTE]
> هذا مستودع خاص. وهذا الملف ومجلدا `.github/` و`tools/` لا تدخل حزمة الإضافة، فهي مستبعدة بـ`export-ignore` في `.gitattributes`.

## المزايا

**الكتل الست**

| الكتلة | ما تفعله |
|---|---|
| التقدّم نحو الشحن المجاني | تقرأ حدّ الشحن المجاني من إعدادات الشحن الفعلية، وتتحدّث وحدها حين تتغيّر السلة |
| وعد التوصيل | سطرٌ يكتبه صاحب المتجر عن مواعيد التوصيل أو الاستلام، بلا عدّاد تنازلي |
| زر واتساب | رابط إلى محادثة على wa.me، ولا يحمّل شيئًا من واتساب في الموقع |
| سطر الثقة | السجل التجاري والرقم الضريبي، ورابط التحقّق إن أضافه صاحب المتجر |
| شريط «أضف إلى السلة» الثابت | في الجوال يُبقي السعر والزر أسفل الشاشة، بنموذج الصفحة نفسه |
| زر الوضع الداكن | ينقل الموقع إلى نسخة الأسلوب الداكنة في القالب، ويحفظ الاختيار في متصفح الزائر |

- **رمز الريال الجديد:** خيار في WooCommerce ← الإعدادات ← عام، مطفأ حتى تفعّله. يعرض المحرف U+20C1 بخط جهاز الزائر، ولا يحمل ملفًا من ملفات ساما.
- **نمطان جاهزان:** «الشحن والتوصيل والمساعدة» و«بيانات المنشأة والوضع الداكن».
- **مع أي قالب كتل:** الكتل تأخذ ألوانها ومقاساتها من رموز القالب النشط (`--wp--preset--*`).
- **بلا تتبّع:** لا اتصال بمواقع أخرى، ولا جمع لبيانات الزوار.
- **تعطيلها آمن:** الكتل تُرسم في الخادم، فإن عطّلتَ الإضافة اختفت من واجهة المتجر بلا أخطاء.

## المتطلبات

| المتطلب | الإصدار |
|---|---|
| ووردبريس | 7.1 أو أحدث |
| WooCommerce | 11.3 أو أحدث، والإضافة تتطلّبه (`Requires Plugins`) |
| PHP | 7.4 أو أحدث |
| القالب | أي قالب كتل، وميزان أقربها إليها |

## بنية المجلدات

| المسار | ما فيه |
|---|---|
| `mizan-tools.php` | ترويسة الإضافة، والثابت `MIZAN_TOOLS_VERSION`، وتحميل ملفات `includes/` |
| `includes/blocks.php` | تسجيل الكتل من مجلداتها |
| `includes/free-shipping.php` | حدّ الشحن المجاني من مناطق الشحن، والمسار `mizan-tools/v1/free-shipping` |
| `includes/color-scheme.php` | الوضع الداكن لزر التبديل |
| `includes/currency.php` | رمز الريال الجديد، مطفأ افتراضيًا |
| `includes/settings.php` | الإعداد الوحيد `mizan_tools_settings` وخانته في إعدادات WooCommerce |
| `includes/patterns.php` | النمطان الجاهزان |
| `includes/i18n.php` | الترجمة المضمّنة حين لا توجد حزمة لغة |
| `blocks/<الكتلة>/` | `block.json`، و`index.js` للمحرر، و`render.php` للرسم في الخادم، و`style.css`، و`view.js` في الواجهة حيث يلزم، وملفات `*.asset.php` |
| `assets/css/common.css` | ما تشترك فيه الكتل كلها |
| `languages/` | `mizan-tools.pot`، والترجمة العربية `.po` و`.mo`، وملفات JSON لنصوص السكربتات |
| `uninstall.php` | يحذف الإعداد عند حذف الإضافة، في كل مواقع الشبكة |
| `readme.txt` | ملف الإضافة في دليل WordPress.org |
| `tools/` | أدوات التطوير، خارج الحزمة |
| `.github/` | صورة هذا الملف، خارج الحزمة |

لا خطوة بناء: سكربتات الكتل مكتوبة بـJavaScript مباشرة على `wp.blocks` و`wp.element`، وتحديث ملفات `*.asset.php` يدوي.

## التغليف

الحزمة تُبنى من آخر إيداع وحده، فأودِع كل تعديل قبلها.

```bash
mkdir -p /Volumes/iSltanXx/Projects/WordPress/almajlis/dist
```

```bash
git -C /Volumes/iSltanXx/Projects/WordPress/almajlis/wp-content/plugins/mizan-tools archive --format=zip --prefix=mizan-tools/ -o /Volumes/iSltanXx/Projects/WordPress/almajlis/dist/mizan-tools.zip HEAD
```

ثم تحقّق، وهذا الأمر يجب ألا يُخرج شيئًا:

```bash
unzip -l /Volumes/iSltanXx/Projects/WordPress/almajlis/dist/mizan-tools.zip | grep -E '/\.|README.md|\.DS_Store|\.po~|\.l10n\.php|/tools/'
```

- البادئة `mizan-tools/` تساوي اسم الإضافة في الدليل حرفيًا.
- ما يُستبعد من الحزمة محدّد في `.gitattributes` بـ`export-ignore`، ومنه `.github/` و`tools/` وهذا الملف.
- أصول صفحة الدليل (البانر والأيقونة واللقطات) تُرفع إلى `assets/` في SVN، ولا تدخل الحزمة. ونسخة البانر في `.github/` لهذا الملف وحده.

## الإصدار

ارفع الرقم في هذه الأماكن كلها:

1. `Version` في ترويسة `mizan-tools.php`.
2. الثابت `MIZAN_TOOLS_VERSION` في الملف نفسه.
3. `Stable tag` في `readme.txt`، وسطر جديد في `== Changelog ==`.
4. `version` في كل `blocks/*/block.json`.
5. `version` في كل ملف `*.asset.php`.
6. `Tested up to` و`WC tested up to` مع كل إصدار رئيسي من ووردبريس وWooCommerce.

ثم تحقّق من تطابقها، فالأداة تطبع كل قيمة وتخرج بخطأ إن اختلفت واحدة:

```bash
php tools/check-versions.php
```

ثم أودِع الإصدار، وضع عليه وسمًا مشروحًا، وادفعهما معًا:

```bash
git commit -am "Release 1.0.0"
```

```bash
git tag -a v1.0.0 -m "Release 1.0.0"
```

```bash
git push --follow-tags
```

- **الوسم مشروح (`-a`)** لأنه يحمل كاتبه وتاريخه ورسالته، و`--follow-tags` لا يدفع إلا الوسوم المشروحة.
- لا `git push --force` أبدًا.
- بعد قبول الإضافة، يكون الإصدار في SVN بهذا الترتيب وفي التزام واحد:
  1. تحديث `trunk`.
  2. `svn cp trunk tags/X.Y.Z`.
  3. تغيير `Stable tag`.

## الترجمة

- نصوص الإضافة بالإنجليزية، ونطاقها `mizan-tools`.
- الترجمة المضمّنة في `languages/` تُستعمل حين لا توجد حزمة لغة، وحزمة translate.wordpress.org تتقدّم عليها دائمًا (`includes/i18n.php`).
- شغّل الأوامر من جذر موقع «مجلس» في WordPress Studio:

```bash
cd /Volumes/iSltanXx/Projects/WordPress/almajlis
```

1. حدّث قالب النصوص بعد أي نص جديد، في PHP أو JavaScript أو `block.json`:

```bash
studio wp i18n make-pot wp-content/plugins/mizan-tools wp-content/plugins/mizan-tools/languages/mizan-tools.pot --domain=mizan-tools --exclude=tools
```

2. ترجم الجديد في `languages/mizan-tools-ar.po`.
3. ولِّد `.mo`:

```bash
studio wp i18n make-mo wp-content/plugins/mizan-tools/languages
```

4. ولِّد ملفات JSON لنصوص سكربتات الكتل، مع إبقائها في `.po`:

```bash
studio wp i18n make-json wp-content/plugins/mizan-tools/languages --no-purge
```

## الفحوص

**Plugin Check**، أداة فريق مراجعة الإضافات في WordPress.org:

```bash
studio wp plugin check mizan-tools
```

وقبل كل إصدار أيضًا:

- `php tools/check-versions.php` كما في «الإصدار».
- أمر التحقق من الحزمة كما في «التغليف».
- تجربة الكتل الست في السلة الجانبية والسلة والدفع وصفحة المنتج، مع قالب ميزان ومع Twenty Twenty-Five، بلوحة المفاتيح وبالفاتح والداكن.

## الرخصة

Mizan Tools, Copyright 2026 Sultan. تُوزَّع بشروط رخصة GNU العمومية، الإصدار الثاني أو أي إصدار لاحق (`LICENSE`). وأيقونات الكتل من عمل سلطان بالرخصة نفسها. ورمز الريال من تصميم البنك المركزي السعودي (ساما)، والإضافة لا تحمل ملفاته، وتعرضه بالمحرف U+20C1 من معيار يونيكود 17.0.
