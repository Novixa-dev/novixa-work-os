<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectLink;
use App\Models\ProjectMilestone;
use App\Models\ProjectNote;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class HurufSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'ak01redwan@novixa.dev')->first()
            ?? User::where('role', 'owner')->first()
            ?? User::first();

        $admin = User::where('email', 'sara@novixa.dev')->first() ?? $owner;

        if (! $owner) {
            return;
        }

        // 1. Product: Huruf Digital Library
        $product = Product::updateOrCreate(
            ['slug' => 'huruf-platform'],
            [
                'name_ar' => 'مكتبة حروف الرقمية (Huruf Platform)',
                'name_en' => 'Huruf Digital Library Platform',
                'tagline_ar' => 'مكتبة رقمية عربية وبحث دلالي وقارئ بحثي متكامل للتراث اليمني والعربي',
                'tagline_en' => 'Arabic digital library, hybrid search & research reader for Yemeni & Arabic heritage',
                'description_ar' => 'منصة حروف الرقمية: كتالوج من 5 أقسام ومحافظات، استيراد حتى 3,000 كتاب (Shamela/PDF/Word)، بحث هجين (Meilisearch)، قارئ بحثي، وذكاء اصطناعي (Ask Huruf).',
                'description_en' => 'Huruf Digital Library with 5-section catalog, 3,000-book import pipeline, hybrid Arabic search, research reader, and Ask Huruf RAG.',
                'lifecycle_status' => 'in_development',
                'owner_id' => $owner->id,
                'repository_url' => 'https://github.com/Novixa-dev/huruf-platform',
                'website_url' => 'https://huruf-platform.novixa.dev',
                'demo_url' => 'https://huruf-platform.novixa.dev',
                'documentation_url' => 'https://github.com/Novixa-dev/huruf-platform/blob/main/START-HERE.md',
            ]
        );

        // 2. Project: Huruf Platform Execution
        $project = Project::updateOrCreate(
            ['code' => 'HRF-001'],
            [
                'name_ar' => 'مكتبة حروف الرقمية — خطة التنفيذ الشاملة (Huruf Platform)',
                'name_en' => 'Huruf Digital Library — Full Execution Plan',
                'description_ar' => 'مشروع تطوير وإطلاق منصة حروف الرقمية (المرحلة 1: 12 أسبوعاً + المرحلة 2: 8 أسابيع، إجمالي 20 أسبوعاً و11 سبرنت S00–S10، واستيراد 3,000 كتاب).',
                'description_en' => 'End-to-end delivery of Huruf Digital Library (S00–S10, 20 weeks, 3,000 books).',
                'status' => 'active',
                'priority' => 'urgent',
                'product_id' => $product->id,
                'lead_id' => $owner->id,
                'start_date' => '2026-12-01',
                'due_date' => '2027-04-19',
            ]
        );

        // 3. Milestones (M0 - M5)
        $milestones = [
            ['title' => 'M0: التأسيس وتدقيق العينة (Kickoff & Sample Audit)', 'due_date' => '2026-12-07', 'status' => 'completed', 'description' => 'توقيع الاتفاقية، إغلاق S00 (8/9)، وتدقيق عينة b01-sample عند وصول M-02.'],
            ['title' => 'M1: اعتماد التصميم والبنية التقنية (Design & Arch Approved)', 'due_date' => '2027-01-04', 'status' => 'in_progress', 'description' => 'اعتماد الهوية البصرية الخضراء (#1E4620 + ذهبي) في apps/web وتجميد مخطط قاعدة البيانات.'],
            ['title' => 'M2: النسخة التجريبية والإدارة (Pilot 300 Books & Admin)', 'due_date' => '2027-01-18', 'status' => 'pending', 'description' => 'لوحة Filament، مستوردات Shamela/PDF/Word، واستيراد 300 كتاب تجريبي.'],
            ['title' => 'M3: إطلاق المرحلة الأولى (Phase 1 Launch — 3,000 Books)', 'due_date' => '2027-02-22', 'status' => 'pending', 'description' => 'الإطلاق الرسمي مع 3,000 كتاب، القراءة المجانية، التبرعات، واختبارات J1–J8.'],
            ['title' => 'M4: اكتمال المرحلة الثانية على التجريبي (Phase 2 Staging)', 'due_date' => '2027-04-05', 'status' => 'pending', 'description' => 'Ask Huruf (RAG)، البحث متعدد اللغات، الواجهة الإنجليزية، الخريطة والخط الزمني.'],
            ['title' => 'M5: التسليم النهائي والتطبيقات (Final Delivery & Apps)', 'due_date' => '2027-04-19', 'status' => 'pending', 'description' => 'PWA + تطبيقات Windows/macOS (Tauri) + Android (.apk) + التسليم النهائي.'],
        ];

        foreach ($milestones as $m) {
            ProjectMilestone::updateOrCreate(
                ['project_id' => $project->id, 'title_ar' => $m['title']],
                [
                    'title_en' => $m['title'],
                    'due_date' => $m['due_date'],
                    'status' => $m['status'],
                ]
            );
        }

        // 4. Project Links (Info Cards Vault)
        $links = [
            ['title' => 'مستودع GitHub الرسمي (huruf-platform)', 'url' => 'https://github.com/Novixa-dev/huruf-platform', 'category' => 'repo'],
            ['title' => 'بيئة التجربة الحية (Staging Live)', 'url' => 'https://huruf-platform.novixa.dev', 'category' => 'staging'],
            ['title' => 'خارطة الطريق وخطة التنفيذ (Roadmap & Execution Plan)', 'url' => 'https://github.com/Novixa-dev/huruf-platform/blob/plan-s01-replan/planning/roadmap.md', 'category' => 'docs'],
            ['title' => 'لوحة التقدم والتسليم (PROGRESS & HANDOFF)', 'url' => 'https://github.com/Novixa-dev/huruf-platform/blob/plan-s01-replan/tracking/PROGRESS.md', 'category' => 'docs'],
            ['title' => 'المعمارية والقرارات التقنية (ADRs 0001–0014)', 'url' => 'https://github.com/Novixa-dev/huruf-platform/blob/plan-s01-replan/docs/02-architecture/adr/README.md', 'category' => 'docs'],
            ['title' => 'نظام التصميم والألوان (#1E4620 + Gold)', 'url' => 'https://github.com/Novixa-dev/huruf-platform/blob/plan-s01-replan/docs/03-design/design-system.md', 'category' => 'design'],
        ];

        foreach ($links as $l) {
            ProjectLink::updateOrCreate(
                ['project_id' => $project->id, 'url' => $l['url']],
                [
                    'title' => $l['title'],
                    'category' => $l['category'],
                    'user_id' => $owner->id,
                ]
            );
        }

        // 5. Project Notes (Pinned Operational & Team Info)
        $notes = [
            [
                'title' => 'حالة المشروع الحالية (Sprint 0 مكتمل -> Sprint 1 قيد التنفيذ)',
                'content' => "- Sprint 00: مكتمل 8/9 (المتبقي S00-T08 بانتظار عينة b01-sample / M-02).\n- Sprint 01: إعادة الجدولة 22 ديسمبر 2026 – 4 يناير 2027 (8 مهام).\n- بيئة التجربة https://huruf-platform.novixa.dev تعمل حالياً (API, Postgres, Redis, Meilisearch).\n- قرار ADR-0014: توحيد الواجهة في apps/web ونقل frontend/ إليها ثم حذفها.\n- قرار D-029: اعتماد لوحة الألوان الخضراء الرسمية (#1E4620 + ذهبي).",
                'is_pinned' => true,
            ],
            [
                'title' => 'توزيع فريق التطوير (4 مهندسين)',
                'content' => "- عبدالرحمن رضوان (Abdulrahman Redhwan): PM / Backend / DB / Admin\n- محمد عجرة (Mohammed Ajrah): Cloud / DevOps / Automation\n- سعيد بقنانة (Saeed Baqnanah): Search / AI / Shamela\n- أحمد الكسادي (Ahmed Al-Kasadi): Design / Web / Reader / Apps",
                'is_pinned' => true,
            ],
            [
                'title' => 'أسئلة مفتوحة مع العميل وملاحظات السيرفر',
                'content' => "- أسئلة العميل المفتوحة: Q-09 (50-100 استعلام تقييم بحث)، Q-16 (إصدار قاعدة الشاملة وتسمية PDF)، Q-17 (النطاق المفضل وحسابات التبرع).\n- السيرفر: PHP 8.4 مطلوب، mdbtools لاستخراج .bok، و /admin و /horizon مغلقان خارج local حتى إتمام S01-T05.\n- تنبيه الذاكرة: السيرفر المشترك محدود الذاكرة (7.7 GB) — يجب مراقبة الحدود قبل استيراد الـ 3,000 كتاب.",
                'is_pinned' => false,
            ],
        ];

        foreach ($notes as $n) {
            ProjectNote::updateOrCreate(
                ['project_id' => $project->id, 'title' => $n['title']],
                [
                    'content' => $n['content'],
                    'is_pinned' => $n['is_pinned'],
                    'user_id' => $owner->id,
                ]
            );
        }

        // 6. Actionable Tasks for the Dev Team
        $tasks = [
            // Sprint 0 carryover
            ['title' => '[S00-T08] تدقيق عينة الكتب b01-sample (30-50 كتاب Shamela/PDF/Word)', 'status' => 'backlog', 'priority' => 'high', 'due_date' => '2026-12-28', 'description' => 'بانتظار استلام عينة b01-sample (M-02) من العميل لتأكيد هيكل قاعدة الشاملة وتسمية ملفات PDF.'],
            // Sprint 1 Active Tasks (in execution order)
            ['title' => '[S01-T02] تطبيق نظام التصميم والألوان (#1E4620 + Gold) والخطوط في apps/web', 'status' => 'in_progress', 'priority' => 'urgent', 'due_date' => '2026-12-26', 'description' => 'إعداد @theme tokens والخطوط العربية والهيدر والفوتر في apps/web وفق D-029.'],
            ['title' => '[S01-T06] نقل واجهة المكتبة من frontend/ إلى apps/web وتحديث النشر (ADR-0014)', 'status' => 'todo', 'priority' => 'urgent', 'due_date' => '2026-12-29', 'description' => 'نقل أقسام الرئيسية والمسارات والصور والاختبارات إلى apps/web وتحديث deploy.yml وحذف frontend/.'],
            ['title' => '[S01-T01] بناء مخطط الكتالوج (5 أقسام + المحافظات) في قاعدة البيانات', 'status' => 'todo', 'priority' => 'high', 'due_date' => '2026-12-30', 'description' => 'تصميم وتنفيذ Migrations & Models للأقسام الخمسة والمحافظات والكتب والمؤلفين.'],
            ['title' => '[S01-T03] نظام المصادقة والصلاحيات (Sanctum SPA + أدوار المستخدمين)', 'status' => 'todo', 'priority' => 'high', 'due_date' => '2027-01-01', 'description' => 'تطبيق ADR-0007 للمصادقة الآمنة وإدارة الأدوار والصلاحيات.'],
            ['title' => '[S01-T05] تفعيل وحماية لوحة Filament (/admin) و (/horizon)', 'status' => 'todo', 'priority' => 'high', 'due_date' => '2027-01-02', 'description' => 'فتح الوصول للوحة الإدارة و Horizon مع بوابات التحقق والصلاحيات.'],
            ['title' => '[S01-T04] واجهة إدارة الكتالوج والكتب الأولية', 'status' => 'todo', 'priority' => 'medium', 'due_date' => '2027-01-04', 'description' => 'ربط واجهات الكتالوج الأولية مع API.'],
            ['title' => '[S01-T08] ضبط خط الأساس التشغيلي (Ops Baseline) على السيرفر', 'status' => 'todo', 'priority' => 'medium', 'due_date' => '2027-01-04', 'description' => 'مراجعة حدود الذاكرة والقرص والنسخ الاحتياطي وإعدادات الحاويات.'],
            // Upcoming Sprint Epics
            ['title' => '[S02] لوحة Filament + مستوردات Shamela/PDF/Word + استيراد 300 كتاب تجريبي', 'status' => 'backlog', 'priority' => 'high', 'due_date' => '2027-01-18', 'description' => 'المرحلة التجريبية M2: سجل الحقوق، سير العمل التحريري، واستيراد 300 كتاب.'],
            ['title' => '[S03] الموقع العام + البحث العربي الهجين (Meilisearch) + تصدير MARC21/DC', 'status' => 'backlog', 'priority' => 'high', 'due_date' => '2027-01-18', 'description' => 'عرض الأقسام الخمسة والمحافظات والبحث المركب وتصدير البيانات الببليوغرافية.'],
            ['title' => '[S04] القارئ البحثي + البحث الدلالي + بوابة الذكاء الاصطناعي + دفعة استيراد 1', 'status' => 'backlog', 'priority' => 'medium', 'due_date' => '2027-02-01', 'description' => 'تخصيص القراءة، التظليل، القراءة الصوتية، المفضلة، وسياسات التحميل.'],
            ['title' => '[S05] المقارنة الجانبية + التبرعات + اشتراكات Pro + إكمال 3,000 كتاب', 'status' => 'backlog', 'priority' => 'medium', 'due_date' => '2027-02-15', 'description' => 'استكمال استيراد 3,000 كتاب وتقارير Excel ومساعد الفهرسة بالذكاء الاصطناعي.'],
            ['title' => '[S06] التحصين الأمني والأداء + تدريب الفريق + إطلاق المرحلة الأولى (M3)', 'status' => 'backlog', 'priority' => 'high', 'due_date' => '2027-02-22', 'description' => 'اختبار استعادة النسخ الاحتياطي، UAT، وإطلاق المرحلة الأولى.'],
            ['title' => '[S07–S10] المرحلة الثانية: Ask Huruf، الواجهة الإنجليزية، الخريطة، PWA و Tauri/Android', 'status' => 'backlog', 'priority' => 'medium', 'due_date' => '2027-04-19', 'description' => 'إكمال جميع ميزات المرحلة الثانية والتسليم النهائي M5.'],
        ];

        foreach ($tasks as $idx => $t) {
            Task::updateOrCreate(
                ['code' => sprintf('HRF-%02d', $idx + 1)],
                [
                    'project_id' => $project->id,
                    'title_ar' => $t['title'],
                    'title_en' => $t['title'],
                    'description_ar' => $t['description'],
                    'status' => $t['status'],
                    'priority' => $t['priority'],
                    'due_date' => $t['due_date'],
                    'product_id' => $product->id,
                    'reporter_id' => $owner->id,
                    'assignee_id' => $t['status'] === 'in_progress' ? $owner->id : null,
                ]
            );
        }

        // 7. Phase 2 Modern Research Tasks (D-048 / ADR-0016)
        $modernTasks = [
            ['code' => 'HRF-S08-T06', 'title_ar' => '[S08-T06] واجهة API للباحثين وبروتوكول الحصاد OAI-PMH 2.0 (FR-SEO-05)', 'title_en' => '[S08-T06] Public Read-Only Scholar API & OAI-PMH 2.0 Harvesting Endpoint (HRF-151)', 'description_ar' => 'توفير نقطة /oai-pmh (oai_dc و marc21) لـ WorldCat و BASE و OpenAIRE + واجهة /api/v1/scholar/* مع OpenAPI.', 'priority' => 'medium', 'due_date' => '2027-03-22', 'estimated_hours' => 6],
            ['code' => 'HRF-S09-T06', 'title_ar' => '[S09-T06] عارض المخطوطات والوثائق فائق الدقة بمعيار IIIF v3.0 (ADR-0016)', 'title_en' => '[S09-T06] IIIF v3.0 High-Resolution Manuscript & Archival Deep-Zoom Viewer (HRF-163)', 'description_ar' => 'توليد شرائح Level 0 على R2 مع OpenSeadragon للتكبير الفائق والنسخ الموازي و W3C Web Annotations.', 'priority' => 'high', 'due_date' => '2027-04-05', 'estimated_hours' => 8],
            ['code' => 'HRF-S09-T07', 'title_ar' => '[S09-T07] شبكة المعرفة والتراجم التفاعلية + استخراج الكيانات بالذكاء الاصطناعي (FR-EXP-05)', 'title_en' => '[S09-T07] Interactive Heritage Knowledge Graph Lite & AI NER Entity Linking (HRF-164)', 'description_ar' => 'استخراج علاقات الأعلام والأماكن والحقب والشيوخ والتلاميذ عبر AiGateway وعرضها كشبكة تفاعلية.', 'priority' => 'medium', 'due_date' => '2027-04-05', 'estimated_hours' => 6],
            ['code' => 'HRF-S10-T07', 'title_ar' => '[S10-T07] الملفات البحثية التشاركية مع تصدير المراجع تلقائياً (FR-USR-09)', 'title_en' => '[S10-T07] Shareable Annotated Research Dossiers with Multi-Format Export (HRF-183)', 'description_ar' => 'تجميع الاقتباسات والتظليلات والملاحظات من عدة كتب وتصديرها (Markdown, DOCX, BibTeX, CSL-JSON) مع مشاركة خاصة.', 'priority' => 'medium', 'due_date' => '2027-04-19', 'estimated_hours' => 6],
            ['code' => 'HRF-S10-T08', 'title_ar' => '[S10-T08] البحث الصوتي العربي والملخصات الصوتية المخزنة مؤقتاً (FR-APP-04)', 'title_en' => '[S10-T08] Arabic Voice Search & Cached AI Audio Research Briefings (HRF-184)', 'description_ar' => 'البحث الصوتي بالعربية + مشغل صوتي ميسّر (WCAG 2.2 AA) للملخصات الصوتية المخزنة في R2.', 'priority' => 'medium', 'due_date' => '2027-04-19', 'estimated_hours' => 4],
        ];

        foreach ($modernTasks as $t) {
            Task::updateOrCreate(
                ['code' => $t['code']],
                [
                    'project_id' => $project->id,
                    'title_ar' => $t['title_ar'],
                    'title_en' => $t['title_en'],
                    'description_ar' => $t['description_ar'],
                    'status' => 'backlog',
                    'priority' => $t['priority'],
                    'due_date' => $t['due_date'],
                    'estimated_hours' => $t['estimated_hours'],
                    'product_id' => $product->id,
                    'reporter_id' => $owner->id,
                ]
            );
        }
    }
}
