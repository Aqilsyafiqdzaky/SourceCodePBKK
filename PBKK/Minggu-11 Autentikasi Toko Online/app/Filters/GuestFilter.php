<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class GuestFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userId = (int) session()->get('user_id');
        if ($userId < 1) {
            return null;
        }

        $user = model(UserModel::class)->find($userId);
        if ($user === null || (int) ($user['is_active'] ?? 1) !== 1) {
            session()->remove(['user_id', 'name', 'email', 'role', 'intended_url', 'cart']);
            session()->regenerate(true);

            return null;
        }

        session()->set(UserModel::sessionPayload($user));

        return redirect()->to(site_url(UserModel::dashboardFor($user['role'])));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada proses tambahan.
    }
}
