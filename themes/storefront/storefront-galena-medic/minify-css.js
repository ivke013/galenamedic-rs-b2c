const fs = require('fs');
const path = require('path');
const input = path.join(__dirname, 'assets/assets/css/style.css');
const output = path.join(__dirname, 'assets/assets/css/style.min.css');
let css = fs.readFileSync(input, 'utf8');
// Remove block comments (keep /*! ... */ license blocks)
css = css.replace(/\/\*(?!\!)[\s\S]*?\*\//g, '');
// Collapse whitespace (spaces, newlines, tabs) to single space
css = css.replace(/\s+/g, ' ').trim();
fs.writeFileSync(output, css);
console.log('Minified:', output);
