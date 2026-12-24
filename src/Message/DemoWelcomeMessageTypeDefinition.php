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

use Base3\MessagingFoundation\Base\AbstractMessageTypeDefinition;

final class DemoWelcomeMessageTypeDefinition extends AbstractMessageTypeDefinition {

	public function __construct(private readonly \Base3\CoreFoundation\Translation\Api\ITranslation $translation) {}

	public static function getId(): string {
		return 'messagehubdemowelcomemessage';
	}

	public function getDefaultVariants(): array {
		return [
			'de' => [
				'subject' => $this->getDefaultSubject(),
				'body_text' => $this->getDefaultBodyText(),
				'body_html' => $this->getDefaultBodyHtml(),
				'fallback_flag' => false
			],
			'en' => [
				'subject' => $this->getDefaultSubject(),
				'body_text' => "Hello {{recipient_name}},\n\nthis is a test message from MessageHub.\n\nDemo: {{demo_title}}\nCode: {{demo_code}}\nTime: {{sent_at}}\nSystem: {{system_name}}\n",
				'body_html' => '<p>Hello {{recipient_name}},</p><p>this is a test message from <strong>MessageHub</strong>.</p>'
					. '<ul><li>Demo: {{demo_title}}</li><li>Code: {{demo_code}}</li><li>Time: {{sent_at}}</li><li>System: {{system_name}}</li></ul>',
				'fallback_flag' => true
			]
		];
	}

	public function getLabel(): string {
		return 'MessageHub demo welcome message';
	}

	public function getDescription(): string {
		return 'A simple demo message type used to test MessageHub rendering, queueing and delivery.';
	}

	public function getDefaultSubject(): string {
		return 'MessageHub Demo: {{demo_title}}';
	}

	public function getDefaultBodyText(): string {
		return "Hallo {{recipient_name}},\n\n" .
			"dies ist eine Testnachricht aus MessageHub.\n\n" .
			"Demo: {{demo_title}}\n" .
			"Code: {{demo_code}}\n" .
			"Zeitpunkt: {{sent_at}}\n" .
			"System: {{system_name}}\n";
	}

	public function getDefaultBodyHtml(): string {
		return '<p>Hallo {{recipient_name}},</p>' .
			'<p>dies ist eine Testnachricht aus <strong>MessageHub</strong>.</p>' .
			'<ul>' .
			'<li>Demo: {{demo_title}}</li>' .
			'<li>Code: {{demo_code}}</li>' .
			'<li>Zeitpunkt: {{sent_at}}</li>' .
			'<li>System: {{system_name}}</li>' .
			'</ul>';
	}

	public function getPlaceholders(): array {
		return [
			[
				'name' => 'recipient_name',
				'label' => 'Recipient name',
				'description' => $this->translation->translate(
					'Display',
					'messagehubdemo_placeholders',
					'recipient_name'
				),
				'required' => true,
				'example' => 'Max Mustermann'
			],
			[
				'name' => 'demo_title',
				'label' => 'Demo title',
				'description' => $this->translation->translate(
					'Display',
					'messagehubdemo_placeholders',
					'demo_title'
				),
				'required' => true,
				'example' => 'First MessageHub test'
			],
			[
				'name' => 'demo_code',
				'label' => 'Demo code',
				'description' => $this->translation->translate(
					'Display',
					'messagehubdemo_placeholders',
					'demo_code'
				),
				'required' => true,
				'example' => 'MH-12345'
			],
			[
				'name' => 'sent_at',
				'label' => 'Sent at',
				'description' => $this->translation->translate(
					'Display',
					'messagehubdemo_placeholders',
					'sent_at'
				),
				'required' => true,
				'example' => '2026-06-29 12:34:56'
			],
			[
				'name' => 'system_name',
				'label' => 'System name',
				'description' => $this->translation->translate(
					'Display',
					'messagehubdemo_placeholders',
					'system_name'
				),
				'required' => true,
				'example' => 'ILIAS / BASE3'
			]
		];
	}

	public function getSchema(): array {
		return [
			'type' => 'object',
			'properties' => [
				'recipient_name' => ['type' => 'string'],
				'demo_title' => ['type' => 'string'],
				'demo_code' => ['type' => 'string'],
				'sent_at' => ['type' => 'string'],
				'system_name' => ['type' => 'string']
			],
			'required' => ['recipient_name', 'demo_title', 'demo_code', 'sent_at', 'system_name']
		];
	}
}
