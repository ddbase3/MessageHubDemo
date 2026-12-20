# MessageHubDemo

**[Build a plugin that sends email with MessageHub](../MessagingFoundation/docs/MessageHub-Integration.md)**

Start with the six files in the tutorial. Once you have injected the example ReportMailer service into your job, queue an email to an approved mailbox or let an account choose its own channels. Pick one call per event.

```php
// Operational email to a configured mailbox
$queueId = $this->reportMailer->queueEmail($approvedMailbox, 'Q1', 'en');

// Alternatively, a personal notification for an authorized user
$ids = $this->reportMailer->notifyUser($recipient, 'Q1', 'en');
```

[Add files or protected document links](../MessagingFoundation/docs/MessageHub-Integration.md#add-attachments)

This test plugin publishes the messagehubdemowelcomemessage definition in German
and English. English is the default. After discovery, open the authorized demo
display. Keep personal delivery selected to test your own notification choices. For a direct test, clear it, select an enabled transport, set a controlled destination and send immediately
or through the queue. Type ID, demo code, recipient name, system and time are
resolved through the same public APIs as other consumers. Test additional
locales in MessageHub's variant editor. Only use test data and approved destinations.

## Definition contract

Extend `Base3\MessagingFoundation\Base\AbstractMessageTypeDefinition`.
The lower-case class name identifies the definition for project composition.
The stable domain ID from `getId()` identifies the template for rendering.
Supply the label, description, schema, placeholders and locale-keyed
`getDefaultVariants()` with subject, body_text, body_html and fallback_flag.
Exactly one locale must be the default. The inherited getDefaultSettings()
provides enabled and default_transport. For a working example see
`MessageHubDemo/src/Message/DemoWelcomeMessageTypeDefinition.php`.
ClassMap discovery requires no installation call or write.

## Documentation

- [Frequently Asked Questions](docs/faq.md)
- [Privacy and data processing](PRIVACY.md)

## Administration and request security

`MessagehubdemoSettingsTab` contributes the existing demo display below the
MessageHub Messaging settings category. As an `AbstractAdministrationSettingsTab`
feature its default audience is `development`; the host administrator decision
is required independently. The display enforces both decisions for direct HTML
and JSON requests, not only the navigation link.

All JSON commands (`queue`, `send-now`) require POST and a session-bound
CSRF token issued by the existing HTML display. A denied or expired request is
rejected before sending a message. Error responses do not
return raw internal exception messages. Rendering, queue persistence, delivery
and authorization remain owned by the existing MessagingFoundation and
MessageHub contracts. No new transport or administration endpoint is created.

The dashboard is deliberately an interactive, authenticated administration
tool. Programmatic message delivery should continue to use the published
MessagingFoundation APIs rather than this example UI endpoint.

## Demo document

Enable the document checkbox for immediate or queued delivery. Use an
absolute HTTPS base.url ending at the application root with the standard
or pretty-name link resolver. The JSON sample has no user data. Its platform
view requires system administration and the demo feature on every access.
The same sample is available in all sessions with these permissions.

Select personal delivery to test the signed-in account using configured channels. A suppressed notification returns opted_out. Enable the document checkbox to test both platform links and mail attachments. Only authorized demo administrators can open the demo document.

## Demo report mailing

See [Demo report mailing](docs/demo-report-mailing.md) for the synthetic report, CSV attachment and worker setup.

The demo report mailing uses the ordinary personal notification choices. It does not impose SMTP or any email channel.
