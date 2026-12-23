# Trhacker

Diario personale self-hosted per allenamenti e pasti, con interfaccia in italiano.

## Funzionalità

- **Diario**: calendario mensile con giorni di allenamento, giorni di riposo e pasti registrati.
- **Allenamenti**: esercizi, serie, ripetizioni e note. Scegliendo il tipo di giornata (spinta, tirata, petto-spalle-tricipiti, bicipiti-schiena-gambe o libero) l'app propone gli esercizi. Lo storico è filtrabile per tipo.
- **Pasti**: colazione, merende, pranzo, cena e pasti extra. Ogni cibo ha le sue categorie (verdura, proteina, carboidrato...) e viene riproposto negli inserimenti successivi.
- **Esportazione**: copia negli appunti in Markdown o JSON.
- **API**: accesso in sola lettura tramite token personali.
- **Privacy**: peso, età e altezza sono facoltativi e restano nel browser. Vengono aggiunti solo ai dati copiati dall'interfaccia.
- **Multiutente, senza registrazione**: gli account si creano da riga di comando.

## Self-hosting

Servono Docker con Docker Compose e Git. Lo stack comprende app, Caddy, MySQL e Redis.

1. Clona la repo e crea il file di configurazione:

   ```bash
   git clone https://github.com/gvnlnz/trhacker.git
   cd trhacker
   cp .env.example .env
   ```

2. Genera la chiave dell'applicazione:

   ```bash
   echo "base64:$(openssl rand -base64 32)"
   ```

3. Modifica questi valori in `.env`:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:...        # la chiave appena generata
   DB_PASSWORD=...           # una password a tua scelta
   ```

4. Avvia lo stack e crea il tuo utente:

   ```bash
   docker compose up -d --build
   docker compose exec trhacker-app php artisan user:create mario
   ```

L'app è su <http://localhost:8000>. Le migrazioni vengono eseguite a ogni avvio.

### Dominio e HTTPS

Di default l'app è raggiungibile solo dalla macchina che la ospita. Per esporla su un dominio, punta il DNS al server, apri le porte 80 e 443 e imposta in `.env`:

```dotenv
APP_URL=https://trhacker.example.com
SITE_ADDRESS=trhacker.example.com
APP_BIND=0.0.0.0
HTTP_PORT=80
HTTPS_PORT=443
```

Riesegui `docker compose up -d`: Caddy ottiene e rinnova il certificato da solo.

### Aggiornamento

```bash
git pull
docker compose up -d --build
```

## API

Crea un token dalla pagina **API** dell'app e invialo nell'header `Authorization`:

```bash
curl -H "Authorization: Bearer IL_TUO_TOKEN" \
  "http://localhost:8000/api/v1/days/2026-01-31?format=markdown"
```

| Endpoint (`GET`) | Contenuto |
| --- | --- |
| `/api/v1/days/{data}` | Allenamenti e pasti della giornata |
| `/api/v1/days/{data}/workouts` | Solo gli allenamenti |
| `/api/v1/days/{data}/meals` | Solo i pasti |
| `/api/v1/workouts?from=&to=` | Elenco allenamenti, date facoltative |
| `/api/v1/workouts/{id}` | Un singolo allenamento |

Le date sono in formato `AAAA-MM-GG`. La risposta è in JSON, salvo `?format=markdown`.

## Licenza

[MIT](LICENSE)
