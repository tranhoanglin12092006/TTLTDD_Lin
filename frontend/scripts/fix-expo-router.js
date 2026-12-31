const fs = require('fs');
const path = require('path');

// Sửa lỗi expo-router ~58.0.34 trên iOS Expo Go:
// getRootURL() trả về "" (chuỗi rỗng) khiến kiểm tra truthy `url ? ...` / `url && ...`
// trong useLinking.js và useLinking.native.js đánh giá sai thành undefined/false.
const patches = [
  {
    file: path.join(__dirname, '..', 'node_modules', 'expo-router', 'build', 'fork', 'useLinking.js'),
    buggy: 'let path = url ? (0, _extractPathFromURL.extractExpoPathFromURL)(prefixes, url) : undefined;',
    fixed: 'let path = url != null ? (0, _extractPathFromURL.extractExpoPathFromURL)(prefixes, url) : undefined;',
  },
  {
    file: path.join(__dirname, '..', 'node_modules', 'expo-router', 'build', 'fork', 'useLinking.native.js'),
    buggy: 'const shouldParseURL = url && (!filter || filter(url));',
    fixed: 'const shouldParseURL = url != null && (!filter || filter(url));',
  },
];

for (const { file, buggy, fixed } of patches) {
  if (!fs.existsSync(file)) continue;
  const source = fs.readFileSync(file, 'utf8');
  const name = path.basename(file);
  if (source.includes(buggy)) {
    fs.writeFileSync(file, source.replace(buggy, fixed), 'utf8');
    console.log(`[fix-expo-router] Patched ${name} for empty initial URL on iOS Expo Go.`);
  } else if (source.includes(fixed)) {
    console.log(`[fix-expo-router] ${name} already patched.`);
  } else {
    console.warn(`[fix-expo-router] Expected pattern not found in ${name}; skipped.`);
  }
}
