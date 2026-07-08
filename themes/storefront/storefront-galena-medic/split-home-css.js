/**
 * Keeps only HOME 1 + shared in style.css.
 * Moves home 2, 3, 4, 5 to style-other-homes.css (not loaded by default).
 */
const fs = require('fs');
const path = require('path');
const stylePath = path.join(__dirname, 'assets/assets/css/style.css');
const otherPath = path.join(__dirname, 'assets/assets/css/style-other-homes.css');

// Home-1 hero blocks (correct 5-line format) to insert into style.css
const home1HeroBlocks = [1, 2, 3, 4].map((n) =>
  `  .md\\:bg-\\[url\\(\\.\\.\\/images\\/home-1\\/hero-${n}\\.png\\)\\] {
    @media (width >= 48rem) {
      background-image: url(../images/home-1/hero-${n}.png);
    }
  }`
);

// ---- Read style.css and extract home-2 blocks
const lines = fs.readFileSync(stylePath, 'utf8').split('\n');
const home2Blocks = [];
const keepLines = [];
let i = 0;
let heroInsertIndex = -1;

function isHome2(line) {
  return line.includes('home-2');
}

while (i < lines.length) {
  const line = lines[i];
  const isUtility = line.includes('bg-') && line.includes('url') && !line.includes('background-image') && !line.includes('@media') && isHome2(line) && line.trim().startsWith('.');
  const isHero = line.includes('md') && line.includes('bg-') && line.includes('url') && line.includes('hero') && isHome2(line);
  const isLgBefore = line.includes('lg') && line.includes('before') && isHome2(line) && line.includes('url');

  if (isUtility) {
    home2Blocks.push(lines.slice(i, i + 3).join('\n'));
    i += 3;
    continue;
  }
  if (isHero) {
    if (heroInsertIndex === -1) heroInsertIndex = keepLines.length;
    home2Blocks.push(lines.slice(i, i + 5).join('\n'));
    i += 5;
    continue;
  }
  if (isLgBefore) {
    home2Blocks.push(lines.slice(i, i + 8).join('\n'));
    i += 8;
    continue;
  }
  keepLines.push(line);
  i++;
}

// Insert home-1 hero blocks where home-2 heroes were
if (heroInsertIndex >= 0) {
  const before = keepLines.slice(0, heroInsertIndex);
  const after = keepLines.slice(heroInsertIndex);
  keepLines.length = 0;
  keepLines.push(...before, ...home1HeroBlocks, '', ...after);
}

// style-other-homes: home-2 blocks + existing home-3,4,5 (skip home-1)
const otherRaw = fs.readFileSync(otherPath, 'utf8');
const otherLines = otherRaw.split('\n');
const otherBlocks2345 = [];
let j = 0;
while (j < otherLines.length) {
  const l = otherLines[j];
  if (l.includes('home-1')) {
    j++;
    continue;
  }
  const util = l.includes('bg-') && l.includes('url') && !l.includes('background-image') && !l.includes('@media') && (l.includes('home-3') || l.includes('home-4') || l.includes('home-5'));
  const hero = l.includes('md') && l.includes('bg-') && l.includes('url') && l.includes('hero') && (l.includes('home-3') || l.includes('home-4') || l.includes('home-5'));
  if (util) {
    otherBlocks2345.push(otherLines.slice(j, j + 3).join('\n'));
    j += 3;
    continue;
  }
  if (hero) {
    const block = otherLines.slice(j, j + 3).join('\n') + '\n    }\n  }';
    otherBlocks2345.push(block);
    j += 3;
    continue;
  }
  j++;
}

const newOtherContent = [
  '/* home 2, 3, 4, 5 only – not loaded by default. */',
  '',
  ...home2Blocks,
  '',
  ...otherBlocks2345,
  '',
].join('\n');

fs.writeFileSync(stylePath, keepLines.join('\n'));
fs.writeFileSync(otherPath, newOtherContent);

console.log('Kept home 1 in style.css; moved', home2Blocks.length, 'home-2 blocks +', otherBlocks2345.length, 'home-3/4/5 blocks to style-other-homes.css');
