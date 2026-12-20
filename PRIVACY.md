# Privacy and Data Processing in MessageHubDemo

This document describes the privacy-relevant behavior of MessageHubDemo itself. MessageHubDemo is a demonstration consumer for the MessagingFoundation contracts and MessageHub services. It does not provide its own messaging persistence or transport implementation.

Its main privacy relevance comes from the data entered into the demo form and the fact that the demo deliberately forwards that data into the active MessageHub workflow.

## Component scope

MessageHubDemo currently provides:

- one discoverable message type provider
- one administration display
- one browser form for test sending
- queue and send-now actions through `IMessageService`

It does not define a database table, repository, file store, settings store, state store, background job, or external HTTP client.

## Data entered in the demo UI

The form can collect or derive:

- recipient address
- recipient name
- demo title
- demo code
- selected language
- selected transport
- system name

A recipient address can be personal data. Depending on the selected transport, it can be an email address, telephone number, chat ID, topic, or another provider-specific destination.

The free-text demo fields can also contain personal or confidential information if the operator enters such content.

## Data sent to the server

The demo form sends its actions as JSON POST requests to the display's JSON endpoint.

For queue or send-now actions, the request can contain the entered recipient and demo context values.

MessageHubDemo itself does not write these request bodies to a local log or database, but the surrounding web server, request infrastructure, or diagnostics can have their own logging behavior.

## Message rendering

Before sending, the display creates a rendering context containing:

- recipient name
- demo title
- demo code
- current timestamp
- system name

These values are substituted into the stored MessageHub template and variant.

The rendered message can therefore contain any personal or confidential information entered into those fields.

## Message metadata

MessageHubDemo adds these metadata values to the rendered message:

```text
demo = true
demo_display = messagehubdemoadmindisplay
```

The metadata does not itself identify the recipient, but it becomes part of the message object and can be persisted by MessageHub together with the rest of the message.

## No own persistent storage

MessageHubDemo has no own database schema or persistent repository.

It does not independently store:

- recipients
- message bodies
- test form values
- transport choices
- message IDs
- queue IDs

However, its calls to MessageHub are intended to create persistent MessageHub records.

## Persistence through MessageHub

When the demo queues or sends a message, the active MessageHub implementation can persist:

- rendered subject
- plain text body
- HTML body
- recipient address and name
- selected transport
- demo metadata
- queue timestamps and status
- delivery result and error information

Send-now is not persistence-free in the current MessageHub implementation because it first creates a queue row and then processes delivery.

The retention rules of MessageHub therefore apply to messages created by the demo.

## Definition

Discovery does not persist defaults. Edited variants remain in the MessageHub settings group.


## External transfer

MessageHubDemo does not contact external providers directly.

If the selected transport is external, MessageHub can transmit the rendered message and destination to mail infrastructure, webhooks, SMS services, chat platforms, or other providers according to that transport's configuration.

Operators should use only test recipients and test content that are appropriate for the selected provider and environment.

## No recipient directory lookup

The demo does not obtain recipient data from an application user directory.

It does not automatically determine whether the entered address belongs to the current user or whether the recipient has consented to the test message.

The operator is responsible for entering an appropriate destination.

## No deliverability validation

The demo does not validate whether the recipient address is syntactically or operationally valid for the chosen transport.

The selected transport performs its own minimum checks and delivery attempt.

## Browser storage

The current demo template does not intentionally use:

- `localStorage`
- `sessionStorage`
- IndexedDB
- persistent browser cookies

Input values remain in the DOM while the page is open and are sent to the server only when an action is triggered.

Normal browser features such as form memory, extensions, developer tools, accessibility tooling, or enterprise browser management are outside the component's control.

## Authentication and authorization

Only authorized administrators can access the demo.


## Administrator access and session token

The display now checks native administrator authorization and its independent
BASE3 feature audience for both HTML rendering and JSON actions. Message send,
and queue requests require a POST with a random
64-character hexadecimal CSRF token stored under `messagehubdemo.admin.csrf`
in the existing `ISession` backend. The same value is embedded in the rendered
admin page and sent only with the demo's JSON requests. It expires when the
host session is removed, subject to the host session retention policy. This
plugin does not persist the token independently or send it to message
transports. Feature audiences remain in the host's existing settings backend.
Invalid requests return no internal exception details. All transport delivery
and message persistence remain under MessageHub's existing lifecycle.

The optional JSON attachment is generated from a fixed public test value.
It contains no account or credential data. The demo view checks both
administration and feature access per request and requests no-store.
External recipients may retain the file even after view access is revoked.

## Fixed message definitions

The definition itself does not store user data. Custom text, additional locales and manual templates can contain personal data. MessageHub stores them in messaging_templates in the application SettingsStore until reset or removal. Include retained legacy data and backups in deletion reviews.

The personal test uses the current native account ID; the login is not an ownership key. Queue, preferences and inbox retention are described in MessageHub. The generated JSON sample is static and contains no account data. Use controlled recipients and avoid production personal data.

Personal mode takes the name from the signed-in account and ignores submitted destinations. Direct mode uses the supplied transport address without resolving a user account.

## Mailing integration

Report rows contain deterministic synthetic values only; CSV reference encodes period, scope and record limit, not personal data. Recipient name and delivery metadata follow the existing MessageHub message and queue retention. The versioned CSV is regenerated from the reference, not persisted as a separate attachment file. The protected document view is restricted to demo administrators.

The demo report can be sent over any available personal channel selected by the account and allowed by its template. No SMTP recipient or email address is mandatory. The enabled external providers may receive the rendered report and destination according to the existing MessageHub channel policy, permissions and retention described above.
