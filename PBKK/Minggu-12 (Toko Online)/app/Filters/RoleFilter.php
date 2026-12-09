<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $currentRole = session()->get('role');
        $allowedRoles = is_array($arguments) ? $arguments : (array) $arguments;

        if ($currentRole !== null && in_array($currentRole, $allowedRoles, true)) {
            return null;
        }

        helper(['url', 'form']);

        return service('response')
            ->setStatusCode(403)
            ->setBody(view('layout/main', [
                'title'   => '403 - Akses Ditolak',
                'content' => view('auth/forbidden', [
                    'currentRole'  => $currentRole ?? 'guest',
                    'allowedRoles' => $allowedRoles,
                ]),
            ]));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada proses tambahan.
    }
}
