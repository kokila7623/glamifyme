<?php
declare(strict_types=1);

final class SlotTakenException extends RuntimeException
{
}

final class Appointments
{
    public const STATUSES = ['pending', 'confirmed', 'cancelled'];

    /**
     * Create a booking. The salon row is locked inside a transaction so two people
     * cannot grab the same slot at the same moment (prevents double booking).
     */
    public static function book(int $userId, int $salonId, int $serviceId, string $name, string $phone,
                                string $date, string $slot, int $people): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id FROM salons WHERE id = ? FOR UPDATE');
            $lock->execute([$salonId]);
            if (!$lock->fetch()) {
                throw new RuntimeException('That salon no longer exists.');
            }

            $taken = $pdo->prepare(
                "SELECT COUNT(*) FROM appointments
                 WHERE salon_id = ? AND appt_date = ? AND appt_time = ? AND status <> 'cancelled'"
            );
            $taken->execute([$salonId, $date, $slot . ':00']);
            if ((int)$taken->fetchColumn() > 0) {
                throw new SlotTakenException('Sorry, that time slot was just booked. Please choose another.');
            }

            $ins = $pdo->prepare(
                'INSERT INTO appointments (user_id, salon_id, service_id, customer_name, phone, appt_date, appt_time, people)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$userId, $salonId, $serviceId, $name, $phone, $date, $slot . ':00', $people]);
            $id = (int)$pdo->lastInsertId();
            $pdo->commit();
            return $id;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    /** Slots (HH:MM) already taken for a salon on a date. */
    public static function bookedSlots(int $salonId, string $date): array
    {
        $st = Database::pdo()->prepare(
            "SELECT TIME_FORMAT(appt_time, '%H:%i') FROM appointments
             WHERE salon_id = ? AND appt_date = ? AND status <> 'cancelled'"
        );
        $st->execute([$salonId, $date]);
        return $st->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function forUser(int $userId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT a.*, s.name AS salon_name, s.location, sv.name AS service_name
             FROM appointments a
             JOIN salons s ON s.id = a.salon_id
             JOIN services sv ON sv.id = a.service_id
             WHERE a.user_id = ? ORDER BY a.appt_date DESC, a.appt_time DESC'
        );
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    /** A customer can cancel only their own, not-yet-cancelled, upcoming booking. */
    public static function cancelForUser(int $id, int $userId): bool
    {
        $st = Database::pdo()->prepare(
            "UPDATE appointments SET status = 'cancelled'
             WHERE id = ? AND user_id = ? AND status <> 'cancelled' AND appt_date >= CURDATE()"
        );
        $st->execute([$id, $userId]);
        return $st->rowCount() === 1;
    }

    // ---- admin ------------------------------------------------------------

    public static function all(?string $status = null): array
    {
        $sql = 'SELECT a.*, s.name AS salon_name, sv.name AS service_name, u.username
                FROM appointments a
                JOIN salons s ON s.id = a.salon_id
                JOIN services sv ON sv.id = a.service_id
                JOIN users u ON u.id = a.user_id';
        $args = [];
        if ($status !== null && in_array($status, self::STATUSES, true)) {
            $sql .= ' WHERE a.status = ?';
            $args[] = $status;
        }
        $st = Database::pdo()->prepare($sql . ' ORDER BY a.appt_date DESC, a.appt_time DESC LIMIT 500');
        $st->execute($args);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT a.*, s.name AS salon_name FROM appointments a JOIN salons s ON s.id = a.salon_id WHERE a.id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, self::STATUSES, true)) {
            return false;
        }
        $st = Database::pdo()->prepare('UPDATE appointments SET status = ? WHERE id = ?');
        $st->execute([$status, $id]);
        return $st->rowCount() === 1;
    }

    /** Numbers for the admin dashboard. */
    public static function stats(): array
    {
        $pdo = Database::pdo();
        $count = static fn(string $sql): int => (int)$pdo->query($sql)->fetchColumn();
        return [
            'users'        => $count('SELECT COUNT(*) FROM users'),
            'salons'       => $count('SELECT COUNT(*) FROM salons'),
            'appointments' => $count('SELECT COUNT(*) FROM appointments'),
            'pending'      => $count("SELECT COUNT(*) FROM appointments WHERE status = 'pending'"),
            'by_status'    => $pdo->query('SELECT status, COUNT(*) AS n FROM appointments GROUP BY status')
                                  ->fetchAll(PDO::FETCH_KEY_PAIR),
            'top_salons'   => $pdo->query(
                "SELECT s.name, COUNT(a.id) AS n FROM salons s
                 LEFT JOIN appointments a ON a.salon_id = s.id AND a.status <> 'cancelled'
                 GROUP BY s.id, s.name ORDER BY n DESC, s.name LIMIT 5"
            )->fetchAll(),
        ];
    }
}
