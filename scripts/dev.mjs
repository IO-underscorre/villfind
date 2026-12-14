/**
 * `npm run dev`: starts the showcase Vite, Laravel, the queue worker and MySQL, plus the Stripe
 * CLI and Mailpit when backend/.env uses them, and keeps one status row for each at the bottom
 * of the terminal (lib/board.mjs): its symbol (see dot()), its address, how long it took to
 * start, what it has done since and how many errors and warnings it reported. Above the rows
 * scroll only errors and warnings, from the processes' output and from Laravel's log in
 * backend/storage/logs; the full output of each process goes to .dev-logs/<name>.log.
 *
 * `npm run dev -- db` starts only the services named, with the ones they wait for: `queue`
 * brings `db`. A name that is not a service, or one that backend/.env does not use, exits with 2.
 *
 * MySQL and Mailpit are started only when nothing listens on their port yet: a server already
 * running (a Windows service, `npm run dev -- db` in another terminal) is used and left running.
 * Ctrl+C stops the rest; pressed twice, it kills what is still stopping.
 *
 * There are no keyboard shortcuts on purpose: reading single keys turns off, on Windows, the
 * Ctrl+C that the console sends to every process, and mysqld needs it to stop cleanly.
 */
import fs from 'node:fs';
import { createRequire } from 'node:module';
import path from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';
import { parseEnv, stripVTControlCharacters, styleText } from 'node:util';
import { createBoard, dots, plural, seconds, tty } from './lib/board.mjs';
import { forceKill, isListening, run } from './lib/processes.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const backend = path.join(root, 'backend');
const frontend = path.join(root, 'frontend');
const logDir = path.join(root, '.dev-logs');
const laravelLogDir = path.join(backend, 'storage', 'logs');
const isWindows = process.platform === 'win32';
const localHosts = ['127.0.0.1', 'localhost', '::1'];

// Only the database, queue, mail and webhook settings are read: the file also holds keys,
// never printed.
const envFile = path.join(backend, '.env');
const env = fs.existsSync(envFile) ? parseEnv(fs.readFileSync(envFile, 'utf8')) : {};
const dbHost = env.DB_HOST || '127.0.0.1';
const dbPort = Number(env.DB_PORT) || 3306;
const usesMysql = ['mysql', 'mariadb'].includes(env.DB_CONNECTION || 'mysql');
// A webhook secret means the Stripe CLI forwards the events here (docs/SETUP.md)
const usesStripeCli = Boolean(env.STRIPE_WEBHOOK_SECRET);
const usesMailpit =
    env.MAIL_MAILER === 'smtp' &&
    Number(env.MAIL_PORT) === 1025 &&
    localHosts.includes(env.MAIL_HOST);

// What a fresh clone lacks, said in the row of the service that needs it
const backendMissing = !fs.existsSync(envFile)
    ? 'backend/.env missing: see docs/SETUP.md'
    : !fs.existsSync(path.join(backend, 'vendor', 'autoload.php'))
      ? 'run composer install in backend/'
      : null;
let viteBin = null;
try {
    const vitePackage = createRequire(path.join(frontend, 'package.json')).resolve(
        'vite/package.json',
    );
    viteBin = path.join(path.dirname(vitePackage), 'bin', 'vite.js');
} catch {
    // reported in the web row
}

/** Whether a line of output is an error or a warning worth showing, by the words PHP, Laravel, Vite and Mailpit use. */
function classify(line) {
    if (/\b(errors?|erro|fatal|exception|fail(ed|ure)?)\b/i.test(line)) return 'error';
    if (/\b(warn(ing)?|deprecated)\b/i.test(line)) return 'warning';
    return null;
}

