<?php

/*
|--------------------------------------------------------------------------
| LEGAL – Angaben für Impressum & Datenschutzerklärung (Privatperson)
|--------------------------------------------------------------------------
| Alle Werte kommen aus der .env (LEGAL_*). Vor dem Go-Live zwingend
| mit den echten Angaben befüllen. Bewusst ohne Firma, Straße,
| Telefonnummer und USt-IdNr. – KataFit ist ein privates, nicht
| kommerzielles Projekt.
|
| LEGAL_ADDRESS ist optional: Bleibt es leer, erscheinen nur PLZ/Ort.
| Hier kann z. B. eine c/o- oder Impressums-Service-Anschrift stehen.
*/

return [
    'name' => env('LEGAL_NAME', '[LEGAL: Vorname Nachname]'),
    'address' => env('LEGAL_ADDRESS'),
    'zip_city' => env('LEGAL_ZIP_CITY', '[LEGAL: PLZ Ort]'),
    'country' => env('LEGAL_COUNTRY', 'Deutschland'),
    'email' => env('LEGAL_EMAIL', '[LEGAL: kontakt@example.de]'),
    'hoster' => env('LEGAL_HOSTER', 'netcup GmbH, Daimlerstraße 25, 76185 Karlsruhe'),
];
