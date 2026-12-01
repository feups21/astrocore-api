<?php

namespace App\Core;

use DateTime;
use DateTimeZone;

class DateTimeResolver
{
    /**
     * Resolves DateTimeZone based on longitude or custom explicit string.
     */
    public function getTimezone(float $longitude, ?string $customTimezone = null): DateTimeZone
    {
        if ($customTimezone !== null && trim($customTimezone) !== '') {
            return new DateTimeZone($customTimezone);
        }

        $offsetHours = (int) round($longitude / 15.0);
        $formattedOffset = sprintf('%+03d:00', $offsetHours);

        return new DateTimeZone($formattedOffset);
    }

    /**
     * Parses a local date/time string into a UTC DateTime instance.
     */
    public function parseToUtc(string $dateString, float $longitude, ?string $customTimezone = null): DateTime
    {
        $localTz = $this->getTimezone($longitude, $customTimezone);
        $dateTime = new DateTime($dateString, $localTz);
        $dateTime->setTimezone(new DateTimeZone('UTC'));

        return $dateTime;
    }

    /**
     * Formats a Unix timestamp into a local time string for a given timezone.
     */
    public function formatLocalTime(int $timestamp, DateTimeZone $timezone, string $format = 'H:i:s'): string
    {
        $dateTime = new DateTime("@$timestamp");
        $dateTime->setTimezone($timezone);

        return $dateTime->format($format);
    }
}