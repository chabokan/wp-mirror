<?php
/**
 * Plugin Name: Chabok Mirror
 * Plugin URI: https://github.com/chabok/chabok-mirror
 * Description: افزونه‌ای برای استفاده از میرور محلی برای دانلود افزونه‌ها و قالب‌های وردپرس
 * Version: 1.0.0
 * Author: چابکان
 * Author URI: https://chabokan.net
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: chabok-mirror
 * Domain Path: /languages
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

/**
 * کلاس اصلی افزونه Chabok Mirror
 */
class Chabok_Mirror {
    
    /**
     * نسخه افزونه
     */
    const VERSION = '1.0.0';
    
    /**
     * متغیر instance برای Singleton
     */
    private static $instance = null;
    
    /**
     * آدرس میرور سرور
     */
    private $mirror_url;
    
    /**
     * فعال بودن میرور برای افزونه‌ها
     */
    private $plugins_enabled;
    
    /**
     * فعال بودن میرور برای قالب‌ها
     */
    private $themes_enabled;
    
    /**
     * مسدود کردن تمام درخواست‌های WordPress.org
     */
    private $block_wordpress_org;
    
    /**
     * دریافت instance (Singleton Pattern)
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        // بارگذاری تنظیمات
        $this->mirror_url = get_option('chabok_mirror_url', '');
        $this->plugins_enabled = get_option('chabok_mirror_plugins_enabled', false);
        $this->themes_enabled = get_option('chabok_mirror_themes_enabled', false);
        $this->block_wordpress_org = get_option('chabok_mirror_block_wordpress_org', false);
        
        // ثبت hookها
        $this->register_hooks();
    }
    
    /**
     * ثبت hookها
     */
    private function register_hooks() {
        // فقط در پنل مدیریت
        if (!is_admin()) {
            return;
        }
        
        // منوی تنظیمات
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        
        // ویجت داشبورد
        add_action('wp_dashboard_setup', array($this, 'add_dashboard_widget'));
        
        // فعال‌سازی میرور برای افزونه‌ها و قالب‌ها
        if (($this->plugins_enabled || $this->themes_enabled) && !empty($this->mirror_url)) {
            add_filter('plugins_api', array($this, 'filter_plugins_api'), 10, 3);
            add_filter('themes_api', array($this, 'filter_themes_api'), 10, 3);
            add_filter('upgrader_pre_download', array($this, 'filter_download'), 10, 4);
            
            // مسدود کردن تمام درخواست‌های به WordPress.org اگر فعال باشد
            if ($this->block_wordpress_org) {
                add_filter('pre_http_request', array($this, 'block_wordpress_org_requests'), 10, 3);
            }
        }
        
        // نمایش پیام در Dashboard
        add_action('admin_notices', array($this, 'admin_notices'));
    }
    
