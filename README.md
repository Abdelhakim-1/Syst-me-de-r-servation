# 📅 Système de Réservation de Salles & Équipements

Un système de réservation moderne et intuitif basé sur **PHP natif** et **CouchDB NoSQL**, permettant de gérer facilement les réservations de salles et d'équipements.

## 🎯 Objectif

Illustrer la flexibilité et la puissance d'un schéma **NoSQL** avec CouchDB pour :
- Gérer des données dynamiques sans migration de schéma
- Utiliser des documents imbriqués
- Implémenter des vues MapReduce pour les requêtes complexes
- Prévenir les conflits de réservation en temps réel

## ✨ Fonctionnalités

### ✅ Réservation de Salles
- Formulaire intuitif pour créer une nouvelle réservation
- Sélection de la salle avec affichage de la capacité
- Gestion des participants et de l'objet de la réunion
- Validation des dates et horaires

### 📋 Affichage des Réservations
- Liste complète triée par date
- Détails complets : organisateur, horaires, participants, objet
- Suppression facile des réservations
- Vue en temps réel

### 🔒 Prévention des Conflits
- Détection automatique des chevauchements d'horaires
- Messages d'erreur explicites
- Validation avant la création

### 🏢 Gestion des Salles
- Affichage de toutes les salles disponibles
- Détails : capacité, localisation, équipements
- Schéma flexible pour ajouter des propriétés

### 📊 Statistiques
- Nombre de salles disponibles
- Total des réservations
- Nombre de réservations confirmées

## 📦 Architecture

### Technologies

| Composant | Technologie |
|-----------|------------|
| Backend | PHP 8+ (natif) |
| Base de données | CouchDB 3.x |
| Frontend | HTML5 + CSS3 |
| Communication | HTTP/REST |

### Structure du Projet

```
SysRéservation/
├── index.php                  # Page principale de l'application
├── config_couchdb.php         # Configuration et classe CouchDB
├── test_connection.php        # Script de test de connexion
├── test_db.php               # Script de test de la BD
├── couchdb_debug.log         # Logs de debug (auto-généré)
└── README.md                 # Ce fichier
```

### Architecture CouchDB

**Base de données** : `reservation_system`

**Collections de documents** :

1. **Salles**
```json
{
  "_id": "salle_001",
  "type": "salle",
  "nom": "Salle de Réunion A",
  "capacite": 10,
  "equipements": ["Projecteur", "Tableau blanc"],
  "localisation": "Étage 2"
}
```

2. **Réservations**
```json
{
  "_id": "res_1234567890",
  "type": "reservation",
  "salleId": "salle_001",
  "dateDebut": "2024-01-15 10:00",
  "dateFin": "2024-01-15 12:00",
  "utilisateur": "Jean Dupont",
  "objet": "Réunion d'équipe",
  "participants": 8,
  "statut": "confirmée",
  "dateCreation": "2024-01-10 14:30:45"
}
```

**Vues MapReduce** (`_design/reservations`) :
- `by_salle` : Réservations groupées par salle
- `by_date` : Réservations triées par date
- `by_user` : Réservations groupées par utilisateur

## 🚀 Installation

### Prérequis

- **PHP** 8.0 ou supérieur
- **cURL** activé dans PHP
- **CouchDB** 3.x en cours d'exécution
- **Docker** (optionnel, pour CouchDB)

### Étape 1 : Lancer CouchDB

#### Avec Docker (recommandé)
```bash
docker run -d \
  --name couchdb \
  -p 5984:5984 \
  -e COUCHDB_USER=admin \
  -e COUCHDB_PASSWORD=password \
  couchdb:latest
```

