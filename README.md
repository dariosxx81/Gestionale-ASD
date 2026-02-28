# Gestionale ASD Etnabikeland

Applicativo PHP per la gestione contabilità dell'associazione sportiva.

## Requisiti

- PHP 8.0+
- MySQL 8.0+
- Server web: Apache (XAMPP/WAMP) o Nginx

## Installazione

### 1. Copia i file

Copia la cartella `gestionale-asd/` nella root del tuo server (es. `C:\xampp\htdocs\gestionale-asd`).

### 2. Crea il database

Apri **phpMyAdmin** e importa il file `database.sql`:
- Crea database `gestionale_asd`
- Importa `database.sql`

### 3. Configura la connessione

Modifica `config/database.php` con le tue credenziali:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestionale_asd');
define('DB_USER', 'root');      // il tuo utente MySQL
define('DB_PASS', '');          // la tua password MySQL
```

### 4. Accedi

Apri il browser su: `http://localhost/gestionale-asd/`

**Credenziali default:**

| Username | Password |
|----------|----------|
| `admin`  | `password` |

> ⚠️ **Cambia la password al primo accesso!**  
> Vai in phpMyAdmin → tabella `utenti` → aggiorna il campo `password` con `password_hash('nuova_password', PASSWORD_DEFAULT)`

## Struttura

```
gestionale-asd/
├── index.php               # Entry point
├── login.php               # Pagina login
├── logout.php              # Logout
├── database.sql            # Schema database
├── config/database.php     # Configurazione DB
├── includes/               # Funzioni condivise
├── pages/
│   ├── dashboard.php       # Dashboard principale
│   ├── movimenti/          # Libro Cassa (CRUD)
│   ├── banca/              # Estratto Conto + Import + Riconciliazione
│   ├── soci/               # Anagrafica soci
│   └── report/             # Report annuale
├── api/movimenti.php       # API AJAX (JSON)
└── assets/                 # CSS, JS, immagini
```

## Funzionalità

- ✅ Dashboard con KPI saldi (Cassa, Banca, PayPal, QSS)
- ✅ Grafico mensile entrate/uscite (Chart.js)
- ✅ Libro Cassa con filtri avanzati e paginazione
- ✅ Inserimento / Modifica movimenti multi-conto
- ✅ Export CSV del libro cassa
- ✅ Import estratto conto bancario (CSV)
- ✅ Riconciliazione banca ↔ libro cassa
- ✅ Anagrafica soci con storico pagamenti
- ✅ Report annuale con grafici per categoria
- ✅ Gestione multi-anno fiscale

## Import Estratto Conto CSV

Il file CSV deve avere il separatore `;` e le colonne:

```
Data Contabile;Data Valuta;Tipo Operazione;Descrizione;Importo;Saldo
```

Esempio:
```
03/01/2026;02/01/2026;GIROCONTO/BONIFICO;Mario Rossi - quota;25,00;7440,00
```
