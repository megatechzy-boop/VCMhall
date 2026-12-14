<?php
declare(strict_types=1);

// Booking sessions. The Small Hall can be booked for the full day, or separately for the morning and the evening.
// The Big Hall is always booked for the full day. Kept apart from booking-store.php because the live site also has an older copy of that file.

const BOOKING_SESSIONS = ['full' => 'Full day', 'morning' => 'Morning', 'evening' => 'Evening'];

/** Adds bookings.session once and lets one date hold a morning and an evening booking. Call before starting a transaction. */
function booking_sessions_ensure(PDO $db): void
{
    static $done = false;
    if ($done) return;
    if (!$db->query("SHOW COLUMNS FROM bookings LIKE 'session'")->fetch()) {
        // Existing bookings become full day, so no date that is taken today opens up.
        $db->exec("ALTER TABLE bookings ADD COLUMN session VARCHAR(8) NOT NULL DEFAULT 'full' AFTER hall");
    }
    $unique = [];
    foreach ($db->query('SHOW INDEX FROM bookings')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if ((int) $row['Non_unique'] === 0) $unique[$row['Key_name']][] = $row['Column_name'];
    }
    $hasSessionKey = false;
    $oldKey = '';
    foreach ($unique as $name => $columns) {
        sort($columns);
        if ($columns === ['booked_date', 'hall']) $oldKey = (string) $name;
        if ($columns === ['booked_date', 'hall', 'session']) $hasSessionKey = true;
    }
    // Add the new rule before dropping the old one, so a date is never left unprotected.
    if (!$hasSessionKey) $db->exec('ALTER TABLE bookings ADD UNIQUE KEY one_booking_per_hall_session (booked_date, hall, session)');
    if ($oldKey !== '') $db->exec('ALTER TABLE bookings DROP INDEX `' . str_replace('`', '``', $oldKey) . '`');
    $done = true;
}

/** A posted session; anything else, and every Big Hall booking, is the full day. */
function booking_session_clean(string $hall, string $session): string
{
    $session = strtolower(trim($session));
    return $hall === 'small' && isset(BOOKING_SESSIONS[$session]) ? $session : 'full';
}

/** Sessions that can still be booked: all three on an empty date, the other half when one half is taken, [] when nothing is left. */
function booking_free_sessions(PDO $db, string $date, string $hall, int $exceptId = 0, bool $lock = false): array
{
    $query = $db->prepare('SELECT session FROM bookings WHERE booked_date = ? AND hall = ? AND id <> ?' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$date, $hall, $exceptId]);
    $taken = $query->fetchAll(PDO::FETCH_COLUMN);
    if ($hall !== 'small') return $taken ? [] : ['full'];
    if (!$taken) return array_keys(BOOKING_SESSIONS);
    if (in_array('full', $taken, true)) return [];
    return array_values(array_diff(['morning', 'evening'], $taken));
}

/** Dates with nothing left to book in this hall. A Small Hall date with one free session is not in the list. */
function booking_full_dates(PDO $db, string $hall, string $from, string $to = '9999-12-31'): array
{
    $query = $db->prepare("SELECT booked_date FROM bookings WHERE hall = ? AND booked_date >= ? AND booked_date <= ? GROUP BY booked_date HAVING SUM(session = 'full') > 0 OR COUNT(DISTINCT session) >= 2 ORDER BY booked_date");
    $query->execute([$hall, $from, $to]);
    return array_map('strval', $query->fetchAll(PDO::FETCH_COLUMN));
}

/** "Small Hall", "Small Hall (Morning)". */
function booking_hall_label(string $hall, string $session = 'full'): string
{
    return ucfirst($hall) . ' Hall' . ($session === 'morning' || $session === 'evening' ? ' (' . BOOKING_SESSIONS[$session] . ')' : '');
}

/** Why a session cannot be booked, in words staff can act on; '' when it is free. */
function booking_session_conflict(array $free, string $hall, string $session, string $date): string
{
    if (in_array($session, $free, true)) return '';
    $day = date('d M Y', strtotime($date));
    if (!$free) return ucfirst($hall) . ' Hall is already booked or unavailable on ' . $day . '. Choose another date.';
    return 'Small Hall on ' . $day . ': only the ' . BOOKING_SESSIONS[$free[0]] . ' session is free. Choose ' . BOOKING_SESSIONS[$free[0]] . ' or another date.';
}
