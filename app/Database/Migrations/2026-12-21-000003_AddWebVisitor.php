<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWebVisitor extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS `c_visitors` (
  `id` mediumint unsigned NOT NULL AUTO_INCREMENT,
  `slug` text,
  `ip_address` varchar(255) DEFAULT NULL,
  `ip_country` varchar(255) DEFAULT NULL,
  `ip_regionName` varchar(255) DEFAULT NULL,
  `ip_city` varchar(255) DEFAULT NULL,
  `ip_lat` varchar(255) DEFAULT NULL,
  `ip_lon` varchar(255) DEFAULT NULL,
  `ip_isp` varchar(255) DEFAULT NULL,
  `timestamp` datetime DEFAULT NULL,
  `hits` varchar(255) DEFAULT NULL,
  `sort` mediumint DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `active` tinyint unsigned NOT NULL DEFAULT 1,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_c_visitors_visit` (`timestamp`, `ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        $this->db->query(<<<'SQL'
INSERT INTO `c_menus` (`name`, `parent`, `controller`, `slug`, `icon`, `permission`, `type`, `category_id`, `category`, `sort`, `active`)
SELECT 'Pengaturan Opac', 0, 'pengaturan-opac', 'pengaturan-opac', 'fas fa-globe', 'access', 'menu', 1, 'backend-menu', 83, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `c_menus` menu WHERE menu.controller = 'pengaturan-opac')
SQL);

        $this->db->query(<<<'SQL'
INSERT INTO `c_menus` (`name`, `parent`, `controller`, `slug`, `icon`, `permission`, `type`, `category_id`, `category`, `sort`, `active`)
SELECT 'Pengunjung Web', parent.id, 'web-visitor', 'web-visitor', 'fas fa-chart-line', 'access|index|edit',
       'menu', 1, 'backend-menu', 9, 1
FROM `c_menus` parent
WHERE parent.controller = 'pengaturan-opac'
  AND NOT EXISTS (SELECT 1 FROM `c_menus` menu WHERE menu.controller = 'web-visitor')
SQL);

        $this->db->query(<<<'SQL'
UPDATE `c_menus` menu
JOIN `c_menus` parent ON parent.controller = 'pengaturan-opac'
SET menu.parent = parent.id, menu.permission = 'access|index|edit', menu.sort = 9
WHERE menu.controller = 'web-visitor'
SQL);

        $this->db->query(<<<'SQL'
INSERT INTO `auth_permissions` (`name`, `route`, `menu`, `description`)
SELECT 'pengaturan-opac/access', 'pengaturan-opac', 'Pengaturan Opac', 'Akses menu Pengaturan Opac'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `auth_permissions` permission WHERE permission.name = 'pengaturan-opac/access')
SQL);

        $this->db->query(<<<'SQL'
INSERT INTO `auth_permissions` (`name`, `route`, `menu`, `description`)
SELECT CONCAT('web-visitor/', actions.action), 'web-visitor',
       'Pengunjung Web', CONCAT('Permission ', actions.action, ' menu Pengunjung Web')
FROM (SELECT 'access' AS action UNION ALL SELECT 'index' UNION ALL SELECT 'edit') actions
WHERE NOT EXISTS (
    SELECT 1 FROM `auth_permissions` permission
    WHERE permission.name = CONCAT('web-visitor/', actions.action)
)
SQL);

        $this->db->query(<<<'SQL'
INSERT INTO `auth_groups_permissions` (`group_id`, `permission_id`, `category`, `branch_id`)
SELECT admin_group.id, new_permission.id, 0, 0
FROM `auth_groups` admin_group
JOIN `auth_permissions` new_permission ON new_permission.route IN ('web-visitor', 'pengaturan-opac')
WHERE admin_group.name = 'admin'
  AND NOT EXISTS (
      SELECT 1 FROM `auth_groups_permissions` existing
      WHERE existing.group_id = admin_group.id
        AND existing.permission_id = new_permission.id
  )
SQL);

        $this->db->query(<<<'SQL'
INSERT INTO `settingparameters` (`Name`, `Value`)
SELECT 'is_web_visitor', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `settingparameters` WHERE `Name` = 'is_web_visitor')
SQL);
    }

    public function down()
    {
        $ids = array_column($this->db->table('auth_permissions')->select('id')
            ->where('route', 'web-visitor')->get()->getResultArray(), 'id');
        if ($ids) {
            $this->db->table('auth_groups_permissions')->whereIn('permission_id', $ids)->delete();
            $this->db->table('auth_permissions')->whereIn('id', $ids)->delete();
        }
        $this->db->table('c_menus')->where('controller', 'web-visitor')->delete();
        // Tabel c_visitors sudah ada sebelum migrasi ini, jadi tidak dihapus
    }
}
