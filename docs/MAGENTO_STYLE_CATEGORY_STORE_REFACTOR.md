# Magento 2-Style Category & Store Refactor

## Šta je izmenjeno

Sistem kategorija i prodavnica je refaktorisan da radi kao **Magento 2**: svaka prodavnica ima **root kategoriju**, a stablo kategorija se prikazuje od te root nadole. Dodela kategorija prodavnicama više nije ručna – određuje je hijerarhija stabla.

---

## 1. Nova kolona: `stores.root_category_id`

- **Migracija:** `Modules/Catalog/Database/migrations/2026_02_17_100000_add_root_category_id_to_stores_table.php`
- Svaka prodavnica ima `root_category_id` (FK na `categories.id`).
- Pri migraciji postojećih prodavnica, `root_category_id` se postavlja na default kategoriju.

---

## 2. Store model i forma

**Store model (`Modules/Store/App/Models/Store.php`):**
- U `fillable` je dodato `root_category_id`.
- Dodata je relacija `rootCategory()` prema `Category`.

**Store forma (`Modules/Store/resources/views/partials/form.blade.php`):**
- Novo polje **Root Category** – izbor root kategorije za prodavnicu.
- Ako je prazno pri kreiranju, automatski se postavlja default kategorija.

**StoreService (`Modules/Store/App/Services/StoreService.php`):**
- Metoda `assignDefaultRootCategoryToStore()`:
  - Ako prodavnica nema `root_category_id`, postavlja se default kategorija.
  - Root kategorija se attach-uje u `category_store` za tu prodavnicu.

---

## 3. Stablo kategorija (Tree)

**Kada je izabrana prodavnica (scope):**
- Stablo se gradi od **root kategorije te prodavnice** (`store.root_category_id`).
- Prikazuje se samo root + svi potomci (po `parent_id`).
- Redosled: `category_store.position` za tu prodavnicu.

**Kada je "All Store Views":**
- Prikazuju se sve root kategorije (`parent_id = null`).
- Pored svake kategorije: u kojim prodavnicama se prikazuje (izračunato iz hijerarhije).

---

## 4. Kreiranje kategorija

**Stara logika:** Ručna dodela prodavnica preko checkbox-a.

**Nova logika (Magento-style):**
- Kategorija se automatski dodeljuje prodavnicama čiji **root** sadrži roditelja te kategorije.
- Ako je `parent_id = null` (root kategorija): dodeljuje se svim prodavnicama koje imaju `root_category_id`.
- Ako je `parent_id` postavljen: dodeljuje se samo prodavnicama čiji root je isti kao root roditelja (tj. roditelj je u tom stablu).

---

## 5. Uklonjena ručna dodela prodavnica

- Uklonjene su checkbox-e "Assign to Stores" iz forme kategorije.
- Dodela je sada automatska na osnovu položaja u stablu.
- Dodat je hint: *"Kategorija se prikazuje u prodavnicama prema položaju u stablu..."*

---

## 6. CategoryService – nove metode

- **`getTreeRootForCategory(Category $category)`** – vraća root kategoriju (kretanje po `parent_id` do vrha).
- **`getStoreIdsForCategoryTree(Category $category)`** – vraća ID-jeve prodavnica čiji root sadrži tu kategoriju.
- **`getStoreIdsForNewCategory(?int $parentId)`** – vraća ID-jeve prodavnica u koje treba attach-ovati novu kategoriju (na osnovu roditelja).

---

## 7. Kako sada radi (flow)

### Kreiranje nove prodavnice
1. Admin kreira prodavnicu (Store Create).
2. Opciono bira Root Category; ako ne, postavlja se default kategorija.
3. Root kategorija se attach-uje u `category_store` za tu prodavnicu.

### Kreiranje nove kategorije
1. Admin dodaje kategoriju (npr. kao child postojeće).
2. Sistem izračunava prodavnice čiji root sadrži roditelja.
3. Kategorija se attach-uje samo u te prodavnice (u `category_store`).

### Prikaz stabla
- **Scope = Prodavnica X:** Stablo = root prodavnice X + svi potomci.
- **Scope = All Store Views:** Prikazuju se svi root-ovi, sa oznakom u kojim prodavnicama se prikazuju.

### Uređivanje kategorije
- Scope određuje za koju prodavnicu se uređuju slug, meta, opisi.
- Dodela prodavnica se ne menja ručno – zavisi od položaja u stablu.

---

## 8. Tabela `category_store`

Ostaje u upotrebi za:
- `slug`, `meta_title`, `meta_description`, `description_above`, `description_below` (po prodavnici)
- `position`, `is_active`, `include_in_menu`, `display_mode`, `sort_by` (po prodavnici)

Red u `category_store` se kreira kada se kategorija attach-uje prodavnici – automatski pri kreiranju kategorije ili pri kreiranju prodavnice (za root).