    /**
     * افزودن منو به تنظیمات
     */
    public function add_admin_menu() {
        add_options_page(
            __('تنظیمات Chabok Mirror', 'chabok-mirror'),
            __('Chabok Mirror', 'chabok-mirror'),
            'manage_options',
            'chabok-mirror',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * اضافه کردن ویجت داشبورد
     */
    public function add_dashboard_widget() {
        wp_add_dashboard_widget(
            'chabokan_wordpress_hosting',
            '☁️ هاست ابری وردپرس چابکان',
            array($this, 'render_dashboard_widget'),
            null,
            null,
            'normal',
            'high'
        );
        
        // جابجایی ویجت به بالاترین موقعیت
        global $wp_meta_boxes;
        if (isset($wp_meta_boxes['dashboard']['normal']['high']['chabokan_wordpress_hosting'])) {
            $dashboard = $wp_meta_boxes['dashboard']['normal']['high'];
            $chabokan_widget = array('chabokan_wordpress_hosting' => $dashboard['chabokan_wordpress_hosting']);
            unset($dashboard['chabokan_wordpress_hosting']);
            $wp_meta_boxes['dashboard']['normal']['high'] = $chabokan_widget + $dashboard;
        }
    }
    
    /**
     * نمایش محتوای ویجت داشبورد
     */
    public function render_dashboard_widget() {
        ?>
        <style>
            .chabokan-feature-item {
                display: flex;
                align-items: center;
                margin: 8px 0;
                font-size: 14px;
            }
            .chabokan-feature-item .dashicons {
                color: #00a32a;
                margin-left: 8px;
                font-size: 18px;
                width: 18px;
                height: 18px;
            }
            .chabokan-cta-button {
                background: #f16334 !important;
                border-color: #f16334 !important;
                color: white !important;
                text-shadow: none !important;
                box-shadow: none !important;
            }
            .chabokan-cta-button:hover,
            .chabokan-cta-button:focus {
                background: #d94f28 !important;
                border-color: #d94f28 !important;
                color: white !important;
            }
        </style>
        <div class="chabokan-hosting-widget">
            <p style="margin: 0 0 12px 0; line-height: 1.6;">
                هاست ابری وردپرس چابکان با زیرساخت ابری قدرتمند، پشتیبانی از HTTP/3، 
                کش پیشرفته و پشتیبانی ۲۴/۷ تجربه‌ای بی‌نظیر برای شما فراهم می‌کند.
            </p>
            
            <div style="margin: 12px 0;">
                <div class="chabokan-feature-item">
                    <span class="dashicons dashicons-performance"></span>
                    <span>سرعت بارگذاری فوق‌العاده</span>
                </div>
                <div class="chabokan-feature-item">
                    <span class="dashicons dashicons-sos"></span>
                    <span>پشتیبانی ۲۴ساعته فارسی</span>
                </div>
                <div class="chabokan-feature-item">
                    <span class="dashicons dashicons-backup"></span>
                    <span>بکآپ خودکار روزانه</span>
                </div>
                <div class="chabokan-feature-item">
                    <span class="dashicons dashicons-lock"></span>
                    <span>گواهی SSL رایگان</span>
                </div>
            </div>
            
            <div style="background: #f0f0f1; padding: 12px; border-radius: 4px; margin: 12px 0; text-align: center;">
                <div style="font-size: 13px; color: #646970; margin-bottom: 6px;">
                    🎁 کد تخفیف ویژه کاربران Chabok Mirror
                </div>
                <div style="font-size: 20px; font-weight: 600; color: #2271b1; letter-spacing: 1px;">
                    WP-MIRROR
                </div>
                <div style="font-size: 12px; color: #646970; margin-top: 4px;">
                    ۲۰٪ تخفیف برای اولین خرید
                </div>
            </div>
            
            <p style="text-align: center; margin: 12px 0 0 0;">
                <a href="https://chabokan.net/products/cloud-hosting/wordpress/?utm_source=wp-plugin&utm_medium=dashboard&utm_campaign=mirror&coupon=WP-MIRROR" 
                   class="button chabokan-cta-button" 
                   target="_blank" 
                   rel="noopener noreferrer">
                    مشاهده پلان‌ها و سفارش
                </a>
            </p>
        </div>
        <?php
    }
    
    /**
     * ثبت تنظیمات
     */
    public function register_settings() {
        register_setting('chabok_mirror_settings', 'chabok_mirror_url');
        register_setting('chabok_mirror_settings', 'chabok_mirror_plugins_enabled');
        register_setting('chabok_mirror_settings', 'chabok_mirror_themes_enabled');
        register_setting('chabok_mirror_settings', 'chabok_mirror_block_wordpress_org');
        
        add_settings_section(
            'chabok_mirror_main_section',
            __('تنظیمات اصلی', 'chabok-mirror'),
            array($this, 'render_section_info'),
            'chabok-mirror'
        );
        
        add_settings_field(
            'chabok_mirror_url',
            __('آدرس میرور سرور', 'chabok-mirror'),
            array($this, 'render_mirror_url_field'),
            'chabok-mirror',
            'chabok_mirror_main_section'
        );
        
        add_settings_field(
            'chabok_mirror_plugins_enabled',
            __('فعال‌سازی برای افزونه‌ها', 'chabok-mirror'),
            array($this, 'render_plugins_enabled_field'),
            'chabok-mirror',
            'chabok_mirror_main_section'
        );
        
        add_settings_field(
            'chabok_mirror_themes_enabled',
            __('فعال‌سازی برای قالب‌ها', 'chabok-mirror'),
            array($this, 'render_themes_enabled_field'),
            'chabok-mirror',
            'chabok_mirror_main_section'
        );
        
        add_settings_field(
            'chabok_mirror_block_wordpress_org',
            __('مسدود کردن WordPress.org', 'chabok-mirror'),
            array($this, 'render_block_wordpress_org_field'),
            'chabok-mirror',
            'chabok_mirror_main_section'
        );
    }
    
    /**
     * نمایش صفحه تنظیمات
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('chabok_mirror_settings');
                do_settings_sections('chabok-mirror');
                submit_button(__('ذخیره تنظیمات', 'chabok-mirror'));
                ?>
            </form>
            
            <div class="card">
                <h2><?php _e('راهنمای استفاده', 'chabok-mirror'); ?></h2>
                <ol>
                    <li><?php _e('آدرس میرور سرور خود را در فیلد بالا وارد کنید (مثال: http://mirror.example.com)', 'chabok-mirror'); ?></li>
                    <li><?php _e('گزینه‌های مورد نظر برای افزونه‌ها و قالب‌ها را فعال کنید', 'chabok-mirror'); ?></li>
                    <li><?php _e('تنظیمات را ذخیره کنید', 'chabok-mirror'); ?></li>
                    <li><?php _e('از این پس تمام دانلودهای افزونه‌ها و قالب‌ها از میرور محلی شما انجام می‌شود', 'chabok-mirror'); ?></li>
                </ol>
                
                <h3><?php _e('بررسی اتصال', 'chabok-mirror'); ?></h3>
                <p>
                    <button type="button" class="button" id="chabok-mirror-test">
                        <?php _e('تست اتصال به میرور', 'chabok-mirror'); ?>
                    </button>
                    <span id="chabok-mirror-test-result"></span>
                </p>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#chabok-mirror-test').on('click', function() {
                var button = $(this);
                var result = $('#chabok-mirror-test-result');
                var mirrorUrl = $('input[name="chabok_mirror_url"]').val();
                
                if (!mirrorUrl) {
                    result.html('<span style="color: red;">لطفا آدرس میرور را وارد کنید</span>');
                    return;
                }
                
                button.prop('disabled', true);
                result.html('<span style="color: blue;">در حال بررسی...</span>');
                
                $.ajax({
                    url: mirrorUrl + '/health/',
                    method: 'GET',
                    timeout: 5000,
                    success: function(response) {
                        result.html('<span style="color: green;">✓ اتصال موفقیت‌آمیز بود</span>');
                    },
                    error: function() {
                        result.html('<span style="color: red;">✗ خطا در اتصال به میرور</span>');
                    },
                    complete: function() {
                        button.prop('disabled', false);
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * نمایش توضیحات بخش
     */
    public function render_section_info() {
        echo '<p>' . __('با استفاده از این افزونه می‌توانید از یک میرور محلی برای دانلود افزونه‌ها و قالب‌های وردپرس استفاده کنید.', 'chabok-mirror') . '</p>';
    }
    
    /**
     * نمایش فیلد آدرس میرور
     */
    public function render_mirror_url_field() {
        $value = get_option('chabok_mirror_url', '');
        ?>
        <input type="url" 
               name="chabok_mirror_url" 
               value="<?php echo esc_attr($value); ?>" 
               class="regular-text"
               placeholder="http://mirror.example.com"
               dir="ltr">
        <p class="description">
            <?php _e('آدرس کامل میرور سرور را وارد کنید (بدون / در انتها)', 'chabok-mirror'); ?>
        </p>
        <?php
    }
    
    /**
     * نمایش فیلد فعال‌سازی افزونه‌ها
     */
    public function render_plugins_enabled_field() {
        $value = get_option('chabok_mirror_plugins_enabled', false);
        ?>
        <label>
            <input type="checkbox" 
                   name="chabok_mirror_plugins_enabled" 
                   value="1" 
                   <?php checked($value, 1); ?>>
            <?php _e('استفاده از میرور برای دانلود افزونه‌ها', 'chabok-mirror'); ?>
        </label>
        <?php
    }
    
    /**
     * نمایش فیلد فعال‌سازی قالب‌ها
     */
    public function render_themes_enabled_field() {
        $value = get_option('chabok_mirror_themes_enabled', false);
        ?>
        <label>
            <input type="checkbox" 
                   name="chabok_mirror_themes_enabled" 
                   value="1" 
                   <?php checked($value, 1); ?>>
            <?php _e('استفاده از میرور برای دانلود قالب‌ها', 'chabok-mirror'); ?>
        </label>
        <?php
    }
    
    /**
     * نمایش فیلد مسدود کردن WordPress.org
     */
    public function render_block_wordpress_org_field() {
        $value = get_option('chabok_mirror_block_wordpress_org', false);
        ?>
        <label>
            <input type="checkbox" 
                   name="chabok_mirror_block_wordpress_org" 
                   value="1" 
                   <?php checked($value, 1); ?>>
            <?php _e('مسدود کردن تمام درخواست‌ها به WordPress.org', 'chabok-mirror'); ?>
        </label>
        <p class="description">
            <?php _e('با فعال کردن این گزینه، هیچ درخواستی به WordPress.org ارسال نمی‌شود و فقط از میرور استفاده می‌شود. این برای زمانی مفید است که WordPress.org در دسترس نیست.', 'chabok-mirror'); ?>
        </p>
        <?php
    }
    
    /**
     * فیلتر کردن API افزونه‌ها
     */
    public function filter_plugins_api($result, $action, $args) {
        // فقط اگر میرور افزونه‌ها فعال باشد
        if (!$this->plugins_enabled) {
            return $result;
        }
        
        if ($action !== 'plugin_information') {
            return $result;
        }
        
        if (!isset($args->slug)) {
            return $result;
        }
        
        // دریافت اطلاعات افزونه از میرور
        $mirror_url = trailingslashit($this->mirror_url) . 'wordpress/plugin/' . $args->slug . '/info/';
        $response = wp_remote_get($mirror_url, array('timeout' => 15));
        
        // اگر میرور جواب داد، از آن استفاده کن
        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true); // Decode as array
            
            if ($data && is_array($data)) {
                // تغییر download_link به میرور
                if (isset($data['download_link'])) {
                    $data['download_link'] = trailingslashit($this->mirror_url) . 'wordpress/plugin/' . $args->slug . '/download/';
                }
                
                // تبدیل آرایه به object
                return (object) $data;
            }
        }
        
        // اگر میرور جواب نداد و block فعال نیست، به WordPress.org بفرست
        if (!$this->block_wordpress_org) {
            return $result;
        }
        
        // اگر block فعال است، خطا برگردان
        return new WP_Error(
            'mirror_unavailable',
            __('میرور در دسترس نیست و درخواست به WordPress.org مسدود شده است.', 'chabok-mirror')
        );
    }
    
