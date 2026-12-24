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

use Base3\CoreFoundation\Api\IRequest;
use Base3\CoreFoundation\Authorization\Api\IAuthorizationService;
use Base3\CoreFoundation\Authorization\Dto\AuthorizationDecision;
use Base3\CoreFoundation\Configuration\Api\IConfiguration;
use Base3\CoreFoundation\LinkTarget\Api\ILinkTargetService;
use Base3\MessageHubDemo\Display\DemoDocumentDisplay;
use Base3\MessageHubDemo\Message\DemoWelcomeMessageTypeDefinition;
use Base3\MessageHubDemo\Message\DemoReportMailing;
use Base3\MessagingFoundation\Dto\Message;
use PHPUnit\Framework\TestCase;

final class DemoDocumentDisplayTest extends TestCase {

	public function testDocumentViewChecksAccessAgainAfterWithdrawal(): void {
		$auth = $this->createStub(IAuthorizationService::class);
		$auth->method('getDefaultAuthority')->willReturn('test');
		$auth->method('decide')->willReturn(
			AuthorizationDecision::allow(),
			AuthorizationDecision::allow(),
			AuthorizationDecision::allow(),
			AuthorizationDecision::deny()
		);
		$config = $this->createStub(IConfiguration::class);
		$config->method('getString')->willReturn('https://example.org/app/');
		$links = $this->createStub(ILinkTargetService::class);
		$links->method('getLink')->willReturn('?name=demodocumentdisplay&out=html');
		$request = $this->createStub(IRequest::class);
		$request->method('get')->with(
			'reference',
			DemoDocumentDisplay::VERSION
		)->willReturn(DemoDocumentDisplay::VERSION);
		$display = new DemoDocumentDisplay($auth, $links, $config, $request);
		$message = new Message(DemoWelcomeMessageTypeDefinition::getId(), 'Demo', '');
		self::assertSame(
			'https://example.org/app/?name=demodocumentdisplay&out=html',
			$display->viewUrl(
				'sample-v1',
				$message
			)
		);
		self::assertSame(
			$display->contents(
				'sample-v1',
				$message
			),
			html_entity_decode(strip_tags($display->getOutput()))
		);
		try {
			self::assertSame('', $display->getOutput());
			self::assertSame(403, http_response_code());
		} finally {
			http_response_code(200);
		}
	}

	public function testDocumentViewReturnsReferencedReportAndRejectsWithdrawal(): void {
		$auth = $this->createStub(IAuthorizationService::class);
		$auth->method('getDefaultAuthority')->willReturn('test');
		$auth->method('decide')->willReturn(
			AuthorizationDecision::allow(),
			AuthorizationDecision::allow(),
			AuthorizationDecision::allow(),
			AuthorizationDecision::deny()
		);
		$links = $this->createStub(ILinkTargetService::class);
		$links->method('getLink')->willReturn('https://example.org/app/?name=demodocumentdisplay&out=html');
		$request = $this->createStub(IRequest::class);
		$reference = 'report-v1:1760000000:7:5:north';
		$request->method('get')->with('reference', DemoDocumentDisplay::VERSION)->willReturn($reference);
		$display = new DemoDocumentDisplay($auth, $links, $this->createStub(IConfiguration::class), $request);
		$message = new Message(DemoReportMailing::getId(), 'Report', '');
		self::assertStringEndsWith(
			'&reference=' . rawurlencode($reference),
			$display->viewUrl(
				$reference,
				$message
			)
		);
		try {
			http_response_code(200);
			self::assertSame(
				$display->contents(
					$reference,
					$message
				),
				html_entity_decode(strip_tags($display->getOutput()))
			);
			self::assertSame(200, http_response_code());
			self::assertSame('', $display->getOutput());
			self::assertSame(403, http_response_code());
		} finally {
			http_response_code(200);
		}
	}
}
