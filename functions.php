<?php
/**
 * functions.php – Helpers généraux (tracking + envoi e‑mail)
 */
require_once __DIR__.'/config.php';
require_once __DIR__.'/vendor/autoload.php'; // Composer autoload
require_once __DIR__.'/phpmailer/src/Exception.php';
require_once __DIR__.'/phpmailer/src/PHPMailer.php';
require_once __DIR__.'/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Génère l'URL de tracking selon le transporteur
 */
function trackingUrl(string $carrier, string $num): string
{
    return match ($carrier) {
        'dhl'   => "https://www.dhl.com/ch-fr/home/tracking.html?tracking-id=".urlencode($num),
        'poste' => "https://www.post.ch/swisspost-tracking?formattedParcelCodes=".urlencode($num),
        default => '#',
    };
}
function detectCarrier(string $num): string {
    $n = strtoupper(preg_replace('/\s+/', '', $num));
    if (preg_match('/^(JD|JJD|00|0034)/',$n) || preg_match('/^[0-9]{10,12}$/',$n)) {
        return 'dhl';
    }
    if (preg_match('/CH$/',$n) || preg_match('/^[0-9\.]{18,22}$/',$n)) {
        return 'poste';
    }
    return 'autre';
}
/**
 * Envoie l'e‑mail de confirmation d'expédition
 */
function sendShipmentEmail(array $row): bool
{
    $entity = ENTITIES[$row['entity']];
    $mail   = new PHPMailer(true);

    try {
        /* — Configuration SMTP — */
        $mail->isSMTP();
        $mail->Host       = 'mail.infomaniak.com';
        $mail->Port       = 587;
        $mail->SMTPAuth   = true;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Username   = $entity['username'];
        $mail->Password   = $entity['password'];

        /* — Encodage & langue — */
        $mail->CharSet   = 'UTF-8';           // ← corrige les caractères spéciaux
        $mail->Encoding  = 'base64';          // + encodage robuste
        $mail->setLanguage('fr');             // libellés d'erreur FR

        /* — Destinataires — */
        $mail->setFrom($entity['from'], $entity['label']);
        $mail->addAddress($row['client_email'], $row['client_name']);

        /* — Contenu — */
        $mail->Subject = 'Votre envoi – '.$entity['label'];

        $trackLink = trackingUrl($row['carrier'], $row['tracking_number']);

        // Corps HTML – inclut balise meta charset pour certains clients mail
        $bodyHtml = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<title>Suivi d'envoi</title>
</head>
<body style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#111;">
<p>Bonjour {$row['client_name']},</p>
<p>Votre colis a été expédié le <strong>{$row['send_date']}</strong>.</p>
<p>Numéro de suivi : <strong>{$row['tracking_number']}</strong></p>
HTML;

        if ($row['carrier'] !== 'autre') {
            $bodyHtml .= "<p>Suivre votre colis : <a href=\"$trackLink\">$trackLink</a></p>";
        }

        $bodyHtml .= "<p>Merci de votre confiance.<br>{$entity['label']}</p></body></html>";

        $mail->isHTML(true);
        $mail->Body    = $bodyHtml;
        $mail->AltBody = "Bonjour {$row['client_name']},\nVotre colis a été expédié le {$row['send_date']}.\n".
                        "Numéro de suivi : {$row['tracking_number']}\n".
                        ($row['carrier'] !== 'autre' ? "Suivi : $trackLink\n" : '').
                        "Merci de votre confiance.\n{$entity['label']}";

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Journaliser l'erreur sans l'afficher à l'utilisateur final
        error_log('Mail error: '.$mail->ErrorInfo);
        return false;
    }
}
?>
