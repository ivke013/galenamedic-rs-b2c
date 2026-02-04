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
