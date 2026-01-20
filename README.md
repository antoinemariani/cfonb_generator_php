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
