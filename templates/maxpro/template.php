<?php
declare(strict_types=1);

/**
 * MaxPro resource-shop runtime for LiteBBS.
 *
 * All commerce logic lives in this single package-root file. It registers
 * public routes, admin pages, member-center tabs and topic pricing hooks with
 * the core theme extension API, and exposes view helpers used by layout/views.
 */

return static function (ThemeExtensionApi $themeExtension): void {
    $themeExtension->adminGroup('商城管理', 'shop', '/admin/shop');
    $themeExtension->adminPage('/admin/shop', '商城总览', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'shop');
    $themeExtension->adminPage('/admin/shop/payments', '支付设置', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'settings');
    $themeExtension->adminPage('/admin/shop/orders', '充值记录', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'orders');
    $themeExtension->adminPage('/admin/shop/purchases', '资源订单', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'orders');
    $themeExtension->adminPage('/admin/shop/callbacks', '回调日志', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'audit');
    $themeExtension->adminPage('/admin/shop/coupons', '卡密管理', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'coupon');
    $themeExtension->adminPage('/admin/shop/balance', '余额明细', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'users');
    $themeExtension->adminPage('/admin/shop/ref', '提现审核', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'audit');
    $themeExtension->adminPage('/admin/shop/aff', '佣金明细', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'users');
    $themeExtension->adminPage('/admin/shop/charge', '手动充值', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'users');
    $themeExtension->adminPage('/admin/shop/vip', 'VIP会员', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'vip');
    $themeExtension->adminPage('/admin/shop/downloads', '下载记录', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'download');
    $themeExtension->adminPage('/admin/shop/topics', '资源定价', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'content');
    $themeExtension->adminPage('/admin/shop/settings', '商城设置', 'cmx_admin_dispatch', ['商城管理'=>'/admin/shop'], 'settings');

    $themeExtension->route(['GET','POST'], '~^/admin/shop(?:/(?P<page>[a-z0-9][a-z0-9-]{0,40}))?$~D', 'cmx_admin_dispatch');
    $themeExtension->route('GET', '~^/admin/shop/coupons/export$~D', 'cmx_admin_coupons_export');

    $themeExtension->route('GET', '~^/r/(?P<uid>[1-9][0-9]*)$~D', 'cmx_ref_redirect');
    $themeExtension->route('POST', '~^/shop/ref/withdraw$~D', 'cmx_action_ref_withdraw');

    $themeExtension->route('GET', '~^/shop$~D', 'cmx_shop_redirect');
    $themeExtension->route('GET', '~^/vip$~D', 'cmx_page_vip');
    $themeExtension->route('POST', '~^/shop/charge$~D', 'cmx_action_charge');
    $themeExtension->route('POST', '~^/shop/vip/buy$~D', 'cmx_action_buy_vip');
    $themeExtension->route('POST', '~^/shop/topic/(?P<topicId>[1-9][0-9]*)/buy$~D', 'cmx_action_buy_topic');
    $themeExtension->route('GET', '~^/shop/pay/(?P<orderNo>[A-Za-z0-9-]{8,40})$~D', 'cmx_page_cashier');
    $themeExtension->route(['GET','POST'], '~^/shop/order/(?P<orderNo>[A-Za-z0-9-]{8,40})$~D', 'cmx_page_order');
    $themeExtension->route('POST', '~^/shop/order/(?P<orderNo>[A-Za-z0-9-]{8,40})/pay$~D', 'cmx_action_pay');
    $themeExtension->route('POST', '~^/shop/order/(?P<orderNo>[A-Za-z0-9-]{8,40})/cancel$~D', 'cmx_action_cancel');
    $themeExtension->route('POST', '~^/shop/coupons/redeem$~D', 'cmx_action_redeem_coupon');
    $themeExtension->route(['GET','POST'], '~^/shop/notify/epay$~D', 'cmx_notify_epay');
    $themeExtension->route('GET', '~^/shop/return/epay$~D', 'cmx_return_epay');
    $themeExtension->route('POST', '~^/shop/notify/alipay$~D', 'cmx_notify_alipay');
    $themeExtension->route('GET', '~^/shop/return/alipay$~D', 'cmx_return_alipay');
    $themeExtension->route('GET', '~^/download/(?P<token>[A-Za-z0-9_.-]{32,900})$~D', 'cmx_download_dispatch');

    $themeExtension->memberTab('orders', '我的订单', 'cmx_member_orders', 10);
    $themeExtension->memberTab('charge', '余额充值', 'cmx_member_charge', 11);
    $themeExtension->memberTab('vip', 'VIP会员', 'cmx_member_vip', 12);
    $themeExtension->memberTab('my-posts', '我的发布', 'cmx_member_posts', 16);
    $themeExtension->memberTab('ref', '推广佣金', 'cmx_member_ref', 18);

    $themeExtension->topicFields('cmx_topic_fields');
    $themeExtension->topicSave('cmx_topic_save');
    $themeExtension->contentPreview('cmx_shortcode_preview');
    $themeExtension->activate('cmx_activate');
};

final class CMX_InsufficientFunds extends RuntimeException {}

final class CMX_Db
{
    public const SCHEMA_VERSION = 3;

    public static function ensure(): void
    {
        static $ready = false;
        if ($ready) return;
        if ((int)setting('cmx_schema_version', '0') >= self::SCHEMA_VERSION) {
            $ready = true;
            return;
        }
        self::migrate();
        $ready = true;
    }

    private static function schema(): array
    {
        $sqlite = database_driver() === 'sqlite';
        $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $suffix = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        $tables = [
            "CREATE TABLE IF NOT EXISTS cmx_config (k VARCHAR(64) NOT NULL PRIMARY KEY, v TEXT NOT NULL, updated_at DATETIME NOT NULL)".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_wallets (user_id BIGINT NOT NULL PRIMARY KEY, balance_cents BIGINT NOT NULL DEFAULT 0, updated_at DATETIME NOT NULL)".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_wallet_logs (id ".$id.", user_id BIGINT NOT NULL, delta_cents BIGINT NOT NULL, balance_after BIGINT NOT NULL, reason VARCHAR(160) NOT NULL, ref_type VARCHAR(24) NOT NULL, ref_id BIGINT NULL, event_key VARCHAR(96) NULL, created_at DATETIME NOT NULL, UNIQUE(event_key))".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_vips (user_id BIGINT NOT NULL PRIMARY KEY, expires_at DATETIME NOT NULL, plan_id VARCHAR(32) NOT NULL, updated_at DATETIME NOT NULL)".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_orders (id ".$id.", order_no VARCHAR(40) NOT NULL, user_id BIGINT NOT NULL, type VARCHAR(16) NOT NULL, amount_cents BIGINT NOT NULL, status VARCHAR(16) NOT NULL, gateway VARCHAR(24) NOT NULL DEFAULT '', subject VARCHAR(160) NOT NULL, topic_id BIGINT NULL, plan_id VARCHAR(32) NULL, trade_no VARCHAR(80) NULL, created_at DATETIME NOT NULL, paid_at DATETIME NULL, updated_at DATETIME NOT NULL, UNIQUE(order_no))".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_purchases (id ".$id.", user_id BIGINT NOT NULL, topic_id BIGINT NOT NULL, order_no VARCHAR(40) NOT NULL, amount_cents BIGINT NOT NULL, created_at DATETIME NOT NULL, UNIQUE(user_id, topic_id))".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_topic_meta (topic_id BIGINT NOT NULL PRIMARY KEY, price_cents BIGINT NOT NULL DEFAULT 0, pay_mode VARCHAR(16) NOT NULL DEFAULT 'free', download_url VARCHAR(1000) NOT NULL DEFAULT '', download_password VARCHAR(100) NOT NULL DEFAULT '', download_note VARCHAR(255) NOT NULL DEFAULT '', updated_at DATETIME NOT NULL)".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_coupons (id ".$id.", code VARCHAR(64) NOT NULL, kind VARCHAR(16) NOT NULL, value_cents BIGINT NOT NULL DEFAULT 0, days INT NOT NULL DEFAULT 0, batch VARCHAR(32) NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'unused', used_by BIGINT NULL, used_at DATETIME NULL, expires_at DATETIME NULL, created_at DATETIME NOT NULL, UNIQUE(code))".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_download_logs (id ".$id.", user_id BIGINT NULL, topic_id BIGINT NOT NULL, ip_hash CHAR(64) NOT NULL, created_at DATETIME NOT NULL)".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_callback_logs (id ".$id.", gateway VARCHAR(16) NOT NULL, order_no VARCHAR(40) NOT NULL DEFAULT '', trade_no VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(16) NOT NULL, message VARCHAR(255) NOT NULL DEFAULT '', payload TEXT NOT NULL, ip_hash CHAR(64) NOT NULL, created_at DATETIME NOT NULL)".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_vip_logs (id ".$id.", user_id BIGINT NOT NULL, plan_id VARCHAR(32) NOT NULL, days INT NOT NULL, source VARCHAR(24) NOT NULL, order_no VARCHAR(40) NOT NULL DEFAULT '', created_at DATETIME NOT NULL)".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_ref_relations (user_id BIGINT NOT NULL PRIMARY KEY, ref_by BIGINT NOT NULL, created_at DATETIME NOT NULL)".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_ref_accounts (user_id BIGINT NOT NULL PRIMARY KEY, earned_cents BIGINT NOT NULL DEFAULT 0, withdrawn_cents BIGINT NOT NULL DEFAULT 0, pending_cents BIGINT NOT NULL DEFAULT 0, updated_at DATETIME NOT NULL)".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_ref_logs (id ".$id.", user_id BIGINT NOT NULL, kind VARCHAR(16) NOT NULL, amount_cents BIGINT NOT NULL, order_no VARCHAR(40) NOT NULL DEFAULT '', topic_id BIGINT NULL, note VARCHAR(160) NOT NULL DEFAULT '', event_key VARCHAR(96) NULL, created_at DATETIME NOT NULL, UNIQUE(event_key))".$suffix,
            "CREATE TABLE IF NOT EXISTS cmx_ref_withdrawals (id ".$id.", user_id BIGINT NOT NULL, amount_cents BIGINT NOT NULL, channel VARCHAR(16) NOT NULL, account VARCHAR(160) NOT NULL DEFAULT '', status VARCHAR(16) NOT NULL DEFAULT 'pending', admin_note VARCHAR(160) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)".$suffix,
        ];
        $indexes = [
            ['cmx_wallet_logs','cmx_wallet_logs_user','user_id, created_at'],
            ['cmx_orders','cmx_orders_user','user_id, created_at'],
            ['cmx_orders','cmx_orders_status','status, created_at'],
            ['cmx_orders','cmx_orders_type','type, created_at'],
            ['cmx_orders','cmx_orders_type_status','type, status, id'],
            ['cmx_purchases','cmx_purchases_topic','topic_id, created_at'],
            ['cmx_coupons','cmx_coupons_batch','batch, status'],
            ['cmx_coupons','cmx_coupons_status','status'],
            ['cmx_download_logs','cmx_download_logs_user','user_id, created_at'],
            ['cmx_download_logs','cmx_download_logs_topic','topic_id, created_at'],
            ['cmx_download_logs','cmx_download_logs_ip','ip_hash, created_at'],
            ['cmx_download_logs','cmx_download_logs_created','created_at'],
            ['cmx_callback_logs','cmx_callback_logs_order','order_no, created_at'],
            ['cmx_vip_logs','cmx_vip_logs_user','user_id, created_at'],
            ['cmx_vips','cmx_vips_expires','expires_at'],
            ['cmx_ref_relations','cmx_ref_relations_by_user','ref_by, user_id'],
            ['cmx_ref_accounts','cmx_ref_accounts_earned','earned_cents'],
            ['cmx_ref_logs','cmx_ref_logs_user','user_id, created_at'],
            ['cmx_ref_logs','cmx_ref_logs_kind','kind, created_at'],
            ['cmx_ref_logs','cmx_ref_logs_order','order_no'],
            ['cmx_ref_withdrawals','cmx_ref_withdrawals_status','status, created_at'],
            ['cmx_ref_withdrawals','cmx_ref_withdrawals_user','user_id, created_at'],
        ];
        return ['sqlite'=>$sqlite, 'tables'=>$tables, 'indexes'=>$indexes];
    }

    private static function migrate(): void
    {
        $schema = self::schema();
        $sqlite = $schema['sqlite'];
        foreach ($schema['tables'] as $sql) h($sql);
        foreach ($schema['indexes'] as [$table, $name, $columns]) {
            try {
                h($sqlite
                    ? 'CREATE INDEX IF NOT EXISTS '.$name.' ON '.$table.'('.$columns.')'
                    : 'CREATE INDEX '.$name.' ON '.$table.'('.$columns.')');
            } catch (PDOException) {
            }
        }
        self::seedConfig();
        $now = gmdate('Y-m-d H:i:s');
        try {
            h('UPDATE settings SET setting_value=?, updated_at=? WHERE setting_key=?', [(string)self::SCHEMA_VERSION, $now, 'cmx_schema_version']);
            if (h('SELECT setting_key FROM settings WHERE setting_key=?', ['cmx_schema_version'])->fetchColumn() === false) {
                h('INSERT INTO settings(setting_key,setting_value,updated_at) VALUES(?,?,?)', ['cmx_schema_version', (string)self::SCHEMA_VERSION, $now]);
            }
        } catch (PDOException $error) {
            error_log('cmx schema version save failed: '.$error->getMessage());
        }
        invalidate('settings');
        invalidate('cmx-config');
        error_log('cmx schema migrated at '.$now);
    }

    private static function seedConfig(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        foreach (CMX_Config::defaults() as $key=>$value) {
            try {
                if (h('SELECT k FROM cmx_config WHERE k=?', [$key])->fetchColumn() !== false) continue;
                h('INSERT INTO cmx_config(k,v,updated_at) VALUES(?,?,?)', [$key, $value, $now]);
            } catch (PDOException) {
            }
        }
    }
}

function cmx_config_secret_fields(): array
{
    return ['epay_key', 'alipay_private_key', 'alipay_public_key', 'token_secret'];
}

function cmx_config_secret_key(): string
{
    $base = (string)(load_config()['key'] ?? '');
    return $base !== '' ? hash('sha256', 'maxpro:config:v1:'.$base, true) : '';
}

function cmx_config_encrypt(string $plain): string
{
    if ($plain === '') return '';
    $key = cmx_config_secret_key();
    if ($key === '' || !function_exists('openssl_encrypt')) return $plain;
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'maxpro-config', 16);
    if (!is_string($cipher) || strlen($tag) !== 16) return $plain;
    return 'enc:v1:'.base64_encode($iv.$tag.$cipher);
}

function cmx_config_decrypt(string $value): string
{
    if (!str_starts_with($value, 'enc:v1:')) return $value;
    $key = cmx_config_secret_key();
    if ($key === '') return '';
    $raw = base64_decode(substr($value, 7), true);
    if (!is_string($raw) || strlen($raw) < 29) return '';
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), 'maxpro-config');
    if (!is_string($plain)) {
        error_log('cmx config secret decrypt failed');
        return '';
    }
    return $plain;
}

final class CMX_Config
{
    private static ?array $memo = null;