/**
 * The processes, in the order of their rows. Their commands are written only here, not as
 * scripts of package.json: through npm each would run under a process of npm, which its row
 * would follow (its start, its end, the kill) instead of the service's.
 *
 * `missing` is what a fresh clone lacks to start it, said in its row; `unused` why backend/.env
 * does not use an optional service, which then has no row. `port` is where the service answers
 * once ready; `readyLine` marks it ready instead, for a service without a port; `reuse` takes a
 * server already on the port as it is; `after` names the service it waits for; `activity`
 * counts the lines that mean work done, for the row.
 */
const all = [
    {
        name: 'web',
        label: 'http://localhost:5174',
        command: process.execPath,
        args: [viteBin],
        cwd: frontend,
        missing: viteBin ? null : 'run npm install',
        port: { host: 'localhost', port: 5174 },
        activity: { line: /\b(hmr update|page reload)\b/, text: (n) => plural(n, 'update') },
    },
    {
        name: 'api',
        label: 'http://127.0.0.1:8000',
        command: 'php',
        args: ['artisan', 'serve', '--host=127.0.0.1', '--port=8000'],
        cwd: backend,
        missing: backendMissing,
        port: { host: '127.0.0.1', port: 8000 },
        // "2026-01-01 10:00:00 /api/villains ...... ~ 0.5ms": the readiness checks have no path
        activity: {
            line: /^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d \/\S*/,
            text: (n) => plural(n, 'request'),
        },
    },
    {
        name: 'queue',
        label: `${env.QUEUE_CONNECTION || 'database'} queue`,
        command: 'php',
        args: ['artisan', 'queue:listen', '--tries=3', '--timeout=60'],
        cwd: backend,
        missing: backendMissing,
        readyLine: /Processing jobs from/,
        // the worker reads the jobs table: started before MySQL, it would fail at every poll
        after: usesMysql ? 'db' : null,
        activity: { line: /\bDONE$/, text: (n) => `${plural(n, 'job')} done` },
    },
    {
        name: 'stripe',
        unused: usesStripeCli ? null : 'set STRIPE_WEBHOOK_SECRET in backend/.env (docs/SETUP.md)',
        label: 'webhooks → api',
        command: 'stripe',
        args: ['listen', '--forward-to', 'http://127.0.0.1:8000/api/stripe/webhook'],
        cwd: root,
        readyLine: /\bReady!/,
        // "<--  [500] POST http://…": the API refused an event
        classify: (line) => (/<--\s+\[[45]\d\d\]/.test(line) ? 'error' : classify(line)),
        activity: { line: /-->/, text: (n) => plural(n, 'event') },
    },
    {
        name: 'mail',
        unused: usesMailpit
            ? null
            : 'send the emails to 127.0.0.1:1025 in backend/.env (docs/SETUP.md)',
        label: 'http://127.0.0.1:8025',
        command: 'mailpit',
        // Mailpit listens on every network interface by default: the inbox stays on this computer
        args: ['--listen', '127.0.0.1:8025', '--smtp', '127.0.0.1:1025'],
        cwd: root,
        port: { host: '127.0.0.1', port: 1025 },
        reuse: true,
    },
    {
        name: 'db',
        unused: usesMysql ? null : `backend/.env uses ${env.DB_CONNECTION}, not MySQL`,
        label: `mysql://${dbHost}:${dbPort}`,
        command: localHosts.includes(dbHost) ? 'mysqld' : null,
        args: ['--console'],
        cwd: root,
        port: { host: dbHost, port: dbPort },
        reuse: true,
        // mysqld prints the same warnings at every start: only its errors are shown
        classify: (line) => (line.includes('[ERROR]') ? 'error' : null),
        // InnoDB writes its buffers to disk before stopping
        graceMs: 30000,
    },
].map((service) => ({
    classify,
    graceMs: 5000,
    state: 'pending',
    recent: [],
    done: 0,
    errors: 0,
    warnings: 0,
    ...service,
}));

/** Ends before anything starts, with exit code 2 as `npm run check` does for a wrong name. */
function refuse(message) {
    console.error(message);
    process.exit(2);
}

/**
 * The services named after `npm run dev --`, each with the ones it waits for, in the order of
 * the rows; every service in use when none is named.
 */
