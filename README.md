<table>
  <tr>
    <td width="46%" valign="top">
      <h2>Palu Business Recovery (v2)</h2>
      <p><b>Geospatial Business Location Recovery &amp; Field Verification System</b> for BPS Kota Palu (SE2026).</p>
      <p>
        <a href="https://bps-verif-location.pinnhost.my.id/"><img src="https://img.shields.io/badge/LIVE-bps--verif--location.pinnhost.my.id-0061A4?style=for-the-badge" alt="Live Site"></a>
      </p>
      <p>
        <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" />
        <img src="https://img.shields.io/badge/Vue-3_+_Pinia-4FC08D?style=flat-square&logo=vuedotjs&logoColor=white" />
        <img src="https://img.shields.io/badge/GIS-Leaflet.js-199900?style=flat-square&logo=leaflet&logoColor=white" />
        <img src="https://img.shields.io/badge/Auth-Sanctum-111827?style=flat-square" />
      </p>
      <ul>
        <li><b>Human-in-the-Loop Scoring</b> — Ranked coordinate candidates with source provenance before approval.</li>
        <li><b>Chrome Search Assistant</b> — Token-paired extension workers (<code>extension/</code>) with atomic batch locks.</li>
        <li><b>Duplicate &amp; SLS Master</b> — Fuzzy deduplication + SLS administrative boundaries via Excel import/export.</li>
      </ul>
    </td>
    <td width="54%" valign="middle">
      <img src="DOCS/screenshots/dashboard.webp" alt="Palu Business Recovery Dashboard" />
    </td>
  </tr>
</table>

### Map Explorer & Spatial Verification

![Map Explorer Palu](DOCS/screenshots/map-explorer.webp)

### Local Quickstart

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run dev & php artisan serve
```

> Full 15-part engineering docs, OpenAPI spec & SQL schema: [`DOCS/README.md`](DOCS/README.md)
