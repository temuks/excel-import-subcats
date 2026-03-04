# Excel Import — WordPress Plugin

Один плагин с двумя режимами импорта из XLSX/CSV для таксономии `product-cat`:
1. **Импорт subcat-полей** — обновление ACF-полей существующих категорий
2. **Импорт категорий** — создание/обновление категорий с полями h1, seo_name и Yoast SEO

![Импорт subcat-полей](https://i.ibb.co/SX7stsc6/excel-import-subcats.jpg)  
![Импорт категорий](https://i.ibb.co/Qjrvw9xd/excel-import-cats2.jpg)

## 1. Импорт subcat-полей

**Меню:** Кастомные плагины → Импорт subcat-полей

| url | field_name_1 | field_name_2 | ... |
|-----|--------------|--------------|-----|
| category-slug | val1, val2, val3 | a, b | ... |

- **Первая колонка** — `url` (slug категории)
- **Остальные колонки** — имена ACF-полей
- **Значения** — через запятую для множественного выбора

## 2. Импорт категорий

**Меню:** Кастомные плагины → Импорт категорий

| name | slug | parent | h1 | seo_name | title | description |
|------|------|--------|-----|----------|-------|-------------|
| Название | url-slug | 0 или slug родителя | H1 | SEO name | Yoast title | Yoast meta description |

- **name** — название категории
- **slug** — URL-slug (обязательно)
- **parent** — ID или slug родителя (пусто = корневая)
- **h1**, **seo_name** — ACF-поля
- **title**, **description** — Yoast SEO (meta title и meta description)

## Требования

- WordPress 5.0+, PHP 7.4+
- **php-excel-reader** — `wp-content/plugins/php-excel-reader/`
- **ACF** — для subcat и полей категорий; без ACF — `update_term_meta`
- Опционально: **Yoast SEO** — для title/description
- Родительское меню «Кастомные плагины» (`custom-plugins`)

## Установка

1. Установите `php-excel-reader`
2. Скопируйте папку `excel-import-subcats` в `wp-content/plugins/`
3. Активируйте плагин
4. Используйте **Импорт subcat-полей** или **Импорт категорий** в меню

## Структура

```
excel-import-subcats/
├── excel-import-subcats.php   # Главный файл (загрузчик)
├── category-importer.php     # Импорт категорий
├── README.md
└── .gitignore
```

## Options (в БД)

- `excel_import_subcats_log` — лог импорта subcat
- `excel_import_log` — лог импорта категорий
