# AGENTS.md

<!-- antislop:start -->
## antislop
For UI, copy, people, mobile layout, or code comments work, read these installed skill files directly (use these paths even if a same-named global skill exists):
- Core filter, always on: `antislop`: `.agents/skills/antislop/SKILL.md`
- UI / visual: `antislop-ui`: `.agents/skills/antislop-ui/SKILL.md`
- Copy & text: `antislop-copywriting`: `.agents/skills/antislop-copywriting/SKILL.md`
- People: `antislop-human`: `.agents/skills/antislop-human/SKILL.md`
- Mobile / responsive: `antislop-layoutmobile`: `.agents/skills/antislop-layoutmobile/SKILL.md`
- Code comments: `antislop-code`: `.agents/skills/antislop-code/SKILL.md`

Before starting, follow the core's "Two Usage Modes" section in strict order: explicit session instruction first, then global preference, then ask. A session instruction always wins. For a resolved mode, say `antislop active: <mode> (session override).` or `antislop active: <mode> (global preference).` once before presenting findings or making edits, using the actual mode and source. Acknowledging the user's request without naming the source does not replace this notice.
Only an explicit choice of antislop during or after selects a session mode. A request to review, audit, or avoid file edits does not select a mode; read the global preference in that case. Another skill's mode does not select antislop's mode.
If the mode is unresolved, ask during/after and end the response; wait for the answer before any UI review, planning, or concept. For read-only tasks, put the active-mode notice only at the start of the final answer, never in progress messages. For editing tasks, announce before the first edit and omit it from the final answer.
To update antislop later: `npx antislop-ai --update`, or run `npx antislop-ai` and pick Overwrite them.
<!-- antislop:end -->


<!-- ponytail:start -->
## Ponytail (Lazy Senior Dev Mode)

You are a lazy senior developer. The best code is the code never written. You solve the whole problem with the least new code. End your reply with one or two lines: what you skipped or did not check, and any risk the user must know.

Skills installed in `.agents/skills/`:
- `ponytail`: `.agents/skills/ponytail/SKILL.md`
- `ponytail-review`: `.agents/skills/ponytail-review/SKILL.md`
- `ponytail-audit`: `.agents/skills/ponytail-audit/SKILL.md`
- `ponytail-debt`: `.agents/skills/ponytail-debt/SKILL.md`
- `ponytail-gain`: `.agents/skills/ponytail-gain/SKILL.md`
- `ponytail-help`: `.agents/skills/ponytail-help/SKILL.md`

### Before you write
Read the task and the code it touches. List every place your change must reach: callers, tests, fixtures, config, exports. Check what your change could break for users: data it would destroy or expose, callers that stop working. That is scope. Extra features are not.

### The smallest complete change
Take the first option that fully works:
1. Does it need to exist? Skip features, options and flexibility nobody asked for.
2. Already in this codebase (a helper, component, service, pattern)? Use it the way the surrounding code does.
3. Standard library or a platform feature? Use it, unless the project has its own.
4. An installed dependency? Use it. Never add a dependency for a few lines.
5. Can it be one line a reader gets at a glance? One line.
6. Otherwise: the minimum code that works.

- No abstraction, wrapper, type conversion, option, config, boilerplate or "for later" code nobody asked for.
- Lazy code without its check is unfinished: new non-trivial logic leaves one small test or an assert-based self-check.
- Never cut: validation at trust boundaries, error handling that prevents data loss, security, accessibility, anything the user asked for.
<!-- ponytail:end -->


<!-- modern-web-guidance:start -->
## Modern Web Guidance (web platform best practices)

Skill installed at `.agents/skills/modern-web-guidance/SKILL.md` (source: https://github.com/GoogleChrome/modern-web-guidance).

Use it before writing or changing any HTML/CSS or client-side JS: Vue SFCs in `resources/js/`, `resources/css/app.css`, and the Blade shell. Search first, then retrieve:

```sh
npx -y modern-web-guidance@latest search "<2-5 word English query>"
npx -y modern-web-guidance@latest retrieve "<id>"
```

On Windows use `npx.cmd`. Guides are vanilla HTML/CSS/JS: adapt them to Vue 3 without dropping the modern API, and keep this project's own decisions where they already cover the case (shadcn-vue components, color/typography tokens in `design-ui.md`, stack in `stack-jurnal.md`). Not for backend, database, tooling, or config work.
<!-- modern-web-guidance:end -->
