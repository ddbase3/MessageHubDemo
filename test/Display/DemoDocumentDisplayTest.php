<?php declare(strict_types=1);

namespace Base3\MessageHubDemo\Test\Display;

use Base3\CoreFoundation\Authorization\Api\IAuthorizationService;
use Base3\CoreFoundation\Authorization\Dto\AuthorizationDecision;
use Base3\CoreFoundation\Configuration\Api\IConfiguration;
use Base3\CoreFoundation\LinkTarget\Api\ILinkTargetService;
use Base3\MessageHubDemo\Display\DemoDocumentDisplay;
use Base3\MessageHubDemo\Message\DemoWelcomeMessageTypeDefinition;
use Base3\MessagingFoundation\Dto\Message;
use PHPUnit\Framework\TestCase;

final class DemoDocumentDisplayTest extends TestCase {

	public function testDocumentViewChecksAccessAgainAfterWithdrawal(): void {
		$auth = $this->createStub(IAuthorizationService::class);
		$auth->method('getDefaultAuthority')->willReturn('test');
		$auth->method('decide')->willReturn(AuthorizationDecision::allow(), AuthorizationDecision::allow(),
			AuthorizationDecision::allow(), AuthorizationDecision::deny());
		$config = $this->createStub(IConfiguration::class);
		$config->method('getString')->willReturn('https://example.org/app/');
		$links = $this->createStub(ILinkTargetService::class);
		$links->method('getLink')->willReturn('?name=demodocumentdisplay&out=html');
		$display = new DemoDocumentDisplay($auth, $links, $config);
		$message = new Message(DemoWelcomeMessageTypeDefinition::getId(), 'Demo', '');
		self::assertSame('https://example.org/app/?name=demodocumentdisplay&out=html', $display->viewUrl('sample-v1', $message));
		self::assertSame($display->contents('sample-v1', $message), html_entity_decode(strip_tags($display->getOutput())));
		try {
			self::assertSame('', $display->getOutput());
			self::assertSame(403, http_response_code());
		} finally {
			http_response_code(200);
		}
	}
}
