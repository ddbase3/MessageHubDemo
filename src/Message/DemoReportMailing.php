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

use Base3\CoreFoundation\Translation\Api\ITranslation;
use Base3\CoreFoundation\Usermanager\User;
use Base3\MessagingFoundation\Base\AbstractMailingDefinition;
use Base3\MessagingFoundation\Dto\MailingContent;
use Base3\MessagingFoundation\Dto\MailingExecutionContext;
use Base3\MessagingFoundation\Dto\MessageAttachment;
use Base3\MessageHubDemo\Display\DemoDocumentDisplay;

/**
 * Demonstrates a configurable mailing using synthetic report data.
 *
 * A mailing definition describes its identity, message variants, placeholders,
 * default schedule and report-specific configuration. Its generate() method
 * prepares the content for an individual recipient without sending it directly.
 *
 * To implement a real report mailing, adapt the configuration and placeholders,
 * replace the synthetic data source with the appropriate domain service and
 * provide suitable message variants and optional attachments. Keep scheduling,
 * recipient selection and delivery in the existing messaging infrastructure.
 */
final class DemoReportMailing extends AbstractMailingDefinition {

	/**
	 * Receives the translation service through constructor injection.
	 *
	 * The service supplies localized labels for the mailing and its configuration
	 * fields. A real mailing can inject additional domain service interfaces here
	 * instead of resolving dependencies inside generate().
	 *
	 * @param ITranslation $translation Translation service for the demo catalog.
	 */
	public function __construct(
		private readonly ITranslation $translation
	) {}

	/* Implementation of IMessageTypeDefinition */

	/**
	 * Defines the stable technical identity of this mailing.
	 *
	 * Choose a unique identifier for a new mailing. Do not use a translated label
	 * or change an existing identifier merely to rename its visible title.
	 *
	 * @return string Technical mailing identifier.
	 */
	public static function getId(): string {
		return 'demoreportmailing';
	}

	/**
	 * Provides the human-readable mailing title from the translation catalog.
	 *
	 * Adapt the label translation when creating another mailing. The visible
	 * title is independent of the technical identifier returned by getId().
	 *
	 * @return string Localized mailing title.
	 */
	public function getLabel(): string {
		return $this->t('label');
	}

	/**
	 * Explains the purpose of this mailing to its administrators.
	 *
	 * The description should help users understand what report they configure
	 * and receive, without requiring knowledge of the underlying PHP class.
	 *
	 * @return string Localized mailing description.
	 */
	public function getDescription(): string {
		return $this->t('description');
	}

	/**
	 * Supplies the initial German and English message variants.
	 *
	 * Double-braced placeholders refer to the values produced by generate().
	 * Each variant supplies a subject, plain-text body and HTML body. The English
	 * variant is marked as the fallback. These are message template defaults,
	 * not a mechanism for selecting a delivery transport.
	 *
	 * @return array Language-keyed message variant definitions.
	 */
	public function getDefaultVariants(): array {
		// Keep the placeholder names identical across language variants.
		$de = "Hallo {{recipient_name}},\n\n"
			. "Demo-Bericht vom {{report_date}}\n"
			. "Zeitraum: {{period_start}} bis {{period_end}}\n"
			. "DatensÃ¤tze: {{record_count}}\n"
			. "{{summary}}\n"
			. "Erstellt: {{generated_at}}";
		$en = "Hello {{recipient_name}},\n\n"
			. "Demo report for {{report_date}}\n"
			. "Period: {{period_start}} to {{period_end}}\n"
			. "Records: {{record_count}}\n"
			. "{{summary}}\n"
			. "Generated: {{generated_at}}";

		// For this simple template, derive the HTML body from the same text.
		return [
			'de' => [
				'subject' => 'Demo-Bericht {{report_date}}',
				'body_text' => $de,
				'body_html' => '<p>' . str_replace("\n", '<br>', $de) . '</p>',
				'fallback_flag' => false
			],
			'en' => [
				'subject' => 'Demo report {{report_date}}',
				'body_text' => $en,
				'body_html' => '<p>' . str_replace("\n", '<br>', $en) . '</p>',
				'fallback_flag' => true
			]
		];
	}

	/**
	 * Describes the placeholders available to message template authors.
	 *
	 * Each entry includes a technical name, localized label and description,
	 * a required flag and an illustrative value. The examples explain the data
	 * format; they are not the actual values sent to recipients.
	 *
	 * When adding a placeholder, keep this list, getSchema(), the variants and
	 * the values returned by generate() consistent.
	 *
	 * @return array List of placeholder definitions with example values.
	 */
	public function getPlaceholders(): array {
		$result = [];

		// Define sample values independently of the current recipient or report.
		$examples = [
			'recipient_name' => 'Alex',
			'report_date' => '2026-01-08',
			'period_start' => '2026-01-02',
			'period_end' => '2026-01-08',
			'record_count' => '20',
			'summary' => '20 / 20',
			'generated_at' => '2026-01-08T09:00:00+00:00'
		];

		foreach ($examples as $name => $example) {
			$result[] = [
				'name' => $name,
				'label' => $this->t($name),
				'description' => $this->t($name),
				'required' => true,
				'example' => $example
			];
		}

		return $result;
	}

	/* Implementation of ISchemaProvider */

