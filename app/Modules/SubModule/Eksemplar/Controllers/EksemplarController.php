<?php

namespace Eksemplar\Controllers;

/**
 * EksemplarController
 *
 * Menangani: tampilan daftar, karantina, status OPAC,
 * hapus permanen, pulihkan, dan delete.
 */
class EksemplarController extends \Base\Controllers\BaseController
{
    use EksemplarBase;

    function __construct()
    {
        $this->initEksemplarBase();
    }

    // ----------------------------------------------------------------
    // INDEX & LIST
    // ----------------------------------------------------------------

    public function index()
    {
        if (!is_allowed('eksemplar/index')) {
            set_message('toastr_msg', 'Maaf, Anda tidak memiliki akses');
            set_message('toastr_type', 'error');
            return redirect()->to('eksemplar');
        }
        $this->data['title'] = 'Eksemplar';
        $this->data['meta_description'] = 'Daftar dan pengelolaan eksemplar perpustakaan.';
        $this->data['is_exemplar_list_page'] = true;
        echo view('Eksemplar\Views\list', $this->data);
    }

    /** Daftar eksemplar yang ada di keranjang (collections.IsKeranjang = 1). */
    public function keranjang()
    {
        $this->data['title'] = 'Keranjang Eksemplar';
        $this->data['meta_description'] = 'Daftar eksemplar yang ada di keranjang.';
        $this->data['is_exemplar_list_page'] = true;
        $this->data['is_keranjang'] = true;
        echo view('Eksemplar\Views\list', $this->data);
    }

    public function masukkanKeranjang()
    {
        return $this->setKeranjang(1, 'Eksemplar berhasil dimasukkan ke keranjang');
    }

    public function kembalikanKeranjang()
    {
        return $this->setKeranjang(0, 'Eksemplar berhasil dikembalikan ke daftar eksemplar');
    }

    private function setKeranjang(int $value, string $message)
    {
        $IDs = array_values(array_filter(array_map('intval', explode(',', (string) $this->request->getPost('eksemplar_ids')))));

        if ($IDs) {
            db_connect()->table('collections')->whereIn('ID', $IDs)->update(['IsKeranjang' => $value]);

            $this->session->setFlashdata('swal_icon', 'success');
            $this->session->setFlashdata('swal_title', 'Berhasil');
            $this->session->setFlashdata('swal_text', $message);
        } else {
            $this->session->setFlashdata('swal_icon', 'warning');
            $this->session->setFlashdata('swal_title', 'Peringatan');
            $this->session->setFlashdata('swal_text', 'Tidak ada eksemplar yang dipilih');
        }

        return redirect()->back();
    }

    public function karantina()
    {
        $data['title'] = 'Karantina Eksemplar';
        echo view('Eksemplar\Views\list_karantina', $data);
    }

    // ----------------------------------------------------------------
    // DELETE
    // ----------------------------------------------------------------

    public function delete($id)
    {
        if (!is_allowed('eksemplar/delete')) {
            $this->session->setFlashdata('swal_icon', 'error');
            $this->session->setFlashdata('swal_title', 'Akses Ditolak');
            $this->session->setFlashdata('swal_text', 'Maaf, Anda tidak memiliki akses');
            return redirect()->to('eksemplar');
        }

        if (!$id) {
            $this->session->setFlashdata('swal_icon', 'error');
            $this->session->setFlashdata('swal_title', 'Terjadi Kesalahan');
            $this->session->setFlashdata('swal_text', 'Parameter ID tidak valid');
            return redirect()->to('eksemplar');
        }

        $eksemplar = $this->eksemplarModel->find($id);
        if (!$eksemplar) {
            $this->session->setFlashdata('swal_icon', 'error');
            $this->session->setFlashdata('swal_title', 'Tidak Ditemukan');
            $this->session->setFlashdata('swal_text', 'Data eksemplar tidak ditemukan');
            return redirect()->to('eksemplar');
        }

        $EksemplarDelete = $this->eksemplarModel->delete($id);

        if ($EksemplarDelete) {
            $this->session->setFlashdata('swal_icon', 'success');
            $this->session->setFlashdata('swal_title', 'Berhasil');
            $this->session->setFlashdata('swal_text', 'Eksemplar berhasil dihapus');
        } else {
            $this->session->setFlashdata('swal_icon', 'warning');
            $this->session->setFlashdata('swal_title', 'Peringatan');
            $this->session->setFlashdata('swal_text', 'Eksemplar gagal dihapus');
        }

        return redirect()->to('eksemplar');
    }

