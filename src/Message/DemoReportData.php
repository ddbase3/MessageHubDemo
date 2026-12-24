<?php declare(strict_types=1);

/***********************************************************************
 * This file is part of MessageHubDemo for BASE3 Framework.
 *
 * MessageHubDemo demonstrates the use of MessageHub messaging services.
 * It provides example message definitions, report mailing and delivery
 * workflows using the public messaging contracts.
 *
 * Developed by Daniel Dahme
 * Licensed under GPL-3.0-or-later
 * https://www.gnu.org/licenses/gpl-3.0.en.html
 *
 * https://base3.de/v/messagehubdemo
 * https://github.com/ddbase3/MessageHubDemo
 **********************************************************************/

namespace Base3\MessageHubDemo\Message;

/**
 * Versioned synthetic report source; same reference always returns the same non-personal bytes.
 */
final class DemoReportData {

	public static function report(string $reference): array {
		if (!preg_match(
			'/^report-v1:([1-9][0-9]{0,10}):([1-9][0-9]{0,2}):([1-9][0-9]{0,3}):(all|north|south)$/D',
			$reference,
			$m
		)
			|| (int)$m[2]>365 || (int)$m[3]>1000) throw new \InvalidArgumentException('Invalid report reference.');
		$time = (int)$m[1];
		$days = (int)$m[2];
		$max = (int)$m[3];
		$scope = $m[4];
		$rows = [];
		for ($i = 0;$i<$max;$i++) {
			$region = $i%2 === 0?'north':'south';
			if ($scope !== 'all' && $scope !== $region) continue;
			$rows[] = [$i+1, gmdate('Y-m-d', $time-($i%$days)*86400), $region, ($i*17+13)%101];
		}
		return [
			'date' => gmdate(
				'Y-m-d',
				$time
			),
			'start' => gmdate(
				'Y-m-d',
				$time-($days-1)*86400
			),
			'rows' => $rows
		];
	}

	public static function csv(string $reference): string {
		$report = self::report($reference);
		$lines = ['id,date,region,value'];
		foreach ($report['rows'] as $row) $lines[] = implode(',', $row);
		return implode("\r\n", $lines) . "\r\n";
	}
}
