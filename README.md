
# Parcel‑Tracker (PHP / MySQL)

Outil auto‑hébergé pour le suivi d’envois DHL / Poste.  
Fonctions : enregistrement des colis, email automatique, historique filtrable & export CSV.

## Installation rapide

1. Installez **Composer** sur votre ordinateur.
2. Dans le dossier extrait :

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. Créez votre base MySQL :

   ```bash
   mysql -u <user> -p < schema.sql
   ```

4. Configurez `config.php` (DB + mots de passe SMTP).
5. Transférez tous les fichiers **y compris `vendor/`** sur votre hébergement via FileZilla.
6. Allez sur `/login.php` → admin / admin123.

*Le design utilise Bootstrap 5 et DataTables CDN, donc aucune dépendance front supplémentaire.*

## Structure

- `index.php`          : formulaire de saisie (scan code barre).  
- `save_shipment.php`  : insertion + envoi email.  
- `history.php`        : interface historique.  
- `export_csv.php`     : export filtré.  
- `login.php/logout.php/auth.php` : auth simple (sessions).  
- `functions.php`      : helpers (lien tracking, email).  
- `config.php`         : constantes DB & SMTP.  
- `assets/`            : CSS custom.  

## Sécurité

- PDO + requêtes préparées
- `password_hash()` (bcrypt)
- Sessions HTTP‑only, SameSite=Lax
- Fichier `config.php` → chmod 640