    public static function defaults(): array
    {
        return [
            'currency_name' => '金币',
            'currency_symbol' => '¥',
            'vip_name' => 'VIP会员',
            'topbar_note' => '高质量资源 · 会员专享 · 安全交易',
            'vip_plans' => json_encode([
                ['id'=>'month','name'=>'月卡','days'=>30,'price'=>'19.90'],
                ['id'=>'quarter','name'=>'季卡','days'=>90,'price'=>'49.90'],
                ['id'=>'year','name'=>'年卡','days'=>365,'price'=>'168.00'],
            ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?: '[]',
            'recharge_presets' => '10,30,50,100,200,500',
            'download_daily_limit' => '10',
            'vip_download_daily_limit' => '50',
            'token_ttl' => '600',
            'download_require_login' => '1',
            'epay_enabled' => '0',
            'epay_url' => '',
            'epay_pid' => '',
            'epay_key' => '',
            'epay_types' => 'alipay,wxpay',
            'alipay_enabled' => '0',
            'alipay_app_id' => '',
            'alipay_private_key' => '',
            'alipay_public_key' => '',
            'alipay_gateway' => 'https://openapi.alipay.com/gateway.do',
            'shop_notice' => '购买后可在会员中心随时查看订单与下载记录。',
            'token_secret' => '',
            'ref_enabled' => '0',
            'ref_charge_rate' => '10',
            'ref_vip_rate' => '15',
            'ref_post_rate' => '10',
            'ref_min_withdraw' => '10.00',
        ];
    }

    public static function all(): array
    {
        if (self::$memo !== null) return self::$memo;
        CMX_Db::ensure();
        $version = cache_version('cmx-config');
        $migrated = false;
        try {
            $cached = cached('cmx-config:v2:'.$version, 300, static function () use (&$migrated): array {
                $out = [];
                foreach (h('SELECT k,v FROM cmx_config')->fetchAll() as $row) $out[(string)$row['k']] = (string)$row['v'];
                if (function_exists('openssl_encrypt') && cmx_config_secret_key() !== '') {
                    $now = gmdate('Y-m-d H:i:s');
                    foreach (cmx_config_secret_fields() as $field) {
                        $value = (string)($out[$field] ?? '');
                        if ($value === '' || str_starts_with($value, 'enc:v1:')) continue;
                        $encrypted = cmx_config_encrypt($value);
                        if (!str_starts_with($encrypted, 'enc:v1:')) continue;
                        try {
                            h('UPDATE cmx_config SET v=?,updated_at=? WHERE k=? AND v=?', [$encrypted, $now, $field, $value]);
                            $out[$field] = $encrypted;
                            $migrated = true;
                        } catch (Throwable $error) {
                            error_log('cmx config secret migrate failed: '.$error->getMessage());
                        }
                    }
                }
                return [$out];
            });
        } catch (Throwable $error) {
            error_log('cmx config load failed: '.$error->getMessage());
            $cached = [[]];
        }
        if ($migrated) invalidate('cmx-config');
        $stored = is_array($cached[0] ?? null) ? $cached[0] : [];
        foreach (cmx_config_secret_fields() as $field) {
            if (isset($stored[$field]) && is_string($stored[$field])) $stored[$field] = cmx_config_decrypt($stored[$field]);
        }
        return self::$memo = array_replace(self::defaults(), $stored);
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        $value = $all[$key] ?? $default;
        return is_string($value) ? $value : (string)$value;
    }

    public static function save(array $values): void
    {
        CMX_Db::ensure();
        $now = gmdate('Y-m-d H:i:s');
        foreach ($values as $key=>$value) {
            if (!is_string($key) || !preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key)) continue;
            $value = is_string($value) ? $value : (string)$value;
            if (in_array($key, cmx_config_secret_fields(), true) && $value !== '' && !str_starts_with($value, 'enc:v1:')) {
                $encrypted = cmx_config_encrypt($value);
                if (!str_starts_with($encrypted, 'enc:v1:')) throw new RuntimeException('密钥加密失败，请检查 openssl 扩展与站点密钥配置');
                $value = $encrypted;
            }
            $updated = h('UPDATE cmx_config SET v=?,updated_at=? WHERE k=?', [$value, $now, $key]);
            if ($updated->rowCount() === 0) {
                try { h('INSERT INTO cmx_config(k,v,updated_at) VALUES(?,?,?)', [$key, $value, $now]); }
                catch (PDOException) { h('UPDATE cmx_config SET v=?,updated_at=? WHERE k=?', [$value, $now, $key]); }
            }
        }
        self::$memo = null;
        invalidate('cmx-config');
        $theme = (string)(load_config()['theme'] ?? '');
        if ($theme !== '') invalidate('theme-settings:'.$theme);
    }
}

function cmx_setting(string $key, string $default = ''): string
{
    try { return CMX_Config::get($key, $default); }
    catch (Throwable) { return $default; }
}

/* ---------- formatting helpers ---------- */

function cmx_money(int $cents): string
{
    return number_format($cents / 100, 2, '.', '');
}

function cmx_price(int $cents): string
{
    return cmx_setting('currency_symbol', '¥').cmx_money($cents);
}

function cmx_parse_money(mixed $value): ?int
{
    $value = trim((string)$value);
    if (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D', $value)) return null;
    [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
    return (int)$whole * 100 + (int)str_pad(substr($fraction, 0, 2), 2, '0');
}

function cmx_flash(string $message, string $type = 'success'): void
{
    start_session();
    $queue = is_array($_SESSION['cmx_flash'] ?? null) ? $_SESSION['cmx_flash'] : [];
    $queue[] = ['message'=>$message, 'type'=>$type];
    $_SESSION['cmx_flash'] = array_slice($queue, -4);
    release_session();
}

function cmx_flash_render(): string
{
    $messages = cmx_flash_take();
    $html = '';
    foreach ($messages as $item) {
        $type = $item['type'] === 'error' ? ' is-error' : ($item['type'] === 'warn' ? ' is-warn' : '');
        $html .= '<div class="cmx-flash-item'.$type.'">'.e((string)$item['message']).'</div>';
    }
    return $html;
}

function cmx_flash_take(): array
{
    // A public page rendered from cache-bypassing cold state must not mint a
    // session (and a Set-Cookie header) just to look for queued messages.
    if (!cmx_session_exists()) return [];
    start_session();
    $messages = is_array($_SESSION['cmx_flash'] ?? null) ? $_SESSION['cmx_flash'] : [];
    unset($_SESSION['cmx_flash']);
    release_session();
    return $messages;
}

function cmx_session_exists(): bool
{
    if (session_status() === PHP_SESSION_ACTIVE) return true;
    foreach (['__Host-lbbs', 'lbbs'] as $cookie) {
        if (isset($_COOKIE[$cookie]) && is_string($_COOKIE[$cookie]) && $_COOKIE[$cookie] !== '') return true;
    }
    return false;
}

function cmx_flash_clear(): string
{
    return '';
}

function cmx_login_url(string $returnTo = '/'): string
{
    if (!preg_match('#^/(?!/)[A-Za-z0-9._~!$&\'()*+,;=:@%/?-]{0,280}$#D', $returnTo)) $returnTo = '/';
    return '/login?return_to='.rawurlencode($returnTo);
}

function cmx_require_login(string $returnTo = '/'): array
{
    $user = current_user();
    if (!$user) redirect(cmx_login_url($returnTo));
    return $user;
}

function cmx_require_admin(): array
{
    $user = current_user();
    if (!$user || ($user['role'] ?? '') !== 'admin') fail(403, '无权访问');
    return $user;
}

function cmx_base_url(?\LiteBBS\Framework\Request $request = null): string
{
    $configured = rtrim((string)(load_config()['url'] ?? ''), '/');
    if ($configured !== '') return $configured;
    $scheme = request_is_https() ? 'https' : 'http';
    $host = $request !== null ? (string)($request->server['HTTP_HOST'] ?? 'localhost') : 'localhost';
    return $scheme.'://'.$host;
}

// 支付回调地址必须来自站点配置：若回退到请求 Host，攻击者可注入自己的
// Host 头让网关把通知发到站外（订单不落账 / 跳转钓鱼）。
function cmx_payment_base_url(): string
{
    $configured = rtrim((string)(load_config()['url'] ?? ''), '/');
    if ($configured === '') throw new RuntimeException('请先在站点设置中配置站点 URL 后再发起支付');
    return $configured;
}

/* ---------- wallets ---------- */

function &cmx_wallet_memo(): array
{
    static $memo = [];
    return $memo;
}

function cmx_wallet_cents(int $userId): int
{
    if ($userId <= 0) return 0;
    $memo = &cmx_wallet_memo();
    if (array_key_exists($userId, $memo)) return $memo[$userId];
    CMX_Db::ensure();
    $value = h('SELECT balance_cents FROM cmx_wallets WHERE user_id=?', [$userId])->fetchColumn();
    return $memo[$userId] = $value === false ? 0 : (int)$value;
}

function cmx_wallet_cents_refresh(int $userId): int
{
    $memo = &cmx_wallet_memo();
    unset($memo[$userId]);
    return cmx_wallet_cents($userId);
}

function cmx_wallet_row(int $userId): void
{
    if (h('SELECT user_id FROM cmx_wallets WHERE user_id=?', [$userId])->fetchColumn() !== false) return;
    try { h('INSERT INTO cmx_wallets(user_id,balance_cents,updated_at) VALUES(?,0,?)', [$userId, gmdate('Y-m-d H:i:s')]); }
    catch (PDOException) {
        if (h('SELECT user_id FROM cmx_wallets WHERE user_id=?', [$userId])->fetchColumn() === false) throw new RuntimeException('wallet unavailable');
    }
}

function cmx_wallet_apply(int $userId, int $deltaCents, string $reason, string $refType, int $refId, string $eventKey): void
{
    CMX_Db::ensure();
    if ($deltaCents === 0) return;
    if ($eventKey !== '' && h('SELECT id FROM cmx_wallet_logs WHERE event_key=?', [$eventKey])->fetchColumn() !== false) {
        throw new RuntimeException('duplicate-ledger-event');
    }
    cmx_wallet_row($userId);
    if ($deltaCents < 0) {
        $debit = abs($deltaCents);
        $stmt = h('UPDATE cmx_wallets SET balance_cents=balance_cents-?,updated_at=? WHERE user_id=? AND balance_cents>=?', [$debit, gmdate('Y-m-d H:i:s'), $userId, $debit]);
        if ($stmt->rowCount() !== 1) throw new CMX_InsufficientFunds('余额不足');
    } else {
        h('UPDATE cmx_wallets SET balance_cents=balance_cents+?,updated_at=? WHERE user_id=?', [$deltaCents, gmdate('Y-m-d H:i:s'), $userId]);
    }
    $balance = (int)h('SELECT balance_cents FROM cmx_wallets WHERE user_id=?', [$userId])->fetchColumn();
    try {
        h('INSERT INTO cmx_wallet_logs(user_id,delta_cents,balance_after,reason,ref_type,ref_id,event_key,created_at) VALUES(?,?,?,?,?,?,?,?)',
            [$userId, $deltaCents, $balance, text_slice($reason, 0, 160), $refType, $refId > 0 ? $refId : null, $eventKey !== '' ? $eventKey : null, gmdate('Y-m-d H:i:s')]);
    } catch (PDOException $error) {
        throw new RuntimeException('duplicate-ledger-event', 0, $error);
    }
    cmx_wallet_cents_refresh($userId);
}

/* ---------- referral commissions ---------- */

final class CMX_Ref
{
    private const COOKIE = 'cmx_ref';
    private const BIND_WINDOW = 604800;

    public static function referralUrl(int $userId): string
    {
        return cmx_base_url().'/r/'.$userId;
    }

    public static function capture(?array $user): void
    {
        $refBy = (int)($_COOKIE[self::COOKIE] ?? 0);
        if ($refBy <= 0 || !is_array($user)) return;
        $userId = (int)($user['id'] ?? 0);
        if ($userId <= 0) return;
        try {
            CMX_Db::ensure();
            if ($refBy === $userId) { self::clearCookie(); return; }
            $createdAt = (string)($user['created_at'] ?? '');
            if ($createdAt !== '' && strtotime($createdAt) < time() - self::BIND_WINDOW) { self::clearCookie(); return; }
            if (h('SELECT user_id FROM cmx_ref_relations WHERE user_id=?', [$userId])->fetchColumn() !== false) { self::clearCookie(); return; }
            if (h('SELECT id FROM users WHERE id=? AND status="active"', [$refBy])->fetchColumn() === false) { self::clearCookie(); return; }
            try {
                h('INSERT INTO cmx_ref_relations(user_id,ref_by,created_at) VALUES(?,?,?)', [$userId, $refBy, gmdate('Y-m-d H:i:s')]);
            } catch (PDOException $error) {
                if (h('SELECT user_id FROM cmx_ref_relations WHERE user_id=?', [$userId])->fetchColumn() === false) throw $error;
            }
        } catch (Throwable $error) {
            error_log('cmx referral capture failed: '.$error->getMessage());
        } finally {
            self::clearCookie();
        }
    }

    public static function creditOrder(array $order): void
    {
        $amount = (int)($order['amount_cents'] ?? 0);
        $buyerId = (int)($order['user_id'] ?? 0);
        $orderNo = (string)($order['order_no'] ?? '');
        if ($amount <= 0 || $buyerId <= 0 || $orderNo === '') return;
        $type = (string)($order['type'] ?? '');
        if ($type === 'charge' && cmx_setting('ref_enabled', '0') === '1') {
            $refBy = (int)h('SELECT ref_by FROM cmx_ref_relations WHERE user_id=?', [$buyerId])->fetchColumn();
            if ($refBy > 0 && $refBy !== $buyerId) {
                $rate = cmx_is_vip($refBy) ? cmx_setting('ref_vip_rate', '15') : cmx_setting('ref_charge_rate', '10');
                self::credit($refBy, 'charge', self::percent($amount, $rate), 'ref:charge:'.$orderNo, $orderNo, null, '充值返佣');
            }
        }
        if ($type === 'topic') {
            $topicId = (int)($order['topic_id'] ?? 0);
            $authorId = $topicId > 0 ? (int)h('SELECT user_id FROM topics WHERE id=?', [$topicId])->fetchColumn() : 0;
            $rate = cmx_setting('ref_post_rate', '10');
            if ($authorId > 0 && $authorId !== $buyerId) {
                self::credit($authorId, 'post', self::percent($amount, $rate), 'ref:post:'.$orderNo, $orderNo, $topicId, '资源销售分成');
            }
        }
    }

    public static function account(int $userId): array
    {
        self::ensureAccount($userId);
        $row = h('SELECT earned_cents,withdrawn_cents,pending_cents FROM cmx_ref_accounts WHERE user_id=?', [$userId])->fetch();
        $earned = (int)($row['earned_cents'] ?? 0);
        $withdrawn = (int)($row['withdrawn_cents'] ?? 0);
        $pending = (int)($row['pending_cents'] ?? 0);
        return ['earned'=>$earned, 'withdrawn'=>$withdrawn, 'pending'=>$pending, 'available'=>max(0, $earned - $withdrawn - $pending)];
    }

    public static function requestWithdrawal(int $userId, int $amountCents, string $channel, string $account): array
    {
        if (!in_array($channel, ['balance','alipay','wechat'], true)) throw new RuntimeException('请选择提现方式');
        if ($amountCents <= 0) throw new RuntimeException('提现金额无效');
        $minimum = cmx_parse_money(cmx_setting('ref_min_withdraw', '10.00')) ?? 0;
        if ($amountCents < $minimum) throw new RuntimeException('最低提现 '.cmx_money($minimum));
        $account = text_slice(trim($account), 0, 160);
        if ($channel !== 'balance' && $account === '') throw new RuntimeException('请填写收款账号');
        return \LiteBBS\Application\transaction_manager()->run(static function () use ($userId, $amountCents, $channel, $account): array {
            self::ensureAccount($userId);
            $row = h('SELECT earned_cents,withdrawn_cents,pending_cents FROM cmx_ref_accounts WHERE user_id=? FOR UPDATE', [$userId])->fetch();
            $available = (int)($row['earned_cents'] ?? 0) - (int)($row['withdrawn_cents'] ?? 0) - (int)($row['pending_cents'] ?? 0);
            if ($amountCents > $available) throw new RuntimeException('可提现佣金不足');
            $now = gmdate('Y-m-d H:i:s');
            $status = $channel === 'balance' ? 'paid' : 'pending';
            $updated = h('UPDATE cmx_ref_accounts SET '.($channel === 'balance' ? 'withdrawn_cents=withdrawn_cents+' : 'pending_cents=pending_cents+').'?,updated_at=? WHERE user_id=?',
                [$amountCents, $now, $userId]);
            if ($updated->rowCount() !== 1) throw new RuntimeException('可提现佣金不足');
            h('INSERT INTO cmx_ref_withdrawals(user_id,amount_cents,channel,account,status,admin_note,created_at,updated_at) VALUES(?,?,?,?,?,"",?,?)',
                [$userId, $amountCents, $channel, $account, $status, $now, $now]);
            $id = (int)db()->lastInsertId();
            if ($channel === 'balance') {
                cmx_wallet_apply($userId, $amountCents, '佣金提现到余额', 'ref', $id, 'ref:withdraw:'.$id);
            }
            return ['id'=>$id, 'status'=>$status];
        });
    }

    public static function reviewWithdrawal(int $id, bool $approve, string $note = ''): bool
    {
        return (bool)\LiteBBS\Application\transaction_manager()->run(static function () use ($id, $approve, $note): bool {
            $row = h('SELECT * FROM cmx_ref_withdrawals WHERE id=? FOR UPDATE', [$id])->fetch();
            if (!is_array($row) || (string)$row['status'] !== 'pending') return false;
            $amount = (int)$row['amount_cents'];
            $userId = (int)$row['user_id'];
            $pending = (int)h('SELECT pending_cents FROM cmx_ref_accounts WHERE user_id=? FOR UPDATE', [$userId])->fetchColumn();
            if ($pending < $amount) throw new RuntimeException('佣金账户状态异常');
            $updated = h($approve
                ? 'UPDATE cmx_ref_accounts SET pending_cents=pending_cents-?,withdrawn_cents=withdrawn_cents+?,updated_at=? WHERE user_id=?'
                : 'UPDATE cmx_ref_accounts SET pending_cents=pending_cents-?,updated_at=? WHERE user_id=?', $approve
                ? [$amount, $amount, gmdate('Y-m-d H:i:s'), $userId]
                : [$amount, gmdate('Y-m-d H:i:s'), $userId]);
            if ($updated->rowCount() !== 1) throw new RuntimeException('佣金账户状态异常');
            h('UPDATE cmx_ref_withdrawals SET status=?,admin_note=?,updated_at=? WHERE id=? AND status="pending"',
                [$approve ? 'paid' : 'rejected', text_slice(trim($note), 0, 160), gmdate('Y-m-d H:i:s'), $id]);
            return true;
        });
    }

    private static function credit(int $userId, string $kind, int $amount, string $eventKey, string $orderNo = '', ?int $topicId = null, string $note = ''): bool
    {
        if ($userId <= 0 || $amount <= 0 || $eventKey === '') return false;
        $now = gmdate('Y-m-d H:i:s');
        try {
            h('INSERT INTO cmx_ref_logs(user_id,kind,amount_cents,order_no,topic_id,note,event_key,created_at) VALUES(?,?,?,?,?,?,?,?)',
                [$userId, $kind, $amount, $orderNo, $topicId, text_slice($note, 0, 160), $eventKey, $now]);
        } catch (PDOException $error) {
            if (h('SELECT id FROM cmx_ref_logs WHERE event_key=?', [$eventKey])->fetchColumn() !== false) return false;
            throw $error;
        }
        $updated = h('UPDATE cmx_ref_accounts SET earned_cents=earned_cents+?,updated_at=? WHERE user_id=?', [$amount, $now, $userId]);
        if ($updated->rowCount() === 0) {
            try { h('INSERT INTO cmx_ref_accounts(user_id,earned_cents,withdrawn_cents,pending_cents,updated_at) VALUES(?,?,0,0,?)', [$userId, $amount, $now]); }
            catch (PDOException) { h('UPDATE cmx_ref_accounts SET earned_cents=earned_cents+?,updated_at=? WHERE user_id=?', [$amount, $now, $userId]); }
        }
        return true;
    }

    private static function ensureAccount(int $userId): void
    {
        if ($userId <= 0) return;
        CMX_Db::ensure();
        if (h('SELECT user_id FROM cmx_ref_accounts WHERE user_id=?', [$userId])->fetchColumn() !== false) return;
        try {
            h('INSERT INTO cmx_ref_accounts(user_id,earned_cents,withdrawn_cents,pending_cents,updated_at) VALUES(?,0,0,0,?)', [$userId, gmdate('Y-m-d H:i:s')]);
        } catch (PDOException) {
            if (h('SELECT user_id FROM cmx_ref_accounts WHERE user_id=?', [$userId])->fetchColumn() === false) throw new RuntimeException('ref account unavailable');
        }
    }

    private static function percent(int $cents, string $rate): int
    {
        $value = (float)$rate;
        return $value > 0 ? (int)round($cents * $value / 100) : 0;
    }

    private static function clearCookie(): void
    {
        if (headers_sent()) return;
        setcookie(self::COOKIE, '', ['expires'=>time() - 3600, 'path'=>'/', 'httponly'=>true, 'samesite'=>'Lax']);
    }
}

/* ---------- VIP ---------- */

function cmx_vip_until(int $userId): ?string
{
    static $memo = [];
    if ($userId <= 0) return null;
    if (array_key_exists($userId, $memo)) return $memo[$userId];
    CMX_Db::ensure();
    $value = h('SELECT expires_at FROM cmx_vips WHERE user_id=?', [$userId])->fetchColumn();
    return $memo[$userId] = (is_string($value) && $value > gmdate('Y-m-d H:i:s')) ? $value : null;
}

function cmx_is_vip(int $userId): bool
{
    return cmx_vip_until($userId) !== null;
}

function cmx_vip_plans(): array
{
    static $plans = null;
    if ($plans !== null) return $plans;
    $decoded = json_decode(CMX_Config::get('vip_plans', '[]'), true);
    $plans = [];
    if (is_array($decoded)) {
        foreach ($decoded as $plan) {
            if (!is_array($plan)) continue;
            $id = (string)($plan['id'] ?? '');
            $name = (string)($plan['name'] ?? '');
            $days = (int)($plan['days'] ?? 0);
            $price = cmx_parse_money($plan['price'] ?? '');
            if (!preg_match('/^[a-z][a-z0-9_-]{0,31}$/D', $id) || $name === '' || $days < 1 || $days > 3650 || $price === null) continue;
            $plans[$id] = ['id'=>$id, 'name'=>text_slice($name, 0, 40), 'days'=>$days, 'price_cents'=>$price];
        }
    }
    return $plans;
}

function cmx_vip_plan(string $id): ?array
{
    return cmx_vip_plans()[$id] ?? null;
}

function cmx_vip_extend(int $userId, int $days, string $planId, string $source, string $orderNo = ''): string
{
    if ($days < 1 || $days > 3650) throw new InvalidArgumentException('会员天数无效');
    CMX_Db::ensure();
    $now = gmdate('Y-m-d H:i:s');
    $row = h('SELECT expires_at FROM cmx_vips WHERE user_id=? FOR UPDATE', [$userId])->fetch();
    if ($row === false) {
        try { h('INSERT INTO cmx_vips(user_id,expires_at,plan_id,updated_at) VALUES(?,?,?,?)', [$userId, gmdate('Y-m-d H:i:s', time() + $days * 86400), $planId, $now]); }
        catch (PDOException) {
            $row = h('SELECT expires_at FROM cmx_vips WHERE user_id=? FOR UPDATE', [$userId])->fetch();
            if ($row === false) throw new RuntimeException('会员状态不可用');
        }
    }
    if ($row !== false) {
        $base = max(time(), (int)strtotime((string)$row['expires_at'].' UTC'));
        $expires = gmdate('Y-m-d H:i:s', $base + $days * 86400);
        h('UPDATE cmx_vips SET expires_at=?,plan_id=?,updated_at=? WHERE user_id=?', [$expires, $planId, $now, $userId]);
    }
    h('INSERT INTO cmx_vip_logs(user_id,plan_id,days,source,order_no,created_at) VALUES(?,?,?,?,?,?)', [$userId, $planId, $days, $source, $orderNo, $now]);
    return (string)h('SELECT expires_at FROM cmx_vips WHERE user_id=?', [$userId])->fetchColumn();
}

/* ---------- topic meta / entitlement ---------- */

function cmx_topic_meta(int $topicId): array
{
    static $memo = [];
    if (isset($memo[$topicId])) return $memo[$topicId];
    CMX_Db::ensure();
    $row = h('SELECT * FROM cmx_topic_meta WHERE topic_id=?', [$topicId])->fetch();
    $meta = is_array($row) ? $row : ['topic_id'=>$topicId, 'price_cents'=>0, 'pay_mode'=>'free', 'download_url'=>'', 'download_password'=>'', 'download_note'=>''];
    $meta['topic_id'] = (int)$meta['topic_id'];
    $meta['price_cents'] = (int)$meta['price_cents'];
    $meta['pay_mode'] = in_array((string)$meta['pay_mode'], ['free','paid','vip','login'], true) ? (string)$meta['pay_mode'] : 'free';
    $meta['download_url'] = (string)($meta['download_url'] ?? '');
    $meta['download_password'] = (string)($meta['download_password'] ?? '');
    $meta['download_note'] = (string)($meta['download_note'] ?? '');
    return $memo[$topicId] = $meta;
}

function cmx_topic_meta_many(array $topicIds): array
{
    $ids = [];
    foreach ($topicIds as $id) if ((int)$id > 0) $ids[(int)$id] = (int)$id;
    if (!$ids) return [];
    CMX_Db::ensure();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $rows = h('SELECT * FROM cmx_topic_meta WHERE topic_id IN ('.$placeholders.')', array_values($ids))->fetchAll();
    $out = [];
    foreach ($ids as $id) $out[$id] = ['topic_id'=>$id, 'price_cents'=>0, 'pay_mode'=>'free', 'download_url'=>'', 'download_password'=>'', 'download_note'=>''];
    foreach ($rows as $row) {
        $id = (int)$row['topic_id'];
        $row['topic_id'] = $id;
        $row['price_cents'] = (int)$row['price_cents'];
        $row['pay_mode'] = in_array((string)$row['pay_mode'], ['free','paid','vip','login'], true) ? (string)$row['pay_mode'] : 'free';
        $out[$id] = $row;
    }
    return $out;
}

function cmx_topic_meta_save(int $topicId, int $priceCents, string $payMode, string $url, string $password, string $note): void
{
    CMX_Db::ensure();
    if (!in_array($payMode, ['free','paid','vip','login'], true)) $payMode = 'free';
    $priceCents = max(0, min(100000000, $priceCents));
    $url = trim($url);
    if ($url !== '' && !preg_match('~^(?:https?://|/)~i', $url)) throw new InvalidArgumentException('下载地址必须是 http(s) 或站内路径');
    if (strlen($url) > 1000 || strlen($password) > 100 || strlen($note) > 255) throw new InvalidArgumentException('下载信息过长');
    $now = gmdate('Y-m-d H:i:s');
    $updated = h('UPDATE cmx_topic_meta SET price_cents=?,pay_mode=?,download_url=?,download_password=?,download_note=?,updated_at=? WHERE topic_id=?',
        [$priceCents, $payMode, $url, $password, $note, $now, $topicId]);
    if ($updated->rowCount() === 0) {
        try {
            h('INSERT INTO cmx_topic_meta(topic_id,price_cents,pay_mode,download_url,download_password,download_note,updated_at) VALUES(?,?,?,?,?,?,?)',
                [$topicId, $priceCents, $payMode, $url, $password, $note, $now]);
        } catch (PDOException) {
            h('UPDATE cmx_topic_meta SET price_cents=?,pay_mode=?,download_url=?,download_password=?,download_note=?,updated_at=? WHERE topic_id=?',
                [$priceCents, $payMode, $url, $password, $note, $now, $topicId]);
        }
    }
}

function cmx_tags_normalize(mixed $raw): array
{
    $tags = [];
    foreach (preg_split('/\s*[,，、;；]\s*|\s+/u', (string)$raw) ?: [] as $tag) {
        $tag = trim(ltrim(trim($tag), '#＃'));
        $tag = trim((string)preg_replace('/[\x00-\x1F\x7F<>"\'`]+/u', '', $tag));
        if ($tag === '' || mb_strlen($tag) > 16) continue;
        $key = mb_strtolower($tag);
        if (isset($tags[$key])) continue;
        $tags[$key] = $tag;
        if (count($tags) >= 5) break;
    }
    return array_values($tags);
}

function cmx_topic_tags_load(int $topicId): array
{
    if ($topicId <= 0) return [];
    CMX_Db::ensure();
    $stored = h('SELECT tags FROM cmx_topic_tags WHERE topic_id=?', [$topicId])->fetchColumn();
    if (!is_string($stored) || $stored === '') return [];
    $decoded = json_decode($stored, true);
    if (!is_array($decoded)) return [];
    return array_values(array_filter($decoded, static fn($tag): bool => is_string($tag) && $tag !== ''));
}

function cmx_topic_tags_save(int $topicId, mixed $raw): void
{
    if ($topicId <= 0) return;
    CMX_Db::ensure();
    $tags = cmx_tags_normalize($raw);
    if (!$tags) {
        h('DELETE FROM cmx_topic_tags WHERE topic_id=?', [$topicId]);
        invalidate('maxpro-tags');
        return;
    }
    $json = json_encode($tags, JSON_UNESCAPED_UNICODE) ?: '[]';
    $now = gmdate('Y-m-d H:i:s');
    $updated = h('UPDATE cmx_topic_tags SET tags=?,updated_at=? WHERE topic_id=?', [$json, $now, $topicId]);
    if ($updated->rowCount() === 0) {
        $exists = h('SELECT topic_id FROM cmx_topic_tags WHERE topic_id=?', [$topicId])->fetchColumn();
        if ($exists === false) {
            h('INSERT INTO cmx_topic_tags(topic_id,tags,updated_at) VALUES(?,?,?)', [$topicId, $json, $now]);
        }
    }
    invalidate('maxpro-tags');
}

function cmx_topic_tags_cloud(int $limit = 20): array
{
    CMX_Db::ensure();
    // 标签云要全表 JOIN + 逐行 json_decode。挂 topics 版本会在每次发帖后
    // 触发重算；改用纯 TTL 键，5 分钟收敛即可。
    $row = cached('maxpro:sidebar:tags:v2:'.$limit, 300, static function () use ($limit): array {
        $counts = [];
        $labels = [];
        foreach (h('SELECT t.tags FROM cmx_topic_tags t INNER JOIN topics tp ON tp.id=t.topic_id WHERE tp.status="normal"')->fetchAll(PDO::FETCH_COLUMN) as $json) {
            $tags = json_decode((string)$json, true);
            if (!is_array($tags)) continue;
            foreach ($tags as $tag) {
                if (!is_string($tag) || $tag === '') continue;
                $key = mb_strtolower($tag);
                $counts[$key] = ($counts[$key] ?? 0) + 1;
                $labels[$key] ??= $tag;
            }
        }
        arsort($counts);
        $cloud = [];
        foreach ($counts as $key => $count) {
            $cloud[] = ['label'=>$labels[$key], 'count'=>$count];
            if (count($cloud) >= $limit) break;
        }
        return [$cloud];
    }, 3600);
    return is_array($row[0] ?? null) ? $row[0] : [];
}

function cmx_purchase_exists(int $userId, int $topicId): bool
{
    static $memo = [];
    $key = $userId.':'.$topicId;
    if (isset($memo[$key])) return $memo[$key];
    if ($userId <= 0 || $topicId <= 0) return $memo[$key] = false;
    CMX_Db::ensure();
    return $memo[$key] = h('SELECT id FROM cmx_purchases WHERE user_id=? AND topic_id=?', [$userId, $topicId])->fetchColumn() !== false;
}

function cmx_topic_paid(array $meta): bool
{
    return (int)$meta['price_cents'] > 0 || in_array((string)$meta['pay_mode'], ['paid','vip'], true);
}

function cmx_can_access(array $topic, array $meta, ?array $viewer): bool
{
    if (!$viewer) return false;
    $userId = (int)$viewer['id'];
    if (($viewer['role'] ?? '') === 'admin' || $userId === (int)($topic['user_id'] ?? 0)) return true;
    $mode = (string)$meta['pay_mode'];
    if ($mode === 'free' && (int)$meta['price_cents'] <= 0) return true;
    if ($mode === 'login') return true;
    if ($mode === 'vip' && cmx_is_vip($userId)) return true;
    if (cmx_purchase_exists($userId, (int)($topic['id'] ?? 0))) return true;
    return (int)$meta['price_cents'] <= 0 && $mode !== 'vip';
}

function cmx_replied(int $topicId, int $userId): bool
{
    static $memo = [];
    if ($userId <= 0) return false;
    $key = $topicId.':'.$userId;
    if (isset($memo[$key])) return $memo[$key];
    return $memo[$key] = h('SELECT id FROM posts WHERE topic_id=? AND user_id=? AND status="normal" LIMIT 1', [$topicId, $userId])->fetchColumn() !== false;
}

/* ---------- orders ---------- */

function cmx_order_find(string $orderNo): ?array
{
    CMX_Db::ensure();
    $row = h('SELECT * FROM cmx_orders WHERE order_no=?', [$orderNo])->fetch();
    return is_array($row) ? $row : null;
}

function cmx_order_url(array $order): string
{
    return '/shop/order/'.rawurlencode((string)$order['order_no']);
}

function cmx_order_return_url(array $order): string
{
    return match ((string)$order['type']) {
        'topic' => '/t/'.(int)$order['topic_id'],
        'vip' => '/me?tab=vip',
        default => '/me?tab=orders',
    };
}

function cmx_create_order(int $userId, string $type, int $amountCents, string $subject, ?int $topicId = null, ?string $planId = null): array
{
    CMX_Db::ensure();
    if ($userId <= 0 || !in_array($type, ['charge','vip','topic'], true) || $amountCents < 1 || $amountCents > 100000000) throw new InvalidArgumentException('订单参数无效');
    $now = gmdate('Y-m-d H:i:s');
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $orderNo = 'CMX'.gmdate('YmdHis').strtoupper(bin2hex(random_bytes(4)));
        try {
            h('INSERT INTO cmx_orders(order_no,user_id,type,amount_cents,status,gateway,subject,topic_id,plan_id,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)',
                [$orderNo, $userId, $type, $amountCents, 'pending', '', text_slice($subject, 0, 160), $topicId, $planId, $now, $now]);
            return (array)cmx_order_find($orderNo);
        } catch (PDOException) {
        }
    }
    throw new RuntimeException('订单创建失败，请重试');
}

function cmx_pending_order(int $userId, string $type, ?int $topicId, ?string $planId): ?array
{
    $args = [$userId, $type];
    $where = 'user_id=? AND type=? AND status="pending"';
    if ($topicId !== null) { $where .= ' AND topic_id=?'; $args[] = $topicId; }
    if ($planId !== null) { $where .= ' AND plan_id=?'; $args[] = $planId; }
    $row = h('SELECT * FROM cmx_orders WHERE '.$where.' ORDER BY id DESC LIMIT 1', $args)->fetch();
    return is_array($row) ? $row : null;
}

function cmx_fulfill_order(string $orderNo, string $gateway, string $tradeNo = '', bool $allowClosed = false): bool
{
    CMX_Db::ensure();
    return (bool)\LiteBBS\Application\transaction_manager()->run(static function () use ($orderNo, $gateway, $tradeNo, $allowClosed): bool {
        $order = h('SELECT * FROM cmx_orders WHERE order_no=? FOR UPDATE', [$orderNo])->fetch();
        if (!is_array($order)) return false;
        $status = (string)$order['status'];
        if ($status === 'paid') return true;
        if ($status !== 'pending' && !($allowClosed && $status === 'closed')) return false;
        $now = gmdate('Y-m-d H:i:s');
        $userId = (int)$order['user_id'];
        $amount = (int)$order['amount_cents'];
        if ($gateway === 'balance') {
            if ((string)$order['type'] === 'charge') throw new RuntimeException('充值订单不能使用余额支付');
            cmx_wallet_apply($userId, -$amount, '支付：'.$order['subject'], 'order', (int)$order['id'], 'order:'.$orderNo);
        }
        $paidWhere = $allowClosed ? 'id=? AND status IN ("pending","closed")' : 'id=? AND status="pending"';
        $updated = h('UPDATE cmx_orders SET status="paid",gateway=?,trade_no=?,paid_at=?,updated_at=? WHERE '.$paidWhere,
            [text_slice($gateway, 0, 24), text_slice($tradeNo, 0, 80), $now, $now, (int)$order['id']]);
        if ($updated->rowCount() !== 1) return false;
        if ((string)$order['type'] === 'charge') {
            cmx_wallet_apply($userId, $amount, '余额充值', 'order', (int)$order['id'], 'charge:'.$orderNo);
        } elseif ((string)$order['type'] === 'vip') {
            $plan = cmx_vip_plan((string)$order['plan_id']);
            if ($plan === null) throw new RuntimeException('会员套餐不存在');
            cmx_vip_extend($userId, (int)$plan['days'], (string)$plan['id'], 'order', $orderNo);
        } elseif ((string)$order['type'] === 'topic') {
            try {
                h('INSERT INTO cmx_purchases(user_id,topic_id,order_no,amount_cents,created_at) VALUES(?,?,?,?,?)',
                    [$userId, (int)$order['topic_id'], $orderNo, $amount, $now]);
            } catch (PDOException) {
            }
        }
        CMX_Ref::creditOrder($order);
        return true;
    });
}

function cmx_order_status_label(string $status): string
{
    return match ($status) {
        'paid' => '已支付',
        'closed' => '已关闭',
        'refunded' => '已退款',
        default => '待支付',
    };
}

/* ---------- payment gateways ---------- */

function cmx_epay_sign(array $params, string $key): string
{
    unset($params['sign'], $params['sign_type']);
    ksort($params);
    $pairs = [];
    foreach ($params as $name=>$value) {
        if ($value === '' || $value === null) continue;
        $pairs[] = $name.'='.$value;
    }
    return md5(implode('&', $pairs).$key);
}

function cmx_epay_url(array $order, string $type, \LiteBBS\Framework\Request $request): string
{
    if (cmx_setting('epay_enabled', '0') !== '1') throw new RuntimeException('易支付未启用');
    $api = rtrim(cmx_setting('epay_url'), '/');
    $pid = cmx_setting('epay_pid');
    $key = cmx_setting('epay_key');
    if (!preg_match('~^https://~i', $api) || $pid === '' || $key === '' || !in_array($type, ['alipay','wxpay'], true)) throw new RuntimeException('易支付配置不完整（网关必须为 https）');
    $base = cmx_payment_base_url();
    $params = [
        'pid'=>$pid,
        'type'=>$type,
        'out_trade_no'=>(string)$order['order_no'],
        'notify_url'=>$base.'/shop/notify/epay',
        'return_url'=>$base.'/shop/return/epay',
        'name'=>(string)$order['subject'],
        'money'=>cmx_money((int)$order['amount_cents']),
        'sign_type'=>'MD5',
    ];
    $params['sign'] = cmx_epay_sign($params, $key);
    return $api.'/submit.php?'.http_build_query($params);
}

function cmx_pem(string $key, string $type): string
{
    $key = trim(str_replace(["\r\n", "\r"], "\n", $key));
    if ($key === '') return '';
    if (str_contains($key, 'BEGIN')) return $key;
    $body = preg_replace('/\s+/', '', $key) ?: '';
    return '-----BEGIN '.$type."-----\n".chunk_split($body, 64, "\n").'-----END '.$type."-----\n";
}

function cmx_alipay_url(array $order, \LiteBBS\Framework\Request $request): string
{
    if (cmx_setting('alipay_enabled', '0') !== '1') throw new RuntimeException('支付宝未启用');
    $appId = cmx_setting('alipay_app_id');
    $privateKey = cmx_pem(cmx_setting('alipay_private_key'), 'RSA PRIVATE KEY');
    $gateway = cmx_setting('alipay_gateway', 'https://openapi.alipay.com/gateway.do');
    if ($appId === '' || $privateKey === '' || !preg_match('~^https://~i', $gateway)) throw new RuntimeException('支付宝配置不完整（网关必须为 https）');
    $base = cmx_payment_base_url();
    $params = [
        'app_id'=>$appId,
        'method'=>'alipay.trade.page.pay',
        'format'=>'JSON',
        'charset'=>'utf-8',
        'sign_type'=>'RSA2',
        'timestamp'=>gmdate('Y-m-d H:i:s'),
        'version'=>'1.0',
        'notify_url'=>$base.'/shop/notify/alipay',
        'return_url'=>$base.'/shop/return/alipay',
        'biz_content'=>json_encode([
            'out_trade_no'=>(string)$order['order_no'],
            'product_code'=>'FAST_INSTANT_TRADE_PAY',
            'total_amount'=>cmx_money((int)$order['amount_cents']),
            'subject'=>(string)$order['subject'],
        ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
    ];
    ksort($params);
    $pairs = [];
    foreach ($params as $name=>$value) $pairs[] = $name.'='.$value;
    $content = implode('&', $pairs);
    $signature = '';
    if (!openssl_sign($content, $signature, $privateKey, OPENSSL_ALGO_SHA256)) throw new RuntimeException('支付宝签名失败');
    $params['sign'] = base64_encode($signature);
    return $gateway.'?'.http_build_query($params);
}

function cmx_verify_alipay(array $params): bool
{
    $publicKey = cmx_pem(cmx_setting('alipay_public_key'), 'PUBLIC KEY');
    if ($publicKey === '') return false;
    $sign = $params['sign'] ?? null;
    if (!is_string($sign) || $sign === '') return false;
    unset($params['sign'], $params['sign_type']);
    ksort($params);
    $pairs = [];
    foreach ($params as $name=>$value) {
        if (!is_scalar($value) || $value === '') continue;
        $pairs[] = $name.'='.$value;
    }
    $ok = openssl_verify(implode('&', $pairs), base64_decode($sign, true) ?: '', $publicKey, OPENSSL_ALGO_SHA256);
    return $ok === 1;
}

function cmx_external_redirect(string $url): \LiteBBS\Framework\Response
{
    $url = trim(str_replace(["\r", "\n"], '', $url));
    if (!preg_match('~^https://~i', $url)) throw new InvalidArgumentException('Invalid redirect target.');
    // 核心 CSP 的 form-action 'self' 会拦截表单 POST 后的跨域 303，
    // 这里返回 200 过渡页，用 meta refresh 完成导航（不受 form-action 约束）。
    $href = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $body = '<!doctype html><html lang="zh-CN"><head><meta charset="utf-8">'
        .'<meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">'
        .'<meta http-equiv="refresh" content="0;url='.$href.'">'
        .'<title>正在跳转支付</title></head><body>'
        .'<p>正在跳转到支付页面…</p>'
        .'<p><a href="'.$href.'" rel="noopener noreferrer">如果没有自动跳转，请点击这里继续</a></p>'
        .'</body></html>';
    return (new \LiteBBS\Framework\Response($body))
        ->header('Content-Type', 'text/html; charset=utf-8')
        ->header('Cache-Control', 'private, no-store');
}

// 收银台脚本用同源 fetch 提交支付表单（Accept: application/json），拿到
// 网关地址后由 location.assign 跳转，浏览器因此不会看到上面的过渡页。
function cmx_pay_redirect(string $url, \LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    $accept = (string)($request->server['HTTP_ACCEPT'] ?? ($request->headers['Accept'] ?? ''));
    if (str_contains($accept, 'application/json')) {
        return (new \LiteBBS\Framework\Response((string)json_encode(['ok'=>true, 'redirect'=>$url], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)))
            ->header('Content-Type', 'application/json; charset=utf-8')
            ->header('Cache-Control', 'private, no-store');
    }
    return cmx_external_redirect($url);
}

function cmx_callback_log(string $gateway, string $orderNo, string $tradeNo, string $status, string $message, array $payload): void
{
    try {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        CMX_Db::ensure();
        h('INSERT INTO cmx_callback_logs(gateway,order_no,trade_no,status,message,payload,ip_hash,created_at) VALUES(?,?,?,?,?,?,?,?)',
            [text_slice($gateway, 0, 16), text_slice($orderNo, 0, 40), text_slice($tradeNo, 0, 80), text_slice($status, 0, 16), text_slice($message, 0, 255), is_string($json) ? text_slice($json, 0, 4096) : '{}', hash('sha256', (string)request_client_ip()), gmdate('Y-m-d H:i:s')]);
    } catch (Throwable $error) {
        error_log('cmx callback log failed: '.$error->getMessage());
    }
}

function request_client_ip(): string
{
    $request = \LiteBBS\Framework\Request::fromGlobals();
    return (string)($request->server['REMOTE_ADDR'] ?? '');
}

/* ---------- download tokens ---------- */

function cmx_token_secret(): string
{
    $secret = CMX_Config::get('token_secret');
    if ($secret === '') $secret = (string)(load_config()['key'] ?? '');
    if ($secret === '') throw new RuntimeException('下载签名密钥未配置');
    return $secret;
}

function cmx_token_encode(array $payload): string
{
    $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) throw new RuntimeException('token payload invalid');
    $body = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    return $body.'.'.hash_hmac('sha256', $body, cmx_token_secret());
}

function cmx_token_decode(string $token): ?array
{
    $sep = strrpos($token, '.');
    if ($sep === false) return null;
    $body = substr($token, 0, $sep);
    $signature = substr($token, $sep + 1);
    if ($body === '' || !hash_equals(hash_hmac('sha256', $body, cmx_token_secret()), $signature)) return null;
    $json = base64_decode(strtr($body, '-_', '+/'), true);
    $data = is_string($json) ? json_decode($json, true) : null;
    if (!is_array($data)) return null;
    $expires = (int)($data['e'] ?? 0);
    if ($expires < time()) return null;
    return ['topic_id'=>(int)($data['t'] ?? 0), 'user_id'=>(int)($data['u'] ?? 0), 'expires'=>$expires];
}

function cmx_download_token(int $topicId, int $userId): string
{
    $ttl = max(60, min(3600, (int)cmx_setting('token_ttl', '600')));
    return cmx_token_encode(['t'=>$topicId, 'u'=>$userId, 'e'=>time() + $ttl]);
}

function cmx_download_url(int $topicId, int $userId): string
{
    return '/download/'.rawurlencode(cmx_download_token($topicId, $userId));
}

/* ---------- page rendering ---------- */

function cmx_render_page(string $title, string $body, bool $indexable = false): \LiteBBS\Framework\Response
{
    ob_start();
    page($title, $body, cmx_setting('shop_notice', '高质量资源社区'), $indexable);
    return new \LiteBBS\Framework\Response((string)ob_get_clean());
}

function cmx_shop_redirect(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    return (new \LiteBBS\Framework\Response('', 302))->header('Location', '/');
}

function cmx_shop_expects_json(\LiteBBS\Framework\Request $request): bool
{
    return str_contains(strtolower((string)($request->server['HTTP_ACCEPT'] ?? '')), 'application/json');
}

function cmx_shop_json(array $payload): \LiteBBS\Framework\Response
{
    return (new \LiteBBS\Framework\Response(''))->json($payload)->header('Cache-Control', 'private, no-store');
}

function cmx_shop_notice(\LiteBBS\Framework\Request $request, string $message, string $type, string $target): \LiteBBS\Framework\Response
{
    cmx_flash($message, $type);
    if (cmx_shop_expects_json($request)) return cmx_shop_json(['ok'=>false, 'message'=>$message, 'redirect'=>$target]);
    redirect($target);
}

function cmx_shop_open_pay(\LiteBBS\Framework\Request $request, array $user, array $order): \LiteBBS\Framework\Response
{
    if (!cmx_shop_expects_json($request)) {
        redirect('/shop/pay/'.rawurlencode((string)$order['order_no']));
    }
    $epayTypes = array_values(array_intersect(array_map('trim', explode(',', cmx_setting('epay_types', 'alipay,wxpay'))), ['alipay','wxpay']));
    $html = theme_extension_render_view('shop.paybox', [
        'viewer'=>$user,
        'order'=>$order,
        'wallet'=>cmx_wallet_cents((int)$user['id']),
        'epay_enabled'=>cmx_setting('epay_enabled', '0') === '1' && cmx_setting('epay_url') !== '' && cmx_setting('epay_pid') !== '',
        'epay_types'=>$epayTypes,
        'alipay_enabled'=>cmx_setting('alipay_enabled', '0') === '1' && cmx_setting('alipay_app_id') !== '',
    ]);
    return cmx_shop_json([
        'ok'=>true,
        'order_no'=>(string)$order['order_no'],
        'amount'=>cmx_price((int)$order['amount_cents']),
        'subject'=>(string)$order['subject'],
        'type'=>(string)$order['type'],
        'html'=>$html,
        'cashier_url'=>'/shop/pay/'.rawurlencode((string)$order['order_no']),
        'return_url'=>cmx_order_return_url($order),
    ]);
}

function cmx_page_vip(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    CMX_Db::ensure();
    $viewer = current_user();
    $html = theme_extension_render_view('shop.vip', [
        'viewer'=>$viewer,
        'vip_until'=>$viewer ? cmx_vip_until((int)$viewer['id']) : null,
        'plans'=>cmx_vip_plans(),
    ]);
    return cmx_render_page(cmx_setting('vip_name', 'VIP会员'), $html, true);
}

/* ---------- purchase actions ---------- */

function cmx_action_charge(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    require_post();
    $user = cmx_require_login('/me?tab=charge');
    limit_action('shop-order-create', 30, 300, 'user:'.(int)$user['id'], '下单过于频繁，请稍后再试。');
    $input = trim((string)($request->post['amount'] ?? ''));
    if ($input === '') $input = (string)($request->post['amount_preset'] ?? '');
    $amount = cmx_parse_money($input);
    if ($amount === null || $amount < 100 || $amount > 10000000) {
        return cmx_shop_notice($request, '充值金额需在 1.00 至 100000.00 之间。', 'error', '/me?tab=charge');
    }
    $pending = cmx_pending_order((int)$user['id'], 'charge', null, null);
    $order = ($pending !== null && (int)$pending['amount_cents'] === $amount) ? $pending : cmx_create_order((int)$user['id'], 'charge', $amount, '余额充值 '.cmx_money($amount));
    return cmx_shop_open_pay($request, $user, $order);
}

function cmx_action_buy_vip(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    require_post();
    $user = cmx_require_login('/vip');
    limit_action('shop-order-create', 30, 300, 'user:'.(int)$user['id'], '下单过于频繁，请稍后再试。');
    $plan = cmx_vip_plan((string)($request->post['plan'] ?? ''));
    if ($plan === null) {
        return cmx_shop_notice($request, '请选择有效的会员套餐。', 'error', '/vip');
    }
    $pending = cmx_pending_order((int)$user['id'], 'vip', null, (string)$plan['id']);
    // 套餐调价后旧待支付订单按旧价成交会少收钱，金额不一致则重新下单。
    if ($pending !== null && (int)$pending['amount_cents'] !== (int)$plan['price_cents']) $pending = null;
    $order = $pending ?? cmx_create_order((int)$user['id'], 'vip', (int)$plan['price_cents'], cmx_setting('vip_name', 'VIP会员').' · '.$plan['name'], null, (string)$plan['id']);
    return cmx_shop_open_pay($request, $user, $order);
}

function cmx_action_buy_topic(\LiteBBS\Framework\Request $request, array $params): \LiteBBS\Framework\Response
{
    require_post();
    $topicId = (int)($params['topicId'] ?? 0);
    $user = cmx_require_login('/t/'.$topicId);
    limit_action('shop-order-create', 30, 300, 'user:'.(int)$user['id'], '下单过于频繁，请稍后再试。');
    $topic = h('SELECT t.id,t.title,t.user_id,t.category_id,t.status,c.is_visible FROM topics t JOIN categories c ON c.id=t.category_id WHERE t.id=? AND t.status="normal" AND c.is_visible=1', [$topicId])->fetch();
    if (!$topic) fail(404, '主题不存在');
    $meta = cmx_topic_meta($topicId);
    if (!cmx_topic_paid($meta)) {
        return cmx_shop_notice($request, '该资源无需购买。', 'warn', '/t/'.$topicId);
    }
    if (cmx_can_access($topic, $meta, $user)) {
        return cmx_shop_notice($request, '你已拥有该资源的访问权限。', 'success', '/t/'.$topicId);
    }
    $pending = cmx_pending_order((int)$user['id'], 'topic', $topicId, null);
    if ($pending !== null && (int)$pending['amount_cents'] !== (int)$meta['price_cents']) $pending = null;
    $order = $pending ?? cmx_create_order((int)$user['id'], 'topic', (int)$meta['price_cents'], '购买资源：'.$topic['title'], $topicId);
    return cmx_shop_open_pay($request, $user, $order);
}

function cmx_page_cashier(\LiteBBS\Framework\Request $request, array $params): \LiteBBS\Framework\Response
{
    $user = cmx_require_login('/shop/pay/'.rawurlencode((string)($params['orderNo'] ?? '')));
    $order = cmx_order_find((string)$params['orderNo']);
    if (!$order || (int)$order['user_id'] !== (int)$user['id']) fail(404, '订单不存在');
    if ((string)$order['status'] === 'paid') redirect(cmx_order_return_url($order));
    if ((string)$order['status'] !== 'pending') {
        cmx_flash('该订单已关闭，请重新下单。', 'warn');
        redirect('/me?tab=orders');
    }
    $epayTypes = array_values(array_intersect(array_map('trim', explode(',', cmx_setting('epay_types', 'alipay,wxpay'))), ['alipay','wxpay']));
    $html = theme_extension_render_view('shop.cashier', [
        'viewer'=>$user,
        'order'=>$order,
        'wallet'=>cmx_wallet_cents((int)$user['id']),
        'epay_enabled'=>cmx_setting('epay_enabled', '0') === '1' && cmx_setting('epay_url') !== '' && cmx_setting('epay_pid') !== '',
        'epay_types'=>$epayTypes,
        'alipay_enabled'=>cmx_setting('alipay_enabled', '0') === '1' && cmx_setting('alipay_app_id') !== '',
    ]);
    return cmx_render_page('收银台', $html, false);
}

function cmx_page_order(\LiteBBS\Framework\Request $request, array $params): \LiteBBS\Framework\Response
{
    $user = cmx_require_login('/me?tab=orders');
    $order = cmx_order_find((string)$params['orderNo']);
    if (!$order || ((int)$order['user_id'] !== (int)$user['id'] && ($user['role'] ?? '') !== 'admin')) fail(404, '订单不存在');
    $html = theme_extension_render_view('shop.order', [
        'viewer'=>$user,
        'order'=>$order,
        'return_url'=>cmx_order_return_url($order),
    ]);
    return cmx_render_page('订单详情', $html, false);
}

function cmx_action_pay(\LiteBBS\Framework\Request $request, array $params): \LiteBBS\Framework\Response
{
    require_post();
    $user = cmx_require_login('/me?tab=orders');
    $orderNo = (string)($params['orderNo'] ?? '');
    $order = cmx_order_find($orderNo);
    if (!$order || (int)$order['user_id'] !== (int)$user['id']) fail(404, '订单不存在');
    if ((string)$order['status'] === 'paid') redirect(cmx_order_return_url($order));
    if ((string)$order['status'] !== 'pending') fail(409, '订单已关闭');
    $method = (string)($request->post['method'] ?? '');
    try {
        if ($method === 'balance') {
            if ((string)$order['type'] === 'charge') throw new RuntimeException('充值订单不能使用余额支付');
            if (cmx_wallet_cents((int)$user['id']) < (int)$order['amount_cents']) throw new CMX_InsufficientFunds('余额不足');
            if (!cmx_fulfill_order($orderNo, 'balance', 'BAL-'.$orderNo)) throw new RuntimeException('订单支付失败');
            invalidate('topic:'.(int)$order['topic_id']);
            cmx_flash('支付成功，订单已完成。');
            redirect(cmx_order_return_url($order));
        }
        if ($method === 'epay') {
            $channel = (string)($request->post['channel'] ?? 'alipay');
            return cmx_pay_redirect(cmx_epay_url($order, $channel, $request), $request);
        }
        if ($method === 'alipay') {
            return cmx_pay_redirect(cmx_alipay_url($order, $request), $request);
        }
        throw new RuntimeException('请选择支付方式');
    } catch (CMX_InsufficientFunds) {
        cmx_flash('余额不足，请先充值或选择在线支付。', 'error');
        redirect('/shop/pay/'.rawurlencode($orderNo));
    } catch (Throwable $error) {
        error_log('cmx pay failed order='.$orderNo.' error='.$error->getMessage());
        cmx_flash('支付发起失败：'.$error->getMessage(), 'error');
        redirect('/shop/pay/'.rawurlencode($orderNo));
    }
}

function cmx_action_cancel(\LiteBBS\Framework\Request $request, array $params): \LiteBBS\Framework\Response
{
    require_post();
    $user = cmx_require_login('/me?tab=orders');
    $orderNo = (string)($params['orderNo'] ?? '');
    $order = cmx_order_find($orderNo);
    if (!$order || (int)$order['user_id'] !== (int)$user['id']) fail(404, '订单不存在');
    if ((string)$order['status'] === 'pending') {
        h('UPDATE cmx_orders SET status="closed",updated_at=? WHERE id=? AND status="pending"', [gmdate('Y-m-d H:i:s'), (int)$order['id']]);
        cmx_flash('订单已关闭。');
    }
    redirect('/me?tab=orders');
}

/* ---------- payment callbacks ---------- */

function cmx_notify_epay(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    limit_action('pay-notify-epay', 300, 60, 'ip:'.hash('sha256', request_client_ip()));
    $params = array_merge($request->query, $request->post);
    $orderNo = (string)($params['out_trade_no'] ?? '');
    $tradeNo = (string)($params['trade_no'] ?? '');
    $key = (string)cmx_setting('epay_key');
    $pid = (string)cmx_setting('epay_pid');
    if ($key === '' || $pid === '') {
        cmx_callback_log('epay', $orderNo, $tradeNo, 'invalid', 'gateway credentials not configured', $params);
        return (new \LiteBBS\Framework\Response('fail'))->header('Content-Type', 'text/plain; charset=utf-8');
    }
    $sign = $params['sign'] ?? null;
    $gotPid = $params['pid'] ?? null;
    $signOk = is_string($sign) && hash_equals($sign, cmx_epay_sign($params, $key));
    if (!$signOk || !is_string($gotPid) || !hash_equals($pid, $gotPid)) {
        cmx_callback_log('epay', $orderNo, $tradeNo, 'invalid', 'signature or pid mismatch', $params);
        return (new \LiteBBS\Framework\Response('fail'))->header('Content-Type', 'text/plain; charset=utf-8');
    }
    if ((string)($params['trade_status'] ?? '') !== 'TRADE_SUCCESS') {
        cmx_callback_log('epay', $orderNo, $tradeNo, 'ignored', 'trade not success', $params);
        return (new \LiteBBS\Framework\Response('fail'))->header('Content-Type', 'text/plain; charset=utf-8');
    }
    $order = cmx_order_find($orderNo);
    $expected = $order ? cmx_money((int)$order['amount_cents']) : '';
    if (!$order || !isset($params['money']) || cmx_parse_money($params['money']) !== (int)$order['amount_cents']) {
        cmx_callback_log('epay', $orderNo, $tradeNo, 'amount', 'amount mismatch expected='.$expected, $params);
        return (new \LiteBBS\Framework\Response('fail'))->header('Content-Type', 'text/plain; charset=utf-8');
    }
    try {
        $ok = cmx_fulfill_order($orderNo, 'epay', $tradeNo, true);
        invalidate('topic:'.(int)$order['topic_id']);
        cmx_callback_log('epay', $orderNo, $tradeNo, $ok ? 'paid' : 'failed', $ok ? 'order fulfilled' : 'order not pending', $params);
        return (new \LiteBBS\Framework\Response($ok ? 'success' : 'fail'))->header('Content-Type', 'text/plain; charset=utf-8');
    } catch (Throwable $error) {
        cmx_callback_log('epay', $orderNo, $tradeNo, 'error', $error->getMessage(), $params);
        return (new \LiteBBS\Framework\Response('fail'))->header('Content-Type', 'text/plain; charset=utf-8');
    }
}

function cmx_notify_alipay(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    limit_action('pay-notify-alipay', 300, 60, 'ip:'.hash('sha256', request_client_ip()));
    $params = $request->post;
    $orderNo = (string)($params['out_trade_no'] ?? '');
    $tradeNo = (string)($params['trade_no'] ?? '');
    $appId = (string)cmx_setting('alipay_app_id');
    if ($appId === '' || (string)cmx_setting('alipay_public_key') === '') {
        cmx_callback_log('alipay', $orderNo, $tradeNo, 'invalid', 'gateway credentials not configured', $params);
        return new \LiteBBS\Framework\Response('fail');
    }
    $gotAppId = $params['app_id'] ?? null;
    if (!cmx_verify_alipay($params) || !is_string($gotAppId) || !hash_equals($appId, $gotAppId)) {
        cmx_callback_log('alipay', $orderNo, $tradeNo, 'invalid', 'signature or app_id mismatch', $params);
        return new \LiteBBS\Framework\Response('fail');
    }
    $status = (string)($params['trade_status'] ?? '');
    if (!in_array($status, ['TRADE_SUCCESS','TRADE_FINISHED'], true)) {
        cmx_callback_log('alipay', $orderNo, $tradeNo, 'ignored', 'trade not success', $params);
        return new \LiteBBS\Framework\Response('success');
    }
    $order = cmx_order_find($orderNo);
    if (!$order || cmx_parse_money($params['total_amount'] ?? '') !== (int)$order['amount_cents']) {
        cmx_callback_log('alipay', $orderNo, $tradeNo, 'amount', 'amount mismatch', $params);
        return new \LiteBBS\Framework\Response('fail');
    }
    try {
        $ok = cmx_fulfill_order($orderNo, 'alipay', $tradeNo, true);
        invalidate('topic:'.(int)$order['topic_id']);
        cmx_callback_log('alipay', $orderNo, $tradeNo, $ok ? 'paid' : 'failed', $ok ? 'order fulfilled' : 'order not pending', $params);
        return new \LiteBBS\Framework\Response($ok ? 'success' : 'fail');
    } catch (Throwable $error) {
        cmx_callback_log('alipay', $orderNo, $tradeNo, 'error', $error->getMessage(), $params);
        return new \LiteBBS\Framework\Response('fail');
    }
}

function cmx_return_epay(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    $order = cmx_order_find((string)($request->query['out_trade_no'] ?? ''));
    redirect($order ? cmx_order_return_url($order) : '/me?tab=orders');
}

function cmx_return_alipay(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    $order = cmx_order_find((string)($request->query['out_trade_no'] ?? ''));
    redirect($order ? cmx_order_return_url($order) : '/me?tab=orders');
}

/* ---------- downloads ---------- */

function cmx_can_download(array $topic, array $meta, ?array $viewer): bool
{
    $free = (string)$meta['pay_mode'] === 'free' && (int)$meta['price_cents'] <= 0;
    if ($free) {
        if ($viewer) return true;
        return cmx_setting('download_require_login', '1') !== '1';
    }
    return cmx_can_access($topic, $meta, $viewer);
}

function cmx_download_limit(?array $viewer): int
{
    $vip = $viewer && cmx_is_vip((int)$viewer['id']);
    return max(1, min(1000, (int)cmx_setting($vip ? 'vip_download_daily_limit' : 'download_daily_limit', $vip ? '50' : '10')));
}

function cmx_download_dispatch(\LiteBBS\Framework\Request $request, array $params): \LiteBBS\Framework\Response
{
    $data = cmx_token_decode((string)($params['token'] ?? ''));
    if ($data === null) fail(404, '下载链接无效或已过期');
    $topic = h('SELECT t.id,t.title,t.user_id,t.category_id,t.status,c.is_visible FROM topics t JOIN categories c ON c.id=t.category_id WHERE t.id=? AND t.status="normal" AND c.is_visible=1', [$data['topic_id']])->fetch();
    if (!$topic) fail(404, '资源不存在');
    $viewer = current_user();
    if ($data['user_id'] > 0 && (!$viewer || (int)$viewer['id'] !== $data['user_id'])) fail(403, '下载身份已失效，请重新获取链接');
    $meta = cmx_topic_meta((int)$topic['id']);
    if (!cmx_can_download($topic, $meta, $viewer)) {
        if (!$viewer) redirect(cmx_login_url('/t/'.(int)$topic['id']));
        fail(403, '你还没有该资源的下载权限');
    }
    $url = trim((string)$meta['download_url']);
    if ($url === '') fail(404, '该资源暂未填写下载地址');
    $since = gmdate('Y-m-d 00:00:00');
    $userId = $viewer ? (int)$viewer['id'] : 0;
    $ipHash = hash('sha256', (string)($request->server['REMOTE_ADDR'] ?? ''));
    $count = $userId > 0
        ? (int)h('SELECT COUNT(*) FROM cmx_download_logs WHERE user_id=? AND created_at>=?', [$userId, $since])->fetchColumn()
        : (int)h('SELECT COUNT(*) FROM cmx_download_logs WHERE ip_hash=? AND created_at>=?', [$ipHash, $since])->fetchColumn();
    if ($count >= cmx_download_limit($viewer)) fail(429, '今日下载次数已达上限，请明天再试或升级会员');
    h('INSERT INTO cmx_download_logs(user_id,topic_id,ip_hash,created_at) VALUES(?,?,?,?)', [$userId > 0 ? $userId : null, (int)$topic['id'], $ipHash, gmdate('Y-m-d H:i:s')]);
    $external = trim(str_replace(["\r", "\n"], '', $url));
    if (preg_match('~^https?://~i', $external)) {
        // Downloads are GET navigations, so a direct Location redirect is not
        // subject to CSP form-action (which only constrains form submissions).
        return (new \LiteBBS\Framework\Response('', 302))
            ->header('Location', $external)
            ->header('Cache-Control', 'private, no-store');
    }
    // Only same-host paths: reject "//host" and "/\host", which browsers
    // resolve as protocol-relative absolute URLs.
    if (preg_match('~^/(?![/\\\\])~', $external)) redirect($external);
    fail(404, '下载地址无效');
}

/* ---------- coupons ---------- */

function cmx_action_redeem_coupon(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    require_post();
    $user = cmx_require_login('/me?tab=charge&mode=coupon');
    limit_action('coupon-redeem', 12, 300, 'user:'.(int)$user['id'], '卡密尝试过于频繁，请稍后再试。');
    limit_action('coupon-redeem', 40, 300, 'ip:'.request_client_ip(), '卡密尝试过于频繁，请稍后再试。');
    $code = strtoupper(trim((string)($request->post['code'] ?? '')));
    if (!preg_match('/^[A-Z0-9-]{4,64}$/D', $code)) {
        cmx_flash('卡密格式无效。', 'error');
        redirect('/me?tab=charge&mode=coupon');
    }
    try {
        $message = \LiteBBS\Application\transaction_manager()->run(static function () use ($code, $user): string {
            $coupon = h('SELECT * FROM cmx_coupons WHERE code=? FOR UPDATE', [$code])->fetch();
            if (!$coupon || (string)$coupon['status'] !== 'unused') throw new RuntimeException('卡密不存在或已被使用');
            if ($coupon['expires_at'] !== null && (string)$coupon['expires_at'] < gmdate('Y-m-d H:i:s')) throw new RuntimeException('卡密已过期');
            $now = gmdate('Y-m-d H:i:s');
            $claimed = h('UPDATE cmx_coupons SET status="used",used_by=?,used_at=? WHERE id=? AND status="unused"', [(int)$user['id'], $now, (int)$coupon['id']]);
            if ($claimed->rowCount() !== 1) throw new RuntimeException('卡密不存在或已被使用');
            if ((string)$coupon['kind'] === 'balance') {
                cmx_wallet_apply((int)$user['id'], (int)$coupon['value_cents'], '卡密兑换', 'coupon', (int)$coupon['id'], 'coupon:'.$coupon['id']);
                return '兑换成功，余额已到账。';
            }
            cmx_vip_extend((int)$user['id'], (int)$coupon['days'], 'coupon', 'coupon');
            return '兑换成功，VIP 时长已增加 '.(int)$coupon['days'].' 天。';
        });
        cmx_flash($message);
    } catch (Throwable $error) {
        cmx_flash($error->getMessage(), 'error');
    }
    redirect('/me?tab=charge&mode=coupon');
}

/* ---------- shortcodes ---------- */

function cmx_icon(string $name, int $size = 24): string
{
    $paths = [
        'lock' => '<rect x="4.5" y="10.5" width="15" height="10" rx="2.6"/><path d="M8 10.5V7.7a4 4 0 0 1 8 0v2.8"/>',
        'download' => '<path d="M12 4.5v10.5"/><path d="m7.5 10.5 4.5 4.5 4.5-4.5"/><path d="M5 19.5h14"/>',
        'check' => '<path d="m5 12.8 4.4 4.4L19 7.6"/>',
        'vip' => '<path d="m12 4 2.2 5 5.3.5-4 3.6 1.2 5.2L12 15.6l-4.7 2.7 1.2-5.2-4-3.6 5.3-.5Z"/>',
        'file' => '<path d="M13.5 3.5H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9Z"/><path d="M13.5 3.5V9H19"/><path d="M9 13h6"/><path d="M9 16.5h4"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="'.$size.'" height="'.$size.'" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name] ?? $paths['file']).'</svg>';
}

final class CMX_Shortcode
{
    public static function render(string $html, array $ctx): string
    {
        if ($html === '' || !str_contains($html, '[')) return $html;
        $html = preg_replace_callback('~\[wm_login\](.*?)\[/wm_login\]~s', static function (array $m) use ($ctx): string {
            return !empty($ctx['viewer']) ? self::render($m[1], $ctx) : self::locked('登录后可见', $ctx);
        }, $html) ?? $html;
        $html = preg_replace_callback('~\[wm_reply\](.*?)\[/wm_reply\]~s', static function (array $m) use ($ctx): string {
            return !empty($ctx['replied']) ? self::render($m[1], $ctx) : self::locked('回复后可见', $ctx);
        }, $html) ?? $html;
        $html = preg_replace_callback('~\[rihide\](.*?)\[/rihide\]~s', static function (array $m) use ($ctx): string {
            return !empty($ctx['entitled'])
                ? self::render($m[1], $ctx)
                : self::locked('该资源内容需要购买后查看', $ctx, '购买资源或开通会员后，正文内容将自动显示。');
        }, $html) ?? $html;
        $html = preg_replace_callback('~\[wm_collapse(?:\s+title=(["\']|&quot;|&#0?39;)(.*?)\1)?\s*\](.*?)\[/wm_collapse\]~s', static function (array $m) use ($ctx): string {
            $title = isset($m[2]) && $m[2] !== '' ? html_entity_decode($m[2], ENT_QUOTES|ENT_HTML5, 'UTF-8') : '点击展开';
            return '<details class="cmx-collapse"><summary>'.e($title).'</summary><div class="cmx-collapse-body">'.self::render($m[3], $ctx).'</div></details>';
        }, $html) ?? $html;
        $html = preg_replace_callback('~\[wm_tabgroup\](.*?)\[/wm_tabgroup\]~s', static function (array $m) use ($ctx): string {
            if (!preg_match_all('~\[wm_tab(?:\s+title=(["\']|&quot;|&#0?39;)(.*?)\1)?\s*\](.*?)\[/wm_tab\]~s', $m[1], $tabs, PREG_SET_ORDER)) return self::render($m[1], $ctx);
            $nav = '<div class="cmx-tabs" role="tablist">';
            $panels = '';
            foreach ($tabs as $index=>$tab) {
                $title = isset($tab[2]) && $tab[2] !== '' ? html_entity_decode($tab[2], ENT_QUOTES|ENT_HTML5, 'UTF-8') : '标签'.($index + 1);
                $active = $index === 0 ? ' active' : '';
                $nav .= '<button type="button" class="cmx-tab'.$active.'" data-cmx-tab="'.($index + 1).'">'.e($title).'</button>';
                $panels .= '<div class="cmx-tab-panel'.$active.'" data-cmx-panel="'.($index + 1).'">'.self::render($tab[3], $ctx).'</div>';
            }
            return $nav.'</div>'.$panels;
        }, $html) ?? $html;
        foreach (['tips'=>'提示', 'notice'=>'公告', 'warn'=>'注意', 'error'=>'警告'] as $kind=>$label) {
            $html = preg_replace_callback('~\[wm_'.$kind.'\](.*?)\[/wm_'.$kind.'\]~s', static function (array $m) use ($ctx, $kind): string {
                return '<div class="cmx-note is-'.$kind.'"><strong>'.e(match($kind){'tips'=>'提示','notice'=>'公告','warn'=>'注意',default=>'警告'}).'</strong><div>'.self::render($m[1], $ctx).'</div></div>';
            }, $html) ?? $html;
        }
        foreach (['red'=>'红边提示', 'yellow'=>'黄边提示', 'blue'=>'蓝边提示', 'green'=>'绿边提示'] as $kind=>$label) {
            $html = preg_replace_callback('~\[wm_'.$kind.'\](.*?)\[/wm_'.$kind.'\]~s', static function (array $m) use ($ctx, $kind): string {
                return '<div class="cmx-box is-'.$kind.'">'.self::render($m[1], $ctx).'</div>';
            }, $html) ?? $html;
        }
        $html = preg_replace_callback('~\[wm_xuk\](.*?)\[/wm_xuk\]~s', static function (array $m) use ($ctx): string {
            return '<div class="cmx-box is-xuk">'.self::render($m[1], $ctx).'</div>';
        }, $html) ?? $html;
        $html = preg_replace_callback('~\[wm_kuang(?:\s+title=(["\']|&quot;|&#0?39;)(.*?)\1)?\s*\](.*?)\[/wm_kuang\]~s', static function (array $m) use ($ctx): string {
            $title = isset($m[2]) && $m[2] !== '' ? html_entity_decode($m[2], ENT_QUOTES|ENT_HTML5, 'UTF-8') : '';
            return '<div class="cmx-box is-kuang">'.($title !== '' ? '<span class="cmx-box-title">'.e($title).'</span>' : '').'<div>'.self::render($m[3], $ctx).'</div></div>';
        }, $html) ?? $html;
        $html = preg_replace_callback('~\[wm_toggle_box\](.*?)\[/wm_toggle_box\]~s', static function (array $m) use ($ctx): string {
            if (!preg_match_all('~\[wm_toggle_item\s+([^\]]*)\](.*?)\[/wm_toggle_item\]~s', $m[1], $items, PREG_SET_ORDER)) return self::render($m[1], $ctx);
            $out = '<div class="cmx-toggle-box">';
            foreach ($items as $item) {
                $title = '';
                $active = false;
                if (preg_match('~title=(["\']|&quot;|&#0?39;)(.*?)\1~', $item[1], $t)) $title = html_entity_decode($t[2], ENT_QUOTES|ENT_HTML5, 'UTF-8');
                if (preg_match('~active=(["\']|&quot;|&#0?39;)(.*?)\1~', $item[1], $a)) $active = $a[2] === 'true';
                $out .= '<details class="cmx-toggle-item"'.($active ? ' open' : '').'><summary>'.e($title !== '' ? $title : '详情').'</summary><div class="cmx-toggle-body">'.self::render($item[2], $ctx).'</div></details>';
            }
            return $out.'</div>';
        }, $html) ?? $html;
        $html = preg_replace_callback('~\[wm_wpbutton\s+([^\]]*)\](.*?)\[/wm_wpbutton\]~s', static function (array $m) use ($ctx): string {
            $attrs = [];
            if (preg_match_all('~([a-z]+)=(["\']|&quot;|&#0?39;)(.*?)\2~s', $m[1], $pairs, PREG_SET_ORDER)) {
                foreach ($pairs as $pair) $attrs[strtolower($pair[1])] = html_entity_decode($pair[3], ENT_QUOTES|ENT_HTML5, 'UTF-8');
            }
            $link = (string)($attrs['link'] ?? '#');
            if (!preg_match('~^(?:#|/|https?://)~i', $link)) $link = '#';
            $variation = preg_replace('/[^a-z]/', '', strtolower((string)($attrs['variation'] ?? 'primary'))) ?: 'primary';
            $size = (string)($attrs['size'] ?? '') === 'large' ? ' is-large' : '';
            $align = preg_replace('/[^a-z]/', '', strtolower((string)($attrs['align'] ?? '')));
            $target = (string)($attrs['target'] ?? '') === 'blank' ? ' target="_blank" rel="noopener"' : '';
            return '<a class="cmx-btn is-'.e($variation).$size.($align !== '' ? ' cmx-align-'.e($align) : '').'" href="'.e($link).'"'.$target.'>'.self::render($m[2], $ctx).'</a>';
        }, $html) ?? $html;
        $html = preg_replace_callback('~\[wm_embed_post\s+ids=(["\']|&quot;|&#0?39;)([0-9,\s]+)\1\]~', static function (array $m): string {
            $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', $m[2]))))), 0, 12);
            if (!$ids) return '';
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $rows = h('SELECT t.id,t.title,t.view_count,t.created_at,c.title category,u.username FROM topics t JOIN categories c ON c.id=t.category_id JOIN users u ON u.id=t.user_id WHERE t.id IN ('.$placeholders.') AND t.status="normal" AND c.is_visible=1', $ids)->fetchAll();
            $map = [];
            foreach ($rows as $row) $map[(int)$row['id']] = $row;
            $out = '<div class="cmx-embed-cards">';
            foreach ($ids as $id) {
                if (!isset($map[$id])) continue;
                $row = $map[$id];
                $out .= '<a class="cmx-embed-card" href="/t/'.$id.'"><span class="cmx-embed-cat">'.e((string)$row['category']).'</span><strong>'.e((string)$row['title']).'</strong><small>'.e((string)$row['username']).' · '.(int)$row['view_count'].' 阅读</small></a>';
            }
            return $out.'</div>';
        }, $html) ?? $html;
        $html = preg_replace_callback('~\[wm_button\s+([^\]]*)\](.*?)\[/wm_button\]~s', static function (array $m) use ($ctx): string {
            $href = '/';
            $style = 'primary';
            if (preg_match('~href=(["\']|&quot;|&#0?39;)(.*?)\1~', $m[1], $h)) $href = html_entity_decode($h[2], ENT_QUOTES|ENT_HTML5, 'UTF-8');
            if (preg_match('~style=(["\']|&quot;|&#0?39;)(.*?)\1~', $m[1], $s)) $style = preg_replace('/[^a-z-]/', '', $s[2]) ?: 'primary';
            if (!preg_match('~^(?:/|https?://)~i', $href)) $href = '/';
            return '<a class="cmx-btn is-'.e($style).'" href="'.e($href).'">'.self::render($m[2], $ctx).'</a>';
        }, $html) ?? $html;
        $html = preg_replace_callback('~\[wm_embed_post\s+id=(["\']|&quot;|&#0?39;)([0-9]+)\1\]~', static function (array $m): string {
            static $cache = [];
            $id = (int)$m[2];
            if (!isset($cache[$id])) {
                $row = h('SELECT t.id,t.title,c.is_visible,u.username FROM topics t JOIN categories c ON c.id=t.category_id JOIN users u ON u.id=t.user_id WHERE t.id=? AND t.status="normal" AND c.is_visible=1', [$id])->fetch();
                $cache[$id] = is_array($row) ? '<a class="cmx-embed-post" href="/t/'.(int)$row['id'].'"><strong>'.e($row['title']).'</strong><span>'.e($row['username']).'</span></a>' : '';
            }
            return $cache[$id];
        }, $html) ?? $html;
        return $html;
    }

    public static function locked(string $reason, array $ctx, string $hint = '', string $variant = ''): string
    {
        if ($hint === '') {
            $hint = match (true) {
                str_contains($reason, '登录') => '登录后即可查看隐藏内容。',
                str_contains($reason, '回复') => '参与回复后即可查看隐藏内容。',
                default => '购买或开通会员后即可查看隐藏内容。',
            };
        }
        return '<div class="cmx-locked is-inline'.($variant !== '' ? ' '.$variant : '').'"><span class="cmx-locked-icon" aria-hidden="true">'.cmx_icon('lock', 22).'</span><div><strong>'.e($reason).'</strong><p>'.e($hint).'</p></div></div>';
    }
}

function cmx_post_body(array $post, array $topic, ?array $viewer, array $meta): string
{
    $body = (string)($post['body_html'] ?? '');
    $entitled = cmx_can_access($topic, $meta, $viewer);
    return cmx_content_image_dimensions(CMX_Shortcode::render($body, [
        'topic'=>$topic,
        'viewer'=>$viewer,
        'meta'=>$meta,
        'entitled'=>$entitled,
        'replied'=>$viewer && str_contains($body, '[wm_reply]') ? cmx_replied((int)$topic['id'], (int)$viewer['id']) : false,
    ]));
}

function cmx_shortcode_preview(string $html, array $context = []): string
{
    // The writer previews what readers get, with permission gates rendered as
    // granted so the wrapped markup stays visible while composing.
    return cmx_content_image_dimensions(CMX_Shortcode::render($html, [
        'viewer' => $context['viewer'] ?? null,
        'entitled' => true,
        'replied' => true,
    ]));
}

// DevTools flags lazy images whose box starts at 0x0. Local uploads get exact
// dimensions so they stay lazy; remote images cannot be measured without
// fetching them server-side, so those load eagerly instead of lazy-loading.
function cmx_content_image_dimensions(string $html): string
{
    if (stripos($html, '<img') === false) return $html;
    $root = realpath(__DIR__."/../..");
    return preg_replace_callback('~<img\b[^>]*>~i', static function (array $match) use ($root): string {
        static $sizes = [];
        $tag = $match[0];
        preg_match_all('~([a-zA-Z_:][-a-zA-Z0-9_:.]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~', $tag, $found, PREG_SET_ORDER);
        $values = [];
        foreach ($found as $attr) {
            $value = ($attr[2] ?? '') !== '' ? $attr[2] : ((($attr[3] ?? '') !== '') ? $attr[3] : ($attr[4] ?? ''));
            $values[strtolower($attr[1])] = $value;
        }
        if (isset($values['width']) || isset($values['height'])) return $tag;
        $size = cmx_content_image_size((string)($values['src'] ?? ''), $root, $sizes);
        if ($size !== null) {
            $close = str_ends_with($tag, '/>') ? '/>' : '>';
            return substr($tag, 0, -strlen($close)).' width="'.$size[0].'" height="'.$size[1].'"'.$close;
        }
        return preg_replace('~\s+loading\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $tag) ?? $tag;
    }, $html) ?? $html;
}

function cmx_content_image_size(string $src, string|false $root, array &$sizes): ?array
{
    $src = html_entity_decode(trim($src), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($src === '' || $root === false) return null;
    if ($src[0] === '/' && !str_starts_with($src, '//')) {
        $path = $src;
    } else {
        $parts = parse_url($src);
        if (!is_array($parts) || !isset($parts['host'])) return null;
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        if ($scheme !== '' && $scheme !== 'http' && $scheme !== 'https') return null;
        static $siteHost = null;
        if ($siteHost === null) {
            $siteUrl = (string)(load_config()['url'] ?? '');
            $siteHost = strtolower((string)(parse_url($siteUrl, PHP_URL_HOST) ?? ''));
        }
        if ($siteHost === '' || strtolower((string)$parts['host']) !== $siteHost) return null;
        $path = (string)($parts['path'] ?? '');
    }
    $path = rawurldecode($path);
    if ($path === '' || str_contains($path, "\0") || preg_match('~(?:^|/)\.\.(?:/|$)~', $path)) return null;
    $file = $root.$path;
    if (!is_file($file)) return null;
    $real = realpath($file);
    if ($real === false || !str_starts_with($real, $root.DIRECTORY_SEPARATOR)) return null;
    if (array_key_exists($real, $sizes)) return $sizes[$real];
    $size = @getimagesize($real);
    return $sizes[$real] = is_array($size) && (int)$size[0] > 0 && (int)$size[1] > 0 ? [(int)$size[0], (int)$size[1]] : null;
}

function cmx_can_view_download(array $topic, array $meta, ?array $viewer): bool
{
    return cmx_can_download($topic, $meta, $viewer);
}

function cmx_topic_access_panel(array $topic, array $meta, ?array $viewer): string
{
    $paid = cmx_topic_paid($meta);
    $url = trim((string)$meta['download_url']);
    if (!$paid && $url === '') return '';
    $topicId = (int)($topic['id'] ?? 0);
    $access = cmx_can_access($topic, $meta, $viewer);
    $download = $url !== '' && cmx_can_download($topic, $meta, $viewer);
    $isVip = (string)$meta['pay_mode'] === 'vip';
    $vipName = (string)cmx_setting('vip_name', 'VIP会员');
    $state = $access ? 'owned' : ($isVip ? 'vip' : ($paid ? 'paid' : 'free'));
    $icon = match ($state) {
        'owned' => cmx_icon('check'),
        'vip' => cmx_icon('vip'),
        'paid' => cmx_icon('lock'),
        default => cmx_icon('download'),
    };
    $title = $isVip ? $vipName.'专享资源' : ($paid ? '付费资源' : '免费资源');
    $note = $access ? '你已获得该资源的访问权限。'
        : ($download ? '可直接获取下载地址。'
        : ($isVip ? '开通'.$vipName.'后即可获取下载地址并查看付费正文片段。'
        : ($paid ? '购买后即可获取下载地址并查看付费正文片段。' : '登录后即可获取下载地址。')));
    $flag = $access ? '<span class="cmx-resource-flag">'.cmx_icon('check', 12).'已解锁</span>' : '';

    $downloadHtml = '';
    $tokenUrl = '';
    if ($download) {
        $tokenUrl = cmx_download_url($topicId, $viewer ? (int)$viewer['id'] : 0);
        $password = (string)$meta['download_password'];
        $noteText = trim((string)$meta['download_note']);
        $downloadHtml = '<div class="cmx-resource-download">';
        if ($password !== '') {
            $downloadHtml .= '<div class="cmx-download-row"><span class="cmx-download-label">提取密码</span><code>'.e($password).'</code><button type="button" class="cmx-copy-btn" data-cmx-copy="'.e($password).'">复制</button></div>';
        }
        $hint = '链接短时有效，请勿分享给他人。';
        if ($noteText !== '') $hint .= "\n".$noteText;
        $downloadHtml .= '<p class="cmx-download-hint">'.nl2br(e($hint)).'</p></div>';
    }

    $action = '';
    if ($download) {
        $action = '<a class="cmx-btn is-primary" href="'.e($tokenUrl).'" rel="nofollow">'.cmx_icon('download', 18).'立即下载</a>';
    } elseif (!$access && !is_array($viewer)) {
        $action = '<a class="cmx-btn is-primary" href="'.e(cmx_login_url('/t/'.$topicId)).'">登录后下载</a>';
    } elseif (!$access && $isVip) {
        $action = '<a class="cmx-btn is-primary" href="/vip">开通'.e($vipName).'</a>';
    } elseif (!$access && $paid) {
        $action = '<form method="post" action="/shop/topic/'.$topicId.'/buy" data-cmx-pay><input type="hidden" name="csrf" value="'.e(csrf()).'"><button class="cmx-btn is-primary" type="submit">立即购买</button></form>';
    }
    $price = $paid && !$isVip && !$access ? '<span class="cmx-resource-price"><small>售价</small><strong>'.e(cmx_price((int)$meta['price_cents'])).'</strong></span>' : '';
    $actionHtml = ($price.$action) !== '' ? '<div class="cmx-resource-action">'.$price.$action.'</div>' : '';

    return '<section class="cmx-resource-panel is-'.$state.'"><div class="cmx-access-main"><div class="cmx-resource-top"><span class="cmx-resource-icon" aria-hidden="true">'.$icon.'</span><div class="cmx-resource-info"><h2>'.e($title).$flag.'</h2><p>'.e($note).'</p></div></div>'.$downloadHtml.'</div>'.$actionHtml.'</section>';
}

/* ---------- member center tabs ---------- */

function cmx_member_orders(array $user): string
{
    $rows = h('SELECT * FROM cmx_orders WHERE user_id=? ORDER BY id DESC LIMIT 60', [(int)$user['id']])->fetchAll();
    $html = '<h2>我的订单</h2><div class="cmx-member-actions"><a class="cmx-btn is-primary" href="/me?tab=charge">余额充值</a><a class="cmx-btn" href="/me?tab=vip">开通会员</a></div><div class="cmx-order-list">';
    if (!$rows) $html .= '<p class="cmx-empty">暂无订单。在文章页购买资源或开通会员后，订单会显示在这里。</p>';
    foreach ($rows as $order) {
        $status = (string)$order['status'];
        $badge = $status === 'paid' ? 'is-ok' : ($status === 'pending' ? 'is-wait' : 'is-muted');
        $html .= '<article class="cmx-order-row"><div class="cmx-order-main"><span class="cmx-order-type">'.e(match((string)$order['type']){'charge'=>'充值','vip'=>'会员',default=>'资源'}).'</span><strong>'.e((string)$order['subject']).'</strong><small>'.e((string)$order['order_no']).' · '.e(substr((string)$order['created_at'], 0, 16)).'</small></div><div class="cmx-order-side"><span class="cmx-status '.$badge.'">'.e(cmx_order_status_label($status)).'</span><strong>'.e(cmx_price((int)$order['amount_cents'])).'</strong><div class="cmx-order-actions"><a href="'.e(cmx_order_url($order)).'">详情</a>'.($status === 'pending' ? '<a class="cmx-btn is-small is-primary" href="/shop/pay/'.rawurlencode((string)$order['order_no']).'">支付</a>' : '').'</div></div></article>';
    }
    return $html.'</div>'.cmx_member_purchases($user);
}

function cmx_member_charge(array $user): string
{
    $presets = array_values(array_filter(array_map('trim', explode(',', cmx_setting('recharge_presets', '10,30,50,100,200,500')))));
    $wallet = cmx_wallet_cents((int)$user['id']);
    $couponMode = ($_GET['mode'] ?? '') === 'coupon';
    $html = '<h2>余额充值</h2><div class="cmx-wallet-hero"><span>当前余额</span><strong>'.e(cmx_price($wallet)).'</strong><small>余额可用于购买资源与开通会员</small></div>';
    $online = '<form class="cmx-form" method="post" action="/shop/charge" data-cmx-pay><input type="hidden" name="csrf" value="'.e(csrf()).'"><label>选择金额</label><div class="cmx-amount-grid">';
    $validPresets = [];
    foreach ($presets as $preset) {
        $cents = cmx_parse_money($preset);
        if ($cents !== null && $cents >= 100) $validPresets[$preset] = $cents;
    }
    $selectedPreset = null;
    foreach ($validPresets as $preset => $cents) {
        if ($cents === 5000) { $selectedPreset = (string)$preset; break; }
    }
    if ($selectedPreset === null && $validPresets) $selectedPreset = (string)array_key_first($validPresets);
    foreach ($validPresets as $preset => $cents) {
        $preset = (string)$preset;
        $online .= '<label class="cmx-amount-option"><input type="radio" name="amount_preset" value="'.e($preset).'"'.($preset === $selectedPreset ? ' checked' : '').'><span>'.e(cmx_price($cents)).'</span></label>';
    }
    $online .= '</div><label>自定义金额<input class="cmx-input" type="text" name="amount" inputmode="decimal" placeholder="最低 1.00" pattern="^\d{1,9}(\.\d{1,2})?$"></label><button class="cmx-btn is-primary is-wide" type="submit">去支付</button><p class="cmx-form-note">支持余额、易支付与支付宝官方通道，到账后可在余额明细查看。</p></form>';
    $html .= '<div class="cmx-charge-switch">'
        .'<input class="cmx-charge-radio" type="radio" name="cmx_charge_mode" id="cmx-charge-online"'.($couponMode ? '' : ' checked').'>'
        .'<input class="cmx-charge-radio" type="radio" name="cmx_charge_mode" id="cmx-charge-coupon"'.($couponMode ? ' checked' : '').'>'
        .'<div class="cmx-charge-tabs"><label for="cmx-charge-online">在线充值</label><label for="cmx-charge-coupon">卡密充值</label></div>'
        .'<div class="cmx-charge-panel is-online">'.$online.'</div>'
        .'<div class="cmx-charge-panel is-coupon">'.cmx_member_coupons($user).'</div>'
        .'</div>';
    return $html.cmx_member_balance($user);
}

function cmx_member_vip(array $user): string
{
    $until = cmx_vip_until((int)$user['id']);
    $html = '<h2>'.e(cmx_setting('vip_name', 'VIP会员')).'</h2><div class="cmx-vip-status">';
    $html .= $until ? '<span class="cmx-vip-badge">VIP 生效中</span><strong>有效期至 '.e(substr($until, 0, 16)).'</strong>' : '<span class="cmx-vip-badge is-off">尚未开通</span><strong>开通后全站付费资源免费下载</strong>';
    $html .= '</div><div class="cmx-plan-grid">';
    foreach (cmx_vip_plans() as $plan) {
        $html .= '<form class="cmx-plan-card" method="post" action="/shop/vip/buy" data-cmx-pay><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="plan" value="'.e($plan['id']).'"><span class="cmx-plan-name">'.e($plan['name']).'</span><strong>'.e(cmx_price((int)$plan['price_cents'])).'</strong><small>'.(int)$plan['days'].' 天会员权益</small><button class="cmx-btn is-primary" type="submit">立即开通</button></form>';
    }
    if (!cmx_vip_plans()) $html .= '<p class="cmx-empty">管理员尚未配置会员套餐。</p>';
    return $html.'</div>';
}

function cmx_member_balance(array $user): string
{
    $rows = h('SELECT * FROM cmx_wallet_logs WHERE user_id=? ORDER BY id DESC LIMIT 60', [(int)$user['id']])->fetchAll();
    $html = '<h3 class="cmx-member-subtitle">余额明细</h3><div class="cmx-simple-list">';
    if (!$rows) $html .= '<p class="cmx-empty">暂无余额变动记录。</p>';
    foreach ($rows as $row) {
        $delta = (int)$row['delta_cents'];
        $html .= '<div class="cmx-simple-row"><span>'.e((string)$row['reason']).'</span><time>'.e(substr((string)$row['created_at'], 0, 16)).'</time><strong class="'.($delta >= 0 ? 'is-plus' : 'is-minus').'">'.($delta >= 0 ? '+' : '-').e(cmx_money(abs($delta))).'</strong></div>';
    }
    return $html.'</div>';
}

function cmx_member_coupons(array $user): string
{
    $rows = h('SELECT code,kind,value_cents,days,used_at FROM cmx_coupons WHERE used_by=? ORDER BY used_at DESC LIMIT 60', [(int)$user['id']])->fetchAll();
    $html = '<form class="cmx-form" method="post" action="/shop/coupons/redeem"><input type="hidden" name="csrf" value="'.e(csrf()).'"><label>卡密<textarea class="cmx-input" name="code" rows="3" maxlength="64" placeholder="输入充值卡密或会员卡密" required></textarea></label><button class="cmx-btn is-primary" type="submit">立即兑换</button></form><h4 class="cmx-member-subtitle">兑换记录</h4><div class="cmx-simple-list">';
    if (!$rows) $html .= '<p class="cmx-empty">暂无兑换记录。</p>';
    foreach ($rows as $row) $html .= '<div class="cmx-simple-row"><code>'.e((string)$row['code']).'</code><span>'.((string)$row['kind'] === 'vip' ? '会员 '.(int)$row['days'].' 天' : '余额 '.cmx_price((int)$row['value_cents'])).'</span><time>'.e(substr((string)$row['used_at'], 0, 16)).'</time></div>';
    return $html.'</div>';
}

function cmx_member_posts(array $user): string
{
    $rows = h('SELECT t.id,t.title,t.reply_count,t.view_count,t.created_at,t.status,c.title category,m.price_cents,m.pay_mode FROM topics t JOIN categories c ON c.id=t.category_id LEFT JOIN cmx_topic_meta m ON m.topic_id=t.id WHERE t.user_id=? ORDER BY t.id DESC LIMIT 60', [(int)$user['id']])->fetchAll();
    $html = '<h2>我的发布</h2><div class="cmx-member-actions"><a class="cmx-btn is-primary" href="/new">发布新资源</a></div><div class="cmx-simple-list">';
    if (!$rows) $html .= '<p class="cmx-empty">还没有发布内容。</p>';
    foreach ($rows as $row) {
        $price = (int)($row['price_cents'] ?? 0);
        $html .= '<div class="cmx-simple-row"><a href="/t/'.(int)$row['id'].'">'.e((string)$row['title']).'</a><span>'.e((string)$row['category']).' · '.(int)$row['reply_count'].' 回复</span>'.($price > 0 ? '<strong class="cmx-price">'.e(cmx_price($price)).'</strong>' : '<span class="cmx-tag is-free">免费</span>').'</div>';
    }
    return $html.'</div>';
}

function cmx_member_purchases(array $user): string
{
    $rows = h('SELECT p.topic_id,p.order_no,p.amount_cents,p.created_at,t.title,t.status,c.title category FROM cmx_purchases p LEFT JOIN topics t ON t.id=p.topic_id LEFT JOIN categories c ON c.id=t.category_id WHERE p.user_id=? ORDER BY p.id DESC LIMIT 60', [(int)$user['id']])->fetchAll();
    $html = '<h3 class="cmx-member-subtitle">已购资源</h3><div class="cmx-simple-list">';
    if (!$rows) $html .= '<p class="cmx-empty">还没有购买记录。付费资源购买后可无限次下载。</p>';
    foreach ($rows as $row) {
        $available = is_string($row['title'] ?? null) && (string)$row['status'] === 'normal';
        $html .= '<div class="cmx-simple-row">'.($available ? '<a href="/t/'.(int)$row['topic_id'].'">'.e((string)$row['title']).'</a>' : '<span>资源已下架</span>').'<span>'.e((string)($row['category'] ?? '')).' · '.e(substr((string)$row['created_at'], 0, 16)).'</span><strong class="cmx-price">'.e(cmx_price((int)$row['amount_cents'])).'</strong></div>';
    }
    return $html.'</div>';
}

function cmx_member_ref(array $user): string
{
    CMX_Db::ensure();
    $userId = (int)$user['id'];
    $account = CMX_Ref::account($userId);
    $enabled = cmx_setting('ref_enabled', '0') === '1';
    $link = CMX_Ref::referralUrl($userId);
    $html = '<h2>推广佣金</h2><div class="cmx-wallet-hero"><span>可提现佣金</span><strong>'.e(cmx_price((int)$account['available'])).'</strong><small>累计 '.e(cmx_price((int)$account['earned'])).' · 已提现 '.e(cmx_price((int)$account['withdrawn'])).' · 审核中 '.e(cmx_price((int)$account['pending'])).'</small></div>';
    if ($enabled) {
        $html .= '<div class="cmx-ref-link"><label>专属推广链接</label><div class="cmx-ref-link-row"><input class="cmx-input" type="text" readonly value="'.e($link).'" data-select><span>好友通过该链接注册并充值，你将获得佣金；作者按售价比例获得分成。</span></div></div>';
    } else {
        $html .= '<p class="cmx-admin-note">推广返佣目前未开启，已产生的佣金仍可提现。</p>';
    }
    $minimum = cmx_parse_money(cmx_setting('ref_min_withdraw', '10.00')) ?? 0;
    $html .= '<form class="cmx-form" method="post" action="/shop/ref/withdraw"><input type="hidden" name="csrf" value="'.e(csrf()).'"><label>提现金额（最低 '.e(cmx_money($minimum)).'）<input class="cmx-input" type="text" name="amount" inputmode="decimal" placeholder="'.e(cmx_money((int)$account['available'])).'" pattern="^\d{1,9}(\.\d{1,2})?$"></label><label>提现方式<select class="cmx-input" name="channel"><option value="balance">转入余额（即时到账）</option><option value="alipay">支付宝（人工审核）</option><option value="wechat">微信（人工审核）</option></select></label><label>收款账号（转入余额无需填写）<input class="cmx-input" type="text" name="account" maxlength="160" placeholder="支付宝账号 / 微信号"></label><button class="cmx-btn is-primary" type="submit">申请提现</button></form>';
    $logs = h('SELECT kind,amount_cents,order_no,note,created_at FROM cmx_ref_logs WHERE user_id=? ORDER BY id DESC LIMIT 60', [$userId])->fetchAll();
    $html .= '<h3>佣金明细</h3><div class="cmx-simple-list">';
    if (!$logs) $html .= '<p class="cmx-empty">暂无佣金收入。</p>';
    foreach ($logs as $log) {
        $kindLabel = match((string)$log['kind']) {'post'=>'资源销售分成', default=>'充值返佣'};
        $note = (string)$log['note'];
        $html .= '<div class="cmx-simple-row"><span>'.e($kindLabel.($note !== '' && $note !== $kindLabel ? ' · '.$note : '')).'</span><time>'.e(substr((string)$log['created_at'], 0, 16)).'</time><strong class="is-plus">+'.e(cmx_money((int)$log['amount_cents'])).'</strong></div>';
    }
    $withdrawals = h('SELECT amount_cents,channel,status,admin_note,created_at FROM cmx_ref_withdrawals WHERE user_id=? ORDER BY id DESC LIMIT 30', [$userId])->fetchAll();
    $html .= '</div><h3>提现记录</h3><div class="cmx-simple-list">';
    if (!$withdrawals) $html .= '<p class="cmx-empty">暂无提现记录。</p>';
    foreach ($withdrawals as $row) {
        $label = match((string)$row['status']) {'paid'=>'已到账', 'rejected'=>'已驳回', default=>'审核中'};
        $html .= '<div class="cmx-simple-row"><span>'.e(match((string)$row['channel']) {'balance'=>'转入余额', 'wechat'=>'微信', default=>'支付宝'}).' · '.e($label).($row['admin_note'] !== '' ? ' · '.e((string)$row['admin_note']) : '').'</span><time>'.e(substr((string)$row['created_at'], 0, 16)).'</time><strong>-'.e(cmx_money((int)$row['amount_cents'])).'</strong></div>';
    }
    return $html.'</div>';
}

/* ---------- referral actions ---------- */

function cmx_ref_redirect(\LiteBBS\Framework\Request $request, array $params): \LiteBBS\Framework\Response
{
    $uid = (int)($params['uid'] ?? 0);
    if ($uid > 0 && h('SELECT id FROM users WHERE id=? AND status="active"', [$uid])->fetchColumn() !== false && !headers_sent()) {
        setcookie('cmx_ref', (string)$uid, ['expires'=>time() + 2592000, 'path'=>'/', 'httponly'=>true, 'samesite'=>'Lax']);
    }
    redirect('/');
}

function cmx_action_ref_withdraw(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    require_post();
    $user = cmx_require_login('/me?tab=ref');
    $amount = cmx_parse_money($request->post['amount'] ?? '');
    $channel = (string)($request->post['channel'] ?? 'balance');
    $account = trim((string)($request->post['account'] ?? ''));
    try {
        if ($amount === null) throw new RuntimeException('提现金额格式无效');
        $result = CMX_Ref::requestWithdrawal((int)$user['id'], $amount, $channel, $account);
        audit('cmx.ref.withdraw', 'user', (int)$user['id'], ['withdrawal'=>$result['id'], 'amount_cents'=>$amount, 'channel'=>$channel]);
        cmx_flash((string)$result['status'] === 'paid' ? '佣金已转入余额。' : '提现申请已提交，等待管理员审核。');
    } catch (Throwable $error) {
        cmx_flash($error->getMessage(), 'error');
    }
    redirect('/me?tab=ref');
}

/* ---------- topic fields ---------- */

function cmx_topic_fields(array $context): void
{
    $mode = (string)($context['mode'] ?? 'create');
    $topic = is_array($context['topic'] ?? null) ? $context['topic'] : null;
    $topicId = (int)($topic['id'] ?? 0);
    $meta = $topicId > 0
        ? cmx_topic_meta($topicId)
        : ['price_cents'=>0, 'pay_mode'=>'free', 'download_url'=>'', 'download_password'=>'', 'download_note'=>''];
    $modes = [
        'free'=>['免费公开', '所有人可阅读'],
        'paid'=>['付费下载', '购买后解锁'],
        'vip'=>['VIP 专享', '会员免费下载'],
        'login'=>['登录可见', '登录后解锁'],
    ];
    $price = (int)$meta['price_cents'] > 0 ? cmx_money((int)$meta['price_cents']) : '';
    $currency = e(cmx_setting('currency_symbol', '¥'));
    $currentMode = (string)$meta['pay_mode'];
    if (!isset($modes[$currentMode])) $currentMode = 'free';
    $modeOptions = '';
    foreach ($modes as $value=>[$label, $desc]) {
        $modeOptions .= '<option value="'.e($value).'" data-hint="'.e($desc).'"'.($currentMode === $value ? ' selected' : '').'>'.e($label).'</option>';
    }
    $currentTags = [];
    if ($topicId > 0) {
        try { $currentTags = cmx_topic_tags_load($topicId); } catch (Throwable $error) { $currentTags = []; }
    }
    $tagValue = e(implode('，', $currentTags));
    ?>
<label class="cmx-tags-field">标签<input class="cmx-input" type="text" name="cmx_tags" value="<?=$tagValue?>" maxlength="120" placeholder="用逗号分隔，最多 5 个，如：WordPress，教程"><small class="cmx-tags-hint">标签会展示在主题页与侧边栏，留空则清除</small></label>
<details class="cmx-shortcode-tools">
    <summary class="cmx-shortcode-tools-summary">
        <strong>正文短代码</strong>
        <span class="cmx-shortcode-count">16 项</span>
        <svg class="cmx-shortcode-chevron" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
    </summary>
    <div class="cmx-shortcode-tools-content">
      <div class="cmx-shortcode-groups">
      <div class="cmx-shortcode-group" role="group" aria-label="内容权限">
        <span class="cmx-shortcodes-label">内容权限</span>
        <div class="cmx-shortcodes">
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="rihide" data-cmx-placeholder="购买后可见的内容" aria-label="插入 [rihide] 短代码">购买可见</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_login" data-cmx-placeholder="登录后可见的内容" aria-label="插入 [wm_login] 短代码">登录可见</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_reply" data-cmx-placeholder="回复后可见的内容" aria-label="插入 [wm_reply] 短代码">回复可见</button>
        </div>
      </div>
      <div class="cmx-shortcode-group" role="group" aria-label="提示条">
        <span class="cmx-shortcodes-label">提示条</span>
        <div class="cmx-shortcodes">
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_tips" data-cmx-placeholder="提示内容" aria-label="插入 [wm_tips] 短代码">提示</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_notice" data-cmx-placeholder="公告内容" aria-label="插入 [wm_notice] 短代码">公告</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_warn" data-cmx-placeholder="注意内容" aria-label="插入 [wm_warn] 短代码">注意</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_error" data-cmx-placeholder="警告内容" aria-label="插入 [wm_error] 短代码">警告</button>
        </div>
      </div>
      <div class="cmx-shortcode-group" role="group" aria-label="排版组件">
        <span class="cmx-shortcodes-label">排版组件</span>
        <div class="cmx-shortcodes">
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_tabgroup" data-cmx-open="[wm_tabgroup]&#10;[wm_tab title=&quot;标签1&quot;]&#10;" data-cmx-placeholder="标签1内容" data-cmx-close="&#10;[/wm_tab]&#10;[wm_tab title=&quot;标签2&quot;]&#10;标签2内容&#10;[/wm_tab]&#10;[/wm_tabgroup]" aria-label="插入 [wm_tabgroup] 和 [wm_tab] 选项卡短代码">选项卡</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_red" data-cmx-placeholder="边框内容" aria-label="插入 [wm_red] 短代码">红色边框</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_yellow" data-cmx-placeholder="边框内容" aria-label="插入 [wm_yellow] 短代码">黄色边框</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_blue" data-cmx-placeholder="边框内容" aria-label="插入 [wm_blue] 短代码">蓝色边框</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_green" data-cmx-placeholder="边框内容" aria-label="插入 [wm_green] 短代码">绿色边框</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_kuang" data-cmx-open="[wm_kuang title=&quot;标题&quot;]" data-cmx-placeholder="框内内容" data-cmx-close="[/wm_kuang]" aria-label="插入 [wm_kuang] 标题框短代码">标题框</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_toggle_box" data-cmx-open="[wm_toggle_box]&#10;[wm_toggle_item title=&quot;点击展开&quot;]&#10;" data-cmx-placeholder="折叠内容" data-cmx-close="&#10;[/wm_toggle_item]&#10;[/wm_toggle_box]" aria-label="插入 [wm_toggle_box] 折叠面板短代码">折叠面板</button>
        </div>
      </div>
      <div class="cmx-shortcode-group" role="group" aria-label="按钮与嵌入">
        <span class="cmx-shortcodes-label">按钮与嵌入</span>
        <div class="cmx-shortcodes">
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_wpbutton" data-cmx-open="[wm_wpbutton link=&quot;https://example.com&quot;]" data-cmx-placeholder="按钮文字" data-cmx-close="[/wm_wpbutton]" aria-label="插入 [wm_wpbutton] 按钮短代码">按钮</button>
          <button type="button" class="cmx-shortcode" data-cmx-shortcode="wm_embed_post" data-cmx-open="[wm_embed_post id=&quot;" data-cmx-placeholder="主题ID" data-cmx-close="&quot;]" aria-label="插入 [wm_embed_post] 嵌入帖子短代码">嵌入帖子</button>
        </div>
      </div>
      </div>
    </div>
</details>
<details class="cmx-topic-fields">
    <summary class="cmx-fields-summary">
      <span class="cmx-fields-icon" aria-hidden="true"><?=cmx_icon('file', 16)?></span>
      <span class="cmx-fields-title"><strong>资源与付费设置</strong><small class="cmx-fields-sub">DOWNLOADS / PAYWALL</small></span>
      <svg class="cmx-fields-chevron" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
    </summary>
    <div class="cmx-fields-body">
      <div class="cmx-fields-grid">
        <label>付费模式<select class="cmx-input" name="cmx_pay_mode" data-cmx-mode><?=$modeOptions?></select><small class="cmx-mode-hint" data-cmx-mode-hint><?=e($modes[$currentMode][1])?></small></label>
        <label>价格（<?=$currency?>）<input class="cmx-input" type="text" name="cmx_price" value="<?=e($price)?>" inputmode="decimal" pattern="^\d{1,9}(\.\d{1,2})?$" placeholder="0.00 表示免费"></label>
        <label>下载地址<input class="cmx-input" type="text" name="cmx_download_url" value="<?=e((string)$meta['download_url'])?>" maxlength="1000" placeholder="https:// 链接或站内 / 路径"></label>
        <label>提取密码<input class="cmx-input" type="text" name="cmx_download_password" value="<?=e((string)$meta['download_password'])?>" maxlength="100" autocomplete="off" placeholder="选填，可留空"></label>
        <label class="is-wide">下载说明<textarea class="cmx-input" name="cmx_download_note" rows="1" maxlength="255" placeholder="选填，展示在下载按钮附近"><?=e((string)$meta['download_note'])?></textarea></label>
      </div>
    </div>
</details>
<?php
}

function cmx_topic_save(string $mode, int $topicId, int $postId, array $input, array $user): void
{
    if ($topicId <= 0) return;
    $hasPayFields = array_key_exists('cmx_pay_mode', $input) || array_key_exists('cmx_price', $input) || array_key_exists('cmx_download_url', $input);
    if (!$hasPayFields && !array_key_exists('cmx_tags', $input)) return;
    try {
        $topicRow = h('SELECT user_id, category_id FROM topics WHERE id=?', [$topicId])->fetch();
        $ownerId = (int)($topicRow['user_id'] ?? 0);
        $categoryId = (int)($topicRow['category_id'] ?? 0);
        if ($ownerId !== (int)$user['id'] && ($user['role'] ?? '') !== 'admin') return;
        if (array_key_exists('cmx_tags', $input)) {
            cmx_topic_tags_save($topicId, $input['cmx_tags']);
        }
        if (!$hasPayFields) {
            invalidate('topic:'.$topicId);
            invalidate_topic_listing_cache($categoryId, true);
            return;
        }
        $payMode = (string)($input['cmx_pay_mode'] ?? 'free');
        if (!in_array($payMode, ['free','paid','vip','login'], true)) $payMode = 'free';
        $price = cmx_parse_money($input['cmx_price'] ?? '');
        if ($price === null) $price = 0;
        $price = max(0, min(100000000, $price));
        if ($price > 0 && $payMode === 'free') $payMode = 'paid';
        $url = trim((string)($input['cmx_download_url'] ?? ''));
        if ($url !== '' && !preg_match('~^(?:https?://|/(?!/))~i', $url)) $url = '';
        $url = text_slice($url, 0, 1000);
        $password = text_slice(trim((string)($input['cmx_download_password'] ?? '')), 0, 100);
        $note = text_slice(trim((string)($input['cmx_download_note'] ?? '')), 0, 255);
        cmx_topic_meta_save($topicId, $price, $payMode, $url, $password, $note);
        invalidate('topic:'.$topicId);
        invalidate_topic_listing_cache($categoryId, true);
    } catch (Throwable $error) {
        error_log('cmx topic save failed topic='.$topicId.' error='.$error->getMessage());
    }
}

function cmx_activate(string $theme): void
{
    CMX_Db::ensure();
    if (cmx_setting('token_secret') === '') {
        try {
            CMX_Config::save(['token_secret'=>bin2hex(random_bytes(24))]);
        } catch (Throwable $error) {
            error_log('cmx token secret init failed: '.$error->getMessage());
        }
    }
}

/* ---------- admin console ---------- */

function cmx_admin_tabs(string $active): string
{
    $pages = [
        ''=>'商城总览',
        'payments'=>'支付设置',
        'orders'=>'充值记录',
        'purchases'=>'资源订单',
        'callbacks'=>'回调日志',
        'coupons'=>'卡密管理',
        'charge'=>'手动充值',
        'ref'=>'提现审核',
        'aff'=>'佣金明细',
        'balance'=>'余额明细',
        'vip'=>'VIP会员',
        'downloads'=>'下载记录',
        'topics'=>'资源定价',
        'settings'=>'商城设置',
    ];
    $html = '<nav class="cmx-admin-tabs" aria-label="商城管理">';
    foreach ($pages as $slug=>$label) {
        $href = '/admin/shop'.($slug === '' ? '' : '/'.$slug);
        $html .= '<a href="'.e($href).'"'.($active === $slug ? ' class="is-active"' : '').'>'.e($label).'</a>';
    }
    return $html.'</nav>';
}

function cmx_admin_money(mixed $value): ?int
{
    $value = trim((string)$value);
    if (!preg_match('/^(-?)(\d{1,9})(?:\.(\d{1,2}))?$/D', $value, $match)) return null;
    $cents = (int)$match[2] * 100 + (int)str_pad((string)($match[3] ?? ''), 2, '0');
    return $match[1] === '-' ? -$cents : $cents;
}

function cmx_admin_user_lookup(string $query): ?array
{
    $query = trim($query);
    if ($query === '') return null;
    if (ctype_digit($query)) {
        $row = h('SELECT id,username,email,status FROM users WHERE id=?', [(int)$query])->fetch();
        if (is_array($row)) return $row;
    }
    $row = h('SELECT id,username,email,status FROM users WHERE username=? OR email=? LIMIT 1', [$query, $query])->fetch();
    return is_array($row) ? $row : null;
}

function cmx_admin_intro(string $text): string
{
    return '<p class="cmx-admin-intro">'.$text.'</p>';
}

function cmx_admin_panel(string $title, string $body, string $meta = '', string $actions = '', string $bodyClass = ''): string
{
    return '<section class="cmx-admin-panel"><header class="cmx-admin-panel-head"><div class="cmx-admin-panel-title"><h2>'.e($title).'</h2>'.($meta !== '' ? '<p>'.$meta.'</p>' : '').'</div>'.($actions !== '' ? '<div class="cmx-admin-panel-actions">'.$actions.'</div>' : '').'</header><div class="cmx-admin-panel-body'.($bodyClass !== '' ? ' '.$bodyClass : '').'">'.$body.'</div></section>';
}

function cmx_admin_badge(string $text, string $tone = ''): string
{
    return '<span class="cmx-admin-badge'.($tone !== '' ? ' is-'.$tone : '').'">'.e($text).'</span>';
}

function cmx_admin_order_tone(string $status): string
{
    return match ($status) {
        'paid' => 'success',
        'refunded' => 'danger',
        'closed' => 'muted',
        default => 'warn',
    };
}

function cmx_admin_dispatch(\LiteBBS\Framework\Request $request, array $params): string
{
    cmx_require_admin();
    CMX_Db::ensure();
    $page = (string)($params['page'] ?? '');
    $map = [
        ''=>['商城总览', 'cmx_admin_dashboard'],
        'payments'=>['支付设置', 'cmx_admin_payments'],
        'orders'=>['充值记录', 'cmx_admin_orders'],
        'purchases'=>['资源订单', 'cmx_admin_purchases'],
        'callbacks'=>['回调日志', 'cmx_admin_callbacks'],
        'coupons'=>['卡密管理', 'cmx_admin_coupons'],
        'charge'=>['手动充值', 'cmx_admin_charge'],
        'ref'=>['提现审核', 'cmx_admin_ref'],
        'aff'=>['佣金明细', 'cmx_admin_aff'],
        'balance'=>['余额明细', 'cmx_admin_balance'],
        'vip'=>['VIP会员', 'cmx_admin_vip'],
        'downloads'=>['下载记录', 'cmx_admin_downloads'],
        'topics'=>['资源定价', 'cmx_admin_topics'],
        'settings'=>['商城设置', 'cmx_admin_settings'],
    ];
    if (!isset($map[$page])) fail(404, '商城管理页面不存在');
    [$title, $handler] = $map[$page];
    $body = $handler($request);
    $flash = cmx_flash_render();
    theme_extension_admin_page($title, $flash.'<div class="cmx-admin">'.cmx_admin_tabs($page).$body.'</div>');
    return '';
}

function cmx_admin_dashboard(\LiteBBS\Framework\Request $request): string
{
    $now = gmdate('Y-m-d H:i:s');
    $today = gmdate('Y-m-d 00:00:00');
    $stats = h("SELECT
        (SELECT COUNT(*) FROM users) users,
        (SELECT COUNT(*) FROM cmx_wallets) wallets,
        (SELECT COALESCE(SUM(balance_cents),0) FROM cmx_wallets) wallet_total,
        (SELECT COUNT(*) FROM cmx_orders WHERE status='paid') paid_orders,
        (SELECT COALESCE(SUM(amount_cents),0) FROM cmx_orders WHERE status='paid') revenue,
        (SELECT COUNT(*) FROM cmx_orders WHERE status='pending') pending_orders,
        (SELECT COALESCE(SUM(amount_cents),0) FROM cmx_orders WHERE status='paid' AND type='charge') charge_total,
        (SELECT COALESCE(SUM(amount_cents),0) FROM cmx_orders WHERE status='paid' AND type='topic') topic_total,
        (SELECT COALESCE(SUM(amount_cents),0) FROM cmx_orders WHERE status='paid' AND type='vip') vip_total,
        (SELECT COUNT(*) FROM cmx_purchases) purchases,
        (SELECT COUNT(*) FROM cmx_vips WHERE expires_at>?) active_vips,
        (SELECT COUNT(*) FROM cmx_download_logs WHERE created_at>=?) today_downloads,
        (SELECT COUNT(*) FROM cmx_coupons WHERE status='unused') unused_coupons", [$now, $today])->fetch() ?: [];
    $cards = [
        ['会员余额', cmx_price((int)($stats['wallet_total'] ?? 0)), (int)($stats['wallets'] ?? 0).' 个钱包'],
        ['累计成交', cmx_price((int)($stats['revenue'] ?? 0)), (int)($stats['paid_orders'] ?? 0).' 笔已支付'],
        ['资源收入', cmx_price((int)($stats['topic_total'] ?? 0)), (int)($stats['purchases'] ?? 0).' 次购买'],
        ['充值金额', cmx_price((int)($stats['charge_total'] ?? 0)), '会员余额充值'],
        ['有效 VIP', (string)(int)($stats['active_vips'] ?? 0), '到期自动失效'],
        ['今日下载', (string)(int)($stats['today_downloads'] ?? 0), '全部资源'],
        ['待支付订单', (string)(int)($stats['pending_orders'] ?? 0), '含充值、会员、资源'],
        ['未使用卡密', (string)(int)($stats['unused_coupons'] ?? 0), '可在卡密管理生成'],
    ];
    $html = cmx_admin_intro('商城会员、订单与收入的关键指标，数据实时统计。');
    $html .= '<div class="cmx-admin-cards is-four">';
    foreach ($cards as $index => [$label, $value, $note]) {
        $html .= '<article class="cmx-admin-card'.($index < 4 ? ' is-money' : '').'"><span>'.e($label).'</span><strong>'.e($value).'</strong><small>'.e($note).'</small></article>';
    }
    $html .= '</div><div class="cmx-admin-cols">';
    $ordersTable = '<div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>订单号</th><th>类型</th><th class="is-money">金额</th><th>状态</th><th>时间</th></tr></thead><tbody>';
    $orders = h('SELECT order_no,type,amount_cents,status,created_at FROM cmx_orders ORDER BY id DESC LIMIT 10')->fetchAll();
    foreach ($orders as $order) {
        $ordersTable .= '<tr><td><code>'.e((string)$order['order_no']).'</code></td><td>'.e(match((string)$order['type']){'charge'=>'充值','vip'=>'会员',default=>'资源'}).'</td><td class="is-money">'.e(cmx_price((int)$order['amount_cents'])).'</td><td>'.cmx_admin_badge(cmx_order_status_label((string)$order['status']), cmx_admin_order_tone((string)$order['status'])).'</td><td class="is-muted">'.e(substr((string)$order['created_at'], 0, 16)).'</td></tr>';
    }
    if (!$orders) $ordersTable .= '<tr><td colspan="5">暂无订单</td></tr>';
    $ordersTable .= '</tbody></table></div>';
    $html .= cmx_admin_panel('最近订单', $ordersTable, '最新 10 笔充值、会员与资源交易', '<a class="cmx-btn is-small" href="/admin/shop/orders">查看全部</a>', 'is-flush');
    $logsTable = '<div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>通道</th><th>订单号</th><th>状态</th><th>时间</th></tr></thead><tbody>';
    $logs = h('SELECT gateway,order_no,status,created_at FROM cmx_callback_logs ORDER BY id DESC LIMIT 8')->fetchAll();
    foreach ($logs as $log) {
        $logsTable .= '<tr><td><span class="cmx-admin-chip">'.e((string)$log['gateway']).'</span></td><td><code>'.e((string)$log['order_no']).'</code></td><td>'.cmx_admin_badge((string)$log['status'], (string)$log['status'] === 'paid' ? 'success' : 'muted').'</td><td class="is-muted">'.e(substr((string)$log['created_at'], 0, 16)).'</td></tr>';
    }
    if (!$logs) $logsTable .= '<tr><td colspan="4">暂无回调</td></tr>';
    $logsTable .= '</tbody></table></div>';
    $html .= cmx_admin_panel('近期回调', $logsTable, '支付通道异步通知记录', '<a class="cmx-btn is-small" href="/admin/shop/callbacks">查看全部</a>', 'is-flush');
    return $html.'</div>';
}

function cmx_admin_orders(\LiteBBS\Framework\Request $request): string
{
    $before = max(0, (int)($request->query['before'] ?? 0));
    $status = (string)($request->query['status'] ?? '');
    $where = 'o.type="charge"';
    $args = [];
    if (in_array($status, ['pending','paid','closed','refunded'], true)) { $where .= ' AND o.status=?'; $args[] = $status; }
    if ($before > 0) { $where .= ' AND o.id<?'; $args[] = $before; }
    $rows = h('SELECT o.*,u.username FROM cmx_orders o JOIN users u ON u.id=o.user_id WHERE '.$where.' ORDER BY o.id DESC LIMIT 51', $args)->fetchAll();
    $hasMore = count($rows) > 50;
    if ($hasMore) array_pop($rows);
    $filters = '<div class="cmx-admin-filters">';
    foreach ([''=>'全部', 'pending'=>'待支付', 'paid'=>'已支付', 'closed'=>'已关闭'] as $value=>$label) {
        $filters .= '<a class="'.($status === $value ? 'is-active' : '').'" href="/admin/shop/orders'.($value === '' ? '' : '?status='.$value).'">'.e($label).'</a>';
    }
    $filters .= '</div>';
    $table = '<div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>订单号</th><th>用户</th><th class="is-money">金额</th><th>状态</th><th>通道</th><th>创建时间</th><th>支付时间</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $table .= '<tr><td><code>'.e((string)$row['order_no']).'</code></td><td>'.e((string)$row['username']).'</td><td class="is-money">'.e(cmx_price((int)$row['amount_cents'])).'</td><td>'.cmx_admin_badge(cmx_order_status_label((string)$row['status']), cmx_admin_order_tone((string)$row['status'])).'</td><td>'.($row['gateway'] ? '<span class="cmx-admin-chip">'.e((string)$row['gateway']).'</span>' : '<span class="is-muted">-</span>').'</td><td class="is-muted">'.e(substr((string)$row['created_at'], 0, 16)).'</td><td class="is-muted">'.e($row['paid_at'] ? substr((string)$row['paid_at'], 0, 16) : '-').'</td></tr>';
    }
    if (!$rows) $table .= '<tr><td colspan="7">暂无充值订单</td></tr>';
    $table .= '</tbody></table></div>';
    if ($hasMore && $rows) {
        $last = (int)end($rows)['id'];
        $table .= '<nav class="cmx-admin-pager"><a class="cmx-btn is-small" href="/admin/shop/orders?'.($status !== '' ? 'status='.rawurlencode($status).'&amp;' : '').'before='.$last.'">下一页</a></nav>';
    }
    return '<div class="cmx-admin-toolbar">'.$filters.'</div>'.cmx_admin_panel('充值记录', $table, '会员在线支付与手动补单产生的充值订单', '', 'is-flush');
}

function cmx_admin_purchases(\LiteBBS\Framework\Request $request): string
{
    $before = max(0, (int)($request->query['before'] ?? 0));
    $where = 'o.type="topic"';
    $args = [];
    if ($before > 0) { $where .= ' AND o.id<?'; $args[] = $before; }
    $rows = h('SELECT o.*,u.username,t.title FROM cmx_orders o JOIN users u ON u.id=o.user_id LEFT JOIN topics t ON t.id=o.topic_id WHERE '.$where.' ORDER BY o.id DESC LIMIT 51', $args)->fetchAll();
    $hasMore = count($rows) > 50;
    if ($hasMore) array_pop($rows);
    $table = '<div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>订单号</th><th>用户</th><th>资源</th><th class="is-money">金额</th><th>状态</th><th>创建时间</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $table .= '<tr><td><code>'.e((string)$row['order_no']).'</code></td><td>'.e((string)$row['username']).'</td><td>'.($row['topic_id'] ? '<a href="/t/'.(int)$row['topic_id'].'" target="_blank" rel="noopener">'.e((string)($row['title'] ?? '已删除')).'</a>' : '-').'</td><td class="is-money">'.e(cmx_price((int)$row['amount_cents'])).'</td><td>'.cmx_admin_badge(cmx_order_status_label((string)$row['status']), cmx_admin_order_tone((string)$row['status'])).'</td><td class="is-muted">'.e(substr((string)$row['created_at'], 0, 16)).'</td></tr>';
    }
    if (!$rows) $table .= '<tr><td colspan="6">暂无资源订单</td></tr>';
    $table .= '</tbody></table></div>';
    if ($hasMore && $rows) $table .= '<nav class="cmx-admin-pager"><a class="cmx-btn is-small" href="/admin/shop/purchases?before='.(int)end($rows)['id'].'">下一页</a></nav>';
    return cmx_admin_panel('资源订单', $table, '会员购买付费资源产生的订单记录', '', 'is-flush');
}

function cmx_admin_callbacks(\LiteBBS\Framework\Request $request): string
{
    $before = max(0, (int)($request->query['before'] ?? 0));
    $where = '1=1';
    $args = [];
    $orderNo = trim((string)($request->query['order_no'] ?? ''));
    if ($orderNo !== '') { $where .= ' AND order_no=?'; $args[] = text_slice($orderNo, 0, 40); }
    if ($before > 0) { $where .= ' AND id<?'; $args[] = $before; }
    $rows = h('SELECT * FROM cmx_callback_logs WHERE '.$where.' ORDER BY id DESC LIMIT 51', $args)->fetchAll();
    $hasMore = count($rows) > 50;
    if ($hasMore) array_pop($rows);
    $search = '<form class="cmx-admin-search" method="get" action="/admin/shop/callbacks"><input class="cmx-input" type="text" name="order_no" value="'.e($orderNo).'" maxlength="40" placeholder="按订单号筛选"><button class="cmx-btn" type="submit">筛选</button></form>';
    $table = '<div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>通道</th><th>订单号</th><th>交易号</th><th>状态</th><th>说明</th><th>IP Hash</th><th>时间</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $table .= '<tr><td><span class="cmx-admin-chip">'.e((string)$row['gateway']).'</span></td><td><code>'.e((string)$row['order_no']).'</code></td><td><code>'.e((string)$row['trade_no']).'</code></td><td>'.cmx_admin_badge((string)$row['status'], (string)$row['status'] === 'paid' ? 'success' : 'warn').'</td><td>'.e(text_slice((string)$row['message'], 0, 120)).'</td><td><code>'.e(substr((string)$row['ip_hash'], 0, 12)).'</code></td><td class="is-muted">'.e(substr((string)$row['created_at'], 0, 16)).'</td></tr>';
    }
    if (!$rows) $table .= '<tr><td colspan="7">暂无回调日志</td></tr>';
    $table .= '</tbody></table></div>';
    if ($hasMore && $rows) $table .= '<nav class="cmx-admin-pager"><a class="cmx-btn is-small" href="/admin/shop/callbacks?before='.(int)end($rows)['id'].($orderNo !== '' ? '&amp;order_no='.rawurlencode($orderNo) : '').'">下一页</a></nav>';
    return '<div class="cmx-admin-toolbar">'.$search.'</div>'.cmx_admin_panel('回调日志', $table, '第三方支付异步通知与验签记录', '', 'is-flush');
}

function cmx_admin_coupons(\LiteBBS\Framework\Request $request): string
{
    if ($request->method === 'POST') {
        require_post();
        $action = (string)($request->post['action'] ?? '');
        try {
            if ($action === 'generate') {
                $kind = (string)($request->post['kind'] ?? 'balance');
                if (!in_array($kind, ['balance','vip'], true)) throw new RuntimeException('卡密类型无效');
                $count = max(1, min(200, (int)($request->post['count'] ?? 1)));
                $value = $kind === 'balance' ? cmx_parse_money($request->post['value'] ?? '') : 0;
                if ($kind === 'balance' && ($value === null || $value < 100)) throw new RuntimeException('余额卡密面额至少 1.00');
                $days = $kind === 'vip' ? max(1, min(3650, (int)($request->post['days'] ?? 0))) : 0;
                if ($kind === 'vip' && $days < 1) throw new RuntimeException('会员卡密天数无效');
                $prefix = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', (string)($request->post['prefix'] ?? '')));
                $prefix = substr($prefix, 0, 8);
                $expiresDays = max(0, min(3650, (int)($request->post['expires_days'] ?? 0)));
                $expiresAt = $expiresDays > 0 ? gmdate('Y-m-d H:i:s', time() + $expiresDays * 86400) : null;
                $batch = 'B'.gmdate('ymdHis').strtoupper(bin2hex(random_bytes(2)));
                $now = gmdate('Y-m-d H:i:s');
                $created = 0;
                for ($index = 0; $index < $count; $index++) {
                    for ($attempt = 0; $attempt < 6; $attempt++) {
                        $code = ($prefix !== '' ? $prefix.'-' : '').strtoupper(bin2hex(random_bytes(5)));
                        try {
                            h('INSERT INTO cmx_coupons(code,kind,value_cents,days,batch,status,expires_at,created_at) VALUES(?,?,?,?,?,"unused",?,?)',
                                [$code, $kind, $kind === 'balance' ? (int)$value : 0, $days, $batch, $expiresAt, $now]);
                            $created++;
                            break;
                        } catch (PDOException) {
                        }
                    }
                }
                audit('cmx.coupons.generate', 'coupon', null, ['batch'=>$batch, 'count'=>$created, 'kind'=>$kind]);
                cmx_flash('已生成 '.$created.' 个卡密，批次 '.$batch.'。');
                redirect('/admin/shop/coupons?batch='.rawurlencode($batch));
            }
            if ($action === 'disable' || $action === 'delete') {
                $id = (int)($request->post['id'] ?? 0);
                $coupon = h('SELECT * FROM cmx_coupons WHERE id=?', [$id])->fetch();
                if (!is_array($coupon)) throw new RuntimeException('卡密不存在');
                if ($action === 'disable') {
                    h('UPDATE cmx_coupons SET status="disabled" WHERE id=? AND status="unused"', [$id]);
                    cmx_flash('卡密已停用。');
                } else {
                    if ((string)$coupon['status'] === 'used') throw new RuntimeException('已使用的卡密不能删除');
                    h('DELETE FROM cmx_coupons WHERE id=? AND status<>"used"', [$id]);
                    cmx_flash('卡密已删除。');
                }
                audit('cmx.coupons.'.$action, 'coupon', $id);
                redirect('/admin/shop/coupons');
            }
            if ($action === 'disable_batch') {
                $batch = text_slice((string)($request->post['batch'] ?? ''), 0, 32);
                if ($batch === '') throw new RuntimeException('批次无效');
                $updated = h('UPDATE cmx_coupons SET status="disabled" WHERE batch=? AND status="unused"', [$batch]);
                audit('cmx.coupons.disable_batch', 'coupon', null, ['batch'=>$batch, 'count'=>$updated->rowCount()]);
                cmx_flash('批次 '.$batch.' 已停用 '.$updated->rowCount().' 个未使用卡密。');
                redirect('/admin/shop/coupons?batch='.rawurlencode($batch));
            }
            throw new RuntimeException('未知操作');
        } catch (Throwable $error) {
            cmx_flash($error->getMessage(), 'error');
            redirect('/admin/shop/coupons');
        }
    }
    $batch = trim((string)($request->query['batch'] ?? ''));
    $status = (string)($request->query['status'] ?? '');
    $where = '1=1';
    $args = [];
    if ($batch !== '') { $where .= ' AND batch=?'; $args[] = $batch; }
    if (in_array($status, ['unused','used','disabled'], true)) { $where .= ' AND status=?'; $args[] = $status; }
    $rows = h('SELECT c.*,u.username used_name FROM cmx_coupons c LEFT JOIN users u ON u.id=c.used_by WHERE '.$where.' ORDER BY c.id DESC LIMIT 200', $args)->fetchAll();
    $generate = '<form class="cmx-admin-form is-grid" method="post" action="/admin/shop/coupons"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="generate"><label>类型<select name="kind"><option value="balance">余额卡密</option><option value="vip">会员卡密</option></select></label><label>余额面额（元）<input class="cmx-input" type="text" name="value" value="10.00" inputmode="decimal"></label><label>会员天数<input class="cmx-input" type="number" name="days" value="30" min="1" max="3650"></label><label>数量（1-200）<input class="cmx-input" type="number" name="count" value="10" min="1" max="200"></label><label>前缀（可选）<input class="cmx-input" type="text" name="prefix" maxlength="8" placeholder="如 VIP"></label><label>有效期天数（0 为永久）<input class="cmx-input" type="number" name="expires_days" value="0" min="0" max="3650"></label><div class="cmx-admin-form-actions"><button class="cmx-btn is-primary" type="submit">生成卡密</button></div></form>';
    $html = cmx_admin_panel('批量生成卡密', $generate, '余额卡密用于兑换余额，会员卡密用于延长 VIP 有效期。');
    $actions = '<a class="cmx-btn is-small" href="/admin/shop/coupons/export?'.e(http_build_query(array_filter(['batch'=>$batch, 'status'=>$status]))).'">导出 CSV</a>';
    if ($batch !== '') {
        $actions .= '<form method="post" action="/admin/shop/coupons" data-confirm="确认停用该批次未使用卡密？"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="disable_batch"><input type="hidden" name="batch" value="'.e($batch).'"><button class="cmx-btn is-small" type="submit">停用当前批次</button></form>';
    }
    $toolbar = '<form class="cmx-admin-search" method="get" action="/admin/shop/coupons"><input class="cmx-input" type="text" name="batch" value="'.e($batch).'" maxlength="32" placeholder="按批次筛选"><select name="status"><option value="">全部状态</option><option value="unused"'.($status === 'unused' ? ' selected' : '').'>未使用</option><option value="used"'.($status === 'used' ? ' selected' : '').'>已使用</option><option value="disabled"'.($status === 'disabled' ? ' selected' : '').'>已停用</option></select><button class="cmx-btn" type="submit">筛选</button></form>';
    $list = '<div class="cmx-admin-panel-toolbar">'.$toolbar.'</div><div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>卡密</th><th>类型</th><th class="is-money">面额 / 天数</th><th>状态</th><th>批次</th><th>使用人</th><th>操作</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $statusTone = match ((string)$row['status']) {'unused'=>'success', 'disabled'=>'danger', default=>'muted'};
        $statusLabel = match ((string)$row['status']) {'unused'=>'未使用', 'disabled'=>'已停用', default=>'已使用'};
        $list .= '<tr><td><code>'.e((string)$row['code']).'</code></td><td>'.((string)$row['kind'] === 'vip' ? '会员' : '余额').'</td><td class="is-money">'.((string)$row['kind'] === 'vip' ? (int)$row['days'].' 天' : cmx_price((int)$row['value_cents'])).'</td><td>'.cmx_admin_badge($statusLabel, $statusTone).'</td><td><a href="/admin/shop/coupons?batch='.rawurlencode((string)$row['batch']).'">'.e((string)$row['batch']).'</a></td><td>'.e((string)($row['used_name'] ?? '-')).'</td><td><form class="cmx-admin-rowform" method="post" action="/admin/shop/coupons" data-confirm="确认操作该卡密？"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="id" value="'.(int)$row['id'].'"><input type="hidden" name="action" value="'.((string)$row['status'] === 'unused' ? 'disable' : 'delete').'"><button class="cmx-btn is-small'.((string)$row['status'] === 'unused' ? '' : ' is-red').'" type="submit">'.((string)$row['status'] === 'unused' ? '停用' : '删除').'</button></form></td></tr>';
    }
    if (!$rows) $list .= '<tr><td colspan="7">暂无卡密</td></tr>';
    $list .= '</tbody></table></div>';
    $html .= cmx_admin_panel('卡密列表', $list, '当前筛选共 '.count($rows).' 条记录', $actions, 'is-flush');
    return $html;
}

function cmx_csv_safe(string $value): string
{
    return $value !== '' && strpbrk($value[0], "=+-@\t\r") !== false ? "'".$value : $value;
}

function cmx_admin_coupons_export(\LiteBBS\Framework\Request $request): \LiteBBS\Framework\Response
{
    cmx_require_admin();
    CMX_Db::ensure();
    $batch = trim((string)($request->query['batch'] ?? ''));
    $status = (string)($request->query['status'] ?? '');
    $where = '1=1';
    $args = [];
    if ($batch !== '') { $where .= ' AND c.batch=?'; $args[] = $batch; }
    if (in_array($status, ['unused','used','disabled'], true)) { $where .= ' AND c.status=?'; $args[] = $status; }
    $rows = h('SELECT c.code,c.kind,c.value_cents,c.days,c.batch,c.status,c.expires_at,c.created_at,c.used_at,u.username used_name FROM cmx_coupons c LEFT JOIN users u ON u.id=c.used_by WHERE '.$where.' ORDER BY c.id DESC LIMIT 5000', $args)->fetchAll();
    $handle = fopen('php://temp', 'r+');
    if ($handle === false) fail(500, '导出失败');
    fwrite($handle, "\xEF\xBB\xBF");
    fputcsv($handle, ['卡密', '类型', '面额(元)/天数', '批次', '状态', '有效期', '使用人', '使用时间', '创建时间']);
    foreach ($rows as $row) {
        fputcsv($handle, array_map('cmx_csv_safe', [
            (string)$row['code'],
            (string)$row['kind'] === 'vip' ? '会员' : '余额',
            (string)$row['kind'] === 'vip' ? (string)(int)$row['days'] : cmx_money((int)$row['value_cents']),
            (string)$row['batch'],
            (string)$row['status'],
            (string)($row['expires_at'] ?? ''),
            (string)($row['used_name'] ?? ''),
            (string)($row['used_at'] ?? ''),
            (string)$row['created_at'],
        ]));
    }
    rewind($handle);
    $csv = (string)stream_get_contents($handle);
    fclose($handle);
    audit('cmx.coupons.export', 'coupon', null, ['batch'=>$batch, 'status'=>$status, 'count'=>count($rows)]);
    return (new \LiteBBS\Framework\Response($csv))
        ->header('Content-Type', 'text/csv; charset=utf-8')
        ->header('Content-Disposition', 'attachment; filename="coupons-'.gmdate('Ymd-His').'.csv"');
}

function cmx_admin_charge(\LiteBBS\Framework\Request $request): string
{
    if ($request->method === 'POST') {
        require_post();
        try {
            $user = cmx_admin_user_lookup((string)($request->post['user'] ?? ''));
            if ($user === null) throw new RuntimeException('用户不存在');
            $amount = cmx_parse_money($request->post['amount'] ?? '');
            if ($amount === null || $amount < 100 || $amount > 10000000) throw new RuntimeException('充值金额需在 1.00 至 100000.00 之间');
            $reason = text_slice(trim((string)($request->post['reason'] ?? '')), 0, 120);
            $subject = '手动充值'.($reason !== '' ? '：'.$reason : '');
            $order = cmx_create_order((int)$user['id'], 'charge', $amount, $subject);
            if (!cmx_fulfill_order((string)$order['order_no'], 'manual', 'ADMIN')) throw new RuntimeException('充值订单入账失败');
            audit('cmx.charge.manual', 'user', (int)$user['id'], ['amount_cents'=>$amount, 'order_no'=>$order['order_no'], 'reason'=>$reason]);
            cmx_flash('已为 '.$user['username'].' 手动充值 '.cmx_money($amount).'，订单 '.$order['order_no'].'。');
        } catch (Throwable $error) {
            cmx_flash($error->getMessage(), 'error');
        }
        redirect('/admin/shop/charge?user='.rawurlencode((string)($request->post['user'] ?? '')));
    }
    $query = trim((string)($request->query['user'] ?? ''));
    $user = cmx_admin_user_lookup($query);
    $left = '<form class="cmx-admin-search" method="get" action="/admin/shop/charge"><input class="cmx-input" type="text" name="user" value="'.e($query).'" maxlength="64" placeholder="用户名 / 邮箱 / ID"><button class="cmx-btn" type="submit">查询</button></form>';
    if ($query !== '' && $user === null) $left .= '<p class="cmx-admin-note">未找到该用户。</p>';
    if ($user !== null) {
        $left .= '<div class="cmx-admin-user"><strong>'.e((string)$user['username']).'</strong><span>ID '.(int)$user['id'].' · '.e((string)$user['email']).'</span><b>当前余额 '.e(cmx_price(cmx_wallet_cents((int)$user['id']))).'</b></div>';
        $left .= '<form class="cmx-admin-form" method="post" action="/admin/shop/charge" data-confirm="确认立即到账？"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="user" value="'.e((string)$user['id']).'"><label>充值金额（元）<input class="cmx-input" type="text" name="amount" value="10.00" inputmode="decimal" required></label><label>备注<input class="cmx-input" type="text" name="reason" maxlength="120" placeholder="如：线下转账补单"></label><div class="cmx-admin-form-actions"><button class="cmx-btn is-primary" type="submit">确认充值</button></div></form>';
    }
    $html = '<div class="cmx-admin-cols is-sidebar">';
    $html .= cmx_admin_panel('手动充值', $left, '适用于线下转账或补单，提交后余额立即到账并生成充值订单。');
    $ordersTable = '<div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>订单号</th><th>用户</th><th class="is-money">金额</th><th>备注</th><th>时间</th></tr></thead><tbody>';
    $orders = h('SELECT o.order_no,o.amount_cents,o.subject,o.paid_at,u.username FROM cmx_orders o JOIN users u ON u.id=o.user_id WHERE o.type="charge" AND o.gateway="manual" ORDER BY o.id DESC LIMIT 40')->fetchAll();
    foreach ($orders as $order) {
        $ordersTable .= '<tr><td><code>'.e((string)$order['order_no']).'</code></td><td>'.e((string)$order['username']).'</td><td class="is-money">'.e(cmx_price((int)$order['amount_cents'])).'</td><td>'.e((string)$order['subject']).'</td><td class="is-muted">'.e(substr((string)($order['paid_at'] ?? ''), 0, 16)).'</td></tr>';
    }
    if (!$orders) $ordersTable .= '<tr><td colspan="5">暂无记录</td></tr>';
    $ordersTable .= '</tbody></table></div>';
    $html .= cmx_admin_panel('最近手动充值', $ordersTable, '管理员补单记录', '', 'is-flush');
    return $html.'</div>';
}

function cmx_admin_ref(\LiteBBS\Framework\Request $request): string
{
    if ($request->method === 'POST') {
        require_post();
        try {
            $id = (int)($request->post['id'] ?? 0);
            $action = (string)($request->post['action'] ?? '');
            if (!in_array($action, ['approve','reject'], true)) throw new RuntimeException('未知操作');
            $note = text_slice(trim((string)($request->post['note'] ?? '')), 0, 160);
            if (!CMX_Ref::reviewWithdrawal($id, $action === 'approve', $note)) throw new RuntimeException('提现记录不存在或已处理');
            audit('cmx.ref.'.$action, 'withdrawal', $id, ['note'=>$note]);
            cmx_flash($action === 'approve' ? '提现已通过并标记为已打款。' : '提现已驳回，冻结佣金已释放。');
        } catch (Throwable $error) {
            cmx_flash($error->getMessage(), 'error');
        }
        redirect('/admin/shop/ref');
    }
    $stats = h('SELECT COUNT(*) total,COALESCE(SUM(CASE WHEN status="pending" THEN 1 ELSE 0 END),0) pending_count,COALESCE(SUM(CASE WHEN status="pending" THEN amount_cents ELSE 0 END),0) pending_amount,COALESCE(SUM(CASE WHEN status="paid" THEN amount_cents ELSE 0 END),0) paid_amount FROM cmx_ref_withdrawals')->fetch() ?: [];
    $html = '<div class="cmx-admin-cards is-three"><article class="cmx-admin-card is-money"><span>待审核</span><strong>'.(int)($stats['pending_count'] ?? 0).'</strong><small>'.e(cmx_price((int)($stats['pending_amount'] ?? 0))).' 待处理</small></article><article class="cmx-admin-card is-money"><span>已打款</span><strong>'.e(cmx_price((int)($stats['paid_amount'] ?? 0))).'</strong><small>累计提现</small></article><article class="cmx-admin-card"><span>申请总数</span><strong>'.(int)($stats['total'] ?? 0).'</strong><small>全部记录</small></article></div>';
    $statusFilter = (string)($request->query['status'] ?? '');
    $query = trim((string)($request->query['user'] ?? ''));
    $user = $query !== '' ? cmx_admin_user_lookup($query) : null;
    $where = '1=1';
    $args = [];
    if (in_array($statusFilter, ['pending','paid','rejected'], true)) { $where .= ' AND w.status=?'; $args[] = $statusFilter; }
    if ($query !== '') {
        if ($user === null) $where .= ' AND 1=0';
        else { $where .= ' AND w.user_id=?'; $args[] = (int)$user['id']; }
    }
    $rows = h('SELECT w.*,u.username,u.email FROM cmx_ref_withdrawals w JOIN users u ON u.id=w.user_id WHERE '.$where.' ORDER BY w.id DESC LIMIT 100', $args)->fetchAll();
    $toolbar = '<form class="cmx-admin-search" method="get" action="/admin/shop/ref"><input class="cmx-input" type="text" name="user" value="'.e($query).'" maxlength="64" placeholder="用户名 / 邮箱 / ID"><select name="status"><option value="">全部状态</option><option value="pending"'.($statusFilter === 'pending' ? ' selected' : '').'>待审核</option><option value="paid"'.($statusFilter === 'paid' ? ' selected' : '').'>已打款</option><option value="rejected"'.($statusFilter === 'rejected' ? ' selected' : '').'>已驳回</option></select><button class="cmx-btn" type="submit">筛选</button></form>';
    if ($query !== '' && $user === null) $toolbar .= '<p class="cmx-admin-note">未找到该用户。</p>';
    $table = '<div class="cmx-admin-panel-toolbar">'.$toolbar.'</div><div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>ID</th><th>用户</th><th class="is-money">金额</th><th>方式</th><th>收款账号</th><th>状态</th><th>申请时间</th><th>操作</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $status = (string)$row['status'];
        $statusLabel = match($status) {'paid'=>'已打款', 'rejected'=>'已驳回', default=>'待审核'};
        $statusTone = match($status) {'paid'=>'success', 'rejected'=>'danger', default=>'warn'};
        $actions = $status === 'pending'
            ? '<form class="cmx-admin-review" method="post" action="/admin/shop/ref"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="id" value="'.(int)$row['id'].'"><input class="cmx-input is-inline" type="text" name="note" maxlength="160" placeholder="审核备注"><button class="cmx-btn is-small is-primary" name="action" value="approve" type="submit">通过</button><button class="cmx-btn is-small" name="action" value="reject" type="submit">驳回</button></form>'
            : '<span class="is-muted">'.e((string)($row['admin_note'] !== '' ? $row['admin_note'] : '-')).'</span>';
        $table .= '<tr><td>'.(int)$row['id'].'</td><td>'.e((string)$row['username']).'<br><small>'.e((string)$row['email']).'</small></td><td class="is-money">'.e(cmx_price((int)$row['amount_cents'])).'</td><td>'.e(match((string)$row['channel']) {'balance'=>'余额', 'wechat'=>'微信', default=>'支付宝'}).'</td><td>'.e((string)($row['account'] !== '' ? $row['account'] : '-')).'</td><td>'.cmx_admin_badge($statusLabel, $statusTone).'</td><td class="is-muted">'.e(substr((string)$row['created_at'], 0, 16)).'</td><td>'.$actions.'</td></tr>';
    }
    if (!$rows) $table .= '<tr><td colspan="8">暂无提现申请</td></tr>';
    $table .= '</tbody></table></div>';
    $html .= cmx_admin_panel('提现申请', $table, '审核通过后标记为已打款；驳回将释放冻结佣金。', '', 'is-flush');
    return $html;
}

function cmx_admin_aff(\LiteBBS\Framework\Request $request): string
{
    $query = trim((string)($request->query['user'] ?? ''));
    $kind = (string)($request->query['kind'] ?? '');
    $user = $query !== '' ? cmx_admin_user_lookup($query) : null;
    $where = '1=1';
    $args = [];
    if ($query !== '') {
        if ($user === null) $where .= ' AND 1=0';
        else { $where .= ' AND l.user_id=?'; $args[] = (int)$user['id']; }
    }
    if (in_array($kind, ['charge','post'], true)) { $where .= ' AND l.kind=?'; $args[] = $kind; }
    $stats = h('SELECT COALESCE(SUM(CASE WHEN kind="charge" THEN amount_cents ELSE 0 END),0) charge_total,COALESCE(SUM(CASE WHEN kind="post" THEN amount_cents ELSE 0 END),0) post_total,COALESCE(SUM(amount_cents),0) total,COUNT(*) cnt FROM cmx_ref_logs')->fetch() ?: [];
    $accounts = h('SELECT COALESCE(SUM(earned_cents),0) earned,COALESCE(SUM(withdrawn_cents),0) withdrawn,COALESCE(SUM(pending_cents),0) pending FROM cmx_ref_accounts')->fetch() ?: [];
    $html = '<div class="cmx-admin-cards is-four"><article class="cmx-admin-card is-money"><span>累计佣金</span><strong>'.e(cmx_price((int)($stats['total'] ?? 0))).'</strong><small>'.(int)($stats['cnt'] ?? 0).' 条明细</small></article><article class="cmx-admin-card is-money"><span>充值返佣</span><strong>'.e(cmx_price((int)($stats['charge_total'] ?? 0))).'</strong><small>推广充值分成</small></article><article class="cmx-admin-card is-money"><span>资源分成</span><strong>'.e(cmx_price((int)($stats['post_total'] ?? 0))).'</strong><small>作者销售分成</small></article><article class="cmx-admin-card"><span>待提现</span><strong>'.e(cmx_price((int)($accounts['pending'] ?? 0))).'</strong><small>已提现 '.e(cmx_price((int)($accounts['withdrawn'] ?? 0))).'</small></article></div>';
    $summary = h('SELECT a.*,u.username,(SELECT COUNT(*) FROM cmx_ref_relations r WHERE r.ref_by=a.user_id) ref_count FROM cmx_ref_accounts a JOIN users u ON u.id=a.user_id ORDER BY a.earned_cents DESC LIMIT 100')->fetchAll();
    $now = gmdate('Y-m-d H:i:s');
    $vipIds = [];
    if ($summary) {
        $ids = array_map(static fn(array $row): int => (int)$row['user_id'], $summary);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        foreach (h('SELECT user_id FROM cmx_vips WHERE expires_at>? AND user_id IN ('.$marks.')', array_merge([$now], $ids))->fetchAll(PDO::FETCH_COLUMN) as $vipId) $vipIds[(int)$vipId] = true;
    }
    $summaryTable = '<div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>用户</th><th>推广人数</th><th>返佣比例</th><th class="is-money">累计佣金</th><th class="is-money">可提现</th><th class="is-money">提现中</th><th class="is-money">已提现</th></tr></thead><tbody>';
    foreach ($summary as $row) {
        $rate = isset($vipIds[(int)$row['user_id']]) ? cmx_setting('ref_vip_rate', '15') : cmx_setting('ref_charge_rate', '10');
        $available = max(0, (int)$row['earned_cents'] - (int)$row['withdrawn_cents'] - (int)$row['pending_cents']);
        $summaryTable .= '<tr><td>'.e((string)$row['username']).'</td><td>'.(int)$row['ref_count'].'</td><td>'.e($rate).'%</td><td class="is-money">'.e(cmx_price((int)$row['earned_cents'])).'</td><td class="is-money">'.e(cmx_price($available)).'</td><td class="is-money">'.e(cmx_price((int)$row['pending_cents'])).'</td><td class="is-money">'.e(cmx_price((int)$row['withdrawn_cents'])).'</td></tr>';
    }
    if (!$summary) $summaryTable .= '<tr><td colspan="7">暂无佣金账户</td></tr>';
    $summaryTable .= '</tbody></table></div>';
    $html .= cmx_admin_panel('用户佣金汇总', $summaryTable, '按累计佣金从高到低排序', '', 'is-flush');
    $toolbar = '<form class="cmx-admin-search" method="get" action="/admin/shop/aff"><input class="cmx-input" type="text" name="user" value="'.e($query).'" maxlength="64" placeholder="用户名 / 邮箱 / ID"><select name="kind"><option value="">全部类型</option><option value="charge"'.($kind === 'charge' ? ' selected' : '').'>充值返佣</option><option value="post"'.($kind === 'post' ? ' selected' : '').'>资源分成</option></select><button class="cmx-btn" type="submit">筛选</button></form>';
    if ($query !== '' && $user === null) $toolbar .= '<p class="cmx-admin-note">未找到该用户。</p>';
    $rows = h('SELECT l.*,u.username,t.title FROM cmx_ref_logs l JOIN users u ON u.id=l.user_id LEFT JOIN topics t ON t.id=l.topic_id WHERE '.$where.' ORDER BY l.id DESC LIMIT 200', $args)->fetchAll();
    $detailTable = '<div class="cmx-admin-panel-toolbar">'.$toolbar.'</div><div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>用户</th><th>类型</th><th class="is-money">金额</th><th>订单号</th><th>关联资源</th><th>备注</th><th>时间</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $detailTable .= '<tr><td>'.e((string)$row['username']).'</td><td><span class="cmx-admin-chip">'.((string)$row['kind'] === 'post' ? '资源分成' : '充值返佣').'</span></td><td class="is-money">'.e(cmx_price((int)$row['amount_cents'])).'</td><td><code>'.e((string)$row['order_no']).'</code></td><td>'.((int)($row['topic_id'] ?? 0) > 0 ? '<a href="/t/'.(int)$row['topic_id'].'">'.e((string)($row['title'] ?? '资源已删除')).'</a>' : '-').'</td><td>'.e((string)$row['note']).'</td><td class="is-muted">'.e(substr((string)$row['created_at'], 0, 16)).'</td></tr>';
    }
    if (!$rows) $detailTable .= '<tr><td colspan="7">暂无佣金记录</td></tr>';
    $detailTable .= '</tbody></table></div>';
    return $html.cmx_admin_panel('佣金明细', $detailTable, '最近 200 条佣金与分成记录', '', 'is-flush');
}

function cmx_admin_balance(\LiteBBS\Framework\Request $request): string
{
    if ($request->method === 'POST') {
        require_post();
        try {
            $user = cmx_admin_user_lookup((string)($request->post['user'] ?? ''));
            if ($user === null) throw new RuntimeException('用户不存在');
            $delta = cmx_admin_money($request->post['delta'] ?? '');
            if ($delta === null || $delta === 0 || abs($delta) > 100000000) throw new RuntimeException('调整金额无效');
            $reason = text_slice(trim((string)($request->post['reason'] ?? '')), 0, 120);
            if (text_length($reason) < 2) throw new RuntimeException('请填写调整原因');
            \LiteBBS\Application\transaction_manager()->run(static function () use ($user, $delta, $reason): void {
                cmx_wallet_apply((int)$user['id'], $delta, '管理员调整：'.$reason, 'admin', 0, 'admin:'.bin2hex(random_bytes(12)));
            });
            audit('cmx.balance.adjust', 'user', (int)$user['id'], ['delta_cents'=>$delta, 'reason'=>$reason]);
            cmx_flash('已为 '.$user['username'].' 调整余额 '.($delta > 0 ? '+' : '').cmx_money($delta).'。');
        } catch (Throwable $error) {
            cmx_flash($error->getMessage(), 'error');
        }
        redirect('/admin/shop/balance?user='.rawurlencode((string)($request->post['user'] ?? '')));
    }
    $query = trim((string)($request->query['user'] ?? ''));
    $user = cmx_admin_user_lookup($query);
    $left = '<form class="cmx-admin-search" method="get" action="/admin/shop/balance"><input class="cmx-input" type="text" name="user" value="'.e($query).'" maxlength="64" placeholder="用户名 / 邮箱 / ID"><button class="cmx-btn" type="submit">查询</button></form>';
    if ($query !== '' && $user === null) $left .= '<p class="cmx-admin-note">未找到该用户。</p>';
    if ($user !== null) {
        $wallet = cmx_wallet_cents((int)$user['id']);
        $left .= '<div class="cmx-admin-user"><strong>'.e((string)$user['username']).'</strong><span>ID '.(int)$user['id'].' · '.e((string)$user['email']).'</span><b>当前余额 '.e(cmx_price($wallet)).'</b></div>';
        $left .= '<form class="cmx-admin-form" method="post" action="/admin/shop/balance"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="user" value="'.e((string)$user['id']).'"><label>调整金额（负数扣减）<input class="cmx-input" type="text" name="delta" value="10.00" inputmode="decimal"></label><label>原因<input class="cmx-input" type="text" name="reason" maxlength="120" required placeholder="如：活动奖励"></label><div class="cmx-admin-form-actions"><button class="cmx-btn is-primary" type="submit">提交调整</button></div></form>';
    }
    $html = '<div class="cmx-admin-cols is-sidebar">';
    $html .= cmx_admin_panel('查询会员余额', $left, '按用户名、邮箱或 ID 查询，并可手动增减余额。');
    $logsTable = '<div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>用户</th><th class="is-money">变动</th><th class="is-money">余额</th><th>原因</th><th>时间</th></tr></thead><tbody>';
    $logs = $user !== null
        ? h('SELECT l.*,u.username FROM cmx_wallet_logs l JOIN users u ON u.id=l.user_id WHERE l.user_id=? ORDER BY l.id DESC LIMIT 60', [(int)$user['id']])->fetchAll()
        : h('SELECT l.*,u.username FROM cmx_wallet_logs l JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 60')->fetchAll();
    foreach ($logs as $row) {
        $logsTable .= '<tr><td>'.e((string)$row['username']).'</td><td class="is-money">'.((int)$row['delta_cents'] >= 0 ? '+' : '').e(cmx_money((int)$row['delta_cents'])).'</td><td class="is-money">'.e(cmx_price((int)$row['balance_after'])).'</td><td>'.e(text_slice((string)$row['reason'], 0, 80)).'</td><td class="is-muted">'.e(substr((string)$row['created_at'], 0, 16)).'</td></tr>';
    }
    if (!$logs) $logsTable .= '<tr><td colspan="5">暂无记录</td></tr>';
    $logsTable .= '</tbody></table></div>';
    $html .= cmx_admin_panel($user !== null ? '余额变动 · '.$user['username'] : '最近余额变动', $logsTable, '最近 60 条余额流水', '', 'is-flush');
    return $html.'</div>';
}

function cmx_admin_vip(\LiteBBS\Framework\Request $request): string
{
    if ($request->method === 'POST') {
        require_post();
        try {
            $action = (string)($request->post['action'] ?? 'grant');
            $user = cmx_admin_user_lookup((string)($request->post['user'] ?? ''));
            if ($user === null) throw new RuntimeException('用户不存在');
            if ($action === 'revoke') {
                \LiteBBS\Application\transaction_manager()->run(static function () use ($user): void {
                    h('DELETE FROM cmx_vips WHERE user_id=?', [(int)$user['id']]);
                });
                audit('cmx.vip.revoke', 'user', (int)$user['id']);
                cmx_flash('已取消 '.$user['username'].' 的会员。');
            } else {
                $days = (int)($request->post['days'] ?? 0);
                if ($days < 1 || $days > 3650) throw new RuntimeException('会员天数无效');
                \LiteBBS\Application\transaction_manager()->run(static function () use ($user, $days): void {
                    cmx_vip_extend((int)$user['id'], $days, 'admin', 'admin');
                });
                audit('cmx.vip.grant', 'user', (int)$user['id'], ['days'=>$days]);
                cmx_flash('已为 '.$user['username'].' 增加 '.$days.' 天会员。');
            }
        } catch (Throwable $error) {
            cmx_flash($error->getMessage(), 'error');
        }
        redirect('/admin/shop/vip');
    }
    $now = gmdate('Y-m-d H:i:s');
    $rows = h('SELECT v.*,u.username,u.email FROM cmx_vips v JOIN users u ON u.id=v.user_id WHERE v.expires_at>? ORDER BY v.expires_at ASC LIMIT 200', [$now])->fetchAll();
    $grant = '<form class="cmx-admin-form" method="post" action="/admin/shop/vip"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="grant"><label>用户（用户名 / 邮箱 / ID）<input class="cmx-input" type="text" name="user" required placeholder="输入用户标识"></label><label>增加天数<input class="cmx-input" type="number" name="days" value="30" min="1" max="3650"></label><div class="cmx-admin-form-actions"><button class="cmx-btn is-primary" type="submit">授予会员</button></div></form>';
    $revoke = '<form class="cmx-admin-form" method="post" action="/admin/shop/vip" data-confirm="确认取消该用户会员？"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="revoke"><label>取消会员<input class="cmx-input" type="text" name="user" required placeholder="用户名 / 邮箱 / ID"></label><div class="cmx-admin-form-actions"><button class="cmx-btn is-red" type="submit">取消会员</button></div></form>';
    $html = '<div class="cmx-admin-cols is-sidebar">';
    $html .= cmx_admin_panel('授予 / 取消会员', $grant.'<hr class="cmx-admin-divider">'.$revoke, '授予会在现有到期时间上顺延；取消会立即移除 VIP。');
    $memberTable = '<div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>用户</th><th>套餐</th><th>到期时间</th><th class="is-money">剩余</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $days = max(0, (int)floor((strtotime((string)$row['expires_at'].' UTC') - time()) / 86400));
        $memberTable .= '<tr><td>'.e((string)$row['username']).'</td><td>'.e((string)$row['plan_id']).'</td><td class="is-muted">'.e(substr((string)$row['expires_at'], 0, 16)).'</td><td class="is-money">'.cmx_admin_badge($days.' 天', $days <= 7 ? 'warn' : 'success').'</td></tr>';
    }
    if (!$rows) $memberTable .= '<tr><td colspan="4">暂无有效会员</td></tr>';
    $memberTable .= '</tbody></table></div>';
    $html .= cmx_admin_panel('有效会员', $memberTable, '按到期时间从近到远排序', '', 'is-flush');
    return $html.'</div>';
}

function cmx_admin_downloads(\LiteBBS\Framework\Request $request): string
{
    $before = max(0, (int)($request->query['before'] ?? 0));
    $where = '1=1';
    $args = [];
    if ($before > 0) { $where .= ' AND d.id<?'; $args[] = $before; }
    $rows = h('SELECT d.*,u.username,t.title FROM cmx_download_logs d LEFT JOIN users u ON u.id=d.user_id LEFT JOIN topics t ON t.id=d.topic_id WHERE '.$where.' ORDER BY d.id DESC LIMIT 101', $args)->fetchAll();
    $hasMore = count($rows) > 100;
    if ($hasMore) array_pop($rows);
    $table = '<div class="cmx-admin-table-wrap"><table class="cmx-admin-table"><thead><tr><th>用户</th><th>资源</th><th>IP Hash</th><th>时间</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $table .= '<tr><td>'.e((string)($row['username'] ?? '游客')).'</td><td>'.($row['topic_id'] ? '<a href="/t/'.(int)$row['topic_id'].'" target="_blank" rel="noopener">'.e((string)($row['title'] ?? '已删除')).'</a>' : '-').'</td><td><code>'.e(substr((string)$row['ip_hash'], 0, 12)).'</code></td><td class="is-muted">'.e(substr((string)$row['created_at'], 0, 16)).'</td></tr>';
    }
    if (!$rows) $table .= '<tr><td colspan="4">暂无下载记录</td></tr>';
    $table .= '</tbody></table></div>';
    if ($hasMore && $rows) $table .= '<nav class="cmx-admin-pager"><a class="cmx-btn is-small" href="/admin/shop/downloads?before='.(int)end($rows)['id'].'">下一页</a></nav>';
    return cmx_admin_panel('下载记录', $table, '资源下载审计日志（IP 仅保留哈希）', '', 'is-flush');
}