    /**
     * فیلتر کردن API قالب‌ها
     */
    public function filter_themes_api($result, $action, $args) {
        // فقط اگر میرور قالب‌ها فعال باشد
        if (!$this->themes_enabled) {
            return $result;
        }
        
        if ($action !== 'theme_information') {
            return $result;
        }
        
        if (!isset($args->slug)) {
            return $result;
        }
        
        // دریافت اطلاعات قالب از میرور
        $mirror_url = trailingslashit($this->mirror_url) . 'wordpress/theme/' . $args->slug . '/info/';
        $response = wp_remote_get($mirror_url, array('timeout' => 15));
        
        // اگر میرور جواب داد، از آن استفاده کن
        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true); // Decode as array
            
            if ($data && is_array($data)) {
                // تغییر download_link به میرور
                if (isset($data['download_link'])) {
                    $data['download_link'] = trailingslashit($this->mirror_url) . 'wordpress/theme/' . $args->slug . '/download/';
                }
                
                // تبدیل آرایه به object
                return (object) $data;
            }
        }
        
        // اگر میرور جواب نداد و block فعال نیست، به WordPress.org بفرست
        if (!$this->block_wordpress_org) {
            return $result;
        }
        
        // اگر block فعال است، خطا برگردان
        return new WP_Error(
            'mirror_unavailable',
            __('میرور در دسترس نیست و درخواست به WordPress.org مسدود شده است.', 'chabok-mirror')
        );
    }
    
    /**
     * مسدود کردن درخواست‌های WordPress.org
     */
    public function block_wordpress_org_requests($preempt, $args, $url) {
        // بررسی اینکه آیا URL مربوط به WordPress.org است
        if (strpos($url, 'api.wordpress.org') !== false ||
            strpos($url, 'downloads.wordpress.org') !== false ||
            strpos($url, 'wordpress.org/plugins') !== false ||
            strpos($url, 'wordpress.org/themes') !== false) {
            
            // برگرداندن یک خطای WP_Error برای جلوگیری از درخواست
            return new WP_Error('blocked', __('درخواست به WordPress.org مسدود شده است. از میرور محلی استفاده کنید.', 'chabok-mirror'));
        }
        
        return $preempt;
    }
    
    /**
     * فیلتر کردن دانلود افزونه‌ها و قالب‌ها
     */
    public function filter_download($reply, $package, $upgrader, $hook_extra = array()) {
        // اگر قبلاً پاسخی وجود داشته باشد، آن را برگردان
        if (false !== $reply) {
            return $reply;
        }
        
        // بررسی اینکه آیا URL مربوط به WordPress.org است
        if (empty($package) || !is_string($package)) {
            return $reply;
        }
        
        $is_plugin = (strpos($package, 'downloads.wordpress.org/plugin') !== false);
        $is_theme = (strpos($package, 'downloads.wordpress.org/theme') !== false);
        
        // اگر نه افزونه است و نه قالب، پاس بده
        if (!$is_plugin && !$is_theme) {
            return $reply;
        }
        
        // بررسی فعال بودن میرور برای این نوع
        if ($is_plugin && !$this->plugins_enabled) {
            return $reply;
        }
        
        if ($is_theme && !$this->themes_enabled) {
            return $reply;
        }
        
        // استخراج slug
        if ($is_plugin) {
            preg_match('/plugin\/([^\/\.]+)/', $package, $matches);
            if (!isset($matches[1])) {
                return $reply;
            }
            $slug = $matches[1];
            $mirror_url = trailingslashit($this->mirror_url) . 'wordpress/plugin/' . $slug . '/download/';
        } else {
            preg_match('/theme\/([^\/\.]+)/', $package, $matches);
            if (!isset($matches[1])) {
                return $reply;
            }
            $slug = $matches[1];
            $mirror_url = trailingslashit($this->mirror_url) . 'wordpress/theme/' . $slug . '/download/';
        }
        
        // دانلود از میرور
        $temp_file = download_url($mirror_url, 300);
        
        if (is_wp_error($temp_file)) {
            // در صورت خطا، به URL اصلی برگرد
            return $reply;
        }
        
        return $temp_file;
    }
    
    /**
     * نمایش پیام در Dashboard
     */
    public function admin_notices() {
        if (empty($this->mirror_url)) {
            ?>
            <div class="notice notice-warning">
                <p>
                    <?php 
                    printf(
                        __('افزونه Chabok Mirror فعال است اما هنوز پیکربندی نشده است. لطفا به <a href="%s">صفحه تنظیمات</a> بروید.', 'chabok-mirror'),
                        admin_url('options-general.php?page=chabok-mirror')
                    );
                    ?>
                </p>
            </div>
            <?php
        } elseif ($this->plugins_enabled || $this->themes_enabled) {
            // نمایش پیام موفقیت فقط در صفحه تنظیمات
            $screen = get_current_screen();
            if ($screen && $screen->id === 'settings_page_chabok-mirror') {
                ?>
                <div class="notice notice-success">
                    <p>
                        <?php 
                        _e('✓ میرور Chabok فعال است و در حال استفاده می‌باشد.', 'chabok-mirror');
                        ?>
                    </p>
                </div>
                <?php
            }
        }
    }
}

