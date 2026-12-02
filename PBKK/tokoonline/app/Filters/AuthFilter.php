<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $userId  = $session->get('user_id');
        $role    = $session->get('role');

        if (!$userId) {
            return redirect()->to(site_url('login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $allowedRoles = $arguments ?? [];
        if ($allowedRoles !== [] && !in_array($role, $allowedRoles, true)) {
            return redirect()->to(site_url($this->dashboardFor($role)))
                ->with('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing required.
    }

    private function dashboardFor(?string $role): string
    {
        return match ($role) {
            'admin'  => 'admin',
            'gudang' => 'gudang',
            default  => '',
        };
    }
}
