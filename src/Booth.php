<?php

declare(strict_types=1);

/**
 * Guests, their photos and the wall rules.
 * A photo reaches the wall only when the guest opted in AND the photo was approved.
 */
final class Booth
{
    public const MAX_RETAKES = 3;

    // No 0/O, 1/I/L, 5/S, 8/B: the code is read aloud and typed by the photographer.
    private const LETTERS = 'ACDEFGHJKMNPQRTUVWXY';
    private const DIGITS = '234679';

    public function __construct(private PDO $pdo)
    {
    }

    /** @param array{name:string,email:string,state:?string,marketing:bool,wall:bool} $data */
    public function registerGuest(array $data): int
    {
        $this->pdo->prepare(
            'INSERT INTO guests (code, name, email, state, marketing_opt_in, wall_opt_in, upload_token, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $this->newCode(),
            $data['name'],
            $data['email'],
            $data['state'] ?: null,
            $data['marketing'] ? 1 : 0,
            $data['wall'] ? 1 : 0,
            bin2hex(random_bytes(16)),
            date('c'),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function guest(int $id): ?array
    {
        return $this->one('SELECT * FROM guests WHERE id = ?', [$id]);
    }

    public function guestByCode(string $code): ?array
    {
        return $this->one('SELECT * FROM guests WHERE code = ?', [self::normalizeCode($code)]);
    }

    public function guestByUploadToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }

        return $this->one('SELECT * FROM guests WHERE upload_token = ?', [$token]);
    }

    /** Photographer search: the exact short code first, otherwise part of the name. Newest first. */
    public function searchGuests(string $query, int $limit = 6): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }
        $byCode = $this->guestByCode($query);
        if ($byCode) {
            return [$byCode];
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
        $stmt = $this->pdo->prepare("SELECT * FROM guests WHERE name LIKE ? ESCAPE '\\' ORDER BY id DESC LIMIT ?");
        $stmt->execute([$like, $limit]);

        return $stmt->fetchAll();
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    public static function retakesLeft(int $used): int
    {
        return max(0, self::MAX_RETAKES - $used);
    }

    /** Counts one retake and returns how many are left. Throws once the limit is reached. */
    public function useRetake(int $guestId): int
    {
        $guest = $this->guest($guestId) ?? throw new DomainException('guest_not_found');
        if ((int) $guest['retakes'] >= self::MAX_RETAKES) {
            throw new DomainException('retake_limit');
        }
        $this->pdo->prepare('UPDATE guests SET retakes = retakes + 1 WHERE id = ?')->execute([$guestId]);

        return self::retakesLeft((int) $guest['retakes'] + 1);
    }

    /** Stores the photo record. Wall status starts as "pending" only when the guest opted in to the wall. */
    public function addPhoto(int $guestId, string $file, string $source): int
    {
        $guest = $this->guest($guestId) ?? throw new DomainException('guest_not_found');
        $this->pdo->prepare('INSERT INTO photos (guest_id, file, source, wall_status, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$guestId, $file, $source, $guest['wall_opt_in'] ? 'pending' : 'none', date('c')]);
        if ($source === 'kiosk') {
            // One kiosk photo per registration: the offline-retry token stops working after it.
            $this->pdo->prepare('UPDATE guests SET upload_token = NULL WHERE id = ?')->execute([$guestId]);
        }

        return (int) $this->pdo->lastInsertId();
    }

    public function photo(int $id): ?array
    {
        return $this->one('SELECT * FROM photos WHERE id = ?', [$id]);
    }

    public function markEmailed(int $photoId): void
    {
        $this->pdo->prepare('UPDATE photos SET emailed_at = ? WHERE id = ?')->execute([date('c'), $photoId]);
    }

    /** Records the automated verdict. Photos the guest did not opt in for are never touched. */
    public function applyVerdict(int $photoId, Verdict $verdict): void
    {
        $this->pdo->prepare(
            "UPDATE photos SET wall_status = ?, moderated_by = ?, moderation_reason = ? WHERE id = ? AND wall_status = 'pending'"
        )->execute([$verdict->status, $verdict->by, $verdict->reason, $photoId]);
    }

    /** Staff decision. Overrides whatever the automated check said. */
    public function decide(int $photoId, bool $approve): void
    {
        $this->pdo->prepare(
            "UPDATE photos SET wall_status = ?, moderated_by = 'human', moderation_reason = NULL
             WHERE id = ? AND wall_status != 'none'"
        )->execute([$approve ? 'approved' : 'rejected', $photoId]);
    }

    /** File names for the wall, newest first. No names, emails or codes leave this method. */
    public function wallPhotos(int $limit = 13): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.file FROM photos p JOIN guests g ON g.id = p.guest_id
             WHERE p.wall_status = 'approved' AND g.wall_opt_in = 1
             ORDER BY p.id DESC LIMIT ?"
        );
        $stmt->execute([$limit]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function isOnWall(string $file): bool
    {
        return (bool) $this->one(
            "SELECT 1 FROM photos p JOIN guests g ON g.id = p.guest_id
             WHERE p.file = ? AND p.wall_status = 'approved' AND g.wall_opt_in = 1",
            [$file]
        );
    }

    public function photoExists(string $file): bool
    {
        return (bool) $this->one('SELECT 1 FROM photos WHERE file = ?', [$file]);
    }

    /** Moderation queue: one status, or everything with the photos that need a decision first. */
    public function queue(?string $status = null, int $limit = 24): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, g.code FROM photos p JOIN guests g ON g.id = p.guest_id
             WHERE p.wall_status != 'none' AND (? IS NULL OR p.wall_status = ?)
             ORDER BY CASE p.wall_status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END, p.id DESC LIMIT ?"
        );
        $stmt->execute([$status, $status, $limit]);

        return $stmt->fetchAll();
    }

    /** @return array{pending:int,approved:int,rejected:int} */
    public function queueCounts(): array
    {
        $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach ($this->pdo->query("SELECT wall_status, COUNT(*) AS n FROM photos WHERE wall_status != 'none' GROUP BY wall_status") as $row) {
            $counts[$row['wall_status']] = (int) $row['n'];
        }

        return $counts;
    }

    public function photoCount(int $guestId): int
    {
        return (int) $this->one('SELECT COUNT(*) AS n FROM photos WHERE guest_id = ?', [$guestId])['n'];
    }

    /** Five wrong PINs from one address lock the staff login for ten minutes. */
    public function pinLocked(string $ip): bool
    {
        $this->pdo->prepare('DELETE FROM pin_attempts WHERE created_at < ?')->execute([time() - 600]);

        return (int) $this->one('SELECT COUNT(*) AS n FROM pin_attempts WHERE ip = ?', [$ip])['n'] >= 5;
    }

    public function recordPinFailure(string $ip): void
    {
        $this->pdo->prepare('INSERT INTO pin_attempts (ip, created_at) VALUES (?, ?)')->execute([$ip, time()]);
    }

    private function newCode(): string
    {
        do {
            $code = self::LETTERS[random_int(0, 19)] . self::LETTERS[random_int(0, 19)]
                . self::DIGITS[random_int(0, 5)] . self::DIGITS[random_int(0, 5)];
        } while ($this->one('SELECT 1 FROM guests WHERE code = ?', [$code]));

        return $code;
    }

    private function one(string $sql, array $params): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch() ?: null;
    }
}
