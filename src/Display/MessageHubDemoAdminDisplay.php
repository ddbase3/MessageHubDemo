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

use Base3\CoreFoundation\Api\IAssetResolver;
use Base3\CoreFoundation\Authorization\Api\IAuthorizationService;
use Base3\CoreFoundation\Session\Api\ISession;
use Base3\UiFoundation\Settings\SettingsAdministrationAccess;
use Base3\MessageHubDemo\SettingsTab\MessagehubdemoSettingsTab;
use Base3\CoreFoundation\Api\IDisplay;
use Base3\CoreFoundation\Api\IMvcView;
use Base3\CoreFoundation\Api\IRequest;
use Base3\CoreFoundation\Api\ISystemService;
use Base3\CoreFoundation\Language\Api\ILanguage;
use Base3\CoreFoundation\LinkTarget\Api\ILinkTargetService;
use Base3\MessageHubDemo\Message\DemoWelcomeMessageTypeDefinition;
use Base3\MessagingFoundation\Api\IMessageRenderer;
use Base3\MessagingFoundation\Api\IMessageService;
use Base3\MessagingFoundation\Api\IMessageTransport;
use Base3\MessagingFoundation\Api\IMessageTransportRegistry;
use Base3\MessagingFoundation\Dto\MessageAddress;
use Throwable;

final class MessageHubDemoAdminDisplay implements IDisplay {

	private const CSRF_KEY = 'messagehubdemo.admin.csrf';

	public function __construct(
		private readonly \Base3\CoreFoundation\Usermanager\Api\IUsermanager $users,
		private readonly IRequest $request,
		private readonly IMvcView $view,
		private readonly IAssetResolver $assetResolver,
		private readonly ILinkTargetService $linkTargetService,
		private readonly ISystemService $systemService,
		private readonly ILanguage $language,
		private readonly IMessageTransportRegistry $transportRegistry,
		private readonly IMessageRenderer $messageRenderer,
		private readonly IMessageService $messageService,
		private readonly IAuthorizationService $authorization,
		private readonly ISession $session
	) {}

	public static function getName(): string {
		return 'messagehubdemoadmindisplay';
	}

	public function setData($data) {
		// no-op
	}

	public function getOutput(string $out = 'html', bool $final = false): string {
		if (!SettingsAdministrationAccess::isAllowed(
			$this->authorization,
			MessagehubdemoSettingsTab::getName()
		)) {
			http_response_code(403);
			return '';
		}

		$out = strtolower((string) $out);

		if($out === 'json') {
			return $this->handleJson($final);
		}

		return $this->handleHtml();
	}

	public function getHelp(): string {
		return $this->translate('help', 'MessageHub demo display.');
	}

	private function handleHtml(): string {
		$languageOptions = $this->getLanguageOptions();
		$transportOptions = $this->getEnabledTransportOptions();

		$this->view->setPath(dirname(__DIR__, 2));
		$this->view->loadBricks('Display');
		$translations = $this->view->getBricks('messagehub_demo_admin_display');
		$translations = is_array($translations) ? $translations : [];
		$this->view->setTemplate('Display/MessageHubDemoAdminDisplay.php');
		$this->view->assign('translations', $translations);
		$this->view->assign(
			'service',
			$this->linkTargetService->getLink(
				[
					'name' => self::getName(),
					'out' => 'json'
				]
			)
		);
		$this->view->assign('resolve', fn($src) => $this->assetResolver->resolve((string) $src));
		$this->view->assign('typeName', DemoWelcomeMessageTypeDefinition::getId());
		$this->view->assign('systemName', $this->getSystemName());
		$this->view->assign('demoCode', 'MH-' . date('Ymd-His'));
		$this->view->assign('languageOptions', $languageOptions);
		$this->view->assign('selectedLanguage', $this->getSelectedLanguage($languageOptions));
		$this->view->assign('transportOptions', $transportOptions);
		$this->view->assign('selectedTransport', $this->getSelectedTransport($transportOptions));
		$this->view->assign('csrfToken', $this->csrfToken());

		return $this->view->loadTemplate();
	}

	private function handleJson(bool $final = false): string {
		if ($final && !headers_sent()) {
			header('Content-Type: application/json; charset=utf-8');
		}
		if (strtoupper((string) $this->request->server('REQUEST_METHOD', '')) !== 'POST') {
			http_response_code(405);
			return $this->jsonError('invalid_request_method');
		}
		$payload = $this->request->getJsonBody();
		$sessionToken = $this->session->get(self::CSRF_KEY, '');
		if (!is_string($sessionToken) || strlen($sessionToken) !== 64
			|| !is_string($payload['csrf'] ?? null)
			|| !hash_equals($sessionToken, $payload['csrf'])) {
			http_response_code(403);
			return $this->jsonError('invalid_csrf');
		}

		try {
			$response = $this->buildJsonResponse();
		} catch(Throwable) {
			$response = [
				'ok' => false,
				'error' => $this->translate('request_failed', 'MessageHub demo request failed.'),
			];
		}

		if($final && !headers_sent()) {
			header('Content-Type: application/json; charset=utf-8');
		}

		return (string) json_encode(
			$response,
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
		);
	}

