# Harbor — Multi-Tenant SaaS Starter

أساس SaaS بيدعم شركات (Organisations) متعددة، كل شركة بياناتها معزولة وليها أعضاء وأدوار وصلاحيات خاصة بيها.

## التشغيل
```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --port=8002
php artisan test
```
حسابات الديمو (كلمة السر `password`): layla@harbor.test (Owner في Acme، Viewer في Northwind)، omar@harbor.test (Admin في Acme، Owner في Northwind)، sara@harbor.test (Member في Acme).

## الفكرة
- العزل: `BelongsToTenant` (Global Scope يرجّع صفر صفوف لو مفيش tenant، ويرفض أي كتابة/تعديل/حذف لصف تابع لـ tenant تاني). التست `ArchitectureTest` بيمنع أي `withoutGlobalScope` في الكود.
- الـ tenant بيتحدد من الـURL (`/t/{slug}`) والـ middleware بيتأكد إن المستخدم عضو، وإلا 404.
- المستخدم الواحد ممكن يكون عضو في أكتر من شركة بدور مختلف في كل واحدة.
- دعوات بالإيميل (token متخزن hash، صلاحية 7 أيام، لازم نفس الإيميل)، حدود مقاعد حسب الـPlan، نقل ملكية، وسجل تغييرات للعضويات.
- الصلاحيات في `config/tenancy.php`، والـPolicies بتتحقق منها حسب دور المستخدم في الشركة الحالية.
- ملحوظة: الديمو على SQLite والـmigrations متوافقة مع MySQL. الدفع غير مربوط، الـPlan مجرد حقل.

## الـCSS
الألوان والـcomponents في `tailwind.config.js` و`resources/css/app.css`، والملف الناتج `public/css/app.css` متضمّن في المشروع. لإعادة البناء: `npm install && npm run build`.
