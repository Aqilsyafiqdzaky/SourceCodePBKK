<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UserModel;

class UsersController extends BaseController
{
    public function index()
    {
        $role = (string) $this->request->getGet('role');
        $users = model(UserModel::class)
            ->select('id, name, email, phone, role, is_active, last_login_at, created_at')
            ->orderBy('created_at', 'DESC');

        if (in_array($role, UserModel::ROLES, true)) {
            $users->where('role', $role);
        } else {
            $role = '';
        }

        return $this->render('admin/users/index', [
            'title' => 'Manajemen Pengguna',
            'users' => $users->findAll(),
            'selectedRole' => $role,
        ]);
    }

    public function toggle(int $id)
    {
        $users = model(UserModel::class);
        $target = $users->find($id);

        if ($target === null) {
            return redirect()->to(site_url('admin/pengguna'))->with('error', 'Pengguna tidak ditemukan.');
        }

        $currentId = (int) session()->get('user_id');
        if ((int) $target['id'] === $currentId) {
            return redirect()->to(site_url('admin/pengguna'))->with('error', 'Kamu tidak dapat menonaktifkan akun sendiri.');
        }

        $willDeactivate = (int) $target['is_active'] === 1;
        if ($willDeactivate && $target['role'] === 'admin') {
            $activeAdmins = $users->where('role', 'admin')->where('is_active', 1)->countAllResults();
            if ($activeAdmins <= 1) {
                return redirect()->to(site_url('admin/pengguna'))->with('error', 'Akun admin aktif terakhir tidak boleh dinonaktifkan.');
            }
        }

        $newStatus = $willDeactivate ? 0 : 1;
        $users->update($id, ['is_active' => $newStatus]);
        $message = $newStatus === 1 ? 'Pengguna berhasil diaktifkan kembali.' : 'Pengguna berhasil dinonaktifkan.';

        return redirect()->to(site_url('admin/pengguna'))->with('success', $message);
    }
}
