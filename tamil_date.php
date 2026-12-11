<?php
// Tamil solar calendar date (month name and day, e.g. "மார்கழி 1") for a
// date in India. The month is the sidereal sign (Lahiri) the sun is in at
// noon IST; day 1 is the first day it is in that sign at noon. This matches
// the printed calendars for 2025-26 (Thai 1 = 15 Jan 2026, Chithirai 1 =
// 14 Apr, Aadi 1 = 17 Jul) but can be a day off at a month's start, so the
// approver should glance at it.
const TAMIL_MONTHS = ['சித்திரை', 'வைகாசி', 'ஆனி', 'ஆடி', 'ஆவணி', 'புரட்டாசி',
                      'ஐப்பசி', 'கார்த்திகை', 'மார்கழி', 'தை', 'மாசி', 'பங்குனி'];

function tamil_date($ymd) {
    $sign = function ($ymd) {
        $jd = gregoriantojd((int) substr($ymd, 5, 2), (int) substr($ymd, 8, 2), (int) substr($ymd, 0, 4)) - 0.2292; // 06:30 UTC = noon IST
        return (int) floor(tamil_sidereal_sun($jd) / 30);
    };
    $month = $sign($ymd);
    $day = 1;
    $d = new DateTime($ymd);
    for ($i = 0; $i < 32; $i++) {
        $d->modify('-1 day');
        if ($sign($d->format('Y-m-d')) !== $month) {
            break;
        }
        $day++;
    }
    return TAMIL_MONTHS[$month] . ' ' . $day;
}

// Sun's sidereal longitude in degrees (Meeus low precision, Lahiri ayanamsa).
function tamil_sidereal_sun($jd) {
    $t = ($jd - 2451545.0) / 36525;
    $l0 = 280.46646 + 36000.76983 * $t + 0.0003032 * $t * $t;
    $m = deg2rad(357.52911 + 35999.05029 * $t - 0.0001537 * $t * $t);
    $c = (1.914602 - 0.004817 * $t) * sin($m) + (0.019993 - 0.000101 * $t) * sin(2 * $m) + 0.000289 * sin(3 * $m);
    $omega = deg2rad(125.04 - 1934.136 * $t);
    $apparent = $l0 + $c - 0.00569 - 0.00478 * sin($omega);
    $ayanamsa = 23.85306 + 1.39722 * $t;  // Lahiri, about 50.29" a year
    return fmod(fmod($apparent - $ayanamsa, 360) + 360, 360);
}
?>
