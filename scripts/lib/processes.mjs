/**
 * The processes of `npm run dev`: started with their output read by lines,
 * checked on their port, and killed with their children.
 */
import { spawn, spawnSync } from 'node:child_process';
import fs from 'node:fs';
import net from 'node:net';

const isWindows = process.platform === 'win32';

/** Whether something accepts connections on the port. */
export function isListening({ host, port }) {
    return new Promise((resolve) => {
        const socket = net.connect({ host, port, timeout: 1000 });
        const done = (result) => {
            socket.destroy();
            resolve(result);
        };
        socket.once('connect', () => done(true));
        socket.once('timeout', () => done(false));
        socket.once('error', () => done(false));
    });
}

/**
 * Starts a process with its output piped. Each line goes to `onLine`; the output, after
 * `redact`, goes as it is to `logFile` when given. `onExit` is called once, after the last line,
 * with the exit code (null when the process was killed or could not start) and a short reason.
 */
export function run({ command, args, cwd, env, shell, logFile, redact, onLine, onExit }) {
    const output = logFile ? fs.createWriteStream(logFile) : null;
    const child = spawn(command, args, {
        cwd,
        env: { ...process.env, ...env },
        shell,
        stdio: ['ignore', 'pipe', 'pipe'],
    });
    let ended = false;
    const end = (code, reason) => {
        if (ended) return;
        ended = true;
        output?.end();
        onExit(code, reason);
    };

    for (const stream of [child.stdout, child.stderr]) {
        let rest = '';
        stream.setEncoding('utf8');
        stream.on('data', (data) => {
            const chunk = redact ? redact(data) : data;
            output?.write(chunk);
            const lines = (rest + chunk).split(/\r?\n/);
            rest = lines.pop();
            lines.forEach((line) => onLine(line));
        });
        stream.on('end', () => rest && onLine(rest));
    }
    child.on('error', (error) => {
        end(null, error.code === 'ENOENT' ? `${command} not found` : error.message);
    });
    child.on('close', (code, signal) => {
        // Windows exit codes are 32-bit: a killed process ends with 0xffffffff
        const status = code > 255 ? `0x${code.toString(16)}` : code;
        end(code, code === null ? `killed by ${signal}` : `exit code ${status}`);
    });
    return child;
}

/** Kills a process at once, with the processes it started. */
export function forceKill(child) {
    if (!child?.pid || child.exitCode !== null || child.signalCode !== null) return;
    if (isWindows) {
        // child.kill() would end only the first process: artisan serve and queue:listen run PHP
        // in children of their own, and Scoop starts each program through a shim
        spawnSync('taskkill', ['/pid', String(child.pid), '/T', '/F'], { stdio: 'ignore' });
    } else {
        child.kill('SIGKILL');
    }
}
