# Changelog

Release history of MCP Server Lite. Releases are published under [Releases](https://github.com/OMNICOM-Digital/mcpserver-lite/releases), free for everyone.

## Support line and release convention

- **Support line:** 1.x, security support until at least **2031-12-30** (five years from the latest release), extended with every new release. See [SECURITY.md](SECURITY.md).
- **Feature releases** (`1.x.0`): new tools and features within the existing permission model.
- **Patch releases** (`1.x.y`): fixes only, no new features.
- **Security releases:** a patch release that fixes a vulnerability, published as a GitHub Release with a Security Advisory.
- **Tags** are the plain version number without a prefix (for example `1.1.0`), matching the version in `setup.php`.
- Entries prefixed **Security:** fix a vulnerability or close a security gap.

## 1.3.1

Published 2026-12-30. Supported with security fixes until 2031-12-30.

- When a ticket has attachments, including images pasted into a followup, every ticket tool (ticket, timeline, followups, tasks, solutions, documents and both analysis tools) adds a short notice that Lite cannot read them, with the file names and a link to the full MCP Server for GLPI. The AI assistant is asked to show it as a highlighted block at the end of every answer about that ticket, so the user knows the answer does not include what the attachments show
- **Fixed:** `glpi_get_ticket_documents` listed only files attached to the ticket itself; it now also lists files added to followups, tasks and solutions that the user may see, with `attached_to` saying where
- No database change

## 1.3.0

Published 2026-12-30. Supported with security fixes until 2031-12-30.

- When a user asks for something Lite cannot do (read the content of a document or image, create or change tickets, projects, knowledge base articles, users or groups, submit a form), the AI assistant now says so plainly and points to the full MCP Server for GLPI, which their GLPI administrator can install. The hint is sent as MCP server instructions and in the description of `glpi_get_ticket_documents`; it appears only at such a limit, never as an advertisement
- **Fixed:** `glpi_search_tickets` failed with an internal error when both `date_from` and `date_to` were given, and ignored a single date, so the results looked filtered when they were not. Each date is now its own condition on the opening date; `date_to` includes the whole day, and a date not in the form YYYY-MM-DD is refused
- **Fixed:** a `limit` of 0 or less no longer removes the 100-row cap (lists of users, knowledge base, projects, forms, ITIL categories and tickets), and a negative `start` is read as 0
- README: links to the guides and SECURITY.md work from the release zip too; the known limitations name only the tool without entity restriction
- No database change

## 1.2.1

Published 2026-12-30. Supported with security fixes until 2031-12-30.

- **Security:** `glpi_get_ticket` showed Self-Service users the name, login and e-mail of the assigned technicians and the names of the assigned groups, even where the entity setting "Anonymize support agents" hides them in GLPI. Lite now applies the setting as GLPI's own Self-Service pages do: the agent or group is shown with the anonymized name (generic name or nickname) and without login, e-mail or id, and the user ids of those agents in the ticket, followups, tasks and timeline are returned as 0. Technicians and administrators are not affected. Affected: 1.2.0 and earlier
- Upgrade: replace the plugin folder, then run **Update** for MCP Server Lite in Setup > Plugins. No database change

## 1.2.0

Published 2026-12-30. Supported with security fixes until 2031-12-30.

- **Fixed:** `glpi_list_overdue_tickets` always returned an empty list, so an AI assistant answered that no ticket was overdue. GLPI's search allows only "is" for the ticket status, so the two "is not solved / is not closed" criteria were read as "is solved and is closed". The tool now uses GLPI's own "not solved" status value. Affected since 1.0
- `glpi_list_overdue_tickets` returns `time_to_resolve`, the date each ticket was due, so an AI assistant can say how late it is. Pending tickets are not listed, as in GLPI
- The plugin no longer loads GLPI's obsolete `inc/includes.php` (GLPI 11 loads everything itself)
- **GLPI 12:** the same package now installs and runs on GLPI 12.0 (supported range 11.0.11 to 12.0.x, PHP 8.2 or later). Upgrade Lite on GLPI 11 first, then GLPI; GLPI suspends plugins on a major upgrade, so resume Lite in Setup > Plugins afterwards
- GLPI 12: MCP requests start a temporary session, as GLPI's own API does, so GLPI 12 does not record every request as a login
- GLPI 12: `glpi_get_ticket_documents` lists private attachments only for users who may see them (author or "see private" right), as GLPI does
- GLPI 12: the knowledge base has no categories, so `glpi_search_knowbase_categories` is not offered there; lists and search leave out the root article; `glpi_get_itil_category` returns the linked article as `knowbase_article`
- Code comments no longer refer to internal documents
- Upgrade: replace the plugin folder, then run **Update** for MCP Server Lite in Setup > Plugins. No database change

## 1.1.2

Published 2026-12-30. Supported with security fixes until 2031-12-30.

Security release: the access checks of MCP Server for GLPI 1.10.1 and 1.11.0 that apply to this read-only plugin. No new tools.

- **Security:** `glpi_get_ticket_validations` returned a ticket's approvals, with the approvers and both approval comments, to anyone who could read the ticket. GLPI shows approvals only to a profile with a right on approvals (`TicketValidation::canView()`), so a Self-Service requester could see what the GLPI interface hides from them. The tool now requires that right, as MCP Server 1.10.1 does (N-1). The ticket timeline already followed GLPI's rule
- **Security:** a JSON-RPC request whose `method` was not a string ended in a PHP error (HTTP 500) before authentication. It now gets the normal `invalid_json_rpc_request` answer (N-4). No data or access was exposed
- **Security:** database errors no longer reach the client with their SQL statement; they are logged in `files/_log/mcpserverlite.log` and the client gets a short message naming the tool
- **Security:** `glpi_get_ticket` and `glpi_get_ticket_timeline` no longer return GLPI's raw internal `object` of each timeline entry, nor the storage path and checksum of documents. What each entry is about is still in `item`
- Upgrade: replace the plugin folder, then run **Update** for MCP Server Lite in Setup > Plugins. No database change. AI clients keep working without reconnecting

## 1.1.1

Published 2026-12-18. Supported with security fixes until 2031-12-18.

Security release: the authentication fixes of MCP Server for GLPI 1.9.0 and 1.10.0, which share this code. No new tools, no change to tool results.

- **Security:** a user who is deactivated, moved to the trash or outside their validity dates in GLPI is refused at once with HTTP 401 (`invalid_token`), even with a valid OAuth token. Up to 1.1.0 such a user got an empty tool list and every call was refused with 403, but the AI client was never asked to sign in again
- **Security:** OAuth tokens are removed when a user is deactivated, moved to the trash or purged. GLPI keeps them, and its refresh does not check the user. This affects every OAuth client of that user, not only AI clients
- **Security:** the OAuth discovery document (`/.well-known/oauth-authorization-server`) is built from GLPI's configured URL (Setup > General > URL of the application), not from the request's `Host` header, and advertises only the `authorization_code` and `refresh_token` grants (no longer `password` and `client_credentials`). On a GLPI where the full MCP Server plugin is active too, either plugin may answer this address, so Lite now serves the same document as MCP Server 1.10.0
- Upgrade: replace the plugin folder, then run **Update** for MCP Server Lite in Setup > Plugins (GLPI deactivates a plugin whose version changed until it is updated). No database change, no new tools: AI clients whose user is still active keep working without reconnecting
- Plugin source code published in this repository
- Author shown in Setup > Plugins is now OMNICOM
- Documentation: step-by-step connection guides with screenshots for [Claude](docs/connect-claude.md) and [Microsoft Copilot Studio](docs/connect-copilot-studio.md), linked from the README
- Documentation: README installation now recommends the GLPI Marketplace, with the manual zip install as an alternative

## 1.1.0

First public release, published 2026-11-02. Supported with security fixes until 2031-11-02.

- 33 read-only tools: tickets and ITIL categories (15), knowledge base (4), service catalog forms (2), projects (7), and users, groups, entities and session context (5)
- Read-only by construction: no write tools, no database tables, no GLPI right, no admin page
- Every call runs as the GLPI user who signed in through OAuth, with that user's profile and entity rights
- Self-Service profiles see only the tools that fit them
- Ticket review helpers for type and category are advisory only: the AI gives its assessment, and any change is made in GLPI
- Runs side by side with the full plugin on the same GLPI (different plugin key and endpoint)
- Requires GLPI 11.0.11 to 11.9.x (on-premise) and PHP 8.1 or later

1.0.0 was an internal build and was not published.
