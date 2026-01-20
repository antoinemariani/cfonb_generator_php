### 2. README.md (Version Symfony)

```markdown
# CFONB Generator - PHP 🚀

Version Symfony 7.4 / PHP 8.5 du générateur de fichiers bancaires CFONB 120.

## 🛠 Installation

```bash
composer require fakerphp/faker symfony/http-client symfony/console

```

## 📖 Utilisation

### 1. Génération de base

Le solde est obligatoire et doit être exprimé en centimes.

```bash
php bin/console app:cfonb:generate --balance 95890 --iban FR76...

```

### 2. Forçage du solde de fin

La dernière ligne s'adapte pour atteindre la cible exacte.

```bash
php bin/console app:cfonb:generate --balance 10000 --target-balance 25000 -n 20

```

### 3. Stress Test et Validation

```bash
php bin/console app:cfonb:generate --balance 50000 --stress-test --validate

```

## ⚙️ Configuration de l'alias

Pour utiliser la commande simplement avec `cfonb` :

1. Ajoutez à votre `.zshrc` :
`alias cfonb='php /path/to/project/bin/console app:cfonb:generate'`
2. `source ~/.zshrc`

```

---

### Pourquoi cette version est supérieure :
* **Typage strict :** Utilisation des `DateTimeImmutable` et du typage de retour PHP 8.
* **Composant Console :** Gestion native des arguments, des options et de l'affichage visuel (`SymfonyStyle`).
* [cite_start]**Nettoyage de texte :** Utilisation de `transliterator_transliterate`, bien plus robuste que le nettoyage manuel pour les accents [cite: 17-38].
* **HttpClient :** Gestion propre des flux de données (streams) pour l'envoi de fichiers lourds à l'API.

**Souhaites-tu que je crée une interface (Trait) pour l'encodage CFONB afin que tu puisses réutiliser la logique `encodeAmount` dans d'autres services de ton application ?**

```