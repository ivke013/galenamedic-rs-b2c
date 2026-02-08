# Changelog

All notable changes to this UserProfile module will be documented in this file.

## [Unreleased]

### Added

- **User Panel (view drugog korisnika)** – admin može da otvori profil drugog korisnika iz UserManager liste (link „Profil korisnika” / „User panel”):
  - Ruta `GET /admin/user-profile/view/{user}` – overview za drugog korisnika
  - Isti sadržaj kao vlastiti profil: online status, aktivnost (7 dana), popunjenost profila, svi tabovi
  - **View-only režim** – obaveštenje na vrhu stranice „Pregled profila korisnika (samo čitanje)”; forme u tabovima Podešavanja i Bezbednost su disabled
  - Dugme „Nazad na korisnika” vodi na UserManager show stranicu
- **Svi tabovi vidljivi u view-only režimu** – Pregled, Podešavanja, Aktivnost, Bezbednost (ranije su Podešavanja i Bezbednost bili skriveni)

### Changed

- `UserProfileController::overviewForUser()` – prosleđuje `viewUserMode`, `activityDataUrl` i `securityActivityDataUrl` sa `view_user_id` za AJAX
- `activityData()` i `securityActivityData()` – podrška za `view_user_id` query parametar kada admin pregleda profil drugog korisnika
- `overview.blade.php` – view-only notice, disabled forme u Podešavanja/Bezbednost kada `viewUserMode`

### Lang

- `view_only_notice`, `view_only_hint`, `back_to_user` (sr, en)
