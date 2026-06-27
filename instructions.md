# Instructions Générales du Projet - Système Domotique Analytique

Ce document sert de contexte et de directive principale pour toutes les opérations de génération de code, de refactoring, et d'automatisation des tâches au sein de cet espace de travail.

## 1. Contexte et Environnement Système
Tu disposes d'un contrôle total de l'environnement d'exploitation (OS) et de l'accès aux outils de développement locaux via le terminal intégré. L'environnement est configuré et prêt à l'emploi avec les composants suivants :
- **Chemin racine du projet :** `C:\Users\Admin\Codage\domo_aldi`
- **Serveur web & Serveur local PHP :** WampServer & `symfony-cli` (Symfony Server)
- **Gestionnaire de dépendances Backend :** Composer
- **Runtime JavaScript & Gestionnaire Frontend :** Node.js & npm
- **Base de données NoSQL :** MongoDB (Visualisation via MongoDB Compass)
- **Gestionnaire de version :** Git
- **IDE :** Visual Studio Code (Workspace préconfiguré)

La structure des dossiers (`/backend` pour Symfony et `/frontend` pour React) est déjà en place et initialisée.

## 2. Directives Technologiques & Bonnes Pratiques
Pour toute suggestion, génération de scripts ou écriture de fichiers, applique strictement les exigences suivantes :

### Backend (API REST) :
- **Framework :** Symfony 8 (utiliser impérativement les toutes dernières versions stables et fonctionnelles de 2026).
- **Paradigme PHP :** PHP 8.3+ avec typage strict, déclarations de types de retour, propriétés en lecture seule (`readonly`), et syntaxe moderne (attributs natifs).
- **Persistance :** Doctrine MongoDB ODM pour la gestion de la collection NoSQL `device_logs`.
- **Bonnes pratiques :** Injection de dépendances via le constructeur, utilisation de contrôleurs légers et découpés, respect du principe de responsabilité unique, gestion propre du cycle de vie des documents via les Lifecycle Callbacks.

### Frontend (Interface d'administration Desktop) :
- **Bibliothèque :** ReactJS (dernière version stable majeure).
- **Langage :** **JavaScript pur (.jsx) uniquement**. Ne jamais utiliser de TypeScript (.ts/.tsx).
- **Outil de Build :** Vite.
- **Stylisation :** Tailwind CSS avec approche utilitaire et thématique sombre (slate/indigo/sky) adaptée à un affichage sur grand écran ou console tactile desktop.
- **Gestion des États :** Hooks de base (`useState`, `useEffect`, `useCallback`) privilégiés pour la réactivité asynchrone des données de l'API.

## 3. Architecture Globale attendue
Le projet est un système domotique découplé fonctionnant en réseau local :
1. L'ESP32 ou l'application mobile envoie des requêtes HTTP POST au backend Symfony.
2. Le backend valide le payload, structure le document et l'enregistre de manière persistante dans la base de données MongoDB.
3. L'interface d'administration ReactJS interroge l'API Symfony via des requêtes asynchrones pour afficher un tableau de bord analytique en temps réel (Statut de l'appareil, température, logs bruts de MongoDB).

## 4. Tâches et Périmètre d'Action de l'Assistant
En tant qu'assistant de développement, tes objectifs prioritaires sont :
- Configurer les fichiers de mapping et d'environnement (`.env`, `doctrine_mongodb.yaml`, `nelmio_cors.yaml`).
- Assurer le paramétrage correct des ports de communication pour éviter les blocages CORS entre le frontend et le backend.
- Structurer les pipelines d'agrégation MongoDB au sein des repositories Symfony pour optimiser les performances des requêtes analytiques (calculs de moyennes de température, compteurs d'écriture).
- Veiller à ce que l'interface React soit exempte de dépendances lourdes inutiles en exploitant des icônes légères et des requêtes natives.
- Automatiser et documenter les commandes de déploiement et de lancement locaux via des scripts ou des raccourcis de terminal VS Code.