#!/usr/bin/env bash
# =====================================================================
# L'Inventaire — préparation du serveur de sauvegarde (phase 1)
#
# À exécuter en root sur le serveur de sauvegarde, encore branché sur un
# réseau avec Internet (réseau de l'école en DHCP, par exemple).
#
# Cette phase installe tous les paquets nécessaires, crée la clé SSH, installe
# les services de sauvegarde et de test, et prépare /srv/backups. Elle ne
# modifie PAS le réseau, le pare-feu ni l'heure : la phase 2 le fera sur le
# réseau définitif (10.20.20.40/24), sans Internet.
#
# Variables facultatives :
#   SOURCE_HOST=10.20.30.10       IP de SRV-LINUX à sauvegarder
#   SOURCE_USER=inventaire-backup
#   SSH_PORT=22
#   BACKUP_DIR=/srv/backups/inventaire
#   RETENTION_DAYS=30
#   TIMEZONE=Europe/Brussels
#   KEY_FILE=/root/.ssh/inventaire-backup_ed25519
#   PUBKEY_FILE=/root/inventaire-backup-public.key
# =====================================================================

set -Eeuo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
SERVER_DIR="$SCRIPT_DIR/server"
UNITS_DIR="$SERVER_DIR/systemd"

SOURCE_HOST="${SOURCE_HOST:-10.20.30.10}"
SOURCE_USER="${SOURCE_USER:-inventaire-backup}"
SSH_PORT="${SSH_PORT:-22}"
BACKUP_DIR="${BACKUP_DIR:-/srv/backups/inventaire}"
RETENTION_DAYS="${RETENTION_DAYS:-30}"
TIMEZONE="${TIMEZONE:-Europe/Brussels}"
KEY_FILE="${KEY_FILE:-/root/.ssh/inventaire-backup_ed25519}"
PUBKEY_FILE="${PUBKEY_FILE:-/root/inventaire-backup-public.key}"

LOG_FILE="/var/log/inventaire-backup-prepare.log"
WORKDIR=""

log()  { printf '[%s] %s\n' "$(date '+%H:%M:%S')" "$*"; }
warn() { printf '[%s] AVERTISSEMENT : %s\n' "$(date '+%H:%M:%S')" "$*" >&2; }
die()  { printf '[%s] ERREUR : %s\n' "$(date '+%H:%M:%S')" "$*" >&2; exit 1; }

cleanup() {
    if [[ -n "${WORKDIR:-}" && -d "$WORKDIR" ]]; then
        rm -rf -- "$WORKDIR"
    fi
}

if [[ "${EUID:-$(id -u)}" -ne 0 ]]; then
    echo "ERREUR : ce script doit être exécuté en root." >&2
    exit 1
fi

exec > >(tee -a "$LOG_FILE") 2>&1
trap cleanup EXIT
trap 'die "Commande échouée (code $?) à la ligne $LINENO."' ERR
WORKDIR="$(mktemp -d /tmp/inventaire-backup-prepare.XXXXXX)"

install_packages() {
    log "Mise à jour du système et installation des paquets..."
    dnf -y makecache
    dnf -y upgrade
    dnf -y install \
        openssh-clients openssh-server \
        mariadb-server mariadb \
        firewalld chrony gnupg2 logrotate tar gzip

    systemctl enable --now sshd >/dev/null 2>&1 \
        || warn "sshd n'a pas pu être activé."
    systemctl enable --now mariadb >/dev/null 2>&1 \
        || warn "MariaDB n'a pas pu être démarré (le test de restauration échouera)."
    systemctl enable --now chronyd >/dev/null 2>&1 \
        || warn "chronyd n'a pas pu être démarré (heure à vérifier)."

    if mariadb -uroot -e 'SELECT 1' >/dev/null 2>&1; then
        log "MariaDB locale accessible en root via le socket."
    else
        warn "Connexion root à MariaDB impossible : le test de restauration ne pourra pas s'exécuter."
    fi
}

check_storage() {
    log "Contrôle du stockage du serveur de sauvegarde..."
    local mp target opts
    for mp in /var/lib/mysql /srv/backups; do
        if [[ ! -e "$mp" ]]; then
            warn "Point de montage attendu absent : $mp."
            continue
        fi
        target="$(findmnt -n -o TARGET --target "$mp" 2>/dev/null || true)"
        opts="$(findmnt -n -o OPTIONS --target "$mp" 2>/dev/null || true)"
        if [[ "$target" == "$mp" ]]; then
            log "$mp : point de montage séparé."
        else
            warn "$mp n'est pas un point de montage séparé (monté sur ${target:-inconnu})."
        fi
        if [[ ",$opts," != *",noexec,"* || ",$opts," != *",nosuid,"* || ",$opts," != *",nodev,"* ]]; then
            warn "$mp : options noexec/nosuid/nodev incomplètes."
        fi
    done
}

mask_sleep() {
    log "Désactivation de la veille..."
    if ! systemctl mask sleep.target suspend.target hibernate.target hybrid-sleep.target >/dev/null 2>&1; then
        warn "Certaines cibles de veille n'ont pas pu être masquées."
    fi
}

