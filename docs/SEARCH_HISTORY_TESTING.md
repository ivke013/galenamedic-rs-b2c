# Uputstvo za testiranje istorije pretrage (Search history)

Ovo uputstvo pokriva sve izmene: prazna istorija, gost, Enter, brisanje istorije (gost i ulogovan), soft delete i AJAX.

---

## 1. Prazna istorija pretrage

**Šta testirati:** Kada nema nijedne pretrage, ispod labele "Istorija pretrage" / "Search history" treba da se vidi svetliji tekst tipa "Nema ništa pretraživano" / "Nothing searched yet".

**Kako testirati:**
- Otvori storefront (npr. početna).
- Klikni u polje za pretragu u headeru da se otvori dropdown.
- Ako nikad nisi pretraživao (gost) ili nemaš sačuvanu istoriju (ulogovan), u dropdownu ispod "Istorija pretrage" treba da stoji siva/svetlija poruka "Nema ništa pretraživano" (sr) odnosno "Nothing searched yet" (en).

---

## 2. Gost – čuvanje upita pri kliku na proizvod ili "Vidi sve"

**Šta testirati:** Kao gost, kada u dropdownu klikneš na proizvod ili na "Vidi sve", trenutni upit treba da se sačuva u istoriji (sessionStorage), kao da si pritisnuo dugme "Pretraži".

**Kako testirati:**
- Budi **gost** (izlogovan ili incognito).
- U header pretrazi npr. "v725" (ili bilo koji pojam koji daje rezultate).
- U dropdownu klikni na **proizvod** ili na **"Vidi sve"** (ne dugme Pretraži).
- Zatim ponovo klikni na polje za pretragu da se otvori istorija.
- U listi "Istorija pretrage" treba da se vidi upit "v725" (ili šta si ukucao).

---

## 3. Enter u polju za pretragu

**Šta testirati:** Kada u polju za pretragu ukucaš tekst i pritisneš **Enter**, treba da se izvrši ista akcija kao pri kliku na dugme Pretraži (prelazak na stranicu rezultata, za gosta i čuvanje u sessionStorage).

**Kako testirati:**
- **Gost:** Ukucaj npr. "laptop", pritisni Enter. Treba da odeš na stranicu rezultata pretrage i da se "laptop" pojavi u istoriji kada ponovo otvoriš pretragu.
- **Ulogovan:** Ukucaj npr. "televizor", pritisni Enter. Treba da odeš na stranicu rezultata i da se upit zabeleži u bazi (pojavi se u istoriji pri sledećem otvaranju pretrage).

---

## 4. Gost – "Obriši istoriju"

**Šta testirati:** Kao gost, u dropdownu treba da postoji opcija "Obriši istoriju pretrage". Klik na nju briše istoriju iz sessionStorage i osvežava prikaz (lista nestane, pojavi se "Nema ništa pretraživano") **bez** osvežavanja cele stranice.

**Kako testirati:**
- Budi **gost**.
- Uradi nekoliko pretraga (ili klikni na proizvod/"Vidi sve") da se napuni istorija.
- Otvori dropdown pretrage – vidi listu stavki i link "Obriši istoriju pretrage".
- Klikni "Obriši istoriju pretrage".
- Stranica se ne osvežava; u dropdownu lista nestane i ispod "Istorija pretrage" treba da ostane samo "Nema ništa pretraživano".

---

## 5. Ulogovan – "Obriši istoriju" (soft delete + AJAX)

**Šta testirati:** Kao ulogovan korisnik, "Obriši istoriju" soft-delete-uje sve stavke (postavlja `deleted_at`), ne briše redove iz baze. Akcija se šalje AJAX-om; stranica se ne osvežava, lista u dropdownu se prazni i prikaže se toast "Istorija pretrage je obrisana."

**Kako testirati:**
- **Uloguj se.**
- Uradi nekoliko pretraga (Enter ili dugme Pretraži) da se napuni istorija u bazi.
- Otvori dropdown pretrage – vidi listu i "Obriši istoriju pretrage".
- Klikni "Obriši istoriju pretrage".
- Stranica se **ne** osvežava.
- Lista u dropdownu nestane (ili ostane prazna / poruka "Nema ništa pretraživano").
- Pojavi se zeleni toast sa porukom tipa "Istorija pretrage je obrisana."
- U bazi u tabeli `user_search_history` redovi tog korisnika i dalje postoje, ali im je `deleted_at` postavljen (ne NULL). Pri sledećem učitavanju istorije prikazuju se samo stavke sa `deleted_at IS NULL`.

---

## 6. Automatski testovi

U projektu postoji feature test koji proverava:
- suggest praznog upita vraća 200 i `data-recent-container`;
- suggest kao gost ne kreira zapise u bazi;
- suggest kao ulogovan ne snima pretragu (samo index stranica snima);
- ulogovan korisnik na index pretrage dobija snimljen upit i suggest ga vraća u istoriji;
- brisanje istorije zahteva auth;
- brisanje istorije postavlja `deleted_at` (soft delete), redovi ostaju u bazi.

Pokretanje:

```bash
php artisan test tests/Feature/SearchHistoryTest.php
```

---

## Rezime

| Scenarijo | Očekivano ponašanje |
|-----------|----------------------|
| Prazna istorija | Svetliji tekst "Nema ništa pretraživano" ispod labele. |
| Gost – klik na proizvod / "Vidi sve" | Upit se čuva u sessionStorage i pojavljuje u istoriji. |
| Enter u polju | Isti efekat kao dugme Pretraži (redirect + čuvanje za gosta / snimanje za ulogovanog). |
| Gost – Obriši istoriju | Čisti sessionStorage, osvežava samo dropdown, bez full page reload. |
| Ulogovan – Obriši istoriju | Soft delete (deleted_at), AJAX, bez reload-a, toast poruka, lista u dropdownu se prazni. |
