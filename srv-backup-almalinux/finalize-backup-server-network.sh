#!/usr/bin/env bash
# =====================================================================
# L'Inventaire — finalisation réseau du serveur de sauvegarde (phase 2)
#
# À exécuter en root sur le serveur de sauvegarde, une fois branché sur
# le réseau définitif (10.20.20.0/24), idéalement depuis la console.
#
# Cette phase configure :
#   - l'adresse fixe 10.20.20.40/24, la passerelle 10.20.20.1 et le DNS
#     10.20.20.10 ;
#   - firewalld : SSH uniquement depuis le poste d'administration 10.20.10.50 ;
#   - chrony : serveur NTP 10.20.20.10 ;
#   - l'activation des timers de sauvegarde et de test de restauration.
#
# Variables facultatives :
#   BACKUP_IP=10.20.20.40       BACKUP_PREFIX=24
#   BACKUP_GATEWAY=10.20.20.1   BACKUP_DNS=10.20.20.10
#   ADMIN_IP=10.20.10.50        NTP_SERVER=10.20.20.10
#   SOURCE_HOST=10.20.30.10     BACKUP_DEV=<interface>
# =====================================================================

set -Eeuo pipefail

BACKUP_IP="${BACKUP_IP:-10.20.20.40}"
BACKUP_PREFIX="${BACKUP_PREFIX:-24}"
BACKUP_GATEWAY="${BACKUP_GATEWAY:-10.20.20.1}"
BACKUP_DNS="${BACKUP_DNS:-10.20.20.10}"
ADMIN_IP="${ADMIN_IP:-10.20.10.50}"
NTP_SERVER="${NTP_SERVER:-10.20.20.10}"
SOURCE_HOST="${SOURCE_HOST:-10.20.30.10}"
BACKUP_DEV="${BACKUP_DEV:-}"
KEY_FILE="${KEY_FILE:-/root/.ssh/inventaire-backup_ed25519}"

LOG_FILE="/var/log/inventaire-backup-finalize.log"

log()  { printf '[%s] %s\n' "$(date '+%H:%M:%S')" "$*"; }
warn() { printf '[%s] AVERTISSEMENT : %s\n' "$(date '+%H:%M:%S')" "$*" >&2; }
die()  { printf '[%s] ERREUR : %s\n' "$(date '+%H:%M:%S')" "$*" >&2; exit 1; }

if [[ "${EUID:-$(id -u)}" -ne 0 ]]; then
    echo "ERREUR : ce script doit être exécuté en root." >&2
    exit 1
fi

exec > >(tee -a "$LOG_FILE") 2>&1
trap 'die "Commande échouée (code $?) à la ligne $LINENO."' ERR

require_phase1() {
    local f
    for f in \
        /usr/local/sbin/inventaire-backup-pull \
        /usr/local/sbin/inventaire-restore-test \
        /etc/systemd/system/inventaire-backup.service \
        /etc/systemd/system/inventaire-backup.timer \
        /etc/systemd/system/inventaire-restore-test.service \
        /etc/systemd/system/inventaire-restore-test.timer \
        "$KEY_FILE"; do
        [[ -e "$f" ]] || die "Élément de la phase 1 absent : $f. Exécutez d'abord prepare-backup-server.sh."
    done
}

