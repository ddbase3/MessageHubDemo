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

namespace Base3\MessageHubDemo\SettingsTab;

use Base3\UiFoundation\Settings\AbstractAdministrationSettingsTab;

/**
 * Discoverable navigation entry; display operations authorize independently.
 */
final class MessagehubdemoSettingsTab extends AbstractAdministrationSettingsTab {

	public function getParentTabName(): ?string {
		return 'messagingsettingstab';
	}

	public function getDisplayName(): ?string {
		return 'messagehubdemoadmindisplay';
	}

	public function getOrder(): int {
		return 150;
	}
}
