<?php
require_once __DIR__ . '/../factories/UserFactory.php';

/**
 * UserSeeder
 * Seeds users table with core auth accounts (admin & demo alumni) plus sample records.
 */
class UserSeeder {
    private ?PDO $pdo;

    public function __construct(?PDO $pdo = null) {
        $this->pdo = $pdo;
    }

    /**
     * Run the user seeder idempotently.
     */
    public function run(int $count = 10): array {
        $coreUsers = [
            [
                'isim' => 'Zehra',
                'soyisim' => 'Aras',
                'email' => 'zehra@alumni.edu',
                'password_hash' => password_hash('zehra123', PASSWORD_BCRYPT),
                'role' => 'admin',
                'bolum' => 'Yapay Zeka Mühendisliği',
                'mezuniyet_yili' => 2024,
                'sehir' => 'İstanbul',
                'pozisyon' => 'Yazılım Mühendisi',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'isim' => 'Ahmet',
                'soyisim' => 'Yılmaz',
                'email' => 'ahmet.2@alumni.edu',
                'password_hash' => password_hash('password123', PASSWORD_BCRYPT),
                'role' => 'alumni',
                'bolum' => 'Bilgisayar Mühendisliği',
                'mezuniyet_yili' => 2022,
                'sehir' => 'Ankara',
                'pozisyon' => 'Backend Geliştirici',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'isim' => 'Sistem',
                'soyisim' => 'Yöneticisi',
                'email' => 'admin@alumni.edu',
                'password_hash' => password_hash('admin123', PASSWORD_BCRYPT),
                'role' => 'admin',
                'bolum' => 'Bilgisayar Mühendisliği',
                'mezuniyet_yili' => 2020,
                'sehir' => 'İstanbul',
                'pozisyon' => 'System Administrator',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
        ];

        $generated = UserFactory::count(max(0, $count - count($coreUsers)));
        $defaultHash = password_hash('password123', PASSWORD_BCRYPT);
        foreach ($generated as $idx => &$u) {
            $slug = preg_replace('/[^a-z0-9]/', '', strtolower($u['isim'])) ?: 'alumni';
            $u['email'] = $slug . '.seed' . ($idx + 1) . '_' . substr(md5((string)mt_rand()), 0, 4) . '@alumni.edu';
            $u['password_hash'] = $defaultHash;
            $u['role'] = 'alumni';
        }
        unset($u);

        $users = array_merge($coreUsers, $generated);

        if ($this->pdo) {
            $stmt = $this->pdo->prepare("
                INSERT INTO users (isim, soyisim, email, password_hash, role, bolum, mezuniyet_yili, sehir, pozisyon, created_at, updated_at)
                VALUES (:isim, :soyisim, :email, :password_hash, :role, :bolum, :mezuniyet_yili, :sehir, :pozisyon, :created_at, :updated_at)
                ON CONFLICT (email) DO NOTHING
            ");

            foreach ($users as $user) {
                $stmt->execute([
                    ':isim' => $user['isim'],
                    ':soyisim' => $user['soyisim'],
                    ':email' => $user['email'],
                    ':password_hash' => $user['password_hash'],
                    ':role' => $user['role'],
                    ':bolum' => $user['bolum'],
                    ':mezuniyet_yili' => $user['mezuniyet_yili'],
                    ':sehir' => $user['sehir'],
                    ':pozisyon' => $user['pozisyon'],
                    ':created_at' => $user['created_at'],
                    ':updated_at' => $user['updated_at'],
                ]);
            }
        }

        return $users;
    }

    /**
     * Generate SQL INSERT queries
     */
    public function toSql(int $count = 10): string {
        $users = UserFactory::count($count);
        $sql = "-- Seed users table\n";
        foreach ($users as $u) {
            $sql .= sprintf(
                "INSERT INTO users (isim, soyisim, bolum, mezuniyet_yili, sehir, pozisyon, created_at, updated_at) VALUES ('%s', '%s', '%s', %d, '%s', '%s', '%s', '%s');\n",
                addslashes($u['isim']),
                addslashes($u['soyisim']),
                addslashes($u['bolum']),
                $u['mezuniyet_yili'],
                addslashes($u['sehir']),
                addslashes($u['pozisyon']),
                $u['created_at'],
                $u['updated_at']
            );
        }
        return $sql;
    }
}
