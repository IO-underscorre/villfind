/**
 * The status board of `npm run dev` and `npm run check`: a heading and one row per process, kept
 * at the bottom of the terminal and drawn again after every line written above them. Without a
 * terminal (output piped, CI) there are no rows: only the lines are written.
 */
import { stripVTControlCharacters, styleText } from 'node:util';

export const tty = Boolean(process.stdout.isTTY);
export const seconds = (ms) => `${(ms / 1000).toFixed(1)} s`;
export const plural = (n, word) => `${n} ${word}${n === 1 ? '' : 's'}`;

const columns = () => process.stdout.columns || 80;
const visible = (text) => stripVTControlCharacters(text).length;
const clock = () => new Date().toTimeString().slice(0, 8);
const spinnerFrames = '⠋⠙⠹⠸⠼⠴⠦⠧⠇⠏';

/**
 * The symbols at the start of a row: a spinner while the process is at work, a full dot in the
 * colour of how it went while it runs or once it is done, an empty dot when there is no process.
 */
export const dots = {
    spinner: () =>
        styleText('cyan', spinnerFrames[Math.floor(performance.now() / 80) % spinnerFrames.length]),
    full: (color) => styleText(color, '●'),
    empty: () => styleText('gray', '○'),
};

/**
 * Creates the board. Each item has a `name` and a `label`; for each, `dot` gives its symbol,
 * `status` the text after the label and `failed` whether that text is red. `summary` is the right
 * end of the heading, `hint` the line under the rows, `busy` whether something moves, to draw
 * again ten times a second. `sources` are more names that write lines above the rows.
 */
export function createBoard({
    title,
    items,
    dot,
    status,
    failed,
    summary,
    hint,
    busy,
    sources = [],
}) {
    const names = [...items.map((item) => item.name), ...sources];
    const nameWidth = Math.max(...names.map((name) => name.length));
    const labelWidth = Math.max(...items.map((item) => item.label.length));
    let footerHeight = 0;
    let closed = false;
    // The last line printed above the rows, which a repetition of it replaces
    let lastLine = null;

    function row(item) {
        const head = ` ● ${item.name.padEnd(nameWidth)}  ${item.label.padEnd(labelWidth)}  `;
        // A row longer than the terminal would wrap, and the next redraw would go up too few lines
        const text = (head + status(item)).slice(0, columns() - 1);
        return (
            text.slice(0, 1) +
            dot(item) +
            styleText('bold', text.slice(2, 3 + nameWidth)) +
            text.slice(3 + nameWidth, head.length) +
            styleText(failed(item) ? 'red' : 'dim', text.slice(head.length))
        );
    }

    function footer() {
        const rows = items.map(row);
        const width = Math.min(columns() - 1, Math.max(52, ...rows.map(visible)));
        const left = `${styleText('dim', '──')} ${styleText('bold', title)} `;
        const right = ` ${summary()} ${styleText('dim', '──')}`;
        const fill = Math.max(1, width - visible(left) - visible(right));
        return [
            left + styleText('dim', '─'.repeat(fill)) + right,
            ...rows,
            styleText('dim', ` ${hint()}`.slice(0, columns() - 1)),
        ];
    }

    /** Erases the rows (and `replace` terminal rows above them), writes the lines, draws the rows. */
    function draw(lines, replace = 0) {
        const up = footerHeight + replace;
        const rows = footer();
        process.stdout.write(
            (up ? `\x1b[${up}A\r\x1b[0J` : '') +
                lines.map((line) => `${line}\n`).join('') +
                rows.join('\n') +
                '\n',
        );
        footerHeight = rows.length;
    }

    /** Draws the rows again, after a change of state. */
    function refresh() {
        if (tty && !closed) draw([]);
    }

    /** Writes lines above the rows as they are. */
    function write(lines) {
        if (closed) return;
        lastLine = null;
        if (tty) draw(lines);
        else for (const line of lines) process.stdout.write(`${line}\n`);
    }

    /**
     * Writes "10:42:03 api     error  message" above the rows. The same line again, right after
     * itself, is counted on it, "(×3)", instead of written twice.
     */
    function print(source, level, text) {
        if (closed) return;
        const tag = {
            error: styleText('red', 'error'),
            warning: styleText('yellow', 'warn '),
            info: '     ',
        }[level];
        const message = level === 'info' ? styleText('dim', text) : text;
        const key = `${source} ${level} ${text}`;
        const repeated = tty && lastLine?.key === key;
        const count = repeated ? lastLine.count + 1 : 1;
        const line =
            `${styleText('dim', clock())} ${source.padEnd(nameWidth)} ${tag} ${message}` +
            (count > 1 ? styleText('dim', ` (×${count})`) : '');
        if (!tty) return process.stdout.write(`${line}\n`);
        draw([line], repeated ? lastLine.rows : 0);
        lastLine = { key, count, rows: Math.max(1, Math.ceil(visible(line) / columns())) };
    }

    /** Draws the rows one last time: nothing is written after. */
    function close() {
        if (closed) return;
        clearInterval(ticker);
        if (tty) {
            draw([]);
            process.stdout.write('\x1b[?25h');
        } else {
            process.stdout.write(` ${hint()}\n`);
        }
        closed = true;
    }

    const ticker = setInterval(() => {
        if (busy()) refresh();
    }, 100);
    if (tty) process.stdout.write('\x1b[?25l');
    process.on('exit', () => tty && process.stdout.write('\x1b[?25h'));
    process.stdout.on('resize', refresh);

    return { refresh, write, print, close };
}
