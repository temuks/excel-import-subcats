# Excel Import Subcats — WordPress Plugin

Плагин для импорта ACF subcat-полей (множественные выборы) из файлов XLSX/CSV. Привязывает значения полей к таксономии `product-cat` по slug.

![Импорт subcat-полей](https://i.ibb.co/SX7stsc6/excel-import-subcats.jpg)

## Формат файла

| url | field_name_1 | field_name_2 | ... |
|-----|--------------|--------------|-----|
| category-slug | val1, val2, val3 | a, b | ... |

- **Первая колонка** — `url` (slug категории из `product-cat`)
- **Остальные колонки** — имена ACF-полей
- **Значения** — через запятую для множественного выбора

## Возможности

- Импорт из XLSX и CSV
- Обновление ACF-полей терминов таксономии `product-cat`
- Лог импорта (успешно/ошибки по строкам)

## Требования

- WordPress 5.0+
- PHP 7.4+
- **ACF (Advanced Custom Fields)** — для `update_field`; без ACF используется `update_term_meta`
- **php-excel-reader** — плагин в `wp-content/plugins/php-excel-reader/` (SpreadsheetReader, SpreadsheetReader_CSV, SpreadsheetReader_XLSX)
- Родительское меню «Кастомные плагины» (`custom-plugins`)

## Установка

1. Установите плагин `php-excel-reader`
2. Скопируйте папку `excel-import-subcats` в `wp-content/plugins/`
3. Активируйте плагин
4. Перейдите в **Кастомные плагины → Импорт subcat-полей**

## Структура

```
excel-import-subcats/
├── excel-import-subcats.php   # Основной файл плагина
├── README.md
└── .gitignore
```

## Option (в БД)

- `excel_import_subcats_log` — последний лог импорта
