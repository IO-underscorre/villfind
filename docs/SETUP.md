# Setup dell'ambiente di sviluppo (Windows)

Guida per installare tutto il necessario per far girare Villfind su Windows 11.
Tutto si installa **senza privilegi di amministratore**, nella cartella utente.

| Strumento | Versione | Come | Note |
| --- | --- | --- | --- |
| Git | 2.5x | già installato | |
| Node.js | 26 LTS | **nvm** (già installato) | vedi `.nvmrc` |
| Scoop | ultima | script ufficiale | package manager da riga di comando, simile a Homebrew |
| PHP | **8.3** (ora) + **8.5** (dopo l'upgrade a Laravel 13) | Scoop, bucket `versions` | si cambia versione con `scoop reset` |
| Composer | 2.x | Scoop | |
| MySQL | 9.7 LTS | Scoop (`mysql-lts`) | MySQL 8.4 non è disponibile su Scoop; 9.7 è l'LTS corrente |
| HeidiSQL | opzionale | Scoop (`extras/heidisql`) | interfaccia grafica per il DB |

> **Perché due versioni di PHP?** Il backend oggi è su Laravel 10, che supporta
> PHP 8.1–8.3. Laravel 13 (l'ultima major) richiede PHP 8.3–8.5. Quindi si parte
> con la 8.3 e si passa alla 8.5 durante l'aggiornamento di Laravel.

---

## 1. Scoop

In un terminale **PowerShell normale** (non amministratore):

```powershell
Set-ExecutionPolicy -ExecutionPolicy RemoteSigned -Scope CurrentUser
Invoke-RestMethod -Uri https://get.scoop.sh | Invoke-Expression

# bucket aggiuntivi: versioni specifiche (php83, php85...) e app extra
scoop bucket add versions
scoop bucket add extras

# runtime Visual C++, richiesto dalle build Windows di PHP e MySQL
scoop install extras/vcredist2022
```

## 2. PHP (con cambio di versione, come nvm)

```powershell
scoop install versions/php83 versions/php85
scoop reset php83     # attiva la 8.3 (l'ultima installata diventa quella attiva)
php -v
```

### Attivare le estensioni che servono a Laravel

Le build di PHP per Windows hanno quasi tutte le estensioni disattivate.
Questo script crea un file `laravel.ini` nella cartella `conf.d` di **ogni**
versione installata (Scoop la legge automaticamente):

```powershell
foreach ($v in 'php83', 'php85') {
    $confd = Join-Path (scoop prefix $v) 'cli\conf.d'
    @'
extension=curl
extension=fileinfo
extension=intl
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=sodium
extension=zip

memory_limit = 512M
upload_max_filesize = 20M
post_max_size = 25M
'@ | Set-Content -Encoding ascii (Join-Path $confd 'laravel.ini')
}

php -m   # deve elencare curl, fileinfo, intl, mbstring, openssl, pdo_mysql, sodium, zip
```

Se installerai un'altra versione in futuro (es. `php86`), ripeti lo script per quella.

### Cheat-sheet: nvm ⇄ Scoop

| Cosa vuoi fare | Node (nvm) | PHP (Scoop) |
| --- | --- | --- |
| Installare una versione | `nvm install 26` | `scoop install versions/php85` |
| Usare una versione | `nvm use 26` | `scoop reset php85` |
| Versioni installate | `nvm list` | `scoop list php` |
| Versione attiva | `node -v` | `php -v` |
| Aggiornare le patch | `nvm install 26` | `scoop update php83 php85` |
| Disinstallare | `nvm uninstall 24` | `scoop uninstall php83` |

Differenze da tenere a mente:

- `scoop reset` cambia la versione **globalmente** (per tutti i terminali nuovi);
  non c'è un equivalente di `.nvmrc` che cambia versione entrando nella cartella.
- Composer usa sempre il PHP attivo: dopo un `scoop reset` rilancia
  `composer install` se cambi major di PHP.
- Alternativa: [pvm](https://github.com/hjbdev/pvm) è un clone diretto di nvm per PHP
  (`pvm install 8.5`, `pvm use 8.5`), ma è più giovane e meno manutenuto; Scoop gestisce
  anche Composer e MySQL con lo stesso comando.

## 3. Composer

```powershell
scoop install composer
composer --version
```

## 4. MySQL 9.7 LTS

```powershell
scoop install mysql-lts
```

Scoop inizializza il database al primo install: utente `root`, **password vuota**
(va bene solo in locale).

Avvio del server, in un terminale dedicato (Ctrl+C per fermarlo):

```powershell
npm run db:start      # dalla root del progetto, equivale a: mysqld --console
```

Creazione del database del progetto (con il server avviato, da un altro terminale):

```powershell
mysql -u root -e "CREATE DATABASE villfind CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Opzionale, un'interfaccia grafica: `scoop install extras/heidisql`
(oppure DBeaver: `scoop install extras/dbeaver`).

> Se preferisci MySQL sempre attivo come servizio di Windows, da un terminale
> **amministratore**: `mysqld --install MySQL --defaults-file="$(scoop prefix mysql-lts)\my.ini"`
> e poi `net start MySQL`. Per rimuoverlo: `sc stop MySQL` e `sc delete MySQL`.

## 5. Node.js

Già a posto con nvm. Il progetto richiede Node 26 (LTS):

```powershell
nvm install 26
nvm use 26
```

## 6. Primo avvio del progetto

```powershell
cd d:\Projects\villfind
npm install                     # installa le dipendenze JS di backend e frontend

cd backend
composer install
copy .env.example .env
php artisan key:generate
php artisan storage:link        # rende pubblici i file caricati (immagini, CV)
php artisan migrate --seed      # crea le tabelle e i dati di esempio
cd ..

copy frontend\.env.example frontend\.env.local   # opzionale, solo per cambiare l'URL del backend

npm run dev
```

`npm run dev` avvia tre processi insieme:

| Nome | Cosa | URL |
| --- | --- | --- |
| `api` | Laravel (`php artisan serve`) | <http://127.0.0.1:8000> (back-office: `/admin`) |
| `admin` | Vite del back-office (asset Blade) | porta 5173, usata da Laravel |
| `web` | Vite del sito vetrina (Vue) | <http://localhost:5174> |

Il server MySQL va avviato a parte (`npm run db:start`).

## 7. Tenere tutto aggiornato

```powershell
scoop update               # aggiorna Scoop e l'elenco dei pacchetti
scoop status               # cosa è aggiornabile
scoop update *             # aggiorna tutto (patch di PHP, Composer, MySQL...)
composer self-update       # se non lo aggiorna già Scoop
nvm install 26             # ultima patch di Node 26
```

## Estensioni VS Code consigliate

Sono elencate in `.vscode/extensions.json` e VS Code le propone all'apertura:
Vue (Volar), Laravel (ufficiale), PHP Intelephense, EditorConfig.