function cmx_admin_topics(\LiteBBS\Framework\Request $request): string
{
    if ($request->method === 'POST') {
        require_post();
        try {
            $topicId = (int)($request->post['topic_id'] ?? 0);
            $topic = h('SELECT id,title FROM topics WHERE id=? AND status="normal"', [$topicId])->fetch();
            if (!is_array($topic)) throw new RuntimeException('主题不存在');
            $payMode = (string)($request->post['pay_mode'] ?? 'free');
            if (!in_array($payMode, ['free','paid','vip','login'], true)) $payMode = 'free';
            $price = cmx_parse_money($request->post['price'] ?? '');
            if ($price === null) $price = 0;
            if ($price > 0 && $payMode === 'free') $payMode = 'paid';
            $url = trim((string)($request->post['download_url'] ?? ''));
            if ($url !== '' && !preg_match('~^(?:https?://|/(?!/))~i', $url)) throw new RuntimeException('下载地址必须是 http(s) 或站内路径');
            cmx_topic_meta_save($topicId, $price, $payMode, text_slice($url, 0, 1000), text_slice(trim((string)($request->post['download_password'] ?? '')), 0, 100), text_slice(trim((string)($request->post['download_note'] ?? '')), 0, 255));
            invalidate('topic:'.$topicId);
            audit('cmx.topic.meta', 'topic', $topicId, ['pay_mode'=>$payMode, 'price_cents'=>$price]);
            cmx_flash('已更新《'.$topic['title'].'》的付费与下载设置。');
        } catch (Throwable $error) {
            cmx_flash($error->getMessage(), 'error');
        }
        redirect('/admin/shop/topics'.((string)($request->post['q'] ?? '') !== '' ? '?q='.rawurlencode((string)$request->post['q']) : ''));
    }
    $query = trim((string)($request->query['q'] ?? ''));
    $where = 't.status="normal"';
    $args = [];
    if ($query !== '') {
        if (ctype_digit($query)) { $where .= ' AND t.id=?'; $args[] = (int)$query; }
        else { $where .= ' AND t.title LIKE ?'; $args[] = $query.'%'; }
    }
    $rows = h('SELECT t.id,t.title,t.user_id,u.username,m.price_cents,m.pay_mode,m.download_url,m.download_password,m.download_note FROM topics t JOIN users u ON u.id=t.user_id LEFT JOIN cmx_topic_meta m ON m.topic_id=t.id WHERE '.$where.' ORDER BY t.id DESC LIMIT 60', $args)->fetchAll();
    $toolbar = '<form class="cmx-admin-search" method="get" action="/admin/shop/topics"><input class="cmx-input" type="text" name="q" value="'.e($query).'" maxlength="120" placeholder="主题 ID 或标题前缀"><button class="cmx-btn" type="submit">搜索</button></form><a class="cmx-btn" href="/new" target="_blank" rel="noopener">发布资源</a>';
    $list = '<div class="cmx-admin-panel-toolbar">'.$toolbar.'</div><div class="cmx-admin-topic-list">';
    foreach ($rows as $row) {
        $price = (int)($row['price_cents'] ?? 0);
        $mode = (string)($row['pay_mode'] ?? 'free');
        $modeLabel = match($mode) {'paid'=>'付费', 'vip'=>'VIP', 'login'=>'登录可见', default=>'免费'};
        $list .= '<details class="cmx-admin-topic"><summary><span><a href="/t/'.(int)$row['id'].'" target="_blank" rel="noopener">'.e((string)$row['title']).'</a><small>#'.(int)$row['id'].' · '.e((string)$row['username']).'</small></span><b>'.cmx_admin_badge($price > 0 ? cmx_price($price) : '免费', $price > 0 ? 'info' : 'muted').cmx_admin_badge($modeLabel, 'muted').'</b></summary><form class="cmx-admin-form is-grid" method="post" action="/admin/shop/topics"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="topic_id" value="'.(int)$row['id'].'"><input type="hidden" name="q" value="'.e($query).'"><label>价格<input class="cmx-input" type="text" name="price" value="'.($price > 0 ? e(cmx_money($price)) : '').'" inputmode="decimal"></label><label>模式<select name="pay_mode">';
        foreach (['free'=>'免费','paid'=>'付费','vip'=>'VIP','login'=>'登录可见'] as $value=>$label) $list .= '<option value="'.$value.'"'.($mode === $value ? ' selected' : '').'>'.$label.'</option>';
        $list .= '</select></label><label class="is-wide">下载地址<input class="cmx-input" type="text" name="download_url" value="'.e((string)($row['download_url'] ?? '')).'" maxlength="1000" placeholder="https:// 或 /站内路径"></label><label>提取密码<input class="cmx-input" type="text" name="download_password" value="'.e((string)($row['download_password'] ?? '')).'" maxlength="100"></label><label>下载说明<input class="cmx-input" type="text" name="download_note" value="'.e((string)($row['download_note'] ?? '')).'" maxlength="255"></label><div class="cmx-admin-form-actions"><button class="cmx-btn is-primary" type="submit">保存设置</button></div></form></details>';
    }
    if (!$rows) $list .= '<p class="cmx-admin-empty">没有匹配的主题。</p>';
    $list .= '</div>';
    return cmx_admin_panel('资源定价', $list, '为资源设置价格、付费模式与下载信息', '', 'is-flush');
}

