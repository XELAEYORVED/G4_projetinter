#!/usr/bin/env bash
# =====================================================================
# L'Inventaire — préparation de SRV-LINUX pour la sauvegarde
#
# À exécuter en root sur SRV-LINUX (la VM qui héberge les deux sites).
#
# Ce script :
#   - crée le compte système dédié « inventaire-backup » ;
#   - installe la commande d'export dans /usr/local/sbin ;
#   - autorise cette seule commande via sudo (NOPASSWD) ;
#   - ajoute la clé publique du serveur de sauvegarde dans authorized_keys,
#     avec commande forcée, restriction de source et options restrict ;
#   - ajoute une règle firewalld autorisant SSH depuis 10.20.20.40 ;
#   - effectue un export de test.
#
# Variables facultatives :
#   BACKUP_IP=10.20.20.40               IP du serveur de sauvegarde
#   PUBKEY_FILE=/root/inventaire-backup-public.key
#   BACKUP_USER=inventaire-backup
# =====================================================================

set -Eeuo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
SOURCE_DIR="$SCRIPT_DIR/source"

BACKUP_IP="${BACKUP_IP:-10.20.20.40}"
PUBKEY_FILE="${PUBKEY_FILE:-/root/inventaire-backup-public.key}"
BACKUP_USER="${BACKUP_USER:-inventaire-backup}"
EXPORT_SCRIPT="/usr/local/sbin/inventaire-backup-export"

LOG_FILE="/var/log/inventaire-backup-source-install.log"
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
WORKDIR="$(mktemp -d /tmp/inventaire-backup-source.XXXXXX)"

