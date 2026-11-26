# Mizan Tools

إضافة مجانية لمتاجر WooCommerce: ست كتل صادقة (الشحن المجاني، ووعد التوصيل، وواتساب، وسطر الثقة، وشريط الشراء الثابت، والوضع الداكن)، ورمز الريال الجديد بالمحرف U+20C1.
A free companion plugin for WooCommerce stores, part of the Mizan design.

- صفحة الإضافة: https://bysltan.com/themes/mizan-tools
- الرخصة: GPLv2 or later (ملف `LICENSE`).
- هذا المستودع خاص، وهذا الملف لا يدخل حزمة الإضافة (`export-ignore`).
- ملفات الترجمة `languages/*.mo` و`languages/*.json` تدخل المستودع والحزمة.

## التغليف

الحزمة تُبنى من آخر إيداع فقط، فأودِع كل تعديل قبلها.

```bash
mkdir -p /Volumes/iSltanXx/Projects/WordPress/almajlis/dist
```

```bash
git -C /Volumes/iSltanXx/Projects/WordPress/almajlis/wp-content/plugins/mizan-tools archive --format=zip --prefix=mizan-tools/ -o /Volumes/iSltanXx/Projects/WordPress/almajlis/dist/mizan-tools.zip HEAD
```

ثم تحقّق. هذا الأمر يجب أن يعطي صفر نتائج:

```bash
unzip -l /Volumes/iSltanXx/Projects/WordPress/almajlis/dist/mizan-tools.zip | grep -E '/\.|README.md|\.DS_Store|\.po~|\.l10n\.php|/tools/'
```

- البادئة `mizan-tools/` تساوي الـslug حرفيًا.
- ما يُستبعد من الحزمة محدّد في `.gitattributes` بـ`export-ignore`.
- أصول صفحة الدليل (البانر والأيقونة واللقطات) تُرفع إلى `assets/` في SVN، ولا تدخل الحزمة ولا هذا المستودع.

## الإصدار

الرقم يُرفع في كل مكان من هذه الأماكن، ثم يُفحص تطابقها:

- `Version` في ترويسة `mizan-tools.php`.
- الثابت `MIZAN_TOOLS_VERSION` في الملف نفسه.
- `Stable tag` في `readme.txt`، وسطر جديد في `== Changelog ==`.
- `version` في كل `blocks/*/block.json`.
- `version` في كل `*.asset.php` إن وُجد.
- `Tested up to` مع كل إصدار رئيسي من ووردبريس.

```bash
php tools/check-versions.php
```

```bash
git commit -am "Release 1.0.0"
```

```bash
git tag -a v1.0.0 -m "Release 1.0.0"
```

```bash
git push --follow-tags
```

- `--follow-tags` يدفع الوسوم المشروحة وحدها، ولذلك `-a`.
- لا `git push --force`.
- بعد قبول الإضافة يكون الإصدار في SVN:
  1. `trunk`.
  2. ثم `svn cp trunk tags/X.Y.Z`.
  3. ثم `Stable tag`.
  4. في التزام واحد.
