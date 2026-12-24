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

namespace Base3\MessageHubDemo\Test;

use Base3\CoreFoundation\Usermanager\User;
use Base3\MessageHubDemo\Examples\DemoNotificationConsumer;
use Base3\MessageHubDemo\Display\DemoDocumentDisplay;
use Base3\MessagingFoundation\Api\IMessageRenderer;
use Base3\MessagingFoundation\Api\IMessageService;
use Base3\MessagingFoundation\Dto\Message;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/docs/examples/DemoNotificationConsumer.php';

final class DemoNotificationConsumerTest extends TestCase {

	public function testPersonalDocumentOptOutAndTechnicalFile(): void {
		$base = new Message('messagehubdemowelcomemessage', 'Demo', 'Text');
		$renderer = $this->createMock(IMessageRenderer::class);
		$renderer->expects(self::exactly(3))->method('render')->with(
			$base->getTypeName(),
			self::anything(),
			self::callback(
				fn(array $data) => isset($data['recipient_name'], $data['demo_title'],
				$data['demo_code'], $data['sent_at'], $data['system_name'])
			)
		)->willReturn($base);
		$service = $this->createMock(IMessageService::class);
		$service->expects(self::exactly(2))->method('notify')->with(
			self::callback(
				function (Message $m): bool {
			self::assertSame([], $m->getRecipients());
			if ($m->getAttachments()) {
				$file = $m->getAttachments()[0];
				self::assertSame(DemoDocumentDisplay::getName(), $file->getSource());
				self::assertSame(DemoDocumentDisplay::VERSION, $file->getReference());
			}
			return true;
		}
			),
			'42',
			false,
			2000000000
		)->willReturnCallback(fn(Message $m) => $m->getAttachments() ? ['inapp' => 'q1'] : []);
		$consumer = new DemoNotificationConsumer($renderer, $service);
		$user = User::fromArray(['id' => 42, 'userid' => 'alice']);
		self::assertSame(['inapp' => 'q1'], $consumer->notify($user, 'de', 'A', true, 2000000000));
		self::assertSame([], $consumer->notify($user, 'en', 'B', false, 2000000000));
		$path = tempnam(sys_get_temp_dir(), 'mh');
		try {
			$service->expects(self::once())->method('enqueue')->with(
				self::callback(
					fn(Message $m) =>
				$m->getRecipients()[0]->getAddress() === 'ops@example.org' &&
				$m->getAttachments()[0]->getPath() === $path
				),
				'smtp'
			)->willReturn('q2');
			self::assertSame('q2', $consumer->sendFile('ops@example.org', $path));
			self::assertSame([], $base->getAttachments());
		} finally {
			unlink($path);
		}
	}
}