prepare_backup_access() {
    install -d -m 700 -o root -g root /srv/backups
    install -d -m 700 -o root -g root "$BACKUP_DIR"
    install -d -m 700 /root/.ssh
    chmod 700 /root/.ssh

    if [[ ! -s "$KEY_FILE" ]]; then
        log "Génération de la clé SSH dédiée..."
        ssh-keygen -q -t ed25519 -N "" -C "inventaire-backup@$(hostname)" -f "$KEY_FILE"
    else
        log "Clé SSH existante conservée : $KEY_FILE"
    fi
    chmod 600 "$KEY_FILE"
    ssh-keygen -y -f "$KEY_FILE" > "$PUBKEY_FILE"
    chmod 644 "$PUBKEY_FILE"
    install -m 644 -o root -g root "$PUBKEY_FILE" /tmp/inventaire-backup-public.key

    local tmp="$WORKDIR/inventaire-backup-pull"
    sed \
        -e "s|@SOURCE_HOST@|$SOURCE_HOST|g" \
        -e "s|@SOURCE_USER@|$SOURCE_USER|g" \
        -e "s|@SSH_PORT@|$SSH_PORT|g" \
        -e "s|@KEY_FILE@|$KEY_FILE|g" \
        -e "s|@BACKUP_DIR@|$BACKUP_DIR|g" \
        -e "s|@RETENTION_DAYS@|$RETENTION_DAYS|g" \
        "$SERVER_DIR/inventaire-backup-pull.sh.tmpl" > "$tmp"
    if grep -q '@[A-Z_]*@' "$tmp"; then
        die "Placeholders non remplacés dans le script de sauvegarde."
    fi

    install -m 700 -o root -g root "$tmp" /usr/local/sbin/inventaire-backup-pull
    install -m 700 -o root -g root "$SERVER_DIR/inventaire-restore-test.sh" /usr/local/sbin/inventaire-restore-test
    install -m 644 "$UNITS_DIR/inventaire-backup.service" /etc/systemd/system/inventaire-backup.service
    install -m 644 "$UNITS_DIR/inventaire-backup.timer" /etc/systemd/system/inventaire-backup.timer
    install -m 644 "$UNITS_DIR/inventaire-restore-test.service" /etc/systemd/system/inventaire-restore-test.service
    install -m 644 "$UNITS_DIR/inventaire-restore-test.timer" /etc/systemd/system/inventaire-restore-test.timer
    install -m 644 "$SERVER_DIR/logrotate-inventaire-backup" /etc/logrotate.d/inventaire-backup

    systemctl daemon-reload
    # Les timers ne sont activés qu'en phase 2, une fois le réseau définitif prêt.
    systemctl disable --now inventaire-backup.timer inventaire-restore-test.timer >/dev/null 2>&1 || true
    install -d -m 700 -o root -g root /srv/backups/inventaire
}

main() {
    local required
    for required in \
        "$SERVER_DIR/inventaire-backup-pull.sh.tmpl" \
        "$SERVER_DIR/inventaire-restore-test.sh" \
        "$SERVER_DIR/logrotate-inventaire-backup" \
        "$UNITS_DIR/inventaire-backup.service" \
        "$UNITS_DIR/inventaire-backup.timer" \
        "$UNITS_DIR/inventaire-restore-test.service" \
        "$UNITS_DIR/inventaire-restore-test.timer"; do
        [[ -f "$required" ]] || die "Fichier manquant dans le paquet : $required"
    done

    log "Préparation du serveur de sauvegarde L'Inventaire (phase 1)."
    log "Source à sauvegarder : $SOURCE_USER@$SOURCE_HOST:$SSH_PORT"

    install_packages
    if command -v timedatectl >/dev/null 2>&1; then
        timedatectl set-timezone "$TIMEZONE" || warn "Impossible de régler le fuseau horaire sur $TIMEZONE."
    fi
    check_storage
    mask_sleep
    prepare_backup_access

    cat <<EOF

=====================================================================
 Serveur de sauvegarde — PRÉPARATION TERMINÉE (phase 1)
---------------------------------------------------------------------
 Source configurée     : $SOURCE_USER@$SOURCE_HOST:$SSH_PORT
 Dossier des archives  : $BACKUP_DIR (root, 700)
 Rétention             : $RETENTION_DAYS jours
 Sauvegarde planifiée  : tous les jours à 02:00 (timer non encore activé)
 Test de restauration  : chaque dimanche à 04:00 (timer non encore activé)
 Clé privée            : $KEY_FILE
 Clé publique          : $PUBKEY_FILE
                         (copie lisible dans /tmp/inventaire-backup-public.key)
 Journal               : $LOG_FILE
---------------------------------------------------------------------
 Le réseau, le pare-feu et l'heure ne sont PAS configurés par cette phase.

 Étape suivante, sur SRV-LINUX (10.20.30.10), en root :
   1. copier la clé publique ci-dessous sur SRV-LINUX ;
   2. y copier le paquet srv-backup-almalinux ;
   3. exécuter :

      BACKUP_IP=10.20.20.40 PUBKEY_FILE=/root/inventaire-backup-public.key \\
        bash install-backup-source.sh

 La clé publique à copier sur SRV-LINUX est :

$(cat "$PUBKEY_FILE")

 Ensuite, une fois le serveur de sauvegarde branché sur le réseau définitif
 et connecté en console, exécuter :

   bash finalize-backup-server-network.sh
=====================================================================
EOF
}

main "$@"
