# Reviews Module

## Arhitektonski principi

### Odgovornosti
- Ratings sistem (1-5 stars)
- Moderacija komentara (pending, approved, rejected)
- Integracija sa Product modelom
- ActivityLog integracija

### Struktura
- `App/Models/Review.php` - Review model (ratings, moderation, ActivityLog ready)
- `App/Http/Controllers/ReviewController.php` - Review management (CRUD, moderation)
- `App/Services/ReviewService.php` - Business logika za reviews
- `App/Providers/ReviewsServiceProvider.php` - Service provider

### Arhitektonski principi
- **Ratings sistem**: 1-5 stars rating
- **Moderacija**: Svi reviews su pending po defaultu, zahtevaju odobrenje
- **Integracija sa Product**: Review je vezan za Product model
- **Verified Purchase**: Mogućnost označavanja da je kupac kupio proizvod

### Review Statuses
- `pending` - Review čeka na moderaciju
- `approved` - Review je odobren i prikazuje se
- `rejected` - Review je odbačen

### Eventi
Modul emituje sledeće evente:
- `ReviewCreated` - kada se review kreira
- `ReviewUpdated` - kada se review ažurira
- `ReviewApproved` - kada se review odobri
- `ReviewRejected` - kada se review odbije

### Integracije
- **Catalog Module**: Review je vezan za Product model
- **ActivityLog**: Sve izmene se loguju automatski
- **Customer Module**: Review može biti vezan za Customer (opciono za guest reviews)

### Extension Points
- Pluginovi mogu slušati evente za dodatne akcije (npr. email notifikacije)
- ReviewService može biti proširen kroz dependency injection
- Rating calculation može biti proširen za dodatne metrike
