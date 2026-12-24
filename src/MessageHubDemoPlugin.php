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

namespace Base3\MessageHubDemo;

use Base3\CoreFoundation\Api\IContainer;
use Base3\CoreFoundation\Api\IPlugin;

final class MessageHubDemoPlugin implements IPlugin {

	public function __construct(
		private readonly IContainer $container
	) {}

	public static function getName(): string {
		return 'messagehubdemoplugin';
	}

	public function init() {
		$this->container->set(
			self::getName(),
			$this,
			IContainer::SHARED
		);
	}
}