    // ----------------------------------------------------------------
    // KARANTINA
    // ----------------------------------------------------------------

    public function proses_karantina()
    {
        $eksemplar_ids = $this->request->getPost('eksemplar_ids');

        if (!is_array($eksemplar_ids) && is_string($eksemplar_ids)) {
            $eksemplar_ids = array_map('trim', explode(',', $eksemplar_ids));
        }

        if (empty($eksemplar_ids) || !is_array($eksemplar_ids) || !array_filter($eksemplar_ids, 'is_numeric')) {
            $this->session->setFlashdata('swal_icon', 'warning');
            $this->session->setFlashdata('swal_title', 'Peringatan');
            $this->session->setFlashdata('swal_text', 'Tidak ada eksemplar yang dipilih atau data tidak valid');
            return redirect()->back();
        }

        $db = db_connect();
        try {
            $builder = $db->table('collections');
            $builder->whereIn('ID', $eksemplar_ids);
            $builder->update(['IsQUARANTINE' => 1]);

            if ($db->affectedRows() > 0) {
                $this->session->setFlashdata('swal_icon', 'success');
                $this->session->setFlashdata('swal_title', 'Berhasil');
                $this->session->setFlashdata('swal_text', 'Eksemplar berhasil dikarantina');
            } else {
                $this->session->setFlashdata('swal_icon', 'info');
                $this->session->setFlashdata('swal_title', 'Informasi');
                $this->session->setFlashdata('swal_text', 'Tidak ada perubahan data, mungkin eksemplar sudah dikarantina');
            }

            return redirect()->back();
        } catch (\Exception $e) {
            $this->session->setFlashdata('swal_icon', 'error');
            $this->session->setFlashdata('swal_title', 'Terjadi Kesalahan');
            $this->session->setFlashdata('swal_text', 'Gagal memproses karantina: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    public function pulihkan_eksemplar()
    {
        $eksemplar_ids = $this->request->getVar('ID');
        $form          = $this->request->getVar();

        if (isset($form['ID']) && is_array($form['ID'])) {
            $eksemplar_ids = $form['ID'];
        }

        if (empty($eksemplar_ids)) {
            $this->session->setFlashdata('swal_icon', 'warning');
            $this->session->setFlashdata('swal_title', 'Peringatan');
            $this->session->setFlashdata('swal_text', 'Tidak ada eksemplar yang dipilih');
            return redirect()->back();
        }

        try {
            $builder = $this->db->table('collections');
            $builder->whereIn('ID', $eksemplar_ids);
            $builder->update(['IsQUARANTINE' => 0]);

            $this->session->setFlashdata('swal_icon', 'success');
            $this->session->setFlashdata('swal_title', 'Berhasil');
            $this->session->setFlashdata('swal_text', 'Eksemplar berhasil dipulihkan');

            return redirect()->to(base_url('eksemplar'));
        } catch (\Exception $e) {
            $this->session->setFlashdata('swal_icon', 'error');
            $this->session->setFlashdata('swal_title', 'Terjadi Kesalahan');
            $this->session->setFlashdata('swal_text', 'Gagal memulihkan eksemplar: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    public function hapus_permanen()
    {
        $IDs = $this->request->getPost('ID');

        if (empty($IDs) || !is_array($IDs)) {
            $this->session->setFlashdata('swal_icon', 'warning');
            $this->session->setFlashdata('swal_title', 'Peringatan');
            $this->session->setFlashdata('swal_text', 'Pilih eksemplar yang akan dihapus permanen terlebih dahulu');
            return redirect()->back();
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $IDs))));

        try {
            $db = db_connect();

            // Eksemplar yang masih dirujuk riwayat transaksi (FK ON DELETE RESTRICT/NO ACTION)
            // tidak boleh dihapus agar riwayat & laporan tetap utuh; lewati dan laporkan.
            $references = [
                'collectionloanitems'   => ['Collection_id', 'riwayat peminjaman'],
                'collectionloanextends' => ['Collection_id', 'riwayat perpanjangan'],
                'bacaditempat'          => ['collection_id', 'riwayat baca di tempat'],
                'stockopnamedetail'     => ['CollectionID', 'data stock opname'],
                'pengiriman'            => ['Collection_ID', 'data pengiriman'],
                'colloclib'             => ['Col_id', 'data lokasi koleksi'],
            ];

            $blocked = []; // ID => [alasan, ...]
            foreach ($references as $table => [$column, $reason]) {
                if (!$db->tableExists($table)) {
                    continue;
                }
                $rows = $db->table($table)->distinct()->select($column . ' AS cid')
                    ->whereIn($column, $ids)->get()->getResultArray();
                foreach ($rows as $row) {
                    $blocked[(int) $row['cid']][] = $reason;
                }
            }

            $deletable = array_values(array_diff($ids, array_keys($blocked)));
            if (!empty($deletable)) {
                $db->table('collections')->whereIn('ID', $deletable)->delete();
            }

            if (empty($blocked)) {
                $this->session->setFlashdata('swal_icon', 'success');
                $this->session->setFlashdata('swal_title', 'Berhasil');
                $this->session->setFlashdata('swal_text', count($deletable) . ' eksemplar berhasil dihapus permanen');
            } else {
                $barcodes = $db->table('collections')->select('ID, NomorBarcode')
                    ->whereIn('ID', array_keys($blocked))->get()->getResultArray();

                $items = '';
                foreach (array_slice($barcodes, 0, 10) as $row) {
                    $items .= '<li><b>' . esc($row['NomorBarcode']) . '</b>: '
                        . esc(implode(', ', array_unique($blocked[(int) $row['ID']]))) . '</li>';
                }
                if (count($barcodes) > 10) {
                    $items .= '<li>dan ' . (count($barcodes) - 10) . ' eksemplar lainnya</li>';
                }

                $this->session->setFlashdata('swal_icon', empty($deletable) ? 'error' : 'warning');
                $this->session->setFlashdata('swal_title', empty($deletable) ? 'Tidak Dapat Dihapus' : 'Sebagian Dihapus');
                $this->session->setFlashdata('swal_html',
                    (empty($deletable) ? '' : count($deletable) . ' eksemplar berhasil dihapus permanen.<br><br>')
                    . count($blocked) . ' eksemplar tidak dapat dihapus karena masih memiliki riwayat transaksi:'
                    . '<ul style="text-align:left; margin-top:8px;">' . $items . '</ul>'
                    . 'Eksemplar ini tetap berada di karantina.');
            }
        } catch (\Exception $e) {
            $this->session->setFlashdata('swal_icon', 'error');
            $this->session->setFlashdata('swal_title', 'Terjadi Kesalahan');
            $this->session->setFlashdata('swal_text', 'Gagal menghapus eksemplar: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    // ----------------------------------------------------------------
    // OPAC
    // ----------------------------------------------------------------

    public function proses_opac()
    {
        $eksemplar_ids = $this->request->getPost('eksemplar_ids');

        if (!is_array($eksemplar_ids) && is_string($eksemplar_ids)) {
            $eksemplar_ids = explode(',', $eksemplar_ids);
            $eksemplar_ids = array_map('trim', $eksemplar_ids);
        }

        if (empty($eksemplar_ids) || !is_array($eksemplar_ids)) {
            $this->session->setFlashdata('swal_icon', 'warning');
            $this->session->setFlashdata('swal_title', 'Peringatan');
            $this->session->setFlashdata('swal_text', 'Tidak ada eksemplar yang dipilih');
            return redirect()->back();
        }

        try {
            $builder = $this->db->table('collections');
            $builder->whereIn('ID', $eksemplar_ids);
            $builder->update(['IsOPAC' => 1]);

            $this->session->setFlashdata('swal_icon', 'success');
            $this->session->setFlashdata('swal_title', 'Berhasil');
            $this->session->setFlashdata('swal_text', 'Eksemplar berhasil ditampilkan ke OPAC');

            return redirect()->back();
        } catch (\Exception $e) {
            $this->session->setFlashdata('swal_icon', 'error');
            $this->session->setFlashdata('swal_title', 'Terjadi Kesalahan');
            $this->session->setFlashdata('swal_text', 'Gagal memproses OPAC: ' . $e->getMessage());
            return redirect()->back();
        }
    }
}
