# استيراد خطة مشروع إلى WorkOS

ينشئ ملف JSON واحد مشروعاً كاملاً بمراحله وسبرنتاته ومهامه وروابطه وملاحظاته. المكان في الواجهة: **المشاريع ▸ استيراد خطة** (للمالك ومدير النظام). في الـ API: `POST /api/v1/projects/import`.

مثال جاهز: [`examples/project-plan.example.json`](./examples/project-plan.example.json).

## أكثر من مشروع في ملف واحد

ضع الخطط داخل `projects`، ولكل خطة البنية نفسها:

```json
{ "version": 1, "projects": [ { "project": { … } }, { "project": { … } } ] }
```

تُستورَد الخطط واحدة بعد الأخرى. إن فشلت إحداها بقي ما قبلها محفوظاً، ويمكن إعادة الاستيراد بعد التصحيح.

## القواعد

- **إضافة فقط:** العنصر الموجود لا يتغيّر أبداً، فتعديلات الفريق محفوظة. أعد استيراد الملف نفسه بعد إضافة مهام جديدة إليه، وستُضاف الجديدة وحدها.
- **الكل أو لا شيء:** أي خطأ في الملف يلغي العملية كاملة.
- **لا كلمات مرور في الملف:** أضفها من تبويب «البطاقات وبيانات الدخول» حيث تُشفَّر.
- **لا تحفظ خطة مشروع خاص في هذا المستودع:** هو مستودع عام. مكانها مستودع المشروع نفسه.

## كيف يُعرَف العنصر الموجود

| القسم | يُطابَق حسب | أهم الحقول |
|-------|-------------|------------|
| `product` (اختياري) | `slug` | `name_ar` و`name_en` مطلوبان، `lifecycle_status`، `repository_url` |
| `project` | `code` (16 حرفاً كحد أقصى) | `name_ar` و`type` مطلوبان، `status`، `priority`، `start_date`، `due_date` |
| `milestones` | `title_ar` | `key` مطلوب لربط المهام، `due_date`، `status` |
| `sprints` | `number` | `name_ar` مطلوب، `goal_ar`، `start_date`، `end_date`، `status` (واحد `active` فقط) |
| `tasks` (500 كحد أقصى) | `code` (فريد في كل WorkOS) | `title_ar` مطلوب، `sprint` رقم السبرنت، `milestone` مفتاح المرحلة، `estimated_hours` |
| `links` | `url` | `title` مطلوب، `category` |
| `notes` | `title` | `content` مطلوب، `type`: ‏`note` أو `plan`، `is_pinned` |

لكل نص عربي `*_ar` مقابل إنجليزي اختياري `*_en`. التواريخ بصيغة `YYYY-MM-DD`.

## القيم المسموحة

- `project.type`: ‏`internal_product`، `client_delivery`، `operational`
- `project.status`: ‏`planning`، `active`، `on_hold`، `completed`
- `priority`: ‏`low`، `medium`، `high`، `urgent`
- `tasks.status`: ‏`backlog`، `todo`، `in_progress`، `in_review`، `done`، `cancelled`
- `milestones.status`: ‏`pending`، `in_progress`، `completed`
- `sprints.status`: ‏`planned`، `active`، `completed`
- `links.category`: ‏`dashboard`، `figma`، `design`، `repo`، `docs`، `staging`، `other`
- `product.lifecycle_status`: ‏`ideation`، `in_development`، `beta`، `active`، `sunset`

القواعد الكاملة في `ProjectImportRequest`.
