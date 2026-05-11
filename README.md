# SMK

SMK eshte nje projekt web ne PHP per menaxhimin e nje klinike, me module per paciente, termine, pagesa, receta, staf, analiza laboratorike dhe dosje mjekesore.

## Teknologjite

- PHP
- MySQL
- JavaScript
- CSS
- XML

## Struktura

- `index.php` - hyrja ne sistem
- `php/` - faqet dhe logjika e aplikacionit
- `css/` - stilizimi
- `js/` - nderveprimet ne frontend
- `sql/klinika_db.sql` - struktura dhe te dhenat baze te databazes
- `xml/patients.xml` - te dhena XML per paciente

## Konfigurimi lokal

1. Krijo nje databaze MySQL me emrin `klinika_db`.
2. Importo `sql/klinika_db.sql`.
3. Verifiko lidhjen ne `php/config.php`.
4. Hape projektin ne nje server lokal si XAMPP.

## Autori

Publikuar nga [Agon06](https://github.com/Agon06).
