/**
 * The release build minifies with clean-css, which has dropped the descendant
 * space inside :has() before. Fails if any :has() selector changes meaning.
 *
 * Run: node tests/test-css-build.js
 */
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const CleanCSS = require(require.resolve('clean-css', { paths: [require.resolve('gulp-clean-css')] }));

const root = path.join(__dirname, '..', 'assets', 'css');
const source = fs.readFileSync(path.join(root, 'frontend.css'), 'utf8');

// Only the spaces around combinators are safe to remove.
const squash = (css) => css.replace(/\s*([>+~{},])\s*/g, '$1').replace(/\(\s+/g, '(');
const selectors = (css) => squash(css.replace(/\/\*[\s\S]*?\*\//g, '')).match(/[^{},]*:has\([^{},]*/g).map((s) => s.trim()).sort();

const expected = selectors(source);
assert.deepStrictEqual(selectors(new CleanCSS({ level: 2 }).minify(source).styles), expected, 'release build changes a :has() selector');
assert.deepStrictEqual(selectors(fs.readFileSync(path.join(root, 'frontend.min.css'), 'utf8')), expected, 'frontend.min.css is stale');
console.log('OK assets/css/frontend.css');
