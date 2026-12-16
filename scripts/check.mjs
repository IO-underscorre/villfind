/**
 * `npm run check`: the checks CI runs, all at once, with the board of `npm run dev`
 * (lib/board.mjs): ESLint, Prettier, Pint, the documents, Vitest, the production build and the
 * backend tests, one row each, with a spinner while it runs, then a green or a red dot, its time
 * and its result. The output of a check that fails is written above the rows in full. The exit
 * code is 1 when a check failed.
 *
 * `npm run check -- pint pest` runs only the checks named. Each check is a script of
 * package.json, which stays the one place where its command is written.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { parseEnv, stripVTControlCharacters, styleText } from 'node:util';
import { createBoard, dots, plural, seconds, tty } from './lib/board.mjs';
import { forceKill, isListening, npmScript, run } from './lib/processes.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

/**
 * The checks, in the order of their rows. `result` reads the short result for the row from the
 * whole output ("3 problems", "24 passed"); `needsDb` checks that MySQL answers first.
 */
const all = [
    {
        name: 'eslint',
        script: 'lint',
        result: (out) => {
            const problems = out.match(/(\d+) problems?/);
            return problems ? plural(+problems[1], 'problem') : null;
        },
    },
    {
        name: 'prettier',
        script: 'format:js:check',
        // "[warn] src/App.vue" for each file, then a "[warn] Code style issues…" summary
        result: (out) => {
            const files = out.split('\n').filter((line) => /^\[warn\] (?!Code style)/.test(line));
            return files.length ? `${plural(files.length, 'file')} to format` : null;
        },
    },
    {
        name: 'pint',
        script: 'format:php:check',
        result: (out) => {
            const issues = out.match(/(\d+) style issues?/);
            return issues ? plural(+issues[1], 'style issue') : out.match(/(\d+) files/)?.[0];
        },
    },
    {
        name: 'docs',
        script: 'test:docs',
        // Node's test runner, piped: "# pass 4" and "# fail 1" (TAP), or "ℹ pass 4" on a terminal
        result: (out) => {
            const count = (what) => Number(out.match(new RegExp(`^[#ℹ] ${what} (\\d+)`, 'm'))?.[1]);
            const [passed, failed] = [count('pass'), count('fail')];
            if (Number.isNaN(passed)) return null;
            return failed ? `${failed} failed, ${passed} passed` : `${passed} passed`;
        },
    },
    {
        name: 'vitest',
        script: 'test:web',
        // "Tests  1 failed | 23 passed (24)"
        result: (out) => out.match(/Tests\s+(.+?)\s+\(\d+\)/)?.[1].replaceAll(' | ', ', '),
    },
    {
        name: 'build',
        script: 'build',
        result: () => null,
    },
    {
        name: 'pest',
        script: 'test:api',
        needsDb: true,
        // "Tests:    2 failed, 78 passed (200 assertions)"
        result: (out) => out.match(/Tests:\s+(.+?)\s+\(/)?.[1],
    },
];

const asked = process.argv.slice(2);
const unknown = asked.filter((name) => !all.some((check) => check.name === name));
if (unknown.length) {
    console.error(
        `Unknown check: ${unknown.join(', ')}. The checks: ${all.map((c) => c.name).join(', ')}.`,
    );
    process.exit(2);
}
const checks = all
    .filter((check) => !asked.length || asked.includes(check.name))
    .map((check) => ({ ...check, label: `npm run ${check.script}`, state: 'running', output: [] }));

// ---- Board ------------------------------------------------------------------------------

const startedAt = performance.now();
let finishedMs = null;
let interrupted = false;

const failed = () => checks.filter((c) => c.state === 'failed');

function dot(c) {
    if (c.state === 'running') return dots.spinner();
    return dots.full(c.state === 'passed' ? 'green' : 'red');
}

function statusText(c) {
    if (c.state === 'running') return seconds(performance.now() - c.startedAt);
    return [c.ms !== undefined && seconds(c.ms), c.note].filter(Boolean).join(' · ');
}

/** "3 of 6 done", "passed in 12.3 s", "2 failed". */
function summary() {
    if (interrupted) return styleText('gray', 'interrupted');
    const done = checks.filter((c) => c.state !== 'running').length;
    if (finishedMs === null) return styleText('gray', `${done} of ${checks.length} done`);
    if (failed().length) return styleText('red', `${failed().length} failed`);
    return styleText('green', `passed in ${seconds(finishedMs)}`);
}

function hint() {
    if (interrupted) return 'Interrupted';
    if (finishedMs === null) return 'Ctrl+C stops the checks';
    if (!failed().length) return 'All checks passed';
    return `Failed: ${failed()
        .map((c) => c.name)
        .join(', ')} · their output is above`;
}

const board = createBoard({
    title: 'villfind check',
    items: checks,
    dot,
    status: statusText,
    failed: (c) => c.state === 'failed',
    summary,
    hint,
    busy: () => checks.some((c) => c.state === 'running'),
});

// ---- Running ----------------------------------------------------------------------------

/** Writes the whole output of a check that failed above the rows, under its name. */
function showOutput(c) {
    const lines = [...c.output];
    while (lines.length && !stripVTControlCharacters(lines[0]).trim()) lines.shift();
    while (lines.length && !stripVTControlCharacters(lines.at(-1)).trim()) lines.pop();
    board.write([
        '',
        `${dots.full('red')} ${styleText('bold', c.name)} ${styleText('dim', `${c.label} · ${c.note}`)}`,
        // Some tools colour their output even when it is piped
        ...lines.map((line) => `  ${tty ? line : stripVTControlCharacters(line)}`),
        '',
    ]);
}

function finish(c, passed, note) {
    c.ms = c.startedAt === undefined ? undefined : performance.now() - c.startedAt;
    c.state = passed ? 'passed' : 'failed';
    c.note = note;
    if (!passed) showOutput(c);
    else if (!tty) board.print(c.name, 'info', `passed · ${statusText(c)}`);
    if (checks.every((other) => other.state !== 'running')) {
        finishedMs = performance.now() - startedAt;
        board.close();
        process.exit(failed().length ? 1 : 0);
    }
    board.refresh();
}

async function start(c) {
    if (c.needsDb) {
        // phpunit.xml points the tests at villfind_testing, on the server of backend/.env
        const envFile = path.join(root, 'backend', '.env');
        const env = fs.existsSync(envFile) ? parseEnv(fs.readFileSync(envFile, 'utf8')) : {};
        const db = { host: env.DB_HOST || '127.0.0.1', port: Number(env.DB_PORT) || 3306 };
        if (!(await isListening(db))) {
            c.output = [
                `Nothing answers on ${db.host}:${db.port}: start it with npm run dev -- db, or the whole stack with npm run dev.`,
            ];
            return finish(c, false, 'MySQL is not running');
        }
    }
    c.startedAt = performance.now();
    c.child = run({
        ...npmScript(c.script),
        cwd: root,
        // The tools colour their output only on a terminal, and the output of a failure is shown
        // on one. Some colour whenever FORCE_COLOR is set, even to 0: without a terminal it is not.
        env: tty ? { FORCE_COLOR: '1' } : {},
        onLine: (line) => c.output.push(line),
        onExit: (code, reason) => {
            c.child = null;
            if (interrupted) return;
            const text = stripVTControlCharacters(c.output.join('\n'));
            const result = c.result(text);
            finish(c, code === 0, result ?? (code === 0 ? null : reason));
        },
    });
}

process.on('SIGINT', () => {
    interrupted = true;
    checks.forEach((c) => forceKill(c.child));
    board.close();
    process.exit(130);
});
process.on('exit', () => checks.forEach((c) => forceKill(c.child)));

board.refresh();
checks.forEach(start);
