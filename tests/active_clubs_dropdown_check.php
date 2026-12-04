<?php
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';

use App\Helpers\RollTeamHelper;

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("
    CREATE TABLE roll_clubs (
        id INTEGER PRIMARY KEY,
        club_name TEXT NOT NULL
    );
    CREATE TABLE roll_users (
        id INTEGER PRIMARY KEY,
        role TEXT NOT NULL,
        account_status TEXT NULL,
        club_id INTEGER NULL
    );
");

$pdo->exec("
    INSERT INTO roll_clubs (id, club_name) VALUES
    (1, 'Klub Yatim Dihapus'),
    (2, 'Zebra Skate Club'),
    (3, 'Alpha Inline Skate'),
    (4, 'Suspended Skate'),
    (5, 'Pending Baru Club'),
    (6, 'Admin Orphan Club');

    INSERT INTO roll_users (id, role, account_status, club_id) VALUES
    (10, 'user', 'active', 2),
    (11, 'user', 'active', 3),
    (12, 'user', 'suspended', 4),
    (13, 'user', 'pending', 5),
    (14, 'admin', 'active', 6);
");

$clubs = RollTeamHelper::getActiveClubs($pdo);
$names = array_column($clubs, 'club_name');

assert($names === ['Alpha Inline Skate', 'Pending Baru Club', 'Zebra Skate Club'], 'Expected only active/pending user clubs sorted alphabetically, got: ' . json_encode($names));

// Simulasikan penghapusan akun user untuk Zebra Skate Club
$pdo->exec("DELETE FROM roll_users WHERE id = 10");
$clubsAfter = RollTeamHelper::getActiveClubs($pdo);
$namesAfter = array_column($clubsAfter, 'club_name');

assert($namesAfter === ['Alpha Inline Skate', 'Pending Baru Club'], 'Expected Zebra Skate Club excluded immediately after roll_users delete, got: ' . json_encode($namesAfter));

echo "ALL ACTIVE CLUB DROPDOWN CHECKS PASSED (2 assertions)\n";
