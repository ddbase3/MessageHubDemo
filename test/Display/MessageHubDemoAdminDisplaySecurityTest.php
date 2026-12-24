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

namespace Base3\MessageHubDemo\Test\Display;

use Base3\CoreFoundation\Api\IAssetResolver;
use Base3\CoreFoundation\Api\IMvcView;
use Base3\CoreFoundation\Api\IRequest;
use Base3\CoreFoundation\Api\ISystemService;
use Base3\CoreFoundation\Authorization\Api\IAuthorizationService;
use Base3\CoreFoundation\Authorization\Dto\AuthorizationDecision;
use Base3\CoreFoundation\Language\Api\ILanguage;
use Base3\CoreFoundation\LinkTarget\Api\ILinkTargetService;
use Base3\CoreFoundation\Session\Api\ISession;
use Base3\MessageHubDemo\Display\MessageHubDemoAdminDisplay;
use Base3\MessagingFoundation\Api\IMessageRenderer;
use Base3\MessagingFoundation\Api\IMessageService;
use Base3\MessagingFoundation\Api\IMessageTransportRegistry;
use PHPUnit\Framework\TestCase;

final class MessageHubDemoAdminDisplaySecurityTest extends TestCase {

	public function testDeniedFeatureRejectsDirectJsonRequestsBeforeAnyMessageIsSent(): void {
		$authorization = $this->createMock(IAuthorizationService::class);
		$authorization->method('getDefaultAuthority')->willReturn('ilias');
		$authorization->method('decide')->willReturn(AuthorizationDecision::deny());
		$messages = $this->createMock(IMessageService::class);
		$messages->expects(self::never())->method('sendNow');
		$messages->expects(self::never())->method('enqueue');
		$display = $this->display($authorization, $messages);
		self::assertSame('', $display->getOutput('json'));
		self::assertSame(403, http_response_code());
		http_response_code(200);
	}

	public function testInvalidSessionTokenPreventsMessageActions(): void {
		$authorization = $this->createMock(IAuthorizationService::class);
		$authorization->method('getDefaultAuthority')->willReturn('ilias');
		$authorization->method('decide')->willReturn(AuthorizationDecision::allow());
		$messages = $this->createMock(IMessageService::class);
		$messages->expects(self::never())->method('sendNow');
		$messages->expects(self::never())->method('enqueue');
		$request = $this->createMock(IRequest::class);
		$request->method('server')->willReturn('POST');
		$request->method('getJsonBody')->willReturn(['mode' => 'send-now', 'csrf' => 'wrong']);
		$session = $this->createMock(ISession::class);
		$session->method('get')->willReturn(str_repeat('a', 64));
		$display = $this->display($authorization, $messages, $request, $session);
		$response = json_decode($display->getOutput('json'), true, 512, JSON_THROW_ON_ERROR);
		self::assertFalse($response['ok']);
		self::assertSame(403, http_response_code());
		http_response_code(200);
	}

	public function testPersonalSendIgnoresInjectedAddressNameAndTransport(): void {
		$users = $this->createStub(\Base3\CoreFoundation\Usermanager\Api\IUsermanager::class);
		$users->method('getUser')->willReturn(
			\Base3\CoreFoundation\Usermanager\User::fromArray(
				[
					'id' => 42,
					'userid' => '0042',
					'name' => 'Alice'
				]
			)
		);
		$request = $this->createStub(IRequest::class);
		$request->method('server')->willReturn('POST');
		$token = str_repeat('a', 64);
		$session = $this->createStub(ISession::class);
		$session->method('get')->willReturn($token);
		$payload = [
			'mode' => 'queue',
			'csrf' => $token,
			'personal' => true,
			'recipient_address' => 'other@example.org',
			'recipient_name' => 'Other',
			'transport_name' => 'smtp'
		];
		$request->method('getJsonBody')->willReturnCallback(function() use (&$payload) { return $payload; });
		$auth = $this->createStub(IAuthorizationService::class);
		$auth->method('getDefaultAuthority')->willReturn('host');
		$auth->method('decide')->willReturn(AuthorizationDecision::allow());
		$language = $this->createStub(ILanguage::class);
		$language->method('getLanguages')->willReturn(['en']);
		$language->method('getLanguage')->willReturn('en');
		$renderer = $this->createMock(IMessageRenderer::class);
		$renderer->expects(self::once())->method('render')->with(
			'messagehubdemowelcomemessage',
			'en',
			self::callback(fn($context) => $context['recipient_name'] === 'Alice'),
			''
		)
			->willReturn(
				new \Base3\MessagingFoundation\Dto\Message(
					'messagehubdemowelcomemessage',
					'Test',
					'Text'
				)
			);
		$messages = $this->createMock(IMessageService::class);
		$messages->expects(self::once())->method('notify')->with(
			self::callback(fn($m) => !$m->getRecipients()),
			'42',
			false
		)->willReturn(['inapp' => 'q1']);
		$messages->expects(self::never())->method('enqueue');
		$registry = $this->createStub(IMessageTransportRegistry::class);
		$mail = $this->createStub(\Base3\MessagingFoundation\Api\IMessageTransport::class);
		$mail->method('personalDestination')->willReturn('email');
		$registry->method('getTransports')->willReturn(['smtp' => $mail]);
		$registry->method('getTransport')->willReturn($mail);
		$registry->method('getTransportSettings')->willReturn(['enabled' => true]);
		$view = $this->createStub(IMvcView::class);
		$view->method('getBricks')->willReturn(['invalid_destination' => 'invalid']);
		$display = new MessageHubDemoAdminDisplay(
			$users,
			$request,
			$view,
			$this->createStub(IAssetResolver::class),
			$this->createStub(ILinkTargetService::class),
			$this->createStub(ISystemService::class),
			$language,
			$registry,
			$renderer,
			$messages,
			$auth,
			$session
		);
		self::assertSame(['inapp' => 'q1'], json_decode($display->getOutput('json'), true)['queue_ids']);
		$payload['personal'] = false;
		foreach (['alice', '42', 'Alice Smith'] as $invalid) {
			$payload['recipient_address'] = $invalid;
			self::assertSame('invalid', json_decode($display->getOutput('json'), true)['error']);
		}
	}

	private function display(
		IAuthorizationService $authorization,
		IMessageService $messages,
		?IRequest $request = null,
		?ISession $session = null
	): MessageHubDemoAdminDisplay {
		return new MessageHubDemoAdminDisplay(
			$this->createStub(\Base3\CoreFoundation\Usermanager\Api\IUsermanager::class),
			$request ?? $this->createStub(IRequest::class),
			$this->createStub(IMvcView::class),
			$this->createStub(IAssetResolver::class),
			$this->createStub(ILinkTargetService::class),
			$this->createStub(ISystemService::class),
			$this->createStub(ILanguage::class),
			$this->createStub(IMessageTransportRegistry::class),
			$this->createStub(IMessageRenderer::class),
			$messages,
			$authorization,
			$session ?? $this->createStub(ISession::class)
		);
	}
}
