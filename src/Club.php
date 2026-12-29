<?php
declare(strict_types=1);

final class ApiError extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }
}

final class Club
{
    public function __construct(private PDO $db)
    {
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys = ON');
        $this->db->exec('PRAGMA busy_timeout = 3000');
    }

    public static function open(string $path): self
    {
        $db = new PDO('sqlite:' . $path);
        $club = new self($db);
        $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
        if ($schema === false) {
            throw new RuntimeException('Database schema not found.');
        }
        $db->exec($schema);
        return $club;
    }

    public function members(): array
    {
        return $this->db->query(
            'SELECT m.*, EXISTS (
                SELECT 1 FROM sessions s WHERE s.member_id = m.id AND s.ended_at IS NULL
            ) AS active FROM members m ORDER BY m.name'
        )->fetchAll();
    }

    public function addMember(string $name, string $email): array
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        // strlen counts bytes, so Arabic names could be rejected before 100 characters.
        // Use a Unicode regex so mbstring is not required.
        if (!preg_match('/^.{1,100}$/u', $name)) {
            throw new ApiError(422, 'Name must be between 1 and 100 characters.');
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ApiError(422, 'Enter a valid email address.');
        }
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO members(name, email, created_at) VALUES (?, ?, ?)'
            );
            $stmt->execute([$name, $email, time()]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ApiError(409, 'This email is already registered.');
            }
            throw $e;
        }
        $stmt = $this->db->prepare('SELECT * FROM members WHERE id = ?');
        $stmt->execute([(int) $this->db->lastInsertId()]);
        return $stmt->fetch();
    }

    public function stations(): array
    {
        return $this->db->query(
            'SELECT st.*, s.id AS session_id, m.name AS member_name
             FROM stations st LEFT JOIN sessions s ON s.station_id = st.id
                 AND s.ended_at IS NULL
             LEFT JOIN members m ON m.id = s.member_id ORDER BY st.id'
        )->fetchAll();
    }

    public function sessions(): array
    {
        return $this->db->query(
            'SELECT s.*, m.name AS member_name, st.label AS station_label
             FROM sessions s JOIN members m ON m.id = s.member_id
             JOIN stations st ON st.id = s.station_id
             ORDER BY s.ended_at IS NULL DESC, s.started_at DESC, s.id DESC LIMIT 100'
        )->fetchAll();
    }

    public function dashboard(): array
    {
        $stats = $this->db->query(
            'SELECT COUNT(*) AS total_sessions,
                    COALESCE(SUM(CASE WHEN ended_at IS NULL THEN 1 ELSE 0 END), 0) AS active_sessions,
                    COALESCE(SUM(total_fils), 0) AS revenue_fils
             FROM sessions'
        )->fetch();
        return [
            'members' => $this->members(),
            'stations' => $this->stations(),
            'sessions' => $this->sessions(),
            'stats' => $stats,
        ];
    }

    public function startSession(int $memberId, int $stationId, ?int $now = null): array
    {
        return $this->write(function () use ($memberId, $stationId, $now): array {
            $member = $this->db->prepare('SELECT id FROM members WHERE id = ?');
            $member->execute([$memberId]);
            if (!$member->fetch()) {
                throw new ApiError(404, 'Member not found.');
            }
            $station = $this->db->prepare('SELECT hourly_rate_fils FROM stations WHERE id = ?');
            $station->execute([$stationId]);
            $rate = $station->fetchColumn();
            if ($rate === false) {
                throw new ApiError(404, 'Station not found.');
            }
            $active = $this->db->prepare(
                'SELECT id FROM sessions WHERE ended_at IS NULL AND (station_id = ? OR member_id = ?)'
            );
            $active->execute([$stationId, $memberId]);
            if ($active->fetch()) {
                throw new ApiError(409, 'Member or station already has an active session.');
            }
            $stmt = $this->db->prepare(
                'INSERT INTO sessions(member_id, station_id, started_at, hourly_rate_fils)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$memberId, $stationId, $now ?? time(), $rate]);
            return $this->session((int) $this->db->lastInsertId());
        });
    }

    public function endSession(int $id, ?int $now = null): array
    {
        return $this->write(function () use ($id, $now): array {
            $session = $this->session($id);
            if ($session['ended_at'] !== null) {
                throw new ApiError(409, 'Session has already ended.');
            }
            $end = $now ?? time();
            if ($end < (int) $session['started_at']) {
                throw new ApiError(422, 'Session cannot end before it starts.');
            }
            $total = self::calculateTotal(
                (int) $session['hourly_rate_fils'],
                $end - (int) $session['started_at']
            );
            $stmt = $this->db->prepare('UPDATE sessions SET ended_at = ?, total_fils = ? WHERE id = ?');
            $stmt->execute([$end, $total, $id]);
            return $this->session($id);
        });
    }

    // bill per started minute, minimum 1 minute.
    // Store money in integer fils to avoid floating-point rounding.
    // TODO: maybe add a discount for members later
    public static function calculateTotal(int $rateFils, int $seconds): int
    {
        $minutes = max(1, intdiv(max(0, $seconds) + 59, 60));
        return intdiv($minutes * $rateFils + 59, 60);
    }

    private function session(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, m.name AS member_name, st.label AS station_label
             FROM sessions s JOIN members m ON m.id = s.member_id
             JOIN stations st ON st.id = s.station_id WHERE s.id = ?'
        );
        $stmt->execute([$id]);
        $session = $stmt->fetch();
        if (!$session) {
            throw new ApiError(404, 'Session not found.');
        }
        return $session;
    }

    private function write(callable $operation): array
    {
        // Lock first, then check; otherwise two requests can grab the same station.
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $result = $operation();
            $this->db->exec('COMMIT');
            return $result;
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }
}
