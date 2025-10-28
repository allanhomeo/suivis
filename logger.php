<?php
/**
 * logger.php – Audit trail helper (centralisé)
 * Inclure ce fichier dans config.php ou auth.php :
 *    require_once __DIR__.'/logger.php';
 */
require_once __DIR__.'/config.php';

if (!function_exists('logAction')) {
    /**
     * Enregistre une action dans la table logs
     * @param string $action  ex. 'login_success', 'add_shipment'
     * @param string|null $details  JSON ou texte libre (<255 chac.)
     */
    function logAction(string $action, ?string $details = null): void
    {
        try {
            $user = $_SESSION['user'] ?? 'guest';
            $ip   = $_SERVER['REMOTE_ADDR'] ?? 'cli';
            $stmt = db()->prepare('INSERT INTO logs (user, action, details, ip) VALUES (?,?,?,?)');
			$stmt->execute([$user, $action, $details ?? '', $ip]);   // ▼ chaîne vide si null
        } catch (Throwable $e) {
            // N'interrompt pas l'appli si la journalisation échoue
            error_log('Log error: '.$e->getMessage());
        }
    }
}
?>