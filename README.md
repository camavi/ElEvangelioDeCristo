# El Evangelio de Cristo

Sito Laravel con Blade, CSS e JavaScript nativi. Dominio previsto: elevangeliodecristo.com.

## Avvio locale

Requisiti: PHP 8.3 o superiore, Composer e SQLite.

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Aprire http://127.0.0.1:8000. Non serve compilare il frontend: gli asset sono in `public/css` e `public/js`.

## Contenuti

La prima versione include homepage, elenco e ricerca studi, articoli, presentazione e pagina Alabanzas. I testi sono bozze editoriali da revisionare. Gli studi provvisori sono in `config/content.php`; non è presente un pannello amministrativo. Audio e YouTube saranno integrati quando disponibili: nessun player simulato.

Spagnolo attivo; lingue IT, EN, FR e DE pianificate in `config/languages.php`. Le traduzioni e le rotte multilingua sono da implementare prima di attivarle.

Il logo e il favicon provengono dalla cartella icone fornita. Le foto provvisorie provengono da Unsplash e sono salvate localmente; vedere `ASSETS.md`. I caratteri sono caricati da Google Fonts, con fallback locali Georgia/Arial.

## Verifica

```sh
php artisan test
php artisan view:cache
```

## Produzione

Configurare il document root su `public/`, impostare `APP_URL=https://elevangeliodecristo.com`, `APP_ENV=production`, `APP_DEBUG=false`, configurare database e backup. Il progetto è solo locale e non è stato pubblicato.
