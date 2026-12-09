<?php

namespace App\Controllers;

use App\Models\AddressModel;

class AddressController extends BaseController
{
    public function index()
    {
        return $this->render('addresses/index', [
            'title' => 'Buku Alamat',
            'addresses' => model(AddressModel::class)->forUser((int) session()->get('user_id')),
        ]);
    }

    public function create()
    {
        return $this->render('addresses/form', [
            'title' => 'Tambah Alamat',
            'address' => null,
            'action' => site_url('alamat'),
        ]);
    }

    public function store()
    {
        $data = $this->validatedAddress();
        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data['is_default'] = (string) $this->request->getPost('is_default') === '1' ? 1 : 0;
        $created = model(AddressModel::class)->createForUser((int) session()->get('user_id'), $data);
        if (! $created) {
            return redirect()->back()->withInput()->with('error', 'Alamat gagal disimpan. Silakan coba lagi.');
        }
        return redirect()->to(site_url('alamat'))->with('success', 'Alamat berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $address = model(AddressModel::class)->findOwned($id, (int) session()->get('user_id'));
        if (! $address) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Alamat tidak ditemukan.');
        }
        return $this->render('addresses/form', [
            'title' => 'Ubah Alamat',
            'address' => $address,
            'action' => site_url('alamat/' . $id),
        ]);
    }

    public function update(int $id)
    {
        $model = model(AddressModel::class);
        $address = $model->findOwned($id, (int) session()->get('user_id'));
        if (! $address) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Alamat tidak ditemukan.');
        }
        $data = $this->validatedAddress();
        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $makeDefault = (string) $this->request->getPost('is_default') === '1' || (int) $address['is_default'] === 1;
        $updated = $model->updateOwned($id, (int) session()->get('user_id'), $data, $makeDefault);
        if (! $updated) {
            return redirect()->back()->withInput()->with('error', 'Alamat gagal diperbarui. Silakan coba kembali.');
        }
        return redirect()->to(site_url('alamat'))->with('success', 'Alamat berhasil diperbarui.');
    }

    public function makeDefault(int $id)
    {
        $ok = model(AddressModel::class)->makeDefault($id, (int) session()->get('user_id'));
        if (! $ok) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Alamat tidak ditemukan.');
        }
        return redirect()->to(site_url('alamat'))->with('success', 'Alamat utama berhasil diubah.');
    }

    public function delete(int $id)
    {
        $ok = model(AddressModel::class)->deleteOwned($id, (int) session()->get('user_id'));
        if (! $ok) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Alamat tidak ditemukan.');
        }
        return redirect()->to(site_url('alamat'))->with('success', 'Alamat berhasil dihapus.');
    }

    private function validatedAddress(): ?array
    {
        $rules = [
            'label' => 'required|min_length[2]|max_length[60]',
            'recipient_name' => 'required|min_length[3]|max_length[120]',
            'phone' => 'required|regex_match[/^(\+62|0)8[0-9]{7,12}$/]',
            'address' => 'required|min_length[10]|max_length[2000]',
            'city' => 'required|min_length[2]|max_length[100]',
            'province' => 'permit_empty|max_length[100]',
            'postal_code' => 'required|regex_match[/^[0-9]{5}$/]',
        ];
        $messages = [
            'phone' => ['regex_match' => 'Nomor HP harus menggunakan format Indonesia, misalnya 081234567890 atau +6281234567890.'],
            'postal_code' => ['regex_match' => 'Kode pos harus terdiri dari 5 angka.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return null;
        }
        return [
            'label' => trim((string) $this->request->getPost('label')),
            'recipient_name' => trim((string) $this->request->getPost('recipient_name')),
            'phone' => trim((string) $this->request->getPost('phone')),
            'address' => trim((string) $this->request->getPost('address')),
            'city' => trim((string) $this->request->getPost('city')),
            'province' => trim((string) $this->request->getPost('province')) ?: null,
            'postal_code' => trim((string) $this->request->getPost('postal_code')),
        ];
    }
}
