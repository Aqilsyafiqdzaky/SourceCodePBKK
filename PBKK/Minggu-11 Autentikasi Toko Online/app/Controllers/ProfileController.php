<?php

namespace App\Controllers;

use App\Models\UserModel;

class ProfileController extends BaseController
{
    public function index()
    {
        $user = model(UserModel::class)->find((int) session()->get('user_id'));

        return $this->render('profile/index', [
            'title' => 'Profil Saya',
            'user'  => $user,
        ]);
    }

    public function update()
    {
        $users = model(UserModel::class);
        $id = (int) session()->get('user_id');
        $user = $users->find($id);

        if ($user === null) {
            return redirect()->to(site_url('login'))->with('error', 'Data akun tidak ditemukan. Silakan login kembali.');
        }

        $post = [
            'name'  => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'phone' => trim((string) $this->request->getPost('phone')),
        ];

        $rules = [
            'name'  => 'required|min_length[3]|max_length[120]',
            'email' => 'required|valid_email|max_length[190]',
            'phone' => 'permit_empty|regex_match[/^(\\+62|0)8[0-9]{7,12}$/]',
        ];
        $messages = [
            'name' => ['required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 3 karakter.'],
            'email' => ['required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.'],
            'phone' => ['regex_match' => 'Format nomor HP Indonesia tidak valid.'],
        ];

        if (! $this->validateData($post, $rules, $messages)) {
            return redirect()->to(site_url('profil'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $existing = $users->where('email', $post['email'])->first();
        if ($existing !== null && (int) $existing['id'] !== $id) {
            return redirect()->to(site_url('profil'))->withInput()->with('errors', ['email' => 'Email sudah digunakan oleh akun lain.']);
        }

        $users->update($id, [
            'name'  => $post['name'],
            'email' => $post['email'],
            'phone' => $post['phone'] !== '' ? $post['phone'] : null,
        ]);

        $updated = $users->find($id) ?? $user;
        session()->set(UserModel::sessionPayload($updated));

        return redirect()->to(site_url('profil'))->with('success', 'Profil berhasil diperbarui.');
    }

    public function changePassword()
    {
        $users = model(UserModel::class);
        $id = (int) session()->get('user_id');
        $user = $users->find($id);

        if ($user === null) {
            return redirect()->to(site_url('login'))->with('error', 'Data akun tidak ditemukan. Silakan login kembali.');
        }

        $post = [
            'current_password' => (string) $this->request->getPost('current_password'),
            'new_password'     => (string) $this->request->getPost('new_password'),
            'new_confirm'      => (string) $this->request->getPost('new_confirm'),
        ];
        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*[0-9]).+$/]',
            'new_confirm'      => 'required|matches[new_password]',
        ];
        $messages = [
            'current_password' => ['required' => 'Masukkan password saat ini.'],
            'new_password' => [
                'min_length'  => 'Password baru minimal 8 karakter.',
                'max_length'  => 'Password baru maksimal 72 karakter.',
                'regex_match' => 'Password baru harus mengandung huruf dan angka.',
            ],
            'new_confirm' => ['matches' => 'Konfirmasi password baru tidak sama.'],
        ];

        if (! $this->validateData($post, $rules, $messages)) {
            return redirect()->to(site_url('profil#password'))->with('errors', $this->validator->getErrors());
        }

        if (! password_verify($post['current_password'], $user['password_hash'])) {
            return redirect()->to(site_url('profil#password'))->with('errors', ['current_password' => 'Password saat ini tidak sesuai.']);
        }

        if (password_verify($post['new_password'], $user['password_hash'])) {
            return redirect()->to(site_url('profil#password'))->with('errors', ['new_password' => 'Password baru harus berbeda dari password saat ini.']);
        }

        $users->update($id, ['password' => $post['new_password']]);
        session()->regenerate(true);
        session()->set(UserModel::sessionPayload($users->find($id) ?? $user));

        return redirect()->to(site_url('profil'))->with('success', 'Password berhasil diubah. Silakan gunakan password baru pada login berikutnya.');
    }
}
