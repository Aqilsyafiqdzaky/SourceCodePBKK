<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $userId  = (int) $session->get('user_id');

        if ($userId < 1) {
            // Simpan hanya path lokal dan hanya untuk request GET.
            if (strtolower($request->getMethod()) === 'get') {
                $path = ltrim($request->getUri()->getPath(), '/');
                if ($path !== '' && ! str_starts_with($path, 'login') && ! str_starts_with($path, 'register')) {
                    $session->set('intended_url', $path);
                }
            }

            return redirect()->to(site_url('login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        // Selalu baca ulang data akun agar perubahan role/status dari admin langsung berlaku.
        $users = model(UserModel::class);
        $user  = $users->find($userId);

        if ($user === null || (int) ($user['is_active'] ?? 1) !== 1) {
            $session->remove(['user_id', 'name', 'email', 'role', 'intended_url', 'cart']);
            $session->regenerate(true);

            return redirect()->to(site_url('login'))->with('error', 'Akun tidak aktif atau tidak ditemukan. Hubungi admin toko.');
        }

        $session->set(UserModel::sessionPayload($user));

        // Halaman privat tidak boleh tersimpan di cache browser.
        service('response')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache');


        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->setHeader('Pragma', 'no-cache');
    }
}
