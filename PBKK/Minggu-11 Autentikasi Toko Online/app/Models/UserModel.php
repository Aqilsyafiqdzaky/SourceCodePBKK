<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'name',
        'email',
        'phone',
        'password', // Field virtual; callback mengubahnya menjadi password_hash.
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $beforeInsert = ['hashPassword'];
    protected $beforeUpdate = ['hashPassword'];

    public const ROLES = ['customer', 'admin', 'gudang'];

    // Hash bcrypt tetap dijalankan saat email tidak ditemukan agar waktu respons tidak terlalu berbeda.
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    protected function hashPassword(array $data): array
    {
        if (array_key_exists('password', $data['data'] ?? [])) {
            $plainPassword = (string) $data['data']['password'];
            unset($data['data']['password']);

            if ($plainPassword !== '') {
                $data['data']['password_hash'] = password_hash($plainPassword, PASSWORD_DEFAULT);
            }
        }

        return $data;
    }

    public function findByEmail(string $email): ?array
    {
        $user = $this->where('email', strtolower(trim($email)))->first();

        return is_array($user) ? $user : null;
    }

    /** Mengembalikan record user jika email dan password cocok. */
    public function attempt(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        $hash = $user['password_hash'] ?? self::DUMMY_HASH;
        $valid = password_verify($password, $hash);

        if ($user === null || ! $valid) {
            return null;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->update((int) $user['id'], ['password' => $password]);
            $user = $this->find((int) $user['id']) ?? $user;
        }

        return $user;
    }

    /** Payload minimum untuk session. Password hash tidak pernah disimpan di session. */
    public static function sessionPayload(array $user): array
    {
        return [
            'user_id' => (int) $user['id'],
            'name'    => (string) $user['name'],
            'email'   => (string) $user['email'],
            'role'    => (string) $user['role'],
        ];
    }

    public static function dashboardFor(?string $role): string
    {
        return match ($role) {
            'admin'  => 'admin',
            'gudang' => 'gudang',
            default  => '',
        };
    }
}