main() {
    local export_source="$SOURCE_DIR/inventaire-backup-export.sh"
    if [[ ! -f "$export_source" && -f "$SCRIPT_DIR/inventaire-backup-export.sh" ]]; then
        export_source="$SCRIPT_DIR/inventaire-backup-export.sh"
    fi
    [[ -f "$export_source" ]] \
        || die "Fichier manquant : $SOURCE_DIR/inventaire-backup-export.sh (ou $SCRIPT_DIR/inventaire-backup-export.sh)."

    [[ -d /var/www/intranet && -f /var/www/intranet/app/config/env.php ]] \
        || die "Le site intranet est absent (/var/www/intranet/app/config/env.php)."
    [[ -d /var/www/extranet && -f /var/www/extranet/app/config/env.php ]] \
        || die "Le site extranet est absent (/var/www/extranet/app/config/env.php)."
    command -v tar >/dev/null 2>&1 || die "tar introuvable. Installez-le depuis l'ISO AlmaLinux avant de relancer."
    command -v gzip >/dev/null 2>&1 || die "gzip introuvable. Installez-le depuis l'ISO AlmaLinux avant de relancer."
    command -v mariadb >/dev/null 2>&1 || die "client mariadb introuvable."
    command -v mariadb-dump >/dev/null 2>&1 || die "mariadb-dump introuvable."
    command -v ssh-keygen >/dev/null 2>&1 || die "ssh-keygen introuvable."
    command -v visudo >/dev/null 2>&1 || die "visudo introuvable (paquet sudo)."
    if ! mariadb -uroot -e 'SELECT 1' >/dev/null 2>&1; then
        die "Connexion root MariaDB impossible via socket. Testez 'mariadb -u root -e \"SELECT 1\"' et configurez /root/.my.cnf si nécessaire, puis relancez."
    fi
    if command -v sshd >/dev/null 2>&1; then
        local sshd_effective allowusers allowgroups
        sshd_effective="$(sshd -T 2>/dev/null || true)"
        if [[ -z "$sshd_effective" ]]; then
            warn "sshd -T a échoué : les restrictions AllowUsers/AllowGroups n'ont pas pu être vérifiées."
        else
            allowusers="$(awk '$1 == "allowusers" { $1=""; sub(/^ /, ""); print }' <<< "$sshd_effective" || true)"
            allowgroups="$(awk '$1 == "allowgroups" { $1=""; sub(/^ /, ""); print }' <<< "$sshd_effective" || true)"
            if [[ -n "$allowusers" ]] && ! grep -qw "$BACKUP_USER" <<< "$allowusers"; then
                die "SSH AllowUsers est défini ($allowusers) et n'autorise pas $BACKUP_USER. Ajustez sshd_config avant de relancer."
            fi
            if [[ -n "$allowgroups" ]]; then
                die "SSH AllowGroups est défini ($allowgroups) : le compte $BACKUP_USER serait refusé. Ajustez sshd_config avant de relancer."
            fi
        fi
    fi

    [[ -s "$PUBKEY_FILE" ]] || die "Clé publique introuvable : $PUBKEY_FILE. Copiez /root/inventaire-backup-public.key depuis le serveur de sauvegarde."

    local pubkey
    pubkey="$(grep -v '^[[:space:]]*$' "$PUBKEY_FILE" | head -n 1 || true)"
    [[ -n "$pubkey" ]] || die "Le fichier de clé publique est vide."
    if ! ssh-keygen -l -f "$PUBKEY_FILE" >/dev/null 2>&1; then
        die "Le fichier $PUBKEY_FILE ne contient pas une clé publique SSH valide."
    fi

    if ! ip route get "$BACKUP_IP" >/dev/null 2>&1; then
        warn "Aucune route vers $BACKUP_IP. Ajoutez une passerelle vers 10.20.20.0/24 (GATEWAY lors de l'installation principale ou configuration réseau)."
    fi

    log "Création du compte $BACKUP_USER..."
    if ! id "$BACKUP_USER" >/dev/null 2>&1; then
        useradd --create-home --home-dir "/home/$BACKUP_USER" --shell /bin/bash "$BACKUP_USER"
    fi
    passwd -l "$BACKUP_USER" >/dev/null 2>&1 || true

    log "Installation de la commande d'export..."
    install -m 750 -o root -g root "$export_source" "$EXPORT_SCRIPT"

    local sudoers="/etc/sudoers.d/inventaire-backup"
    cat > "$WORKDIR/sudoers-inventaire-backup" <<EOF
# L'Inventaire — commande d'export autorisée pour la sauvegarde
$BACKUP_USER ALL=(root) NOPASSWD: $EXPORT_SCRIPT
EOF
    if ! visudo -cf "$WORKDIR/sudoers-inventaire-backup" >/dev/null; then
        die "La règle sudoers générée est invalide."
    fi
    install -m 440 -o root -g root "$WORKDIR/sudoers-inventaire-backup" "$sudoers"

    log "Installation de la clé publique du serveur de sauvegarde..."
    install -d -m 700 -o "$BACKUP_USER" -g "$BACKUP_USER" "/home/$BACKUP_USER/.ssh"
    chown -R "$BACKUP_USER:$BACKUP_USER" "/home/$BACKUP_USER/.ssh"
    chmod 700 "/home/$BACKUP_USER/.ssh"
    local authfile="/home/$BACKUP_USER/.ssh/authorized_keys"
    # Fichier dédié au compte de sauvegarde : on le réécrit proprement.
    printf 'from="%s",restrict,command="/usr/bin/sudo -n %s" %s\n' \
        "$BACKUP_IP" "$EXPORT_SCRIPT" "$pubkey" > "$authfile"
    chown "$BACKUP_USER:$BACKUP_USER" "$authfile"
    chmod 600 "$authfile"

    if command -v restorecon >/dev/null 2>&1; then
        restorecon -R "/home/$BACKUP_USER/.ssh" "$EXPORT_SCRIPT" "$sudoers" >/dev/null 2>&1 || true
    fi

    log "Autorisation de SSH depuis $BACKUP_IP dans firewalld..."
    if command -v firewall-cmd >/dev/null 2>&1 && firewall-cmd --state >/dev/null 2>&1; then
        local zone rule
        zone="$(firewall-cmd --get-default-zone)"
        rule="rule family=\"ipv4\" source address=\"$BACKUP_IP\" service name=\"ssh\" accept"
        if ! firewall-cmd --permanent --zone="$zone" --query-rich-rule="$rule" >/dev/null 2>&1; then
            firewall-cmd --permanent --zone="$zone" --add-rich-rule="$rule" >/dev/null
        fi
        # On applique la règle à chaud sans --reload pour ne pas effacer les
        # éventuelles règles runtime ajoutées par l'administrateur.
        if ! firewall-cmd --zone="$zone" --query-rich-rule="$rule" >/dev/null 2>&1; then
            firewall-cmd --zone="$zone" --add-rich-rule="$rule" >/dev/null
        fi
        log "SSH autorisé depuis $BACKUP_IP (zone $zone)."
    else
        warn "firewalld n'est pas actif : vérifiez vous-même que SSH est accessible depuis $BACKUP_IP."
    fi

    log "Test d'export local..."
    local test_archive="$WORKDIR/test-export.tar.gz"
    if ! "$EXPORT_SCRIPT" > "$test_archive"; then
        die "L'export de test a échoué. Vérifiez MariaDB et les deux répertoires /var/www/intranet et /var/www/extranet."
    fi
    if ! tar -tzf "$test_archive" >/dev/null 2>&1; then
        die "L'archive de test est invalide."
    fi
    if ! tar -tzf "$test_archive" | grep -Fx 'database.sql' >/dev/null; then
        die "L'archive de test ne contient pas database.sql."
    fi
    log "Export de test réussi ($(stat -c '%s' "$test_archive") octets compressés)."

    cat <<EOF

=====================================================================
 SRV-LINUX — accès sauvegarde configuré
---------------------------------------------------------------------
 Compte SSH dédié     : $BACKUP_USER
 Source autorisée     : $BACKUP_IP (clé uniquement)
 Commande autorisée   : sudo -n $EXPORT_SCRIPT
 Fichier sudoers      : $sudoers
 Archive de test      : supprimée après contrôle
 Journal d'installation : $LOG_FILE
---------------------------------------------------------------------
 Depuis le serveur de sauvegarde, tester :

   systemctl start inventaire-backup.service
   journalctl -u inventaire-backup.service -n 50
   systemctl start inventaire-restore-test.service
   journalctl -u inventaire-restore-test.service -n 50

 Vérifier aussi que SRV-LINUX a une route vers 10.20.20.0/24
 (passerelle dans 10.20.30.0/24).
=====================================================================
EOF
}

main "$@"
