<?php
// Calendar dates stay calendar dates; stored instants are UTC, displayed in London.
date_default_timezone_set('Europe/London');
function wc_local_date(?string $value, bool $withTime = true): string {
    if ($value === null || $value === '' || str_starts_with($value, '0000-00-00')) return '—';
    $date = new DateTimeImmutable($value, new DateTimeZone('UTC'));
    return $withTime
        ? $date->setTimezone(new DateTimeZone('Europe/London'))->format('jS M Y H:i')
        : $date->format('jS M Y');
}
/** UTC boundaries for one London calendar day, including 23/25-hour DST days. */
function wc_local_day_bounds(string $value): ?array {
    $day = DateTimeImmutable::createFromFormat('!d/m/Y', $value, new DateTimeZone('Europe/London'));
    if (!$day || $day->format('d/m/Y') !== $value) return null;
    $utc = new DateTimeZone('UTC');
    return [$day->setTimezone($utc)->format('Y-m-d H:i:s'), $day->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s')];
}
