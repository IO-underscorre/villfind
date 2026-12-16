/**
 * The documents still match the repository. In the Markdown files, every link leads to a file that
 * exists, and to a heading of it when it names one (`SETUP.md#6-first-run`); every path in
 * backticks is a file or folder of the repository; every name placed in a file ("`supported_locales`
 * in `backend/config/app.php`") is in that file; and every document is in the map of README.md and
 * in the table of CONTRIBUTING.md. Everywhere, code comments included, every section cited by name
 * ("Commits" in CONTRIBUTING.md, or (see "Commits") within its own document) is a heading of that
 * document. A renamed file, name or heading then fails here instead of leaving a document wrong.
 * See "Where things are written" in CONTRIBUTING.md.
 *
 * Run with `npm run test:docs`, on Node's own test runner: no dependency, no build.
 */
import { strict as assert } from 'node:assert';
import { execFileSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import { join, posix } from 'node:path';
import { describe, it } from 'node:test';
import { fileURLToPath } from 'node:url';

const ROOT = fileURLToPath(new URL('..', import.meta.url));

const git = (args, input) => execFileSync('git', args, { cwd: ROOT, input, encoding: 'utf8' });

/**
 * The files of the repository, tracked or new, as paths from its root with `/`; what Git ignores
 * (dependencies, builds, logs, local settings) isn't part of it.
 */
const FILES = git(['ls-files', '--cached', '--others', '--exclude-standard'])
    .split('\n')
    .filter((path) => path && existsSync(join(ROOT, path)));
/** Every folder that holds one of those files. */
const DIRS = [
    ...new Set(
        FILES.flatMap((path) =>
            path
                .split('/')
                .slice(0, -1)
                .map((_, i, parts) => parts.slice(0, i + 1).join('/')),
        ),
    ),
];
const DOCUMENTS = FILES.filter((path) => path.endsWith('.md'));
/** The code and configuration files whose comments can cite a document. */
const SOURCES = FILES.filter(
    (path) => /\.(js|mjs|vue|php|scss|ya?ml|html|sh)$/.test(path) && !path.endsWith('.blade.php'),
);

const read = (path) => readFileSync(join(ROOT, path), 'utf8');

/** File extensions that make a word in backticks a path to check. */
const PATH_EXTENSION = /\.(js|mjs|vue|php|scss|css|md|json|xml|ya?ml|html|sh)$/;
/** Folders a path in backticks can start from, even without an extension. */
const PATH_ROOTS = /^(backend|frontend|scripts|tests|\.github|\.vscode)\//;

/**
 * The file or folder a document means by `path`: relative to the document, from the root, or, for
 * a bare name like `ReviewsApiTest.php`, any file of that name. Undefined if there is none.
 */
function resolvePath(path, from) {
    const clean = path.replace(/\/$/, '');
    const candidates = [posix.join(posix.dirname(from), clean), posix.normalize(clean)];
    const exact = candidates.find((c) => FILES.includes(c) || DIRS.includes(c));
    if (exact) return exact;
    if (PATH_ROOTS.test(path)) return undefined;
    return [...FILES, ...DIRS].find((p) => p.endsWith(`/${clean}`));
}

/**
 * The paths among these that Git ignores: files made on each machine or at run time
 * (`backend/.env`, `frontend/dist/`, the logs), which a document may name without the repository
 * having them.
 */
function ignoredByGit(paths) {
    if (!paths.length) return new Set();
    try {
        return new Set(
            git(['check-ignore', '--no-index', '--stdin'], paths.join('\n')).split('\n'),
        );
    } catch (error) {
        // Exit code 1: none of them is ignored
        if (error.status === 1) return new Set();
        throw error;
    }
}

/** A document's text without its code blocks, in one line. */
const prose = (text) => text.replace(/^ *```[\s\S]*?^ *```/gm, '').replace(/\s+/g, ' ');

/** A code file's text in one line, without the comment markers at the start of its lines. */
const comments = (text) => text.replace(/^\s*(\*|\/\/|#|<!--|\|)?/gm, '').replace(/\s+/g, ' ');

/**
 * The headings of a document, outside its code blocks, and the bold lines that head a group of
 * rules ("**Accounts**"), without their formatting.
 */
function headingsOf(path) {
    return read(path)
        .replace(/^ *```[\s\S]*?^ *```/gm, '')
        .split('\n')
        .map(
            (line) =>
                /^#{1,6}\s+(.*?)\s*#*$/.exec(line)?.[1] ?? /^\*\*([^*]+)\*\*$/.exec(line)?.[1],
        )
        .filter((name) => name !== undefined)
        .map((name) => name.replace(/[`*_]/g, ''));
}

/** The anchors GitHub gives a document's headings: `## 6. First run` → `6-first-run`. */
function anchorsOf(path) {
    const seen = new Map();
    return new Set(
        headingsOf(path).map((name) => {
            const slug = name
                .toLowerCase()
                .replace(/[^\p{L}\p{N}\s_-]/gu, '')
                .replace(/\s/g, '-');
            const count = seen.get(slug) ?? 0;
            seen.set(slug, count + 1);
            return count ? `${slug}-${count}` : slug;
        }),
    );
}

/** A document named in prose: `X.md`, in backticks or not, maybe a link. */
const DOC = String.raw`\[?\x60?([\w./-]+\.md)\x60?\]?(?:\([^)]*\))?`;
/** "Section" in DOC. */
const SECTION_IN = new RegExp(String.raw`"([^"]+)" in ${DOC}`, 'g');
/** DOC ("Section" and "Other"), or DOC, "Section". */
const DOC_SECTIONS = new RegExp(String.raw`${DOC},? \(?((?:"[^"]+"(?:,? (?:and|or) |, )?)+)`, 'g');
/** see "Section", with no document after it: a section of the document it is written in. */
const SEE_SECTION = new RegExp(String.raw`\bsee "([^"]+)"(?! in ${DOC})`, 'g');

/**
 * Every section a text cites, as [document, section] pairs. In a document, a section cited without
 * one (see "Section") is the document's own, and comes with a null document.
 */
function citedSections(text, isDocument) {
    const cited = [];
    for (const [, section, doc] of text.matchAll(SECTION_IN)) cited.push([doc, section]);
    for (const [, doc, list] of text.matchAll(DOC_SECTIONS)) {
        for (const [, section] of list.matchAll(/"([^"]+)"/g)) cited.push([doc, section]);
    }
    if (isDocument) {
        for (const [, section] of text.matchAll(SEE_SECTION)) cited.push([null, section]);
    }
    return cited;
}

describe('the documents', () => {
    it('link only to files and headings that exist', () => {
        const broken = [];
        for (const doc of DOCUMENTS) {
            for (const [, target] of prose(read(doc)).matchAll(/\]\(([^)\s]+)\)/g)) {
                if (/^[a-z]+:/.test(target)) continue;
                const [file, anchor] = target.split('#');
                const path = file ? posix.normalize(posix.join(posix.dirname(doc), file)) : doc;
                if (!existsSync(join(ROOT, path))) broken.push(`${doc}: ${target}`);
                else if (anchor && path.endsWith('.md') && !anchorsOf(path).has(anchor)) {
                    broken.push(`${doc}: no heading #${anchor} in ${path}`);
                }
            }
        }
        assert.deepEqual(broken, []);
    });

    it('name only files and folders that exist', () => {
        const missing = [];
        for (const doc of DOCUMENTS) {
            for (const [, word] of prose(read(doc)).matchAll(/`([^`\s]+)`/g)) {
                // Placeholders, patterns, URLs, addresses on the site (/api/villains), bare extensions
                // (.vue) and the settings made on each machine from their .env.example aren't paths of
                // the repository.
                if (/[<>*{}$=:()~…]/.test(word) || /^(\/|\.\w+$)/.test(word)) continue;
                if (/(^|\/)\.env(\.(?!example$)\w+)?$/.test(word)) continue;
                if (!PATH_EXTENSION.test(word) && !PATH_ROOTS.test(word)) continue;
                if (!resolvePath(word, doc)) missing.push([doc, word]);
            }
        }
        const ignored = ignoredByGit([...new Set(missing.map(([, word]) => word))]);
        assert.deepEqual(
            missing
                .filter(([, word]) => !ignored.has(word))
                .map(([doc, word]) => `${doc}: ${word}`),
            [],
        );
    });

    it('place names in the files that have them', () => {
        const misplaced = [];
        const placed = new RegExp(
            String.raw`\x60(\w+)(?:\(\))?\x60,? (?:in|of|from|\() ?\[?\x60([\w./-]+\.\w+)\x60`,
            'g',
        );
        for (const doc of DOCUMENTS) {
            for (const [, name, file] of prose(read(doc)).matchAll(placed)) {
                const path = resolvePath(file, doc);
                if (path && !new RegExp(String.raw`\b${name}\b`).test(read(path))) {
                    misplaced.push(`${doc}: ${name} isn't in ${path}`);
                }
            }
        }
        assert.deepEqual(misplaced, []);
    });

    it('are all in the map of README.md and the table of CONTRIBUTING.md', () => {
        const map = read('README.md');
        const table = /## Where things are written\n([\s\S]*?)\n## /.exec(
            read('CONTRIBUTING.md'),
        )?.[1];
        assert.ok(table, 'CONTRIBUTING.md has "Where things are written"');
        const missing = [];
        // The guides at the root, and the README of a folder.
        for (const doc of DOCUMENTS.filter((p) => !p.includes('/') || p.endsWith('/README.md'))) {
            const folder = posix.dirname(doc);
            if (doc !== 'README.md' && doc !== 'CLAUDE.md' && !map.includes(`](${doc})`)) {
                missing.push(`README.md doesn't link to ${doc}`);
            }
            const named = folder === '.' ? `\`${doc}\`` : `\`${folder}/\``;
            if (doc !== 'CONTRIBUTING.md' && !table.includes(named)) {
                missing.push(`CONTRIBUTING.md doesn't name ${named}`);
            }
        }
        assert.deepEqual(missing, []);
    });

    it('cite sections by the names they have, in documents and in code', () => {
        const wrong = [];
        const texts = [
            ...DOCUMENTS.map((path) => [path, prose(read(path)), true]),
            ...SOURCES.map((path) => [path, comments(read(path)), false]),
        ];
        for (const [path, text, isDocument] of texts) {
            for (const [doc, section] of citedSections(text, isDocument)) {
                const target = doc === null ? path : resolvePath(doc, path);
                if (!target) wrong.push(`${path}: no document ${doc}`);
                else if (!headingsOf(target).includes(section)) {
                    wrong.push(`${path}: no "${section}" in ${target}`);
                }
            }
        }
        assert.deepEqual(wrong, []);
    });
});