function select(names) {
    const unknown = names.filter((name) => !all.some((s) => s.name === name));
    if (unknown.length) {
        refuse(
            `Unknown service: ${unknown.join(', ')}. The services: ${all.map((s) => s.name).join(', ')}.`,
        );
    }
    if (!names.length) return all.filter((s) => !s.unused);

    const wanted = new Set();
    const add = (name) => {
        if (!name || wanted.has(name)) return;
        wanted.add(name);
        add(all.find((s) => s.name === name).after);
    };
    names.forEach(add);
    const selected = all.filter((s) => wanted.has(s.name));
    const unused = selected.filter((s) => s.unused);
    if (unused.length) refuse(unused.map((s) => `${s.name} is not used: ${s.unused}.`).join('\n'));
    return selected;
}

const services = select(process.argv.slice(2));
// Laravel's log is read while Laravel runs. Most of what it logs comes from the API's requests:
// it counts in that row, or in the queue's when the API is not started.
const laravel = services.find((s) => s.name === 'api') ?? services.find((s) => s.name === 'queue');

// ---- Board ------------------------------------------------------------------------------

let stopping = false;
let allReadyMs = null;
let hint = 'Ctrl+C stops everything · full output in .dev-logs/';

/**
 * A spinner while the service starts; a full dot while its process runs, green, yellow after a
 * warning, red after an error; an empty dot when there is no process, because it has not
 * started yet or it stopped (exit code 0). A process that crashed keeps a red dot.
 */
function dot(s) {
    if (s.state === 'starting') return dots.spinner();
    if (s.state === 'pending' || s.state === 'stopped') return dots.empty();
    if (s.state === 'failed') return dots.full('red');
    return dots.full(s.errors ? 'red' : s.warnings ? 'yellow' : 'green');
}

/** "0.5 s · 12 requests · 1 error": start time, work done and problems of a running service. */
function statusText(s) {
    switch (s.state) {
        case 'pending':
            return s.after ? `waiting for ${s.after}` : '';
        case 'starting':
            return seconds(performance.now() - s.startedAt);
        case 'ready':
            return [
                s.note ?? seconds(s.readyMs),
                s.done && s.activity.text(s.done),
                s.errors && plural(s.errors, 'error'),
                s.warnings && plural(s.warnings, 'warning'),
            ]
                .filter(Boolean)
                .join(' · ');
        default:
            return s.note ?? s.state;
    }
}

/** "starting…", "ready in 1.6 s", "1 down": all the services at once, for the heading. */
function summary() {
    if (stopping) return styleText('gray', 'stopped');
    const down = services.filter((s) => s.state === 'failed').length;
    const ended = services.filter((s) => s.state === 'stopped').length;
    if (down || ended) {
        return [down && styleText('red', `${down} down`), ended && `${ended} stopped`]
            .filter(Boolean)
            .join(styleText('dim', ' · '));
    }
    if (allReadyMs === null) return styleText('gray', 'starting…');
    return styleText('green', `ready in ${seconds(allReadyMs)}`);
}

const board = createBoard({
    title: 'villfind',
    items: services,
    dot,
    status: statusText,
    failed: (s) => s.state === 'failed',
    summary,
    hint: () => hint,
    busy: () => services.some((s) => s.state === 'starting'),
    sources: laravel ? ['laravel'] : [],
});

/** Shows an error or a warning of a service, and counts it in the service's row. */
function report(s, level, text, source = s.name) {
    s[level === 'error' ? 'errors' : 'warnings'] += 1;
    board.print(source, level, text);
}

function setState(s, state, note) {
    s.state = state;
    s.note = note;
    // Without a terminal there are no rows: the changes are written as lines, "ready: 1.3 s · …",
    // "failed: crashed (exit code 1) · …", "stopped · …". Only a failure is an error: a process
    // that ends with exit code 0 stopped as it should.
    if (!tty && ['ready', 'failed', 'stopped'].includes(state)) {
        const status = statusText(s);
        const text = status === state ? state : `${state}: ${status}`;
        board.print(s.name, state === 'failed' ? 'error' : 'info', `${text} · ${s.label}`);
    } else {
        board.refresh();
    }
}

