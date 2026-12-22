// Makes resources/js/react-jsx from resources/js/react, for apps without TypeScript.
// With --check it changes nothing and fails if they're out of step.
import { mkdirSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import prettier from 'prettier';
import ts from 'typescript';

const from = new URL('../resources/js/react/', import.meta.url);
const to = new URL('../resources/js/react-jsx/', import.meta.url);
const check = process.argv.includes('--check');
let stale = false;

mkdirSync(to, { recursive: true });
for (const name of readdirSync(from).filter((file) => file.endsWith('.tsx'))) {
    const { outputText } = ts.transpileModule(readFileSync(new URL(name, from), 'utf8'), {
        fileName: name,
        compilerOptions: { target: ts.ScriptTarget.ESNext, module: ts.ModuleKind.ESNext, jsx: ts.JsxEmit.Preserve },
    });
    const text = await prettier.format(outputText, { parser: 'babel', singleQuote: true, tabWidth: 4, printWidth: 150 });
    const target = new URL(name.replace(/\.tsx$/, '.jsx'), to);
    if (check) {
        let current = '';
        try {
            current = readFileSync(target, 'utf8');
        } catch {}
        if (current !== text) {
            stale = true;
            console.error(`${name} has changed: run "npm run build:jsx"`);
        }
    } else {
        writeFileSync(target, text);
    }
}
process.exit(stale ? 1 : 0);
