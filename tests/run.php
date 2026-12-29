<?php
declare(strict_types=1);

require __DIR__ . '/../src/Club.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectError(int $status, callable $operation): void
{
    try {
        $operation();
    } catch (ApiError $error) {
        check($error->status === $status, 'Unexpected error status: ' . $error->status);
        return;
    }
    throw new RuntimeException("Expected HTTP $status error.");
}

$club = Club::open(':memory:');
check(count($club->stations()) === 6, 'Station seed failed.');

// Running the schema again must not re-create renamed demo stations.
$seedDb = new PDO('sqlite::memory:');
$seedDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$schema = file_get_contents(__DIR__ . '/../database/schema.sql');
$seedDb->exec($schema);
$seedDb->exec("UPDATE stations SET label = 'CUSTOM-01' WHERE label = 'PC-01'");
$seedDb->exec($schema);
check((int) $seedDb->query('SELECT COUNT(*) FROM stations')->fetchColumn() === 6, 'Stations duplicated.');
check((int) $seedDb->query("SELECT COUNT(*) FROM stations WHERE label = 'PC-01'")->fetchColumn() === 0, 'Renamed station recreated.');

$player = $club->addMember('Demo Player', 'player@example.com');
$other = $club->addMember('Second Player', 'second@example.com');
$memberId = (int) $player['id'];
$otherId = (int) $other['id'];

expectError(422, fn() => $club->addMember('', 'valid@example.com'));
expectError(422, fn() => $club->addMember('Demo', 'invalid'));
expectError(409, fn() => $club->addMember('Duplicate', 'PLAYER@example.com'));
// arabic names should work (was broken before)
$club->addMember(str_repeat('?', 80), 'arabic@example.com');
expectError(422, fn() => $club->addMember(str_repeat('?', 101), 'long@example.com'));

expectError(404, fn() => $club->startSession(999, 1, 1000));
expectError(404, fn() => $club->startSession($memberId, 999, 1000));

$session = $club->startSession($memberId, 1, 1000);
$id = (int) $session['id'];
check((int) $club->dashboard()['stats']['active_sessions'] === 1, 'Session not active.');
expectError(409, fn() => $club->startSession($otherId, 1, 1001));
expectError(409, fn() => $club->startSession($memberId, 2, 1001));
expectError(422, fn() => $club->endSession($id, 999));

$completed = $club->endSession($id, 4600);
check((int) $completed['total_fils'] === 1500, 'One hour should cost AED 15.');
check((int) $club->dashboard()['stats']['revenue_fils'] === 1500, 'Revenue mismatch.');
expectError(409, fn() => $club->endSession($id, 4601));

$next = $club->startSession($otherId, 1, 4601);
check($next['ended_at'] === null, 'Station must be released after checkout.');

check(Club::calculateTotal(1500, 0) === 25, 'Minimum minute price incorrect.');
check(Club::calculateTotal(1500, 61) === 50, 'Partial minute rounding incorrect.');
check(Club::calculateTotal(2400, 1800) === 1200, 'VIP rate incorrect.');
echo "All checks passed.\n";
