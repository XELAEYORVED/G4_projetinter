"""Teste les flux entre les VLAN depuis le Mac, branché tour à tour sur plusieurs ports du switch.
Auteur : Nicolas Nauts, groupe 4.

  python3 tester_reseau.py liste      affiche les étapes, les ports et les tests à faire sur SRV-LINUX
  python3 tester_reseau.py 40         configure le Mac pour le VLAN 40 et lance ses tests (idem 50, 60, 80, 10)
  python3 tester_reseau.py retour     remet le Mac en PC-ADMIN (VLAN 10, 10.20.10.50), sans test

Options : --imprimante 10.20.70.11   --carte en5
          --seulement imprimante   ne lance que les tests dont le nom contient ce mot

Avant chaque étape, brancher le câble du Mac sur le port indiqué par « liste ».
Le script change l'adresse du Mac et sa route vers 10.20.0.0/16 : c'est cette route qui
restait bloquée sur l'ancienne passerelle quand on changeait de VLAN à la main.

Si une session screen est connectée au switch (invite « -> »), le script relève aussi les
compteurs des règles ACL avant et après les tests : c'est la preuve que la règle attendue
a bien servi. Les résultats sont ajoutés à resultats_tests.md.

Lecture des résultats TCP :
  ouvert       la connexion a réussi
  fermé        la machine a répondu qu'il n'y a pas de service : l'ACL a laissé passer
  bloqué       aucune réponse : bloqué par l'ACL, ou machine absente (voir les compteurs)
  injoignable  la machine ne répond pas sur le réseau (éteinte ou pas branchée)
"""
import datetime
import os
import re
import socket
import subprocess
import sys
import tempfile
import time

ICI = os.path.dirname(os.path.abspath(__file__))
RESULTATS = os.path.join(ICI, 'resultats_tests.md')
AD, INTRA, EXTRA = '10.20.20.10', '10.20.30.20', '10.20.30.10'


def option(nom, defaut):
    if nom in sys.argv[:-1]:
        return sys.argv[sys.argv.index(nom) + 1]
    return defaut


IMP = option('--imprimante', '10.20.70.11')
CARTE = option('--carte', 'en5')
SEULEMENT = option('--seulement', '')


def postes(vlan):
    return [
        ('Passerelle', 'ping', f'10.20.{vlan}.1', None, 'OK'),
        ('DNS de SRV-AD', 'dns', 'intranet.inventaire.lan', INTRA, 'OK'),
        ('SRV-AD : SMB 445', 'tcp', AD, 445, 'OK'),
        ('Intranet en HTTPS', 'https', 'intranet.inventaire.lan', INTRA, 'OK'),
        ('Extranet 443', 'tcp', EXTRA, 443, 'Bloqué'),
        ('Imprimante 9100', 'tcp', IMP, 9100, 'OK'),
        ('Imprimante 631 (IPP)', 'tcp', IMP, 631, 'OK'),
        ('SSH du switch', 'tcp', f'10.20.{vlan}.1', 22, 'Bloqué'),
    ]


EXTERNE = [
    ('Passerelle', 'ping', '10.20.80.1', None, 'OK'),
    ('DNS de SRV-AD', 'dns', 'extranet.inventaire.lan', EXTRA, 'OK'),
    ('Extranet en HTTPS', 'https', 'extranet.inventaire.lan', EXTRA, 'OK'),
    ('Intranet 443', 'tcp', INTRA, 443, 'Bloqué'),
    ('SRV-AD : DNS 53 (TCP)', 'tcp', AD, 53, 'OK'),
    ('SRV-AD : LDAP 389', 'tcp', AD, 389, 'Bloqué'),
    ('SRV-AD : SMB 445', 'tcp', AD, 445, 'Bloqué'),
    ('Imprimante 9100', 'tcp', IMP, 9100, 'Bloqué'),
    ('SSH du switch', 'tcp', '10.20.80.1', 22, 'Bloqué'),
]

ADMIN = [
    ('Passerelle', 'ping', '10.20.10.1', None, 'OK'),
    ('SSH du switch', 'tcp', '10.20.10.1', 22, 'OK'),
    ('SSH de SRV-LINUX', 'tcp', INTRA, 22, 'OK'),
    ('Intranet en HTTPS', 'https', 'intranet.inventaire.lan', INTRA, 'OK'),
    ('Extranet en HTTPS', 'https', 'extranet.inventaire.lan', EXTRA, 'OK'),
]

ETAPES = {
    '40': dict(port='1/5', nom='ACCUEIL', ip=None, tests=postes(40)),
    '50': dict(port='1/16', nom='ASSEMBLAGE', ip=None, tests=postes(50)),
    '60': dict(port='1/28', nom='RESERVE', ip=None, tests=postes(60)),
    '80': dict(port='1/47', nom='EXTERNE', ip=None, tests=EXTERNE),
    '10': dict(port='1/3', nom='MGMT', ip='10.20.10.50', tests=ADMIN),
}

