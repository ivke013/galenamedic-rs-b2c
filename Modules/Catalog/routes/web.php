<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\App\Http\Controllers\AttributeController;
use Modules\Catalog\App\Http\Controllers\AttributeValueDependencyController;
use Modules\Catalog\App\Http\Controllers\BrandController;
use Modules\Catalog\App\Http\Controllers\CatalogController;
use Modules\Catalog\App\Http\Controllers\CategoryController;
use Modules\Catalog\App\Http\Controllers\ProductController;
use Modules\Catalog\App\Http\Controllers\ProductDownloadableLinkController;
use Modules\Catalog\App\Http\Controllers\ProductQuestionController;
use Modules\Catalog\App\Http\Controllers\ProductQuestionStorefrontController;
use Modules\Catalog\App\Http\Controllers\StorefrontBrandController;
use Modules\Catalog\App\Http\Controllers\StorefrontSearchController;
use Modules\Catalog\App\Http\Controllers\SupplierController;
use Modules\Catalog\App\Http\Controllers\UrlRewriteDispatcherController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group([], function () {
    Route::resource('catalog', CatalogController::class)->names('catalog');
});

// Admin routes: Proizvodi, Katalog (categories)
Route::prefix('admin/catalog')->middleware(['web', 'auth'])->name('catalog.')->group(function () {
    Route::get('products/suggest-slug', [ProductController::class, 'suggestSlug'])->name('products.suggest-slug');
    Route::get('products/check-slug', [ProductController::class, 'checkSlug'])->name('products.check-slug');
    Route::get('products/check-sku', [ProductController::class, 'checkSku'])->name('products.check-sku');
    Route::get('products/export', [ProductController::class, 'export'])->name('products.export');
    Route::delete('products/mass-delete', [ProductController::class, 'massDelete'])->name('products.mass-delete');
    Route::patch('products/mass-update-status', [ProductController::class, 'massUpdateStatus'])->name('products.mass-update-status');
    Route::patch('products/mass-update-categories', [ProductController::class, 'massUpdateCategories'])->name('products.mass-update-categories');
    Route::get('products/search', [ProductController::class, 'search'])->name('products.search');
    Route::get('products/next-sku', [ProductController::class, 'nextSku'])->name('products.next-sku');
    Route::get('products/video-oembed', [ProductController::class, 'videoOembed'])->name('products.video-oembed');
    Route::get('products/duplicates', [ProductController::class, 'duplicateCandidates'])->name('products.duplicates');
    Route::post('products/duplicates/ignore', [ProductController::class, 'ignoreDuplicateGroup'])->name('products.duplicates.ignore');
    Route::get('products/duplicates/export', [ProductController::class, 'exportDuplicates'])->name('products.duplicates.export');

    // Configurable product attributes and variants
    Route::get('products/{product}/configurable-attributes', [ProductController::class, 'getConfigurableAttributes'])->name('products.configurable-attributes');
    Route::post('products/{product}/configurable-attributes', [ProductController::class, 'saveConfigurableAttributes'])->name('products.save-configurable-attributes');
    Route::get('products/{product}/attribute-values', [ProductController::class, 'getAttributeValues'])->name('products.attribute-values');
    Route::get('products/{product}/variants', [ProductController::class, 'getVariants'])->name('products.variants');
    Route::post('products/{product}/generate-variants', [ProductController::class, 'generateVariants'])->name('products.generate-variants');
    Route::post('products/{product}/variants', [ProductController::class, 'saveVariant'])->name('products.save-variant');
    Route::post('products/{product}/variants/bulk-update', [ProductController::class, 'bulkUpdateVariants'])->name('products.bulk-update-variants');
    Route::delete('products/{product}/variants/{variant}', [ProductController::class, 'deleteVariant'])->name('products.delete-variant');
    Route::delete('products/{product}/images/all', [ProductController::class, 'deleteAllImages'])->name('products.delete-all-images');
    Route::delete('products/{product}/images/{mediaId}', [ProductController::class, 'deleteImage'])->name('products.delete-image');
    Route::post('products/{product}/images/upload', [ProductController::class, 'uploadImages'])->name('products.upload-images');
    Route::post('products/{product}/attach-gallery-image', [ProductController::class, 'attachGalleryImage'])->name('products.attach-gallery-image');
    Route::patch('products/{product}/quick-update', [ProductController::class, 'quickUpdate'])->name('products.quick-update');
    Route::delete('products/{product}/storefront', [ProductController::class, 'storefrontDestroy'])->name('products.storefront-destroy');
    Route::get('products/{product}/storefront-editor-config', [ProductController::class, 'storefrontEditorConfig'])->name('products.storefront-editor-config');
    Route::get('products/{product}/image-seo-audit', [ProductController::class, 'imageSeoAudit'])->name('products.image-seo-audit');
    Route::patch('products/{product}/image-seo', [ProductController::class, 'updateImageSeo'])->name('products.update-image-seo');
    Route::post('products/{product}/image-seo-suggest', [ProductController::class, 'suggestImageSeo'])->name('products.image-seo-suggest');
    Route::patch('products/{product}/content-block', [ProductController::class, 'updateContentBlock'])->name('products.update-content-block');
    Route::post('products/{product}/generate-description', [ProductController::class, 'generateDescription'])->name('products.generate-description');
    Route::post('products/{product}/set-primary-image', [ProductController::class, 'setPrimaryImage'])->name('products.set-primary-image');
    Route::get('products/{product}/downloadable-links', [ProductDownloadableLinkController::class, 'index'])->name('products.downloadable-links.index');
    Route::post('products/{product}/downloadable-links', [ProductDownloadableLinkController::class, 'store'])->name('products.downloadable-links.store');
    Route::put('products/{product}/downloadable-links/{downloadable_link}', [ProductDownloadableLinkController::class, 'update'])->name('products.downloadable-links.update');
    Route::delete('products/{product}/downloadable-links/{downloadable_link}', [ProductDownloadableLinkController::class, 'destroy'])->name('products.downloadable-links.destroy');
    Route::get('products/{product}/revisions', [ProductController::class, 'revisions'])->name('products.revisions');
    Route::post('products/{product}/revert/{activityId}', [ProductController::class, 'revert'])->name('products.revert')->whereNumber('activityId');

    Route::resource('products', ProductController::class)->names('products');
    Route::get('brands/suggest-slug', [BrandController::class, 'suggestSlug'])->name('brands.suggest-slug');
    Route::get('brands/check-slug', [BrandController::class, 'checkSlug'])->name('brands.check-slug');
    Route::get('brands/export', [BrandController::class, 'export'])->name('brands.export');
    Route::get('brands/{brand}/revisions', [BrandController::class, 'revisions'])->name('brands.revisions');
    Route::resource('brands', BrandController::class)->names('brands');
    Route::resource('suppliers', SupplierController::class)->names('suppliers');
    Route::get('categories/tree', [CategoryController::class, 'tree'])->name('categories.tree');
    Route::get('categories/suggest-slug', [CategoryController::class, 'suggestSlug'])->name('categories.suggest-slug');
    Route::get('categories/check-slug', [CategoryController::class, 'checkSlug'])->name('categories.check-slug');
    Route::get('categories/export-tree', [CategoryController::class, 'exportTree'])->name('categories.export-tree');
    Route::post('categories/import-tree', [CategoryController::class, 'importTree'])->name('categories.import-tree');
    Route::post('categories/import-csv-preview', [CategoryController::class, 'importCsvPreview'])->name('categories.import-csv-preview');
    Route::post('categories/import-csv', [CategoryController::class, 'importCsv'])->name('categories.import-csv');
    Route::post('categories/duplicate-with-options', [CategoryController::class, 'duplicateWithOptions'])->name('categories.duplicate-with-options');
    Route::get('categories/{category}/revisions', [CategoryController::class, 'revisions'])->name('categories.revisions');
    Route::post('categories/{category}/revert/{activityId}', [CategoryController::class, 'revert'])->name('categories.revert')->whereNumber('activityId');
    Route::get('categories/{category}/redirects', [CategoryController::class, 'redirects'])->name('categories.redirects');
    Route::put('categories/{category}/move', [CategoryController::class, 'move'])->name('categories.move');
    Route::post('categories/restore/{id}', [CategoryController::class, 'restore'])->name('categories.restore')->whereNumber('id');
    Route::patch('categories/{category}/rename', [CategoryController::class, 'rename'])->name('categories.rename');
    Route::patch('categories/{category}/storefront-quick-update', [CategoryController::class, 'storefrontQuickUpdate'])->name('categories.storefront-quick-update');
    Route::patch('categories/{category}/content-block', [CategoryController::class, 'updateContentBlock'])->name('categories.update-content-block');
    Route::get('categories/{category}/products', [CategoryController::class, 'products'])->name('categories.products.index');
    Route::post('categories/{category}/products', [CategoryController::class, 'addProduct'])->name('categories.products.add');
    Route::post('categories/{category}/products/{product}/remove', [CategoryController::class, 'removeProduct'])->name('categories.products.remove');
    Route::put('categories/{category}/products/reorder', [CategoryController::class, 'reorderProducts'])->name('categories.products.reorder');
    Route::resource('categories', CategoryController::class)->names('categories')->except(['create', 'edit']);

    // Attributes routes
    Route::get('attributes/search', [AttributeController::class, 'search'])->name('attributes.search');
    Route::get('attributes', [AttributeController::class, 'index'])->name('attributes.index');
    Route::get('attributes/create', [AttributeController::class, 'create'])->name('attributes.create');
    Route::post('attributes', [AttributeController::class, 'store'])->name('attributes.store');
    Route::get('attributes/{attribute}/edit', [AttributeController::class, 'edit'])->name('attributes.edit');
    Route::put('attributes/{attribute}', [AttributeController::class, 'update'])->name('attributes.update');
    Route::delete('attributes/{attribute}', [AttributeController::class, 'destroy'])->name('attributes.destroy');

    // AJAX routes for attributes
    Route::post('attributes/ajax', [AttributeController::class, 'storeAjax'])->name('attributes.store-ajax');
    Route::put('attributes/{attribute}/ajax', [AttributeController::class, 'updateAjax'])->name('attributes.update-ajax');
    Route::post('attributes/{attribute}/duplicate', [AttributeController::class, 'duplicate'])->name('attributes.duplicate');
    Route::get('attributes/{attribute}/values', [AttributeController::class, 'getValues'])->name('attributes.get-values');
    Route::post('attributes/{attribute}/values', [AttributeController::class, 'addValue'])->name('attributes.add-value');
    Route::put('attributes/{attribute}/values/{value}', [AttributeController::class, 'updateValue'])->name('attributes.update-value');
    Route::put('attributes/{attribute}/values/reorder', [AttributeController::class, 'reorderValues'])->name('attributes.reorder-values');
    Route::delete('attributes/{attribute}/values/{value}', [AttributeController::class, 'deleteValue'])->name('attributes.delete-value');

    // Attribute value dependencies (parent value → child value for configurable variations)
    Route::get('attribute-value-dependencies', [AttributeValueDependencyController::class, 'index'])->name('attribute-value-dependencies.index');
    Route::post('attribute-value-dependencies', [AttributeValueDependencyController::class, 'store'])->name('attribute-value-dependencies.store');
    Route::delete('attribute-value-dependencies/{id}', [AttributeValueDependencyController::class, 'destroy'])->name('attribute-value-dependencies.destroy')->whereNumber('id');
    Route::get('attribute-value-dependencies/attribute/{attribute}/values', [AttributeValueDependencyController::class, 'valuesByAttribute'])->name('attribute-value-dependencies.values');

    // Product Q&A
    Route::get('questions', [ProductQuestionController::class, 'index'])->name('questions.index');
    Route::patch('questions/{question}/answer', [ProductQuestionController::class, 'answer'])->name('questions.answer');
    Route::patch('questions/{question}/hide', [ProductQuestionController::class, 'hide'])->name('questions.hide');
    Route::patch('questions/{question}/featured', [ProductQuestionController::class, 'featured'])->name('questions.featured');
});

