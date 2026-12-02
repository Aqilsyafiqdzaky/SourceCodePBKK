<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function register()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }

        if (strtolower($this->request->getMethod()) === 'post') {

            $rules = [
                'name' => [
                    'rules' => 'required|min_length[3]|max_length[100]',
                    'errors' => [
                        'required' => 'Nama wajib diisi.',
                        'min_length' => 'Nama minimal 3 karakter.',
                    ],
                ],
                'email' => [
                    'rules' => 'required|valid_email|max_length[150]|is_unique[users.email]',
                    'errors' => [
                        'required' => 'Email wajib diisi.',
                        'valid_email' => 'Format email tidak valid.',
                        'is_unique' => 'Email sudah terdaftar.',
                    ],
                ],
                'phone' => 'permit_empty|max_length[20]',
                'password' => [
                    'rules' => 'required|min_length[8]|max_length[255]',
                    'errors' => [
                        'required' => 'Password wajib diisi.',
                        'min_length' => 'Password minimal 8 karakter.',
                    ],
                ],
                'password_confirm' => [
                    'rules' => 'required|matches[password]',
                    'errors' => [
                        'required' => 'Konfirmasi password wajib diisi.',
                        'matches' => 'Konfirmasi password tidak cocok.',
                    ],
                ],
            ];

            if (!$this->validate($rules)) {
                return view('auth/register', [
                    'title' => 'Daftar Akun',
                    'validation' => $this->validator,
                ]);
            }

            $userModel = new UserModel();

            $userModel->insert([
                'name' => trim($this->request->getPost('name')),
                'email' => strtolower(trim($this->request->getPost('email'))),
                'phone' => trim((string) $this->request->getPost('phone')),
                'password' => password_hash(
                    $this->request->getPost('password'),
                    PASSWORD_DEFAULT
                ),
                'role' => 'user',
                'is_active' => 1,
            ]);

            return redirect()->to('/login')
                ->with('success', 'Registrasi berhasil. Silakan login.');
        }

        return view('auth/register', [
            'title' => 'Daftar Akun',
        ]);
    }

    public function login()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }

        if (strtolower($this->request->getMethod()) === 'post') {

            $rules = [
                'email' => 'required|valid_email',
                'password' => 'required',
            ];

            if (!$this->validate($rules)) {
                return view('auth/login', [
                    'title' => 'Login',
                    'validation' => $this->validator,
                ]);
            }

            $email = strtolower(trim($this->request->getPost('email')));
            $password = $this->request->getPost('password');

            $userModel = new UserModel();

            $user = $userModel
                ->where('email', $email)
                ->first();

            if (!$user || !password_verify($password, $user['password'])) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Email atau password salah.');
            }

            if ((int) $user['is_active'] !== 1) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Akun kamu sedang dinonaktifkan.');
            }

            // Regenerasi session untuk mencegah session fixation
            session()->regenerate(true);

            session()->set([
                'user_id' => $user['id'],
                'user_name' => $user['name'],
                'user_email' => $user['email'],
                'user_role' => $user['role'],
                'isLoggedIn' => true,
            ]);

            return redirect()->to('/dashboard')
                ->with('success', 'Selamat datang, ' . $user['name'] . '!');
        }

        return view('auth/login', [
            'title' => 'Login',
        ]);
    }

    public function logout()
    {
        session()->remove([
            'user_id',
            'user_name',
            'user_email',
            'user_role',
            'isLoggedIn',
        ]);

        session()->regenerate(true);

        return redirect()->to('/login')
            ->with('success', 'Kamu berhasil logout.');
    }
}