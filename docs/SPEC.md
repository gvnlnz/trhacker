# Requisiti e specifiche di implementazione per app Trhacker

applicazione che mi permette di tenere traccia dei miei allenamenti, in particolare mi permette di:
- tenere traccia dei giorni in cui mi alleno e quando no.
- tenere traccia di quali esercizi faccio in ogni allenamento (es: deeps, pushup, pullup, deeps agli anelli, ...).
- tenere traccia, per ogni esercizio di quante serie sono state fatte e per ogni serie quante ripetizioni.
- l'app dovrebbe offrire delle "giornate" di allenamento, per semplificare il tracking all'utente.
    es: entro nella sezione degli allenamenti e quando clicco su "nuovo allenamento", l'app offre "tirata" o "spinta", oppure offre "bicipiti-schiena-gambe" piuttosto che "petto-spalle-tricipiti", elencando già alcuni esericizi che l'utente può fare per la giornata elencata.
l'app deve offrire una API accessibile via token per fare query su un particolare allenamento o giornata, in modo che i dati possano essere esportati in formato json o markdown.
- l'app deve chiedere all'utente se vuole inserire peso, età e altezza. per motivi legali non credo convenga salvare questi dati lato server, piuttosto in memoria del browser. quando si esportano i dati sull'allenamento devono essere allegati anche questi tre.
- l'esportazione deve poter avvenire anche tramite UI, per esempio con un tasto "copia dati allenamento", che copia negli appunti del device i dati pronti da incollare.

Parallelamente l'app dovrebbe permettermi di tenere traccia di quello che mangio, in particolare:
- per ogni giornata, permettermi di segnare cosa ho mangiato a colazione, merenda, pranzo, pre-workout e cena e inserire eventualmente altri pasti non previsti.
- a ogni pasto inserito, l'app deve tenere traccia del nome del cibo e delle sue caratteristiche (verdura, carboidrato, proteina, grasso, ...), suggerendo tale oggetto negli inserimenti successivi, per risparmiare tempo.
- stessa esportazione API e non, come per l'allenamento.

### Requisiti non funzionali
- l'app non deve permettere di iscriversi, ma solo login. Gli utenti li creo io dal database, manualmente.
- tieni la tabella database degli utenti il più minimale possibile: magari (username, password, mail(opzionale))