configure_network() {
    log "Configuration réseau : $BACKUP_IP/$BACKUP_PREFIX, passerelle $BACKUP_GATEWAY, DNS $BACKUP_DNS."
    command -v nmcli >/dev/null 2>&1 || die "nmcli introuvable (NetworkManager requis)."
    local dev conn current

    if [[ -n "$BACKUP_DEV" ]]; then
        dev="$BACKUP_DEV"
        ip link show dev "$dev" >/dev/null 2>&1 || die "Interface BACKUP_DEV=$dev introuvable."
    else
        dev="$(nmcli -t -f DEVICE,TYPE,STATE device status \
            | awk -F: '$2=="ethernet" && $3=="connected" {print $1; exit}' || true)"
        if [[ -z "$dev" ]]; then
            dev="$(ip -o link show | awk -F': ' '{print $2}' | grep -v '^lo$' | head -n 1 | cut -d@ -f1 || true)"
            warn "Aucune interface Ethernet connectée vue par NetworkManager ; choix : ${dev:-aucune}."
        fi
    fi
    [[ -n "$dev" ]] || die "Aucune interface réseau utilisable."

    conn="$(nmcli -g GENERAL.CONNECTION device show "$dev" 2>/dev/null | head -n 1 || true)"
    if [[ -z "$conn" || "$conn" == "--" ]]; then
        conn="inventaire-backup-$dev"
        log "Création du profil NetworkManager $conn."
        nmcli connection add type ethernet ifname "$dev" con-name "$conn" \
            ipv4.method manual \
            ipv4.addresses "$BACKUP_IP/$BACKUP_PREFIX" \
            ipv4.gateway "$BACKUP_GATEWAY" \
            ipv4.dns "$BACKUP_DNS" \
            ipv4.ignore-auto-dns yes \
            connection.autoconnect yes >/dev/null
    else
        log "Mise à jour du profil NetworkManager « $conn »."
        nmcli connection modify "$conn" \
            ipv4.method manual \
            ipv4.addresses "$BACKUP_IP/$BACKUP_PREFIX" \
            ipv4.gateway "$BACKUP_GATEWAY" \
            ipv4.dns "$BACKUP_DNS" \
            ipv4.ignore-auto-dns yes \
            connection.autoconnect yes
    fi

    if ! nmcli device reapply "$dev" >/dev/null 2>&1; then
        log "Rechargement du profil réseau (une session SSH éventuelle peut être coupée)..."
        nmcli connection up "$conn" >/dev/null
    fi
    sleep 2
    current="$(ip -4 -o addr show dev "$dev" | awk '{print $4}' || true)"
    if ! grep -qx "$BACKUP_IP/$BACKUP_PREFIX" <<< "$current"; then
        log "Nouvelle tentative de rechargement du profil réseau..."
        nmcli connection up "$conn" >/dev/null
        sleep 2
        current="$(ip -4 -o addr show dev "$dev" | awk '{print $4}' || true)"
    fi
    if ! grep -qx "$BACKUP_IP/$BACKUP_PREFIX" <<< "$current"; then
        die "L'adresse $BACKUP_IP/$BACKUP_PREFIX n'est pas active sur $dev : $(tr '\n' ' ' <<< "$current")"
    fi
    log "Adresse active sur $dev : $BACKUP_IP/$BACKUP_PREFIX."
}

configure_firewall() {
    log "Configuration de firewalld (SSH uniquement depuis $ADMIN_IP)..."
    command -v firewall-cmd >/dev/null 2>&1 || die "firewall-cmd introuvable."
    systemctl enable --now firewalld || die "firewalld n'a pas pu démarrer."

    local zone rule svc port
    zone="$(firewall-cmd --get-default-zone)"
    rule="rule family=\"ipv4\" source address=\"$ADMIN_IP\" service name=\"ssh\" accept"

    # On commence par autoriser l'administration avant de retirer les services
    # généraux, pour ne pas couper la session en cours.
    if ! firewall-cmd --permanent --zone="$zone" --query-rich-rule="$rule" >/dev/null 2>&1; then
        firewall-cmd --permanent --zone="$zone" --add-rich-rule="$rule" >/dev/null
    fi

    while IFS= read -r svc; do
        [[ -n "$svc" ]] || continue
        firewall-cmd --permanent --zone="$zone" --remove-service="$svc" >/dev/null 2>&1 || true
    done < <(firewall-cmd --permanent --zone="$zone" --list-services 2>/dev/null || true)

    while IFS= read -r port; do
        [[ -n "$port" ]] || continue
        firewall-cmd --permanent --zone="$zone" --remove-port="$port" >/dev/null 2>&1 || true
    done < <(firewall-cmd --permanent --zone="$zone" --list-ports 2>/dev/null || true)

    if [[ -f /etc/firewalld/firewalld.conf ]]; then
        if grep -qE '^[[:space:]]*LogDenied[[:space:]]*=' /etc/firewalld/firewalld.conf; then
            sed -i -E 's/^[[:space:]]*LogDenied[[:space:]]*=.*/LogDenied=all/' /etc/firewalld/firewalld.conf
        else
            printf '\nLogDenied=all\n' >> /etc/firewalld/firewalld.conf
        fi
    fi

    firewall-cmd --reload || die "Rechargement de firewalld impossible."
    firewall-cmd --set-log-denied=all >/dev/null 2>&1 || true
    log "SSH autorisé uniquement depuis $ADMIN_IP (zone $zone)."
}

