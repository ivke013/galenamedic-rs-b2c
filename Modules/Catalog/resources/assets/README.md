# Catalog Module Assets

CSS and JS files for the Catalog admin views.

## Structure

- `css/catalog-admin-common.css` - Shared admin styles (page actions, data grid, buttons, form controls)
- `css/attributes-index.css` - Attributes index & edit (value items, drag handles, new value row)
- `css/products-index.css` - Products listing page styles (filters, grid, mass actions)
- `css/categories-index.css` - Categories page styles (resizer, tree, breadcrumb, jsTree)
- `css/product-images-upload.css` - Product image upload zone (drag & drop, preview grid)
- `js/catalog-utils.js` - Shared utilities (slugify, debounce, escapeHtml, toast notifications)
- `js/attributes-edit.js` - Attribute edit page (values drag-drop, add/edit/delete)
- `js/brands-form.js` - Brand create/edit form (slug check, Summernote, logo zone, AJAX submit)
- `js/products-index.js` - Products listing page logic (AJAX, Select2, toasts)
- `js/categories-index.js` - Categories page logic (jsTree, Summernote, slug check, image upload)
- `js/product-form.js` - Product create/edit form (SKU/slug auto-fill, Quill, category tree, image upload)

## Publishing

After pulling changes, publish assets to public:

```bash
php artisan vendor:publish --tag=catalog-assets --force
```

This copies assets to `public/modules/catalog/`.
