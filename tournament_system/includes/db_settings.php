<?php
/**
 * Database Settings Loader
 * PostgreSQL Version (Supabase)
 */

class DBSettings {
    private static $settings = [];
    private static $loaded = false;
    
    public static function load() {
        global $conn;
        
        if (self::$loaded) return;
        
        $result = $conn->query("SELECT setting_key, setting_value FROM settings");
        if ($result) {
            while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                self::$settings[$row['setting_key']] = $row['setting_value'];
            }
        }
        self::$loaded = true;
    }
    
    public static function get($key, $default = '') {
        if (!self::$loaded) self::load();
        return self::$settings[$key] ?? $default;
    }
    
    public static function getAll() {
        if (!self::$loaded) self::load();
        return self::$settings;
    }
}

// Helper functions
function get_setting($key, $default = '') {
    return DBSettings::get($key, $default);
}

function get_site_name() {
    return get_setting('site_name', 'PAK BATTLES ARENA');
}

function get_support_whatsapp() {
    return get_setting('support_whatsapp', '03260042516');
}

function get_jazzcash_info() {
    return [
        'number' => get_setting('jazzcash_number', '03260042516'),
        'name' => get_setting('jazzcash_name', 'MUHAMMAD HASNAIN ARSHAD')
    ];
}

function get_easypaisa_info() {
    return [
        'number' => get_setting('easypaisa_number', '03105362449'),
        'name' => get_setting('easypaisa_name', 'MUAWIA HASNAIN')
    ];
}

function get_min_deposit() {
    return (int) get_setting('min_deposit', 50);
}

function get_min_withdraw() {
    return (int) get_setting('min_withdraw', 100);
}

function get_referral_bonus() {
    return (int) get_setting('referral_bonus', 5);
}

function get_admin_commission() {
    return (float) get_setting('admin_commission', 10);
}

function set_admin_commission($percentage) {
    global $conn;
    $percentage = (float) $percentage;
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('admin_commission', :percentage) ON CONFLICT (setting_key) DO UPDATE SET setting_value = :percentage");
    return $stmt->execute([':percentage' => $percentage]);
}
?>