TESTS_LINUX = """\
À taper sur SRV-LINUX (les flux du serveur vers SRV-AD) :
  getent hosts intranet.inventaire.lan                         attendu : 10.20.30.20
  timeout 3 bash -c '</dev/tcp/10.20.20.10/53'; echo $?         attendu : 0 (DNS ouvert)
  timeout 3 bash -c '</dev/tcp/10.20.20.10/636'; echo $?        attendu : 0 (LDAPS ouvert)
  timeout 3 bash -c '</dev/tcp/10.20.20.10/445'; echo $?        attendu : 124 (bloqué)
  chronyc sources                                              10.20.20.10 doit apparaître si le NTP est réglé
Code 1 au lieu de 0 : l'ACL laisse passer, mais le service ne tourne pas sur SRV-AD."""


def sortie(*cmd):
    return subprocess.run(cmd, capture_output=True, text=True).stdout


def commande(*cmd):
    r = subprocess.run(cmd, capture_output=True, text=True)
    if r.returncode != 0:
        sys.exit(f'Échec de {" ".join(cmd)} : {r.stderr.strip() or r.stdout.strip()}')


# ---------- configuration du Mac ----------

def service():
    texte = sortie('networksetup', '-listnetworkserviceorder')
    m = re.search(r'^\(\d+\) (.+)\n\(Hardware Port: .*, Device: ' + re.escape(CARTE) + r'\)', texte, re.M)
    if not m:
        sys.exit(f'Aucun service réseau sur la carte {CARTE}. Préciser --carte.')
    return m.group(1)


def adresse():
    return sortie('ipconfig', 'getifaddr', CARTE).strip()


def configurer(vlan, ip):
    svc, gw = service(), f'10.20.{vlan}.1'
    commande('networksetup', '-setadditionalroutes', svc, '10.20.0.0', '255.255.0.0', gw)
    if ip:
        commande('networksetup', '-setmanual', svc, ip, '255.255.255.0', gw)
    else:
        commande('networksetup', '-setdhcp', svc)
    prefixe, relance = f'10.20.{vlan}.', False
    fin = time.time() + 45
    while time.time() < fin:
        if adresse().startswith(prefixe):
            break
        if not ip and not relance and time.time() > fin - 30:
            # le Mac garde parfois l'ancien bail : on relance la demande DHCP
            commande('networksetup', '-setnetworkserviceenabled', svc, 'off')
            time.sleep(1)
            commande('networksetup', '-setnetworkserviceenabled', svc, 'on')
            relance = True
        time.sleep(1)
    else:
        sys.exit(f"Le Mac n'a pas d'adresse en {prefixe}x (actuelle : {adresse() or 'aucune'}). "
                 'Vérifier le câble et le port.')
    time.sleep(2)
    route = sortie('route', '-n', 'get', AD)
    if f'gateway: {gw}' not in route or f'interface: {CARTE}' not in route:
        sys.exit(f"La route vers 10.20.0.0/16 ne passe pas par {gw} sur {CARTE} :\n{route}")
    return adresse()


# ---------- compteurs des ACL sur le switch ----------

def compteurs():
    sessions = re.findall(r'^\s+(\d+\.\S+)', sortie('screen', '-ls'), re.M)
    if len(sessions) != 1:
        return None
    s = sessions[0]
    dossier = tempfile.mkdtemp()
    ecran, journal = os.path.join(dossier, 'ecran'), os.path.join(dossier, 'journal')

    def screen(*args):
        subprocess.run(['screen', '-S', s, '-p', '0', '-X', *args], capture_output=True)

    screen('hardcopy', ecran)
    time.sleep(1)
    try:
        lignes = [l for l in open(ecran, errors='replace').read().split('\n') if l.strip()]
    except FileNotFoundError:
        return None
    if not lignes or lignes[-1].strip() != '->':
        return None
    open(journal, 'w').close()
    screen('logfile', journal)
    screen('log', 'on')
    screen('stuff', 'show active policy rule\r')
    time.sleep(5)
    screen('log', 'off')
    texte = open(journal, errors='replace').read()
    return {m[0]: int(m[1]) for m in re.findall(r'^\s*(r_\w+)\s+cli\s+\d+.*?(\d+)\s*$', texte, re.M)}


def attendre_compteurs(maximum=90):
    """Le switch ne met ses compteurs à jour que toutes les 50 secondes environ (mesuré le 15/12).
    On attend la première mise à jour après la fin des tests, pour qu'elle les compte tous."""
    print('Attente de la mise à jour des compteurs du switch (jusqu\'à 1 min 30)...')
    base, fin = compteurs(), time.time() + maximum
    while base and time.time() < fin:
        time.sleep(5)
        actuel = compteurs()
        if actuel and actuel != base:
            return actuel
    return base


# ---------- tests ----------

def test_tcp(ip, port):
    s = socket.socket()
    s.settimeout(3)
    try:
        s.connect((ip, port))
        return 'ouvert'
    except socket.timeout:
        return 'bloqué'
    except ConnectionRefusedError:
        return 'fermé'
    except OSError:
        return 'injoignable'
    finally:
        s.close()


