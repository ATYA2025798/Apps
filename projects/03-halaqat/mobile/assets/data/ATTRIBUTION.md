# Quran metadata — attribution

`quran-metadata.json` (114 surahs, 604 pages of the Madani mushaf: first/last ayah per page, juz, hizb, surah ayah counts and page ranges) is derived from:

- **Tanzil Quran Metadata** — © Tanzil Project, https://tanzil.net/docs/Quran_Metadata — licensed under **Creative Commons Attribution 3.0** (CC BY 3.0, https://creativecommons.org/licenses/by/3.0/). Changes: converted to JSON, diacritics removed from Arabic surah names.
- Extracted via the npm package **quran-meta 7.1.0** (MIT, https://github.com/quran-center/quran-meta), which embeds the Tanzil lists and cross-checks them against the King Fahd Complex (KFGQPC) Hafs mushaf data. tanzil.net itself was not reachable from the build environment.
- English transliterated surah names from quran-meta's i18n data (MIT).

Only metadata (numbers and surah names) is included — no Quran text.

Import: `php artisan halaqat:import-quran`
