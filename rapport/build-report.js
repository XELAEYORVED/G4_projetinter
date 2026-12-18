const fs = require('fs');

const oldPath = 'rapport/Sauvegarde-et-restauration-Inventaire.html';
const bodyPath = 'rapport/nouveau-corps.html';
const logoPath = 'srv-linux-almalinux/payload/inventaire/public_intranet/assets/img/logo.svg';

const oldHtml = fs.readFileSync(oldPath, 'utf8');
const styleMatch = oldHtml.match(/<style>[\s\S]*?<\/style>/);
if (!styleMatch) {
  throw new Error('Style introuvable dans le rapport existant.');
}
const style = styleMatch[0];
let body = fs.readFileSync(bodyPath, 'utf8');

const svg = fs
  .readFileSync(logoPath, 'utf8')
  .replace(/#18181b/g, '#ffffff')
  .replace(/#ededed/g, '#ffffff');
const logoUri = 'data:image/svg+xml;base64,' + Buffer.from(svg).toString('base64');
body = body.replace('__LOGO_DATA_URI__', logoUri);

const html = `<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>L'Inventaire — Sécurité, partitionnement et sauvegarde</title>
${style}
</head>
<body>
${body}
</body>
</html>
`;

fs.writeFileSync(oldPath, html, 'utf8');
console.log('written', oldPath, html.length);
