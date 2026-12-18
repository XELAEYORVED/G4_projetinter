#!/usr/bin/env bash
# =====================================================================
# L'Inventaire — test de restauration sur une cible de test locale
#
# Ce script ne touche PAS à la production (SRV-LINUX). Il restaure la
# dernière archive dans :
#   - une base MariaDB locale de test : inventaire_restauration_test ;
#   - un répertoire temporaire /var/tmp/inventaire-restore-test.XXXXXX.
# La base de test et le répertoire sont supprimés à la fin.
# =====================================================================

set -Eeuo pipefail
umask 077

BACKUP_DIR="${BACKUP_DIR:-/srv/backups/inventaire}"
TEST_DB="inventaire_restauration_test"
STAGE=""

log() { printf '[inventaire-restore-test] %s\n' "$*"; }
die() { printf '[inventaire-restore-test] ERREUR : %s\n' "$*" >&2; exit 1; }

cleanup() {
    if command -v mariadb >/dev/null 2>&1; then
        mariadb -uroot -e "DROP DATABASE IF EXISTS \`$TEST_DB\`;" >/dev/null 2>&1 || true
    fi
    if [[ -n "${STAGE:-}" && -d "$STAGE" ]]; then
        rm -rf -- "$STAGE"
    fi
}
trap cleanup EXIT
trap 'die "Commande échouée (code $?) à la ligne $LINENO."' ERR

[[ "${EUID:-$(id -u)}" -eq 0 ]] || die "Ce script doit être exécuté en root."
[[ -d "$BACKUP_DIR" ]] || die "Dossier de sauvegarde absent : $BACKUP_DIR"
command -v mariadb >/dev/null 2>&1 || die "client MariaDB introuvable."
command -v tar >/dev/null 2>&1 || die "tar introuvable."
command -v sha256sum >/dev/null 2>&1 || die "sha256sum introuvable."

LOG_FILE="${LOG_FILE:-/var/log/inventaire-restore-test.log}"
mkdir -p "$(dirname "$LOG_FILE")"
touch "$LOG_FILE"
chmod 640 "$LOG_FILE"
exec > >(tee -a "$LOG_FILE") 2>&1

log "Début du test de restauration — $(date -Is)"

latest="$(find "$BACKUP_DIR" -maxdepth 1 -type f -name 'inventaire-*.tar.gz' \
    -printf '%T@\t%p\n' | sort -nr | head -n 1 | cut -f2- || true)"
[[ -n "$latest" ]] || die "Aucune archive de sauvegarde dans $BACKUP_DIR."
[[ -f "$latest.sha256" ]] || die "Empreinte SHA-256 absente : $latest.sha256"

if ! ( cd "$BACKUP_DIR" && sha256sum -c "$(basename "$latest").sha256" ); then
    die "Échec de la vérification SHA-256 de $latest."
fi

STAGE="$(mktemp -d /var/tmp/inventaire-restore-test.XXXXXX)"
tar -xzf "$latest" -C "$STAGE"

for required in \
    database.sql \
    manifest.txt \
    var/www/intranet/app/config/env.php \
    var/www/extranet/app/config/env.php; do
    [[ -e "$STAGE/$required" ]] || die "Fichier absent de l'archive restaurée : $required"
done

if ! mariadb -uroot -e 'SELECT 1' >/dev/null 2>&1; then
    die "MariaDB locale inaccessible en root (socket). Le test de restauration ne peut pas s'exécuter."
fi

log "Restauration de $(basename "$latest") dans la base de test $TEST_DB..."
mariadb -uroot -e "DROP DATABASE IF EXISTS \`$TEST_DB\`; CREATE DATABASE \`$TEST_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mariadb -uroot --default-character-set=utf8mb4 "$TEST_DB" < "$STAGE/database.sql"

local_tables="$(mariadb -uroot -N -B -e 'SHOW TABLES' "$TEST_DB")"
[[ -n "$local_tables" ]] || die "La base restaurée ne contient aucune table."

while IFS= read -r table; do
    [[ -n "$table" ]] || continue
    count="$(mariadb -uroot -N -B -e "SELECT COUNT(*) FROM \`$table\`" "$TEST_DB")"
    [[ "$count" =~ ^[0-9]+$ ]] || die "Table absente ou illisible après restauration : $table"
    log "  table $table : $count ligne(s)"
done <<< "$local_tables"

for core in employe element; do
    if ! grep -Fxq "$core" <<< "$local_tables"; then
        die "Table obligatoire absente après restauration : $core"
    fi
    count="$(mariadb -uroot -N -B -e "SELECT COUNT(*) FROM \`$core\`" "$TEST_DB")"
    [[ "$count" -gt 0 ]] || die "La table $core est vide après restauration."
done

log "Restauration de test réussie — $(date -Is) — base $TEST_DB, fichiers extraits dans $STAGE."
log "La base de test et le répertoire temporaire vont être supprimés."
