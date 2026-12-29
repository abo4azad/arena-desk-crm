<?php
declare(strict_types=1);

require __DIR__ . '/../src/Club.php';

$storage = __DIR__ . '/../storage';
$path = $storage . '/club.sqlite';
if (file_exists($path)) {
    fwrite(STDERR, "Demo seeding requires a fresh checkout with no existing database.\n");
    exit(1);
}
if (!is_dir($storage) && !mkdir($storage, 0770, true)) {
    throw new RuntimeException('Unable to create storage directory.');
}

$club = Club::open($path);
$now = time();
$alex = $club->addMember('Alex Morgan', 'alex@example.com');
$sam = $club->addMember('Sam Taylor', 'sam@example.com');
$jamie = $club->addMember('Jamie Lee', 'jamie@example.com');
$jordan = $club->addMember('Jordan Kim', 'jordan@example.com');

$finished = $club->startSession((int) $alex['id'], 1, $now - 105 * 60);
$club->endSession((int) $finished['id'], $now - 45 * 60);
$finished = $club->startSession((int) $jordan['id'], 5, $now - 75 * 60);
$club->endSession((int) $finished['id'], $now - 30 * 60);

$club->startSession((int) $sam['id'], 2, $now - 24 * 60);
$club->startSession((int) $jamie['id'], 6, $now - 12 * 60);

echo "Fictional demo data ready.\n";
