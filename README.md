<div dir="rtl">

<p align="center">
  <img src=".github/banner.png" width="772" alt="Khazaf Tools: اعرض للمشتري كم بقي على الشحن المجاني. وبجوار العبارة رسم لشريط تقدّم.">
</p>

<h1 align="center">Khazaf Tools</h1>

<p align="center">
  إضافة مجانية لمتاجر WooCommerce: ست كتل وثلاثة خيارات.<br>
  يرى المشتري كم بقي على الشحن المجاني، ويقرأ ما تكتبه عن مواعيد التوصيل، ويفتح محادثة مع متجرك في واتساب بضغطة.
</p>

<p align="center">
  <a href="https://bysltan.com/themes/khazaf-tools">صفحة الإضافة</a> ·
  <a href="#english">English</a> ·
  <a href="LICENSE">الرخصة: GPLv2 أو أحدث</a> ·
  الإصدار 1.1.0
</p>

رفيقة قالب [«خزف»](https://bysltan.com/themes/khazaf). صُمّمت للقوالب الكتلية، وجُرّبت مع «خزف» وTwenty Twenty-Five. وكتلها تأخذ ألوانها ومقاساتها من رموز القالب النشط (`--wp--preset--*`).

## ما تفعله

**ست كتل**

| الكتلة | ما تفعله |
|---|---|
| شريط الشحن المجاني | يقرأ الحدّ من طريقة «شحن مجاني» في منطقة الشحن التي تطابق عنوان المشتري، ويتحدّث حين تتغيّر السلة. وإن كان في المنطقة أكثر من طريقة، يتبع ما يبلغه المشتري بأقل مبلغ يضيفه، محسوبًا كما تحسبه كل طريقة: قبل الخصم أو بعده. وحين يمنح WooCommerce الشحن المجاني بقسيمة يقول إن الطلب يستحقه. والمتبقي يُقرَّب إلى أعلى، فلا يظهر «أضف 0.00» |
| وعد التوصيل | سطر تكتبه أنت عن مدة التوصيل أو الاستلام. يُخفى افتراضيًّا في صفحة المنتج النافد أو المطلوب مسبقًا، والمنتج ذو الخيارات لا يُعدّ كذلك إلا إن لم يبقَ فيه خيار متوفّر |
| زر واتساب | رابط يفتح للمشتري محادثة مع رقم متجرك على wa.me، ومعها رسالة جاهزة إن كتبتها، بأسطرها كما كتبتها. ويقبل الرقم بالأرقام الهندية (٠٥…)، وبالصيغة المحلية لبلد متجرك التي تبدأ بصفر (05…) أو بلا الصفر (5…)، وبصفر بعد رمز الدولة. ويعرض المحرر الرقم الذي يفتحه الزر. لا يُحمَّل من واتساب شيء في موقعك |
| بيانات المنشأة | رقم السجل التجاري والرقم الضريبي، ورابط التحقق إن كتبته. ولا يظهر شيء قبل أن تكتب رقمًا |
| شريط الإضافة إلى السلة الثابت | في الجوال يُبقي السعر والزر أسفل الشاشة، ويعمل بنموذج الصفحة نفسه. وفي المنتج ذي الخيارات ينقل زرُّه المشتري إلى الخيارات في الصفحة، فإذا اختار منها ما يمكن شراؤه صار زرَّ «إضافة إلى السلة» وأضافه |
| زر الوضع الداكن | ينقل الموقع إلى نسخة الأسلوب الداكنة في قالبك، ويحفظ الاختيار في متصفح الزائر وحده. وإن كان الزر في جزء من القالب كالترويسة، بقي الاختيار في كل صفحة، ومنها صفحة لا زر فيها |

**ثلاثة خيارات، كلٌّ منها مطفأ حتى تفعّله**

- **رمز الريال الجديد** (WooCommerce ← الإعدادات ← عام). يطبع المحرف U+20C1 بخط جهاز الزائر، يسار الرقم وبينهما مسافة، في واجهة المتجر وحدها. لوحة التحكم والبريد وREST API (wc/v3) تبقى برمز WooCommerce.
- **البحث العربي** (WooCommerce ← الإعدادات ← المنتجات). من يكتب «دلة» يجد «دلّة»: يتجاهل التشكيل والتطويل، ويوحّد صور الألف، والياء والألف المقصورة، والتاء المربوطة والهاء.
- **خصم المنتجات ذات الخيارات** (المكان نفسه). بدل نطاق سعر بلا السعر قبل الخصم، يعرض «من» وسعر أرخص خيار متوفّر أو مطلوب مسبقًا، وبجانبه سعر ذلك الخيار نفسه قبل الخصم مشطوبًا، وتأخذ شارة الخصم نسبته.

**ثلاثة أنماط:** «الشحن والتوصيل والمساعدة»، و«بيانات المنشأة في التذييل»، و«بيانات المنشأة والوضع الداكن».

## ما لا تفعله

- **لا تتتبّع ولا تتصل بموقع آخر، ولا تضع ملفات تعريف الارتباط.** اختيار الوضع الداكن في `localStorage` متصفح الزائر. وWooCommerce نفسه يضع ملفات تعريف الارتباط للسلة والجلسة ولميزة «إسناد الطلبات».
- **لا تحمل ملفًا من ملفات رمز الريال.** الجهاز الذي لا تعرف خطوطه المحرف يعرض مربعًا. وفي السلة وإتمام الطلب لا ينطق قارئ الشاشة «ريال» إلا إن عرف المحرف.
- **بحثها لا يشمل Store API**، ولا يبني فهرسًا، فيقارن النصوص وقت البحث نفسه. فإن كان في متجرك منتجات كثيرة فجرّبه على نسخة من بيانات متجرك قبل تفعيله.
- **خارج نطاقها:** وعد التوصيل بحسب المنطقة، وتاريخ نهاية العرض، ورقم ترخيص التخفيضات، والعنوان الوطني، و«أبلغني عند التوفر».
- **لا صفحة إعدادات ولا إشعارات.**

## المتطلبات والتثبيت

| المتطلب | الإصدار |
|---|---|
| ووردبريس | 7.1 أو أحدث |
| WooCommerce | 11.3 أو أحدث، والإضافة تتطلّبه (`Requires Plugins`) |
| PHP | 7.4 أو أحدث |
| القالب | قالب كتلي |

1. نزّل الحزمة من صفحة الإصدارات في هذا المستودع، أو ابنِها كما في «التغليف» أدناه.
2. في لوحة ووردبريس: إضافات ← «إضافة إضافة» ← «رفع إضافة»، ثم «التثبيت الآن»، ثم «تفعيل الإضافة».
3. في محرر الموقع أدرج الكتل حيث تريد. وأماكنها المقترحة في قسم Installation من `readme.txt`.

## للمطوّرين

### بنية المجلدات

| المسار | ما فيه |
|---|---|
| `khazaf-tools.php` | ترويسة الإضافة، والثابت `KHAZAF_TOOLS_VERSION`، وتحميل ملفات `includes/` |
| `includes/blocks.php` | تسجيل الكتل من مجلداتها، وبيانات المحرر |
| `includes/free-shipping.php` | حدّ الشحن المجاني من مناطق الشحن، والمسار `khazaf-tools/v1/free-shipping` |
| `includes/currency.php` | رمز الريال: أين يظهر، وموضعه، ونطقه |
| `includes/whatsapp.php` | قراءة رقم واتساب. ودالتها لها مرآة في `blocks/whatsapp-button/index.js` |
| `includes/search.php` | البحث العربي |
| `includes/variable-discount.php` | خصم المنتجات ذات الخيارات |
| `includes/color-scheme.php` | متغيرات الوضع الداكن من نسخة أسلوب القالب |
| `includes/settings.php` | الخيارات الثلاثة، وكلها في خيار واحد `khazaf_tools_settings` |
| `includes/patterns.php` | الأنماط الثلاثة |
| `includes/i18n.php` | الترجمة المضمّنة حين لا توجد حزمة لغة |
| `blocks/<name>/` | لكل كتلة: `block.json` وسكربت المحرر و`render.php` وتنسيقها، وسكربت الواجهة إن احتاجت |
| `languages/` | `khazaf-tools.pot` والعربية: `po` و`mo` وستة ملفات JSON لسكربتات المحرر |
| `uninstall.php` | يحذف خيار الإضافة عند حذفها |
| `tools/` | أدوات التطوير. لا تدخل الحزمة |

لا خطوة بناء: سكربتات الكتل تُكتب مباشرة بلا JSX ولا حزم.

### الترجمة

نصوص الشيفرة بالإنجليزية، ونطاقها `khazaf-tools`. بعد أي نص جديد، من جذر موقع ووردبريس فيه [WP-CLI](https://wp-cli.org/):

```bash
wp i18n make-pot wp-content/plugins/khazaf-tools wp-content/plugins/khazaf-tools/languages/khazaf-tools.pot --domain=khazaf-tools --exclude=tools
```

```bash
msgmerge --update --no-wrap --no-fuzzy-matching wp-content/plugins/khazaf-tools/languages/khazaf-tools-ar.po wp-content/plugins/khazaf-tools/languages/khazaf-tools.pot
```

ترجم الجديد في `khazaf-tools-ar.po`، ثم:

```bash
wp i18n make-mo wp-content/plugins/khazaf-tools/languages
```

```bash
wp i18n make-json wp-content/plugins/khazaf-tools/languages --no-purge
```

`--no-purge` لازم: بدونه تُحذف نصوص السكربتات من ملف `po`.

### الفحوص

```bash
php tools/check-versions.php
```

يطابق رقم الإصدار في كل مواضعه، ومنها `block.json` وملفات `*.asset.php`.

```bash
wp eval-file wp-content/plugins/khazaf-tools/tools/run-tests.php
```

يشغّل اختبارات المنطق على متجر يعمل: قرار الشحن المجاني مقابل قرار WooCommerce نفسه، ورمز الريال في سياقاته، وقراءة رقم واتساب، والبحث العربي، وخصم المنتجات ذات الخيارات. رأس الملف يشرح ما يحتاجه.

وشغّله مرة ثانية وWooCommerce معطّل والإضافة مفعّلة: يفحص حينها شيئًا واحدًا، أن الإضافة تصمت ولا تكسر صفحة حين يغيب WooCommerce.

ثم [Plugin Check](https://wordpress.org/plugins/plugin-check/) على الحزمة، والمطلوب صفر أخطاء.

### التغليف

الحزمة تُبنى من آخر التزام وحده. من جذر المستودع:

```bash
git archive --format=zip --prefix=khazaf-tools/ -o ../khazaf-tools.zip HEAD
```

ثم تحقّق، وهذا الأمر يجب ألا يُخرج شيئًا:

```bash
unzip -l ../khazaf-tools.zip | grep -E '/\.|README\.md|SECURITY\.md|AGENTS\.md|CLAUDE\.md|\.DS_Store|\.po~|/tools/'
```

### الإصدار

الرقم يُرفع في: ترويسة `khazaf-tools.php` والثابت `KHAZAF_TOOLS_VERSION`، و`Stable tag` وسجل التغييرات في `readme.txt`، وكل `block.json` و`*.asset.php`، و`Project-Id-Version` في ملفَي الترجمة، وسطر الإصدار في رأس هذا الملف. و`php tools/check-versions.php` يفحصها كلها.

## الرخصة والاعتمادات

Khazaf Tools WordPress Plugin, Copyright 2026 Sultan. تُوزَّع بشروط رخصة GNU العمومية، الإصدار الثاني أو أي إصدار لاحق ([LICENSE](LICENSE)).

- الأيقونات من عمل سلطان، بترخيص GPLv2 أو أحدث.
- رمز الريال السعودي من تصميم البنك المركزي السعودي. الإضافة لا تحمل أيًّا من ملفاته، وتطبع محرف يونيكود U+20C1 بخط جهاز الزائر.

صمّمها وطوّرها [سلطان](https://bysltan.com/themes).

</div>

---

<h1 align="center" id="english">Khazaf Tools</h1>

<p align="center">
  A free plugin for WooCommerce stores: six blocks and three options.<br>
  Shoppers see how much more they need for free shipping, read what you write about delivery times, and open a WhatsApp chat with your store in one tap.
</p>

<p align="center">
  <a href="https://bysltan.com/themes/khazaf-tools?lang=en">Plugin page</a> ·
  <a href="LICENSE">License: GPLv2 or later</a> ·
  Version 1.1.0
</p>

The companion of the [Khazaf Store](https://bysltan.com/themes/khazaf?lang=en) theme. Built for block themes, and tested with Khazaf Store and Twenty Twenty-Five. Its blocks take their colors and sizes from the active theme's presets (`--wp--preset--*`).

## What it does

**Six blocks**

| Block | What it does |
|---|---|
| Free Shipping Progress | Reads the threshold from the “Free shipping” method of the shipping zone that matches the shopper's address, and updates when the cart changes. When the zone has more than one, it follows the one the shopper reaches with the smallest amount added, counting the cart as each method does: before or after coupon discounts. When WooCommerce gives free shipping through a coupon, it says the order qualifies. What is left is rounded up, so it never says “Add 0.00” |
| Delivery Promise | A line you write about delivery times or pickup. Hidden by default on the page of a product that is out of stock or on backorder; a product with options counts as such only when none of its options is in stock |
| WhatsApp Button | A link that opens a chat with your store's number on wa.me for the shopper, with a prefilled message if you write one, its line breaks kept. The number can be typed with Arabic-Indic digits, in the local form of your store's country starting with 0 (05…) or without it (5…), or with a zero left in after the country code. The editor shows the number the button opens. Nothing from WhatsApp loads on your site |
| Business Details | Your commercial registration and VAT numbers, and a verification link if you type one. Nothing shows before you type a number |
| Sticky Add to Cart | On phones, keeps the price and the button at the bottom of the screen, and works through the page's own form. For a product with options, its button takes the shopper to the options on the page; once those chosen can be bought, it reads Add to cart and adds the product |
| Dark Mode Toggle | Switches the site to your theme's dark style variation, and keeps the choice in the visitor's browser only. With the toggle in a template part such as the header, the choice holds on every page, including pages without the toggle |

**Three options, each off until you turn it on**

- **The new Saudi riyal symbol** (WooCommerce → Settings → General). Prints the character U+20C1 in the visitor's own font, to the left of the number with a space, on the storefront only. The dashboard, emails and the REST API (wc/v3) keep the WooCommerce symbol.
- **Arabic search** (WooCommerce → Settings → Products). A shopper who types «دلة» finds «دلّة»: it ignores diacritics and the tatweel, and treats the alef forms as one, yeh and alef maqsura as one, teh marbuta and heh as one.
- **Discounts on products with options** (same place). Instead of a price range with no regular price, the product shows “From” and the price of its cheapest option in stock or on backorder, with that same option's regular price struck through, and the sale badge takes that option's discount.

**Three patterns:** “Shipping, delivery and help”, “Business details in the footer”, and “Business details and dark mode”.

## What it does not do

- **It does not track, contact another site, or set a cookie.** The dark mode choice lives in the visitor's `localStorage`. WooCommerce itself sets cookies for the cart, the session and its Order Attribution feature.
- **It bundles no file of the riyal symbol.** A device whose fonts lack the character shows a box. In the cart and checkout, a screen reader says “Riyal” only if it already knows the character.
- **Its search does not cover the Store API**, and builds no index: it compares the text at search time, so with a large catalog, try it on a copy of your store's data before turning it on.
- **Outside its scope:** a delivery promise per zone, the end date of a sale, the sale license number, the national address, and “notify me when available”.
- **No settings page and no notices.**

## Requirements and installation

| Requirement | Version |
|---|---|
| WordPress | 7.1 or later |
| WooCommerce | 11.3 or later; the plugin requires it (`Requires Plugins`) |
| PHP | 7.4 or later |
| Theme | A block theme |

1. Download the package from this repository's releases, or build it as described under Packaging.
2. In WordPress: Plugins → Add Plugin → Upload Plugin, then Install Now, then Activate Plugin.
3. In the Site Editor, insert the blocks where you want them. Suggested places are in the Installation section of `readme.txt`.

## For developers

### Folders

| Path | What is in it |
|---|---|
| `khazaf-tools.php` | The plugin header, the `KHAZAF_TOOLS_VERSION` constant, and the `includes/` loader |
| `includes/blocks.php` | Registers the blocks from their folders; data for the editor |
| `includes/free-shipping.php` | The free-shipping threshold from the shipping zones, and the `khazaf-tools/v1/free-shipping` route |
| `includes/currency.php` | The riyal symbol: where it shows, its position, how it is spoken |
| `includes/whatsapp.php` | Reads the WhatsApp number. Mirrored in `blocks/whatsapp-button/index.js` |
| `includes/search.php` | Arabic search |
| `includes/variable-discount.php` | Discounts on products with options |
| `includes/color-scheme.php` | Dark mode variables from the theme's style variation |
| `includes/settings.php` | The three options, all in one option, `khazaf_tools_settings` |
| `includes/patterns.php` | The three patterns |
| `includes/i18n.php` | The bundled translation, used when no language pack exists |
| `blocks/<name>/` | Per block: `block.json`, the editor script, `render.php`, its styles, and a view script where needed |
| `languages/` | `khazaf-tools.pot` and the Arabic `po`, `mo` and six JSON files for the editor scripts |
| `uninstall.php` | Deletes the plugin's option when the plugin is deleted |
| `tools/` | Development tools. Not in the package |

There is no build step: block scripts are written directly, without JSX or bundling.

### Translation

Source strings are in English, in the `khazaf-tools` text domain. After any new string, from the root of a WordPress site with [WP-CLI](https://wp-cli.org/):

```bash
wp i18n make-pot wp-content/plugins/khazaf-tools wp-content/plugins/khazaf-tools/languages/khazaf-tools.pot --domain=khazaf-tools --exclude=tools
```

```bash
msgmerge --update --no-wrap --no-fuzzy-matching wp-content/plugins/khazaf-tools/languages/khazaf-tools-ar.po wp-content/plugins/khazaf-tools/languages/khazaf-tools.pot
```

Translate what is new in `khazaf-tools-ar.po`, then:

```bash
wp i18n make-mo wp-content/plugins/khazaf-tools/languages
```

```bash
wp i18n make-json wp-content/plugins/khazaf-tools/languages --no-purge
```

`--no-purge` matters: without it the script strings are removed from the `po` file.

### Checks

```bash
php tools/check-versions.php
```

It compares the version number in every place it is written, including each `block.json` and `*.asset.php`.

```bash
wp eval-file wp-content/plugins/khazaf-tools/tools/run-tests.php
```

It runs the logic tests on a running store: the free-shipping decision against WooCommerce's own, the riyal symbol in its contexts, the reading of WhatsApp numbers, Arabic search, and discounts on products with options. The top of the file says what it needs.

Run it a second time with WooCommerce deactivated and the plugin still active: it then checks one thing, that the plugin stays silent and breaks no page when WooCommerce is not there.

Then [Plugin Check](https://wordpress.org/plugins/plugin-check/) on the package: zero errors.

### Packaging

The package is built from the last commit only. From the repository root:

```bash
git archive --format=zip --prefix=khazaf-tools/ -o ../khazaf-tools.zip HEAD
```

Then check it; this command must print nothing:

```bash
unzip -l ../khazaf-tools.zip | grep -E '/\.|README\.md|SECURITY\.md|AGENTS\.md|CLAUDE\.md|\.DS_Store|\.po~|/tools/'
```

### Releasing

The number is raised in: the header of `khazaf-tools.php` and the `KHAZAF_TOOLS_VERSION` constant, `Stable tag` and the changelog in `readme.txt`, every `block.json` and `*.asset.php`, `Project-Id-Version` in the two translation files, and the version line at the top of this file. `php tools/check-versions.php` checks them all.

## License and credits

Khazaf Tools WordPress Plugin, Copyright 2026 Sultan. Distributed under the GNU General Public License, version 2 or any later version ([LICENSE](LICENSE)).

- The icons are Sultan's work, under GPLv2 or later.
- The Saudi riyal symbol was designed by the Saudi Central Bank. The plugin bundles none of its files and prints the Unicode character U+20C1 in the visitor's own font.

Designed and developed by [Sultan](https://bysltan.com/themes?lang=en).