// ---- Processes --------------------------------------------------------------------------

async function start(s) {
    if (s.missing) return setState(s, 'failed', s.missing);
    if (s.port && (await isListening(s.port))) {
        if (!s.reuse) return setState(s, 'failed', `port ${s.port.port} already in use`);
        s.external = true;
        return ready(s, 'already running');
    }
    if (!s.command) return setState(s, 'failed', 'not reachable');

    s.startedAt = performance.now();
    setState(s, 'starting');
    const child = run({
        command: s.command,
        args: s.args,
        cwd: s.cwd,
        logFile: path.join(logDir, `${s.name}.log`),
        // `stripe listen` prints the webhook signing secret: it stays in backend/.env only
        redact: (text) => text.replace(/whsec_\w+/g, 'whsec_…'),
        onLine: (line) => onLine(s, line),
        onExit: (code, reason) => exited(s, code, reason),
    });
    s.child = child;

    while (s.port && s.state === 'starting' && s.child === child) {
        if (await isListening(s.port)) {
            if (s.state === 'starting' && s.child === child) ready(s);
            return;
        }
        await delay(250);
    }
}

function ready(s, note) {
    s.readyMs = performance.now() - s.startedAt;
    if (services.every((other) => other === s || other.state === 'ready')) {
        allReadyMs ??= performance.now();
    }
    setState(s, 'ready', note);
    for (const other of services) {
        if (other.after === s.name && other.state === 'pending') start(other);
    }
}

function onLine(s, raw) {
    const line = stripVTControlCharacters(raw).trim();
    if (!line) return;
    const entry = { line, shown: false };
    s.recent = [...s.recent.slice(-9), entry];
    if (s.state === 'starting' && s.readyLine?.test(line)) ready(s);
    if (s.activity?.line.test(line)) {
        s.done += 1;
        board.refresh();
    }
    const level = s.classify(line);
    if (level && !stopping) {
        entry.shown = true;
        report(s, level, line);
    }
}

function exited(s, code, reason) {
    s.child = null;
    clearTimeout(s.killTimer);
    if (stopping) {
        s.state = 'stopped';
        if (services.every((other) => !other.child)) process.exit(0);
        return;
    }
    if (code === 0) return setState(s, 'stopped', 'stopped');
    // The reason a process crashed is often in lines that did not look like errors
    for (const entry of s.recent.filter((e) => !e.shown).slice(-5)) {
        board.print(s.name, 'info', entry.line);
    }
    setState(
        s,
        'failed',
        code === null && reason.endsWith('not found') ? reason : `crashed (${reason})`,
    );
}

// ---- Laravel's log ----------------------------------------------------------------------

const logOffsets = new Map();
const logLevels = {
    EMERGENCY: 'error',
    ALERT: 'error',
    CRITICAL: 'error',
    ERROR: 'error',
    WARNING: 'warning',
};

/** The entries of a piece of log: a "[date] env.LEVEL: message" line and the stack trace after it. */
function logEntries(text) {
    const entries = [];
    for (const line of text.split(/\r?\n/)) {
        const match = line.match(/^\[[^\]]+\] \w+\.([A-Z]+): (.*)$/);
        if (match) entries.push({ level: logLevels[match[1]], message: match[2], trace: [] });
        else entries.at(-1)?.trace.push(line);
    }
    return entries.filter((entry) => entry.level);
}

/**
 * An entry in one line: "QueryException: SQLSTATE[…] · backend/app/Models/Villain.php:42".
 * The place is the first one in the app's own code, which the editor's terminal opens on click:
 * the framework's files, where exceptions are thrown, are rarely where the mistake is.
 */
