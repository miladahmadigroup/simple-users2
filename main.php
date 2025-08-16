<?php
/**
 * افزونه ساده مدیریت کاربران
 */

class SimpleUserPlugin {
    
    public function __construct() {
        add_action('plugin_loaded', [$this, 'init']);
        add_filter('admin_menu_items', [$this, 'addAdminMenu']);
    }
    
    public function init() {
        $this->createTables();
    }
    
    private function createTables() {
        global $db;
        
        try {
            $db->exec("
                CREATE TABLE IF NOT EXISTS `simple_users` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `name` varchar(255) NOT NULL,
                    `email` varchar(255) NOT NULL UNIQUE,
                    `password` varchar(255) NOT NULL,
                    `status` enum('active','inactive') DEFAULT 'active',
                    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } catch (Exception $e) {
            error_log('Simple User Plugin: ' . $e->getMessage());
        }
    }
    
    public function addAdminMenu($menuItems) {
        $menuItems[] = [
            'title' => 'کاربران ساده',
            'url' => BASE_URL . '/plugins/simple-users/admin/users.php',
            'icon' => 'fas fa-users'
        ];
        
        return $menuItems;
    }
}

new SimpleUserPlugin();