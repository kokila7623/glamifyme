<?php
declare(strict_types=1);

/** Server-side validation. Each method returns an error message, or null when the value is valid. */
final class Validator
{
    public const MAX_DAYS_AHEAD = 90;

    public static function username(string $v): ?string
    {
        return preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $v)
            ? null : 'Username must be 3-30 characters (letters, numbers, dot, dash, underscore).';
    }

    public static function email(string $v): ?string
    {
        return (strlen($v) <= 120 && filter_var($v, FILTER_VALIDATE_EMAIL))
            ? null : 'Please enter a valid email address.';
    }

    public static function password(string $v): ?string
    {
        if (strlen($v) < 8 || strlen($v) > 72) {
            return 'Password must be between 8 and 72 characters.';
        }
        if (!preg_match('/[A-Za-z]/', $v) || !preg_match('/\d/', $v)) {
            return 'Password must contain at least one letter and one number.';
        }
        return null;
    }

    public static function personName(string $v): ?string
    {
        return preg_match("/^[\p{L} .'-]{2,60}$/u", $v) ? null : 'Please enter your name (2-60 letters).';
    }

    /** Indian mobile number: 10 digits starting with 6-9. */
    public static function phone(string $v): ?string
    {
        return preg_match('/^[6-9]\d{9}$/', $v) ? null : 'Enter a valid 10-digit mobile number.';
    }

    public static function people(string $v): ?string
    {
        return (ctype_digit($v) && (int)$v >= 1 && (int)$v <= 10) ? null : 'Number of people must be between 1 and 10.';
    }

    /** Booking date: a real date, today or later, within MAX_DAYS_AHEAD days. */
    public static function date(string $v, ?DateTimeImmutable $today = null): ?string
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) {
            return 'Please choose a valid date.';
        }
        $today ??= new DateTimeImmutable('today');
        if ($d < $today) {
            return 'The date cannot be in the past.';
        }
        if ($d > $today->modify('+' . self::MAX_DAYS_AHEAD . ' days')) {
            return 'Bookings open up to ' . self::MAX_DAYS_AHEAD . ' days ahead.';
        }
        return null;
    }

    /** Half-hour slots from 09:00 to 19:30 (HH:MM). */
    public static function slots(): array
    {
        $slots = [];
        for ($m = 9 * 60; $m <= 19 * 60 + 30; $m += 30) {
            $slots[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        }
        return $slots;
    }

    public static function slot(string $v): ?string
    {
        return in_array($v, self::slots(), true) ? null : 'Please choose a valid time slot.';
    }

    /** A slot on today's date must still be in the future. */
    public static function notInPast(string $date, string $slot, ?DateTimeImmutable $now = null): ?string
    {
        $now ??= new DateTimeImmutable('now');
        $when = DateTimeImmutable::createFromFormat('Y-m-d H:i', "$date $slot");
        return ($when && $when > $now) ? null : 'That time has already passed. Please pick a later slot.';
    }

    /** Only allow redirects to paths inside this site (prevents open-redirect attacks). */
    public static function safePath(?string $path, string $fallback = '/'): string
    {
        if ($path === null || $path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\')
            || preg_match('/[\x00-\x1f]/', $path)) {
            return $fallback;
        }
        return $path;
    }
}
