# Analiza UserProfile modula – refaktorisanje za kvalitet i čitljivost

## 1. Trenutno stanje

| Komponenta | Lokacija | Veličina / napomena |
|------------|----------|----------------------|
| **Kontroler** | `App/Http/Controllers/UserProfileController.php` | **~1037 linija** – jedan “god object” |
| **Overview view** | `resources/views/overview.blade.php` | **~777 linija** – jedan veliki fajl sa 4 taba |
| **JS** | `resources/js/overview.js` | **~662 linije** – sva logika u jednom IIFE |
| **Rute** | `routes/web.php` | 16 ruta, sve u jednom kontroleru |
| **Testovi** | `Tests/Feature/UserProfileOverviewTest.php` | 35 testova, sve na jedan kontroler |

Modul nema: Form Request klasa, Action/Service klasa, View Composer-e, posebne DTO/Value objekte.

---

## 2. Glavni problemi

### 2.1 Kontroler – prevelik i sve u jednom mestu

- **Jedan klasa** drži: pregled, aktivnost, bezbednost, podešavanja, tema, lozinka, 2FA, email verifikacija, sesije, rezervni email, profil.
- **Duplikacija:**
  - Lista `$securityDescriptions` definisana **2 puta** (getActivityCategory + getSecurityActivitiesPaginated); treba konstanta ili helper.
  - `$visibilityLabels` / `$notifLabels` – više puta isti nizovi; treba izvući u jednu metodu ili lang.
  - Ponavljajući obrazac: validacija → update user → activity log → `json ili redirect` – može u trait ili helper.
- **Preklapanje responsa:** skoro svaka akcija ima isti blok:
  ```php
  if ($request->wantsJson() || $request->ajax()) {
      return response()->json([...]);
  }
  return redirect()->route('admin.user-profile.overview')->withFragment('tab-...')->with(...);
  ```
  To može biti jedna metoda npr. `respondSettings($request, $message, $fragment)`.
- **Overview akcija** učitava previše u jednom koraku: aktivnosti, sesije, security activities, profile completion, jezici – teško za testiranje i pregled.
- **Mrtav kod:** `getSecurityActivities(User $user)` se nigde ne poziva (overview koristi samo `getSecurityActivitiesPaginated`).

### 2.2 Validacija i pravila

- Pravila za profil (ime, email, JMBG, avatar) i lozinku su **inline u kontroleru**.
- Nema **Form Request** klasa: teško je reuse i testirati validaciju posebno.
- Preporuka: `UpdateProfileDetailsRequest`, `UpdatePasswordRequest`, `UpdateSettingsRequest`, `UpdateBackupEmailRequest` itd.

### 2.3 Biznis logika u kontroleru

- Izračunavanje **profile completion**, filtriranje aktivnosti po tipu, grupisiranje po danu, **date clamping** (date_from/date_to) – sve u kontroleru.
- Upload **avatara** (direktorijum, ime fajla, brisanje starog) – takođe u kontroleru.
- Ovo bi bilo čitljivije u **Service** klasama (npr. `ProfileCompletionService`, `UserActivityService`, `AvatarService`) ili u **Action** klasama po akciji.

### 2.4 View – jedan veliki Blade

- `overview.blade.php` sadrži sve 4 taba (Pregled, Podešavanja, Aktivnost, Bezbednost) u jednom fajlu.
- Teško je locirati deo koji menjaš; poželjno je razdvojiti po tabu u **partials** (npr. `overview-tab.blade.php`, `settings-tab.blade.php`, `activity-tab.blade.php`, `security-tab.blade.php`) i u glavnom view-u samo `@include` ili `@component`.

### 2.5 Prevodi i labele u kodu

- Na nekoliko mesta **hardkodirani** stringovi za activity log: npr. `'Prijava na nalog'`, `'Svi'`, `'Samo ulogovani'`, `'Ko vidi moje ime'` – treba koristiti `__('userprofile::userprofile....')` konzistentno.
- U `updatePassword()` poruka za uspeh koristi `__('userprofile.security.success')` **bez namespace** – treba `__('userprofile::userprofile.security.success')` da ne bi ostajao ključ na frontu.

### 2.6 JavaScript

- `overview.js` – jedan veliki IIFE sa mnogo funkcija; sve u globalnom scope-u (bez modula).
- Nema jasnog razdvajanja po domenu (tema, aktivnost, bezbednost, forma profila).
- Možda razdvojiti na manje fajlova ili bar na logičke “sekcije” sa jasnim komentarima, ili preći na ES module po tabu.

### 2.7 Zavisnosti i lokacija koda

