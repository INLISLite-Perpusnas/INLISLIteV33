<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Mencatat pengunjung halaman publik ke c_visitors.
 * Satu IP dihitung sekali per halaman per hari.
 */
class WebVisitor implements FilterInterface
{
    // Segmen pertama URL yang dianggap halaman publik ('' = halaman depan)
    private const PUBLIC_PAGES = [
        '', 'home', 'opac', 'artikel', 'news', 'profil', 'perpustakaan-keliling',
        'buku-tamu', 'baca-ditempat', 'peminjaman-mandiri', 'pengembalian-mandiri',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (!$request instanceof \CodeIgniter\HTTP\IncomingRequest
            || strtoupper($request->getMethod()) !== 'GET'
            || $request->isAJAX()
            || $response->getStatusCode() !== 200
            || stripos($response->getHeaderLine('Content-Type'), 'text/html') === false) {
            return;
        }

        $path = trim(uri_string(), '/');
        if (!in_array(explode('/', $path)[0], self::PUBLIC_PAGES, true)) {
            return;
        }

        // Bisa dimatikan di halaman Pengunjung Web (Pengaturan Opac)
        if (!setting_enabled('is_web_visitor', true)) {
            return;
        }

        // Bot/crawler tidak dihitung
        $agent = (string) $request->getUserAgent();
        if ($agent === '' || preg_match('/bot|crawl|spider|slurp|curl|wget|python|monitor/i', $agent)) {
            return;
        }

        try {
            $table = db_connect()->table('c_visitors');
            $where = [
                'ip_address' => $request->getIPAddress(),
                'timestamp'  => date('Y-m-d 00:00:00'),
                'slug'       => '/' . mb_substr($path, 0, 250),
            ];
            // Sudah tercatat hari ini: refresh atau kunjungan ulang tidak mengubah data
            if ($table->where($where)->countAllResults() === 0) {
                $now = date('Y-m-d H:i:s');
                $table->insert($where + ['hits' => 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        } catch (\Throwable $e) {
            // Pencatatan tidak boleh mengganggu halaman pengunjung
            log_message('error', 'Gagal mencatat pengunjung: ' . $e->getMessage());
        }
    }
}
