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

namespace Base3\MessageHubDemo\Test\SettingsTab;

use Base3\MessageHubDemo\SettingsTab\MessagehubdemoSettingsTab;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class MessagehubdemoSettingsTabTest extends TestCase {

	public function testDiscoverableSettingsTabOwnsItsFeatureAndParent(): void {
		$tab = (new ReflectionClass(MessagehubdemoSettingsTab::class))->newInstanceWithoutConstructor();
		self::assertSame('messagehubdemosettingstab', MessagehubdemoSettingsTab::getName());
		self::assertSame('messagingsettingstab', $tab->getParentTabName());
		self::assertSame('messagehubdemoadmindisplay', $tab->getDisplayName());
		self::assertSame(150, $tab->getOrder());
		self::assertSame(['group' => 'development'], $tab->getDefaultAudience());
		self::assertSame(MessagehubdemoSettingsTab::getName(), $tab->getPermissions()[0]->permission);
	}
}