- Kontroler koristi `App\Models\User`, `App\Notifications\PasswordChangedNotification`, `App\Services\LocaleService`, `App\Services\UserSessionService` – zavisnosti su iz glavnog app-a, što je OK za modul koji proširuje core.
- Avatar se čuva u `public_path('avatars')` i putanja je u kontroleru – poželjno je izvući u config modula (npr. `config('userprofile.avatar_disk')` ili `avatar_path`).

---

## 3. Preporuke za refaktorisanje (prioritet)

### Visok prioritet

1. **Izvući Form Request klasu za svaku “formu”**
   - `UpdateProfileDetailsRequest`, `UpdateSettingsRequest`, `UpdatePasswordRequest`, `UpdateBackupEmailRequest`.
   - Validacija i custom poruke u jednoj mestu; kontroler samo poziva `$request->validated()`.

2. **Uvesti konstante / zajedničku listu za security activity types**
   - Jedna konstanta ili static metoda (npr. `UserProfileActivity::securityDescriptions()`) umesto dupliranih nizova u kontroleru.

3. **Ispraviti prevod za promenu lozinke**
   - U `updatePassword()` koristiti `__('userprofile::userprofile.security.success')` i `__('userprofile::userprofile.security.success_logout')` umesto `userprofile.security.*`.

4. **Ukloniti mrtav kod**
   - Ili obrisati `getSecurityActivities()` ili ga koristiti negde (npr. ako zatreba “last N” bez paginacije).

### Srednji prioritet

5. **Razbiti kontroler na manje akcije ili “sub-kontrolere”**
   - Opcija A: **Single Action Controllers** (jedna klasa po akciji, npr. `UpdateProfileDetailsAction`) i rute ka njima.
   - Opcija B: **Traits** po domenu: `HandlesProfileOverview`, `HandlesProfileSettings`, `HandlesProfileSecurity`, glavni kontroler ih use-uje.
   - Opcija C: Ostati na jednom kontroleru, ali **izvući logiku u Service klasu** (npr. `UserProfileOverviewData`, `UserProfileSettingsService`), kontroler samo koordinira.

6. **Service klasa za overview podatke**
   - Npr. `UserProfileOverviewData::for(User $user)` koji vraća niz: aktivnosti, activityCountLast7Days, profileCompletionPercent, userSessions, userIsOnline, securityActivityPaginator, admin languages itd. Kontroler u `overview()` samo poziva ovaj servis i prosleđuje view-u.

7. **Helper za “respond JSON ili redirect”**
   - Npr. `$this->respondToProfileRequest($request, $message, $fragment)` da smanji ponavljanje u svakoj akciji.

8. **Razbiti overview.blade.php na partials po tabu**
   - `partials/overview-tab.blade.php`, `partials/settings-tab.blade.php`, `partials/activity-tab.blade.php`, `partials/security-tab.blade.php` – glavni view samo layout + tab navigacija + include-ovi.

### Niži prioritet

9. **Avatar upload u poseban servis**
   - `AvatarService::update(User $user, UploadedFile $file)` i `AvatarService::remove(User $user)` – putanja i pravila u config/servisu.

10. **Activity log labele iz prevoda**
    - Svi labeli za activity (notify_login, visibility_name, itd.) iz lang fajla umesto hardkodiranih stringova.

11. **JS struktura**
    - Razmotriti podele overview.js po funkcijama (tema, activity filter, security forms, edit profile) u manje fajlova ili jasno označene sekcije.

12. **Config za putanju avatara**
    - Npr. `config/userprofile.php`: `avatar_path` ili `avatar_disk` da se ne hardkoduje `public_path('avatars')` u kontroleru.

---

## 4. Rezime

| Oblast | Problem | Predlog |
|--------|---------|---------|
| Kontroler | Prevelik, sve u jednoj klasi | Service za overview podatke, Form Requests, eventualno traits ili single-action classes |
| Validacija | Inline u kontroleru | Form Request klase |
| Duplikat | securityDescriptions, visibilityLabels, notifLabels | Konstante / jedan helper ili lang |
| Odgovor | Ponavljajući json/redirect blok | Helper metoda `respondToProfileRequest` |
| View | Jedan veliki overview | Partials po tabu |
| Prevodi | Hardkodirani labele + pogrešan key za password success | Konzistentno `userprofile::userprofile.*` |
| Mrtav kod | getSecurityActivities() | Ukloniti ili koristiti |
| Avatar | Putanja i logika u kontroleru | Config + opciono AvatarService |

Refaktorisanje možeš raditi postepeno: prvo Form Request + ispravka prevoda + uklanjanje duplikata i mrtvog koda, zatim izvlačenje overview logike u servis i razbijanje view-a na partials, na kraju (po želji) single-action kontroleri ili traits za čitljivost.