#### Sans Docker
[Installer CouchDB](https://docs.couchdb.org/en/stable/install/index.html) selon votre système d'exploitation.

### Étape 2 : Configurer l'Application

1. **Cloner ou télécharger le projet**
```bash
cd SysRéservation
```

2. **Vérifier/modifier `config_couchdb.php`**
```php
// Configuration CouchDB
define('COUCHDB_HOST', 'http://localhost');
define('COUCHDB_PORT', 5984);
define('COUCHDB_USERNAME', 'admin');      // Laisser vide si pas d'auth
define('COUCHDB_PASSWORD', 'password');   // Laisser vide si pas d'auth
define('COUCHDB_DB_NAME', 'reservation_system');
```

### Étape 3 : Lancer l'Application

```bash
# Démarrer le serveur PHP intégré
php -S localhost:8000

# L'application est maintenant accessible à :
# http://localhost:8000
```

## 🔧 Configuration

### Variables d'Environnement (config_couchdb.php)

| Variable | Description | Défaut |
|----------|-------------|--------|
| `COUCHDB_HOST` | URL du serveur CouchDB | `http://localhost` |
| `COUCHDB_PORT` | Port CouchDB | `5984` |
| `COUCHDB_USERNAME` | Nom d'utilisateur | `admin` |
| `COUCHDB_PASSWORD` | Mot de passe | `password` |
| `COUCHDB_DB_NAME` | Nom de la base | `reservation_system` |

### Sans Authentification

Si votre CouchDB n'a pas d'authentification :

```php
define('COUCHDB_USERNAME', '');
define('COUCHDB_PASSWORD', '');
```

## 🧪 Tests de Connexion

### Test Simple
```bash
php test_connection.php
```

### Test Complet de la Base de Données
```bash
php test_db.php
```

## 📚 Concepts NoSQL Illustrés

### 1. **Schéma Dynamique**
Les documents peuvent avoir des structures différentes. Vous pouvez ajouter des champs sans migration :

```php
// Salle simple
$salle1 = ['type' => 'salle', 'nom' => 'Salle A'];

// Salle avec propriétés supplémentaires
$salle2 = ['type' => 'salle', 'nom' => 'Salle B', 'wifi' => true, 'videoconference' => true];
```

### 2. **Documents Imbriqués**
Les équipements sont directement intégrés dans le document de salle :

```json
{
  "nom": "Salle de Conférence",
  "equipements": ["Micro", "Écran géant", "Système son"],
  "localisation": "Étage 3"
}
```

### 3. **Vues MapReduce**
Les vues permettent des requêtes complexes sans JOIN :

```javascript
// Réservations groupées par salle
function(doc) {
  if(doc.type === "reservation")
    emit(doc.salleId, doc);
}
```

### 4. **Pas de Relations**
Pas de clés étrangères complexes, chaque document est autonome.

## 💡 Utilisation

### Créer une Réservation

1. Accédez à l'application : `http://localhost:8000`
2. Remplissez le formulaire "Nouvelle Réservation"
3. Sélectionnez une salle
4. Entrez vos informations et les horaires
5. Cliquez sur "Réserver la salle"

**Validation** :
- Tous les champs sont obligatoires
- La date de fin doit être après la date de début
- Un conflit de réservation est détecté automatiquement

### Afficher les Réservations

Les réservations s'affichent automatiquement triées par date dans la section "Réservations par Date".

### Supprimer une Réservation

Cliquez sur le bouton "Supprimer" dans la carte de la réservation.

## 🎨 Design & UX

- **Interface moderne** avec gradient violet/rose
- **Design responsive** pour mobile et desktop
- **Animations fluides** au survol
- **Statistiques en temps réel**
- **Indicateur de connexion** CouchDB
- **Messages d'erreur clairs** avec icônes

## 🔍 Dépannage

### CouchDB Déconnecté

**Problème** : Le message "CouchDB Déconnecté" s'affiche

**Solutions** :
1. Vérifiez que CouchDB fonctionne :
   ```bash
   curl http://localhost:5984/
   ```

2. Vérifiez les identifiants dans `config_couchdb.php`

3. Vérifiez les logs :
   ```bash
   tail -50 couchdb_debug.log
   ```

### Erreur de Connexion cURL

**Problème** : "Call to undefined function curl_init"

**Solution** : Activez l'extension cURL PHP
```bash
# macOS avec Homebrew
brew install php
php -m | grep curl

# Linux
sudo apt-get install php-curl
```

### Salles Non Affichées

**Problème** : Le formulaire n'affiche aucune salle

**Solutions** :
1. Vérifiez la connexion CouchDB
2. Vérifiez que la base `reservation_system` existe
3. Lancez l'initialisation :
   ```bash
   php -r "require 'config_couchdb.php'; $couchdb->initDatabase(); echo 'OK';"
   ```

## 📈 Améliorations Futures

- [ ] Interface d'administration
- [ ] Authentification utilisateur
- [ ] Notifications par email
- [ ] Export des réservations (PDF/Excel)
- [ ] Vue calendrier interactive
- [ ] Approbation de réservations
- [ ] Gestion de récurrences
- [ ] API REST complète
- [ ] Dashboard analytique
- [ ] Intégration avec Google Calendar

## 📄 Licence

Ce projet est fourni à titre d'exemple pédagogique.

## 👥 Support

Pour tout problème ou question :

1. Consultez les logs : `couchdb_debug.log`
2. Lancez les tests de connexion
3. Vérifiez la configuration CouchDB
4. Consultez la [documentation CouchDB](https://docs.couchdb.org/)

## 🔗 Liens Utiles

- **CouchDB Dashboard** : http://localhost:5984/_utils
- **Documentation CouchDB** : https://docs.couchdb.org/
- **API REST CouchDB** : https://docs.couchdb.org/en/stable/api/

## 📝 Notes

- Les identifiants de base par défaut : `admin` / `password`
- La base de données est créée automatiquement au premier lancement
- Les salles de base sont insérées au premier lancement
- Les logs de debug sont conservés dans `couchdb_debug.log`

---

**Créé avec ❤️ en PHP natif et CouchDB**
