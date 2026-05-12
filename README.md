# Budget App — Version corrigée & améliorée

## Arborescence

```
budget-app/
├── public/
│   ├── index.php
│   ├── login.php
│   ├── register.php
│   ├── dashboard.php
│   ├── transactions.php       ← renommé depuis transaction.php
│   ├── categories.php
│   ├── budgets.php
│   ├── profile.php
│   ├── export.php
│   ├── logout.php
│   └── assets/
│       ├── css/style.css
│       └── js/app.js
├── src/
│   ├── config.php
│   ├── db.php
│   └── functions.php
├── sql/
│   └── schema.sql
└── README.md
```

---

## Corrections de sécurité

### 1. Injection SQL dans `budgets.php` (CRITIQUE)
**Avant :** concaténation directe de `$pdo->quote(...)` dans la requête SQL lors du calcul du suivi budgétaire.
```php
// ❌ Dangereux
'... AND category_id = '.$pdo->quote($b['category_id'])
```
**Après :** deux requêtes entièrement paramétrées selon que `category_id` est null ou non.

---

### 2. Absence de protection CSRF (CRITIQUE)
Tous les formulaires POST étaient vulnérables aux attaques Cross-Site Request Forgery.

**Ajout dans `functions.php` :**
- `csrf_token()` : génère et stocke un token aléatoire en session.
- `csrf_verify()` : vérifie le token avec `hash_equals()` (timing-safe).

**Tous les formulaires POST** incluent désormais `<input type="hidden" name="csrf_token">`.

---

### 3. Suppression via GET (CSRF + accidentelle)
**Avant :** `categories.php?delete=3` et `transactions.php?delete=5` supprimaient des données via GET.
Un simple lien malveillant dans un email suffisait à déclencher la suppression.

**Après :** suppression uniquement via formulaire POST avec token CSRF.

---

### 4. Validation des dates absente à l'export
**Avant :** les paramètres `$_GET['start']` et `$_GET['end']` étaient passés directement en base.
**Après :** validation via `parse_date()` avant toute utilisation.

---

### 5. Validation de la couleur de catégorie
**Avant :** n'importe quelle chaîne pouvait être stockée comme couleur.
**Après :** vérification regex `/^#[0-9a-fA-F]{6}$/`, repli sur `#cccccc` si invalide.

---

### 6. Validation de la devise (profil)
**Avant :** champ libre, n'importe quelle valeur acceptée.
**Après :** validation regex `/^[A-Z]{1,5}$/` + normalisation en majuscules.

---

### 7. Attaque timing sur la connexion
**Avant :** si l'email n'existait pas, `password_verify` n'était pas appelée → temps de réponse différent, permettant l'énumération d'emails.
**Après :** hash factice utilisé pour que `password_verify` soit toujours appelée.

---

### 8. Paramètres du cookie de session
**Avant :** session démarrée sans paramètres de sécurité explicites.
**Après :** `httponly`, `samesite: Lax`, `secure` (si HTTPS) définis via `session_set_cookie_params()`.

---

### 9. `PDO::ATTR_EMULATE_PREPARES => false`
Ajouté dans `db.php` pour forcer les vraies requêtes préparées (protection renforcée contre l'injection SQL).

---

### 10. `GROUP BY` non-conforme dans `dashboard.php`
**Avant :** `GROUP BY t.category_id` alors que `c.name` et `c.color` étaient sélectionnés sans agrégation → erreur en mode SQL strict.
**Après :** `GROUP BY t.category_id, c.name, c.color`.

---

## Améliorations fonctionnelles

| Fichier | Amélioration |
|---|---|
| `budgets.php` | Bouton Supprimer budget, affichage du montant restant, couleur de barre (vert/orange/rouge) |
| `categories.php` | Compteur d'utilisations, suppression bloquée si catégorie utilisée |
| `transactions.php` | Totaux revenus/dépenses/solde par période, couleur des lignes, point coloré de catégorie |
| `dashboard.php` | Alertes budgets actifs ≥ 80%, 5 dernières transactions, tooltips Chart.js avec devise |
| `export.php` | BOM UTF-8 pour compatibilité Excel, aperçu des données avant téléchargement, séparateur `;` |
| `style.css` | Barre de navigation, grille responsive, barres de progression colorées, dark row classes |
| `app.js` | Validation client montant/dates, majuscule devise auto, toggle mot de passe visible |
| `schema.sql` | Index sur `(user_id, date)`, `category_id`, `(period_start, period_end)` |
| `config.php` | Support variables d'environnement (`getenv`) pour ne pas coder les secrets en dur |
| `functions.php` | `parse_date()`, `parse_amount()`, `csrf_token()`, `csrf_verify()` centralisés |

---

## Installation

```bash
# 1. Importer la base
mysql -u root -p < sql/schema.sql

# 2. Configurer les identifiants (via .env ou directement dans config.php)
export DB_USER=monuser
export DB_PASS=monmotdepasse
export APP_URL=https://mondomaine.com/public

# 3. S'assurer que le dossier public/ est la racine web
# Apache : DocumentRoot /path/to/budget-app/public
# Nginx  : root /path/to/budget-app/public;
```

---

## Recommandations supplémentaires (hors périmètre)

- Ajouter un **rate limiting** sur `login.php` (tentatives par IP/email).
- Mettre en place un **en-tête CSP** (Content-Security-Policy).
- Déplacer `config.php` hors du dossier web et utiliser un `.env`.
- Ajouter des **tests PHPUnit** sur les fonctions utilitaires.
- Implémenter la **pagination** sur la liste des transactions.