	private function csrfToken(): string {
		$token = $this->session->get(self::CSRF_KEY, '');
		if (!is_string($token) || strlen($token) !== 64) {
			$token = bin2hex(random_bytes(32));
			$this->session->set(self::CSRF_KEY, $token);
		}
		return $token;
	}

	private function jsonError(string $key): string {
		return (string) json_encode(
			[
				'ok' => false,
				'error' => $this->translate($key, '')
			],
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function buildJsonResponse(): array {
		$payload = $this->request->getJsonBody();

		if(!is_array($payload)) {
			$payload = [];
		}

		$mode = (string) ($payload['mode'] ?? '');
		if($mode === 'queue' || $mode === 'send-now') {
			return $this->sendDemoMessage($payload, $mode === 'send-now');
		}

		return [
			'ok' => false,
			'error' => str_replace(
				'{mode}',
				$mode,
				$this->translate(
					'unsupported_mode',
					'Unsupported mode: {mode}'
				)
			)
		];
	}

	/**
	 * @param array<string, mixed> $payload
	 * @return array<string, mixed>
	 */
	private function sendDemoMessage(array $payload, bool $sendNow): array {
		$language = $this->normalizeLanguage(
			$this->readString($payload, 'language', $this->language->getLanguage())
		);
		$personal = ($payload['personal'] ?? false) === true;
		$transportName = '';
		$recipientAddress = '';
		if ($personal) {
			$user = $this->users->getUser();
			if (!$user) throw new \RuntimeException('Missing user.');
			$recipientName = trim((string)$user->name) ?: (string)$user->userid;
		} else {
			$options = $this->getEnabledTransportOptions();
			$transportName = $this->readString($payload, 'transport_name');
			if (!$this->hasTransportOption($options, $transportName)) {
				return ['ok' => false, 'error' => $this->translate('select_enabled_transport', '')];
			}
			$recipientAddress = $this->readString($payload, 'recipient_address');
			$recipientName = $this->readString($payload, 'recipient_name');
			$transport = $this->transportRegistry->getTransport($transportName);
			$valid = $transport !== null && match ($transport->personalDestination()) {
				'email' => filter_var($recipientAddress, FILTER_VALIDATE_EMAIL) !== false,
				'phone' => preg_match('/^\+[1-9][0-9]{6,14}$/D', $recipientAddress) === 1,
				'chat' => preg_match(
					'/^(?:-?[1-9][0-9]{0,18}|@[a-zA-Z0-9_]{5,32})$/D',
					$recipientAddress
				) === 1,
				'user' => false,
				default => true
			};
			if (!$valid) return ['ok' => false, 'error' => $this->translate('invalid_destination', '')];
		}

		$context = [
			'recipient_name' => $recipientName,
			'demo_title' => $this->readString($payload, 'demo_title', 'MessageHub Demo'),
			'demo_code' => $this->readString($payload, 'demo_code', 'MH-' . date('Ymd-His')),
			'sent_at' => date('Y-m-d H:i:s'),
			'system_name' => $this->readString($payload, 'system_name', $this->getSystemName())
		];

		$message = $this->messageRenderer
			->render(DemoWelcomeMessageTypeDefinition::getId(), $language, $context, $transportName)
			->withMetadata(
				[
					'demo' => true,
					'demo_display' => self::getName()
				]
			);

		if (($payload['document'] ?? false) === true) {
			$message = $message->withAttachments(
				[
					new \Base3\MessagingFoundation\Dto\MessageAttachment(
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

		if ($personal) {
			$ids = $this->messageService->notify($message, (string)$user->id, $sendNow);
			return ['ok' => true, 'queue_ids' => $ids, 'opted_out' => $ids === []];
		}

		if($recipientAddress !== '') {
			$message = $message->withRecipients(
				[
					new MessageAddress('to', $recipientAddress, $recipientName)
				]
			);
		}

		$queueId = $sendNow
			? $this->messageService->sendNow($message, $transportName)
			: $this->messageService->enqueue($message, $transportName, 100, time());

		return [
			'ok' => true,
			'mode' => $sendNow ? 'send-now' : 'queue',
			'queue_id' => $queueId,
			'type_name' => DemoWelcomeMessageTypeDefinition::getId(),
			'transport_name' => $transportName,
			'language' => $language
		];
	}

	/**
	 * @return array<int,array{value:string,label:string}>
	 */
	private function getLanguageOptions(): array {
		$options = [];
		$currentLanguage = trim($this->language->getLanguage());

		foreach($this->language->getLanguages() as $language) {
			$language = trim((string) $language);
			if($language === '' || isset($options[$language])) {
				continue;
			}

			$options[$language] = [
				'value' => $language,
				'label' => $language
			];
		}

		if($currentLanguage !== '' && !isset($options[$currentLanguage])) {
			$options = [
				$currentLanguage => [
					'value' => $currentLanguage,
					'label' => $currentLanguage
				]
			] + $options;
		}

		return array_values($options);
	}

	/**
	 * @param array<int,array{value:string,label:string}> $options
	 */
	private function getSelectedLanguage(array $options): string {
		$currentLanguage = trim($this->language->getLanguage());

		if($this->hasOption($options, $currentLanguage)) {
			return $currentLanguage;
		}

		return isset($options[0]['value']) ? (string) $options[0]['value'] : 'en';
	}

	private function normalizeLanguage(string $language): string {
		$options = $this->getLanguageOptions();

		if($this->hasOption($options, $language)) {
			return $language;
		}

		return $this->getSelectedLanguage($options);
	}

	/**
	 * @return array<int,array{value:string,label:string}>
	 */
	private function getEnabledTransportOptions(): array {
		$options = [];

		foreach($this->transportRegistry->getTransports() as $name => $transport) {
			if ($name === 'inapp') continue;
			$settings = $this->transportRegistry->getTransportSettings($name);
			if(!$this->isTransportEnabled($transport, $settings)) {
				continue;
			}

			$options[] = [
				'value' => $name,
				'label' => $this->translate(
					'transport_label_' . $name,
					$transport->getLabel()
				) . ' (' . $name . ')'
			];
		}

		return $options;
	}

	/**
	 * @param array<int,array{value:string,label:string}> $options
	 */
	private function getSelectedTransport(array $options): string {
		$defaultTransport = $this->transportRegistry->getDefaultTransportName();

		if($this->hasTransportOption($options, $defaultTransport)) {
			return $defaultTransport;
		}

		return isset($options[0]['value']) ? (string) $options[0]['value'] : '';
	}

	private function isTransportEnabled(IMessageTransport $transport, array $settings): bool {
		if(array_key_exists('enabled', $settings)) {
			return $this->readBool($settings['enabled'], false);
		}

		$schema = $transport->getSchema();
		$properties = isset($schema['properties']) && is_array($schema['properties']) ? $schema['properties'] : [];
		$enabled = isset($properties['enabled']) && is_array($properties['enabled']) ? $properties['enabled'] : [];

		if(array_key_exists('default', $enabled)) {
			return $this->readBool($enabled['default'], false);
		}

		return $properties === [];
	}

	/**
	 * @param array<int,array{value:string,label:string}> $options
	 */
	private function hasOption(array $options, string $value): bool {
		foreach($options as $option) {
			if((string) ($option['value'] ?? '') === $value) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param array<int,array{value:string,label:string}> $options
	 */
	private function hasTransportOption(array $options, string $value): bool {
		return $value !== '' && $this->hasOption($options, $value);
	}

	private function readBool(mixed $value, bool $default): bool {
		if(is_bool($value)) {
			return $value;
		}

		if(is_scalar($value)) {
			$normalized = strtolower(trim((string) $value));
			if(in_array($normalized, ['1', 'true', 'yes', 'on', 'enabled'], true)) {
				return true;
			}
			if(in_array($normalized, ['0', 'false', 'no', 'off', 'disabled', ''], true)) {
				return false;
			}
		}

		return $default;
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	private function readString(array $payload, string $key, string $default = ''): string {
		$value = $payload[$key] ?? $default;

		if(!is_scalar($value) && $value !== null) {
			return $default;
		}

		$value = trim((string) $value);

		return $value !== '' ? $value : $default;
	}

	private function translate(string $key, string $fallback): string {
		$this->view->setPath(dirname(__DIR__, 2));
		$this->view->loadBricks('Display');
		$translations = $this->view->getBricks('messagehub_demo_admin_display');
		$value = is_array($translations) ? trim((string)($translations[$key] ?? '')) : '';

		return $value !== '' ? $value : $fallback;
	}

	private function getSystemName(): string {
		$host = $this->systemService->getHostSystemName();
		$embedded = $this->systemService->getEmbeddedSystemName();

		if($host !== '' && $embedded !== '' && $host !== $embedded) {
			return $host . ' / ' . $embedded;
		}

		return $embedded !== '' ? $embedded : $host;
	}
}
