# Catalog Module Assets

CSS and JS files for the Catalog admin views.

## Structure

- `css/products-index.css` - Products listing page styles (filters, grid, mass actions)
- `css/categories-index.css` - Categories page styles (resizer, tree, breadcrumb, jsTree)
- `js/products-index.js` - Products listing page logic (AJAX, Select2, toasts)
- `js/categories-index.js` - Categories page logic (jsTree, Summernote, slug check, image upload)

## Publishing

After pulling changes, publish assets to public:

```bash
php artisan vendor:publish --tag=catalog-assets --force
```

This copies assets to `public/modules/catalog/`.
