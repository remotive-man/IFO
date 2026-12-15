/* Rebuild the committed production CSS: node tools/minify-css.js [--check]. */
'use strict';
const fs = require('node:fs');
const path = require('node:path');
const minify = function(css){let out="",quote="",space=false;for(let i=0;i<css.length;i++){let c=css[i];if(quote){out+=c;if(c==="\\\\"&&i+1<css.length)out+=css[++i];else if(c===quote)quote="";continue;}if(c==="/"&&css[i+1]==="*"){let end=css.indexOf("*/",i+2);if(end<0)throw Error("Unclosed comment");i=end+1;space=true;continue;}if(/\s/.test(c)){space=true;continue;}if(space&&out&&!/[{};]/.test(out[out.length-1])&&!/[{};]/.test(c))out+=" ";space=false;out+=c;if(c==="'"||c==='"')quote=c;if(c==="\\"&&i+1<css.length)out+=css[++i];}if(quote)throw Error("Unclosed CSS string");return out.trim()+"\n"};
const dir = path.join(__dirname, '..', 'css');
const target = path.join(dir, 'ifo.min.css');
const output = minify(fs.readFileSync(path.join(dir, 'ifo.css'), 'utf8'));
if (process.argv.includes('--check')) {
  if (fs.readFileSync(target, 'utf8') !== output) { console.error('Rebuild css/ifo.min.css'); process.exitCode = 1; }
} else { fs.writeFileSync(target, output); }