function cmx_admin_settings(\LiteBBS\Framework\Request $request): string
{
    if ($request->method === 'POST') {
        require_post();
        try {
            $action = (string)($request->post['action'] ?? 'save');
            if ($action === 'generate_secret') {
                CMX_Config::save(['token_secret'=>bin2hex(random_bytes(24))]);
                audit('cmx.settings.secret', 'theme', 0);
                cmx_flash('下载令牌密钥已重新生成。');
                redirect('/admin/shop/settings');
            }
            $values = [];
            $values['currency_name'] = text_slice(trim((string)($request->post['currency_name'] ?? '金币')), 0, 12) ?: '金币';
            $values['currency_symbol'] = text_slice(trim((string)($request->post['currency_symbol'] ?? '¥')), 0, 4) ?: '¥';
            $values['vip_name'] = text_slice(trim((string)($request->post['vip_name'] ?? 'VIP会员')), 0, 20) ?: 'VIP会员';
            $values['topbar_note'] = text_slice(trim((string)($request->post['topbar_note'] ?? '')), 0, 120);
            $values['shop_notice'] = text_slice(trim((string)($request->post['shop_notice'] ?? '')), 0, 200);
            $plans = json_decode((string)($request->post['vip_plans'] ?? '[]'), true);
            if (!is_array($plans) || $plans === []) throw new RuntimeException('会员套餐 JSON 必须是非空数组');
            $cleanPlans = [];
            foreach ($plans as $plan) {
                if (!is_array($plan)) throw new RuntimeException('会员套餐格式无效');
                $id = (string)($plan['id'] ?? '');
                $name = text_slice(trim((string)($plan['name'] ?? '')), 0, 40);
                $days = (int)($plan['days'] ?? 0);
                $price = cmx_parse_money($plan['price'] ?? '');
                if (!preg_match('/^[a-z][a-z0-9_-]{0,31}$/D', $id) || $name === '' || $days < 1 || $days > 3650 || $price === null) throw new RuntimeException('会员套餐字段无效：'.$id);
                if (isset($cleanPlans[$id])) throw new RuntimeException('会员套餐 ID 重复：'.$id);
                $cleanPlans[$id] = ['id'=>$id, 'name'=>$name, 'days'=>$days, 'price'=>cmx_money($price)];
            }
            $values['vip_plans'] = json_encode(array_values($cleanPlans), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?: '[]';
            $presets = [];
            foreach (explode(',', (string)($request->post['recharge_presets'] ?? '')) as $preset) {
                $cents = cmx_parse_money($preset);
                if ($cents !== null && $cents >= 100 && $cents <= 10000000) $presets[] = cmx_money($cents);
            }
            if (!$presets) throw new RuntimeException('至少配置一个有效充值金额');
            $values['recharge_presets'] = implode(',', array_values(array_unique($presets)));
            foreach (['download_daily_limit'=>[1, 1000], 'vip_download_daily_limit'=>[1, 1000], 'token_ttl'=>[60, 3600]] as $key=>$range) {
                $number = (int)($request->post[$key] ?? 0);
                if ($number < $range[0] || $number > $range[1]) throw new RuntimeException($key.' 超出范围');
                $values[$key] = (string)$number;
            }
            $values['download_require_login'] = ($request->post['download_require_login'] ?? '') === '1' ? '1' : '0';
            $secret = trim((string)($request->post['token_secret'] ?? ''));
            if ($secret !== '') {
                if (!preg_match('/^[A-Za-z0-9._-]{16,128}$/D', $secret)) throw new RuntimeException('下载令牌密钥需为 16-128 位字母数字');
                $values['token_secret'] = $secret;
            }
            $values['ref_enabled'] = ($request->post['ref_enabled'] ?? '') === '1' ? '1' : '0';
            foreach (['ref_charge_rate'=>'10', 'ref_vip_rate'=>'15', 'ref_post_rate'=>'10'] as $key=>$fallback) {
                $rate = (float)($request->post[$key] ?? $fallback);
                if (!is_finite($rate) || $rate < 0 || $rate > 100) throw new RuntimeException($key.' 需为 0-100 的比例');
                $values[$key] = rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.') ?: '0';
            }
            $minWithdraw = cmx_parse_money($request->post['ref_min_withdraw'] ?? '10.00');
            if ($minWithdraw === null) throw new RuntimeException('最低提现金额无效');
            $values['ref_min_withdraw'] = cmx_money($minWithdraw);
            CMX_Config::save($values);
            audit('cmx.settings.save', 'theme', 0);
            cmx_flash('商城设置已保存。');
        } catch (Throwable $error) {
            cmx_flash($error->getMessage(), 'error');
        }
        redirect('/admin/shop/settings');
    }
    $cfg = CMX_Config::all();
    $plans = json_encode(json_decode(CMX_Config::get('vip_plans', '[]'), true) ?: [], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?: '[]';
    $enabled = static fn(string $key): string => cmx_setting($key, '0') === '1' ? ' checked' : '';
    $symbol = e(cmx_setting('currency_symbol', '¥'));
    $html = cmx_admin_intro('配置商城的货币、会员套餐、下载权限与推广返佣。易支付、支付宝官方等支付通道请前往 <a href="/admin/shop/payments">支付设置</a> 管理。');
    $html .= '<form class="cmx-admin-form-stack" method="post" action="/admin/shop/settings"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="save">';
    $basic = '<div class="cmx-admin-field-grid"><label>货币名称<input class="cmx-input" type="text" name="currency_name" value="'.e(cmx_setting('currency_name', '金币')).'" maxlength="12"></label><label>货币符号<input class="cmx-input" type="text" name="currency_symbol" value="'.$symbol.'" maxlength="4"></label><label>会员名称<input class="cmx-input" type="text" name="vip_name" value="'.e(cmx_setting('vip_name', 'VIP会员')).'" maxlength="20"></label><label>顶栏标语<input class="cmx-input" type="text" name="topbar_note" value="'.e(cmx_setting('topbar_note')).'" maxlength="120"></label><label class="is-wide">商城公告<textarea class="cmx-input" name="shop_notice" rows="3" maxlength="200" placeholder="展示在商城页面的公告">'.e(cmx_setting('shop_notice')).'</textarea></label></div>';
    $html .= cmx_admin_panel('基础信息', $basic, '会员端展示的货币、会员名称与公告');
    $plansField = '<div class="cmx-admin-field-grid"><label class="is-wide">会员套餐 JSON<textarea class="cmx-input is-code" name="vip_plans" rows="9">'.e($plans).'</textarea><small>每项包含 id、name、days、price，price 单位为元。</small></label><label class="is-wide">充值预设金额（逗号分隔）<input class="cmx-input" type="text" name="recharge_presets" value="'.e(cmx_setting('recharge_presets', '10,30,50,100,200,500')).'"><small>至少保留一个有效金额。</small></label></div>';
    $html .= cmx_admin_panel('会员与充值', $plansField, '控制前台 VIP 套餐与快捷充值金额');
    $download = '<div class="cmx-admin-field-grid"><label>普通会员每日下载<input class="cmx-input" type="number" name="download_daily_limit" value="'.(int)cmx_setting('download_daily_limit', '10').'" min="1" max="1000"></label><label>VIP 每日下载<input class="cmx-input" type="number" name="vip_download_daily_limit" value="'.(int)cmx_setting('vip_download_daily_limit', '50').'" min="1" max="1000"></label><label>下载令牌有效期（秒）<input class="cmx-input" type="number" name="token_ttl" value="'.(int)cmx_setting('token_ttl', '600').'" min="60" max="3600"></label><label class="cmx-check is-wide"><input type="checkbox" name="download_require_login" value="1"'.(cmx_setting('download_require_login', '1') === '1' ? ' checked' : '').'> 免费资源下载需登录</label><label class="is-wide">下载令牌密钥（留空不改）<input class="cmx-input" type="password" name="token_secret" autocomplete="new-password" maxlength="128" placeholder="至少 16 位字母数字，可留空保持原值"></label></div>';
    $html .= cmx_admin_panel('下载与令牌', $download, '下载频率限制与专用下载链接签名');
    $ref = '<div class="cmx-admin-field-grid"><label class="cmx-check is-wide"><input type="checkbox" name="ref_enabled" value="1"'.$enabled('ref_enabled').'> 启用充值返佣</label><label>普通用户返佣比例（%）<input class="cmx-input" type="number" name="ref_charge_rate" value="'.e(cmx_setting('ref_charge_rate', '10')).'" min="0" max="100" step="0.01"></label><label>VIP 推荐人返佣比例（%）<input class="cmx-input" type="number" name="ref_vip_rate" value="'.e(cmx_setting('ref_vip_rate', '15')).'" min="0" max="100" step="0.01"></label><label>资源作者分成比例（%）<input class="cmx-input" type="number" name="ref_post_rate" value="'.e(cmx_setting('ref_post_rate', '10')).'" min="0" max="100" step="0.01"></label><label>最低提现金额（元）<input class="cmx-input" type="text" name="ref_min_withdraw" value="'.e(cmx_setting('ref_min_withdraw', '10.00')).'" inputmode="decimal"></label></div>';
    $html .= cmx_admin_panel('推广返佣', $ref, '推广充值、作者分成与提现门槛');
    $html .= '<div class="cmx-admin-savebar"><p>保存后立即生效，部分设置可能需要等待缓存刷新。</p><button class="cmx-btn is-primary" type="submit">保存设置</button></div></form>';
    $maintain = '<form class="cmx-admin-rowform" method="post" action="/admin/shop/settings" data-confirm="确认重新生成下载密钥？旧下载链接将立即失效。"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="generate_secret"><button class="cmx-btn is-red" type="submit">重新生成下载密钥</button></form>';
    $html .= cmx_admin_panel('维护操作', $maintain, '重新生成后，已签发的下载链接将全部失效。');
    return $html;
}

function cmx_admin_payments(\LiteBBS\Framework\Request $request): string
{
    if ($request->method === 'POST') {
        require_post();
        try {
            $values = [];
            $values['epay_enabled'] = ($request->post['epay_enabled'] ?? '') === '1' ? '1' : '0';
            $values['epay_url'] = rtrim(trim((string)($request->post['epay_url'] ?? '')), '/');
            if ($values['epay_url'] !== '' && !preg_match('~^https?://~i', $values['epay_url'])) throw new RuntimeException('易支付接口地址无效');
            $values['epay_pid'] = text_slice(trim((string)($request->post['epay_pid'] ?? '')), 0, 32);
            $epayKey = trim((string)($request->post['epay_key'] ?? ''));
            if ($epayKey !== '') $values['epay_key'] = text_slice($epayKey, 0, 128);
            $types = array_values(array_intersect(array_map('trim', explode(',', (string)($request->post['epay_types'] ?? ''))), ['alipay','wxpay']));
            $values['epay_types'] = implode(',', $types ?: ['alipay','wxpay']);
            $values['alipay_enabled'] = ($request->post['alipay_enabled'] ?? '') === '1' ? '1' : '0';
            $values['alipay_app_id'] = text_slice(trim((string)($request->post['alipay_app_id'] ?? '')), 0, 64);
            $alipayPrivate = trim((string)($request->post['alipay_private_key'] ?? ''));
            if ($alipayPrivate !== '') $values['alipay_private_key'] = text_slice($alipayPrivate, 0, 8000);
            $alipayPublic = trim((string)($request->post['alipay_public_key'] ?? ''));
            if ($alipayPublic !== '') $values['alipay_public_key'] = text_slice($alipayPublic, 0, 4000);
            $gateway = trim((string)($request->post['alipay_gateway'] ?? ''));
            if ($gateway !== '' && !preg_match('~^https?://~i', $gateway)) throw new RuntimeException('支付宝网关地址无效');
            $values['alipay_gateway'] = $gateway !== '' ? $gateway : 'https://openapi.alipay.com/gateway.do';
            CMX_Config::save($values);
            audit('cmx.payments.save', 'theme', 0);
            cmx_flash('支付设置已保存。');
        } catch (Throwable $error) {
            cmx_flash($error->getMessage(), 'error');
        }
        redirect('/admin/shop/payments');
    }
    $base = cmx_base_url($request);
    $checked = static fn(string $key): string => cmx_setting($key, '0') === '1' ? ' checked' : '';
    $epayReady = cmx_setting('epay_enabled') === '1' && cmx_setting('epay_url') !== '' && cmx_setting('epay_pid') !== '' && cmx_setting('epay_key') !== '';
    $alipayReady = cmx_setting('alipay_enabled') === '1' && cmx_setting('alipay_app_id') !== '' && cmx_setting('alipay_private_key') !== '' && cmx_setting('alipay_public_key') !== '';
    $badge = static fn(bool $ok): string => $ok ? cmx_admin_badge('已就绪', 'success') : cmx_admin_badge('未配置完成', 'warn');
    $html = cmx_admin_intro('余额支付与卡密兑换为内置通道，无需配置。第三方支付按需启用；密钥使用 AES-256-GCM 加密存储，留空表示保持原值。');
    $html .= '<form class="cmx-admin-form-stack" method="post" action="/admin/shop/payments"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="save">';
    $epay = '<label class="cmx-admin-switch"><input type="checkbox" name="epay_enabled" value="1"'.$checked('epay_enabled').'><span><strong>启用易支付</strong><small>兼容彩虹易支付协议的第三方聚合支付。</small></span></label>';
    $epay .= '<div class="cmx-admin-field-grid"><label class="is-wide">接口地址<input class="cmx-input" type="text" name="epay_url" value="'.e(cmx_setting('epay_url')).'" placeholder="https://pay.example.com"></label><label>商户 PID<input class="cmx-input" type="text" name="epay_pid" value="'.e(cmx_setting('epay_pid')).'" maxlength="32"></label><label>商户密钥（留空不改）<input class="cmx-input" type="password" name="epay_key" autocomplete="new-password" maxlength="128" placeholder="已保存的密钥不会显示"></label><label>可用通道<input class="cmx-input" type="text" name="epay_types" value="'.e(cmx_setting('epay_types', 'alipay,wxpay')).'"><small>可选值：alipay,wxpay，逗号分隔。</small></label></div>';
    $epay .= '<div class="cmx-admin-callbacks"><h3>回调地址</h3><div class="cmx-admin-field-grid"><label class="is-wide">异步通知地址（自动）<input class="cmx-input" type="text" value="'.e($base.'/shop/notify/epay').'" readonly></label><label class="is-wide">同步返回地址（自动）<input class="cmx-input" type="text" value="'.e($base.'/shop/return/epay').'" readonly></label></div></div>';
    $html .= cmx_admin_panel('易支付', $epay, '异步通知用于确认到账，请在支付平台保留默认配置。', $badge($epayReady));
    $alipay = '<label class="cmx-admin-switch"><input type="checkbox" name="alipay_enabled" value="1"'.$checked('alipay_enabled').'><span><strong>启用支付宝官方通道</strong><small>使用支付宝开放平台应用直连，需配置应用密钥。</small></span></label>';
    $alipay .= '<div class="cmx-admin-field-grid"><label>App ID<input class="cmx-input" type="text" name="alipay_app_id" value="'.e(cmx_setting('alipay_app_id')).'" maxlength="64"></label><label>网关地址<input class="cmx-input" type="text" name="alipay_gateway" value="'.e(cmx_setting('alipay_gateway', 'https://openapi.alipay.com/gateway.do')).'"></label><label class="is-wide">应用私钥（留空不改）<textarea class="cmx-input is-code" name="alipay_private_key" rows="4" placeholder="-----BEGIN RSA PRIVATE KEY-----"></textarea></label><label class="is-wide">支付宝公钥（留空不改）<textarea class="cmx-input is-code" name="alipay_public_key" rows="4" placeholder="-----BEGIN PUBLIC KEY-----"></textarea></label></div>';
    $html .= cmx_admin_panel('支付宝官方', $alipay, '密钥以 AES-256-GCM 加密保存，填写后不会回显。', $badge($alipayReady));
    $html .= '<div class="cmx-admin-savebar"><p>保存后立即生效，未启用的通道不会出现在前台支付方式中。</p><button class="cmx-btn is-primary" type="submit">保存支付设置</button></div></form>';
    return $html;
}

