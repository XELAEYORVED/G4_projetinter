// L'Inventaire — build du front : Tailwind (front/app.css) + JS + police → public_intranet/ et public_extranet/.
// `npm run build` : une compilation minifiée. `npm run dev` : recompile à chaque modification des vues ou du CSS.
import { spawn } from 'node:child_process';
import { copyFileSync, mkdirSync, readdirSync, watch } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const racine = join(dirname(fileURLToPath(import.meta.url)), '..');
const espaces = ['public_intranet', 'public_extranet'];
const surveiller = process.argv.includes('--watch');
const tailwind = join(racine, 'node_modules', '.bin', process.platform === 'win32' ? 'tailwindcss.cmd' : 'tailwindcss');

/** Copie un fichier dans assets/<dossier>/ des deux espaces. */
function copierDansEspaces(source, dossier) {
    for (const espace of espaces) {
        const cible = join(racine, espace, 'assets', dossier);
        mkdirSync(cible, { recursive: true });
        copyFileSync(source, join(cible, source.split(/[\\/]/).pop()));
    }
}

// Police Inter (variable, auto-hébergée : la CSP n'autorise que 'self')
const polices = join(racine, 'node_modules', '@fontsource-variable', 'inter', 'files');
for (const f of ['inter-latin-wght-normal.woff2', 'inter-latin-ext-wght-normal.woff2']) {
    copierDansEspaces(join(polices, f), 'fonts');
}

// Scripts (fichiers séparés : la CSP interdit le JavaScript dans la page)
const dossierJs = join(racine, 'front', 'js');
const copierJs = () => readdirSync(dossierJs).filter((f) => f.endsWith('.js'))
    .forEach((f) => copierDansEspaces(join(dossierJs, f), 'js'));
copierJs();

// Images (logo, favicon)
const dossierImg = join(racine, 'front', 'img');
readdirSync(dossierImg).forEach((f) => copierDansEspaces(join(dossierImg, f), 'img'));

// CSS : une compilation Tailwind par espace
for (const espace of espaces) {
    const args = ['-i', join(racine, 'front', 'app.css'), '-o', join(racine, espace, 'assets', 'css', 'app.css')];
    args.push(surveiller ? '--watch' : '--minify');
    const p = spawn(tailwind, args, { stdio: 'inherit', shell: process.platform === 'win32' });
    p.on('exit', (code) => { if (code) process.exit(code); });
}

if (surveiller) {
    watch(dossierJs, () => { copierJs(); console.log('JS copié'); });
}
