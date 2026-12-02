<?php
require_once dirname(__DIR__, 2) . '/private/date-time.php';
$expect = static function($actual, $expected): void {
    if ($actual !== $expected) throw new RuntimeException('Date/time check failed: '.json_encode([$actual,$expected]));
};
$expect(wc_local_date('2026-01-15 12:30:00'),'15th Jan 2026 12:30');
$expect(wc_local_date('2026-07-15 12:30:00'),'15th Jul 2026 13:30');
$expect(wc_local_date('2026-07-15',false),'15th Jul 2026');
$expect(wc_local_date('2026-03-29 00:59:00'),'29th Mar 2026 00:59');
$expect(wc_local_date('2026-03-29 01:00:00'),'29th Mar 2026 02:00');
$expect(wc_local_date('2026-10-25 00:59:00'),'25th Oct 2026 01:59');
$expect(wc_local_date('2026-10-25 01:00:00'),'25th Oct 2026 01:00');
$expect(wc_local_day_bounds('29/03/2026'),['2026-03-29 00:00:00','2026-03-29 23:00:00']);
$expect(wc_local_day_bounds('25/10/2026'),['2026-10-24 23:00:00','2026-10-26 00:00:00']);
$expect(wc_local_date('2026-12-01',false),'1st Dec 2026');
$expect(wc_local_date('2026-12-02',false),'2nd Dec 2026');
$expect(wc_local_date('2026-12-03',false),'3rd Dec 2026');
$expect(wc_local_date('2026-12-11',false),'11th Dec 2026');
$expect(wc_local_date('2026-12-22',false),'22nd Dec 2026');
$expect(wc_local_day_bounds('31/02/2026'),null);
$expect(wc_local_day_bounds(''),null);
echo "PASS UK formatting, GMT/BST conversion, date-only values, invalid dates and DST day bounds\n";
