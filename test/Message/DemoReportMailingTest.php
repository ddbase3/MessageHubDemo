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

namespace Base3\MessageHubDemo\Test\Message;

use Base3\CoreFoundation\Translation\Api\ITranslation;
use Base3\CoreFoundation\Usermanager\User;
use Base3\MessageHubDemo\Message\{DemoReportMailing, DemoReportData};
use Base3\MessagingFoundation\Dto\MailingExecutionContext;
use Base3\CoreFoundation\Util\Schema\JsonSchemaValidator;
use PHPUnit\Framework\TestCase;

final class DemoReportMailingTest extends TestCase {

	public function testDefaultSchemaAndStableSyntheticReport(): void {
		$translation = $this->createStub(ITranslation::class);
		$definition = new DemoReportMailing($translation);
		$config = $definition->getDefaultConfiguration();
		self::assertTrue(
			(new JsonSchemaValidator())->validate(
				(object)$config,
				$definition->getConfigurationSchema()
			)['valid']
		);
		$user = User::fromArray(['id' => 42, 'name' => 'Test user', 'lang' => 'de']);
		$context = new MailingExecutionContext('run', 1760000000, 'regular', 'test');
		$result = $definition->generate($config, $user, $context);
		self::assertSame(20, $result->placeholders['record_count']);
		self::assertSame('Test user', $result->placeholders['recipient_name']);
		$ref = $result->attachments[0]->getReference();
		self::assertSame($ref, $definition->generate($config, $user, $context)->attachments[0]->getReference());
		$csv = DemoReportData::csv($ref);
		self::assertStringNotContainsString('Test user', $csv);
		self::assertCount(21, explode("\r\n", trim($csv)));
		$config['attach_csv'] = false;
		self::assertSame([], $definition->generate($config, $user, $context)->attachments);
		$config['max_records'] = 0;
		self::assertFalse(
			(new JsonSchemaValidator())->validate(
				(object)$config,
				$definition->getConfigurationSchema()
			)['valid']
		);
	}

	public function testMalformedReferenceIsRejected(): void {
		$this->expectException(\InvalidArgumentException::class);
		DemoReportData::csv('report-v1:1760000000:7:2000:all');
	}
}