	/**
	 * Describes the data supplied to the message templates.
	 *
	 * This schema concerns generated placeholder values, not the editable
	 * mailing configuration. Deriving its properties from getPlaceholders()
	 * keeps the field names aligned. The record count is an integer; all other
	 * values in this example are strings. Every listed property is required.
	 *
	 * @return array Object schema describing the generated placeholder data.
	 */
	public function getSchema(): array {
		$properties = [];

		foreach ($this->getPlaceholders() as $placeholder) {
			$properties[$placeholder['name']] = [
				'type' => $placeholder['name'] === 'record_count' ? 'integer' : 'string'
			];
		}

		return [
			'type' => 'object',
			'properties' => $properties,
			'required' => array_keys($properties)
		];
	}

	/* Implementation of IMailingDefinition */

	/**
	 * Supplies the initial execution policy for this mailing.
	 *
	 * The policy identifier selects an existing daily-after-time policy and
	 * its data specifies 08:00 as the default time. A different mailing can
	 * select another available policy with its corresponding data structure.
	 * This method declares a default; it does not start a worker or send mail.
	 *
	 * @return array Policy identifier and policy-specific configuration data.
	 */
	public function getDefaultPolicy(): array {
		return [
			'policy' => 'dailyaftertimejobpolicy',
			'data' => [
				'time' => '08:00'
			]
		];
	}

	/**
	 * Defines the initial report-specific configuration values.
	 *
	 * The demo covers seven days, limits the report to twenty records, includes
	 * a CSV attachment and uses all regions. These settings control the report
	 * content, not the audience, schedule or delivery channels.
	 *
	 * @return array Default values keyed by configuration field name.
	 */
	public function getDefaultConfiguration(): array {
		return [
			'period_days' => 7,
			'max_records' => 20,
			'attach_csv' => true,
			'scope' => 'all'
		];
	}

	/**
	 * Describes the editable report configuration and its permitted values.
	 *
	 * The schema provides field types, numeric limits, selectable scope values
	 * and localized titles. It is separate from the placeholder data schema.
	 * Keep its field names and types aligned with getDefaultConfiguration()
	 * and the configuration consumed by generate().
	 *
	 * @return array Object schema for the report configuration.
	 */
	public function getConfigurationSchema(): array {
		return [
			'type' => 'object',
			'additionalProperties' => false,
			'required' => array_keys($this->getDefaultConfiguration()),
			'properties' => [
				// Numeric fields describe the allowed report period and size.
				'period_days' => [
					'type' => 'integer',
					'minimum' => 1,
					'maximum' => 365,
					'title' => $this->t('period_days')
				],
				'max_records' => [
					'type' => 'integer',
					'minimum' => 1,
					'maximum' => 1000,
					'title' => $this->t('max_records')
				],
				'attach_csv' => [
					'type' => 'boolean',
					'title' => $this->t('attach_csv')
				],
				// Keep technical enum values and localized names in matching order.
				'scope' => [
					'type' => 'string',
					'enum' => [
						'all',
						'north',
						'south'
					],
					'enumNames' => [
						$this->t('all'),
						$this->t('north'),
						$this->t('south')
					],
					'title' => $this->t('scope')
				]
			]
		];
	}

	/**
	 * Prepares report data and optional attachments for one recipient.
	 *
	 * This is the main domain-specific method to adapt for a real mailing.
	 * It uses the supplied execution timestamp and report settings to identify
	 * the synthetic report, personalizes the placeholder data with the recipient
	 * name and optionally references a CSV document. It returns content rather
	 * than rendering a final message or invoking a delivery transport.
	 *
	 * @param array $configuration Report settings matching the configuration schema.
	 * @param User $recipient Recipient whose name is used for personalization.
	 * @param MailingExecutionContext $context Execution context supplying the timestamp.
	 * @return MailingContent Placeholder values and optional attachment descriptors.
	 */
	public function generate(
		array $configuration,
		User $recipient,
		MailingExecutionContext $context
	): MailingContent {
		// Identify the report using the execution timestamp and data parameters.
		// The same reference is passed to the optional document source below.
		$reference = implode(
			':',
			[
				'report-v1',
				$context->timestamp,
				$configuration['period_days'],
				$configuration['max_records'],
				$configuration['scope']
			]
		);

		// Replace this synthetic data provider with the appropriate domain service
		// when implementing a real report, respecting its data access rules.
		$report = DemoReportData::report($reference);

		$attachments = [];

		// Describe the optional CSV by its source and reference instead of
		// generating or embedding its binary content in this method.
		if ($configuration['attach_csv']) {
			$attachments[] = new MessageAttachment(
				'',
				'report-' . $report['date'] . '.csv',
				'text/csv',
				source: DemoDocumentDisplay::getName(),
				reference: $reference
			);
		}

		// Map report fields to the declared placeholders. Use the supplied
		// execution timestamp rather than the current clock for generated_at.
		return new MailingContent(
			[
				'recipient_name' => (string)$recipient->name,
				'report_date' => $report['date'],
				'period_start' => $report['start'],
				'period_end' => $report['date'],
				'record_count' => count($report['rows']),
				'summary' => count($report['rows']) . ' / ' . $configuration['max_records'],
				'generated_at' => gmdate('c', $context->timestamp)
			],
			$attachments
		);
	}

	/* Private methods */

	/**
	 * Resolves a translation key from the demo mailing's catalog section.
	 *
	 * Centralizing the catalog and section names keeps the label and schema
	 * methods readable. For another mailing, adapt the section and provide
	 * the corresponding keys in the owning plugin's language files.
	 *
	 * @param string $key Translation key within the demo_report_mailing section.
	 * @return string Translated text returned by the translation service.
	 */
	private function t(string $key): string {
		return $this->translation->translate('Display', 'demo_report_mailing', $key);
	}
}