// Storefront: brands index page (before catch-all)
Route::get('/brendovi', [StorefrontBrandController::class, 'index'])->name('storefront.brands.index');

// Storefront: Product Q&A (list for lazy load + submit question)
Route::middleware(['web'])->group(function () {
    Route::get('/product-questions', [ProductQuestionStorefrontController::class, 'index'])->name('storefront.product-questions.index');
    Route::post('/product-questions', [ProductQuestionStorefrontController::class, 'store'])
        ->middleware('throttle:5,10')
        ->name('storefront.product-questions.store');
});

// Storefront: product search page + AJAX suggest for header
Route::get('/pretraga/suggest', [StorefrontSearchController::class, 'suggest'])->name('storefront.search.suggest');
Route::post('/pretraga/record', [StorefrontSearchController::class, 'record'])->name('storefront.search.record')->middleware('auth');
Route::get('/pretraga', [StorefrontSearchController::class, 'index'])->name('storefront.search.index');
Route::get('/search', [StorefrontSearchController::class, 'index'])->name('storefront.search.index.en');

// Storefront: Blog index (before catch-all)
Route::get('/blog', [\Modules\Cms\App\Http\Controllers\BlogController::class, 'index'])->name('storefront.blog.index');

// Storefront: Magento-style URL rewrite - catch-all (MUST be last)
// Resolves /{path} for categories, products, pages, blog, etc.
// Exclude admin, review-invitation, product-reviews, checkout, account, cart so their module routes match first.
Route::get('/{path}', [UrlRewriteDispatcherController::class, 'dispatch'])
    ->where('path', '(?!admin($|/)|review-invitation($|/)|product-reviews($|/)|checkout($|/)|account($|/)|cart($|/)|storefront($|/)).+')
    ->name('storefront.url');
