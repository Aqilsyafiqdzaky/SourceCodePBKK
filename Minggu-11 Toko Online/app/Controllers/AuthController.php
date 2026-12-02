<?php

namespace App\Controllers;

use App\Models\UserModel;

class AuthController extends BaseController
{
    public function register()
    {
        if (session()->get('user_id')) {
            return redirect()->to(site_url());
        }

        if ($this->request->getMethod() !== 'POST') {
            return $this->render('auth/register', ['title' => 'Daftar Member']);
        }

        $rules = [
            'name' => 'required|min_length[3]|max_length[120]',
            'email' => 'required|valid_email|max_length[190]|is_unique[users.email]',
            'password' => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $users = model(UserModel::class);
        $users->insert([
            'name' => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role' => 'customer',
        ]);

        return redirect()->to(site_url('login'))->with('success', 'Pendaftaran berhasil. Silakan login.');
    }

    public function login()
    {
        if (session()->get('user_id')) {
            return redirect()->to(site_url($this->dashboardFor(session()->get('role'))));
        }

        if ($this->request->getMethod() !== 'POST') {
            return $this->render('auth/login', ['title' => 'Login']);
        }

        $rules = [
            'email' => 'required|valid_email',
            'password' => 'required',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $user = model(UserModel::class)->where('email', $email)->first();

        if (!$user || !password_verify((string) $this->request->getPost('password'), $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Email atau password tidak sesuai.');
        }

        session()->regenerate();
        session()->set([
            'user_id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);

        return redirect()->to(site_url($this->dashboardFor($user['role'])))
            ->with('success', 'Selamat datang, ' . $user['name'] . '.');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to(site_url())->with('success', 'Anda berhasil logout.');
    }

    private function dashboardFor(string $role): string
    {
        return match ($role) {
            'admin' => 'admin',
            'gudang' => 'gudang',
            default => '',
        };
    }
}