/**
 * راه‌اندازی افزونه
 */
function chabok_mirror_init() {
    return Chabok_Mirror::get_instance();
}

/**
 * فعال‌سازی افزونه
 */
function chabok_mirror_activate() {
    // تنظیمات پیش‌فرض
    add_option('chabok_mirror_url', '');
    add_option('chabok_mirror_plugins_enabled', false);
    add_option('chabok_mirror_themes_enabled', false);
    add_option('chabok_mirror_block_wordpress_org', false);
}

/**
 * غیرفعال‌سازی افزونه
 */
function chabok_mirror_deactivate() {
    // هیچ کاری انجام نمی‌دهیم - تنظیمات را حفظ می‌کنیم
}

/**
 * حذف افزونه
 */
function chabok_mirror_uninstall() {
    // حذف تنظیمات
    delete_option('chabok_mirror_url');
    delete_option('chabok_mirror_plugins_enabled');
    delete_option('chabok_mirror_themes_enabled');
    delete_option('chabok_mirror_block_wordpress_org');
}

// شروع افزونه
add_action('plugins_loaded', 'chabok_mirror_init');

// ثبت hookهای فعال‌سازی و غیرفعال‌سازی
register_activation_hook(__FILE__, 'chabok_mirror_activate');
register_deactivation_hook(__FILE__, 'chabok_mirror_deactivate');
register_uninstall_hook(__FILE__, 'chabok_mirror_uninstall');
