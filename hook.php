<?php

/**
 * Install / uninstall — intentionally empty. mcpserverlite is read-only and
 * stores nothing: no tables, no GLPI right, no configuration. Activating
 * the plugin is all that is needed; deactivating or uninstalling leaves no
 * data behind.
 */

function plugin_mcpserverlite_install()
{
    return true;
}

function plugin_mcpserverlite_uninstall()
{
    return true;
}

/**
 * 1.1.1 (security, as mcpserver 1.10.0 §C.3) | removes every OAuth token and
 * authorization code of a user who is no longer active (is_active = 0), was
 * moved to the trash (is_deleted = 1) or purged. Core keeps them: its refresh
 * grant does not consult the user, and nothing revokes tokens on
 * deactivation (verified on 11.0/bugfixes). An access token is checked
 * against glpi_oauth_access_tokens on every request (AccessTokenRepository::
 * isAccessTokenRevoked()), so deleting the row revokes it at once. Affects
 * every OAuth client of that user, not only AI clients | intended: an
 * inactive user should hold no API session. Idempotent, so it is harmless
 * when the full mcpserver plugin runs the same removal.
 *
 * This deletes GLPI core's OAuth rows, not data of this plugin: "read-only"
 * means no tool changes GLPI data; this hook runs only on an administrator's
 * own change to a user.
 */
function plugin_mcpserverlite_user_state_changed(CommonDBTM $item): void
{
    global $DB;

    $userId = (int) ($item->fields['id'] ?? 0);
    if ($userId <= 0) {
        return;
    }
    // Read the state from the database, not from $item->fields: when a user
    // is moved to the trash, core's CommonDBTM::deleteFromDB() sets
    // is_deleted = 1 in the table but not in $item->fields, so the item
    // still looks active when item_delete runs (verified on 11.0/bugfixes).
    $row = $DB->request([
        'SELECT' => ['is_active', 'is_deleted'],
        'FROM'   => 'glpi_users',
        'WHERE'  => ['id' => $userId],
    ])->current();
    if (is_array($row) && !empty($row['is_active']) && empty($row['is_deleted'])) {
        return;
    }

    $identifier = (string) $userId;
    if ($DB->tableExists('glpi_oauth_access_tokens')) {
        if ($DB->tableExists('glpi_oauth_refresh_tokens')) {
            $DB->delete('glpi_oauth_refresh_tokens', [
                'access_token' => new \Glpi\DBAL\QuerySubQuery([
                    'SELECT' => 'identifier',
                    'FROM'   => 'glpi_oauth_access_tokens',
                    'WHERE'  => ['user_identifier' => $identifier],
                ]),
            ]);
        }
        $DB->delete('glpi_oauth_access_tokens', ['user_identifier' => $identifier]);
    }
    if ($DB->tableExists('glpi_oauth_auth_codes')) {
        $DB->delete('glpi_oauth_auth_codes', ['user_identifier' => $identifier]);
    }
}
