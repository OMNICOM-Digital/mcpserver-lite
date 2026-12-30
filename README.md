<p align="center">
  <img src="https://raw.githubusercontent.com/OMNICOM-Digital/mcpserver/main/oc-icon.png" width="120" alt="OMNICOM" />
</p>

<h1 align="center">MCP Server Lite for GLPI</h1>

<p align="center">
  <a href="https://github.com/OMNICOM-Digital/mcpserver-lite/releases/latest"><img src="https://img.shields.io/badge/release-1.3.1-13A688" alt="Release 1.3.1" /></a>
  <img src="https://img.shields.io/badge/license-GPLv3-13A688" alt="GPLv3 license" />
  <img src="https://img.shields.io/badge/GLPI-11.0.11--12.0-13A688" alt="GLPI 11.0.11-12.0" />
</p>

**The free, read-only edition of [MCP Server for GLPI](https://github.com/OMNICOM-Digital/mcpserver).**

A GLPI plugin that exposes GLPI as an [MCP](https://modelcontextprotocol.io) (Model Context Protocol) server, so AI assistants can work with GLPI conversationally.

Built and maintained by [OMNICOM](https://omnicom.digital), an ITSM/ESM consultancy.

## Download

Install MCP Server Lite from the GLPI Marketplace (**Setup > Plugins > Marketplace**), or download the latest `mcpserverlite-<version>.zip` from [Releases](https://github.com/OMNICOM-Digital/mcpserver-lite/releases/latest). Both are free for everyone. Each release lists SHA-256 checksums in `SHA256SUMS`.

For the full toolset, the human-in-the-loop write confirmation and support, see [MCP Server for GLPI](https://github.com/OMNICOM-Digital/mcpserver).

## Features

- **Read-only by construction:** no tool creates, updates or deletes GLPI data. No write tools, no database tables, no GLPI right, no admin page. (The one exception is not a tool: when an administrator deactivates or deletes a user in GLPI, the plugin removes that user's OAuth tokens.)
- **33 read-only tools:** tickets and ITIL categories (15), knowledge base (4), service catalog forms (2), projects (7), and users, groups, entities and session context (5)
- **Each user's own rights:** every person signs in to GLPI through OAuth, and every call runs as that GLPI user, so normal profile and entity rights apply
- **Self-Service aware:** Self-Service profiles see only the tools that fit them
- **Ticket review helpers:** gather what is needed to review a ticket's type or category. They are advisory only: the AI gives its assessment, and any change is made in GLPI
- **Runs alongside the full plugin:** different plugin key and endpoint, so both can be active on the same GLPI

## Installation

1. Install the plugin:
   - **Recommended:** in GLPI, go to **Setup > Plugins > Marketplace**, tab **Discover**, search for `MCP Server Lite`, then click **Download**, **Install** and **Enable**. Self-hosted GLPI needs a GLPI Network registration key (**Setup > General > GLPI Network**) to use the Marketplace.
   - **Manual:** extract the zip from [Releases](https://github.com/OMNICOM-Digital/mcpserver-lite/releases/latest) into `<glpi>/plugins/` (the folder must be named `mcpserverlite`), then install and activate the plugin in **Setup > Plugins**.

   Either way, the plugin creates nothing in the database.
2. In **Setup > General > OAuth clients**, add a client with the redirect URI your AI client requires, all grant types enabled (including `client_credentials`) and at least the `api` scope. Copy the client ID and the client secret; GLPI OAuth clients are always confidential, so the secret is required. Redirect URIs: Claude `https://claude.ai/api/mcp/auth_callback`, Copilot Studio the callback URL it shows when you create the tool (see the [Copilot Studio guide](https://github.com/OMNICOM-Digital/mcpserver-lite/blob/main/docs/connect-copilot-studio.md)).
3. In your AI client, add a custom connector with the URL `https://<your-glpi>/plugins/mcpserverlite/front/mcp.php`, the client ID and secret from step 2, and the Streamable HTTP transport. Step-by-step: [Claude](https://github.com/OMNICOM-Digital/mcpserver-lite/blob/main/docs/connect-claude.md), [Microsoft Copilot Studio](https://github.com/OMNICOM-Digital/mcpserver-lite/blob/main/docs/connect-copilot-studio.md).
4. Each person signs in to GLPI in their own browser on first connection and gets their own token and their own rights.

After an update that adds or removes tools, disconnect and reconnect the connector in the AI client. Full setup notes and the architecture: [docs/technical-overview.md](https://github.com/OMNICOM-Digital/mcpserver-lite/blob/main/docs/technical-overview.md).

### Connect your AI client

- [Claude](https://github.com/OMNICOM-Digital/mcpserver-lite/blob/main/docs/connect-claude.md)
- [Microsoft Copilot Studio](https://github.com/OMNICOM-Digital/mcpserver-lite/blob/main/docs/connect-copilot-studio.md)

## Source code

The plugin source is in this repository (`setup.php`, `src/`, `front/`); it is the folder GLPI expects as `<glpi>/plugins/mcpserverlite`. `main` can contain changes that are not released yet, so for installation use the zip from [Releases](https://github.com/OMNICOM-Digital/mcpserver-lite/releases/latest). Issues and pull requests are welcome; for security problems follow [SECURITY.md](https://github.com/OMNICOM-Digital/mcpserver-lite/blob/main/SECURITY.md).

## Compatibility

- GLPI 11.0.11 - 12.0.x, on-premise
- PHP 8.2 or later

### Moving from GLPI 11 to 12

1. On GLPI 11, update MCP Server Lite to 1.2.0 or later first (older versions do not run on GLPI 12).
2. Upgrade GLPI to 12.
3. GLPI suspends all plugins after a major upgrade: in **Setup > Plugins**, resume plugin execution. Existing OAuth clients and connectors keep working.

## Known limitations

- `glpi_search_project_dropdowns` does not apply entity restriction (project states and types are small global lists). `glpi_list_users` and `glpi_search_knowbase_categories` are limited to the caller's active entities.
- Stateless request/response transport only, no SSE streaming.
- Read-only, and the content of attached documents and images is not read. When a user asks for something Lite cannot do, the AI assistant says so and points to the full [MCP Server](https://www.omnicom.digital/en/our-services/methodologies-and-tools/glpi/plugins/mcp-server/), which the GLPI administrator can install.

## Security

Security support is defined per release line: the 1.x line is supported until at least **30 December 2031**, five years from its latest release, and every new release extends it. Security fixes are free and published here as security releases with an advisory.

To report a vulnerability, see [SECURITY.md](https://github.com/OMNICOM-Digital/mcpserver-lite/blob/main/SECURITY.md) or e-mail security@omnicom.digital. Please do not open public issues for security problems.

## License

GPL v3.0 or later, see [LICENSE](LICENSE).

## Get in touch

MCP Server Lite comes without a support SLA. Questions about MCP Server Lite or the full plugin: sales@omnicom.digital or [omnicom.digital](https://omnicom.digital).
