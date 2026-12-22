<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOpacKoleksiDigital extends Migration
{
    private const ROUTE = 'master-opac-koleksi-digital';
    private const SETTINGS = ['ShowKoleksiDigital' => 'TRUE', 'KoleksiDigitalShow' => '8'];

    public function up()
    {
        $sibling = $this->db->table('c_menus')->where('controller', 'master-opac-koleksi-terbaru')->get()->getRowArray();
        if ($sibling && !$this->db->table('c_menus')->where('controller', self::ROUTE)->countAllResults()) {
            unset($sibling['id']);
            $this->db->table('c_menus')->insert(array_merge($sibling, [
                'name' => 'Koleksi Digital',
                'controller' => self::ROUTE,
                'slug' => 'opac-koleksi-digital',
                'icon' => 'fas fa-desktop',
            ]));
        }

        foreach (['access', 'index', 'create', 'edit', 'delete'] as $action) {
            $name = self::ROUTE . '/' . $action;
            if ($this->db->table('auth_permissions')->where('name', $name)->countAllResults()) {
                continue;
            }
            $this->db->table('auth_permissions')->insert([
                'name' => $name,
                'route' => self::ROUTE,
                'menu' => 'Koleksi Digital',
                'description' => 'Permission ' . $action . ' menu Koleksi Digital',
            ]);
            $permissionId = $this->db->insertID();

            // Hak akses disamakan dengan menu Koleksi Terbaru
            $source = $this->db->table('auth_permissions')->where('name', 'master-opac-koleksi-terbaru/' . $action)->get()->getRow();
            if (!$source) {
                continue;
            }
            foreach ($this->db->table('auth_groups_permissions')->where('permission_id', $source->id)->get()->getResultArray() as $grant) {
                $grant['permission_id'] = $permissionId;
                $this->db->table('auth_groups_permissions')->insert($grant);
            }
        }

        foreach (self::SETTINGS as $name => $value) {
            if (!$this->db->table('settingparameters')->where('Name', $name)->countAllResults()) {
                $source = $this->db->table('settingparameters')->where('Name', 'ShowKoleksiTerbaru')->get()->getRow();
                $this->db->table('settingparameters')->insert([
                    'Name' => $name,
                    'Value' => $value,
                    'Branch_id' => $source->Branch_id ?? null,
                ]);
            }
        }
    }

    public function down()
    {
        $ids = array_column($this->db->table('auth_permissions')->select('id')
            ->where('route', self::ROUTE)->get()->getResultArray(), 'id');
        if ($ids) {
            $this->db->table('auth_groups_permissions')->whereIn('permission_id', $ids)->delete();
            $this->db->table('auth_permissions')->whereIn('id', $ids)->delete();
        }
        $this->db->table('c_menus')->where('controller', self::ROUTE)->delete();
        $this->db->table('settingparameters')->whereIn('Name', array_keys(self::SETTINGS))->delete();
    }
}
