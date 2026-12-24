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

namespace Base3\MessageHubDemo\Display;

use Base3\CoreFoundation\Api\IDisplay;
use Base3\CoreFoundation\Api\IRequest;
use Base3\CoreFoundation\Authorization\Api\IAuthorizationService;
use Base3\CoreFoundation\Configuration\Api\IConfiguration;
use Base3\CoreFoundation\LinkTarget\Api\ILinkTargetService;
use Base3\MessageHubDemo\SettingsTab\MessagehubdemoSettingsTab;
use Base3\MessagingFoundation\Api\IMessageAttachmentSource;
use Base3\MessagingFoundation\Dto\Message;
use Base3\UiFoundation\Settings\SettingsAdministrationAccess;

/**
 * Immutable, non-personal sample data. Only the demo administrator may open the view.
 */
final class DemoDocumentDisplay implements IDisplay, IMessageAttachmentSource {

	public const VERSION = 'sample-v1';

	public function __construct(
		private readonly IAuthorizationService $authorization,
		private readonly ILinkTargetService $links,
		private readonly IConfiguration $configuration,
		private readonly IRequest $request
	) {}

	public static function getName(): string {
		return 'demodocumentdisplay';
	}

	public function setData($data): void {}

	public function getOutput(string $out = 'html', bool $final = false): string {
		if (!headers_sent()) {
			header('Cache-Control: private, no-store');
			header('X-Content-Type-Options: nosniff');
		}
		if (!SettingsAdministrationAccess::isAllowed(
			$this->authorization,
			MessagehubdemoSettingsTab::getName()
		)) {
			http_response_code(403);
			return '';
		}
		$reference = $this->request->get('reference', self::VERSION);
		try {
			$content = $reference === self::VERSION ? $this->generate() : \Base3\MessageHubDemo\Message\DemoReportData::csv($reference);
			return '<pre>' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '</pre>';
		} catch (\Throwable) { http_response_code(404); return ''; }
	}

	public function viewUrl(string $reference, Message $message): string {
		$this->check($reference, $message);
		$link = $this->links->getLink(['name' => self::getName(), 'out' => 'html']);
		if ($reference !== self::VERSION) $link .= (str_contains(
			$link,
			'?'
		) ? '&' : '?') . 'reference=' . rawurlencode($reference);
		if (str_starts_with($link, 'https://')) {
			return $link;
		}
		$base = $this->configuration->getString('base', 'url');
		if ($link === '' || !str_starts_with($base, 'https://') || str_starts_with($link, '/')) {
			throw new \RuntimeException('Expected an HTTPS deployment URL and a relative application link.');
		}
		return rtrim($base, '/') . '/' . $link;
	}

	public function contents(string $reference, Message $message): string {
		$this->check($reference, $message);
		return $reference === self::VERSION ? $this->generate() : \Base3\MessageHubDemo\Message\DemoReportData::csv($reference);
	}

	private function check(string $reference, Message $message): void {
		if ($message->getTypeName() === \Base3\MessageHubDemo\Message\DemoReportMailing::getId()) {
			\Base3\MessageHubDemo\Message\DemoReportData::report($reference);
			return;
		}
		if ($reference !== self::VERSION || $message->getTypeName() !== \Base3\MessageHubDemo\Message\DemoWelcomeMessageTypeDefinition::getId()) {
			throw new \RuntimeException('Unknown demo document.');
		}
	}

	private function generate(): string {
		return json_encode(
			[
				'MessageHubDemo' => self::VERSION,
				'sha256' => hash(
					'sha256',
					self::VERSION
				)
			],
			JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
		);
	}
}