function describe(entry) {
    // The context is JSON, with its backslashes doubled
    const exception = entry.message.match(
        / \{"exception":"\[object\] \(([\w\\]+)\(code: [^)]*\): .* at (.+?):(\d+)\)/,
    );
    let message = entry.message.replace(/ \{"exception":.*$/, '').trim();
    if (exception) message = `${exception[1].split(/\\+/).pop()}: ${message}`;
    if (message.length > 200) message = `${message.slice(0, 199)}…`;

    const frames = [
        exception?.slice(2, 4),
        ...entry.trace.map((line) => line.match(/^#\d+ (.+?)\((\d+)\):/)?.slice(1, 3)),
    ].filter(Boolean);
    const place = frames
        .map(([file, line]) => [path.relative(root, file.replace(/\\\\/g, '\\')), line])
        .find(([file]) => /^backend[\\/](app|routes|database|config|resources)[\\/]/.test(file));
    if (!place) return message;
    return message + styleText('dim', ` · ${place[0].replaceAll('\\', '/')}:${place[1]}`);
}

/** Shows the errors and warnings Laravel wrote to its log files since the last look. */
function scanLaravelLogs(initial = false) {
    let files;
    try {
        files = fs.readdirSync(laravelLogDir).filter((file) => file.endsWith('.log'));
    } catch {
        return;
    }
    for (const file of files) {
        const full = path.join(laravelLogDir, file);
        let size;
        try {
            size = fs.statSync(full).size;
        } catch {
            continue;
        }
        let offset = initial ? size : (logOffsets.get(file) ?? 0);
        if (size < offset) offset = 0; // the file was emptied
        offset = Math.max(offset, size - 1024 * 1024);
        if (size > offset) {
            const buffer = Buffer.alloc(size - offset);
            const fd = fs.openSync(full, 'r');
            fs.readSync(fd, buffer, 0, buffer.length, offset);
            fs.closeSync(fd);
            // A line still being written is read at the next look
            const end = buffer.lastIndexOf(0x0a) + 1;
            offset += end;
            for (const entry of logEntries(buffer.subarray(0, end).toString('utf8'))) {
                report(laravel, entry.level, describe(entry), 'laravel');
            }
        }
        logOffsets.set(file, offset);
    }
}

// ---- Start and stop ---------------------------------------------------------------------

function stop() {
    if (stopping) {
        services.forEach((s) => forceKill(s.child));
        return;
    }
    clearInterval(logWatcher);

    // npm gives the prompt back as soon as Ctrl+C arrives, while the processes may still be
    // stopping: the rows are drawn one last time now, as they end, and nothing is written after.
    for (const s of services) {
        if (s.external) {
            s.note = 'already running · stays up';
            continue;
        }
        if (s.state === 'ready') s.note = statusText(s);
        if (s.state === 'pending' || s.state === 'starting') s.note = 'not started';
        if (s.state !== 'failed') s.state = 'stopped';
    }
    const db = services.find((s) => s.name === 'db');
    hint = ['Stopped', db?.child && 'MySQL stops in a few seconds', 'full output in .dev-logs/']
        .filter(Boolean)
        .join(' · ');
    stopping = true;
    board.close();

    for (const s of services.filter((s) => s.child)) {
        // On Windows Ctrl+C reaches every process of the console, these included, and each
        // stops on its own; mysqld, killed instead, would have to recover its tables at the next start
        if (!isWindows) s.child.kill('SIGTERM');
        s.killTimer = setTimeout(() => forceKill(s.child), s.graceMs);
    }
    if (services.every((s) => !s.child)) process.exit(0);
}

fs.mkdirSync(logDir, { recursive: true });
process.on('exit', () => services.forEach((s) => forceKill(s.child)));
for (const signal of ['SIGINT', 'SIGTERM', 'SIGHUP']) process.on(signal, stop);

if (laravel) scanLaravelLogs(true);
const logWatcher = laravel ? setInterval(scanLaravelLogs, 1000) : null;

board.refresh();
for (const s of services) if (!s.after) start(s);
