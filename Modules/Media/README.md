# Media Module

## Arhitektonski principi

### Odgovornosti
- Univerzalni upload API (admin + opcionalno storefront)
- Validacija fajlova (konceptualno - tipovi, veličina, itd.)
- Integracija sa Spatie MediaLibrary
- Media library / browser UI je opciono (Phase 2)

### Struktura
- `App/Http/Controllers/MediaController.php` - Media management
- `App/Services/MediaService.php` - Media operations

### Eventi
Modul emituje sledeće evente:
- `MediaUploaded` - kada se media fajl upload-uje

### Arhitektonski principi
- **RESTful API za upload/delete/update**
- **Support za različite file types** (images, documents, itd.)
- **Storage abstraction** (local, S3, itd.)

### Integracije
- **Spatie MediaLibrary**: Storage i management fajlova

### Extension Points
- MediaService može biti proširen sa dodatnim funkcionalnostima
- MediaController može biti proširen sa novim endpoint-ima

## Korišćenje picker komponente

Media picker je reusable komponenta za izbor slika iz galerije. Koristi se u modulima Catalog (kategorije, brendovi), Product, itd.

### Uključivanje u view

```blade
@include('media::partials.picker')
```

Jedan include učitava stilove, modal i skriptu (uključujući jsTree dependency).

### JavaScript API

**Attach mod (modelType + modelId):** Picker poziva attach API i automatski pridružuje sliku modelu.

```javascript
MediaPicker.open({
    modelType: 'category',   // ili 'brand', 'product'
    modelId: 123,
    collection: 'image',     // 'image' za Category, 'logo' za Brand, 'images' za Product
    onAttach: function(res) {
        // res.success, res.url
        // osveži preview itd.
    }
});
```

**onSelect mod (custom handling):** Picker vraća izabranu sliku, stranica sama upravlja.

```javascript
MediaPicker.open({
    onSelect: function(selected) {
        // selected = { id, url } ili niz za multiple
        document.getElementById('image-media-id').value = selected.id;
        // osveži preview...
    }
});
```

**Opcioni parametri:**
- `multiple` – višestruki izbor (vraća niz)
- `folderId` – početni folder
