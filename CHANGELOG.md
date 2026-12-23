# Changelog

يتبع [Keep a Changelog](https://keepachangelog.com/) و[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Security
- Project card passwords are encrypted, left out of project responses, and shown only on request; every view is logged.
- Accounts in production can no longer keep a development password.
- Guests see only the projects and tasks they are allowed to see, and can no longer create tasks.
- Admins can no longer change or deactivate an owner account.

### Added
- **Sprints**: dates, goal, one active sprint per project; closing a sprint moves unfinished tasks to the next one.
- **Project overview**: open, overdue and unassigned tasks, current sprint, next milestone, workload and items needing follow-up.
- **Plan import** (`POST /projects/import`): a project with milestones, sprints, tasks, links and notes from one JSON file. See `docs/PROJECT-PLAN-IMPORT.md`.
- Editing for projects, tasks, milestones, links, cards and reports, which could only be added or deleted before.
- **Automatic estimates**: each task gets a type, points and hours from its text and from similar finished tasks, with no paid service. The rules are in Settings, and any value can be changed by hand.
- **Drag and drop** for tasks and projects, with grouping by status or sprint.
- **Task drawer**: comments, time log, attachments, subtasks and activity in one place.
- **Task templates** for new projects, editable by admins, and saving a project as a template.
- **Team effort**: completed points, hours and share of the work per developer, for all projects or one.
- **Project finance**: client payments, expenses, team payouts and balances. The company share equals one team member's share when everyone does the same work.
- **Portfolio board**: projects in focus, started, not started, paused and done.
- **Schedule updates**: sprints start and close by date, and milestones follow their tasks. Each can be turned off in Settings.
- Plan import accepts several projects in one file.
- Knowledge documents can be edited and deleted by their author or an admin.

### Changed
- My Work and the knowledge base were rebuilt.
- The project page was split into small components, with tabs kept in the URL and task cards on phones.
- Project progress always follows the tasks. The migration recalculates hand-typed percentages, and cancelled tasks no longer count.

### Fixed
- The project type filter used values the API does not have.
- Projects and tasks are sorted by real priority instead of alphabetically.
- Icons sat above the label in buttons.

## [1.5.0] — 2026-11-20

### Added
- **Dedicated Project Workspace & Details Page (`/projects/[id]`)**: Comprehensive mobile-first project hub featuring 5 tabs (Tasks & ToDos, Info Cards & Access Vault, Reports & Suggestions, References & External Links, Milestones).
- **Project-Specific Tasks & Live Claiming**: Direct project-scoped task list and Kanban boards with visual "Taken by..." chips, atomic claiming (`/tasks/{id}/claim`) and releasing (`/tasks/{id}/release`).
- **Project Info Cards & Credentials Vault (`/projects/{id}/notes`)**: Secure card vault supporting server and dashboard credentials with password reveal toggle, 1-click clipboard copy, environment tags (`production`, `staging`, `dev`), sprint plans, and pinned cards.
- **Project Reports & Suggestions (`/projects/{id}/reports`)**: Structured submission of sprint progress reports, engineering suggestions, and blocker logs with review and approval workflows for tech leads.
- **Project References & External Resources (`/projects/{id}/links`)**: Categorized external resources including Figma design files, GitHub repos, external dashboards, and client documentation.
- **3 New Feature Tests (33 total, 143 assertions)** in `ProjectHubTest.php`.

## [1.4.0] — 2026-11-11

### Added
- **Task claiming** — `POST /tasks/{id}/claim` (atomic, 409 names who already has it) and `/release`; "In progress / Available" chips, "Available to take" filter, Take/Release buttons. Prevents two people working on the same task.
- **Deadline reminders** — `workos:deadline-reminders` (hourly via the new `scheduler` container): due soon, due today, overdue; sent to assignee and project lead, idempotent through `notifications.dedupe_key`.
- **Project links & notes** — `POST/DELETE /projects/{id}/links` (https-only URLs) with a Links & notes dialog on each project.
- Reporter is notified when someone takes their task.
- 7 new feature tests (30 total).

## [1.3.0] — 2026-11-11
### Fixed
- Projects, products, CRM, knowledge and settings lists rendered empty (wrong response shape); `primary-*` colors were undefined (invisible progress bars); inline API errors read the wrong field.
- Auth guard ran after pages mounted (401 race); API is now token-only (no CSRF 419 for SPA).
- Demo credentials were pre-filled/shown on the production login page (now dev-only).
### Added
- Toast feedback for every mutation/error, confirm dialogs (archive project, deactivate user), accessible modals (focus trap/restore, Escape, scroll lock), first-run onboarding checklist, per-page titles, password show/hide, login redirect, "Load more" pagination.
- API `per_page` clamped to 1..100; seeded Chrome journey tests (CI job `e2e`).

## [1.2.0] — 2026-11-09

### Security
- إصلاح مسار `notifications/{id}/read` (كان يرجع 500).
- ترويسات أمان، تهريب محارف LIKE، انتهاء صلاحية الرموز، سياسة كلمات مرور أقوى.
- إلزام `APP_KEY` و`DB_PASSWORD` في `docker-compose.yml`.
### Added
- GitHub Actions CI، Dependabot، قوالب PR/Issues.
- Larastan (المستوى 5)، `composer lint|analyse`، اختبارات أمان (20 اختباراً للـ API).
- التقرير العربي الشامل `docs/PROJECT-REPORT.ar.html`.
### Changed
- تنسيق PHP بالكامل بـ Pint؛ PHP ^8.4؛ إصلاح أخطاء `vue-tsc`؛ اختبارات ترجمة تستورد الكود الحقيقي.
### Removed
- ملفات وثائق مكررة في الجذر.

## [1.0.0] — 2026-11-08
- الإصدار الأول: API، الواجهة، Docker، الوثائق.
