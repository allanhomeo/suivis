<?php
/**
 * cron_track.php  –  À exécuter via CRON toutes les 2 heures
 *   php cron_track.php >> /home/USER/logs/parcel_track.log 2>&1
 *
 * Vérifie le statut des colis non encore livrés (<30 jours) puis :
 *   • met à jour shipments.delivered_at
 *   • journalise 'delivered'
 *   • (optionnel) déclenche un e‑mail de confirmation livraison
 */

require_once __DIR__.'/config.php';        // contient db()
require_once __DIR__.'/functions.php';      // contient detectCarrier(), logAction(), sendShipmentEmail()

// ▼ 1. Sélection des colis « en transit » (pas livrés depuis 30j)
$rows = db()->query(
    "SELECT id, tracking_number, carrier, client_email, client_name, send_date, representative
       FROM shipments
      WHERE delivered_at IS NULL
        AND send_date >= CURDATE() - INTERVAL 30 DAY"
)->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) { exit("No pending shipments\n"); }

echo date('Y-m-d H:i')."  • Checking ".count($rows)." shipments\n";

foreach ($rows as $s) {
    $status = getCarrierStatus($s['carrier'], $s['tracking_number']);
    if ($status === 'delivered') {
        // ▼ 2.  Mise à jour
        db()->prepare('UPDATE shipments SET delivered_at = NOW() WHERE id = ?')
           ->execute([$s['id']]);
        logAction('delivered', $s['tracking_number']);

        // ▼ 3.  Envoi d'e‑mail client (facultatif)
        if ($s['client_email']) {
            sendDeliveryEmail($s);
        }
        echo "  ✔  {$s['tracking_number']} delivered\n";
    }
    sleep(1); // politeness (évite throttle API)
}

echo "Done.\n";

/* ------------------------------------------------------------------
 *  Fonctions API transporteurs
 * ----------------------------------------------------------------*/
function getCarrierStatus(string $carrier, string $tn): ?string {
    try {
        return $carrier === 'dhl'
            ? dhlStatus($tn)
            : ($carrier === 'poste' ? posteStatus($tn) : null);
    } catch (Throwable $e) {
        error_log("API $carrier error: ".$e->getMessage());
        return null;
    }
}

/* -- DHL -- */
function dhlStatus(string $tn): ?string {
    $token = 'DHL_API_KEY';  // Remplacez par votre clé
    $url   = "https://api-eu.dhl.com/track/shipments?trackingNumber=".urlencode($tn);
    $json  = curlGet($url, ['DHL-API-Key: '.$token]);
    $data  = json_decode($json, true);
    $last  = $data['shipments'][0]['status']['statusCode'] ?? '';
    return strtolower($last) === 'delivered' ? 'delivered' : null;
}

/* -- La Poste CH -- */
function posteStatus(string $tn): ?string {
    $token = 'POSTE_API_KEY';
    $url   = "https://int.api.post.ch/v1/barcodes/".urlencode($tn);
    $json  = curlGet($url, ['apiKey: '.$token]);
    $data  = json_decode($json, true);
    $last  = $data['events'][0]['eventCode'] ?? '';
    return strtoupper($last) === 'DELIVERED' ? 'delivered' : null;
}

function curlGet(string $url, array $headers = []): string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => $headers
    ]);
    $out = curl_exec($ch);
    if (curl_errno($ch)) {
        throw new Exception(curl_error($ch));
    }
    curl_close($ch);
    return $out ?: '';
}

function sendDeliveryEmail(array $s): void {
    // Réutilise PHPMailer déjà configuré
    $subject = 'Votre colis a été livré';
    $body    = "Bonjour {$s['client_name']},<br><br>".
               "Votre envoi (n° {$s['tracking_number']}) expédié le ".date('d.m.Y', strtotime($s['send_date']))." a bien été livré.<br><br>Merci de votre confiance.";
    sendGenericMail($s['client_email'], $subject, $body, $s['representative']);
}
?>