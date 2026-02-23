# Product Variants – Rollback

Ako refaktor na `product_variants` tabelu prouzrokuje probleme, možeš vratiti stanje:

## 1. Vrati migracije

```bash
php artisan migrate:rollback --step=4
```

To poništi:
- `2026_03_01_100003_migrate_product_variants_data`
- `2026_03_01_100002_add_product_variant_id_to_order_items_table`
- `2026_03_01_100001_create_product_variant_attribute_table`
- `2026_03_01_100000_create_product_variants_table`

## 2. Vrati granu

```bash
git checkout refactor/product-catalog
```

Granu `feature/product-variants-table` možeš obrisati ako više ne treba:

```bash
git branch -D feature/product-variants-table
```

## Napomena

Stari zapisi varijanti ostaju u tabeli `products` (nikad nisu obrisani), pa nakon rollback-a radimo isključivo sa njima.
