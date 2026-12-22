<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLayananEksternal extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS `layanan_eksternal` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `link` varchar(500) NOT NULL,
  `logo` varchar(255) NOT NULL,
  `sort` int unsigned NOT NULL DEFAULT 1,
  `active` tinyint unsigned NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        $this->db->query(<<<'SQL'
-- AddLayananEksternal: apply after RBAC replacement so sync does not erase it.
INSERT INTO `c_menus` (`name`, `parent`, `controller`, `slug`, `icon`, `permission`, `type`, `category_id`, `category`, `sort`, `active`)
SELECT 'Layanan Eksternal', 0, 'layanan-eksternal', 'layanan-eksternal', 'fas fa-external-link-alt',
       'access|index|create|edit|delete', 'menu', 1, 'backend-menu', 4, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `c_menus` menu WHERE menu.controller = 'layanan-eksternal')
SQL);

        $this->db->query(<<<'SQL'
INSERT INTO `auth_permissions` (`name`, `route`, `menu`, `description`)
SELECT CONCAT('layanan-eksternal/', actions.action), 'layanan-eksternal',
       'Layanan Eksternal', CONCAT('Permission ', actions.action, ' menu Layanan Eksternal')
FROM (SELECT 'access' AS action UNION ALL SELECT 'index' UNION ALL SELECT 'create' UNION ALL SELECT 'edit' UNION ALL SELECT 'delete') actions
WHERE NOT EXISTS (
    SELECT 1 FROM `auth_permissions` permission
    WHERE permission.name = CONCAT('layanan-eksternal/', actions.action)
)
SQL);

        $this->db->query(<<<'SQL'
-- Hak akses disamakan dengan menu Banner
INSERT INTO `auth_groups_permissions` (`group_id`, `permission_id`, `category`, `branch_id`)
SELECT source_grant.group_id, new_permission.id, source_grant.category, source_grant.branch_id
FROM `auth_permissions` source_permission
JOIN `auth_groups_permissions` source_grant ON source_grant.permission_id = source_permission.id
JOIN `auth_permissions` new_permission ON new_permission.route = 'layanan-eksternal'
  AND SUBSTRING_INDEX(new_permission.name, '/', -1) = SUBSTRING_INDEX(source_permission.name, '/', -1)
WHERE source_permission.name IN ('cms/banner/access', 'cms/banner/index', 'cms/banner/create', 'cms/banner/edit', 'cms/banner/delete')
  AND NOT EXISTS (
      SELECT 1 FROM `auth_groups_permissions` existing
      WHERE existing.group_id = source_grant.group_id
        AND existing.permission_id = new_permission.id
        AND existing.branch_id <=> source_grant.branch_id
  )
SQL);

        $this->db->query(<<<'SQL'
-- Admin selalu mendapat akses, walaupun menu Banner belum punya hak akses
INSERT INTO `auth_groups_permissions` (`group_id`, `permission_id`, `category`, `branch_id`)
SELECT admin_group.id, new_permission.id, 0, 0
FROM `auth_groups` admin_group
JOIN `auth_permissions` new_permission ON new_permission.route = 'layanan-eksternal'
WHERE admin_group.name = 'admin'
  AND NOT EXISTS (
      SELECT 1 FROM `auth_groups_permissions` existing
      WHERE existing.group_id = admin_group.id
        AND existing.permission_id = new_permission.id
  )
SQL);
    }

    public function down()
    {
        $ids = array_column($this->db->table('auth_permissions')->select('id')
            ->where('route', 'layanan-eksternal')->get()->getResultArray(), 'id');
        if ($ids) {
            $this->db->table('auth_groups_permissions')->whereIn('permission_id', $ids)->delete();
            $this->db->table('auth_permissions')->whereIn('id', $ids)->delete();
        }
        $this->db->table('c_menus')->where('controller', 'layanan-eksternal')->delete();
        $this->forge->dropTable('layanan_eksternal', true);
    }
}
