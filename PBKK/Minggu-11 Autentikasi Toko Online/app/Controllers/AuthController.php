<?php

namespace App\Controllers;

use App\Models\UserModel;

class AuthController extends BaseController
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOGIN_WINDOW_SECONDS = 60;

    public function register()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->render('auth/register', ['title' => 'Daftar Member']);
        }

        $post = [
            'name'             => trim((string) $this->request->getPost('name')),
            'email'            => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'            => trim((string) $this->request->getPost('phone')),
            'password'         => (string) $this->request->getPost('password'),
            'password_confirm' => (string) $this->request->getPost('password_confirm'),
            'agree'            => $this->request->getPost('agree'),
        ];

        $rules = [
            'name'             => 'required|min_length[3]|max_length[120]',
            'email'            => 'required|valid_email|max_length[190]|is_unique[users.email]',
            'phone'            => 'permit_empty|regex_match[/^(\\+62|0)8[0-9]{7,12}$/]',
            'password'         => 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*[0-9]).+$/]',
            'password_confirm' => 'required|matches[password]',
            'agree'            => 'required',
        ];
        $messages = [
            'name' => [
                'required'   => 'Nama wajib diisi.',
                'min_length' => 'Nama minimal 3 karakter.',
                'max_length' => 'Nama maksimal 120 karakter.',
            ],
            'email' => [
                'required'    => 'Email wajib diisi.',
                'valid_email' => 'Format email tidak valid.',
                'is_unique'   => 'Email sudah terdaftar. Silakan login.',
            ],
            'phone' => [
                'regex_match' => 'Nomor HP harus diawali 08 atau +628 dan berisi 9–14 digit setelah awalan.',
            ],
            'password' => [
                'min_length'  => 'Password minimal 8 karakter.',
                'max_length'  => 'Password maksimal 72 karakter.',
                'regex_match' => 'Password harus mengandung huruf dan angka.',
            ],
            'password_confirm' => [
                'matches' => 'Konfirmasi password tidak sama.',
            ],
            'agree' => [
                'required' => 'Kamu harus menyetujui ketentuan pendaftaran.',
            ],
        ];

        $safeOldInput = [
            'name'  => $post['name'],
            'email' => $post['email'],
            'phone' => $post['phone'],
            'agree' => $post['agree'] ? '1' : '',
        ];

        if (! $this->validateData($post, $rules, $messages)) {
            // Jangan menyimpan password polos ke flash session melalui withInput().
            return redirect()->back()->with('old_register', $safeOldInput)
                ->with('errors', $this->validator->getErrors());
        }

        $users = model(UserModel::class);
        $inserted = $users->insert([
            'name'      => $post['name'],
            'email'     => $post['email'],
            'phone'     => $post['phone'] !== '' ? $post['phone'] : null,
            'password'  => $post['password'], // Di-hash otomatis oleh UserModel.
            'role'      => 'customer',        // Role tidak pernah diambil dari form.
            'is_active' => 1,
        ]);

        if ($inserted === false) {
            return redirect()->back()->with('old_register', $safeOldInput)
                ->with('error', 'Pendaftaran belum berhasil. Periksa kembali data yang dimasukkan.');
        }

        return redirect()->to(site_url('login'))->with('success', 'Pendaftaran berhasil. Silakan login menggunakan akun baru.');
    }

    public function login()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->render('auth/login', ['title' => 'Login']);
        }

        $emailInput = trim((string) $this->request->getPost('email'));
        $ip  = (string) $this->request->getIPAddress();
        $key = 'login-' . hash('sha256', $ip);
        $throttler = service('throttler');

        if (! $throttler->check($key, self::MAX_LOGIN_ATTEMPTS, self::LOGIN_WINDOW_SECONDS)) {
            $wait = max(1, (int) $throttler->getTokentime());

            return redirect()->back()->with('old_login_email', $emailInput)->with(
                'error',
                'Terlalu banyak percobaan login. Coba kembali sekitar ' . $wait . ' detik lagi.'
            );
        }

        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('old_login_email', $emailInput)
                ->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim($emailInput));
        $password = (string) $this->request->getPost('password');
        $users = model(UserModel::class);
        $user = $users->attempt($email, $password);

        // Pesan sama untuk email yang tidak terdaftar dan password yang salah.
        if ($user === null) {
            return redirect()->back()->with('old_login_email', $emailInput)
                ->with('error', 'Email atau password tidak sesuai.');
        }

        if ((int) ($user['is_active'] ?? 1) !== 1) {
            return redirect()->back()->with('old_login_email', $emailInput)
                ->with('error', 'Akun sedang dinonaktifkan. Hubungi admin toko.');
        }

        $users->update((int) $user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        $user = $users->find((int) $user['id']) ?? $user;

        $session = session();
        $session->regenerate(true);
        $session->set(UserModel::sessionPayload($user));

        $target = $session->get('intended_url');
        $session->remove('intended_url');
        if (! is_string($target) || $target === '' || str_contains($target, '://') || str_starts_with($target, '//')) {
            $target = UserModel::dashboardFor($user['role']);
        }

        return redirect()->to(site_url(ltrim($target, '/')))
            ->with('success', 'Selamat datang, ' . $user['name'] . '.');
    }

    public function logout()
    {
        $session = session();
        $session->remove(['user_id', 'name', 'email', 'role', 'intended_url', 'cart']);
        $session->regenerate(true);

        return redirect()->to(site_url())->with('success', 'Anda berhasil logout.');
    }
}
