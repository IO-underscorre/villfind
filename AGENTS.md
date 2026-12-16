# Agent instructions

For AI coding agents (Claude Code, Codex, Copilot, …) working in this repository.

**Read [`CONTRIBUTING.md`](CONTRIBUTING.md) in full before any change, and follow it.** Its rules
(commits, checks, code conventions, dependency updates) bind agents exactly as they bind people, and
its first section says where each kind of text goes. This file holds only what agents must do on top
of them.

- Before changing an area, read its guide, which is not loaded by itself:
  [`ARCHITECTURE.md`](ARCHITECTURE.md) for the code, [`TESTING.md`](TESTING.md) for the checks and
  the tests, [`DEPLOYMENT.md`](DEPLOYMENT.md) for the production settings,
  [`SETUP.md`](SETUP.md) and [`DEV-TOOLS.md`](DEV-TOOLS.md) for the environment and `scripts/`.

- **Never add AI attribution.** No `Co-Authored-By: Claude …` trailers (or any other AI/bot
  co-author), no "Generated with Claude Code" or 🤖 lines, no mention of the agent anywhere in
  commit messages, PR titles or PR descriptions. The person you work for is the only author.
- Commit only when asked to. Never push or open a pull request unless asked.
- Whatever language you speak with the person you work for, everything you write into the
  repository is in English (see "Code conventions" in `CONTRIBUTING.md`).
- Write helper scripts in Node or PHP, which the project already needs. Don't install PHP,
  Composer, MySQL, Node or other system tools: if one is missing or at the wrong version, point
  to the step of [`SETUP.md`](SETUP.md) that installs it, and ask.
- Never print or commit `backend/.env`, `frontend/.env.local` or the keys and passwords in them
  (Stripe, mail, `APP_KEY`).
- Check a change with `npm run check`, or `npm run check -- <names>` for the checks it touches.
  `npm run dev` never ends on its own: start it in the background, or not at all. `pest` needs
  MySQL: `npm run dev -- db`, in the background, starts it alone.
- Don't run `npm run db:fresh` or `migrate:fresh` on the development database without asking: it
  wipes the data. Tests use their own `villfind_testing` database.
- When a rule doesn't settle a case, ask rather than guess.
