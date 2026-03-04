<?php
/**
 * Импорт категорий из Excel (XLSX/CSV).
 * Подключается из excel-import-subcats.php.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Excel_Import_Categories
{
    private $taxonomy = 'product-cat'; // поменяй на 'product_cat', если WooCommerce

    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_post_excel_import', [$this, 'handle_file_upload']);
    }

    public function add_menu()
    {
        add_submenu_page(
            'custom-plugins',                 // родительское меню "Кастомные плагины"
            'Импорт категорий',               // заголовок страницы <title>
            'Импорт категорий',               // текст в подменю
            'manage_options',                 // права доступа
            'excel-import-categories',        // slug страницы
            [$this, 'render_page']            // callback для контента страницы
        );
    }

    public function render_page()
    {
?>
        <div class="wrap">
            <h1>Импорт категорий из Excel</h1>
            <form method="post" enctype="multipart/form-data" action="<?php echo admin_url('admin-post.php'); ?>">
                <input type="hidden" name="action" value="excel_import">
                <?php wp_nonce_field('excel_import_nonce', 'excel_import_nonce_field'); ?>
                <input type="file" name="excel_file" accept=".xlsx,.csv" required>
                <?php submit_button('Загрузить и импортировать'); ?>
            </form>

            <hr>
            <h2>Лог импорта</h2>
            <pre style="background:#f9f9f9; padding:10px; max-height:400px; overflow:auto;">
<?php echo esc_html(get_option('excel_import_log', 'Лог пуст')); ?>
            </pre>
        </div>
<?php
    }

    public function handle_file_upload()
    {
        ignore_user_abort(true);
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        if (
            !isset($_POST['excel_import_nonce_field']) ||
            !wp_verify_nonce($_POST['excel_import_nonce_field'], 'excel_import_nonce')
        ) {
            wp_die('Ошибка безопасности');
        }

        if (!current_user_can('manage_options')) {
            wp_die('Нет прав');
        }

        if (empty($_FILES['excel_file']['tmp_name'])) {
            wp_redirect(admin_url('admin.php?page=excel-import-categories'));
            exit;
        }

        // Подключаем ридер
        require_once ABSPATH . 'wp-content/plugins/php-excel-reader/SpreadsheetReader.php';
        require_once ABSPATH . 'wp-content/plugins/php-excel-reader/SpreadsheetReader_CSV.php';
        require_once ABSPATH . 'wp-content/plugins/php-excel-reader/SpreadsheetReader_XLSX.php';

        $file = $_FILES['excel_file']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['excel_file']['name'], PATHINFO_EXTENSION));

        if ($ext === 'xlsx') {
            $reader = new SpreadsheetReader_XLSX($file);
        } elseif ($ext === 'csv') {
            $reader = new SpreadsheetReader_CSV($file);
        } else {
            wp_die('Неподдерживаемый формат файла (нужен XLSX или CSV)');
        }

        $rows = iterator_to_array($reader);
        if (empty($rows)) {
            wp_die('Файл пуст или не читается');
        }

        $header = array_map('strtolower', array_shift($rows)); // шапка
        $log = "";
        $count_new = 0;
        $count_updated = 0;
        $count_errors = 0;

        foreach ($rows as $row) {
            $data = array_combine($header, $row);

            $name  = trim($data['name'] ?? '');
            $slug  = sanitize_title($data['slug'] ?? '');
            $parent = trim($data['parent'] ?? '');
            $h1    = trim($data['h1'] ?? '');
            $seo_name = trim($data['seo_name'] ?? '');
            $title = trim($data['title'] ?? '');
            $desc  = trim($data['description'] ?? '');

            if (!$name || !$slug) {
                $log .= "❌ Пропущена строка: нет name или slug\n";
                $count_errors++;
                continue;
            }

            // Проверяем родителя
            $parent_id = 0;
            if ($parent) {
                if (is_numeric($parent)) {
                    $term = get_term((int)$parent, $this->taxonomy);
                    if ($term && !is_wp_error($term)) {
                        $parent_id = (int)$parent;
                    }
                } else {
                    $term = get_term_by('slug', sanitize_title($parent), $this->taxonomy);
                    if ($term) {
                        $parent_id = $term->term_id;
                    }
                }
            }

            // Проверяем существование
            $existing = get_term_by('slug', $slug, $this->taxonomy);

            if ($existing) {
                // обновляем
                wp_update_term($existing->term_id, $this->taxonomy, [
                    'name'   => $name,
                    'slug'   => $slug,
                    'parent' => $parent_id
                ]);
                $term_id = $existing->term_id;
                $log .= "✏️ Обновлена категория: {$name} ({$slug})\n";
                $count_updated++;
            } else {
                // создаем
                $result = wp_insert_term($name, $this->taxonomy, [
                    'slug'   => $slug,
                    'parent' => $parent_id
                ]);
                if (is_wp_error($result)) {
                    $log .= "❌ Ошибка создания категории {$name}: " . $result->get_error_message() . "\n";
                    $count_errors++;
                    continue;
                }
                $term_id = $result['term_id'];
                $log .= "✅ Создана категория: {$name} ({$slug})\n";
                $count_new++;
            }

            // ACF поля
            if ($h1) update_field('h1', $h1, $this->taxonomy . '_' . $term_id);
            if ($seo_name) update_field('seo_name', $seo_name, $this->taxonomy . '_' . $term_id);

            // Yoast SEO обновление и разлочка
            if ($title) update_term_meta($term_id, '_yoast_wpseo_title', $title);
            if ($desc)  update_term_meta($term_id, '_yoast_wpseo_metadesc', $desc);
        }

        $summary = "Импорт завершен\nНовых: {$count_new}\nОбновлено: {$count_updated}\nОшибок: {$count_errors}\n\n" . $log;
        update_option('excel_import_log', $summary);

        wp_redirect(admin_url('admin.php?page=excel-import-categories'));
        exit;
    }
}
