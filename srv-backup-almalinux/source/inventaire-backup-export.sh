#!/usr/bin/env bash
# =====================================================================
# L'Inventaire — export d'une sauvegarde complète de SRV-LINUX
#
# Ce script est appelé par le serveur de sauvegarde via SSH, avec le compte
# « inventaire-backup » et une commande forcée (sudo). Il écrit SON TAR SUR
# LA SORTIE STANDARD ; tous les messages de progression vont sur stderr.
#
# Contenu de l'archive (tar.gz) :
#   - database.sql : dump MariaDB de la base « inventaire » (documents inclus)
#   - manifest.txt : date, hôte, nom de la base
#   - les fichiers de configuration et l'application (chemins relatifs à /)
#
# L'archive ne contient PAS la clé privée SSH du serveur de sauvegarde.
# =====================================================================

set -Eeuo pipefail
umask 077

DB_NAME="${DB_NAME:-inventaire}"
STAGE=""

log()  { printf '[inventaire-export] %s\n' "$*" >&2; }
die()  { printf '[inventaire-export] ERREUR : %s\n' "$*" >&2; exit 1; }
cleanup() {
    if [[ -n "${STAGE:-}" && -d "$STAGE" ]]; then
        rm -rf -- "$STAGE"
    fi
}
trap cleanup EXIT
trap 'die "Commande échouée (code $?) à la ligne $LINENO."' ERR

[[ "${EUID:-$(id -u)}" -eq 0 ]] || die "Ce script doit être exécuté en root (via sudo)."
command -v mariadb-dump >/dev/null 2>&1 || die "mariadb-dump introuvable."
command -v mariadb >/dev/null 2>&1 || die "mariadb (client) introuvable."
command -v tar >/dev/null 2>&1 || die "tar introuvable."

STAGE="$(mktemp -d /var/tmp/inventaire-export.XXXXXX)"

log "Dump de la base $DB_NAME..."
mariadb-dump -uroot \
    --single-transaction --quick --routines --triggers --events \
    --hex-blob --default-character-set=utf8mb4 \
    "$DB_NAME" > "$STAGE/database.sql"

[[ -s "$STAGE/database.sql" ]] || die "Le dump de la base est vide."

{
    echo "# Manifest L'Inventaire"
    echo "date=$(date -Is)"
    echo "hostname=$(hostname)"
    echo "db_name=$DB_NAME"
    echo "app_dirs=var/www/intranet,var/www/extranet"
    echo "format=1"
} > "$STAGE/manifest.txt"

# Fichiers sans lesquels la sauvegarde serait incomplète.
critical=(
    "var/www/intranet/app/config/env.php"
    "var/www/extranet/app/config/env.php"
)
for path in "${critical[@]}"; do
    [[ -e "/$path" ]] || die "Fichier critique manquant : /$path"
done

# Fichiers et dossiers sauvegardés (chemins relatifs à /).
paths=(
    "var/www/intranet"
    "var/www/extranet"
    "etc/httpd/conf/httpd.conf"
    "etc/httpd/conf.d"
    "etc/php.ini"
    "etc/php.d"
    "etc/my.cnf"
    "etc/my.cnf.d"
    "etc/ssh/sshd_config"
    "etc/ssh/sshd_config.d"
    "etc/fail2ban"
    "etc/audit/rules.d"
    "etc/systemd/journald.conf.d"
    "etc/rsyslog.conf"
    "etc/rsyslog.d"
    "etc/logrotate.d"
    "etc/sysctl.d"
    "etc/chrony.conf"
    "etc/firewalld"
    "etc/NetworkManager/system-connections"
    "etc/hostname"
    "etc/hosts"
    "etc/selinux/config"
    "etc/pki/tls"
    "etc/pki/ca-trust/source/anchors/inventaire-ca.crt"
    "root/inventaire-credentials.txt"
    "root/srv-linux-almalinux"
    "root/srv-backup-almalinux"
    "usr/local/sbin/inventaire-backup-export"
    "etc/sudoers.d/inventaire-backup"
    "home/inventaire-backup"
)

existing=()
for path in "${paths[@]}"; do
    if [[ -e "/$path" ]]; then
        existing+=("$path")
    fi
done
[[ ${#existing[@]} -gt 0 ]] || die "Aucun chemin à sauvegarder."

log "Création de l'archive (${#existing[@]} chemins)..."
# Le répertoire storage/logs n'est pas sauvegardé : ce sont des journaux.
tar -czf - \
    -C "$STAGE" database.sql manifest.txt \
    -C / \
    --exclude='var/www/intranet/storage/logs/*' \
    --exclude='var/www/extranet/storage/logs/*' \
    "${existing[@]}"