def test_ping(ip):
    r = subprocess.run(['ping', '-c', '2', '-t', '4', ip], capture_output=True)
    return 'ouvert' if r.returncode == 0 else 'bloqué'


def test_dns(nom, attendu):
    r = sortie('dig', '+short', '+time=2', '+tries=1', f'@{AD}', nom).strip()
    if attendu in r.split('\n'):
        return 'ouvert'
    if not r or 'timed out' in r or 'no servers' in r:
        return 'bloqué'
    return f'réponse inattendue : {r}'


def test_https(nom, ip):
    r = subprocess.run(['curl', '-sk', '-o', '/dev/null', '-w', '%{http_code}', '--connect-timeout', '4',
                        '-m', '8', '--resolve', f'{nom}:443:{ip}', f'https://{nom}/'],
                       capture_output=True, text=True)
    if r.stdout not in ('', '000'):
        return f'ouvert (HTTP {r.stdout})'
    return {7: 'fermé', 28: 'bloqué', 35: 'fermé (échec TLS)'}.get(r.returncode, f'erreur curl {r.returncode}')


def lancer(test):
    nom, genre, cible, extra, attendu = test
    if genre == 'tcp':
        res, aff = test_tcp(cible, extra), f'{cible}:{extra}'
    elif genre == 'ping':
        res, aff = test_ping(cible), f'ping {cible}'
    elif genre == 'dns':
        res, aff = test_dns(cible, extra), f'{cible} via {AD}'
    else:
        res, aff = test_https(cible, extra), f'https://{cible} ({extra})'
    if attendu == 'OK':
        verdict = 'OK' if res.startswith('ouvert') else ('À voir' if res.startswith('fermé') else 'ÉCHEC')
    else:
        verdict = 'OK' if res == 'bloqué' else 'ÉCHEC'
    return nom, aff, attendu, res, verdict


def etape(vlan):
    e = ETAPES[vlan]
    ip = configurer(vlan, e['ip'])
    print(f'Mac en {ip} sur le port {e["port"]} (VLAN {vlan} {e["nom"]}). Tests en cours...')
    avant = compteurs()
    tests = [t for t in e['tests'] if SEULEMENT.lower() in t[0].lower()]
    lignes = [lancer(t) for t in tests]
    apres = attendre_compteurs() if avant is not None else None

    tableau = ['| Test | Cible | Attendu | Résultat | Verdict |', '|---|---|---|---|---|']
    tableau += [f'| {n} | `{c}` | {a} | {r} | **{v}** |' for n, c, a, r, v in lignes]
    if apres:
        deltas = [f'`{k}` +{apres[k] - avant.get(k, 0)}' for k in apres if apres[k] != avant.get(k, 0)]
        acl = 'Compteurs ACL pendant les tests : ' + (', '.join(deltas) or 'aucun changement')
    else:
        acl = 'Compteurs ACL non relevés (pas de session screen connectée au switch).'

    date = datetime.datetime.now().strftime('%d/%m/%Y %H:%M')
    bloc = (f'\n## {date} · VLAN {vlan} {e["nom"]}, port {e["port"]}, Mac en `{ip}`\n\n'
            f'Imprimante testée : `{IMP}`.' + (f' Tests limités à « {SEULEMENT} ».' if SEULEMENT else '') + '\n\n' + '\n'.join(tableau) + f'\n\n{acl}\n')
    neuf = not os.path.exists(RESULTATS)
    with open(RESULTATS, 'a', encoding='utf-8') as f:
        if neuf:
            f.write('# Résultats des tests réseau\n\nAjoutés par `tester_reseau.py`, '
                    'depuis un Mac branché tour à tour sur chaque VLAN. Lecture des résultats : '
                    'voir le début du script.\n')
        f.write(bloc)
    print(bloc)


def main():
    choix = [a for a in sys.argv[1:] if not a.startswith('--') and a not in (IMP, CARTE, SEULEMENT)]
    if not choix or choix[0] == 'liste':
        print('Étapes (brancher le Mac sur le port, puis lancer : python3 tester_reseau.py VLAN) :')
        for v, e in ETAPES.items():
            print(f'  {v:>3}  port {e["port"]:<5} {e["nom"]:<11} '
                  f'{"DHCP" if e["ip"] is None else e["ip"]:<12} {len(e["tests"])} tests')
        print(f'\nImprimante testée : {IMP} (changer avec --imprimante)\n')
        print(TESTS_LINUX)
    elif choix[0] == 'retour':
        print(f'Mac remis en PC-ADMIN : {configurer("10", "10.20.10.50")}. Brancher le câble sur le port 1/3.')
    elif choix[0] in ETAPES:
        etape(choix[0])
    else:
        sys.exit(f'Étape inconnue : {choix[0]}. Choisir parmi : liste, retour, {", ".join(ETAPES)}')


if __name__ == '__main__':
    main()
