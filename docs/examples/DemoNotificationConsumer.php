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

namespace Base3\MessageHubDemo\Examples;

use Base3\CoreFoundation\Usermanager\User;
use Base3\MessageHubDemo\Display\DemoDocumentDisplay;
use Base3\MessageHubDemo\Message\DemoWelcomeMessageTypeDefinition;
use Base3\MessagingFoundation\Api\IMessageRenderer;
use Base3\MessagingFoundation\Api\IMessageService;
use Base3\MessagingFoundation\Dto\Message;
use Base3\MessagingFoundation\Dto\MessageAddress;
use Base3\MessagingFoundation\Dto\MessageAttachment;

final class DemoNotificationConsumer {

	public function __construct(
		private readonly IMessageRenderer $renderer,
		private readonly IMessageService $messages
	) {}

	/**
	 * Only pass a trusted, authorized recipient. The sample document requires demo access.
	 */
	public function notify(
		User $recipient,
		string $language,
		string $code,
		bool $document = true,
		?int $notBefore = null
	): array {
		$message = $this->render((string)$recipient->userid, $language, $code);
		if ($document) {
			$message = $message->withAttachments(
				[
					new MessageAttachment(
						'',
						'MessageHubDemo.json',
						'application/json',
						false,
						'',
						DemoDocumentDisplay::getName(),
						DemoDocumentDisplay::VERSION
					)
				]
			);
		}
		return $this->messages->notify($message, (string)$recipient->id, false, $notBefore);
	}

	/**
	 * For an authorized technical mailbox and a trusted durable PDF from the application.
	 */
	public function sendFile(string $email, string $path): string {
		if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_file($path) || !is_readable($path)) {
			throw new \InvalidArgumentException('Invalid mailbox or document.');
		}
		$message = $this->render($email, 'de', 'PDF')
			->withRecipients([new MessageAddress('to', $email)])
			->withAttachments([new MessageAttachment($path, 'Report.pdf', 'application/pdf')]);
		return $this->messages->enqueue($message, 'smtp');
	}

	private function render(string $name, string $language, string $code): Message {
		return $this->renderer->render(
			DemoWelcomeMessageTypeDefinition::getId(),
			$language,
			[
				'recipient_name' => $name,
				'demo_title' => 'MessageHubDemo',
				'demo_code' => $code,
				'sent_at' => gmdate(DATE_ATOM),
				'system_name' => 'BASE3'
			]
		);
	}
}
