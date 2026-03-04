<?php
/**
 * Plugin Name: Excel Import (Subcats + Categories)
 * Description: Импорт категорий и subcat-полей из XLSX/CSV. Два режима: создание/обновление категорий (name, slug, parent, h1, SEO) и импорт ACF subcat-полей по slug.
 * Version: 1.2.0
 * Author: Gild
 * License: GPL v2 or later
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/category-importer.php';

class Custom_Plugins_Import_Subcats {

    private $taxonomy = 'product-cat';
    private $import_page_slug = 'excel-import-subcats';

    public function __construct() {
        // Регистрируем подпункт, но не создаём родителя
        add_action( 'admin_menu', [ $this, 'register_submenu' ] );
        add_action( 'admin_post_excel_import_subcats', [ $this, 'handle_upload' ] );
    }

    /** Добавляем подпункт к уже существующему меню custom-plugins */
    public function register_submenu() {
        add_submenu_page(
            'custom-plugins',                      // Родительский slug
            'Импорт subcat-полей',                 // Заголовок страницы
            'Импорт subcat-полей',                 // Название подпункта
            'manage_options',
            $this->import_page_slug,
            [ $this, 'render_import_page' ]
        );
    }

    /** Страница импорта */
    public function render_import_page() { ?>
        <div class="wrap">
            <h1>Импорт subcat-полей</h1>
            <p>Файл: первая колонка <code>url</code>, остальные — имена ACF-полей. Значения — через запятую.</p>

            <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="excel_import_subcats">
                <?php wp_nonce_field( 'excel_import_subcats', 'excel_import_subcats_field' ); ?>
                <input type="file" name="excel_file" accept=".xlsx,.csv" required>
                <?php submit_button( 'Загрузить и импортировать' ); ?>
            </form>

            <hr>
            <h2>Лог импорта</h2>
            <pre style="background:#f9f9f9;padding:10px;max-height:400px;overflow:auto;"><?php
                echo esc_html( get_option( 'excel_import_subcats_log', 'Лог пуст' ) );
            ?></pre>
        </div>
    <?php }

    /** Обработчик загрузки */
    public function handle_upload() {
        ignore_user_abort( true );
        set_time_limit( 0 );
        ini_set( 'memory_limit', '512M' );

        if (
            ! isset( $_POST['excel_import_subcats_field'] ) ||
            ! wp_verify_nonce( $_POST['excel_import_subcats_field'], 'excel_import_subcats' )
        ) {
            wp_die( 'Ошибка безопасности.' );
        }
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Нет прав.' );

        if ( empty( $_FILES['excel_file']['tmp_name'] ) ) {
            wp_redirect( admin_url( 'admin.php?page=' . $this->import_page_slug ) );
            exit;
        }

        $base = ABSPATH . 'wp-content/plugins/php-excel-reader/';
        if ( ! file_exists( $base . 'SpreadsheetReader.php' ) ) {
            wp_die( 'Требуется php-excel-reader.' );
        }

        require_once $base . 'SpreadsheetReader.php';
        require_once $base . 'SpreadsheetReader_CSV.php';
        require_once $base . 'SpreadsheetReader_XLSX.php';

        $file = $_FILES['excel_file']['tmp_name'];
        $ext  = strtolower( pathinfo( $_FILES['excel_file']['name'], PATHINFO_EXTENSION ) );

        $reader = ( $ext === 'xlsx' )
            ? new SpreadsheetReader_XLSX( $file )
            : new SpreadsheetReader_CSV( $file );

        $rows   = iterator_to_array( $reader );
        if ( ! $rows || count( $rows ) === 0 ) wp_die( 'Файл пуст или не читается.' );

        $header = array_map( 'trim', array_map( 'strtolower', array_shift( $rows ) ) );
        $ok = $fail = 0;
        $log = '';

        foreach ( $rows as $row ) {
            if ( count( array_filter( $row ) ) === 0 ) continue;
            if ( count( $row ) < count( $header ) ) {
                $row = array_pad( $row, count( $header ), '' );
            }
            $data = @array_combine( $header, $row );
            if ( ! $data ) { $fail++; $log .= "❌ Неверный формат строки\n"; continue; }

            $slug = sanitize_title( $data['url'] ?? '' );
            if ( ! $slug ) { $fail++; $log .= "❌ Пустой slug\n"; continue; }

            $term = get_term_by( 'slug', $slug, $this->taxonomy );
            if ( ! $term || is_wp_error( $term ) ) {
                $fail++; $log .= "❌ Категория '{$slug}' не найдена\n"; continue;
            }
            $term_key = $this->taxonomy . '_' . $term->term_id;

            foreach ( $data as $field => $value ) {
                if ( $field === 'url' ) continue;
                $value = trim( (string) $value );
                if ( $value === '' ) continue;
                $values = array_map( 'trim', explode( ',', $value ) );
                if ( function_exists( 'update_field' ) ) {
                    update_field( $field, $values, $term_key );
                } else {
                    update_term_meta( $term->term_id, $field, maybe_serialize( $values ) );
                }
            }

            $ok++;
            $log .= "✅ Обновлено: {$slug}\n";
        }

        update_option(
            'excel_import_subcats_log',
            "Импорт завершён\nОбновлено: {$ok}\nОшибок: {$fail}\n\n{$log}"
        );
        wp_redirect( admin_url( 'admin.php?page=' . $this->import_page_slug ) );
        exit;
    }
}

new Custom_Plugins_Import_Subcats();
new Excel_Import_Categories();
