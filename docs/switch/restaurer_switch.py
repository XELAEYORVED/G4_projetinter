"""Restaure la configuration du switch à partir de config_switch.md.
Auteur : Nicolas Nauts, groupe 4.

  python3 restaurer_switch.py             affiche les commandes, n'envoie rien
  python3 restaurer_switch.py --envoyer   les envoie par la console

Avant --envoyer (Mac ou Linux) :
  1. brancher le câble console et ouvrir : screen /dev/cu.usbserial-1140 9600
  2. se connecter au switch et attendre l'invite « -> »
  3. laisser cette fenêtre ouverte et lancer le script dans une autre

Le script ne change pas le mot de passe et n'enregistre rien.
"""
import os
import re
import subprocess
import sys
import tempfile
import time

DOC = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'config_switch.md')
# Seules ces commandes sont reprises : ni show, ni password, ni enregistrement
PREFIXES = ('system name ', 'system timezone ', 'vlan ', 'interfaces ', 'ip interface ', 'ip helper ',
            'aaa authentication ', 'no ip service ', 'no swlog ', 'policy ', 'qos apply',
            'amap ', 'user password-policy ', 'user lockout-', 'ntp ', 'qos user-port ', 'port-security ')
DELAI = 45  # secondes d'attente maximum par commande


def lire_commandes():
    texte = open(DOC, encoding='utf-8').read()
    blocs = re.findall(r'^```\n(.*?)^```', texte, re.S | re.M)
    return [l.strip() for b in blocs for l in b.split('\n') if l.startswith(PREFIXES)]


def trouver_session():
    if '--session' in sys.argv[:-1]:
        return sys.argv[sys.argv.index('--session') + 1]
    sortie = subprocess.run(['screen', '-ls'], capture_output=True, text=True).stdout
    sessions = re.findall(r'^\s+(\d+\.\S+)', sortie, re.M)
    if len(sessions) != 1:
        sys.exit(f'{len(sessions)} session(s) screen trouvée(s), il en faut une seule. '
                 'Sinon, préciser : --session NOM')
    return sessions[0]


def envoyer(commandes):
    session = trouver_session()
    dossier = tempfile.mkdtemp()
    ecran, journal = os.path.join(dossier, 'ecran'), os.path.join(dossier, 'journal')

    def screen(*args):
        subprocess.run(['screen', '-S', session, '-p', '0', '-X', *args], check=True)

    # Ne rien taper si le switch attend un login ou si une commande est en cours
    screen('hardcopy', ecran)
    time.sleep(1)
    lignes = [l for l in open(ecran, errors='replace').read().split('\n') if l.strip()]
    if not lignes or lignes[-1].strip() != '->':
        sys.exit("Le switch n'affiche pas l'invite « -> ». Se connecter, puis relancer.")

    open(journal, 'w').close()
    screen('logfile', journal)
    screen('logfile', 'flush', '1')
    screen('log', 'on')
    time.sleep(1.2)
    try:
        for n, commande in enumerate(commandes, 1):
            print(f'[{n}/{len(commandes)}] {commande}', flush=True)
            debut = os.path.getsize(journal)
            for i in range(0, len(commande), 40):
                screen('stuff', commande[i:i + 40])
                time.sleep(0.06)
            screen('stuff', '\r')
            fin = time.time() + DELAI
            while True:
                time.sleep(0.4)
                with open(journal, 'rb') as f:
                    f.seek(debut)
                    reponse = f.read().decode(errors='replace').replace('\r', '')
                if re.search(r'\n-> ?$', reponse):
                    break
                if time.time() > fin:
                    sys.exit(f'ARRÊT : pas de réponse du switch.\n{reponse}')
            if re.search(r'error|invalid', reponse, re.I):
                sys.exit(f'ARRÊT : commande refusée.\n{reponse}')
    finally:
        screen('log', 'off')


commandes = lire_commandes()
if not commandes or commandes[-1] != 'qos apply':
    sys.exit('config_switch.md est incomplet : la dernière commande doit être « qos apply ».')
if '--envoyer' in sys.argv:
    envoyer(commandes)
    print('\nTerminé. Rien n\'est encore enregistré. Dans la console :\n'
          '  1. password                  (si le mot de passe est celui d\'usine)\n'
          '  2. faire les tests de config_switch.md\n'
          '  3. write memory\n'
          '  4. copy working certified')
else:
    print('\n'.join(commandes))
