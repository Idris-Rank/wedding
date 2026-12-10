# Project Instructions

Before modifying this project, read and follow the project skill:

```text
.agents/skills/rakit-project/SKILL.md
```

The skill is the shared project-specific development guidance for all coding agents. It documents the Rakit framework structure, PHP compatibility requirements, application conventions, security rules, testing workflow, and verification commands.

Do not assume this project is Laravel. Follow the Rakit conventions documented in the skill. Keep the skill path as the canonical shared source for project rules; tool-specific configuration may reference it but must not silently replace it.

Shared project skills live in `.agents/skills/`.

## Task-Specific Skills

Read the additional skill when the task matches its scope:

- API and JSON endpoints: `.agents/skills/rakit-api/SKILL.md`
- Database, ORM, schema, and migrations: `.agents/skills/rakit-database/SKILL.md`
- Security, authentication, authorization, input, and secrets: `.agents/skills/rakit-security/SKILL.md`
- Tests and verification: `.agents/skills/rakit-testing/SKILL.md`
- Debugging runtime, Apache, routing, and Composer issues: `.agents/skills/rakit-debugging/SKILL.md`
- Deployment and web-server configuration: `.agents/skills/rakit-deployment/SKILL.md`
- Blade, HTML, CSS, JavaScript, and assets: `.agents/skills/rakit-frontend/SKILL.md`
- JavaScript, AJAX, DOM events, and browser behavior with jQuery: `.agents/skills/rakit-jquery/SKILL.md`
- CSS, responsive UI, themes, and utility classes with Tailwind CSS: `.agents/skills/rakit-tailwind/SKILL.md`
- Code review and regression analysis: `.agents/skills/rakit-code-review/SKILL.md`
- CLI, generators, jobs, and console commands: `.agents/skills/rakit-cli/SKILL.md`
- Performance, caching, queries, and worker optimization: `.agents/skills/rakit-performance/SKILL.md`
- Localization and language files: `.agents/skills/rakit-localization/SKILL.md`
- Background jobs, queues, retries, and scheduling: `.agents/skills/rakit-jobs/SKILL.md`
- Logging, health checks, and production diagnostics: `.agents/skills/rakit-observability/SKILL.md`
- README, offline docs, examples, and changelog: `.agents/skills/rakit-documentation/SKILL.md`
- Team contribution, branches, commits, and pull requests: `.agents/skills/rakit-contributing/SKILL.md`
- GitHub/Git conflict resolution and collaborative merges: `.agents/skills/rakit-git-conflict/SKILL.md`
- Product requirements, PRD, FRD, and acceptance criteria: `.agents/skills/rakit-requirements/SKILL.md`
- Accessibility, keyboard navigation, ARIA, and inclusive UI: `.agents/skills/rakit-accessibility/SKILL.md`
- PHP version, syntax, extension, and runtime compatibility: `.agents/skills/rakit-php-compatibility/SKILL.md`
- Composer packages, lockfiles, patches, and dependency audits: `.agents/skills/rakit-dependency-management/SKILL.md`
- Database backup, restore, migration recovery, and disaster recovery: `.agents/skills/rakit-backup-recovery/SKILL.md`
- Privacy, personal data, retention, export, and deletion: `.agents/skills/rakit-privacy/SKILL.md`
- Release preparation, smoke checks, migrations, and rollback: `.agents/skills/rakit-release/SKILL.md`
- Application architecture, boundaries, abstractions, and framework core decisions: `.agents/skills/rakit-architecture/SKILL.md`
- Production incident diagnosis, mitigation, rollback, and postmortem: `.agents/skills/rakit-incident-response/SKILL.md`

When a task spans multiple areas, read every applicable skill before editing. The shared skills supplement `rakit-project`; they do not replace it.

## Design and UI Skills

Read the relevant skills for design and style work alongside the Rakit skills for the implementation. Apply the project's Blade, Tailwind, and JavaScript conventions when using the design guidance.

- UI/UX design, style audits, responsive layouts, and interface fixes. [ui-ux-pro-max](.agents/skills/ui-ux-pro-max/SKILL.md)
- UI styling, accessible components, and Tailwind patterns. [ui-styling](.agents/skills/ui-styling/SKILL.md)
- Design tokens, component states, and design system specifications. [design-system](.agents/skills/design-system/SKILL.md)
- Visual design, logos, icons, social graphics, and routing between design skills. [design](.agents/skills/design/SKILL.md)
- Brand voice, visual identity, style guides, and brand assets. [brand](.agents/skills/brand/SKILL.md)
- Banners, covers, and hero graphics. [banner-design](.agents/skills/banner-design/SKILL.md)
- HTML presentations, slide layouts, and visual storytelling. [slides](.agents/skills/slides/SKILL.md)