configure_chrony() {
    log "Configuration de chrony (NTP $NTP_SERVER)..."
    if ! command -v chronyd >/dev/null 2>&1 || [[ ! -f /etc/chrony.conf ]]; then
        warn "chrony ou /etc/chrony.conf absent : synchronisation de l'heure non configurée."
        return 0
    fi

    cp -a /etc/chrony.conf /etc/chrony.conf.inventaire.bak
    # Les sources publiques sont inutiles sans Internet sur le réseau final.
    sed -i -E 's/^[[:space:]]*(pool|server)[[:space:]]/#&/' /etc/chrony.conf
    if ! grep -qE "^server[[:space:]]+${NTP_SERVER}[[:space:]]" /etc/chrony.conf; then
        printf '\nserver %s iburst\n' "$NTP_SERVER" >> /etc/chrony.conf
    fi
    systemctl enable --now chronyd || warn "Activation de chronyd impossible."
    systemctl restart chronyd || warn "Redémarrage de chronyd impossible."
    log "Source NTP : $NTP_SERVER."
}

check_route() {
    if ! ip route get "$SOURCE_HOST" >/dev/null 2>&1; then
        warn "Aucune route vers $SOURCE_HOST. Vérifiez la passerelle $BACKUP_GATEWAY et le routage du switch."
    else
        log "Route vers $SOURCE_HOST présente."
    fi
    if timeout 5 bash -c "echo > /dev/tcp/$SOURCE_HOST/22" >/dev/null 2>&1; then
        log "TCP 22 joignable sur $SOURCE_HOST."
    else
        warn "TCP 22 non joignable sur $SOURCE_HOST pour le moment (source peut-être pas encore configurée)."
    fi
}

enable_timers() {
    systemctl daemon-reload
    systemctl enable --now inventaire-backup.timer >/dev/null 2>&1 \
        || die "Activation du timer de sauvegarde impossible."
    systemctl enable --now inventaire-restore-test.timer >/dev/null 2>&1 \
        || die "Activation du timer de test de restauration impossible."
    log "Timers activés : sauvegarde quotidienne 02:00, test dimanche 04:00."
}

main() {
    log "Finalisation réseau du serveur de sauvegarde L'Inventaire (phase 2)."
    require_phase1

    if [[ -n "${SSH_CONNECTION:-}" ]]; then
        local client="${SSH_CONNECTION%% *}"
        if [[ "$client" != "$ADMIN_IP" ]]; then
            warn "Session SSH depuis $client : la règle finale n'autorise que $ADMIN_IP. La session risque d'être coupée."
        fi
    fi

    configure_network
    configure_chrony
    configure_firewall
    check_route
    enable_timers

    cat <<EOF

=====================================================================
 Serveur de sauvegarde — FINALISATION TERMINÉE (phase 2)
---------------------------------------------------------------------
 Adresse               : $BACKUP_IP/$BACKUP_PREFIX
 Passerelle            : $BACKUP_GATEWAY
 DNS                   : $BACKUP_DNS
 Heure (NTP)           : $NTP_SERVER
 Administration SSH    : $ADMIN_IP uniquement
 Source à sauvegarder  : inventaire-backup@$SOURCE_HOST:22
 Dossier des archives  : /srv/backups/inventaire
 Timers                : activés (sauvegarde 02:00, test dimanche 04:00)
 Journal               : $LOG_FILE
---------------------------------------------------------------------
 Si la clé publique n'a pas encore été installée sur SRV-LINUX,
 exécuter sur SRV-LINUX (10.20.30.10), en root :

   BACKUP_IP=10.20.20.40 PUBKEY_FILE=/root/inventaire-backup-public.key \\
     bash install-backup-source.sh

 Ensuite, depuis PC-ADMIN (10.20.10.50) :

   ssh root@10.20.20.40
   systemctl start inventaire-backup.service
   journalctl -u inventaire-backup.service -n 80
   systemctl start inventaire-restore-test.service
   journalctl -u inventaire-restore-test.service -n 120
   cat /var/log/inventaire-restore-test.log

 Le chiffrement GPG des archives et la copie hors site ne sont pas
 configurés par ces scripts (améliorations à prévoir).
=====================================================================
EOF
}

main "$@"
