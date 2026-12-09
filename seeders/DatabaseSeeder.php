<?php
require_once __DIR__ . '/UserSeeder.php';
require_once __DIR__ . '/AnnouncementSeeder.php';
require_once __DIR__ . '/JobPostingSeeder.php';

/**
 * DatabaseSeeder
 * Master seeder to execute all seeders
 */
class DatabaseSeeder {
    private ?PDO $pdo;

    public function __construct(?PDO $pdo = null) {
        $this->pdo = $pdo;
    }

    /**
     * Run all seeders
     */
    public function run(): void {
        echo "Seeding Users...\n";
        $userSeeder = new UserSeeder($this->pdo);
        $userSeeder->run(10);
        echo "  [OK] Users seeded.\n";

        echo "Seeding Announcements...\n";
        $announcementSeeder = new AnnouncementSeeder($this->pdo);
        $announcementSeeder->run(5);
        echo "  [OK] 5 announcements seeded.\n";

        echo "Seeding Job Postings...\n";
        $jobSeeder = new JobPostingSeeder($this->pdo);
        $jobSeeder->run(6);
        echo "  [OK] 6 job postings seeded.\n";

        echo "Database seeding completed successfully!\n";
    }

    /**
     * Generate full SQL file for seeders
     */
    public function toSql(): string {
        $userSeeder = new UserSeeder();
        $announcementSeeder = new AnnouncementSeeder();
        $jobSeeder = new JobPostingSeeder();

        $sql = "-- Database Seed Script\n\n";
        $sql .= $userSeeder->toSql(10);
        $sql .= "\n";
        $sql .= $announcementSeeder->toSql(5);
        $sql .= "\n";
        $sql .= $jobSeeder->toSql(6);
        return $sql;
    }
}
