<?php

/*
|--------------------------------------------------------------------------
| LEGAL – Angaben für Impressum & Datenschutzerklärung
|--------------------------------------------------------------------------
| Alle Werte kommen aus der .env (LEGAL_*). Vor dem Go-Live zwingend
| mit den echten Angaben befüllen.
*/

return [
    'company' => env('LEGAL_COMPANY', '[LEGAL: Name / Firma]'),
    'owner' => env('LEGAL_OWNER', '[LEGAL: Vertretungsberechtigte Person]'),
    'street' => env('LEGAL_STREET', '[LEGAL: Straße Hausnummer]'),
    'zip_city' => env('LEGAL_ZIP_CITY', '[LEGAL: PLZ Ort]'),
    'country' => env('LEGAL_COUNTRY', 'Deutschland'),
    'email' => env('LEGAL_EMAIL', '[LEGAL: kontakt@example.de]'),
    'phone' => env('LEGAL_PHONE', '[LEGAL: Telefonnummer]'),
    'vat_id' => env('LEGAL_VAT_ID'),
    'responsible_content' => env('LEGAL_RESPONSIBLE_CONTENT', '[LEGAL: Verantwortlich nach § 18 Abs. 2 MStV]'),
    'hoster' => env('LEGAL_HOSTER', 'netcup GmbH, Daimlerstraße 25, 76185 Karlsruhe'),
];
