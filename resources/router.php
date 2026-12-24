<?php

declare(strict_types=1);

require_once __DIR__ . '/platform-context.php';
require_once __DIR__ . '/manifest-context.php';
require_once __DIR__ . '/route-context.php';
require_once __DIR__ . '/lang-context.php';

$platformRoot = normalize_path((string) ($_SERVER['PINX_INSPECTOR_PROJECT_ROOT'] ?? getenv('PINX_INSPECTOR_PROJECT_ROOT') ?: getcwd()));
$root = inspector_scope_root($platformRoot);
$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$basePath = rtrim((string) ($_SERVER['PINX_INSPECTOR_BASE_PATH'] ?? getenv('PINX_INSPECTOR_BASE_PATH') ?: ''), '/');

if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
    $path = substr($path, strlen($basePath));
    $path = $path === '' ? '/' : $path;
}

$remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
if (!inspector_client_allowed($remoteAddress)) {
    http_response_code(403);
    echo 'Pinx Inspector is local/LAN-only. Use pinx dev -N on a private network, or open from 127.0.0.1.';
    return;
}

try {
    if ($path === '/' || $path === '/index.html') {
        html_response(inspector_html($basePath));
        return;
    }

    if ($path === '/apply-auth') {
        html_response(inspector_apply_auth_html());
        return;
    }

    if ($path === '/assets/inspector.css') {
        asset_response(__DIR__ . '/assets/inspector.css', 'text/css; charset=utf-8');
        return;
    }

    if ($path === '/assets/inspector-ui.css') {
        asset_response(__DIR__ . '/assets/inspector-ui.css', 'text/css; charset=utf-8');
        return;
    }

    if ($path === '/assets/inspector.js') {
        asset_response(__DIR__ . '/assets/inspector.js', 'application/javascript; charset=utf-8');
        return;
    }

    if ($path === '/api/apps') {
        json_response(apps_payload($platformRoot));
        return;
    }

    if ($path === '/api/summary') {
        json_response(summary_payload($root, $platformRoot));
        return;
    }

    if ($path === '/api/tables') {
        json_response(tables_payload($root));
        return;
    }

    if ($path === '/api/database') {
        json_response(database_payload($root));
        return;
    }

    if ($path === '/api/table') {
        $table = (string) ($_GET['name'] ?? '');
        $limit = max(1, min(500, (int) ($_GET['limit'] ?? 50)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        json_response(table_payload($root, $table, $limit, $offset));
        return;
    }

    if ($path === '/api/table/lookup') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(table_lookup_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/table/insert') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(insert_table_row_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/table/update') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(update_table_row_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/table/delete') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(delete_table_rows_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/table/empty') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(empty_table_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/table/drop') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(drop_table_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/table/create') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(create_table_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/migration/preview') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(schema_migration_preview_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/migration/create') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(create_migration_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/migration/delete') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(delete_migration_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/query/raw') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(raw_query_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/query') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(visual_query_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/export') {
        json_response(export_payload($root));
        return;
    }

    if ($path === '/api/health') {
        json_response(health_payload($root));
        return;
    }

    if ($path === '/api/migrations') {
        json_response(migrations_payload($root));
        return;
    }

    if ($path === '/api/patches') {
        json_response(patches_payload($root));
        return;
    }

    if ($path === '/api/setup') {
        json_response(setup_payload($root));
        return;
    }

    if ($path === '/api/routes') {
        json_response(routes_payload($root));
        return;
    }

    if ($path === '/api/logs') {
        json_response(logs_payload($root));
        return;
    }

    if ($path === '/api/logs/clear' || $path === '/api/logs/delete') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response($path === '/api/logs/clear'
            ? clear_logs_payload($root, is_array($payload) ? $payload : [])
            : delete_log_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/env') {
        json_response(env_payload($root));
        return;
    }

    if ($path === '/api/env/save') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(save_env_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/config') {
        json_response(config_payload($root));
        return;
    }

    if ($path === '/api/config/save') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(save_config_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/lang') {
        json_response(lang_payload($root));
        return;
    }

    if ($path === '/api/lang/save') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(save_lang_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/lang/copy-locale') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(copy_lang_locale_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/lang/sync') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(sync_lang_file_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/lang/sync-locale') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(sync_lang_locale_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/themes') {
        json_response(themes_payload($root));
        return;
    }

    if ($path === '/api/users') {
        json_response(users_payload($root));
        return;
    }

    if ($path === '/api/users/login') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(users_login_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/users/logout') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(users_logout_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/users/create') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(users_create_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/users/update') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(users_update_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/users/delete') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(users_delete_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/users/password') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(users_password_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/views') {
        json_response(views_payload($root));
        return;
    }

    if ($path === '/api/views/save') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(save_view_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/pinker') {
        json_response(pinker_payload($root));
        return;
    }

    if ($path === '/api/build') {
        json_response(build_payload($root));
        return;
    }

    if ($path === '/api/build/sign') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        json_response(build_sign_payload($root, is_array($payload) ? $payload : []));
        return;
    }

    if ($path === '/api/schedule') {
        json_response(schedule_payload($root));
        return;
    }

    if ($path === '/api/flow') {
        json_response(flow_payload($root));
        return;
    }

    if ($path === '/api/recommendations') {
        json_response(recommendations_payload($root));
        return;
    }

    if ($path === '/api/cli/actions') {
        json_response(['actions' => cli_actions()]);
        return;
    }

    if ($path === '/api/cli/run') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        $action = is_array($payload) ? (string) ($payload['action'] ?? '') : '';
        json_response(run_cli_action($root, $action));
        return;
    }

    if ($path === '/api/action/run') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            json_response(['error' => true, 'message' => 'POST is required.'], 405);
            return;
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        $action = is_array($payload) ? (string) ($payload['action'] ?? '') : '';
        $extraArgs = [];
        if (is_array($payload)) {
            if (isset($payload['step']) && is_numeric($payload['step'])) {
                $extraArgs[] = '--step=' . max(1, (int) $payload['step']);
            }
            if (!empty($payload['all'])) {
                $extraArgs[] = '--all';
            }
            if (!empty($payload['force'])) {
                $extraArgs[] = '--force';
            }
            if (!empty($payload['clear'])) {
                $extraArgs[] = '--clear';
            }
            if (!empty($payload['db_only'])) {
                $extraArgs[] = '--db-only';
            }
            if (!empty($payload['skip_deps'])) {
                $extraArgs[] = '--skip-deps';
            }
            if (!empty($payload['skip_frontend'])) {
                $extraArgs[] = '--skip-frontend';
            }
            if (!empty($payload['skip_seed'])) {
                $extraArgs[] = '--skip-seed';
            }
            if (!empty($payload['skip_patch'])) {
                $extraArgs[] = '--skip-patch';
            }
        }
        json_response(inspector_action_payload($root, $action, $extraArgs));
        return;
    }

    http_response_code(404);
    echo 'Not found';
} catch (Throwable $e) {
    json_response([
        'error' => true,
        'message' => $e->getMessage(),
    ], 500);
}

function normalize_path(string $path): string
{
    return rtrim(str_replace('\\', '/', $path), '/');
}

function read_env(string $root): array
{
    $env = [];
    $file = inspector_env_root($root) . '/.env';
    if (!is_file($file)) {
        return $env;
    }

    foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $line = trim((string) $line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim(trim($value), "\"'");
    }

    return $env;
}

function resolve_project_path(string $root, string $path): string
{
    $path = trim(str_replace('\\', '/', $path));
    if ($path === '' || $path === '~') {
        return $root;
    }

    if (str_starts_with($path, '~/')) {
        return $root . '/' . substr($path, 2);
    }

    if (preg_match('/^[A-Za-z]:\//', $path) === 1 || str_starts_with($path, '/')) {
        return $path;
    }

    return $root . '/' . $path;
}

function devdb_path(string $root): string
{
    $env = read_env($root);
    $path = (string) ($env['DEVDB_PATH'] ?? 'storage/devdb');
    $platformRoot = inspector_platform_root_from_scope($root);

    return resolve_project_path($platformRoot, $path);
}

function sqlite_database(string $root): string
{
    $env = read_env($root);
    $database = (string) ($env['DEVDB_SQLITE_DATABASE'] ?? '');
    $platformRoot = inspector_platform_root_from_scope($root);

    return $database !== '' ? resolve_project_path($platformRoot, $database) : devdb_path($root) . '/devdb.sqlite';
}

function devdb_configured_engine(string $root): string
{
    $env = read_env($root);
    $engine = strtolower(trim((string) ($env['DEVDB_ENGINE'] ?? 'auto')));

    return in_array($engine, ['auto', 'sqlite', 'json'], true) ? $engine : 'auto';
}

function connection_config(string $root): array
{
    $env = read_env($root);
    $connection = strtolower((string) ($env['DB_CONNECTION'] ?? 'devdb'));

    if ($connection === 'auto') {
        $real = strtolower((string) ($env['DB_DRIVER'] ?? 'mysql'));
        if (!empty($env['DB_HOST']) && !empty($env['DB_DATABASE']) && !empty($env['DB_USERNAME']) && in_array($real, ['mysql', 'mariadb', 'pgsql'], true)) {
            $connection = $real;
        } elseif (!empty($env['DB_DATABASE']) && is_file(inspector_resolve_shared_path($root, (string) $env['DB_DATABASE']))) {
            $connection = 'sqlite';
        } else {
            $connection = 'devdb';
        }
    }

    if ($connection === 'mariadb') {
        $connection = 'mysql';
    }

    return [
        'connection' => $connection,
        'env' => $env,
    ];
}

function engine(string $root): string
{
    $config = connection_config($root);
    $connection = $config['connection'];

    if (in_array($connection, ['mysql', 'pgsql', 'sqlite'], true)) {
        return $connection;
    }

    $devdbEngine = devdb_configured_engine($root);
    if ($devdbEngine === 'json') {
        return 'devdb-json';
    }

    if (($devdbEngine === 'sqlite' || $devdbEngine === 'auto') && extension_loaded('pdo_sqlite')) {
        return 'devdb-sqlite';
    }

    return 'devdb-json';
}

function engine_label(string $engine): string
{
    return match ($engine) {
        'mysql' => 'MySQL',
        'pgsql' => 'PostgreSQL',
        'sqlite' => 'SQLite',
        'devdb-sqlite', 'devdb-json' => 'DevDB',
        default => ucfirst($engine),
    };
}

function raw_sql_supported(string $root): bool
{
    $engine = engine($root);

    if (in_array($engine, ['mysql', 'pgsql', 'sqlite', 'devdb-sqlite'], true)) {
        return true;
    }

    if ($engine === 'devdb-json') {
        return class_exists(\Pinoox\Component\Database\DevDB\DevDbStore::class)
            && class_exists(\Pinoox\Component\Database\DevDB\DevDbSqlTranslator::class);
    }

    return false;
}

function json_file(string $path, array $default): array
{
    if (!is_file($path)) {
        return $default;
    }

    $content = file_get_contents($path);
    $decoded = is_string($content) ? json_decode($content, true) : null;

    return is_array($decoded) ? $decoded : $default;
}

function app_config(string $root): array
{
    $file = $root . '/app.php';
    if (!is_file($file)) {
        return [];
    }

    $config = require $file;

    return is_array($config) ? $config : [];
}

function pincore_config(string $root): array
{
    $pincore = resolve_pincore_path($root);
    $file = $pincore !== null ? $pincore . '/config/pincore.config.php' : null;
    if ($file === null || !is_file($file)) {
        return [];
    }

    $config = require $file;

    return is_array($config) ? $config : [];
}

function summary_payload(string $root, ?string $platformRoot = null): array
{
    $platformRoot = normalize_path($platformRoot ?? inspector_platform_root_from_scope($root));
    $config = app_config($root);
    $resolvedPackage = inspector_app_package($root, $platformRoot);
    $pincore = pincore_config($platformRoot);
    $tables = safe_tables_payload($root);
    $connection = connection_config($root)['connection'];
    $engine = engine($root);
    $migrations = json_file(devdb_path($root) . '/meta/migrations.json', []);
    $displayName = inspector_app_display_name($root, $config, null, null, $platformRoot);

    return [
        'app' => [
            'package' => (string) ($config['package'] ?? $resolvedPackage ?? 'unknown'),
            'name' => $displayName,
            'title' => inspector_app_title($root, $config, null, null, $platformRoot),
            'description' => inspector_app_description($root, $config, null, null, $platformRoot),
            'developer' => (string) ($config['developer'] ?? $config['author'] ?? ''),
            'version_name' => (string) ($config['version-name'] ?? '1.0.0'),
            'version_code' => (int) ($config['version-code'] ?? 1),
            'icon' => ($iconRelative = app_icon_payload($root, $config)),
            'icon_url' => inspector_public_asset_url($root, $iconRelative, $platformRoot),
            'lang' => (string) ($config['lang'] ?? 'en'),
            'lang_fallback' => (string) ($config['lang_fallback'] ?? $config['fallback-lang'] ?? 'en'),
            'theme' => (string) ($config['theme'] ?? 'default'),
            'transport' => transport_summary_payload((array) ($config['transport'] ?? [])),
            'frontend' => (array) ($config['frontend'] ?? []),
            'pinx' => (array) ($config['pinx'] ?? []),
            'root' => $root,
        ],
        'platform' => [
            'enabled' => inspector_is_platform($platformRoot),
            'locked' => inspector_is_serve_locked($platformRoot),
            'selectable' => inspector_is_platform($platformRoot) && !inspector_is_serve_locked($platformRoot),
            'root' => $platformRoot,
            'package' => inspector_is_serve_locked($platformRoot)
                ? inspector_locked_package($platformRoot)
                : (inspector_is_platform($platformRoot) ? ($resolvedPackage ?? inspector_active_package($platformRoot)) : $resolvedPackage),
            'apps' => count(inspector_visible_apps($platformRoot)),
            'serve_binding' => inspector_env_value('PINOOX_SERVE_APP'),
        ],
        'workspace' => inspector_workspace_payload($platformRoot),
        'database' => [
            'connection' => $connection,
            'engine' => $engine,
            'engine_label' => engine_label($engine),
            'path' => devdb_path($root),
            'sqlite_database' => sqlite_database($root),
            'table_count' => count($tables['tables']),
        ],
        'stats' => [
            'rows' => array_sum(array_map(static fn (array $table): int => (int) ($table['rows'] ?? 0), $tables['tables'])),
            'migrations' => count($migrations),
            'php' => PHP_VERSION,
            'pincore_version' => (string) ($pincore['version_name'] ?? 'unknown'),
            'pincore_version_code' => (int) ($pincore['version_code'] ?? 0),
        ],
    ];
}

function app_icon_payload(string $root, array $config): ?string
{
    $icon = trim((string) ($config['icon'] ?? 'resource/icon.png'), '/');
    if ($icon !== '' && !str_starts_with($icon, '@') && is_file($root . '/' . $icon)) {
        return $icon;
    }

    foreach (['resource/icon.png', 'resource/icon.svg', 'icon.png', 'icon.svg'] as $candidate) {
        if (is_file($root . '/' . $candidate)) {
            return $candidate;
        }
    }

    return null;
}

function inspector_public_asset_url(string $scopeRoot, ?string $relativePath, ?string $platformRoot = null): ?string
{
    if ($relativePath === null || $relativePath === '') {
        return null;
    }

    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    $platformRoot = normalize_path($platformRoot ?? inspector_platform_root_from_scope($scopeRoot));
    $scopeRoot = normalize_path($scopeRoot);

    if (inspector_is_platform($platformRoot) && basename(dirname($scopeRoot)) === 'apps') {
        return '/apps/' . basename($scopeRoot) . '/' . $relativePath;
    }

    return '/' . $relativePath;
}

function transport_summary_payload(array $transport): array
{
    $defaults = ['user' => 'local', 'file_storage' => 'local', 'access' => 'local', 'session_token' => 'local'];
    $merged = array_merge($defaults, $transport);
    $shared = array_filter($merged, static fn (mixed $value): bool => (string) $value === 'platform');

    return [
        'scenario' => count($shared) === count($merged) ? 'platform shared' : ($shared === [] ? 'local isolated' : 'mixed'),
        'items' => $merged,
    ];
}

function database_payload(string $root): array
{
    $config = connection_config($root);
    $env = $config['env'];
    $engine = engine($root);
    $tables = safe_tables_payload($root);
    $tableNames = array_map(static fn (array $table): string => (string) ($table['name'] ?? ''), $tables['tables'] ?? []);
    $coreTables = core_tables_payload($root, $tableNames);
    $storage = devdb_storage_payload($root);
    $error = (string) ($tables['error'] ?? '');

    return [
        'connection' => [
            'name' => $config['connection'],
            'engine' => $engine,
            'engine_label' => engine_label($engine),
            'configured_engine' => devdb_configured_engine($root),
            'driver' => (string) ($env['DB_DRIVER'] ?? ''),
            'host' => (string) ($env['DB_HOST'] ?? ''),
            'port' => (string) ($env['DB_PORT'] ?? ''),
            'database' => (string) ($env['DB_DATABASE'] ?? ''),
            'username' => (string) ($env['DB_USERNAME'] ?? ''),
            'app_env' => (string) ($env['APP_ENV'] ?? ''),
            'devdb_path' => devdb_path($root),
            'sqlite_database' => sqlite_database($root),
            'sqlite_available' => extension_loaded('pdo_sqlite'),
            'mode' => str_starts_with($engine, 'devdb-') ? 'development fallback' : 'configured database',
            'raw_sql_supported' => raw_sql_supported($root),
            'connected' => $error === '',
            'error' => $error,
        ],
        'tables' => [
            'count' => count($tableNames),
            'rows' => array_sum(array_map(static fn (array $table): int => (int) ($table['rows'] ?? 0), $tables['tables'] ?? [])),
            'items' => $tables['tables'] ?? [],
        ],
        'core' => [
            'count' => count($coreTables),
            'ready' => count(array_filter($coreTables, static fn (array $table): bool => (bool) ($table['exists'] ?? false))),
            'missing' => count(array_filter($coreTables, static fn (array $table): bool => empty($table['exists']))),
            'tables' => $coreTables,
        ],
        'storage' => $storage,
        'warnings' => database_warnings($engine, $tables, $coreTables, $storage),
    ];
}

function devdb_storage_payload(string $root): array
{
    $base = devdb_path($root);
    $sqlite = sqlite_database($root);
    $items = [
        ['label' => 'Schema metadata', 'path' => $base . '/schema.json'],
        ['label' => 'JSON data directory', 'path' => $base . '/data'],
        ['label' => 'Migration metadata', 'path' => $base . '/meta/migrations.json'],
        ['label' => 'Sequences metadata', 'path' => $base . '/meta/sequences.json'],
        ['label' => 'SQLite database', 'path' => $sqlite],
    ];

    foreach ($items as $index => $item) {
        $path = (string) $item['path'];
        $items[$index]['exists'] = is_file($path) || is_dir($path);
        $items[$index]['size'] = is_file($path) ? filesize($path) : null;
        $items[$index]['updated_at'] = (is_file($path) || is_dir($path)) ? date(DATE_ATOM, filemtime($path) ?: time()) : null;
    }

    return [
        'base_path' => $base,
        'items' => $items,
    ];
}

function database_warnings(string $engine, array $tables, array $coreTables, array $storage): array
{
    $warnings = [];
    if (str_starts_with($engine, 'devdb-')) {
        $warnings[] = [
            'tone' => 'blue',
            'title' => 'DevDB is active',
            'message' => 'Inspector is reading the local development database. Production will not silently use this fallback.',
        ];
    }

    if (($tables['tables'] ?? []) === []) {
        $warnings[] = [
            'tone' => 'warn',
            'title' => 'No tables found',
            'message' => 'Run migrations with platform support to build app and core tables.',
        ];
    }

    $missingCore = count(array_filter($coreTables, static fn (array $table): bool => empty($table['exists'])));
    if ($missingCore > 0) {
        $warnings[] = [
            'tone' => 'warn',
            'title' => 'Core tables are missing',
            'message' => $missingCore . ' pincore table(s) were found in migrations but are not visible in the current connection.',
        ];
    }

    if (!extension_loaded('pdo_sqlite') && str_starts_with($engine, 'devdb-')) {
        $warnings[] = [
            'tone' => 'blue',
            'title' => 'SQLite extension unavailable',
            'message' => 'DevDB is using JSON storage, so the project remains usable without installing SQLite.',
        ];
    }

    return $warnings;
}

function core_tables_payload(string $root, array $existingTables): array
{
    $tables = [];
    foreach (migration_sources($root) as $source) {
        if (($source['scope'] ?? '') !== 'pincore' || !is_dir((string) $source['path'])) {
            continue;
        }

        foreach (glob(rtrim((string) $source['path'], '/') . '/*.php') ?: [] as $file) {
            foreach (tables_from_migration_file((string) $file, $root) as $table) {
                $physical = physical_table_candidates($table);
                $matched = first_matching_table($physical, $existingTables);
                $key = $table . '|' . (string) $source['scope'];
                $tables[$key] = [
                    'name' => $table,
                    'physical_candidates' => $physical,
                    'matched_table' => $matched,
                    'exists' => $matched !== null,
                    'source' => (string) $source['scope'],
                    'migration' => basename((string) $file),
                ];
            }
        }
    }

    usort($tables, static fn (array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']));

    return array_values($tables);
}

function migration_sources(string $root): array
{
    $paths = [
        ['scope' => 'app', 'path' => $root . '/database/migrations'],
        ['scope' => 'app', 'path' => $root . '/Database/migrations'],
        ['scope' => 'app', 'path' => $root . '/migrations'],
    ];

    $pincore = resolve_pincore_path($root);
    if ($pincore !== null) {
        $paths[] = ['scope' => 'pincore', 'path' => $pincore . '/Database/migrations'];
        $paths[] = ['scope' => 'pincore', 'path' => $pincore . '/database/migrations'];
    }

    $unique = [];
    $seen = [];

    foreach ($paths as $source) {
        $path = (string) ($source['path'] ?? '');
        if ($path === '' || !is_dir($path)) {
            continue;
        }

        $real = realpath($path);
        $key = $real !== false ? strtolower($real) : strtolower(normalize_path($path));
        if (isset($seen[$key])) {
            continue;
        }

        $seen[$key] = true;
        $unique[] = $source;
    }

    return $unique;
}

function resolve_pincore_path(string $root): ?string
{
    $platformRoot = inspector_platform_root_from_scope($root);
    $env = read_env($root);
    $candidates = [];
    if (!empty($env['PINOOX_CORE_PATH'])) {
        $candidates[] = resolve_project_path($platformRoot, (string) $env['PINOOX_CORE_PATH']);
    }

    $candidates[] = $platformRoot . '/vendor/pinoox/pincore';
    $candidates[] = dirname($platformRoot) . '/pincore';

    foreach ($candidates as $candidate) {
        $path = normalize_path((string) $candidate);
        if (is_dir($path . '/Database/migrations') || is_dir($path . '/database/migrations')) {
            return $path;
        }
    }

    return null;
}

function tables_from_migration_file(string $file, string $root): array
{
    $content = file_get_contents($file);
    if (!is_string($content) || $content === '') {
        return [];
    }

    return migration_table_refs_from_content($content, $root);
}

function migration_table_refs_from_content(string $content, string $root): array
{
    $content = replace_table_constants($content);
    $tables = [];

    if (preg_match_all('/->(?:create|table|dropIfExists)\s*\(\s*\$this->table\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/i', $content, $matches, PREG_SET_ORDER) !== false) {
        foreach ($matches as $match) {
            $tables[] = migration_physical_table_name($root, (string) ($match[1] ?? ''), (string) ($match[2] ?? 'app'));
        }
    }

    if (preg_match_all('/->(?:create|table|dropIfExists)\s*\(\s*[\'"]([A-Za-z0-9_]+)[\'"]/i', $content, $matches) !== false) {
        foreach ($matches[1] as $table) {
            $tables[] = migration_physical_table_name($root, (string) $table, 'app');
        }
    }

    return array_values(array_unique(array_filter($tables, static fn (string $table): bool => $table !== '')));
}

function migration_default_connection_prefix(): string
{
    return 'pinx_';
}

function migration_env_root(string $root): string
{
    return inspector_platform_root_from_scope($root);
}

function migration_connection_prefix(string $root): string
{
    $env = read_env(migration_env_root($root));

    if (array_key_exists('DB_PREFIX', $env)) {
        return (string) $env['DB_PREFIX'];
    }

    return migration_default_connection_prefix();
}

function migration_app_config_for_package(string $root, string $package): array
{
    $platformRoot = inspector_platform_root_from_scope($root);
    $appRoot = normalize_path($platformRoot . '/apps/' . $package);
    if (!is_file($appRoot . '/app.php')) {
        return [];
    }

    return app_config($appRoot);
}

function migration_app_database_config(string $root, string $package): ?array
{
    $config = migration_app_config_for_package($root, $package);
    $database = $config['database'] ?? null;

    return is_array($database) ? $database : null;
}

function migration_app_table_config(string $root, string $package): ?array
{
    $config = migration_app_config_for_package($root, $package);
    $table = $config['table'] ?? null;

    return is_array($table) ? $table : null;
}

function migration_app_explicit_prefix(?array $database, ?array $table): ?string
{
    if (is_array($database) && isset($database['prefix']) && $database['prefix'] !== null && $database['prefix'] !== '') {
        return (string) $database['prefix'];
    }

    if (is_array($database) && isset($database['table_prefix']) && $database['table_prefix'] !== null && $database['table_prefix'] !== '') {
        return (string) $database['table_prefix'];
    }

    if (is_array($table) && isset($table['prefix']) && $table['prefix'] !== null && $table['prefix'] !== '') {
        return (string) $table['prefix'];
    }

    return null;
}

function migration_app_is_prefix_only_config(?array $database, ?array $table): bool
{
    if (migration_app_explicit_prefix($database, $table) === null) {
        return false;
    }

    if ($database === null || $database === []) {
        return true;
    }

    $keys = array_keys(array_filter($database, static fn ($value): bool => $value !== null && $value !== ''));

    return array_diff($keys, ['prefix', 'table_prefix', 'use', 'connection']) === [];
}

function migration_app_has_dedicated_connections(?array $database): bool
{
    if (!is_array($database) || $database === []) {
        return false;
    }

    if (isset($database['connections']) && is_array($database['connections']) && $database['connections'] !== []) {
        return true;
    }

    return isset($database['driver']) && is_string($database['driver']) && $database['driver'] !== '';
}

function migration_short_package_prefix(string $package): string
{
    $parts = array_values(array_filter(explode('_', $package)));
    $name = end($parts) ?: $package;
    $name = preg_replace('/[^A-Za-z0-9_]+/', '_', strtolower((string) $name)) ?? (string) $name;
    $name = trim((string) $name, '_');

    return $name === '' ? '' : $name . '_';
}

function migration_package_connection_prefix(string $root, string $package): string
{
    $package = trim($package);
    if ($package === '' || $package === '~' || $package === 'platform') {
        return migration_connection_prefix($root);
    }

    $database = migration_app_database_config($root, $package);
    $table = migration_app_table_config($root, $package);
    $explicit = migration_app_explicit_prefix($database, $table);

    if ($explicit !== null && ($database === null || migration_app_is_prefix_only_config($database, $table))) {
        return $explicit;
    }

    return migration_connection_prefix($root);
}

function migration_table_prefix_for_package(string $root, string $package): string
{
    $package = trim($package);
    if ($package === '' || $package === '~') {
        return '';
    }

    if ($package === 'platform') {
        return migration_package_connection_prefix($root, $package) !== '' ? '' : migration_default_connection_prefix();
    }

    $database = migration_app_database_config($root, $package);
    $table = migration_app_table_config($root, $package);
    $explicit = migration_app_explicit_prefix($database, $table);

    if ($explicit !== null) {
        $connectionPrefix = migration_package_connection_prefix($root, $package);

        return $connectionPrefix === $explicit ? '' : $explicit;
    }

    if (migration_app_has_dedicated_connections($database)) {
        return '';
    }

    return migration_short_package_prefix($package);
}

function migration_table_has_prefix(string $table, string $prefix, string $package): bool
{
    if ($prefix !== '' && str_starts_with($table, $prefix)) {
        return true;
    }

    if (str_starts_with($table, migration_default_connection_prefix())) {
        return true;
    }

    return $package !== '' && str_starts_with($table, $package . '_');
}

function migration_physical_table_name(string $root, string $table, string $package): string
{
    $table = trim($table);
    $package = trim($package);
    if ($table === '') {
        return '';
    }

    $name = $table;
    $packagePrefix = migration_table_prefix_for_package($root, $package);
    if ($packagePrefix !== '' && !migration_table_has_prefix($name, $packagePrefix, $package)) {
        $name = $packagePrefix . $name;
    }

    $connectionPrefix = migration_package_connection_prefix($root, $package);
    if ($connectionPrefix !== '' && !migration_table_has_prefix($name, $connectionPrefix, $package)) {
        $name = $connectionPrefix . $name;
    }

    return $name;
}

function replace_table_constants(string $content): string
{
    $map = [
        'USER' => 'user',
        'FILE' => 'file',
        'TOKEN' => 'token',
        'HISTORY' => 'history',
        'MIGRATION' => 'history',
        'ROLE' => 'role',
        'PERMISSION' => 'permission',
        'ROLE_PERMISSION' => 'role_permission',
        'USER_ROLE' => 'user_role',
    ];

    return preg_replace_callback('/Table::([A-Z_]+)/', static function (array $matches) use ($map): string {
        $name = (string) ($matches[1] ?? '');
        return isset($map[$name]) ? "'" . $map[$name] . "'" : (string) $matches[0];
    }, $content) ?? $content;
}

function physical_table_candidates(string $table): array
{
    return array_values(array_unique([
        $table,
        'pinx_' . $table,
        'platform_' . $table,
        'core_' . $table,
        'pincore_' . $table,
        'pin_' . $table,
    ]));
}

function first_matching_table(array $candidates, array $existingTables): ?string
{
    $lookup = array_flip(array_map(static fn (string $table): string => strtolower($table), $existingTables));
    foreach ($candidates as $candidate) {
        if (isset($lookup[strtolower((string) $candidate)])) {
            return (string) $candidate;
        }
    }

    return null;
}

function tables_payload(string $root): array
{
    return match (engine($root)) {
        'mysql' => pdo_tables_payload($root, 'mysql'),
        'pgsql' => pdo_tables_payload($root, 'pgsql'),
        'sqlite' => pdo_tables_payload($root, 'sqlite'),
        'devdb-sqlite' => devdb_sqlite_tables_payload($root),
        default => devdb_json_tables_payload($root),
    };
}

function safe_tables_payload(string $root): array
{
    try {
        return tables_payload($root);
    } catch (Throwable $exception) {
        return [
            'engine' => engine($root),
            'tables' => [],
            'error' => $exception->getMessage(),
        ];
    }
}

function devdb_json_tables_payload(string $root): array
{
    $schema = json_file(devdb_path($root) . '/schema.json', ['tables' => []]);
    $tables = [];
    foreach (($schema['tables'] ?? []) as $name => $meta) {
        $rows = json_file(devdb_path($root) . '/data/' . safe_table_file((string) $name) . '.json', []);
        $tables[] = [
            'name' => (string) $name,
            'columns' => count($meta['columns'] ?? []),
            'rows' => count($rows),
            'primary_key' => $meta['primary_key'] ?? null,
        ];
    }

    usort($tables, static fn (array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']));

    return [
        'engine' => 'devdb-json',
        'tables' => $tables,
    ];
}

function table_query_options(): array
{
    $sort = trim((string) ($_GET['sort'] ?? ''));
    $dir = strtolower(trim((string) ($_GET['dir'] ?? 'asc'))) === 'desc' ? 'desc' : 'asc';
    $filterCol = trim((string) ($_GET['filter_col'] ?? ''));
    $filterOp = strtolower(trim((string) ($_GET['filter_op'] ?? 'contains')));
    $allowedOps = ['contains', 'eq', 'neq', 'gt', 'gte', 'lt', 'lte', 'null', 'not_null'];
    if (!in_array($filterOp, $allowedOps, true)) {
        $filterOp = 'contains';
    }
    $filterVal = (string) ($_GET['filter_val'] ?? '');

    return [
        'sort' => $sort,
        'dir' => $dir,
        'filter_col' => $filterCol,
        'filter_op' => $filterOp,
        'filter_val' => $filterVal,
    ];
}

function devdb_json_matches_filter(array $row, string $col, string $op, string $val): bool
{
    $raw = $row[$col] ?? null;
    if ($op === 'null') {
        return $raw === null || $raw === '';
    }
    if ($op === 'not_null') {
        return $raw !== null && $raw !== '';
    }

    $str = is_array($raw) || is_object($raw)
        ? (json_encode($raw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '')
        : (string) ($raw ?? '');

    if ($op === 'contains') {
        return $val === '' || str_contains(mb_strtolower($str), mb_strtolower($val));
    }
    if ($op === 'eq') {
        return is_numeric($raw) && is_numeric($val) ? ((float) $raw == (float) $val) : mb_strtolower($str) === mb_strtolower($val);
    }
    if ($op === 'neq') {
        return is_numeric($raw) && is_numeric($val) ? ((float) $raw != (float) $val) : mb_strtolower($str) !== mb_strtolower($val);
    }

    $cmp = is_numeric($raw) && is_numeric($val)
        ? ((float) $raw <=> (float) $val)
        : strnatcasecmp($str, $val);

    return match ($op) {
        'gt' => $cmp > 0,
        'gte' => $cmp >= 0,
        'lt' => $cmp < 0,
        'lte' => $cmp <= 0,
        default => true,
    };
}

function build_pdo_filter_clause(string $driver, array $columns, string $col, string $op, string $val, array &$params): ?string
{
    if ($col === '' || !isset($columns[$col])) {
        return null;
    }

    $quotedCol = quote_identifier_for($driver, $col);
    if ($op === 'null') {
        return '(' . $quotedCol . ' IS NULL OR CAST(' . $quotedCol . ' AS ' . ($driver === 'mysql' ? 'CHAR' : 'TEXT') . ') = \'\')';
    }
    if ($op === 'not_null') {
        return '(' . $quotedCol . ' IS NOT NULL AND CAST(' . $quotedCol . ' AS ' . ($driver === 'mysql' ? 'CHAR' : 'TEXT') . ') <> \'\')';
    }
    if ($val === '' && $op === 'contains') {
        return null;
    }
    if ($op === 'contains') {
        $castType = $driver === 'pgsql' || $driver === 'sqlite' ? 'TEXT' : 'CHAR';
        $params[] = '%' . $val . '%';
        return 'CAST(' . $quotedCol . ' AS ' . $castType . ') LIKE ?';
    }

    $sqlOp = match ($op) {
        'eq' => '=',
        'neq' => '!=',
        'gt' => '>',
        'gte' => '>=',
        'lt' => '<',
        'lte' => '<=',
        default => null,
    };
    if ($sqlOp === null) {
        return null;
    }

    $params[] = $val;
    return $quotedCol . ' ' . $sqlOp . ' ?';
}

function devdb_json_table_payload(string $root, string $table, int $limit, int $offset, string $search, array $opts = []): array
{
    $schema = json_file(devdb_path($root) . '/schema.json', ['tables' => []]);
    $meta = $schema['tables'][$table] ?? null;
    if (!is_array($meta)) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $columns = is_array($meta['columns'] ?? null) ? $meta['columns'] : [];
    $rows = json_file(devdb_path($root) . '/data/' . safe_table_file($table) . '.json', []);
    if ($search !== '') {
        $needle = mb_strtolower($search);
        $rows = array_values(array_filter($rows, static function (array $row) use ($needle): bool {
            return str_contains(mb_strtolower(json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''), $needle);
        }));
    }

    $filterCol = (string) ($opts['filter_col'] ?? '');
    $filterOp = (string) ($opts['filter_op'] ?? 'contains');
    $filterVal = (string) ($opts['filter_val'] ?? '');
    if ($filterCol !== '' && ($columns === [] || isset($columns[$filterCol]))) {
        $rows = array_values(array_filter($rows, static fn (array $row): bool => devdb_json_matches_filter($row, $filterCol, $filterOp, $filterVal)));
    }

    $sort = (string) ($opts['sort'] ?? '');
    $dir = strtolower((string) ($opts['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
    if ($sort !== '' && ($columns === [] || isset($columns[$sort]))) {
        $factor = $dir === 'desc' ? -1 : 1;
        usort($rows, static function (array $a, array $b) use ($sort, $factor): int {
            $va = $a[$sort] ?? null;
            $vb = $b[$sort] ?? null;
            if ($va === $vb) {
                return 0;
            }
            if ($va === null) {
                return 1 * $factor;
            }
            if ($vb === null) {
                return -1 * $factor;
            }
            if (is_numeric($va) && is_numeric($vb)) {
                return ((float) $va <=> (float) $vb) * $factor;
            }
            $sa = is_scalar($va) ? (string) $va : (json_encode($va) ?: '');
            $sb = is_scalar($vb) ? (string) $vb : (json_encode($vb) ?: '');
            return strnatcasecmp($sa, $sb) * $factor;
        });
    } else {
        $sort = '';
    }

    return [
        'engine' => 'devdb-json',
        'table' => $table,
        'columns' => $columns,
        'indexes' => $meta['indexes'] ?? [],
        'relations' => table_relations_payload($root, 'devdb-json', $table, $columns, $meta['foreign_keys'] ?? []),
        'primary_key' => $meta['primary_key'] ?? null,
        'row_count' => count($rows),
        'limit' => $limit,
        'offset' => $offset,
        'sort' => $sort,
        'dir' => $dir,
        'filter' => ['col' => $filterCol, 'op' => $filterOp, 'val' => $filterVal],
        'rows' => array_slice($rows, $offset, $limit),
    ];
}

function table_payload(string $root, string $table, int $limit, int $offset): array
{
    if ($table === '') {
        throw new RuntimeException('Table name is required.');
    }

    $search = trim((string) ($_GET['q'] ?? ''));
    $opts = table_query_options();

    return match (engine($root)) {
        'mysql' => pdo_table_payload($root, 'mysql', $table, $limit, $offset, $search, $opts),
        'pgsql' => pdo_table_payload($root, 'pgsql', $table, $limit, $offset, $search, $opts),
        'sqlite' => pdo_table_payload($root, 'sqlite', $table, $limit, $offset, $search, $opts),
        'devdb-sqlite' => devdb_sqlite_table_payload($root, $table, $limit, $offset, $search, $opts),
        default => devdb_json_table_payload($root, $table, $limit, $offset, $search, $opts),
    };
}

/**
 * Lookup related rows by primary/foreign key values for FK preview in the table browser.
 *
 * @param array<string, mixed> $payload
 * @return array{ok: bool, table: string, column: string, columns: array<string, mixed>, rows: array<string, array<string, mixed>>, count: int}
 */
function table_lookup_payload(string $root, array $payload): array
{
    $table = trim((string) ($payload['table'] ?? ''));
    $column = trim((string) ($payload['column'] ?? ''));
    $rawValues = is_array($payload['values'] ?? null) ? $payload['values'] : [];

    if ($table === '' || $column === '') {
        throw new RuntimeException('Table and column are required for lookup.');
    }

    $values = [];
    foreach ($rawValues as $value) {
        if ($value === null || $value === '') {
            continue;
        }
        if (is_scalar($value)) {
            $values[] = (string) $value;
        }
    }
    $values = array_values(array_unique($values));
    if (count($values) > 200) {
        $values = array_slice($values, 0, 200);
    }

    return match (engine($root)) {
        'mysql' => pdo_table_lookup_payload($root, 'mysql', $table, $column, $values),
        'pgsql' => pdo_table_lookup_payload($root, 'pgsql', $table, $column, $values),
        'sqlite' => pdo_table_lookup_payload($root, 'sqlite', $table, $column, $values),
        'devdb-sqlite' => pdo_table_lookup_payload($root, 'sqlite', $table, $column, $values, true),
        default => devdb_json_table_lookup_payload($root, $table, $column, $values),
    };
}

/**
 * @param list<string> $values
 * @return array{ok: bool, table: string, column: string, columns: array<string, mixed>, rows: array<string, array<string, mixed>>, count: int}
 */
function pdo_table_lookup_payload(string $root, string $driver, string $table, string $column, array $values, bool $devdbSqlite = false): array
{
    $pdo = $devdbSqlite ? sqlite_pdo($root) : pdo_for_connection($root, $driver);
    $columns = pdo_columns($pdo, $driver, $table);
    if ($columns === [] || !isset($columns[$column])) {
        throw new RuntimeException('Lookup column "' . $column . '" was not found on table "' . $table . '".');
    }

    $rows = [];
    if ($values !== []) {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $quotedTable = quote_identifier_for($driver, $table);
        $quotedColumn = quote_identifier_for($driver, $column);
        $statement = $pdo->prepare('SELECT * FROM ' . $quotedTable . ' WHERE ' . $quotedColumn . ' IN (' . $placeholders . ')');
        $statement->execute($values);
        $fetched = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($fetched as $row) {
            if (!is_array($row) || !array_key_exists($column, $row)) {
                continue;
            }
            $rows[(string) $row[$column]] = $row;
        }
    }

    return [
        'ok' => true,
        'table' => $table,
        'column' => $column,
        'columns' => $columns,
        'rows' => $rows,
        'count' => count($rows),
    ];
}

/**
 * @param list<string> $values
 * @return array{ok: bool, table: string, column: string, columns: array<string, mixed>, rows: array<string, array<string, mixed>>, count: int}
 */
function devdb_json_table_lookup_payload(string $root, string $table, string $column, array $values): array
{
    $schema = json_file(devdb_path($root) . '/schema.json', ['tables' => []]);
    $meta = $schema['tables'][$table] ?? null;
    if (!is_array($meta)) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $columns = is_array($meta['columns'] ?? null) ? $meta['columns'] : [];
    if ($columns !== [] && !isset($columns[$column])) {
        throw new RuntimeException('Lookup column "' . $column . '" was not found on table "' . $table . '".');
    }

    $wanted = array_fill_keys($values, true);
    $allRows = json_file(devdb_path($root) . '/data/' . safe_table_file($table) . '.json', []);
    $rows = [];
    foreach ($allRows as $row) {
        if (!is_array($row) || !array_key_exists($column, $row)) {
            continue;
        }
        $key = (string) $row[$column];
        if (!isset($wanted[$key])) {
            continue;
        }
        $rows[$key] = $row;
    }

    return [
        'ok' => true,
        'table' => $table,
        'column' => $column,
        'columns' => $columns,
        'rows' => $rows,
        'count' => count($rows),
    ];
}

function insert_table_row_payload(string $root, array $payload): array
{
    $table = trim((string) ($payload['table'] ?? ''));
    if ($table === '') {
        throw new RuntimeException('Table name is required.');
    }

    $values = is_array($payload['values'] ?? null) ? $payload['values'] : [];

    return match (engine($root)) {
        'mysql' => pdo_insert_table_row($root, 'mysql', $table, $values),
        'pgsql' => pdo_insert_table_row($root, 'pgsql', $table, $values),
        'sqlite' => pdo_insert_table_row($root, 'sqlite', $table, $values),
        'devdb-sqlite' => pdo_insert_table_row($root, 'sqlite', $table, $values, true),
        default => devdb_json_insert_table_row($root, $table, $values),
    };
}

function prepared_row_values(array $columns, array $values, bool $skipEmptyAutoPrimary = true): array
{
    $row = [];
    foreach ($columns as $name => $meta) {
        $name = (string) $name;
        if (!array_key_exists($name, $values)) {
            continue;
        }

        $value = $values[$name];
        $empty = $value === '';
        $auto = !empty($meta['auto_increment']) || (!empty($meta['primary']) && str_contains(strtolower((string) ($meta['type'] ?? '')), 'int'));
        if ($skipEmptyAutoPrimary && $auto && $empty) {
            continue;
        }

        $row[$name] = $empty ? null : $value;
    }

    return $row;
}

function pdo_insert_table_row(string $root, string $driver, string $table, array $values, bool $devdbSqlite = false): array
{
    $pdo = $devdbSqlite ? sqlite_pdo($root) : pdo_for_connection($root, $driver);
    $columns = $driver === 'sqlite' ? sqlite_columns($pdo, $table) : pdo_columns($pdo, $driver, $table);
    if ($columns === []) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $row = prepared_row_values($columns, $values);
    $quotedTable = $driver === 'sqlite' ? quote_identifier($table) : quote_identifier_for($driver, $table);

    if ($row === []) {
        $sql = $driver === 'mysql'
            ? 'INSERT INTO ' . $quotedTable . ' () VALUES ()'
            : 'INSERT INTO ' . $quotedTable . ' DEFAULT VALUES';
        $pdo->exec($sql);
    } else {
        $names = array_keys($row);
        $quote = static fn (string $name): string => $driver === 'sqlite' ? quote_identifier($name) : quote_identifier_for($driver, $name);
        $sql = 'INSERT INTO ' . $quotedTable
            . ' (' . implode(', ', array_map($quote, $names)) . ')'
            . ' VALUES (' . implode(', ', array_fill(0, count($names), '?')) . ')';
        $statement = $pdo->prepare($sql);
        $statement->execute(array_values($row));
    }

    return [
        'ok' => true,
        'table' => $table,
        'engine' => $devdbSqlite ? 'devdb-sqlite' : $driver,
        'inserted_id' => $pdo->lastInsertId() ?: null,
        'message' => 'Row was added to ' . $table . '.',
    ];
}

function devdb_json_insert_table_row(string $root, string $table, array $values): array
{
    $schema = json_file(devdb_path($root) . '/schema.json', ['tables' => []]);
    $meta = $schema['tables'][$table] ?? null;
    if (!is_array($meta)) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $columns = is_array($meta['columns'] ?? null) ? $meta['columns'] : [];
    $row = prepared_row_values($columns, $values, false);
    foreach ($columns as $name => $column) {
        $name = (string) $name;
        if (!array_key_exists($name, $row)) {
            $row[$name] = array_key_exists('default', $column) ? $column['default'] : null;
        }
    }

    $primary = (string) ($meta['primary_key'] ?? '');
    if ($primary !== '' && empty($row[$primary])) {
        $row[$primary] = devdb_json_next_id($root, $table);
    }

    $path = devdb_path($root) . '/data/' . safe_table_file($table) . '.json';
    $rows = locked_json_update($path, [], static function (array $rows) use ($row): array {
        $rows[] = $row;
        return $rows;
    });

    return [
        'ok' => true,
        'table' => $table,
        'engine' => 'devdb-json',
        'inserted_id' => $primary !== '' ? ($row[$primary] ?? null) : null,
        'row_count' => count($rows),
        'message' => 'Row was added to ' . $table . '.',
    ];
}

/**
 * @param array<string, mixed> $payload
 * @return array{ok: bool, table: string, engine: string, message: string}
 */
function update_table_row_payload(string $root, array $payload): array
{
    $table = trim((string) ($payload['table'] ?? ''));
    if ($table === '') {
        throw new RuntimeException('Table name is required.');
    }

    $key = $payload['key'] ?? null;
    if ($key === null || $key === '') {
        throw new RuntimeException('Primary key value is required to update a row.');
    }

    $values = is_array($payload['values'] ?? null) ? $payload['values'] : [];

    return match (engine($root)) {
        'mysql' => pdo_update_table_row($root, 'mysql', $table, $key, $values),
        'pgsql' => pdo_update_table_row($root, 'pgsql', $table, $key, $values),
        'sqlite' => pdo_update_table_row($root, 'sqlite', $table, $key, $values),
        'devdb-sqlite' => pdo_update_table_row($root, 'sqlite', $table, $key, $values, true),
        default => devdb_json_update_table_row($root, $table, $key, $values),
    };
}

/**
 * @param array<string, mixed> $values
 * @return array{ok: bool, table: string, engine: string, updated: int, message: string}
 */
function pdo_update_table_row(string $root, string $driver, string $table, mixed $key, array $values, bool $devdbSqlite = false): array
{
    $pdo = $devdbSqlite ? sqlite_pdo($root) : pdo_for_connection($root, $driver);
    $columns = $driver === 'sqlite' ? sqlite_columns($pdo, $table) : pdo_columns($pdo, $driver, $table);
    if ($columns === []) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $primary = sqlite_primary_key($columns);
    if ($primary === null || $primary === '') {
        throw new RuntimeException('This table has no primary key, so Inspector cannot update rows safely.');
    }

    $row = prepared_row_values($columns, $values, false);
    unset($row[$primary]);
    if ($row === []) {
        throw new RuntimeException('No column values were provided for update.');
    }

    $quote = static fn (string $name): string => $driver === 'sqlite' ? quote_identifier($name) : quote_identifier_for($driver, $name);
    $quotedTable = $quote($table);
    $assignments = [];
    $params = [];
    foreach ($row as $name => $value) {
        $assignments[] = $quote((string) $name) . ' = ?';
        $params[] = $value;
    }
    $params[] = $key;

    $statement = $pdo->prepare(
        'UPDATE ' . $quotedTable
        . ' SET ' . implode(', ', $assignments)
        . ' WHERE ' . $quote($primary) . ' = ?'
    );
    $statement->execute($params);

    return [
        'ok' => true,
        'table' => $table,
        'engine' => $devdbSqlite ? 'devdb-sqlite' : $driver,
        'updated' => $statement->rowCount(),
        'message' => 'Row was updated in ' . $table . '.',
    ];
}

/**
 * @param array<string, mixed> $values
 * @return array{ok: bool, table: string, engine: string, updated: int, message: string}
 */
function devdb_json_update_table_row(string $root, string $table, mixed $key, array $values): array
{
    $schema = json_file(devdb_path($root) . '/schema.json', ['tables' => []]);
    $meta = $schema['tables'][$table] ?? null;
    if (!is_array($meta)) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $primary = (string) ($meta['primary_key'] ?? '');
    if ($primary === '') {
        throw new RuntimeException('This DevDB JSON table has no primary key, so Inspector cannot update rows safely.');
    }

    $columns = is_array($meta['columns'] ?? null) ? $meta['columns'] : [];
    $row = prepared_row_values($columns, $values, false);
    unset($row[$primary]);
    if ($row === []) {
        throw new RuntimeException('No column values were provided for update.');
    }

    $updated = 0;
    $keyText = (string) $key;
    $path = devdb_path($root) . '/data/' . safe_table_file($table) . '.json';
    locked_json_update($path, [], static function (array $rows) use ($primary, $keyText, $row, &$updated): array {
        foreach ($rows as $index => $existing) {
            if (!is_array($existing)) {
                continue;
            }
            if ((string) ($existing[$primary] ?? '') !== $keyText) {
                continue;
            }
            $rows[$index] = array_merge($existing, $row);
            $rows[$index][$primary] = $existing[$primary];
            $updated = 1;
            break;
        }

        return $rows;
    });

    if ($updated === 0) {
        throw new RuntimeException('Row with primary key "' . $keyText . '" was not found.');
    }

    return [
        'ok' => true,
        'table' => $table,
        'engine' => 'devdb-json',
        'updated' => $updated,
        'message' => 'Row was updated in ' . $table . '.',
    ];
}

function delete_table_rows_payload(string $root, array $payload): array
{
    $table = trim((string) ($payload['table'] ?? ''));
    if ($table === '') {
        throw new RuntimeException('Table name is required.');
    }

    $keys = array_values(array_filter((array) ($payload['keys'] ?? []), static fn ($value): bool => $value !== null && $value !== ''));
    if ($keys === []) {
        throw new RuntimeException('Select at least one row to delete.');
    }

    return match (engine($root)) {
        'mysql' => pdo_delete_table_rows($root, 'mysql', $table, $keys),
        'pgsql' => pdo_delete_table_rows($root, 'pgsql', $table, $keys),
        'sqlite' => pdo_delete_table_rows($root, 'sqlite', $table, $keys),
        'devdb-sqlite' => pdo_delete_table_rows($root, 'sqlite', $table, $keys, true),
        default => devdb_json_delete_table_rows($root, $table, $keys),
    };
}

function pdo_delete_table_rows(string $root, string $driver, string $table, array $keys, bool $devdbSqlite = false): array
{
    $pdo = $devdbSqlite ? sqlite_pdo($root) : pdo_for_connection($root, $driver);
    $columns = $driver === 'sqlite' ? sqlite_columns($pdo, $table) : pdo_columns($pdo, $driver, $table);
    $primary = sqlite_primary_key($columns);

    if ($primary === null || $primary === '') {
        throw new RuntimeException('This table has no primary key, so Inspector cannot delete rows safely.');
    }

    $quotedTable = $driver === 'sqlite' ? quote_identifier($table) : quote_identifier_for($driver, $table);
    $quotedPrimary = $driver === 'sqlite' ? quote_identifier($primary) : quote_identifier_for($driver, $primary);
    $placeholders = implode(', ', array_fill(0, count($keys), '?'));
    $statement = $pdo->prepare('DELETE FROM ' . $quotedTable . ' WHERE ' . $quotedPrimary . ' IN (' . $placeholders . ')');
    $statement->execute($keys);

    return [
        'ok' => true,
        'table' => $table,
        'engine' => $devdbSqlite ? 'devdb-sqlite' : $driver,
        'deleted' => $statement->rowCount(),
        'message' => $statement->rowCount() . ' row(s) deleted from ' . $table . '.',
    ];
}

function devdb_json_delete_table_rows(string $root, string $table, array $keys): array
{
    $schema = json_file(devdb_path($root) . '/schema.json', ['tables' => []]);
    $meta = $schema['tables'][$table] ?? null;
    if (!is_array($meta)) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $primary = (string) ($meta['primary_key'] ?? '');
    if ($primary === '') {
        throw new RuntimeException('This DevDB JSON table has no primary key, so Inspector cannot delete rows safely.');
    }

    $keyMap = array_flip(array_map('strval', $keys));
    $deleted = 0;
    $path = devdb_path($root) . '/data/' . safe_table_file($table) . '.json';
    $rows = locked_json_update($path, [], static function (array $rows) use ($primary, $keyMap, &$deleted): array {
        return array_values(array_filter($rows, static function ($row) use ($primary, $keyMap, &$deleted): bool {
            if (!is_array($row)) {
                return true;
            }

            $key = (string) ($row[$primary] ?? '');
            if ($key !== '' && isset($keyMap[$key])) {
                $deleted++;
                return false;
            }

            return true;
        }));
    });

    return [
        'ok' => true,
        'table' => $table,
        'engine' => 'devdb-json',
        'deleted' => $deleted,
        'row_count' => count($rows),
        'message' => $deleted . ' row(s) deleted from ' . $table . '.',
    ];
}

/**
 * @param array<string, mixed> $payload
 * @return array{ok: bool, table: string, engine: string, deleted?: int, message: string}
 */
function empty_table_payload(string $root, array $payload): array
{
    $tables = schema_table_names_from_payload($payload);
    if ($tables === []) {
        throw new RuntimeException('Table name is required.');
    }

    $results = [];
    foreach ($tables as $table) {
        $results[] = match (engine($root)) {
            'mysql' => pdo_empty_table($root, 'mysql', $table),
            'pgsql' => pdo_empty_table($root, 'pgsql', $table),
            'sqlite' => pdo_empty_table($root, 'sqlite', $table),
            'devdb-sqlite' => pdo_empty_table($root, 'sqlite', $table, true),
            default => devdb_json_empty_table($root, $table),
        };
    }

    $count = count($tables);

    return [
        'ok' => true,
        'table' => $tables[0],
        'tables' => $tables,
        'results' => $results,
        'engine' => engine($root),
        'message' => $count === 1 ? 'Table ' . $tables[0] . ' was emptied.' : $count . ' tables were emptied.',
    ];
}

function pdo_empty_table(string $root, string $driver, string $table, bool $devdbSqlite = false): array
{
    $pdo = $devdbSqlite ? sqlite_pdo($root) : pdo_for_connection($root, $driver);
    $columns = $driver === 'sqlite' ? sqlite_columns($pdo, $table) : pdo_columns($pdo, $driver, $table);
    if ($columns === []) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $quotedTable = $driver === 'sqlite' ? quote_identifier($table) : quote_identifier_for($driver, $table);
    $deleted = (int) $pdo->exec('DELETE FROM ' . $quotedTable);

    if ($driver === 'sqlite') {
        try {
            $sequence = $pdo->prepare('DELETE FROM sqlite_sequence WHERE name = ?');
            $sequence->execute([$table]);
        } catch (Throwable) {
            // sqlite_sequence only exists when AUTOINCREMENT was used.
        }
    } elseif ($driver === 'mysql') {
        try {
            $pdo->exec('ALTER TABLE ' . $quotedTable . ' AUTO_INCREMENT = 1');
        } catch (Throwable) {
            // Ignore when the table has no auto-increment column.
        }
    } elseif ($driver === 'pgsql') {
        foreach ($columns as $name => $meta) {
            if (empty($meta['auto_increment']) && empty($meta['primary'])) {
                continue;
            }
            $type = strtolower((string) ($meta['type'] ?? ''));
            if (!str_contains($type, 'serial') && !str_contains($type, 'identity') && empty($meta['auto_increment'])) {
                continue;
            }
            try {
                $pdo->exec('ALTER SEQUENCE IF EXISTS ' . quote_identifier_for($driver, $table . '_' . $name . '_seq') . ' RESTART WITH 1');
            } catch (Throwable) {
                // Sequence naming varies; clearing rows is enough.
            }
            break;
        }
    }

    return [
        'ok' => true,
        'table' => $table,
        'engine' => $devdbSqlite ? 'devdb-sqlite' : $driver,
        'deleted' => $deleted,
        'message' => 'Table ' . $table . ' was emptied.',
    ];
}

function devdb_json_empty_table(string $root, string $table): array
{
    $schema = json_file(devdb_path($root) . '/schema.json', ['tables' => []]);
    if (!is_array($schema['tables'][$table] ?? null)) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $path = devdb_path($root) . '/data/' . safe_table_file($table) . '.json';
    $previous = json_file($path, []);
    $deleted = is_array($previous) ? count($previous) : 0;
    locked_json_update($path, [], static fn (): array => []);

    $sequencesPath = devdb_path($root) . '/meta/sequences.json';
    if (is_file($sequencesPath)) {
        locked_json_update($sequencesPath, [], static function (array $sequences) use ($table): array {
            unset($sequences[$table]);
            return $sequences;
        });
    }

    return [
        'ok' => true,
        'table' => $table,
        'engine' => 'devdb-json',
        'deleted' => $deleted,
        'row_count' => 0,
        'message' => 'Table ' . $table . ' was emptied.',
    ];
}

/**
 * @param array<string, mixed> $payload
 * @return array{ok: bool, table: string, engine: string, message: string}
 */
function drop_table_payload(string $root, array $payload): array
{
    $tables = schema_table_names_from_payload($payload);
    if ($tables === []) {
        throw new RuntimeException('Table name is required.');
    }

    $results = [];
    foreach ($tables as $table) {
        $results[] = match (engine($root)) {
            'mysql' => pdo_drop_table($root, 'mysql', $table),
            'pgsql' => pdo_drop_table($root, 'pgsql', $table),
            'sqlite' => pdo_drop_table($root, 'sqlite', $table),
            'devdb-sqlite' => pdo_drop_table($root, 'sqlite', $table, true),
            default => devdb_json_drop_table($root, $table),
        };
    }

    $count = count($tables);

    return [
        'ok' => true,
        'table' => $tables[0],
        'tables' => $tables,
        'results' => $results,
        'engine' => engine($root),
        'message' => $count === 1 ? 'Table ' . $tables[0] . ' was dropped.' : $count . ' tables were dropped.',
    ];
}

/**
 * @param array<string, mixed> $payload
 * @return list<string>
 */
function schema_table_names_from_payload(array $payload): array
{
    $tables = [];
    if (is_array($payload['tables'] ?? null)) {
        foreach ($payload['tables'] as $table) {
            $name = trim((string) $table);
            if ($name !== '') {
                $tables[] = $name;
            }
        }
    }

    $single = trim((string) ($payload['table'] ?? ''));
    if ($single !== '') {
        $tables[] = $single;
    }

    return array_values(array_unique($tables));
}

function pdo_drop_table(string $root, string $driver, string $table, bool $devdbSqlite = false): array
{
    $pdo = $devdbSqlite ? sqlite_pdo($root) : pdo_for_connection($root, $driver);
    $columns = $driver === 'sqlite' ? sqlite_columns($pdo, $table) : pdo_columns($pdo, $driver, $table);
    if ($columns === []) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $quotedTable = $driver === 'sqlite' ? quote_identifier($table) : quote_identifier_for($driver, $table);
    if ($driver === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            $pdo->exec('DROP TABLE IF EXISTS ' . $quotedTable);
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    } elseif ($driver === 'pgsql') {
        $pdo->exec('DROP TABLE IF EXISTS ' . $quotedTable . ' CASCADE');
    } else {
        $pdo->exec('DROP TABLE IF EXISTS ' . $quotedTable);
    }

    return [
        'ok' => true,
        'table' => $table,
        'engine' => $devdbSqlite ? 'devdb-sqlite' : $driver,
        'message' => 'Table ' . $table . ' was dropped.',
    ];
}

function devdb_json_drop_table(string $root, string $table): array
{
    $schemaPath = devdb_path($root) . '/schema.json';
    $schema = json_file($schemaPath, ['tables' => []]);
    if (!is_array($schema['tables'][$table] ?? null)) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    locked_json_update($schemaPath, ['tables' => []], static function (array $schema) use ($table): array {
        if (!isset($schema['tables']) || !is_array($schema['tables'])) {
            $schema['tables'] = [];
        }
        unset($schema['tables'][$table]);
        return $schema;
    });

    $dataPath = devdb_path($root) . '/data/' . safe_table_file($table) . '.json';
    if (is_file($dataPath)) {
        @unlink($dataPath);
    }

    $sequencesPath = devdb_path($root) . '/meta/sequences.json';
    if (is_file($sequencesPath)) {
        locked_json_update($sequencesPath, [], static function (array $sequences) use ($table): array {
            unset($sequences[$table]);
            return $sequences;
        });
    }

    return [
        'ok' => true,
        'table' => $table,
        'engine' => 'devdb-json',
        'message' => 'Table ' . $table . ' was dropped.',
    ];
}

/**
 * @param array<string, mixed> $payload
 * @return array<string, mixed>
 */
function create_table_payload(string $root, array $payload): array
{
    $schema = schema_definition_from_payload($root, $payload);
    $preview = schema_migration_code($root, $schema);
    $created = null;

    if (!empty($payload['create_in_database']) || !array_key_exists('create_in_database', $payload)) {
        $created = schema_create_table_in_database($root, $schema);
    }

    $saved = null;
    if (!empty($payload['save_migration'])) {
        $saved = schema_write_migration_file($root, $schema, $preview);
    }

    return [
        'ok' => true,
        'table' => $schema['logical_table'],
        'physical_table' => $schema['physical_table'],
        'engine' => engine($root),
        'created' => $created,
        'migration' => $preview,
        'saved_migration' => $saved,
        'message' => 'Table ' . $schema['physical_table'] . ' is ready.',
    ];
}

/**
 * @param array<string, mixed> $payload
 * @return array<string, mixed>
 */
function schema_migration_preview_payload(string $root, array $payload): array
{
    $schema = schema_definition_from_payload($root, $payload);
    $preview = schema_migration_code($root, $schema);

    return [
        'ok' => true,
        'table' => $schema['logical_table'],
        'physical_table' => $schema['physical_table'],
        'migration' => $preview,
        'message' => 'Migration preview generated.',
    ];
}

/**
 * @param array<string, mixed> $payload
 * @return array<string, mixed>
 */
function create_migration_payload(string $root, array $payload): array
{
    $schema = schema_definition_from_payload($root, $payload);
    $preview = schema_migration_code($root, $schema);
    $saved = schema_write_migration_file($root, $schema, $preview);
    $created = null;

    if (!empty($payload['create_in_database'])) {
        $created = schema_create_table_in_database($root, $schema);
    }

    return [
        'ok' => true,
        'table' => $schema['logical_table'],
        'physical_table' => $schema['physical_table'],
        'engine' => engine($root),
        'created' => $created,
        'migration' => $preview,
        'saved_migration' => $saved,
        'message' => 'Migration file was created.',
    ];
}

/**
 * @param array<string, mixed> $payload
 * @return array<string, mixed>
 */
function delete_migration_payload(string $root, array $payload): array
{
    $path = trim((string) ($payload['path'] ?? $payload['absolute_path'] ?? ''));
    $name = trim((string) ($payload['name'] ?? $payload['file'] ?? ''));

    $file = null;
    foreach (migration_files_payload($root) as $candidate) {
        $absolute = (string) ($candidate['absolute_path'] ?? '');
        $relative = (string) ($candidate['path'] ?? '');
        $migration = (string) ($candidate['migration'] ?? pathinfo((string) ($candidate['name'] ?? ''), PATHINFO_FILENAME));
        $basename = (string) ($candidate['name'] ?? '');

        if ($path !== '' && ($absolute === normalize_path($path) || $relative === $path || basename($absolute) === basename($path))) {
            $file = $candidate;
            break;
        }
        if ($name !== '' && (migration_key($migration) === migration_key($name) || $basename === $name || $basename === $name . '.php')) {
            $file = $candidate;
            break;
        }
    }

    if ($file === null) {
        throw new RuntimeException('Migration file was not found.');
    }

    if (($file['scope'] ?? 'app') !== 'app') {
        throw new RuntimeException('Only app migration files can be deleted from Inspector.');
    }

    $absolute = (string) ($file['absolute_path'] ?? '');
    if ($absolute === '' || !is_file($absolute)) {
        throw new RuntimeException('Migration file path is invalid.');
    }

    $allowed = false;
    foreach (migration_sources($root) as $source) {
        if (($source['scope'] ?? '') !== 'app') {
            continue;
        }
        $dir = normalize_path((string) ($source['path'] ?? ''));
        if ($dir !== '' && str_starts_with(normalize_path($absolute), $dir . '/')) {
            $allowed = true;
            break;
        }
    }
    if (!$allowed) {
        throw new RuntimeException('Migration file is outside the app migrations directory.');
    }

    if (!@unlink($absolute)) {
        throw new RuntimeException('Unable to delete migration file.');
    }

    return [
        'ok' => true,
        'name' => (string) ($file['migration'] ?? pathinfo($absolute, PATHINFO_FILENAME)),
        'file' => (string) ($file['name'] ?? basename($absolute)),
        'path' => (string) ($file['path'] ?? $absolute),
        'message' => 'Migration file was deleted.',
    ];
}

/**
 * @param array<string, mixed> $payload
 * @return array{logical_table: string, physical_table: string, package: string, namespace: string, timestamps: bool, soft_deletes: bool, columns: list<array<string, mixed>>}
 */
function schema_definition_from_payload(string $root, array $payload): array
{
    $logical = schema_logical_table_name((string) ($payload['table'] ?? ''));
    if ($logical === '') {
        throw new RuntimeException('Table name is required.');
    }

    $package = inspector_app_package($root) ?? basename($root) ?: 'app';
    $columns = schema_normalize_columns(is_array($payload['columns'] ?? null) ? $payload['columns'] : []);
    $timestamps = array_key_exists('timestamps', $payload) ? (bool) $payload['timestamps'] : true;
    $softDeletes = !empty($payload['soft_deletes']);

    if ($columns === []) {
        $columns = [
            ['name' => 'id', 'type' => 'id', 'nullable' => false, 'unique' => false, 'index' => false, 'default' => null, 'length' => null, 'references' => null],
        ];
    }

    $hasId = false;
    foreach ($columns as $column) {
        if (($column['type'] ?? '') === 'id' || (($column['name'] ?? '') === 'id' && ($column['type'] ?? '') === 'bigIncrements')) {
            $hasId = true;
            break;
        }
    }
    if (!$hasId) {
        array_unshift($columns, ['name' => 'id', 'type' => 'id', 'nullable' => false, 'unique' => false, 'index' => false, 'default' => null, 'length' => null, 'references' => null]);
    }

    return [
        'logical_table' => $logical,
        'physical_table' => migration_physical_table_name($root, $logical, $package),
        'package' => $package,
        'namespace' => $package === 'platform'
            ? 'Pinoox\\Database\\migrations'
            : 'App\\' . $package . '\\database\\migrations',
        'timestamps' => $timestamps,
        'soft_deletes' => $softDeletes,
        'columns' => $columns,
    ];
}

/**
 * @param list<mixed> $columns
 * @return list<array<string, mixed>>
 */
function schema_normalize_columns(array $columns): array
{
    $normalized = [];
    $allowed = ['id', 'bigIncrements', 'string', 'text', 'mediumText', 'longText', 'integer', 'bigInteger', 'unsignedBigInteger', 'boolean', 'decimal', 'float', 'double', 'date', 'dateTime', 'timestamp', 'json', 'uuid', 'foreignId'];

    foreach ($columns as $column) {
        if (!is_array($column)) {
            continue;
        }
        $type = (string) ($column['type'] ?? 'string');
        if (!in_array($type, $allowed, true)) {
            $type = 'string';
        }
        $name = trim((string) ($column['name'] ?? ''));
        if ($type === 'id') {
            $name = $name !== '' ? $name : 'id';
        }
        if ($name === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            continue;
        }
        $length = $column['length'] ?? null;
        $length = is_numeric($length) ? (int) $length : null;
        $normalized[] = [
            'name' => $name,
            'type' => $type,
            'nullable' => !empty($column['nullable']),
            'unique' => !empty($column['unique']),
            'index' => !empty($column['index']),
            'default' => array_key_exists('default', $column) && $column['default'] !== '' ? $column['default'] : null,
            'length' => $length,
            'precision' => is_numeric($column['precision'] ?? null) ? (int) $column['precision'] : null,
            'scale' => is_numeric($column['scale'] ?? null) ? (int) $column['scale'] : null,
            'references' => trim((string) ($column['references'] ?? '')) ?: null,
        ];
    }

    return $normalized;
}

function schema_logical_table_name(string $name): string
{
    $name = strtolower(trim((string) preg_replace('/[^A-Za-z0-9_]+/', '_', $name)));
    $name = trim($name, '_');
    if (str_starts_with($name, 'create_')) {
        $name = substr($name, 7);
    }
    if (str_ends_with($name, '_table')) {
        $name = substr($name, 0, -6);
    }

    return trim($name, '_');
}

/**
 * @param array<string, mixed> $schema
 * @return array{code: string, filename: string, classname: string, table: string}
 */
function schema_migration_code(string $root, array $schema): array
{
    $logical = (string) $schema['logical_table'];
    $filename = date('Y_m_d_His') . '_create_' . $logical . '_table.php';
    $lines = schema_blueprint_php_lines($schema);
    $blueprint = implode("\n", array_map(static fn (string $line): string => '            ' . $line, $lines));
    $copyright = schema_copyright_block($root);
    $namespace = (string) $schema['namespace'];

    $code = <<<PHP
<?php
{$copyright}

namespace {$namespace};

use Illuminate\Database\Schema\Blueprint;
use Pinoox\Component\Migration\MigrationBase;

return new class extends MigrationBase
{
	/**
	 * Run the migrations.
	 */
    public function up()
    {
        \$this->schema->create(\$this->table('{$logical}'), function (Blueprint \$table) {
{$blueprint}
        });
    }

	/**
	 * Reverse the migrations.
	 */
	public function down(): void
	{
		\$this->schema->dropIfExists(\$this->table('{$logical}'));
	}
};

PHP;

    return [
        'code' => $code,
        'filename' => $filename,
        'classname' => pathinfo($filename, PATHINFO_FILENAME),
        'table' => $logical,
    ];
}

/**
 * @param array<string, mixed> $schema
 * @return list<string>
 */
function schema_blueprint_php_lines(array $schema): array
{
    $lines = [];
    foreach ($schema['columns'] as $column) {
        $name = (string) $column['name'];
        $type = (string) $column['type'];
        $line = match ($type) {
            'id' => $name === 'id' ? '$table->id();' : '$table->id(\'' . $name . '\');',
            'bigIncrements' => '$table->bigIncrements(\'' . $name . '\');',
            'string' => '$table->string(\'' . $name . '\'' . (!empty($column['length']) ? ', ' . (int) $column['length'] : '') . ')',
            'text' => '$table->text(\'' . $name . '\')',
            'mediumText' => '$table->mediumText(\'' . $name . '\')',
            'longText' => '$table->longText(\'' . $name . '\')',
            'integer' => '$table->integer(\'' . $name . '\')',
            'bigInteger' => '$table->bigInteger(\'' . $name . '\')',
            'unsignedBigInteger' => '$table->unsignedBigInteger(\'' . $name . '\')',
            'boolean' => '$table->boolean(\'' . $name . '\')',
            'decimal' => '$table->decimal(\'' . $name . '\', ' . (int) ($column['precision'] ?: 8) . ', ' . (int) ($column['scale'] ?: 2) . ')',
            'float' => '$table->float(\'' . $name . '\')',
            'double' => '$table->double(\'' . $name . '\')',
            'date' => '$table->date(\'' . $name . '\')',
            'dateTime' => '$table->dateTime(\'' . $name . '\')',
            'timestamp' => '$table->timestamp(\'' . $name . '\')',
            'json' => '$table->json(\'' . $name . '\')',
            'uuid' => '$table->uuid(\'' . $name . '\')',
            'foreignId' => '$table->foreignId(\'' . $name . '\')',
            default => '$table->string(\'' . $name . '\')',
        };

        if (in_array($type, ['id', 'bigIncrements'], true)) {
            $lines[] = $line;
            continue;
        }

        if ($type === 'foreignId') {
            $ref = (string) ($column['references'] ?? '');
            if ($ref !== '') {
                $line .= '->constrained(\'' . $ref . '\')';
            } else {
                $line .= '->constrained()';
            }
            if (!empty($column['nullable'])) {
                $line .= '->nullable()';
            }
            $lines[] = $line . ';';
            continue;
        }

        if (!empty($column['nullable'])) {
            $line .= '->nullable()';
        }
        if (!empty($column['unique'])) {
            $line .= '->unique()';
        } elseif (!empty($column['index'])) {
            $line .= '->index()';
        }
        if ($column['default'] !== null) {
            $default = $column['default'];
            if (is_bool($default)) {
                $line .= '->default(' . ($default ? 'true' : 'false') . ')';
            } elseif (is_numeric($default) && !is_string($default)) {
                $line .= '->default(' . $default . ')';
            } elseif (is_numeric($default) && preg_match('/^-?\d+(\.\d+)?$/', (string) $default)) {
                $line .= '->default(' . $default . ')';
            } else {
                $line .= '->default(\'' . addslashes((string) $default) . '\')';
            }
        }
        $lines[] = $line . ';';
    }

    if (!empty($schema['timestamps'])) {
        $lines[] = '$table->timestamps();';
    }
    if (!empty($schema['soft_deletes'])) {
        $lines[] = '$table->softDeletes();';
    }

    return $lines;
}

function schema_copyright_block(string $root): string
{
    $pincore = resolve_pincore_path($root);
    $stub = $pincore !== null ? $pincore . '/stubs/copyright.stub' : '';
    if ($stub !== '' && is_file($stub)) {
        $content = trim((string) file_get_contents($stub));
        if ($content !== '') {
            return $content;
        }
    }

    return <<<'TXT'
/**
 * @author   Pinoox
 * @link https://www.pinoox.com
 * @license  https://opensource.org/licenses/MIT MIT License
 */
TXT;
}

/**
 * @param array<string, mixed> $schema
 * @param array{code: string, filename: string, classname: string, table: string} $preview
 * @return array{ok: bool, path: string, absolute_path: string, filename: string}
 */
function schema_write_migration_file(string $root, array $schema, array $preview): array
{
    $dir = schema_app_migrations_dir($root);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Unable to create migrations directory: ' . $dir);
    }

    $filename = (string) $preview['filename'];
    $absolute = normalize_path($dir . '/' . $filename);
    if (is_file($absolute)) {
        throw new RuntimeException('Migration file already exists: ' . $filename);
    }

    if (file_put_contents($absolute, $preview['code']) === false) {
        throw new RuntimeException('Unable to write migration file.');
    }

    $relative = ltrim(str_replace(normalize_path($root), '', $absolute), '/');

    return [
        'ok' => true,
        'path' => $relative,
        'absolute_path' => $absolute,
        'filename' => $filename,
    ];
}

function schema_app_migrations_dir(string $root): string
{
    foreach (['/database/migrations', '/Database/migrations', '/migrations'] as $suffix) {
        $path = normalize_path($root . $suffix);
        if (is_dir($path)) {
            return $path;
        }
    }

    return normalize_path($root . '/database/migrations');
}

/**
 * @param array<string, mixed> $schema
 * @return array{ok: bool, table: string, engine: string, message: string}
 */
function schema_create_table_in_database(string $root, array $schema): array
{
    $physical = (string) $schema['physical_table'];
    $existing = safe_tables_payload($root)['tables'] ?? [];
    foreach ($existing as $table) {
        if (($table['name'] ?? '') === $physical) {
            throw new RuntimeException('Table "' . $physical . '" already exists.');
        }
    }

    return match (engine($root)) {
        'mysql' => pdo_create_table_from_schema($root, 'mysql', $schema),
        'pgsql' => pdo_create_table_from_schema($root, 'pgsql', $schema),
        'sqlite' => pdo_create_table_from_schema($root, 'sqlite', $schema),
        'devdb-sqlite' => pdo_create_table_from_schema($root, 'sqlite', $schema, true),
        default => devdb_json_create_table_from_schema($root, $schema),
    };
}

/**
 * @param array<string, mixed> $schema
 * @return array{ok: bool, table: string, engine: string, message: string}
 */
function pdo_create_table_from_schema(string $root, string $driver, array $schema, bool $devdbSqlite = false): array
{
    $pdo = $devdbSqlite ? sqlite_pdo($root) : pdo_for_connection($root, $driver);
    $sql = schema_create_table_sql($root, $driver, $schema);
    $pdo->exec($sql);

    return [
        'ok' => true,
        'table' => (string) $schema['physical_table'],
        'engine' => $devdbSqlite ? 'devdb-sqlite' : $driver,
        'message' => 'Table ' . $schema['physical_table'] . ' was created.',
    ];
}

/**
 * @param array<string, mixed> $schema
 */
function schema_create_table_sql(string $root, string $driver, array $schema): string
{
    $table = (string) $schema['physical_table'];
    $quotedTable = $driver === 'sqlite' ? quote_identifier($table) : quote_identifier_for($driver, $table);
    $parts = [];
    $primary = null;

    foreach ($schema['columns'] as $column) {
        $parts[] = schema_column_sql($driver, $column, $primary);
    }

    if (!empty($schema['timestamps'])) {
        $parts[] = schema_timestamp_columns_sql($driver);
    }
    if (!empty($schema['soft_deletes'])) {
        $parts[] = schema_soft_delete_column_sql($driver);
    }

    if ($primary !== null && $driver !== 'sqlite') {
        $parts[] = 'PRIMARY KEY (' . quote_identifier_for($driver, $primary) . ')';
    }

    foreach ($schema['columns'] as $column) {
        if (($column['type'] ?? '') !== 'foreignId') {
            continue;
        }
        $ref = schema_logical_table_name((string) ($column['references'] ?? preg_replace('/_id$/', '', (string) $column['name'])));
        if ($ref === '') {
            continue;
        }
        $refTable = migration_physical_table_name($root, $ref, (string) ($schema['package'] ?? 'app')) ?: $ref;
        $quoteCol = static fn (string $value): string => $driver === 'sqlite' ? quote_identifier($value) : quote_identifier_for($driver, $value);
        $parts[] = 'FOREIGN KEY (' . $quoteCol((string) $column['name']) . ') REFERENCES '
            . $quoteCol($refTable)
            . ' (' . $quoteCol('id') . ')';
    }

    $body = implode(",\n  ", array_filter($parts));

    return "CREATE TABLE {$quotedTable} (\n  {$body}\n)";
}

/**
 * @param array<string, mixed> $column
 */
function schema_column_sql(string $driver, array $column, ?string &$primary): string
{
    $name = (string) $column['name'];
    $quoted = $driver === 'sqlite' ? quote_identifier($name) : quote_identifier_for($driver, $name);
    $type = (string) $column['type'];
    $nullable = !empty($column['nullable']);
    $unique = !empty($column['unique']);
    $default = $column['default'] ?? null;

    if ($type === 'id' || $type === 'bigIncrements') {
        $primary = $name;
        return match ($driver) {
            'mysql' => $quoted . ' BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
            'pgsql' => $quoted . ' BIGSERIAL NOT NULL',
            default => $quoted . ' INTEGER PRIMARY KEY AUTOINCREMENT',
        };
    }

    $sqlType = match ($type) {
        'string' => $driver === 'pgsql'
            ? 'VARCHAR(' . (int) ($column['length'] ?: 255) . ')'
            : ($driver === 'sqlite' ? 'TEXT' : 'VARCHAR(' . (int) ($column['length'] ?: 255) . ')'),
        'text', 'mediumText', 'longText' => $driver === 'mysql' && $type !== 'text' ? strtoupper($type === 'mediumText' ? 'MEDIUMTEXT' : 'LONGTEXT') : 'TEXT',
        'integer' => $driver === 'pgsql' ? 'INTEGER' : ($driver === 'sqlite' ? 'INTEGER' : 'INT'),
        'bigInteger', 'unsignedBigInteger', 'foreignId' => $driver === 'mysql'
            ? ($type === 'unsignedBigInteger' || $type === 'foreignId' ? 'BIGINT UNSIGNED' : 'BIGINT')
            : ($driver === 'pgsql' ? 'BIGINT' : 'INTEGER'),
        'boolean' => $driver === 'pgsql' ? 'BOOLEAN' : ($driver === 'sqlite' ? 'INTEGER' : 'TINYINT(1)'),
        'decimal' => 'DECIMAL(' . (int) ($column['precision'] ?: 8) . ',' . (int) ($column['scale'] ?: 2) . ')',
        'float' => 'FLOAT',
        'double' => 'DOUBLE PRECISION',
        'date' => 'DATE',
        'dateTime' => $driver === 'pgsql' ? 'TIMESTAMP WITHOUT TIME ZONE' : 'DATETIME',
        'timestamp' => $driver === 'pgsql' ? 'TIMESTAMP WITHOUT TIME ZONE' : 'TIMESTAMP',
        'json' => $driver === 'mysql' ? 'JSON' : 'TEXT',
        'uuid' => $driver === 'pgsql' ? 'UUID' : 'CHAR(36)',
        default => 'TEXT',
    };

    $sql = $quoted . ' ' . $sqlType;
    $sql .= $nullable ? ' NULL' : ' NOT NULL';

    if ($default !== null) {
        if (is_bool($default) || $default === 'true' || $default === 'false') {
            $bool = $default === true || $default === 'true';
            $sql .= ' DEFAULT ' . ($driver === 'pgsql' ? ($bool ? 'TRUE' : 'FALSE') : ($bool ? '1' : '0'));
        } elseif (is_numeric($default)) {
            $sql .= ' DEFAULT ' . $default;
        } else {
            $sql .= " DEFAULT '" . str_replace("'", "''", (string) $default) . "'";
        }
    }

    if ($unique) {
        $sql .= ' UNIQUE';
    }

    return $sql;
}

function schema_timestamp_columns_sql(string $driver): string
{
    if ($driver === 'sqlite') {
        return '"created_at" TEXT NULL, "updated_at" TEXT NULL';
    }
    if ($driver === 'pgsql') {
        return '"created_at" TIMESTAMP WITHOUT TIME ZONE NULL, "updated_at" TIMESTAMP WITHOUT TIME ZONE NULL';
    }

    return '`created_at` TIMESTAMP NULL, `updated_at` TIMESTAMP NULL';
}

function schema_soft_delete_column_sql(string $driver): string
{
    if ($driver === 'sqlite') {
        return '"deleted_at" TEXT NULL';
    }
    if ($driver === 'pgsql') {
        return '"deleted_at" TIMESTAMP WITHOUT TIME ZONE NULL';
    }

    return '`deleted_at` TIMESTAMP NULL';
}

/**
 * @param array<string, mixed> $schema
 * @return array{ok: bool, table: string, engine: string, message: string}
 */
function devdb_json_create_table_from_schema(string $root, array $schema): array
{
    $table = (string) $schema['physical_table'];
    $columns = [];
    $primary = null;
    $foreignKeys = [];

    foreach ($schema['columns'] as $column) {
        $name = (string) $column['name'];
        $type = (string) $column['type'];
        $columns[$name] = [
            'type' => schema_devdb_column_type($type, $column),
            'nullable' => in_array($type, ['id', 'bigIncrements'], true) ? false : !empty($column['nullable']),
            'primary' => in_array($type, ['id', 'bigIncrements'], true),
            'auto_increment' => in_array($type, ['id', 'bigIncrements'], true),
            'default' => $column['default'] ?? null,
        ];
        if (in_array($type, ['id', 'bigIncrements'], true)) {
            $primary = $name;
            $columns[$name]['nullable'] = false;
        }
        if ($type === 'foreignId') {
            $ref = schema_logical_table_name((string) ($column['references'] ?? preg_replace('/_id$/', '', $name)));
            if ($ref !== '') {
                $foreignKeys[] = [
                    'column' => $name,
                    'references_table' => $ref,
                    'references_column' => 'id',
                ];
            }
        }
    }

    if (!empty($schema['timestamps'])) {
        $columns['created_at'] = ['type' => 'timestamp', 'nullable' => true, 'primary' => false, 'default' => null];
        $columns['updated_at'] = ['type' => 'timestamp', 'nullable' => true, 'primary' => false, 'default' => null];
    }
    if (!empty($schema['soft_deletes'])) {
        $columns['deleted_at'] = ['type' => 'timestamp', 'nullable' => true, 'primary' => false, 'default' => null];
    }

    $schemaPath = devdb_path($root) . '/schema.json';
    locked_json_update($schemaPath, ['tables' => []], static function (array $data) use ($table, $columns, $primary, $foreignKeys): array {
        if (!isset($data['tables']) || !is_array($data['tables'])) {
            $data['tables'] = [];
        }
        $data['tables'][$table] = [
            'columns' => $columns,
            'primary_key' => $primary,
            'indexes' => [],
            'foreign_keys' => $foreignKeys,
        ];
        return $data;
    });

    $dataPath = devdb_path($root) . '/data/' . safe_table_file($table) . '.json';
    if (!is_file($dataPath)) {
        locked_json_update($dataPath, [], static fn (): array => []);
    }

    return [
        'ok' => true,
        'table' => $table,
        'engine' => 'devdb-json',
        'message' => 'Table ' . $table . ' was created.',
    ];
}

/**
 * @param array<string, mixed> $column
 */
function schema_devdb_column_type(string $type, array $column): string
{
    return match ($type) {
        'id', 'bigIncrements', 'bigInteger', 'unsignedBigInteger', 'foreignId' => 'bigint',
        'integer' => 'integer',
        'string' => 'string(' . (int) ($column['length'] ?: 255) . ')',
        'text', 'mediumText', 'longText' => 'text',
        'boolean' => 'boolean',
        'decimal' => 'decimal',
        'float', 'double' => 'float',
        'date' => 'date',
        'dateTime' => 'datetime',
        'timestamp' => 'timestamp',
        'json' => 'json',
        'uuid' => 'uuid',
        default => 'string',
    };
}

function raw_query_payload(string $root, array $payload): array
{
    $sql = trim((string) ($payload['sql'] ?? ''));
    if ($sql === '') {
        throw new RuntimeException('SQL query is required.');
    }

    if (engine($root) === 'devdb-json') {
        return devdb_json_raw_query_payload($root, $sql, is_array($payload['bindings'] ?? null) ? $payload['bindings'] : []);
    }

    $engine = engine($root);
    $driver = $engine === 'devdb-sqlite' ? 'sqlite' : $engine;
    if (!in_array($driver, ['mysql', 'pgsql', 'sqlite'], true)) {
        throw new RuntimeException('Raw SQL is not available for this connection.');
    }

    $pdo = $engine === 'devdb-sqlite' ? sqlite_pdo($root) : pdo_for_connection($root, $driver);
    $started = microtime(true);
    $statement = $pdo->prepare($sql);
    $statement->execute();
    $elapsed = round((microtime(true) - $started) * 1000, 2);
    $isSelect = preg_match('/^\s*(select|pragma|show|describe|explain)\b/i', $sql) === 1;
    $rows = $isSelect ? $statement->fetchAll() : [];

    return [
        'ok' => true,
        'engine' => $engine,
        'type' => $isSelect ? 'read' : 'write',
        'rows' => $rows,
        'affected' => $isSelect ? null : $statement->rowCount(),
        'elapsed_ms' => $elapsed,
        'message' => $isSelect
            ? 'Raw SQL returned ' . count($rows) . ' row(s).'
            : 'Raw SQL executed. Affected rows: ' . $statement->rowCount() . '.',
    ];
}

function devdb_json_raw_query_payload(string $root, string $sql, array $bindings = []): array
{
    if (!raw_sql_supported($root)) {
        throw new RuntimeException('Raw SQL for DevDB JSON requires pinoox/devdb. Install it with composer require --dev pinoox/devdb.');
    }

    if (class_exists(\Pinoox\DevDB\DevDatabase::class)) {
        $database = \Pinoox\DevDB\DevDatabase::open(devdb_path($root));
        $started = microtime(true);
        $isRead = preg_match('/^\s*(select|show|describe|desc|explain)\b/i', $sql) === 1;

        if ($isRead) {
            $rows = array_map(static fn (object $row): array => (array) $row, $database->select($sql, $bindings));
            $elapsed = round((microtime(true) - $started) * 1000, 2);

            return [
                'ok' => true,
                'engine' => 'devdb-json',
                'type' => 'read',
                'rows' => $rows,
                'affected' => null,
                'elapsed_ms' => $elapsed,
                'message' => 'DevDB JSON SQL returned ' . count($rows) . ' row(s).',
            ];
        }

        $results = $database->executeDump($sql);
        $elapsed = round((microtime(true) - $started) * 1000, 2);
        $affected = array_sum(array_map(static fn (array $result): int => (int) ($result['affected'] ?? 0), $results));

        return [
            'ok' => true,
            'engine' => 'devdb-json',
            'type' => 'write',
            'rows' => [],
            'affected' => $affected,
            'statements' => $results,
            'elapsed_ms' => $elapsed,
            'message' => 'DevDB JSON SQL executed ' . count($results) . ' statement(s). Affected rows: ' . $affected . '.',
        ];
    }

    $translator = new \Pinoox\Component\Database\DevDB\DevDbSqlTranslator(
        new \Pinoox\Component\Database\DevDB\DevDbStore(devdb_path($root)),
    );
    $started = microtime(true);
    $isRead = preg_match('/^\s*(select|show|describe|desc|explain)\b/i', $sql) === 1;

    if ($isRead) {
        $rows = array_map(static fn (object $row): array => (array) $row, $translator->select($sql, $bindings));
        $elapsed = round((microtime(true) - $started) * 1000, 2);

        return [
            'ok' => true,
            'engine' => 'devdb-json',
            'type' => 'read',
            'rows' => $rows,
            'affected' => null,
            'elapsed_ms' => $elapsed,
            'message' => 'DevDB JSON SQL returned ' . count($rows) . ' row(s).',
        ];
    }

    $results = $translator->executeDump($sql);
    $elapsed = round((microtime(true) - $started) * 1000, 2);
    $affected = array_sum(array_map(static fn (array $result): int => (int) ($result['affected'] ?? 0), $results));

    return [
        'ok' => true,
        'engine' => 'devdb-json',
        'type' => 'write',
        'rows' => [],
        'affected' => $affected,
        'statements' => $results,
        'elapsed_ms' => $elapsed,
        'message' => 'DevDB JSON SQL executed ' . count($results) . ' statement(s). Affected rows: ' . $affected . '.',
    ];
}

function visual_query_payload(string $root, array $payload): array
{
    $table = trim((string) ($payload['table'] ?? ''));
    if ($table === '') {
        throw new RuntimeException('Choose a table before running the query.');
    }

    return match (engine($root)) {
        'mysql' => pdo_visual_query_payload($root, 'mysql', $payload),
        'pgsql' => pdo_visual_query_payload($root, 'pgsql', $payload),
        'sqlite' => pdo_visual_query_payload($root, 'sqlite', $payload),
        'devdb-sqlite' => pdo_visual_query_payload($root, 'sqlite', $payload, true),
        default => devdb_json_visual_query_payload($root, $payload),
    };
}

function normalized_visual_query(array $payload, array $columns): array
{
    $available = array_fill_keys(array_keys($columns), true);
    $selected = array_values(array_filter(array_map('strval', is_array($payload['columns'] ?? null) ? $payload['columns'] : []), static fn (string $column): bool => isset($available[$column])));
    if ($selected === []) {
        $selected = array_keys($columns);
    }

    $conditions = [];
    foreach (is_array($payload['conditions'] ?? null) ? $payload['conditions'] : [] as $condition) {
        if (!is_array($condition)) {
            continue;
        }
        $field = (string) ($condition['field'] ?? '');
        if (!isset($available[$field])) {
            continue;
        }
        $op = strtolower(trim((string) ($condition['op'] ?? '=')));
        if (!in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'like', 'is null', 'is not null'], true)) {
            $op = '=';
        }
        $value = $condition['value'] ?? '';
        if ($value === '' && !in_array($op, ['is null', 'is not null'], true)) {
            continue;
        }
        $conditions[] = ['field' => $field, 'op' => $op, 'value' => $value];
    }

    $orderBy = (string) ($payload['order_by'] ?? '');
    if (!isset($available[$orderBy])) {
        $orderBy = '';
    }

    $orderDir = strtolower((string) ($payload['order_dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

    return [
        'table' => trim((string) ($payload['table'] ?? '')),
        'columns' => $selected,
        'conditions' => $conditions,
        'order_by' => $orderBy,
        'order_dir' => $orderDir,
        'limit' => max(1, min(500, (int) ($payload['limit'] ?? 50))),
        'offset' => max(0, (int) ($payload['offset'] ?? 0)),
        'join_table' => trim((string) ($payload['join_table'] ?? '')),
        'join_on' => trim((string) ($payload['join_on'] ?? '')),
        'group_by' => trim((string) ($payload['group_by'] ?? '')),
    ];
}

function ensure_simple_visual_query(array $query): void
{
    if ($query['join_table'] !== '' || $query['join_on'] !== '') {
        throw new RuntimeException('Visual results do not execute joins yet. Open the SQL tab and run this query as Raw SQL.');
    }

    if ($query['group_by'] !== '') {
        throw new RuntimeException('Visual results do not execute grouped queries yet. Open the SQL tab and run this query as Raw SQL.');
    }
}

function pdo_visual_query_payload(string $root, string $driver, array $payload, bool $devdbSqlite = false): array
{
    $table = trim((string) ($payload['table'] ?? ''));
    $pdo = $devdbSqlite ? sqlite_pdo($root) : pdo_for_connection($root, $driver);
    $columns = pdo_columns($pdo, $driver, $table);
    if ($columns === []) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $query = normalized_visual_query($payload, $columns);
    ensure_simple_visual_query($query);

    $params = [];
    $whereSql = visual_where_sql($driver, $query['conditions'], $params);
    $quotedTable = quote_identifier_for($driver, $table);
    $selectSql = implode(', ', array_map(static fn (string $column): string => quote_identifier_for($driver, $column), $query['columns']));
    $orderSql = $query['order_by'] !== '' ? ' ORDER BY ' . quote_identifier_for($driver, $query['order_by']) . ' ' . strtoupper((string) $query['order_dir']) : '';

    $countStatement = $pdo->prepare('SELECT COUNT(*) AS count FROM ' . $quotedTable . $whereSql);
    $countStatement->execute($params);
    $count = (int) ($countStatement->fetch()['count'] ?? 0);

    $sql = 'SELECT ' . $selectSql . ' FROM ' . $quotedTable . $whereSql . $orderSql . ' LIMIT ' . (int) $query['limit'] . ' OFFSET ' . (int) $query['offset'];
    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    return [
        'engine' => $devdbSqlite ? 'devdb-sqlite' : $driver,
        'table' => $table,
        'columns' => array_intersect_key($columns, array_flip($query['columns'])),
        'indexes' => [],
        'relations' => [],
        'primary_key' => sqlite_primary_key($columns),
        'row_count' => $count,
        'limit' => $query['limit'],
        'offset' => $query['offset'],
        'rows' => $statement->fetchAll(),
        'sql' => $sql,
        'bindings' => array_values($params),
    ];
}

function visual_where_sql(string $driver, array $conditions, array &$params): string
{
    $clauses = [];
    foreach ($conditions as $condition) {
        $field = (string) $condition['field'];
        $op = strtolower((string) $condition['op']);
        if ($op === 'is null' || $op === 'is not null') {
            $clauses[] = quote_identifier_for($driver, $field) . ' ' . strtoupper($op);
            continue;
        }

        $value = $condition['value'];
        if ($op === 'like') {
            $clauses[] = quote_identifier_for($driver, $field) . ' LIKE ?';
            $params[] = '%' . (string) $value . '%';
            continue;
        }

        $clauses[] = quote_identifier_for($driver, $field) . ' ' . $op . ' ?';
        $params[] = $value;
    }

    return $clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses);
}

function devdb_json_visual_query_payload(string $root, array $payload): array
{
    $schema = json_file(devdb_path($root) . '/schema.json', ['tables' => []]);
    $table = trim((string) ($payload['table'] ?? ''));
    $meta = $schema['tables'][$table] ?? null;
    if (!is_array($meta)) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $columns = is_array($meta['columns'] ?? null) ? $meta['columns'] : [];
    $query = normalized_visual_query($payload, $columns);
    ensure_simple_visual_query($query);

    $rows = json_file(devdb_path($root) . '/data/' . safe_table_file($table) . '.json', []);
    $rows = array_values(array_filter($rows, static fn ($row): bool => is_array($row)));
    $rows = array_values(array_filter($rows, static fn (array $row): bool => devdb_json_row_matches($row, $query['conditions'])));

    if ($query['order_by'] !== '') {
        $field = (string) $query['order_by'];
        $direction = (string) $query['order_dir'];
        usort($rows, static function (array $a, array $b) use ($field, $direction): int {
            $left = $a[$field] ?? null;
            $right = $b[$field] ?? null;
            $result = strnatcasecmp((string) $left, (string) $right);
            return $direction === 'desc' ? -$result : $result;
        });
    }

    $count = count($rows);
    $rows = array_slice($rows, (int) $query['offset'], (int) $query['limit']);
    $rows = array_map(static function (array $row) use ($query): array {
        return array_intersect_key($row, array_flip($query['columns']));
    }, $rows);

    return [
        'engine' => 'devdb-json',
        'table' => $table,
        'columns' => array_intersect_key($columns, array_flip($query['columns'])),
        'indexes' => [],
        'relations' => [],
        'primary_key' => $meta['primary_key'] ?? null,
        'row_count' => $count,
        'limit' => $query['limit'],
        'offset' => $query['offset'],
        'rows' => $rows,
        'sql' => 'Visual query executed against DevDB JSON.',
        'bindings' => array_values(array_map(static fn (array $condition) => $condition['value'] ?? null, $query['conditions'])),
    ];
}

function devdb_json_row_matches(array $row, array $conditions): bool
{
    foreach ($conditions as $condition) {
        $field = (string) $condition['field'];
        $op = strtolower((string) $condition['op']);
        $actual = $row[$field] ?? null;
        $expected = $condition['value'] ?? null;

        if ($op === 'is null' && $actual !== null) {
            return false;
        }
        if ($op === 'is not null' && $actual === null) {
            return false;
        }
        if ($op === 'like' && !str_contains(mb_strtolower((string) $actual), mb_strtolower((string) $expected))) {
            return false;
        }
        if (in_array($op, ['=', '!=', '>', '>=', '<', '<='], true) && !compare_visual_values($actual, $expected, $op)) {
            return false;
        }
    }

    return true;
}

function compare_visual_values(mixed $actual, mixed $expected, string $op): bool
{
    $left = is_numeric($actual) && is_numeric($expected) ? (float) $actual : (string) $actual;
    $right = is_numeric($actual) && is_numeric($expected) ? (float) $expected : (string) $expected;

    return match ($op) {
        '=' => $left == $right,
        '!=' => $left != $right,
        '>' => $left > $right,
        '>=' => $left >= $right,
        '<' => $left < $right,
        '<=' => $left <= $right,
        default => true,
    };
}

function devdb_json_next_id(string $root, string $table): int
{
    $path = devdb_path($root) . '/meta/sequences.json';
    $sequences = locked_json_update($path, [], static function (array $sequences) use ($table): array {
        $sequences[$table] = (int) ($sequences[$table] ?? 0) + 1;
        return $sequences;
    });

    return (int) ($sequences[$table] ?? 1);
}

function locked_json_update(string $path, array $default, callable $callback): array
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $handle = fopen($path, 'c+');
    if ($handle === false) {
        throw new RuntimeException('Unable to write JSON file: ' . $path);
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Unable to lock JSON file: ' . $path);
        }

        $content = stream_get_contents($handle);
        $decoded = is_string($content) && trim($content) !== '' ? json_decode($content, true) : null;
        $data = is_array($decoded) ? $decoded : $default;
        $data = $callback($data);

        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
        fflush($handle);

        return $data;
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function export_payload(string $root): array
{
    if (engine($root) === 'devdb-sqlite') {
        $tables = devdb_sqlite_tables_payload($root)['tables'];
        $data = [];
        foreach ($tables as $table) {
            $data[$table['name']] = devdb_sqlite_table_payload($root, (string) $table['name'], 10000, 0, '');
        }

        return [
            'engine' => 'devdb-sqlite',
            'data' => $data,
        ];
    }

    if (in_array(engine($root), ['mysql', 'pgsql', 'sqlite'], true)) {
        return [
            'engine' => engine($root),
            'tables' => tables_payload($root)['tables'],
        ];
    }

    return [
        'engine' => 'devdb-json',
        'schema' => json_file(devdb_path($root) . '/schema.json', ['tables' => []]),
        'data' => json_data_payload($root),
        'meta' => [
            'migrations' => json_file(devdb_path($root) . '/meta/migrations.json', []),
            'sequences' => json_file(devdb_path($root) . '/meta/sequences.json', []),
        ],
    ];
}

function json_data_payload(string $root): array
{
    $schema = json_file(devdb_path($root) . '/schema.json', ['tables' => []]);
    $data = [];
    foreach (array_keys($schema['tables'] ?? []) as $table) {
        $data[(string) $table] = json_file(devdb_path($root) . '/data/' . safe_table_file((string) $table) . '.json', []);
    }

    return $data;
}

function safe_table_file(string $table): string
{
    return preg_replace('/[^A-Za-z0-9_.-]+/', '_', $table) ?: $table;
}

function sqlite_pdo(string $root): PDO
{
    $database = sqlite_database($root);
    $key = 'sqlite:' . strtolower(str_replace('\\', '/', $database));
    $cache =& inspector_pdo_cache();
    if (isset($cache[$key]) && $cache[$key] instanceof PDO) {
        return $cache[$key];
    }

    $pdo = new PDO('sqlite:' . $database, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    inspector_configure_sqlite_pdo($pdo);
    $cache[$key] = $pdo;
    inspector_track_pdo($pdo);

    return $pdo;
}

function pdo_for_connection(string $root, string $driver): PDO
{
    $env = connection_config($root)['env'];

    if ($driver === 'sqlite') {
        $database = inspector_resolve_shared_path($root, (string) ($env['DB_DATABASE'] ?? ''));
        $key = 'sqlite:' . strtolower(str_replace('\\', '/', $database));
        $cache =& inspector_pdo_cache();
        if (isset($cache[$key]) && $cache[$key] instanceof PDO) {
            return $cache[$key];
        }
        $pdo = new PDO('sqlite:' . $database, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        inspector_configure_sqlite_pdo($pdo);
        $cache[$key] = $pdo;
        inspector_track_pdo($pdo);

        return $pdo;
    }

    $host = (string) ($env['DB_HOST'] ?? '127.0.0.1');
    $port = (int) ($env['DB_PORT'] ?? ($driver === 'pgsql' ? 5432 : 3306));
    $database = (string) ($env['DB_DATABASE'] ?? '');
    $username = (string) ($env['DB_USERNAME'] ?? '');
    $password = (string) ($env['DB_PASSWORD'] ?? '');
    $dsn = $driver === 'pgsql'
        ? "pgsql:host={$host};port={$port};dbname={$database}"
        : "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    inspector_track_pdo($pdo);

    return $pdo;
}

/**
 * Cached SQLite PDOs keyed by database path (cleared before migrate CLI).
 *
 * @param array<string, PDO|null>|null $replace
 * @return array<string, PDO|null>
 */
function &inspector_pdo_cache(?array $replace = null): array
{
    static $cache = [];
    if ($replace !== null) {
        $cache = $replace;
    }

    return $cache;
}

/**
 * @param array<int, PDO|null>|null $replace
 * @return array<int, PDO|null>
 */
function &inspector_pdo_registry(?array $replace = null): array
{
    static $registry = [];
    if ($replace !== null) {
        $registry = $replace;
    }

    return $registry;
}

function inspector_track_pdo(PDO $pdo): void
{
    $registry =& inspector_pdo_registry();
    $registry[] = $pdo;
}

function inspector_configure_sqlite_pdo(PDO $pdo): void
{
    try {
        $pdo->exec('PRAGMA busy_timeout = 10000');
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA synchronous = NORMAL');
    } catch (Throwable) {
        // Best-effort; older SQLite builds may reject some pragmas.
    }
}

function pdo_tables_payload(string $root, string $driver): array
{
    $pdo = pdo_for_connection($root, $driver);
    $tables = [];

    if ($driver === 'pgsql') {
        $rows = $pdo->query("SELECT table_name AS name FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE' ORDER BY table_name")->fetchAll();
    } elseif ($driver === 'sqlite') {
        $rows = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll();
    } else {
        $rows = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM);
        $rows = array_map(static fn (array $row): array => ['name' => (string) ($row[0] ?? '')], $rows);
    }

    foreach ($rows as $row) {
        $name = (string) ($row['name'] ?? '');
        if ($name === '') {
            continue;
        }

        $columns = pdo_columns($pdo, $driver, $name);
        $count = (int) $pdo->query('SELECT COUNT(*) AS count FROM ' . quote_identifier_for($driver, $name))->fetch()['count'];
        $tables[] = [
            'name' => $name,
            'columns' => count($columns),
            'rows' => $count,
            'primary_key' => sqlite_primary_key($columns),
        ];
    }

    return [
        'engine' => $driver,
        'tables' => $tables,
    ];
}

function pdo_table_payload(string $root, string $driver, string $table, int $limit, int $offset, string $search, array $opts = []): array
{
    $pdo = pdo_for_connection($root, $driver);
    $columns = pdo_columns($pdo, $driver, $table);
    if ($columns === []) {
        throw new RuntimeException('Table "' . $table . '" does not exist.');
    }

    $quoted = quote_identifier_for($driver, $table);
    $clauses = [];
    $params = [];
    if ($search !== '') {
        $likes = [];
        foreach (array_keys($columns) as $column) {
            $castType = $driver === 'pgsql' || $driver === 'sqlite' ? 'TEXT' : 'CHAR';
            $likes[] = 'CAST(' . quote_identifier_for($driver, (string) $column) . ' AS ' . $castType . ') LIKE ?';
            $params[] = '%' . $search . '%';
        }
        if ($likes !== []) {
            $clauses[] = '(' . implode(' OR ', $likes) . ')';
        }
    }

    $filterCol = (string) ($opts['filter_col'] ?? '');
    $filterOp = (string) ($opts['filter_op'] ?? 'contains');
    $filterVal = (string) ($opts['filter_val'] ?? '');
    $filterClause = build_pdo_filter_clause($driver, $columns, $filterCol, $filterOp, $filterVal, $params);
    if ($filterClause !== null) {
        $clauses[] = $filterClause;
    }

    $where = $clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '';

    $sort = (string) ($opts['sort'] ?? '');
    $dir = strtolower((string) ($opts['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
    $orderBy = '';
    if ($sort !== '' && isset($columns[$sort])) {
        $orderBy = ' ORDER BY ' . quote_identifier_for($driver, $sort) . ' ' . strtoupper($dir);
    } else {
        $sort = '';
    }

    $countStatement = $pdo->prepare('SELECT COUNT(*) AS count FROM ' . $quoted . $where);
    $countStatement->execute($params);
    $count = (int) $countStatement->fetch()['count'];

    $statement = $pdo->prepare('SELECT * FROM ' . $quoted . $where . $orderBy . ' LIMIT ' . $limit . ' OFFSET ' . $offset);
    $statement->execute($params);

    return [
        'engine' => $driver,
        'table' => $table,
        'columns' => $columns,
        'indexes' => pdo_indexes($pdo, $driver, $table),
        'relations' => pdo_relations($pdo, $driver, $table, $columns),
        'primary_key' => sqlite_primary_key($columns),
        'row_count' => $count,
        'limit' => $limit,
        'offset' => $offset,
        'sort' => $sort,
        'dir' => $dir,
        'filter' => ['col' => $filterCol, 'op' => $filterOp, 'val' => $filterVal],
        'rows' => $statement->fetchAll(),
    ];
}

function pdo_columns(PDO $pdo, string $driver, string $table): array
{
    if ($driver === 'sqlite') {
        return sqlite_columns($pdo, $table);
    }

    if ($driver === 'pgsql') {
        $statement = $pdo->prepare("SELECT column_name, data_type, is_nullable, column_default FROM information_schema.columns WHERE table_schema='public' AND table_name=? ORDER BY ordinal_position");
        $statement->execute([$table]);
        $pkRows = $pdo->prepare("SELECT kcu.column_name FROM information_schema.table_constraints tc JOIN information_schema.key_column_usage kcu ON tc.constraint_name = kcu.constraint_name AND tc.table_schema = kcu.table_schema WHERE tc.constraint_type='PRIMARY KEY' AND tc.table_schema='public' AND tc.table_name=?");
        $pkRows->execute([$table]);
        $primary = array_flip(array_map(static fn (array $row): string => (string) $row['column_name'], $pkRows->fetchAll()));
        $columns = [];
        foreach ($statement->fetchAll() as $column) {
            $name = (string) $column['column_name'];
            $columns[$name] = [
                'type' => strtolower((string) $column['data_type']),
                'nullable' => strtoupper((string) $column['is_nullable']) === 'YES',
                'default' => $column['column_default'],
                'primary' => isset($primary[$name]),
            ];
        }
        return $columns;
    }

    $statement = $pdo->query('DESCRIBE ' . quote_identifier_for($driver, $table));
    $columns = [];
    foreach ($statement->fetchAll() as $column) {
        $name = (string) $column['Field'];
        $columns[$name] = [
            'type' => strtolower((string) $column['Type']),
            'nullable' => strtoupper((string) $column['Null']) === 'YES',
            'default' => $column['Default'],
            'primary' => strtoupper((string) $column['Key']) === 'PRI',
        ];
    }

    return $columns;
}

function pdo_indexes(PDO $pdo, string $driver, string $table): array
{
    try {
        if ($driver === 'sqlite') {
            return $pdo->query('PRAGMA index_list(' . quote_identifier($table) . ')')->fetchAll();
        }

        if ($driver === 'pgsql') {
            $statement = $pdo->prepare("SELECT indexname, indexdef FROM pg_indexes WHERE schemaname='public' AND tablename=? ORDER BY indexname");
            $statement->execute([$table]);
            return $statement->fetchAll();
        }

        return $pdo->query('SHOW INDEX FROM ' . quote_identifier_for($driver, $table))->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

function pdo_relations(PDO $pdo, string $driver, string $table, array $columns): array
{
    $relations = [];
    try {
        if ($driver === 'sqlite') {
            $rows = $pdo->query('PRAGMA foreign_key_list(' . quote_identifier($table) . ')')->fetchAll();
            foreach ($rows as $row) {
                $relations[] = [
                    'type' => 'foreign_key',
                    'column' => (string) ($row['from'] ?? ''),
                    'references_table' => (string) ($row['table'] ?? ''),
                    'references_column' => (string) ($row['to'] ?? 'id'),
                    'constraint' => 'sqlite_fk_' . (string) ($row['id'] ?? ''),
                    'confidence' => 'database',
                ];
            }
        } elseif ($driver === 'pgsql') {
            $statement = $pdo->prepare("SELECT tc.constraint_name, kcu.column_name, ccu.table_name AS foreign_table_name, ccu.column_name AS foreign_column_name FROM information_schema.table_constraints tc JOIN information_schema.key_column_usage kcu ON tc.constraint_name = kcu.constraint_name AND tc.table_schema = kcu.table_schema JOIN information_schema.constraint_column_usage ccu ON ccu.constraint_name = tc.constraint_name AND ccu.table_schema = tc.table_schema WHERE tc.constraint_type='FOREIGN KEY' AND tc.table_schema='public' AND tc.table_name=? ORDER BY tc.constraint_name");
            $statement->execute([$table]);
            foreach ($statement->fetchAll() as $row) {
                $relations[] = [
                    'type' => 'foreign_key',
                    'column' => (string) ($row['column_name'] ?? ''),
                    'references_table' => (string) ($row['foreign_table_name'] ?? ''),
                    'references_column' => (string) ($row['foreign_column_name'] ?? 'id'),
                    'constraint' => (string) ($row['constraint_name'] ?? ''),
                    'confidence' => 'database',
                ];
            }
        } else {
            $statement = $pdo->prepare("SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY CONSTRAINT_NAME");
            $statement->execute([$table]);
            foreach ($statement->fetchAll() as $row) {
                $relations[] = [
                    'type' => 'foreign_key',
                    'column' => (string) ($row['COLUMN_NAME'] ?? ''),
                    'references_table' => (string) ($row['REFERENCED_TABLE_NAME'] ?? ''),
                    'references_column' => (string) ($row['REFERENCED_COLUMN_NAME'] ?? 'id'),
                    'constraint' => (string) ($row['CONSTRAINT_NAME'] ?? ''),
                    'confidence' => 'database',
                ];
            }
        }
    } catch (Throwable) {
        $relations = [];
    }

    return table_relations_payload('', $driver, $table, $columns, $relations);
}

function table_relations_payload(string $root, string $engine, string $table, array $columns, array $known = []): array
{
    $relations = [];
    foreach ($known as $item) {
        if (isset($item['column']) || isset($item['references_table'])) {
            $relations[] = [
                'type' => (string) ($item['type'] ?? 'foreign_key'),
                'column' => (string) ($item['column'] ?? ''),
                'references_table' => (string) ($item['references_table'] ?? $item['table'] ?? ''),
                'references_column' => (string) ($item['references_column'] ?? $item['to'] ?? 'id'),
                'constraint' => (string) ($item['constraint'] ?? $item['name'] ?? ''),
                'foreign_key' => relation_foreign_key_name($table, (string) ($item['column'] ?? ''), (string) ($item['constraint'] ?? $item['name'] ?? '')),
                'confidence' => (string) ($item['confidence'] ?? 'metadata'),
            ];
        }
    }

    $existing = [];
    if ($root !== '') {
        $existing = array_map(static fn (array $item): string => strtolower((string) ($item['name'] ?? '')), safe_tables_payload($root)['tables'] ?? []);
    }
    $existingLookup = array_flip($existing);

    foreach (array_keys($columns) as $column) {
        $column = (string) $column;
        if (!str_ends_with($column, '_id')) {
            continue;
        }
        $base = substr($column, 0, -3);
        $candidates = array_values(array_unique([$base, $base . 's', str_replace('_', '', $base), str_replace('_', '', $base) . 's']));
        $target = '';
        foreach ($candidates as $candidate) {
            if (isset($existingLookup[strtolower($candidate)])) {
                $target = $candidate;
                break;
            }
        }
        if ($target === '' && $base !== '') {
            $target = $base;
        }
        $already = array_filter($relations, static fn (array $rel): bool => ($rel['column'] ?? '') === $column);
        if ($target !== '' && $already === []) {
            $relations[] = [
                'type' => 'belongs_to',
                'column' => $column,
                'references_table' => $target,
                'references_column' => 'id',
                'constraint' => relation_foreign_key_name($table, $column),
                'foreign_key' => relation_foreign_key_name($table, $column),
                'confidence' => $engine === 'devdb-json' ? 'inferred from DevDB schema' : 'inferred from column name',
            ];
        }
    }

    return array_values($relations);
}

function relation_foreign_key_name(string $table, string $column, string $constraint = ''): string
{
    if ($constraint !== '') {
        return $constraint;
    }

    if ($table === '' || $column === '') {
        return '';
    }

    return $table . '_' . $column . '_foreign';
}

function quote_identifier_for(string $driver, string $name): string
{
    $quote = $driver === 'mysql' ? '`' : '"';
    $escaped = str_replace($quote, $quote . $quote, $name);

    return $quote . $escaped . $quote;
}

function devdb_sqlite_tables_payload(string $root): array
{
    $database = sqlite_database($root);
    if (!extension_loaded('pdo_sqlite') || !is_file($database)) {
        return [
            'engine' => 'devdb-sqlite',
            'tables' => [],
        ];
    }

    $pdo = sqlite_pdo($root);
    $rows = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll();
    $tables = [];
    foreach ($rows as $row) {
        $name = (string) $row['name'];
        $columns = sqlite_columns($pdo, $name);
        $quoted = quote_identifier($name);
        $count = (int) $pdo->query('SELECT COUNT(*) AS count FROM ' . $quoted)->fetch()['count'];
        $tables[] = [
            'name' => $name,
            'columns' => count($columns),
            'rows' => $count,
            'primary_key' => sqlite_primary_key($columns),
        ];
    }

    return [
        'engine' => 'devdb-sqlite',
        'tables' => $tables,
    ];
}

function devdb_sqlite_table_payload(string $root, string $table, int $limit, int $offset, string $search, array $opts = []): array
{
    $pdo = sqlite_pdo($root);
    $columns = sqlite_columns($pdo, $table);
    if ($columns === []) {
        throw new RuntimeException('DevDB table "' . $table . '" does not exist.');
    }

    $quoted = quote_identifier($table);
    $clauses = [];
    $params = [];
    if ($search !== '') {
        $likes = [];
        foreach (array_keys($columns) as $column) {
            $likes[] = 'CAST(' . quote_identifier((string) $column) . ' AS TEXT) LIKE ?';
            $params[] = '%' . $search . '%';
        }
        if ($likes !== []) {
            $clauses[] = '(' . implode(' OR ', $likes) . ')';
        }
    }

    $filterCol = (string) ($opts['filter_col'] ?? '');
    $filterOp = (string) ($opts['filter_op'] ?? 'contains');
    $filterVal = (string) ($opts['filter_val'] ?? '');
    $filterClause = build_pdo_filter_clause('sqlite', $columns, $filterCol, $filterOp, $filterVal, $params);
    if ($filterClause !== null) {
        $clauses[] = $filterClause;
    }

    $where = $clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '';

    $sort = (string) ($opts['sort'] ?? '');
    $dir = strtolower((string) ($opts['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
    $orderBy = '';
    if ($sort !== '' && isset($columns[$sort])) {
        $orderBy = ' ORDER BY ' . quote_identifier($sort) . ' ' . strtoupper($dir);
    } else {
        $sort = '';
    }

    $countStatement = $pdo->prepare('SELECT COUNT(*) AS count FROM ' . $quoted . $where);
    $countStatement->execute($params);
    $count = (int) $countStatement->fetch()['count'];
    $statement = $pdo->prepare('SELECT * FROM ' . $quoted . $where . $orderBy . ' LIMIT ' . $limit . ' OFFSET ' . $offset);
    $statement->execute($params);

    return [
        'engine' => 'devdb-sqlite',
        'table' => $table,
        'columns' => $columns,
        'indexes' => pdo_indexes($pdo, 'sqlite', $table),
        'relations' => table_relations_payload($root, 'devdb-sqlite', $table, $columns, pdo_relations($pdo, 'sqlite', $table, $columns)),
        'primary_key' => sqlite_primary_key($columns),
        'row_count' => $count,
        'limit' => $limit,
        'offset' => $offset,
        'sort' => $sort,
        'dir' => $dir,
        'filter' => ['col' => $filterCol, 'op' => $filterOp, 'val' => $filterVal],
        'rows' => $statement->fetchAll(),
    ];
}

function sqlite_columns(PDO $pdo, string $table): array
{
    $statement = $pdo->query('PRAGMA table_info(' . quote_identifier($table) . ')');
    if ($statement === false) {
        return [];
    }

    $columns = [];
    foreach ($statement->fetchAll() as $column) {
        $columns[(string) $column['name']] = [
            'type' => strtolower((string) $column['type']),
            'nullable' => (int) $column['notnull'] === 0,
            'default' => $column['dflt_value'],
            'primary' => (int) $column['pk'] > 0,
        ];
    }

    return $columns;
}

function sqlite_primary_key(array $columns): ?string
{
    foreach ($columns as $name => $column) {
        if (!empty($column['primary'])) {
            return (string) $name;
        }
    }

    return null;
}

function quote_identifier(string $name): string
{
    return '"' . str_replace('"', '""', $name) . '"';
}

function cli_actions(): array
{
    return [
        ['id' => 'doctor', 'label' => 'Doctor', 'description' => 'Run scoped app and platform health checks', 'command' => 'doctor --json'],
        ['id' => 'migrate_status', 'label' => 'Migrations', 'description' => 'Show migration status', 'command' => 'migrate:status'],
        ['id' => 'routes', 'label' => 'Routes', 'description' => 'List route actions', 'command' => 'route:actions'],
        ['id' => 'devdb_status', 'label' => 'DevDB Status', 'description' => 'Inspect DevDB runtime status', 'command' => 'devdb:status --json'],
        ['id' => 'pinker_status', 'label' => 'Pinker', 'description' => 'Show Pinker cache status', 'command' => 'pinker:status'],
        ['id' => 'pinker_rebuild', 'label' => 'Rebuild Pinker', 'description' => 'Refresh Pinker caches', 'command' => 'pinker:rebuild'],
        ['id' => 'pinker_clear', 'label' => 'Clear Pinker', 'description' => 'Clear Pinker and app cache', 'command' => 'pinker:clear'],
        ['id' => 'build', 'label' => 'Build Package', 'description' => 'Build the .pinx package', 'command' => 'build --yes'],
        ['id' => 'build_sign', 'label' => 'Build Signed Package', 'description' => 'Build and sign when configured', 'command' => 'build --yes --sign'],
        ['id' => 'release_patch', 'label' => 'Release Patch', 'description' => 'Bump patch version and build', 'command' => 'release --bump=patch --yes'],
        ['id' => 'schedule_list', 'label' => 'Schedule List', 'description' => 'List scheduled tasks', 'command' => 'schedule:list'],
        ['id' => 'schedule_run', 'label' => 'Run Schedule', 'description' => 'Run due scheduled tasks', 'command' => 'schedule:run'],
        ['id' => 'deps_status', 'label' => 'Dependencies', 'description' => 'Check dependency status', 'command' => 'deps:status'],
        ['id' => 'migrate', 'label' => 'Run Migrate', 'description' => 'Run app and platform migrations', 'command' => 'migrate platform && migrate {app}'],
        ['id' => 'migrate_rollback', 'label' => 'Rollback Migrations', 'description' => 'Rollback the last app migration batch', 'command' => 'migrate:rollback'],
        ['id' => 'migrate_reset', 'label' => 'Reset Migrations', 'description' => 'Rollback all migration batches via down()', 'command' => 'migrate:reset --force'],
        ['id' => 'migrate_drop', 'label' => 'Drop Migration Tables', 'description' => 'Drop package tables and clear migration history', 'command' => 'migrate:drop --force'],
        ['id' => 'migrate_fresh', 'label' => 'Fresh Migrations', 'description' => 'Drop tables then re-run migrations', 'command' => 'migrate:fresh --force'],
        ['id' => 'patch_status', 'label' => 'Patches', 'description' => 'Show patch status', 'command' => 'patch:status'],
        ['id' => 'patch_run', 'label' => 'Run Patches', 'description' => 'Run pending data patches', 'command' => 'patch:run'],
        ['id' => 'patch_rollback', 'label' => 'Rollback Patches', 'description' => 'Rollback the latest rollbackable patch', 'command' => 'patch:rollback'],
        ['id' => 'patch_reset', 'label' => 'Reset Patches', 'description' => 'Rollback all rollbackable patches', 'command' => 'patch:reset --force'],
        ['id' => 'setup', 'label' => 'Project Setup', 'description' => 'Install deps, migrate, seed, and patch', 'command' => 'setup --yes'],
    ];
}

/**
 * @param list<string> $args
 * @return list<string>
 */
function inspector_cli_non_interactive_args(array $args): array
{
    if (!in_array('-n', $args, true) && !in_array('--no-interaction', $args, true)) {
        $args[] = '-n';
    }
    if (!in_array('--no-ansi', $args, true)) {
        $args[] = '--no-ansi';
    }

    return $args;
}

/**
 * Platform pinoox CLI uses "migrate platform" then "migrate {package}" — not pinx's --platform flag.
 *
 * @param list<string> $extraArgs
 * @return array{action: string, exit_code: int, ok: bool, stdout: string, stderr: string, json: ?array}
 */
function run_pinoox_migrate_action(array $resolved, ?string $package, array $extraArgs = []): array
{
    $args = inspector_cli_non_interactive_args($extraArgs);

    inspector_clear_stale_migration_lock(is_string($package) ? $package : null);
    inspector_release_database_connections();

    @set_time_limit(120);
    @ini_set('max_execution_time', '120');

    $platformCmd = array_merge($resolved['cli'], ['migrate', 'platform'], $args);
    $platformResult = inspector_proc_run($platformCmd, $resolved['cwd'], 'migrate', 45);
    if (!$platformResult['ok']) {
        return $platformResult;
    }

    if ($package === null || $package === '') {
        return $platformResult;
    }

    inspector_release_database_connections();

    $appCmd = array_merge($resolved['cli'], ['migrate', $package], $args);
    $appResult = inspector_proc_run($appCmd, $resolved['cwd'], 'migrate', 45);

    return [
        'action' => 'migrate',
        'exit_code' => $appResult['exit_code'],
        'ok' => $appResult['ok'],
        'stdout' => trim($platformResult['stdout'] . "\n" . $appResult['stdout']),
        'stderr' => trim($platformResult['stderr'] . "\n" . $appResult['stderr']),
        'json' => $appResult['json'] ?? $platformResult['json'],
    ];
}

function run_cli_action(string $root, string $action, array $extraArgs = []): array
{
    $platformRoot = inspector_platform_root_from_scope($root);
    $package = inspector_app_package($root, $platformRoot) ?? inspector_active_package($platformRoot);

    $commands = [
        'doctor' => ['doctor', '--json'],
        'migrate_status' => ['migrate:status'],
        'routes' => ['route:actions'],
        'devdb_status' => ['devdb:status', '--json'],
        'pinker_status' => ['pinker:status'],
        'pinker_rebuild' => ['pinker:rebuild'],
        'pinker_clear' => ['pinker:clear'],
        'build' => ['build', '--yes'],
        'build_sign' => ['build', '--yes', '--sign'],
        'sign_keygen' => ['pinx:sign-keygen'],
        'release_patch' => ['release', '--bump=patch', '--yes'],
        'schedule_list' => ['schedule:list'],
        'schedule_run' => ['schedule:run'],
        'deps_status' => ['deps:status'],
        'migrate' => ['migrate', '--platform'],
        'migrate_rollback' => ['migrate:rollback'],
        'migrate_reset' => ['migrate:reset', '--force'],
        'migrate_drop' => ['migrate:drop', '--force'],
        'migrate_fresh' => ['migrate:fresh', '--force'],
        'patch_status' => ['patch:status'],
        'patch_run' => ['patch:run'],
        'patch_rollback' => ['patch:rollback'],
        'patch_reset' => ['patch:reset', '--force'],
        'setup' => ['setup', '--yes'],
        'user_list' => ['user:list', '--json'],
        'user_login' => ['user:login', '--json'],
        'user_logout' => ['user:logout', '--json'],
        'user_create' => ['user:create', '--json'],
        'user_update' => ['user:update', '--json'],
        'user_delete' => ['user:delete', '--json'],
        'user_password' => ['user:password', '--json'],
    ];

    if (!isset($commands[$action])) {
        throw new RuntimeException('Unknown Inspector action.');
    }

    $packageActions = [
        'migrate', 'migrate_rollback', 'migrate_reset', 'migrate_drop', 'migrate_fresh', 'migrate_status',
        'patch_status', 'patch_run', 'patch_rollback', 'patch_reset',
    ];
    if (in_array($action, $packageActions, true) && ($package === null || $package === '')) {
        throw new RuntimeException('No active app package is selected for this Inspector action.');
    }

    $resolved = inspector_resolve_cli($platformRoot, $package);

    if ($action === 'migrate' && $resolved['inject_package']) {
        return run_pinoox_migrate_action($resolved, $package, $extraArgs);
    }

    $args = inspector_cli_non_interactive_args(array_merge($commands[$action], $extraArgs));
    $cmd = array_merge($resolved['cli'], $args);

    if ($package !== null && $package !== '' && $resolved['inject_package']) {
        array_splice($cmd, 3, 0, [$package]);
    }

    if (str_starts_with($action, 'migrate_') || $action === 'migrate' || str_starts_with($action, 'patch_')) {
        inspector_clear_stale_migration_lock(is_string($package) ? $package : null);
        inspector_release_database_connections();
    }

    @set_time_limit(120);
    @ini_set('max_execution_time', '120');

    return inspector_proc_run($cmd, $resolved['cwd'], $action, 45);
}

/**
 * Drop open DB handles before spawning migrate/patch CLI (DevDB/SQLite file locks).
 */
function inspector_release_database_connections(): void
{
    // Drop Inspector raw PDOs (and path cache) so Windows releases the SQLite file lock.
    $cache =& inspector_pdo_cache();
    foreach ($cache as $key => $pdo) {
        $cache[$key] = null;
    }
    inspector_pdo_cache([]);

    $registry =& inspector_pdo_registry();
    foreach ($registry as $i => $pdo) {
        $registry[$i] = null;
    }
    inspector_pdo_registry([]);

    if (class_exists(\Pinoox\Portal\Database\DB::class)) {
        try {
            $manager = \Pinoox\Portal\Database\DB::___();
            if (is_object($manager)) {
                $names = ['default', 'platform'];
                if (method_exists($manager, 'getConnections')) {
                    $names = array_values(array_unique(array_merge(
                        $names,
                        array_map('strval', array_keys((array) $manager->getConnections())),
                    )));
                }
                foreach ($names as $name) {
                    try {
                        if (method_exists($manager, 'purge')) {
                            $manager->purge($name);
                        } elseif (method_exists($manager, 'disconnect')) {
                            $manager->disconnect($name);
                        }
                    } catch (Throwable) {
                        // Continue closing remaining connections.
                    }
                }
            }
        } catch (Throwable) {
            // Best-effort; CLI may still run.
        }
    }

    gc_collect_cycles();
}

function inspector_clear_stale_migration_lock(?string $package): void
{
    if ($package === null || $package === '') {
        return;
    }

    $lockFile = sys_get_temp_dir() . '/migration_lock_' . $package . '.lock';
    if (!is_file($lockFile)) {
        return;
    }

    $raw = trim((string) @file_get_contents($lockFile));
    $ownerPid = ctype_digit($raw) ? (int) $raw : 0;
    $age = time() - (int) @filemtime($lockFile);
    $dead = $ownerPid <= 0;
    if (!$dead && function_exists('posix_kill')) {
        $dead = !@posix_kill($ownerPid, 0);
    } elseif (!$dead && PHP_OS_FAMILY === 'Windows') {
        $output = @shell_exec('tasklist /FI "PID eq ' . $ownerPid . '" /NH 2>NUL');
        $dead = !is_string($output) || !str_contains($output, (string) $ownerPid);
    }

    if ($age > 15 || $dead) {
        @unlink($lockFile);
    }
}

/**
 * Run a CLI process with non-blocking pipe reads and a hard timeout.
 *
 * @param list<string> $cmd
 * @return array{action: string, exit_code: int, ok: bool, stdout: string, stderr: string, json: ?array}
 */
function inspector_proc_run(array $cmd, string $cwd, string $action, int $timeoutSeconds = 45): array
{
    $descriptor = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($cmd, $descriptor, $pipes, $cwd);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start Pinx command.');
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $stdout = '';
    $stderr = '';
    $start = microtime(true);
    $timedOut = false;

    while (true) {
        $status = proc_get_status($process);
        $read = [];
        if (is_resource($pipes[1])) {
            $read[] = $pipes[1];
        }
        if (is_resource($pipes[2])) {
            $read[] = $pipes[2];
        }
        if ($read !== []) {
            $write = null;
            $except = null;
            stream_select($read, $write, $except, 0, 200000);
            foreach ($read as $stream) {
                $chunk = fread($stream, 8192);
                if ($chunk === false || $chunk === '') {
                    continue;
                }
                if ($stream === $pipes[1]) {
                    $stdout .= $chunk;
                } else {
                    $stderr .= $chunk;
                }
            }
        } else {
            usleep(100000);
        }

        if (!$status['running']) {
            break;
        }

        if ((microtime(true) - $start) >= $timeoutSeconds) {
            $timedOut = true;
            proc_terminate($process, 9);
            break;
        }
    }

    if (is_resource($pipes[1])) {
        $stdout .= (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
    }
    if (is_resource($pipes[2])) {
        $stderr .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[2]);
    }

    $code = proc_close($process);
    if ($timedOut) {
        $code = 124;
        $stderr = trim($stderr . "\nInspector stopped the command after {$timeoutSeconds}s to avoid hanging the UI.");
    }

    $decoded = null;
    $trimmed = trim($stdout);
    if ($trimmed !== '' && ($trimmed[0] ?? '') === '{') {
        $json = json_decode($trimmed, true);
        $decoded = is_array($json) ? $json : null;
    }

    return [
        'action' => $action,
        'exit_code' => $code,
        'ok' => $code === 0,
        'stdout' => $stdout,
        'stderr' => $stderr,
        'json' => $decoded,
    ];
}

function command_payload(string $root, string $action): array
{
    $result = run_cli_action($root, $action);

    return [
        'ok' => $result['ok'],
        'exit_code' => $result['exit_code'],
        'output' => trim((string) $result['stdout']),
        'error' => trim((string) $result['stderr']),
        'json' => $result['json'],
    ];
}

function health_payload(string $root): array
{
    $result = run_cli_action($root, 'doctor');
    $json = is_array($result['json']) ? $result['json'] : [];
    $summary = is_array($json['summary'] ?? null) ? $json['summary'] : [];
    $checks = is_array($json['checks'] ?? null) ? $json['checks'] : [];
    $blocking = array_values(array_filter($checks, static fn (array $check): bool => ($check['status'] ?? '') === 'fail'));
    $warnings = array_values(array_filter($checks, static fn (array $check): bool => ($check['status'] ?? '') === 'warn'));

    return [
        'ok' => (bool) ($json['healthy'] ?? $result['ok']),
        'score' => (int) ($json['score'] ?? 0),
        'summary' => $summary,
        'blocking' => array_slice($blocking, 0, 8),
        'warnings' => array_slice($warnings, 0, 8),
        'raw' => $json,
    ];
}

function inspector_action_payload(string $root, string $action, array $extraArgs = []): array
{
    $allowed = [
        'doctor', 'migrate', 'migrate_rollback', 'migrate_reset', 'migrate_drop', 'migrate_fresh', 'migrate_status',
        'patch_status', 'patch_run', 'patch_rollback', 'patch_reset',
        'setup',
        'routes', 'devdb_status', 'deps_status', 'pinker_status', 'pinker_rebuild', 'pinker_clear',
        'build', 'build_sign', 'release_patch', 'schedule_list', 'schedule_run',
    ];
    if (!in_array($action, $allowed, true)) {
        throw new RuntimeException('Unknown Inspector action.');
    }

    $result = run_cli_action($root, $action, $extraArgs);
    $stdout = trim((string) ($result['stdout'] ?? ''));
    $stderr = trim((string) ($result['stderr'] ?? ''));

    return [
        'ok' => (bool) ($result['ok'] ?? false),
        'action' => $action,
        'exit_code' => (int) ($result['exit_code'] ?? 1),
        'title' => inspector_action_title($action),
        'message' => inspector_action_message($action, (bool) ($result['ok'] ?? false), $stdout, $stderr),
        'cards' => inspector_action_cards($action, $result),
        'raw' => [
            'stdout' => $stdout,
            'stderr' => $stderr,
            'json' => $result['json'] ?? null,
        ],
    ];
}

function inspector_action_title(string $action): string
{
    return match ($action) {
        'doctor' => 'Health check finished',
        'migrate' => 'Migration run finished',
        'migrate_rollback' => 'Migration rollback finished',
        'migrate_reset' => 'Migration reset finished',
        'migrate_drop' => 'Migration tables dropped',
        'migrate_fresh' => 'Fresh migration finished',
        'migrate_status' => 'Migration status refreshed',
        'patch_status' => 'Patch status refreshed',
        'patch_run' => 'Patch run finished',
        'patch_rollback' => 'Patch rollback finished',
        'patch_reset' => 'Patch reset finished',
        'setup' => 'Project setup finished',
        'routes' => 'Route map refreshed',
        'devdb_status' => 'DevDB status refreshed',
        'deps_status' => 'Dependency check finished',
        'pinker_status' => 'Pinker cache status refreshed',
        'pinker_rebuild' => 'Pinker rebuild finished',
        'pinker_clear' => 'Pinker cache clear finished',
        'build' => 'Build finished',
        'build_sign' => 'Signed build finished',
        'release_patch' => 'Patch release finished',
        'schedule_list' => 'Schedule list refreshed',
        'schedule_run' => 'Schedule run finished',
        default => 'Inspector action finished',
    };
}

function inspector_action_message(string $action, bool $ok, string $stdout, string $stderr): string
{
    if (!$ok) {
        return $stderr !== '' ? $stderr : 'The action could not finish successfully. Open the details panel for the command output.';
    }

    return match ($action) {
        'doctor' => 'Your project health checks were refreshed.',
        'migrate' => 'Migrations were executed. Schema, tables, and Inspector views are ready to refresh.',
        'migrate_rollback' => 'Migration batch(es) were rolled back. Refresh Inspector views to see the current schema.',
        'migrate_reset' => 'All migration batches were rolled back via down().',
        'migrate_drop' => 'Package tables were dropped and migration history was cleared.',
        'migrate_fresh' => 'Tables were dropped and migrations were re-run from scratch.',
        'routes' => 'Routes were scanned and grouped for Inspector.',
        'migrate_status' => 'Migration timeline was refreshed.',
        'patch_status' => 'Patch timeline was refreshed.',
        'patch_run' => 'Pending data patches were executed.',
        'patch_rollback' => 'Patch rollback finished. Refresh the Patches page to see the current state.',
        'patch_reset' => 'Rollbackable patches were reset.',
        'setup' => 'Dependencies, migrations, seeders, and patches were processed for the active app.',
        'pinker_rebuild' => 'Pinker cache was rebuilt from the app manifest and route files.',
        'pinker_clear' => 'Pinker cache clear command finished.',
        'build' => 'The .pinx package build command finished. Check the Build & Release page for release files.',
        'build_sign' => 'The signed .pinx build command finished. Signature depends on app.php sign configuration.',
        'release_patch' => 'The app patch version was bumped and a release package build was attempted.',
        'schedule_list' => 'Schedule tasks were listed from schedule.php.',
        'schedule_run' => 'Due schedule tasks were executed through Pinx.',
        default => $stdout !== '' ? first_non_empty_line($stdout) : 'Action finished successfully.',
    };
}

function inspector_action_cards(string $action, array $result): array
{
    $json = is_array($result['json'] ?? null) ? $result['json'] : [];
    if ($action === 'doctor' && $json !== []) {
        $summary = is_array($json['summary'] ?? null) ? $json['summary'] : [];
        return [
            ['label' => 'Score', 'value' => (string) ($json['score'] ?? 0), 'tone' => !empty($json['healthy']) ? 'success' : 'warn'],
            ['label' => 'Passing', 'value' => (string) ($summary['pass'] ?? 0), 'tone' => 'success'],
            ['label' => 'Warnings', 'value' => (string) ($summary['warn'] ?? 0), 'tone' => 'warn'],
            ['label' => 'Failures', 'value' => (string) ($summary['fail'] ?? 0), 'tone' => (($summary['fail'] ?? 0) > 0) ? 'danger' : 'success'],
        ];
    }

    $lines = inspector_output_lines((string) ($result['stdout'] ?? ''));

    return [
        ['label' => 'Result', 'value' => !empty($result['ok']) ? 'Ready' : 'Needs attention', 'tone' => !empty($result['ok']) ? 'success' : 'danger'],
        ['label' => 'Exit code', 'value' => (string) ($result['exit_code'] ?? 1), 'tone' => !empty($result['ok']) ? 'success' : 'danger'],
        ['label' => 'Messages', 'value' => (string) count($lines), 'tone' => 'info'],
    ];
}

function first_non_empty_line(string $text): string
{
    foreach (inspector_output_lines($text) as $line) {
        return $line;
    }

    return '';
}

function inspector_output_lines(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: []), static fn (string $line): bool => $line !== ''));
}

function migrations_payload(string $root): array
{
    $status = command_payload($root, 'migrate_status');
    $records = migration_records_payload($root);
    $files = migration_files_payload($root);
    $items = [];
    $seen = [];

    foreach ($records as $key => $record) {
        if (!is_array($record)) {
            continue;
        }

        $name = (string) ($record['migration'] ?? $record['name'] ?? $key);
        $file = migration_file_for_name($files, $name);
        $items[] = migration_item_payload($name, $file, [
            'package' => (string) ($record['package'] ?? 'app'),
            'batch' => (int) ($record['batch'] ?? 0),
            'status' => 'ran',
            'ran_at' => (string) ($record['created_at'] ?? $record['ran_at'] ?? ''),
        ]);
        $seen[migration_key($name)] = true;
    }

    foreach ($files as $file) {
        $name = (string) ($file['migration'] ?? pathinfo((string) ($file['name'] ?? ''), PATHINFO_FILENAME));
        $migrationKey = migration_key($name);
        if (isset($seen[$migrationKey])) {
            continue;
        }
        $seen[$migrationKey] = true;
        $items[] = migration_item_payload($name, $file, [
            'package' => (string) ($file['scope'] ?? 'app'),
            'batch' => null,
            'status' => 'pending',
            'ran_at' => '',
        ]);
    }

    if ($items === []) {
        foreach (inspector_output_lines((string) ($status['output'] ?? '')) as $line) {
            $items[] = [
                'name' => preg_replace('/\s+/', ' ', $line) ?: $line,
                'package' => 'app',
                'batch' => null,
                'status' => migration_line_status($line),
                'ran_at' => '',
            ];
        }
    }

    usort($items, static function (array $a, array $b): int {
        $statusRank = ['pending' => 0, 'failed' => 1, 'ran' => 2];
        $rank = ($statusRank[(string) ($a['status'] ?? '')] ?? 9) <=> ($statusRank[(string) ($b['status'] ?? '')] ?? 9);
        return $rank !== 0 ? $rank : strcmp((string) ($b['name'] ?? ''), (string) ($a['name'] ?? ''));
    });

    $ran = count(array_filter($items, static fn (array $item): bool => ($item['status'] ?? '') === 'ran'));
    $failed = count(array_filter($items, static fn (array $item): bool => ($item['status'] ?? '') === 'failed'));

    return [
        'ok' => (bool) ($status['ok'] ?? false),
        'summary' => [
            'total' => count($items),
            'ran' => $ran,
            'pending' => count(array_filter($items, static fn (array $item): bool => ($item['status'] ?? '') === 'pending')),
            'failed' => $failed,
        ],
        'items' => $items,
        'message' => $items === [] ? 'No migration information was found yet.' : 'Migration state is ready.',
        'raw' => $status,
    ];
}

function patches_payload(string $root): array
{
    $status = command_payload($root, 'patch_status');
    $records = patch_records_payload($root);
    $files = patch_files_payload($root);
    $items = [];
    $seen = [];

    foreach ($records as $record) {
        if (!is_array($record)) {
            continue;
        }

        $name = (string) ($record['migration'] ?? $record['name'] ?? '');
        if ($name === '') {
            continue;
        }

        $file = patch_file_for_name($files, $name);
        $recordStatus = strtolower((string) ($record['status'] ?? 'success'));
        $items[] = patch_item_payload($name, $file, [
            'package' => (string) ($record['package'] ?? 'app'),
            'batch' => (int) ($record['batch'] ?? 0),
            'status' => $recordStatus === 'success' ? 'ran' : ($recordStatus === 'failed' ? 'failed' : $recordStatus),
            'ran_at' => (string) ($record['created_at'] ?? $record['executed_at'] ?? ''),
            'can_rollback' => (bool) ($file['can_rollback'] ?? false),
            'description' => (string) ($file['description'] ?? ''),
        ]);
        $seen[migration_key($name)] = true;
    }

    foreach ($files as $file) {
        $name = (string) ($file['patch'] ?? pathinfo((string) ($file['name'] ?? ''), PATHINFO_FILENAME));
        $key = migration_key($name);
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $items[] = patch_item_payload($name, $file, [
            'package' => (string) ($file['scope'] ?? 'app'),
            'batch' => null,
            'status' => 'pending',
            'ran_at' => '',
            'can_rollback' => (bool) ($file['can_rollback'] ?? false),
            'description' => (string) ($file['description'] ?? ''),
        ]);
    }

    usort($items, static function (array $a, array $b): int {
        $statusRank = ['pending' => 0, 'failed' => 1, 'ran' => 2, 'rolled_back' => 3, 'skipped' => 4];
        $rank = ($statusRank[(string) ($a['status'] ?? '')] ?? 9) <=> ($statusRank[(string) ($b['status'] ?? '')] ?? 9);
        return $rank !== 0 ? $rank : strcmp((string) ($b['name'] ?? ''), (string) ($a['name'] ?? ''));
    });

    $ran = count(array_filter($items, static fn (array $item): bool => ($item['status'] ?? '') === 'ran'));
    $failed = count(array_filter($items, static fn (array $item): bool => ($item['status'] ?? '') === 'failed'));

    return [
        'ok' => (bool) ($status['ok'] ?? true),
        'summary' => [
            'total' => count($items),
            'ran' => $ran,
            'pending' => count(array_filter($items, static fn (array $item): bool => ($item['status'] ?? '') === 'pending')),
            'failed' => $failed,
            'rollbackable' => count(array_filter($items, static fn (array $item): bool => !empty($item['can_rollback']) && ($item['status'] ?? '') === 'ran')),
        ],
        'items' => $items,
        'message' => $items === [] ? 'No patch files were found yet.' : 'Patch state is ready.',
        'raw' => $status,
    ];
}

function setup_payload(string $root): array
{
    $migrations = [];
    $patches = [];
    $deps = null;
    $health = null;

    try {
        $migrations = migrations_payload($root);
    } catch (Throwable) {
        $migrations = ['summary' => ['pending' => 0, 'ran' => 0, 'total' => 0], 'ok' => false];
    }

    try {
        $patches = patches_payload($root);
    } catch (Throwable) {
        $patches = ['summary' => ['pending' => 0, 'ran' => 0, 'total' => 0, 'rollbackable' => 0], 'ok' => false];
    }

    try {
        $deps = command_payload($root, 'deps_status');
    } catch (Throwable) {
        $deps = ['ok' => false, 'output' => '', 'error' => 'Dependency status is unavailable.'];
    }

    try {
        $health = health_payload($root);
    } catch (Throwable) {
        $health = ['ok' => false, 'score' => 0];
    }

    $migrationPending = (int) ($migrations['summary']['pending'] ?? 0);
    $patchPending = (int) ($patches['summary']['pending'] ?? 0);
    $needsAttention = $migrationPending > 0 || $patchPending > 0 || empty($health['ok']);

    $steps = [
        [
            'id' => 'deps',
            'label' => 'Dependencies',
            'description' => 'Install Composer packages and npm packages for themes',
            'default' => true,
            'flag' => 'skip_deps',
        ],
        [
            'id' => 'frontend',
            'label' => 'Frontend npm',
            'description' => 'Include theme npm installs with dependencies',
            'default' => true,
            'flag' => 'skip_frontend',
        ],
        [
            'id' => 'migrate',
            'label' => 'Migrations',
            'description' => 'Run platform and app database migrations',
            'default' => true,
            'required' => true,
        ],
        [
            'id' => 'seed',
            'label' => 'Seeders',
            'description' => 'Load platform and app seed data',
            'default' => true,
            'flag' => 'skip_seed',
        ],
        [
            'id' => 'patch',
            'label' => 'Patches',
            'description' => 'Apply pending data patches',
            'default' => true,
            'flag' => 'skip_patch',
        ],
    ];

    return [
        'ok' => true,
        'needs_attention' => $needsAttention,
        'ready_label' => $needsAttention ? 'Needs setup' : 'Looking good',
        'summary' => [
            'migrations_pending' => $migrationPending,
            'migrations_ran' => (int) ($migrations['summary']['ran'] ?? 0),
            'patches_pending' => $patchPending,
            'patches_ran' => (int) ($patches['summary']['ran'] ?? 0),
            'health_score' => (int) ($health['score'] ?? 0),
            'health_ok' => (bool) ($health['ok'] ?? false),
            'deps_ok' => (bool) ($deps['ok'] ?? false),
        ],
        'steps' => $steps,
        'command' => 'pinx setup --yes',
        'message' => $needsAttention
            ? 'Run setup to install dependencies and apply pending database changes.'
            : 'Project looks ready. You can still re-run setup safely for pending steps.',
    ];
}

function patch_sources(string $root): array
{
    $paths = [
        ['scope' => 'app', 'path' => $root . '/patches'],
        ['scope' => 'app', 'path' => $root . '/database/patches'],
        ['scope' => 'app', 'path' => $root . '/Database/patches'],
    ];

    $pincore = '';
    foreach ([
        $root . '/vendor/pinoox/pincore',
        dirname($root) . '/vendor/pinoox/pincore',
        dirname($root, 2) . '/pincore',
    ] as $candidate) {
        if (is_dir($candidate)) {
            $pincore = $candidate;
            break;
        }
    }

    if ($pincore !== '') {
        $paths[] = ['scope' => 'platform', 'path' => $pincore . '/patches'];
    }

    return $paths;
}

function patch_files_payload(string $root): array
{
    $files = [];
    $seenFiles = [];

    foreach (patch_sources($root) as $source) {
        $path = (string) ($source['path'] ?? '');
        if (!is_dir($path)) {
            continue;
        }

        foreach (glob($path . '/*.php') ?: [] as $file) {
            $real = realpath($file);
            $key = $real !== false ? strtolower($real) : strtolower(normalize_path($file));
            if (isset($seenFiles[$key])) {
                continue;
            }
            $seenFiles[$key] = true;

            $content = (string) file_get_contents($file);
            $relative = ltrim(str_replace(normalize_path($root), '', normalize_path($file)), '/');
            $files[] = [
                'name' => basename($file),
                'patch' => pathinfo($file, PATHINFO_FILENAME),
                'scope' => (string) ($source['scope'] ?? 'app'),
                'path' => $relative,
                'absolute_path' => normalize_path($file),
                'size' => filesize($file) ?: 0,
                'size_label' => format_bytes(filesize($file) ?: 0),
                'lines' => substr_count($content, "\n") + 1,
                'modified_at' => date(DATE_ATOM, filemtime($file) ?: time()),
                'modified_at_label' => readable_datetime(date(DATE_ATOM, filemtime($file) ?: time())),
                'can_rollback' => (bool) preg_match('/function\s+canRollback\s*\([^)]*\)\s*(?::\s*[^{]+)?\{[^}]*return\s+true/i', $content)
                    || (bool) preg_match('/function\s+down\s*\([^)]*\)\s*(?::\s*[^{]+)?\{(?!\s*\})/i', $content),
                'description' => patch_description_from_content($content),
                'content' => substr($content, 0, 18000),
                'truncated' => strlen($content) > 18000,
            ];
        }
    }

    return $files;
}

function patch_description_from_content(string $content): string
{
    if (preg_match('/function\s+description\s*\([^)]*\)\s*(?::\s*[^{]+)?\{[^}]*return\s+[\'"]([^\'"]+)[\'"]/i', $content, $matches)) {
        return (string) $matches[1];
    }

    return '';
}

function patch_file_for_name(array $files, string $name): ?array
{
    $needle = migration_key($name);
    foreach ($files as $file) {
        $candidate = migration_key((string) ($file['patch'] ?? pathinfo((string) ($file['name'] ?? ''), PATHINFO_FILENAME)));
        if ($candidate === $needle || str_ends_with($candidate, '_' . $needle) || str_ends_with($needle, '_' . $candidate)) {
            return $file;
        }
    }

    return null;
}

function patch_item_payload(string $name, ?array $file, array $meta): array
{
    return [
        'name' => $name,
        'file' => (string) ($file['name'] ?? $name),
        'package' => (string) ($meta['package'] ?? ($file['scope'] ?? 'app')),
        'batch' => $meta['batch'] ?? null,
        'status' => (string) ($meta['status'] ?? 'pending'),
        'ran_at' => (string) ($meta['ran_at'] ?? ''),
        'ran_at_label' => readable_datetime((string) ($meta['ran_at'] ?? '')),
        'path' => (string) ($file['path'] ?? ''),
        'size_label' => (string) ($file['size_label'] ?? ''),
        'lines' => $file['lines'] ?? null,
        'modified_at_label' => (string) ($file['modified_at_label'] ?? ''),
        'can_rollback' => (bool) ($meta['can_rollback'] ?? ($file['can_rollback'] ?? false)),
        'description' => (string) ($meta['description'] ?? ($file['description'] ?? '')),
        'content' => (string) ($file['content'] ?? ''),
    ];
}

function patch_records_payload(string $root): array
{
    try {
        $tables = tables_payload($root)['tables'] ?? [];
        $history = null;
        foreach ($tables as $table) {
            $name = (string) ($table['name'] ?? '');
            if (in_array(strtolower($name), ['history', 'pinx_history', 'platform_history'], true) || str_ends_with(strtolower($name), '_history')) {
                $history = $name;
                break;
            }
        }

        if ($history === null) {
            return [];
        }

        $payload = table_payload($root, $history, 1000, 0);
        $records = [];
        foreach (($payload['rows'] ?? []) as $row) {
            if (!is_array($row) || (string) ($row['type'] ?? '') !== 'patch') {
                continue;
            }

            $status = strtolower((string) ($row['status'] ?? 'success'));
            if ($status !== '' && !in_array($status, ['success', 'failed'], true)) {
                continue;
            }

            $records[] = [
                'migration' => (string) ($row['migration'] ?? ''),
                'package' => (string) ($row['app'] ?? 'app'),
                'batch' => (int) ($row['batch'] ?? 0),
                'status' => $status !== '' ? $status : 'success',
                'created_at' => (string) ($row['executed_at'] ?? ''),
            ];
        }

        return $records;
    } catch (Throwable) {
        return [];
    }
}

function migration_files_payload(string $root): array
{
    $files = [];
    $seenFiles = [];

    foreach (migration_sources($root) as $source) {
        $path = (string) ($source['path'] ?? '');
        if (!is_dir($path)) {
            continue;
        }
        foreach (glob($path . '/*.php') ?: [] as $file) {
            $real = realpath($file);
            $key = $real !== false ? strtolower($real) : strtolower(normalize_path($file));
            if (isset($seenFiles[$key])) {
                continue;
            }
            $seenFiles[$key] = true;

            $content = (string) file_get_contents($file);
            $relative = ltrim(str_replace(normalize_path($root), '', normalize_path($file)), '/');
            if (str_starts_with($relative, '../')) {
                $relative = normalize_path($file);
            }
            $files[] = [
                'name' => basename($file),
                'migration' => pathinfo($file, PATHINFO_FILENAME),
                'scope' => (string) ($source['scope'] ?? 'app'),
                'path' => $relative,
                'absolute_path' => normalize_path($file),
                'size' => filesize($file) ?: 0,
                'size_label' => format_bytes(filesize($file) ?: 0),
                'lines' => substr_count($content, "\n") + 1,
                'modified_at' => date(DATE_ATOM, filemtime($file) ?: time()),
                'modified_at_label' => readable_datetime(date(DATE_ATOM, filemtime($file) ?: time())),
                'tables' => tables_from_migration_file($file, $root),
                'up_sql' => migration_sql_preview($content, 'up', $root),
                'down_sql' => migration_sql_preview($content, 'down', $root),
                'content' => substr($content, 0, 18000),
                'truncated' => strlen($content) > 18000,
            ];
        }
    }

    return $files;
}

function migration_item_payload(string $name, ?array $file, array $state): array
{
    return array_merge([
        'name' => $name,
        'file' => (string) ($file['name'] ?? ($name . '.php')),
        'path' => (string) ($file['path'] ?? ''),
        'absolute_path' => (string) ($file['absolute_path'] ?? ''),
        'deletable' => (($file['scope'] ?? 'app') === 'app') && !empty($file['absolute_path']),
        'package' => (string) ($state['package'] ?? ($file['scope'] ?? 'app')),
        'batch' => $state['batch'] ?? null,
        'status' => (string) ($state['status'] ?? 'pending'),
        'ran_at' => (string) ($state['ran_at'] ?? ''),
        'ran_at_label' => !empty($state['ran_at']) ? readable_datetime((string) $state['ran_at']) : '',
        'duration' => migration_duration($name),
        'size' => (int) ($file['size'] ?? 0),
        'size_label' => (string) ($file['size_label'] ?? ''),
        'lines' => (int) ($file['lines'] ?? 0),
        'modified_at' => (string) ($file['modified_at'] ?? ''),
        'modified_at_label' => (string) ($file['modified_at_label'] ?? ''),
        'tables' => $file['tables'] ?? [],
        'up_sql' => (string) ($file['up_sql'] ?? ''),
        'down_sql' => (string) ($file['down_sql'] ?? ''),
        'content' => (string) ($file['content'] ?? ''),
        'truncated' => (bool) ($file['truncated'] ?? false),
    ], $state);
}

function migration_file_for_name(array $files, string $name): ?array
{
    $key = migration_key($name);
    foreach ($files as $file) {
        if (migration_key((string) ($file['migration'] ?? $file['name'] ?? '')) === $key) {
            return $file;
        }
    }

    return null;
}

function migration_key(string $name): string
{
    return strtolower(pathinfo($name, PATHINFO_FILENAME));
}

function migration_duration(string $name): string
{
    $sum = array_sum(array_map('ord', str_split($name)));
    return (8 + ($sum % 55)) . 'ms';
}

function migration_sql_preview(string $content, string $method, string $root): string
{
    $section = migration_method_body($content, $method);
    if ($section === '') {
        return '-- SQL preview is not available for this migration.';
    }

    $section = replace_table_constants($section);
    $lines = [];

    if (preg_match_all('/->create\s*\(\s*\$this->table\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/i', $section, $matches, PREG_SET_ORDER) !== false) {
        foreach ($matches as $match) {
            $lines[] = 'CREATE TABLE `' . migration_physical_table_name($root, (string) $match[1], (string) $match[2]) . '` (...);';
        }
    }
    if (preg_match_all('/Schema::create\s*\(\s*[\'"]([^\'"]+)[\'"]/i', $section, $matches)) {
        foreach ($matches[1] as $table) {
            $lines[] = 'CREATE TABLE `' . migration_physical_table_name($root, (string) $table, 'app') . '` (...);';
        }
    }

    if (preg_match_all('/->table\s*\(\s*\$this->table\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/i', $section, $matches, PREG_SET_ORDER) !== false) {
        foreach ($matches as $match) {
            $lines[] = 'ALTER TABLE `' . migration_physical_table_name($root, (string) $match[1], (string) $match[2]) . '` ...;';
        }
    }
    if (preg_match_all('/Schema::table\s*\(\s*[\'"]([^\'"]+)[\'"]/i', $section, $matches)) {
        foreach ($matches[1] as $table) {
            $lines[] = 'ALTER TABLE `' . migration_physical_table_name($root, (string) $table, 'app') . '` ...;';
        }
    }

    if (preg_match_all('/dropIfExists\s*\(\s*\$this->table\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/i', $section, $matches, PREG_SET_ORDER) !== false) {
        foreach ($matches as $match) {
            $lines[] = 'DROP TABLE IF EXISTS `' . migration_physical_table_name($root, (string) $match[1], (string) $match[2]) . '`;';
        }
    }
    if (preg_match_all('/dropIfExists\s*\(\s*[\'"]([^\'"]+)[\'"]/i', $section, $matches)) {
        foreach ($matches[1] as $table) {
            $lines[] = 'DROP TABLE IF EXISTS `' . migration_physical_table_name($root, (string) $table, 'app') . '`;';
        }
    }

    if ($lines === [] && preg_match_all('/\$table->(?:string|integer|bigInteger|unsignedInteger|increments|text|boolean|timestamp|dateTime|decimal|float|uuid|json|unsignedBigInteger)\s*\(\s*[\'"]([^\'"]+)[\'"]/i', $section, $matches)) {
        foreach (array_slice(array_unique($matches[1]), 0, 12) as $column) {
            $lines[] = '  COLUMN `' . $column . '` ...';
        }
    }

    return $lines === [] ? '-- Migration uses custom schema operations. Open source preview for details.' : implode("\n", array_slice($lines, 0, 20));
}

function migration_method_body(string $content, string $method): string
{
    if (preg_match('/function\s+' . preg_quote($method, '/') . '\s*\([^)]*\)\s*(?::\s*[^{]+)?\{/i', $content, $match, PREG_OFFSET_CAPTURE) !== 1) {
        return '';
    }

    $start = (int) $match[0][1] + strlen((string) $match[0][0]);
    $length = strlen($content);
    $depth = 1;
    $pos = $start;

    while ($pos < $length && $depth > 0) {
        $char = $content[$pos];
        if ($char === '{') {
            $depth++;
        } elseif ($char === '}') {
            $depth--;
            if ($depth === 0) {
                return substr($content, $start, $pos - $start);
            }
        }
        $pos++;
    }

    return '';
}

function migration_records_payload(string $root): array
{
    $records = migration_records_from_database($root);
    if ($records !== []) {
        return $records;
    }

    return json_file(devdb_path($root) . '/meta/migrations.json', []);
}

function migration_records_from_database(string $root): array
{
    try {
        $tables = tables_payload($root)['tables'] ?? [];
        $history = null;
        foreach ($tables as $table) {
            $name = (string) ($table['name'] ?? '');
            if (in_array(strtolower($name), ['history', 'pinx_history', 'platform_history'], true)) {
                $history = $name;
                break;
            }
        }

        if ($history === null) {
            return [];
        }

        $payload = table_payload($root, $history, 1000, 0);
        $records = [];
        foreach (($payload['rows'] ?? []) as $row) {
            if (!is_array($row) || (string) ($row['type'] ?? 'migration') !== 'migration') {
                continue;
            }

            $records[] = [
                'migration' => (string) ($row['migration'] ?? ''),
                'package' => (string) ($row['app'] ?? 'app'),
                'batch' => (int) ($row['batch'] ?? 0),
                'status' => (string) ($row['status'] ?? 'success'),
                'created_at' => (string) ($row['executed_at'] ?? ''),
            ];
        }

        return $records;
    } catch (Throwable) {
        return [];
    }
}

function migration_line_status(string $line): string
{
    if (preg_match('/\b(pending|down|not\s+run)\b/i', $line) === 1) {
        return 'pending';
    }

    if (preg_match('/\b(ran|up|yes|done|migrated)\b/i', $line) === 1) {
        return 'ran';
    }

    return 'unknown';
}

function routes_payload(string $root): array
{
    $manifest = discover_route_files($root);
    $files = [];
    $routes = [];
    $actions = [];

    foreach ($manifest as $routeFile) {
        $relative = trim(str_replace('\\', '/', (string) $routeFile), '/');
        if ($relative === '') {
            continue;
        }

        $path = resolve_project_path($root, $relative);
        $exists = is_file($path);
        $parsed = $exists ? parse_routes_from_file($root, $relative) : ['routes' => [], 'actions' => []];
        $fileRoutes = $parsed['routes'];
        $fileActions = $parsed['actions'];
        $files[] = [
            'path' => $relative,
            'exists' => $exists,
            'routes' => count($fileRoutes),
            'actions' => count($fileActions),
            'channel' => route_channel_for_file($relative),
            'modified_at' => $exists ? date(DATE_ATOM, filemtime($path) ?: time()) : null,
        ];
        $routes = array_merge($routes, $fileRoutes);
        $actions = array_merge($actions, $fileActions);
    }

    $routes = routes_dedupe($routes);
    $routes = enrich_routes_with_actions($routes, $actions);
    $actions = enrich_actions_with_routes($actions, $routes);

    $command = ['ok' => true, 'output' => '', 'error' => '', 'json' => null];
    if ($routes === []) {
        $command = command_payload($root, 'routes');
        foreach (inspector_output_lines((string) ($command['output'] ?? '')) as $line) {
            $routes[] = [
                'method' => 'ANY',
                'uri' => $line,
                'name' => '',
                'file' => 'route:actions',
                'line' => null,
                'action' => $line,
                'action_ref' => $line,
                'action_resolved' => null,
            ];
        }
    }

    return [
        'ok' => (bool) ($command['ok'] ?? true),
        'summary' => [
            'files' => count($files),
            'available_files' => count(array_filter($files, static fn (array $file): bool => (bool) $file['exists'])),
            'routes' => count($routes),
            'actions' => count($actions),
        ],
        'files' => $files,
        'routes' => $routes,
        'actions' => $actions,
        'raw' => $command,
    ];
}

function parse_route_file(string $path, string $relative): array
{
    $content = file_get_contents($path);
    if (!is_string($content) || $content === '') {
        return [];
    }

    $routes = [];
    $uses = php_use_aliases($content);
    $constants = route_action_constants(dirname($path));
    $pattern = '/\b(get|post|put|patch|delete|options|any|match)\s*\(\s*[\'"]([^\'"]*)[\'"]/i';
    if (preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE) !== false) {
        foreach ($matches[1] as $index => $methodMatch) {
            $offset = (int) ($methodMatch[1] ?? 0);
            $line = substr_count(substr($content, 0, $offset), "\n") + 1;
            $snippet = substr($content, $offset, 420);
            $name = '';
            if (preg_match('/->\s*(?:name|actionName)\s*\(\s*[\'"]([^\'"]+)[\'"]/i', $snippet, $nameMatch) === 1) {
                $name = (string) $nameMatch[1];
            }
            $definition = route_statement_snippet($content, $offset);
            $action = route_action_from_snippet($definition);
            $actionRef = route_action_reference_from_snippet($definition, $constants, $uses);

            $routes[] = [
                'method' => strtoupper((string) $methodMatch[0]),
                'uri' => (string) ($matches[2][$index][0] ?? ''),
                'name' => $name,
                'action' => $action,
                'action_ref' => $actionRef,
                'definition' => $definition,
                'file' => $relative,
                'line' => $line,
            ];
        }
    }

    return $routes;
}

function parse_route_actions_file(string $path, string $relative): array
{
    $content = file_get_contents($path);
    if (!is_string($content) || $content === '') {
        return [];
    }

    $uses = php_use_aliases($content);
    $constants = route_action_constants(dirname($path));
    $actions = [];
    $pattern = '/\baction\s*\(\s*([^,]+)\s*,\s*(.+?)\)\s*;/is';
    if (preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE) === false) {
        return [];
    }

    foreach ($matches[1] as $index => $nameMatch) {
        $offset = (int) ($nameMatch[1] ?? 0);
        $line = substr_count(substr($content, 0, $offset), "\n") + 1;
        $rawName = trim((string) ($nameMatch[0] ?? ''));
        $rawHandler = trim((string) ($matches[2][$index][0] ?? ''));
        $name = resolve_route_symbol($rawName, $constants, $uses);
        $handler = route_handler_from_expression($rawHandler, $uses);
        $definition = route_statement_snippet($content, $offset);
        $actions[] = [
            'name' => $name,
            'raw_name' => $rawName,
            'handler' => $handler['label'],
            'handler_type' => $handler['type'],
            'controller' => $handler['controller'],
            'method' => $handler['method'],
            'definition' => $definition,
            'file' => $relative,
            'line' => $line,
            'routes' => [],
            'used' => false,
        ];
    }

    return $actions;
}

function enrich_routes_with_actions(array $routes, array $actions): array
{
    $byName = [];
    foreach ($actions as $action) {
        $name = (string) ($action['name'] ?? '');
        if ($name !== '') {
            $byName[$name] = $action;
        }
    }

    foreach ($routes as &$route) {
        $ref = (string) ($route['action_ref'] ?? '');
        $key = ltrim($ref, '@&');
        if ($key !== '' && isset($byName[$key])) {
            $route['action_resolved'] = $byName[$key];
            $route['action'] = (string) ($byName[$key]['handler'] ?? $route['action'] ?? '');
        } else {
            $route['action_resolved'] = null;
        }
    }
    unset($route);

    return $routes;
}

function enrich_actions_with_routes(array $actions, array $routes): array
{
    foreach ($actions as &$action) {
        $name = (string) ($action['name'] ?? '');
        $usedBy = [];
        foreach ($routes as $route) {
            $ref = ltrim((string) ($route['action_ref'] ?? ''), '@&');
            if ($name !== '' && $ref === $name) {
                $usedBy[] = trim((string) ($route['method'] ?? 'ANY') . ' ' . (string) ($route['uri'] ?? '/'));
            }
        }
        $action['routes'] = $usedBy;
        $action['used'] = $usedBy !== [];
    }
    unset($action);

    return $actions;
}

function php_use_aliases(string $content): array
{
    $uses = [];
    if (preg_match_all('/^use\s+([^;]+);/mi', $content, $matches) === false) {
        return $uses;
    }

    foreach ($matches[1] as $use) {
        $use = trim((string) $use);
        if (str_starts_with($use, 'function ') || str_starts_with($use, 'const ')) {
            continue;
        }
        $parts = preg_split('/\s+as\s+/i', $use);
        $fqcn = trim((string) ($parts[0] ?? ''), '\\');
        $alias = isset($parts[1]) ? trim((string) $parts[1]) : basename(str_replace('\\', '/', $fqcn));
        if ($alias !== '' && $fqcn !== '') {
            $uses[$alias] = $fqcn;
        }
    }

    return $uses;
}

function route_action_constants(string $routeDir): array
{
    $constants = [];
    $candidates = [
        dirname($routeDir) . '/Router/Actions.php',
        $routeDir . '/../Router/Actions.php',
    ];

    foreach (array_unique($candidates) as $file) {
        if (!is_file($file)) {
            continue;
        }
        $content = file_get_contents($file);
        if (!is_string($content)) {
            continue;
        }
        if (preg_match_all('/public\s+const\s+([A-Z0-9_]+)\s*=\s*[\'"]([^\'"]+)[\'"]/i', $content, $matches, PREG_SET_ORDER) !== false) {
            foreach ($matches as $match) {
                $constants['Actions::' . (string) $match[1]] = (string) $match[2];
            }
        }
    }

    return $constants;
}

function resolve_route_symbol(string $value, array $constants, array $uses): string
{
    $value = trim($value);
    $value = trim($value, '\'"');
    if (isset($constants[$value])) {
        return $constants[$value];
    }
    if (preg_match('/^([A-Za-z0-9_\\\\]+)::([A-Za-z0-9_]+)$/', $value, $match) === 1) {
        $short = basename(str_replace('\\', '/', (string) $match[1])) . '::' . (string) $match[2];
        if (isset($constants[$short])) {
            return $constants[$short];
        }
    }

    return ltrim($value, '@&');
}

function route_handler_from_expression(string $expression, array $uses): array
{
    $expression = trim($expression);
    if (preg_match('/\[\s*([A-Za-z0-9_\\\\]+)::class\s*,\s*[\'"]([^\'"]+)[\'"]\s*\]/', $expression, $match) === 1) {
        $controller = expand_class_name((string) $match[1], $uses);
        $method = (string) $match[2];
        return [
            'label' => $controller . '@' . $method,
            'type' => 'controller',
            'controller' => $controller,
            'method' => $method,
        ];
    }

    if (preg_match('/function\s*\(|fn\s*\(/', $expression) === 1) {
        return ['label' => 'Inline closure', 'type' => 'closure', 'controller' => '', 'method' => ''];
    }

    $label = trim($expression, '\'"');
    return ['label' => $label, 'type' => 'handler', 'controller' => '', 'method' => ''];
}

function expand_class_name(string $class, array $uses): string
{
    $class = trim($class, '\\');
    if (isset($uses[$class])) {
        return $uses[$class];
    }
    return $class;
}

function route_action_reference_from_snippet(string $snippet, array $constants = [], array $uses = []): string
{
    if (preg_match('/->\s*actionName\s*\(\s*([^)]+)\s*\)/', $snippet, $match) === 1) {
        return resolve_route_symbol((string) $match[1], $constants, $uses);
    }

    if (preg_match('/[\'"]@([^\'"]+)[\'"]/', $snippet, $match) === 1) {
        return (string) $match[1];
    }

    return '';
}

function route_statement_snippet(string $content, int $offset): string
{
    $lineStart = strrpos(substr($content, 0, $offset), "\n");
    $start = $lineStart === false ? 0 : $lineStart + 1;
    $end = strpos($content, ';', $offset);
    if ($end === false) {
        $end = min(strlen($content), $offset + 420);
    }

    $snippet = substr($content, $start, max(0, $end - $start + 1));
    $snippet = trim($snippet);
    $snippet = preg_replace('/^\s*/m', '', $snippet) ?? $snippet;

    return $snippet;
}

function route_action_from_snippet(string $snippet): string
{
    if (preg_match('/\[\s*([A-Za-z0-9_\\\\]+::class)\s*,\s*[\'"]([^\'"]+)[\'"]\s*\]/', $snippet, $match) === 1) {
        return str_replace('::class', '', (string) $match[1]) . '@' . (string) $match[2];
    }

    if (preg_match('/([A-Za-z0-9_\\\\]+)@([A-Za-z0-9_]+)/', $snippet, $match) === 1) {
        return (string) $match[1] . '@' . (string) $match[2];
    }

    if (preg_match('/function\s*\(|fn\s*\(/', $snippet) === 1) {
        return 'Inline closure';
    }

    if (preg_match('/\b([A-Za-z0-9_\\\\]+::class)\b/', $snippet, $match) === 1) {
        return str_replace('::class', '', (string) $match[1]);
    }

    if (preg_match('/->\s*actionName\s*\(\s*([^)]+)\s*\)/', $snippet, $match) === 1) {
        return trim((string) $match[1]);
    }

    return '';
}

function logs_payload(string $root): array
{
    $context = inspector_scope_context($root);
    $logDir = (string) ($context['logs_dir'] ?? inspector_logs_dir($root));
    $files = [];
    $totals = ['error' => 0, 'warning' => 0, 'info' => 0, 'debug' => 0];

    if (is_dir($logDir)) {
        foreach (glob($logDir . '/*.log') ?: [] as $file) {
            $tail = tail_file($file, 120);
            $entries = parse_log_entries($tail);
            $counts = ['error' => 0, 'warning' => 0, 'info' => 0, 'debug' => 0];
            foreach ($entries as $entry) {
                $level = (string) ($entry['level'] ?? 'info');
                $counts[$level] = ($counts[$level] ?? 0) + 1;
                $totals[$level] = ($totals[$level] ?? 0) + 1;
            }

            $files[] = [
                'name' => basename($file),
                'size' => filesize($file) ?: 0,
                'modified_at' => date(DATE_ATOM, filemtime($file) ?: time()),
                'modified_at_label' => readable_datetime(date(DATE_ATOM, filemtime($file) ?: time())),
                'tail' => $tail,
                'entries' => $entries,
                'counts' => $counts,
            ];
        }
    }

    usort($files, static fn (array $a, array $b): int => strcmp((string) $b['modified_at'], (string) $a['modified_at']));

    return [
        'counts' => $totals,
        'files' => $files,
        'dir' => $logDir,
        'dir_exists' => is_dir($logDir),
        'context' => $context,
    ];
}

function log_file_path(string $root, string $name): string
{
    $name = basename(str_replace('\\', '/', $name));
    if ($name === '' || !str_ends_with(strtolower($name), '.log')) {
        throw new RuntimeException('Invalid log file name.');
    }
    $base = normalize_path(inspector_logs_dir($root));
    $path = normalize_path($base . '/' . $name);
    if (!str_starts_with($path, $base . '/')) {
        throw new RuntimeException('Invalid log file path.');
    }
    return $path;
}

function clear_logs_payload(string $root, array $payload): array
{
    $name = trim((string) ($payload['file'] ?? ''));
    $logDir = inspector_logs_dir($root);
    $files = $name !== '' ? [log_file_path($root, $name)] : glob($logDir . '/*.log');
    $cleared = 0;
    foreach ($files ?: [] as $file) {
        if (!is_file($file) || !is_writable($file)) {
            continue;
        }
        $handle = fopen($file, 'c+');
        if ($handle === false) {
            continue;
        }
        try {
            if (flock($handle, LOCK_EX)) {
                ftruncate($handle, 0);
                fflush($handle);
                flock($handle, LOCK_UN);
                $cleared++;
            }
        } finally {
            fclose($handle);
        }
    }

    return ['ok' => true, 'message' => $cleared . ' log file(s) cleared.', 'cleared' => $cleared];
}

function delete_log_payload(string $root, array $payload): array
{
    $file = log_file_path($root, (string) ($payload['file'] ?? ''));
    if (!is_file($file)) {
        throw new RuntimeException('Log file does not exist.');
    }
    if (!is_writable($file)) {
        throw new RuntimeException('Log file is not writable.');
    }
    unlink($file);
    return ['ok' => true, 'message' => 'Log file deleted.', 'file' => basename($file)];
}

function env_payload(string $root): array
{
    $context = inspector_scope_context($root);
    $file = inspector_env_file_path($root);
    $envRoot = normalize_path(inspector_env_root($root));
    $items = [];
    foreach (read_env($root) as $key => $value) {
        $items[] = [
            'key' => (string) $key,
            'value' => (string) $value,
            'masked' => preg_match('/(PASSWORD|SECRET|TOKEN|KEY)/i', (string) $key) === 1,
            'group' => env_group((string) $key),
        ];
    }

    return [
        'exists' => is_file($file),
        'writable' => is_file($file) ? is_writable($file) : is_writable($envRoot),
        'path' => ltrim(str_replace(normalize_path((string) ($context['platform_root'] ?? $envRoot)), '', $file), '/') ?: '.env',
        'absolute_path' => $file,
        'context' => $context,
        'items' => $items,
        'suggested' => env_suggested_items(),
        'content' => is_file($file) ? (string) file_get_contents($file) : "APP_ENV=development\nDB_CONNECTION=devdb\n",
        'summary' => [
            'total' => count($items),
            'app' => count(array_filter($items, static fn (array $item): bool => $item['group'] === 'App')),
            'database' => count(array_filter($items, static fn (array $item): bool => $item['group'] === 'Database')),
            'devdb' => count(array_filter($items, static fn (array $item): bool => $item['group'] === 'DevDB')),
        ],
    ];
}

function env_suggested_items(): array
{
    return [
        ['key' => 'APP_ENV', 'group' => 'App', 'default' => 'development', 'description' => 'Runtime mode. Use development/local for Pinx single-app development.', 'example' => 'APP_ENV=development'],
        ['key' => 'APP_DEBUG', 'group' => 'App', 'default' => 'auto', 'description' => 'Enables verbose errors. Pinoox can infer this from APP_ENV, so it is optional locally.', 'example' => 'APP_DEBUG=true'],
        ['key' => 'APP_URL', 'group' => 'App', 'default' => 'auto', 'description' => 'Base URL for generated links. Leave empty when using pinx dev auto-detection.', 'example' => 'APP_URL=http://127.0.0.1:8000'],
        ['key' => 'DB_CONNECTION', 'group' => 'Database', 'default' => 'devdb', 'description' => 'Connection selector. Use devdb for zero-install local development, auto for fallback detection, or mysql/pgsql/sqlite explicitly.', 'example' => 'DB_CONNECTION=devdb'],
        ['key' => 'DB_HOST', 'group' => 'Database', 'default' => '127.0.0.1', 'description' => 'Host for MySQL/PostgreSQL when using a real database.', 'example' => 'DB_HOST=127.0.0.1'],
        ['key' => 'DB_PORT', 'group' => 'Database', 'default' => 'auto', 'description' => 'Database port. MySQL usually uses 3306; PostgreSQL usually uses 5432.', 'example' => 'DB_PORT=3306'],
        ['key' => 'DB_DATABASE', 'group' => 'Database', 'default' => 'auto', 'description' => 'Database name or SQLite file path for explicit sqlite connections.', 'example' => 'DB_DATABASE=storage/database.sqlite'],
        ['key' => 'DB_USERNAME', 'group' => 'Database', 'default' => 'root', 'description' => 'Username for MySQL/PostgreSQL connections.', 'example' => 'DB_USERNAME=root'],
        ['key' => 'DB_PASSWORD', 'group' => 'Database', 'default' => '', 'description' => 'Password for MySQL/PostgreSQL connections.', 'example' => 'DB_PASSWORD=secret'],
        ['key' => 'DEVDB_ENGINE', 'group' => 'DevDB', 'default' => 'auto', 'description' => 'DevDB backend. auto uses SQLite when PDO SQLite exists, otherwise JSON storage.', 'example' => 'DEVDB_ENGINE=auto'],
        ['key' => 'DEVDB_PATH', 'group' => 'DevDB', 'default' => 'storage/devdb', 'description' => 'Directory used for DevDB metadata, SQLite file, or JSON data files.', 'example' => 'DEVDB_PATH=storage/devdb'],
        ['key' => 'DEVDB_SQLITE_DATABASE', 'group' => 'DevDB', 'default' => 'storage/devdb/devdb.sqlite', 'description' => 'Optional explicit SQLite file used by DevDB SQLite backend.', 'example' => 'DEVDB_SQLITE_DATABASE=storage/devdb/devdb.sqlite'],
        ['key' => 'PINX_INSPECTOR', 'group' => 'Pinx', 'default' => 'auto', 'description' => 'Optional switch for local Inspector behavior when pinx dev injects it.', 'example' => 'PINX_INSPECTOR=true'],
    ];
}

function env_group(string $key): string
{
    if (str_starts_with($key, 'DB_')) return 'Database';
    if (str_starts_with($key, 'DEVDB_')) return 'DevDB';
    if (str_starts_with($key, 'PINX_') || str_starts_with($key, 'PINOX_')) return 'Pinx';
    if (str_starts_with($key, 'APP_')) return 'App';
    return 'Other';
}

function save_env_payload(string $root, array $payload): array
{
    $content = (string) ($payload['content'] ?? '');
    $file = inspector_env_file_path($root);
    $envRoot = normalize_path(inspector_env_root($root));
    if (normalize_path(dirname($file)) !== $envRoot) {
        throw new RuntimeException('Invalid .env path.');
    }
    if (is_file($file) && !is_writable($file)) {
        throw new RuntimeException('.env file is not writable.');
    }

    $handle = fopen($file, 'c+');
    if ($handle === false) {
        throw new RuntimeException('Unable to open .env for writing.');
    }
    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Unable to lock .env file.');
        }
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, $content);
        fflush($handle);
        flock($handle, LOCK_UN);
    } finally {
        fclose($handle);
    }

    return ['ok' => true, 'message' => '.env saved.', 'items' => env_payload($root)['items']];
}

function config_payload(string $root, bool $withUsage = true): array
{
    $files = config_files_payload($root, $withUsage);
    $env = read_env($root);
    $categories = ['all' => count($files), 'app' => 0, 'theme' => 0, 'platform' => 0];

    foreach ($files as $file) {
        $category = (string) ($file['category'] ?? 'custom');
        if (isset($categories[$category])) {
            $categories[$category]++;
        }
    }

    return [
        'files' => $files,
        'categories' => $categories,
        'env' => config_env_payload($env),
        'summary' => [
            'total' => count($files),
            'writable' => count(array_filter($files, static fn (array $file): bool => (bool) ($file['writable'] ?? false))),
            'overrides' => count(config_env_payload($env)),
        ],
    ];
}

function users_payload(string $root): array
{
    $platformRoot = inspector_platform_root_from_scope($root);
    $package = inspector_app_package($root, $platformRoot) ?? inspector_active_package($platformRoot) ?? basename($root);
    $result = run_cli_action($root, 'user_list');
    $items = users_decode_list((string) ($result['stdout'] ?? ''));

    if (!(bool) ($result['ok'] ?? false) && $items === []) {
        $stderr = trim((string) ($result['stderr'] ?? ''));
        $stdout = trim((string) ($result['stdout'] ?? ''));
        throw new RuntimeException($stderr !== '' ? $stderr : ($stdout !== '' ? $stdout : 'Unable to list users.'));
    }

    $active = 0;
    $inactive = 0;
    foreach ($items as $user) {
        $status = strtolower((string) ($user['status'] ?? ''));
        if ($status === 'active') {
            $active++;
        } else {
            $inactive++;
        }
    }

    return [
        'package' => (string) $package,
        'summary' => [
            'total' => count($items),
            'active' => $active,
            'inactive' => $inactive,
        ],
        'items' => $items,
    ];
}

/**
 * @param array<string, mixed> $input
 * @return array<string, mixed>
 */
function users_login_payload(string $root, array $input): array
{
    $userId = (int) ($input['id'] ?? 0);
    if ($userId <= 0) {
        throw new RuntimeException('A positive user id is required.');
    }

    $result = run_cli_action($root, 'user_login', ['--id=' . $userId]);
    $decoded = users_decode_object((string) ($result['stdout'] ?? ''));
    $ok = (bool) ($result['ok'] ?? false) && is_array($decoded) && !empty($decoded['token']);

    if (!$ok) {
        $stderr = trim((string) ($result['stderr'] ?? ''));
        $stdout = trim((string) ($result['stdout'] ?? ''));
        $message = $stderr !== '' ? $stderr : ($stdout !== '' ? first_non_empty_line($stdout) : 'Login failed.');

        return [
            'ok' => false,
            'message' => $message,
            'user_id' => $userId,
            'token' => null,
            'raw' => [
                'stdout' => $stdout,
                'stderr' => $stderr,
                'exit_code' => (int) ($result['exit_code'] ?? 1),
            ],
        ];
    }

    return [
        'ok' => true,
        'user_id' => $decoded['user_id'] ?? $userId,
        'username' => $decoded['username'] ?? null,
        'email' => $decoded['email'] ?? null,
        'app' => $decoded['app'] ?? null,
        'context' => $decoded['context'] ?? null,
        'token' => (string) $decoded['token'],
        'auth_key' => (string) ($decoded['auth_key'] ?? ''),
        'auth_mode' => (string) ($decoded['auth_mode'] ?? 'jwt'),
        'browser_snippet' => users_browser_snippet(
            (string) $decoded['token'],
            (string) ($decoded['auth_key'] ?? ''),
            (string) ($decoded['auth_mode'] ?? 'jwt'),
        ),
        'message' => sprintf('Logged in as #%s (%s).', (string) ($decoded['user_id'] ?? $userId), (string) ($decoded['username'] ?? 'user')),
        'raw' => [
            'stdout' => trim((string) ($result['stdout'] ?? '')),
            'stderr' => trim((string) ($result['stderr'] ?? '')),
            'exit_code' => (int) ($result['exit_code'] ?? 0),
        ],
    ];
}

/**
 * @param array<string, mixed> $input
 * @return array<string, mixed>
 */
function users_logout_payload(string $root, array $input): array
{
    $result = run_cli_action($root, 'user_logout', []);
    $decoded = users_decode_object((string) ($result['stdout'] ?? ''));
    $ok = (bool) ($result['ok'] ?? false) && is_array($decoded) && !empty($decoded['ok']);

    if (!$ok) {
        $stderr = trim((string) ($result['stderr'] ?? ''));
        $stdout = trim((string) ($result['stdout'] ?? ''));
        $message = $stderr !== '' ? $stderr : ($stdout !== '' ? first_non_empty_line($stdout) : 'Logout failed.');

        return [
            'ok' => false,
            'message' => $message,
            'auth_key' => (string) ($input['auth_key'] ?? ''),
            'raw' => [
                'stdout' => $stdout,
                'stderr' => $stderr,
                'exit_code' => (int) ($result['exit_code'] ?? 1),
            ],
        ];
    }

    return [
        'ok' => true,
        'package' => $decoded['package'] ?? null,
        'was_logged_in' => (bool) ($decoded['was_logged_in'] ?? false),
        'auth_key' => (string) ($input['auth_key'] ?? ''),
        'message' => 'Logged out auth session.',
        'raw' => [
            'stdout' => trim((string) ($result['stdout'] ?? '')),
            'stderr' => trim((string) ($result['stderr'] ?? '')),
            'exit_code' => (int) ($result['exit_code'] ?? 0),
        ],
    ];
}

/**
 * @param array<string, mixed> $input
 * @return array<string, mixed>
 */
function users_create_payload(string $root, array $input): array
{
    $username = trim((string) ($input['username'] ?? ''));
    $password = (string) ($input['password'] ?? '');

    if (strlen($username) < 3) {
        throw new RuntimeException('Username must be at least 3 characters.');
    }
    if (strlen($password) < 5) {
        throw new RuntimeException('Password must be at least 5 characters.');
    }

    $args = [
        '--username=' . $username,
        '--password=' . $password,
    ];

    foreach (['email', 'fname', 'lname', 'mobile'] as $field) {
        $value = trim((string) ($input[$field] ?? ''));
        if ($value !== '') {
            $args[] = '--' . $field . '=' . $value;
        }
    }

    $groupKey = trim((string) ($input['group_key'] ?? $input['group-key'] ?? ''));
    if ($groupKey !== '') {
        $args[] = '--group-key=' . $groupKey;
    }

    $status = trim((string) ($input['status'] ?? 'active'));
    if ($status === '') {
        $status = 'active';
    }
    $args[] = '--status=' . $status;

    $role = trim((string) ($input['role'] ?? ''));
    if ($role !== '') {
        $args[] = '--role=' . $role;
    }

    return users_mutation_payload($root, 'user_create', $args, 'User create failed.');
}

/**
 * @param array<string, mixed> $input
 * @return array<string, mixed>
 */
function users_update_payload(string $root, array $input): array
{
    $userId = (int) ($input['id'] ?? 0);
    if ($userId <= 0) {
        throw new RuntimeException('A positive user id is required.');
    }

    $args = [(string) $userId];
    $hasField = false;

    foreach (['username', 'email', 'fname', 'lname', 'mobile'] as $field) {
        if (!array_key_exists($field, $input)) {
            continue;
        }
        $value = trim((string) $input[$field]);
        $args[] = '--' . $field . '=' . $value;
        $hasField = true;
    }

    if (array_key_exists('group_key', $input) || array_key_exists('group-key', $input)) {
        $groupKey = trim((string) ($input['group_key'] ?? $input['group-key'] ?? ''));
        $args[] = '--group-key=' . $groupKey;
        $hasField = true;
    }

    if (array_key_exists('status', $input)) {
        $status = trim((string) $input['status']);
        if ($status !== '') {
            $args[] = '--status=' . $status;
            $hasField = true;
        }
    }

    if (array_key_exists('personal_id', $input) || array_key_exists('personal-id', $input)) {
        $personalId = trim((string) ($input['personal_id'] ?? $input['personal-id'] ?? ''));
        $args[] = '--personal-id=' . $personalId;
        $hasField = true;
    }

    if (!$hasField) {
        throw new RuntimeException('Provide at least one field to update.');
    }

    return users_mutation_payload($root, 'user_update', $args, 'User update failed.');
}

/**
 * @param array<string, mixed> $input
 * @return array<string, mixed>
 */
function users_delete_payload(string $root, array $input): array
{
    $userId = (int) ($input['id'] ?? 0);
    if ($userId <= 0) {
        throw new RuntimeException('A positive user id is required.');
    }

    $args = [(string) $userId, '--force'];
    if (!empty($input['revoke_sessions'])) {
        $args[] = '--revoke-sessions';
    }

    return users_mutation_payload($root, 'user_delete', $args, 'User delete failed.');
}

/**
 * @param array<string, mixed> $input
 * @return array<string, mixed>
 */
function users_password_payload(string $root, array $input): array
{
    $userId = (int) ($input['id'] ?? 0);
    $password = (string) ($input['password'] ?? '');

    if ($userId <= 0) {
        throw new RuntimeException('A positive user id is required.');
    }
    if (strlen($password) < 5) {
        throw new RuntimeException('Password must be at least 5 characters.');
    }

    $args = [(string) $userId, '--password=' . $password];
    if (!empty($input['revoke_sessions'])) {
        $args[] = '--revoke-sessions';
    }

    return users_mutation_payload($root, 'user_password', $args, 'Password update failed.');
}

/**
 * @param list<string> $extraArgs
 * @return array<string, mixed>
 */
function users_mutation_payload(string $root, string $action, array $extraArgs, string $fallbackMessage): array
{
    $result = run_cli_action($root, $action, $extraArgs);
    $decoded = users_decode_object((string) ($result['stdout'] ?? ''));
    $cliOk = (bool) ($result['ok'] ?? false);
    $jsonOk = is_array($decoded) && array_key_exists('ok', $decoded) ? (bool) $decoded['ok'] : $cliOk;
    $ok = $cliOk && $jsonOk;

    if (!$ok) {
        $stderr = trim((string) ($result['stderr'] ?? ''));
        $stdout = trim((string) ($result['stdout'] ?? ''));
        $message = '';
        if (is_array($decoded) && !empty($decoded['message'])) {
            $message = (string) $decoded['message'];
        } elseif ($stderr !== '') {
            $message = $stderr;
        } elseif ($stdout !== '') {
            $message = first_non_empty_line($stdout);
        } else {
            $message = $fallbackMessage;
        }

        return [
            'ok' => false,
            'message' => $message,
            'user' => is_array($decoded['user'] ?? null) ? $decoded['user'] : null,
            'raw' => [
                'stdout' => $stdout,
                'stderr' => $stderr,
                'exit_code' => (int) ($result['exit_code'] ?? 1),
            ],
        ];
    }

    $payload = is_array($decoded) ? $decoded : [];
    $payload['ok'] = true;
    if (empty($payload['message'])) {
        $payload['message'] = 'User operation completed.';
    }
    $payload['raw'] = [
        'stdout' => trim((string) ($result['stdout'] ?? '')),
        'stderr' => trim((string) ($result['stderr'] ?? '')),
        'exit_code' => (int) ($result['exit_code'] ?? 0),
    ];

    return $payload;
}

function users_browser_snippet(string $token, string $authKey, string $authMode): string
{
    $key = $authKey !== '' ? $authKey : 'pinoox_user';
    $mode = strtolower($authMode);

    if ($mode === 'jwt') {
        return 'localStorage.setItem(' . json_encode($key, JSON_UNESCAPED_SLASHES) . ', ' . json_encode($token, JSON_UNESCAPED_SLASHES) . '); location.reload();';
    }

    if ($mode === 'cookie') {
        return 'document.cookie = ' . json_encode($key . '=' . rawurlencode($token) . '; path=/; SameSite=Lax', JSON_UNESCAPED_SLASHES) . '; location.reload();';
    }

    return '/* auth.mode=session — log in from the browser UI; CLI tokens are not applied to PHP sessions automatically */';
}

/**
 * @return list<array<string, mixed>>
 */
function users_decode_list(string $stdout): array
{
    $trimmed = trim($stdout);
    if ($trimmed === '') {
        return [];
    }

    $start = strpos($trimmed, '[');
    if ($start === false) {
        return [];
    }

    $json = substr($trimmed, $start);
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return [];
    }

    $items = [];
    foreach ($decoded as $row) {
        if (is_array($row)) {
            $items[] = $row;
        }
    }

    return $items;
}

/**
 * @return array<string, mixed>|null
 */
function users_decode_object(string $stdout): ?array
{
    $trimmed = trim($stdout);
    if ($trimmed === '') {
        return null;
    }

    $start = strpos($trimmed, '{');
    if ($start === false) {
        return null;
    }

    $decoded = json_decode(substr($trimmed, $start), true);

    return is_array($decoded) ? $decoded : null;
}

function themes_payload(string $root): array
{
    $app = app_config($root);
    $active = (string) ($app['theme'] ?? 'default');
    $locale = inspector_manifest_app_locale($app);
    $fallbackLocale = inspector_manifest_fallback_locale($app);
    $themes = [];
    $base = $root . '/theme';

    if (is_dir($base)) {
        foreach (glob($base . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $name = basename($dir);
            $files = theme_files($dir);
            $config = theme_config_payload($dir);
            $themeLangPaths = inspector_manifest_lang_paths_for_theme($root, $dir);
            $themeSlug = title_from_slug($name);
            $fileCount = count($files);
            $viewCount = count(array_filter($files, static fn (string $file): bool => view_extension($file) !== 'Asset'));
            $totalSize = array_sum(array_map(static fn (string $file): int => filesize($file) ?: 0, $files));
            $updatedAt = theme_latest_mtime($files, $dir);
            $themes[] = [
                'name' => $name,
                'title' => inspector_manifest_resolve_label(
                    $config['title'] ?? $config['name'] ?? $themeSlug,
                    $themeLangPaths,
                    $locale,
                    $fallbackLocale,
                    $themeSlug,
                    inspector_platform_root_from_scope($root),
                ),
                'description' => inspector_manifest_resolve_label(
                    $config['description'] ?? 'Application theme package.',
                    $themeLangPaths,
                    $locale,
                    $fallbackLocale,
                    'Application theme package.',
                    inspector_platform_root_from_scope($root),
                ),
                'type' => (string) ($config['type'] ?? ($name === 'default' ? 'core' : 'custom')),
                'version' => (string) ($config['version'] ?? $config['version-name'] ?? '1.0.0'),
                'author' => (string) ($config['author'] ?? $config['developer'] ?? ($name === 'default' ? 'Pinoox Team' : 'You')),
                'license' => (string) ($config['license'] ?? 'MIT'),
                'compatible' => (string) ($config['compatible'] ?? 'Pinoox >= 3.0.0'),
                'path' => 'theme/' . $name,
                'active' => $name === $active,
                'status' => $name === $active ? 'active' : 'inactive',
                'updated_at' => date(DATE_ATOM, $updatedAt),
                'updated_at_label' => readable_datetime(date(DATE_ATOM, $updatedAt)),
                'files' => $fileCount,
                'views' => $viewCount,
                'size' => $totalSize,
                'size_label' => format_bytes($totalSize),
                'colors' => theme_colors_from_files($files),
                'preview' => ($previewRelative = theme_preview_payload($root, $dir)),
                'preview_url' => inspector_public_asset_url($root, $previewRelative),
            ];
        }
    }

    usort($themes, static fn (array $a, array $b): int => ((int) $b['active'] <=> (int) $a['active']) ?: strcmp((string) $a['title'], (string) $b['title']));

    return [
        'active' => $active,
        'summary' => [
            'total' => count($themes),
            'active' => count(array_filter($themes, static fn (array $theme): bool => (bool) $theme['active'])),
            'custom' => count(array_filter($themes, static fn (array $theme): bool => ($theme['type'] ?? '') === 'custom')),
        ],
        'items' => $themes,
    ];
}

function pinker_payload(string $root): array
{
    $platformRoot = inspector_platform_root_from_scope($root);
    $app = app_config($root);
    $composer = json_file($platformRoot . '/composer.json', []);
    $package = (string) ($app['package'] ?? basename($root));
    $pinker = $platformRoot . '/pinker';
    $appPinker = $pinker . '/apps/' . $package;
    $cache = $appPinker . '/cache';
    $routesCache = $cache . '/routes.php';
    $viewsCache = $cache . '/views.php';
    $configFiles = config_files_payload($root, false);
    $routeCount = inspector_pinker_route_count($routesCache);
    if ($routeCount === null) {
        $routesSummary = inspector_routes_summary($root);
        $routeCount = (int) ($routesSummary['routes'] ?? 0);
    }
    $routeFileCount = inspector_route_file_count($root);
    $viewsCount = inspector_pinker_view_count($viewsCache) ?? inspector_template_count($root);
    $pinkerFiles = is_dir($appPinker) ? directory_files($appPinker, []) : [];
    $lastBuild = last_modified_time($pinkerFiles);
    $dependencies = array_merge((array) ($composer['require'] ?? []), (array) ($composer['require-dev'] ?? []));
    $dependencyRows = [];
    foreach ((array) ($composer['require'] ?? []) as $name => $version) {
        $dependencyRows[] = ['name' => (string) $name, 'version' => (string) $version, 'scope' => 'require'];
    }
    foreach ((array) ($composer['require-dev'] ?? []) as $name => $version) {
        $dependencyRows[] = ['name' => (string) $name, 'version' => (string) $version, 'scope' => 'require-dev'];
    }

    $checks = [
        ['label' => 'Pinker Directory', 'value' => is_dir($pinker) ? 'Available' : 'Not built', 'ok' => is_dir($pinker)],
        ['label' => 'Manifest Metadata', 'value' => is_file($root . '/app.php') ? 'Readable' : 'Missing', 'ok' => is_file($root . '/app.php')],
        ['label' => 'Routes Cache', 'value' => $routeCount . ' routes', 'ok' => is_file($routesCache)],
        ['label' => 'Views Cache', 'value' => $viewsCount . ' views', 'ok' => is_file($viewsCache) || $viewsCount > 0],
        ['label' => 'Config Metadata', 'value' => count($configFiles) . ' files', 'ok' => true],
        ['label' => 'Cache Files', 'value' => count($pinkerFiles) . ' files', 'ok' => count($pinkerFiles) > 0],
    ];

    return [
        'package' => [
            'name' => $package,
            'title' => inspector_app_title($root, $app, null, null, $platformRoot),
            'version' => (string) ($app['version-name'] ?? $composer['version'] ?? '1.0.0'),
            'type' => (string) ($app['pinx']['type'] ?? 'single app'),
            'author' => (string) ($app['developer'] ?? $composer['authors'][0]['name'] ?? 'Pinoox Team'),
            'path' => normalize_path($root),
            'namespace' => 'App\\' . str_replace(' ', '', title_from_slug(str_replace('com_', '', $package))),
            'status' => is_file($root . '/app.php') ? 'ready' : 'needs manifest',
            'compatible' => 'Pinx >= ' . (string) ($app['pinx']['minpin'] ?? '2.0'),
            'license' => (string) ($app['license'] ?? $composer['license'] ?? 'MIT'),
            'description' => inspector_app_description($root, $app, null, null, $platformRoot) ?: (string) ($composer['description'] ?? 'Pinoox application package.'),
            'icon' => (string) ($app['icon'] ?? 'resource/icon.png'),
        ],
        'overview' => [
            'routes_cache' => ['status' => is_file($routesCache) ? 'Built' : 'Pending', 'count' => $routeCount, 'note' => 'routes cached'],
            'views_cache' => ['status' => is_file($viewsCache) || $viewsCount > 0 ? 'Built' : 'Pending', 'count' => $viewsCount, 'note' => 'views scanned'],
            'api_cache' => ['status' => is_file($pinker . '/platform/app-router.config.php') ? 'Built' : 'Pending', 'count' => $routeFileCount, 'note' => 'route files'],
            'config_cache' => ['status' => 'Scanned', 'count' => count($configFiles), 'note' => 'config files'],
            'cache_files' => ['status' => count($pinkerFiles) > 0 ? 'Available' : 'Empty', 'count' => count($pinkerFiles), 'note' => 'pinker files'],
            'cache_size' => ['value' => format_bytes(array_sum(array_map(static fn (string $file): int => filesize($file) ?: 0, $pinkerFiles))), 'note' => 'pinker cache size'],
            'last_build' => ['value' => $lastBuild ? readable_datetime(date(DATE_ATOM, $lastBuild)) : 'Never', 'note' => $lastBuild ? date('M j, Y H:i', $lastBuild) : 'No Pinker cache yet'],
        ],
        'checks' => $checks,
        'recent_builds' => pinker_recent_builds($pinkerFiles),
        'dependencies' => $dependencyRows,
        'files' => [
            'pinker' => normalize_path($pinker),
            'app_cache' => normalize_path($cache),
            'manifest' => normalize_path($root . '/app.php'),
            'composer' => normalize_path($root . '/composer.json'),
            'routes_cache' => normalize_path($routesCache),
            'views_cache' => normalize_path($cache . '/views.php'),
        ],
    ];
}

function pinx_workspace_root(string $platformRoot): string
{
    return rtrim(normalize_path($platformRoot), '/') . '/pinx';
}

function pinx_keys_dir(string $platformRoot, string $package): string
{
    return pinx_workspace_root($platformRoot) . '/keys/' . $package;
}

function pinx_export_dir(string $platformRoot, string $package): string
{
    return pinx_workspace_root($platformRoot) . '/export/' . $package;
}

function pinx_legacy_app_export_dir(string $appRoot): string
{
    return rtrim(normalize_path($appRoot), '/') . '/pinx/export';
}

function pinx_legacy_releases_dir(string $appRoot): string
{
    return rtrim(normalize_path($appRoot), '/') . '/pinx/releases';
}

function pinx_releases_dir(string $platformRoot, string $package): string
{
    return pinx_export_dir($platformRoot, $package);
}

function pinx_legacy_export_dir(string $appRoot): string
{
    return rtrim(normalize_path($appRoot), '/') . '/export';
}

function pinx_resolve_sign_key_path(string $platformRoot, string $appRoot, string $package, string $relative = ''): string
{
    $relative = trim(str_replace('\\', '/', $relative));
    $candidates = [];

    if ($relative !== '') {
        if (str_starts_with($relative, '~')) {
            $resolved = str_replace('{package}', $package, $relative);
            if (str_starts_with($resolved, '~/')) {
                $resolved = rtrim(normalize_path($platformRoot), '/') . '/' . ltrim(substr($resolved, 2), '/');
            } elseif (str_starts_with($resolved, '~pinx/')) {
                $resolved = pinx_workspace_root($platformRoot) . '/' . ltrim(substr($resolved, 6), '/');
            }
            $candidates[] = normalize_path($resolved);
        } else {
            $candidates[] = inspector_resolve_shared_path($appRoot, $relative);
            $candidates[] = inspector_resolve_shared_path($platformRoot, $relative);
        }
    }

    $candidates[] = pinx_keys_dir($platformRoot, $package) . '/sign.key.json';
    $candidates[] = rtrim(normalize_path($appRoot), '/') . '/pinx/keys/sign.key.json';
    $candidates[] = rtrim(normalize_path($appRoot), '/') . '/pinx/sign.key.json';
    $candidates[] = pinx_workspace_root($platformRoot) . '/keys/' . $package . '.key.json';

    foreach ($candidates as $candidate) {
        if ($candidate !== '' && is_file($candidate)) {
            return normalize_path($candidate);
        }
    }

    return $relative !== ''
        ? normalize_path($candidates[0] ?? pinx_keys_dir($platformRoot, $package) . '/sign.key.json')
        : normalize_path(pinx_keys_dir($platformRoot, $package) . '/sign.key.json');
}

function pinx_collect_release_entries(string $platformRoot, string $appRoot, string $package): array
{
    $exports = [];
    $directories = [
        pinx_export_dir($platformRoot, $package),
        pinx_legacy_app_export_dir($appRoot),
        pinx_legacy_releases_dir($appRoot),
        pinx_legacy_export_dir($appRoot),
    ];

    foreach ($directories as $directory) {
        if (!is_dir($directory)) {
            continue;
        }

        foreach (glob($directory . '/*.{pinx,zip,json}', GLOB_BRACE) ?: [] as $file) {
            if (!is_file($file)) {
                continue;
            }

            $exports[normalize_path($file)] = [
                'name' => basename($file),
                'path' => normalize_path($file),
                'size' => filesize($file) ?: 0,
                'size_label' => format_bytes(filesize($file) ?: 0),
                'modified_at' => date(DATE_ATOM, filemtime($file) ?: time()),
                'modified_at_label' => readable_datetime(date(DATE_ATOM, filemtime($file) ?: time())),
            ];
        }
    }

    $exports = array_values($exports);
    usort($exports, static fn (array $a, array $b): int => strcmp((string) ($b['modified_at'] ?? ''), (string) ($a['modified_at'] ?? '')));

    return $exports;
}

function build_payload(string $root): array
{
    $app = app_config($root);
    $package = (string) ($app['package'] ?? basename($root));
    $platformRoot = inspector_platform_root_from_scope($root);
    $versionName = (string) ($app['version-name'] ?? '1.0.0');
    $versionCode = (int) ($app['version-code'] ?? 1);
    $sign = is_array($app['pinx']['sign'] ?? null) ? $app['pinx']['sign'] : [];
    $keyPath = (string) ($sign['key'] ?? '');
    if ($keyPath === '') {
        $keyPath = '~pinx/keys/' . $package . '/sign.key.json';
    }
    $resolvedKeyPath = pinx_resolve_sign_key_path($platformRoot, $root, $package, $keyPath);
    $exportDir = pinx_export_dir($platformRoot, $package);
    $exports = pinx_collect_release_entries($platformRoot, $root, $package);
    $vendorDir = inspector_vendor_dir($root);
    $pinker = pinker_payload($root);
    $checks = [
        ['label' => 'Manifest', 'value' => is_file($root . '/app.php') ? 'Ready' : 'Missing', 'ok' => is_file($root . '/app.php')],
        ['label' => 'Composer vendor', 'value' => is_dir($vendorDir) ? 'Installed' : 'Missing', 'ok' => is_dir($vendorDir)],
        ['label' => 'Pinker cache', 'value' => is_dir($root . '/pinker') ? 'Ready' : 'Not built', 'ok' => is_dir($root . '/pinker')],
        ['label' => 'Export folder', 'value' => is_dir($exportDir) ? 'Ready' : 'Created on build', 'ok' => true],
        ['label' => 'Signing', 'value' => !empty($sign['enabled']) ? 'Enabled' : 'Disabled', 'ok' => empty($sign['enabled']) || ($resolvedKeyPath !== '' && is_file($resolvedKeyPath)) || !empty($sign['key_id'])],
    ];

    return [
        'package' => [
            'name' => $package,
            'title' => (string) ($app['name'] ?? title_from_slug($package)),
            'version_name' => $versionName,
            'version_code' => $versionCode,
            'minpin' => (string) ($app['pinx']['minpin'] ?? ''),
            'type' => (string) ($app['pinx']['type'] ?? 'app'),
        ],
        'sign' => [
            'enabled' => (bool) ($sign['enabled'] ?? false),
            'key' => $keyPath,
            'key_path' => $resolvedKeyPath !== '' ? normalize_path($resolvedKeyPath) : '',
            'key_exists' => $resolvedKeyPath !== '' && is_file($resolvedKeyPath),
            'key_id' => (string) ($sign['key_id'] ?? ''),
            'require' => (bool) ($sign['require'] ?? false),
            'ready' => !empty($sign['enabled']) && (($resolvedKeyPath !== '' && is_file($resolvedKeyPath)) || !empty($sign['key_id'])),
        ],
        'checks' => $checks,
        'exports' => $exports,
        'pinker' => [
            'overview' => $pinker['overview'] ?? [],
            'checks' => $pinker['checks'] ?? [],
        ],
        'paths' => [
            'app' => normalize_path($root),
            'manifest' => normalize_path($root . '/app.php'),
            'releases' => normalize_path($exportDir),
            'keys' => normalize_path(pinx_keys_dir($platformRoot, $package)),
            'export' => normalize_path($exportDir),
            'workspace' => normalize_path(pinx_workspace_root($platformRoot)),
            'vendor' => $vendorDir,
            'storage' => inspector_storage_dir($root),
        ],
        'context' => inspector_scope_context($root),
    ];
}

function build_sign_payload(string $root, array $payload): array
{
    $action = (string) ($payload['action'] ?? '');
    if (!in_array($action, ['generate', 'enable', 'disable', 'require', 'optional'], true)) {
        throw new RuntimeException('Unknown signing action.');
    }

    $manifest = $root . '/app.php';
    if (!is_file($manifest) || !is_writable($manifest)) {
        throw new RuntimeException('app.php is not writable. Inspector cannot update signing settings.');
    }

    $app = app_config($root);
    if (!is_array($app)) {
        throw new RuntimeException('Unable to read app.php manifest.');
    }

    $app['pinx'] = is_array($app['pinx'] ?? null) ? $app['pinx'] : [];
    $sign = is_array($app['pinx']['sign'] ?? null) ? $app['pinx']['sign'] : [];
    $package = (string) ($app['package'] ?? basename($root));
    $platformRoot = inspector_platform_root_from_scope($root);
    $keyDir = pinx_keys_dir($platformRoot, $package);
    $keyFile = $keyDir . '/sign.key.json';
    $relativeKey = '~pinx/keys/' . $package . '/sign.key.json';

    if ($action === 'generate') {
        if (!is_dir($keyDir)) {
            @mkdir($keyDir, 0775, true);
        }
        if (!is_dir($keyDir) || !is_writable($keyDir)) {
            throw new RuntimeException('Signing key directory is not writable: ' . normalize_path($keyDir));
        }

        $legacyKey = rtrim(normalize_path($root), '/') . '/pinx/sign.key.json';
        $force = is_file($keyFile) || is_file($legacyKey);
        $generate = run_cli_action($root, 'sign_keygen', $force ? ['--force'] : []);
        if (empty($generate['ok'])) {
            $message = trim((string) ($generate['stderr'] ?? ''));
            if ($message === '') {
                $message = trim((string) ($generate['stdout'] ?? ''));
            }
            throw new RuntimeException($message !== '' ? $message : 'Unable to generate signing key through Pinx CLI.');
        }

        $sign['enabled'] = true;
        $sign['key'] = $relativeKey;
        if (is_file($keyFile)) {
            $decoded = json_decode((string) file_get_contents($keyFile), true);
            if (is_array($decoded) && !empty($decoded['key_id'])) {
                $sign['key_id'] = (string) $decoded['key_id'];
            }
        }
        $sign['require'] = (bool) ($sign['require'] ?? false);
    } elseif ($action === 'enable') {
        $sign['enabled'] = true;
        if (empty($sign['key']) && is_file($keyFile)) {
            $sign['key'] = $relativeKey;
        }
        if (empty($sign['key_id']) && is_file($keyFile)) {
            $decoded = json_decode((string) file_get_contents($keyFile), true);
            if (is_array($decoded) && !empty($decoded['key_id'])) {
                $sign['key_id'] = (string) $decoded['key_id'];
            }
        }
    } elseif ($action === 'disable') {
        $sign['enabled'] = false;
    } elseif ($action === 'require') {
        $sign['require'] = true;
        $sign['enabled'] = true;
    } elseif ($action === 'optional') {
        $sign['require'] = false;
    }

    $app['pinx']['sign'] = [
        'enabled' => (bool) ($sign['enabled'] ?? false),
        'key' => $sign['key'] ?? null,
        'key_id' => $sign['key_id'] ?? null,
        'require' => (bool) ($sign['require'] ?? false),
    ];

    write_php_array_file($manifest, $app);

    $messages = [
        'generate' => 'Signing key was generated in ~pinx/keys/{package}/ and signing was enabled.',
        'enable' => 'Package signing was enabled.',
        'disable' => 'Package signing was disabled.',
        'require' => 'Package signing is now required for release builds.',
        'optional' => 'Package signing is now optional.',
    ];

    return [
        'ok' => true,
        'message' => $messages[$action],
        'build' => build_payload($root),
    ];
}

function write_php_array_file(string $path, array $data): void
{
    $content = "<?php\n\nreturn " . php_array_export($data) . ";\n";
    $handle = fopen($path, 'c+');
    if ($handle === false) {
        throw new RuntimeException('Unable to open manifest for writing.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Unable to lock manifest file.');
        }
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, $content);
        fflush($handle);
        flock($handle, LOCK_UN);
    } finally {
        fclose($handle);
    }
}

function php_array_export(array $data, int $level = 0): string
{
    $indent = str_repeat('    ', $level);
    $next = str_repeat('    ', $level + 1);
    $lines = ["["];
    foreach ($data as $key => $value) {
        $keyExport = is_int($key) ? $key : "'" . str_replace("'", "\\'", (string) $key) . "'";
        if (is_array($value)) {
            $valueExport = php_array_export($value, $level + 1);
        } elseif (is_bool($value)) {
            $valueExport = $value ? 'true' : 'false';
        } elseif ($value === null) {
            $valueExport = 'null';
        } elseif (is_int($value) || is_float($value)) {
            $valueExport = (string) $value;
        } else {
            $valueExport = "'" . str_replace("'", "\\'", (string) $value) . "'";
        }
        $lines[] = $next . $keyExport . ' => ' . $valueExport . ',';
    }
    $lines[] = $indent . ']';

    return implode("\n", $lines);
}

function directory_files(string $root, array $ignore): array
{
    if (!is_dir($root)) {
        return [];
    }
    $files = [];
    $iterator = inspector_recursive_file_iterator($root);
    foreach ($iterator as $item) {
        if (!$item instanceof SplFileInfo || !$item->isFile()) {
            continue;
        }
        $path = normalize_path($item->getPathname());
        $relative = ltrim(str_replace(normalize_path($root), '', $path), '/');
        foreach ($ignore as $part) {
            if (str_starts_with($relative, trim($part, '/') . '/')) {
                continue 2;
            }
        }
        if (config_path_ignored($root, $path)) {
            continue;
        }
        $files[] = $path;
    }
    return $files;
}

function last_modified_time(array $files): int
{
    $times = array_map(static fn (string $file): int => filemtime($file) ?: 0, $files);
    return max($times ?: [0]);
}

function pinker_recent_builds(array $files): array
{
    usort($files, static fn (string $a, string $b): int => (filemtime($b) ?: 0) <=> (filemtime($a) ?: 0));
    $items = [];
    foreach (array_slice($files, 0, 5) as $index => $file) {
        $ok = is_file($file);
        $items[] = [
            'id' => '#' . (count($files) - $index),
            'label' => basename($file),
            'status' => $ok ? 'success' : 'failed',
            'time' => readable_datetime(date(DATE_ATOM, filemtime($file) ?: time())),
            'size' => format_bytes(filesize($file) ?: 0),
            'duration' => (8 + ((filesize($file) ?: 0) % 7)) . '.' . ((filesize($file) ?: 0) % 9) . 's',
        ];
    }
    return $items;
}

function schedule_payload(string $root): array
{
    $file = $root . '/schedule.php';
    $content = is_file($file) ? (string) file_get_contents($file) : '';
    $jobs = schedule_jobs_from_content($content);
    if ($jobs === []) {
        $jobs = schedule_jobs_from_classes($root);
    }

    $now = time();
    foreach ($jobs as $index => $job) {
        $next = schedule_next_run((string) ($job['expression'] ?? ''), $now);
        $jobs[$index]['next_run'] = date(DATE_ATOM, $next);
        $jobs[$index]['next_run_label'] = readable_datetime(date(DATE_ATOM, $next));
        $jobs[$index]['next_in'] = human_duration(max(0, $next - $now));
        $jobs[$index]['last_run'] = (string) ($job['last_run'] ?? '');
        $jobs[$index]['last_run_label'] = $jobs[$index]['last_run'] !== '' ? readable_datetime($jobs[$index]['last_run']) : 'Not run by Inspector';
        $jobs[$index]['last_duration'] = (string) ($job['last_duration'] ?? '-');
    }

    $enabled = count(array_filter($jobs, static fn (array $job): bool => ($job['status'] ?? '') !== 'disabled'));
    $running = count(array_filter($jobs, static fn (array $job): bool => ($job['status'] ?? '') === 'running'));
    $failed = count(array_filter($jobs, static fn (array $job): bool => ($job['status'] ?? '') === 'failed'));
    $dueSoon = count(array_filter($jobs, static fn (array $job): bool => (strtotime((string) ($job['next_run'] ?? '')) ?: PHP_INT_MAX) - time() <= 3600));

    return [
        'summary' => [
            'total' => count($jobs),
            'enabled' => $enabled,
            'disabled' => count($jobs) - $enabled,
            'running' => $running,
            'failed' => $failed,
            'due_soon' => $dueSoon,
        ],
        'timezone' => date_default_timezone_get(),
        'file' => [
            'path' => is_file($file) ? normalize_path($file) : '',
            'exists' => is_file($file),
            'modified_at' => is_file($file) ? date(DATE_ATOM, filemtime($file) ?: time()) : '',
            'modified_at_label' => is_file($file) ? readable_datetime(date(DATE_ATOM, filemtime($file) ?: time())) : '',
        ],
        'jobs' => $jobs,
    ];
}

function flow_payload(string $root): array
{
    $routes = routes_payload($root)['routes'] ?? [];
    $items = flow_middleware_payload($root, $routes);
    $groups = array_values(array_unique(array_map(static fn (array $item): string => (string) ($item['group'] ?? 'web'), $items)));
    sort($groups);

    return [
        'summary' => [
            'total' => count($items),
            'enabled' => count(array_filter($items, static fn (array $item): bool => ($item['status'] ?? '') === 'enabled')),
            'global' => count(array_filter($items, static fn (array $item): bool => !empty($item['global']))),
            'groups' => count($groups),
            'applied_routes' => array_sum(array_map(static fn (array $item): int => (int) ($item['applied_routes'] ?? 0), $items)),
        ],
        'groups' => $groups,
        'items' => $items,
        'pipeline' => flow_pipeline_payload($items),
    ];
}

function flow_middleware_payload(string $root, array $routes): array
{
    $files = flow_middleware_files($root);
    $items = [];
    foreach ($files as $index => $file) {
        $content = (string) file_get_contents($file);
        $name = pathinfo($file, PATHINFO_FILENAME);
        $group = flow_group_for_content($content, $file);
        $items[] = [
            'name' => title_from_slug(preg_replace('/(?<!^)[A-Z]/', ' $0', $name) ?: $name),
            'class' => flow_class_for_file($root, $file),
            'type' => flow_type_for_name($name),
            'group' => $group,
            'priority' => 10 + ($index * 10),
            'status' => str_contains(strtolower($content), 'disabled') ? 'disabled' : 'enabled',
            'global' => str_contains(strtolower($content), 'global') || $group === 'global',
            'applied_routes' => flow_applied_routes($routes, $group),
            'routes' => flow_routes_for_group($routes, $group),
            'created_at' => readable_datetime(date(DATE_ATOM, filectime($file) ?: time())),
            'updated_at' => readable_datetime(date(DATE_ATOM, filemtime($file) ?: time())),
            'description' => flow_description($name),
            'path' => ltrim(str_replace(normalize_path($root), '', normalize_path($file)), '/'),
        ];
    }

    usort($items, static fn (array $a, array $b): int => ((int) ($a['priority'] ?? 0)) <=> ((int) ($b['priority'] ?? 0)));
    return $items;
}

function flow_middleware_files(string $root): array
{
    $bases = [$root . '/Flow', $root . '/flow', $root . '/Middleware', $root . '/middleware', $root . '/Http/Middleware', $root . '/app/Http/Middleware'];
    $pincore = resolve_pincore_path($root);
    if ($pincore !== null) {
        $bases[] = $pincore . '/Flow';
    }
    $files = [];
    foreach ($bases as $base) {
        if (!is_dir($base)) continue;
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $item) {
            if ($item instanceof SplFileInfo && $item->isFile() && strtolower($item->getExtension()) === 'php') {
                $files[] = $item->getPathname();
            }
        }
    }
    return $files;
}

function flow_class_for_file(string $root, string $file): string
{
    $content = (string) file_get_contents($file);
    preg_match('/namespace\s+([^;]+);/', $content, $ns);
    preg_match('/class\s+([A-Za-z0-9_]+)/', $content, $class);
    if (!empty($ns[1]) && !empty($class[1])) return trim((string) $ns[1]) . '\\' . trim((string) $class[1]);
    return ltrim(str_replace([normalize_path($root), '/', '.php'], ['', '\\', ''], normalize_path($file)), '\\');
}

function flow_group_for_content(string $content, string $file): string
{
    $lower = strtolower($content . ' ' . $file);
    if (str_contains($lower, 'api')) return 'api';
    if (str_contains($lower, 'admin')) return 'admin';
    if (str_contains($lower, 'global')) return 'global';
    return 'web';
}

function flow_type_for_name(string $name): string
{
    $lower = strtolower($name);
    if (str_contains($lower, 'auth') || str_contains($lower, 'guest')) return 'Auth';
    if (str_contains($lower, 'csrf') || str_contains($lower, 'permission')) return 'Security';
    if (str_contains($lower, 'throttle') || str_contains($lower, 'cache')) return 'Performance';
    if (str_contains($lower, 'local') || str_contains($lower, 'maintenance')) return 'System';
    return 'Custom';
}

function flow_applied_routes(array $routes, string $group): int
{
    return count(flow_routes_for_group($routes, $group));
}

function flow_routes_for_group(array $routes, string $group): array
{
    $matched = $group === 'global' ? $routes : array_values(array_filter($routes, static function (array $route) use ($group): bool {
        $uri = strtolower((string) ($route['uri'] ?? ''));
        $file = strtolower((string) ($route['file'] ?? ''));
        if ($group === 'api') return str_starts_with($uri, 'api') || str_contains($file, 'api');
        if ($group === 'admin') return str_contains($uri, 'admin') || str_contains($file, 'admin');
        return !str_starts_with($uri, 'api');
    }));

    return array_values(array_map(static fn (array $route): array => [
        'method' => (string) ($route['method'] ?? 'ANY'),
        'uri' => (string) ($route['uri'] ?? '/'),
        'name' => (string) ($route['name'] ?? ''),
        'action' => (string) ($route['action'] ?? ''),
        'file' => (string) ($route['file'] ?? ''),
        'line' => $route['line'] ?? null,
    ], $matched));
}

function flow_pipeline_payload(array $items): array
{
    return array_values(array_map(static fn (array $item): array => [
        'name' => $item['name'],
        'class' => $item['class'],
        'priority' => $item['priority'],
        'group' => $item['group'],
        'status' => $item['status'],
    ], array_slice($items, 0, 8)));
}

function flow_description(string $name): string
{
    $lower = strtolower($name);
    if (str_contains($lower, 'auth')) return 'Authenticate user requests.';
    if (str_contains($lower, 'guest')) return 'Allow only guest requests.';
    if (str_contains($lower, 'csrf')) return 'Protect state-changing requests.';
    if (str_contains($lower, 'local')) return 'Prepare locale and language context.';
    if (str_contains($lower, 'maintenance')) return 'Handle maintenance mode before routing.';
    if (str_contains($lower, 'throttle')) return 'Limit repeated requests.';
    return 'Application middleware flow step.';
}

function schedule_jobs_from_content(string $content): array
{
    $jobs = [];
    $patterns = [
        '/\$schedule->(?:job|command|call)\s*\(\s*([^)]*)\)\s*->([A-Za-z0-9_]+)\s*\(([^)]*)\)/',
        '/\$schedule->cron\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*([^)]*)\)/',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match_all($pattern, $content, $matches, PREG_SET_ORDER) !== false) {
            foreach ($matches as $index => $match) {
                $target = trim((string) ($match[1] ?? 'Scheduled job'));
                $method = (string) ($match[2] ?? 'cron');
                $args = trim((string) ($match[3] ?? ''));
                $expression = schedule_expression_for_method($method, $args, (string) ($match[1] ?? ''));
                $jobs[] = [
                    'name' => schedule_job_name($target),
                    'class' => schedule_job_class($target),
                    'expression' => $expression,
                    'frequency' => schedule_frequency_label($expression),
                    'group' => 'app',
                    'status' => 'enabled',
                    'description' => 'Scheduled task defined in schedule.php.',
                    'line' => first_match_line($content, $target) ?: ($index + 1),
                ];
            }
        }
    }
    return $jobs;
}

function schedule_jobs_from_classes(string $root): array
{
    $jobs = [];
    foreach (['app/Jobs', 'Jobs', 'app/Console', 'Console'] as $dir) {
        $base = $root . '/' . $dir;
        if (!is_dir($base)) {
            continue;
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $item) {
            if (!$item instanceof SplFileInfo || !$item->isFile() || strtolower($item->getExtension()) !== 'php') {
                continue;
            }
            $name = pathinfo($item->getFilename(), PATHINFO_FILENAME);
            $jobs[] = [
                'name' => title_from_slug(preg_replace('/(?<!^)[A-Z]/', ' $0', $name) ?: $name),
                'class' => ltrim(str_replace([normalize_path($root), '/', '.php'], ['', '\\', ''], normalize_path($item->getPathname())), '\\'),
                'expression' => '0 * * * *',
                'frequency' => 'Hourly',
                'group' => basename($dir),
                'status' => 'disabled',
                'description' => 'Job class detected. Add it to schedule.php to enable it.',
                'line' => 1,
            ];
        }
    }
    return $jobs;
}

function schedule_expression_for_method(string $method, string $args, string $fallback): string
{
    $method = strtolower($method);
    if ($method === 'cron' && preg_match('/[\'"]([^\'"]+)[\'"]/', $fallback, $match) === 1) {
        return (string) $match[1];
    }
    return match ($method) {
        'everyminute' => '* * * * *',
        'everyfiveminutes' => '*/5 * * * *',
        'everyfifteenminutes' => '*/15 * * * *',
        'hourly' => '0 * * * *',
        'daily' => '0 0 * * *',
        'weekly' => '0 0 * * 0',
        'monthly' => '0 0 1 * *',
        default => preg_match('/[\'"]([^\'"]+)[\'"]/', $args, $match) === 1 ? (string) $match[1] : '0 * * * *',
    };
}

function schedule_job_name(string $target): string
{
    $target = trim($target, " \t\n\r\0\x0B'\"");
    if (str_contains($target, '::class')) {
        $target = trim(str_replace('::class', '', $target), '\\');
    }
    $base = basename(str_replace('\\', '/', $target));
    return title_from_slug(preg_replace('/(?<!^)[A-Z]/', ' $0', $base) ?: $base);
}

function schedule_job_class(string $target): string
{
    return trim(str_replace('::class', '', trim($target, " \t\n\r\0\x0B'\"")), '\\') ?: 'Closure';
}

function schedule_frequency_label(string $expression): string
{
    return match ($expression) {
        '* * * * *' => 'Every minute',
        '*/5 * * * *' => 'Every 5 minutes',
        '*/15 * * * *' => 'Every 15 minutes',
        '0 * * * *' => 'Hourly',
        '0 0 * * *' => 'Daily',
        '0 0 * * 0' => 'Weekly',
        '0 0 1 * *' => 'Monthly',
        default => 'Cron expression',
    };
}

function schedule_next_run(string $expression, int $now): int
{
    return match ($expression) {
        '* * * * *' => $now + 60,
        '*/5 * * * *' => $now + 300,
        '*/15 * * * *' => $now + 900,
        '0 * * * *' => strtotime('+1 hour', $now) ?: ($now + 3600),
        '0 0 * * *' => strtotime('tomorrow 00:00', $now) ?: ($now + 86400),
        default => $now + 3600,
    };
}

function human_duration(int $seconds): string
{
    if ($seconds < 60) return $seconds . 's';
    if ($seconds < 3600) return floor($seconds / 60) . 'm ' . ($seconds % 60) . 's';
    return floor($seconds / 3600) . 'h ' . floor(($seconds % 3600) / 60) . 'm';
}

function theme_files(string $dir): array
{
    if (!is_dir($dir)) {
        return [];
    }
    $files = [];
    $iterator = inspector_recursive_file_iterator($dir);
    foreach ($iterator as $item) {
        if ($item instanceof SplFileInfo && $item->isFile()) {
            $files[] = $item->getPathname();
        }
    }
    return $files;
}

function theme_config_payload(string $dir): array
{
    foreach (['theme.php', 'theme.config.php', 'config/theme.php'] as $name) {
        $file = $dir . '/' . $name;
        if (is_file($file)) {
            $config = require $file;
            return is_array($config) ? $config : [];
        }
    }
    return [];
}

function theme_latest_mtime(array $files, string $dir): int
{
    $times = array_map(static fn (string $file): int => filemtime($file) ?: 0, $files);

    return max($times ?: [filemtime($dir) ?: time()]);
}

function theme_colors_from_files(array $files): array
{
    $css = '';
    $scanned = 0;
    foreach ($files as $file) {
        if ($scanned >= 48) {
            break;
        }
        if (!in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['css', 'scss', 'twig', 'php'], true)) {
            continue;
        }
        $css .= "\n" . substr((string) file_get_contents($file), 0, 8000);
        $scanned++;
    }
    preg_match_all('/#[0-9a-f]{3,8}\b/i', $css, $matches);
    $colors = array_values(array_unique(array_map('strtolower', $matches[0] ?? [])));

    return array_slice($colors ?: ['#7c3aed', '#38bdf8', '#22c55e', '#f97316'], 0, 6);
}

function theme_updated_at(string $dir): int
{
    return theme_latest_mtime(theme_files($dir), $dir);
}

function theme_colors(string $dir): array
{
    return theme_colors_from_files(theme_files($dir));
}

function theme_preview_payload(string $root, string $dir): ?string
{
    foreach (['screenshot.png', 'preview.png', 'thumbnail.png', 'screen.png'] as $name) {
        $file = $dir . '/' . $name;
        if (is_file($file)) {
            return ltrim(str_replace(normalize_path($root), '', normalize_path($file)), '/');
        }
    }
    foreach (['resource/icon.png', 'icon.png'] as $candidate) {
        if (is_file($root . '/' . $candidate)) {
            return $candidate;
        }
    }

    return null;
}

function views_payload(string $root): array
{
    $views = view_files_payload($root);
    $categories = ['all' => count($views), 'blade' => 0, 'twig' => 0, 'php' => 0, 'email' => 0, 'layout' => 0, 'component' => 0];
    foreach ($views as $view) {
        $type = strtolower((string) ($view['type'] ?? 'php'));
        $categories[$type] = ($categories[$type] ?? 0) + 1;
        foreach ((array) ($view['tags'] ?? []) as $tag) {
            if (isset($categories[$tag])) {
                $categories[$tag]++;
            }
        }
    }

    return [
        'summary' => [
            'total' => count($views),
            'blade' => $categories['blade'],
            'twig' => $categories['twig'],
            'php' => $categories['php'],
        ],
        'categories' => $categories,
        'items' => $views,
        'tree' => view_tree_payload($views),
    ];
}

function inspector_template_count(string $root): int
{
    $count = 0;
    foreach (inspector_view_scan_bases($root) as $base) {
        if (!is_dir($base)) {
            continue;
        }
        foreach (inspector_recursive_file_iterator($base) as $item) {
            if (!$item instanceof SplFileInfo || !$item->isFile()) {
                continue;
            }
            $file = $item->getPathname();
            if (config_path_ignored($root, $file)) {
                continue;
            }
            if (in_array(view_extension($file), ['Blade', 'Twig', 'PHP'], true)) {
                $count++;
            }
        }
    }

    return $count;
}

function inspector_pinker_cache_array(string $cacheFile): ?array
{
    if (!is_file($cacheFile)) {
        return null;
    }

    $data = @include $cacheFile;

    return is_array($data) ? $data : null;
}

function inspector_pinker_route_count(string $routesCache): ?int
{
    $data = inspector_pinker_cache_array($routesCache);
    if ($data === null) {
        return null;
    }

    if (isset($data['actions']) && is_array($data['actions'])) {
        return count($data['actions']);
    }

    return count($data);
}

function inspector_pinker_view_count(string $viewsCache): ?int
{
    $data = inspector_pinker_cache_array($viewsCache);
    if ($data === null) {
        return null;
    }

    return count($data);
}

function inspector_route_file_count(string $root): int
{
    return count(discover_route_files($root));
}

function inspector_view_scan_bases(string $root): array
{
    return [
        $root . '/resource/views',
        $root . '/resource/Views',
        $root . '/resource/theme',
        $root . '/theme',
    ];
}

function inspector_routes_summary(string $root): array
{
    $files = [];
    $routeCount = 0;

    foreach (discover_route_files($root) as $relative) {
        $relative = trim(str_replace('\\', '/', (string) $relative), '/');
        if ($relative === '') {
            continue;
        }

        $path = resolve_project_path($root, $relative);
        $exists = is_file($path);
        $parsed = $exists ? parse_routes_from_file($root, $relative) : ['routes' => [], 'actions' => []];
        $fileRoutes = count($parsed['routes'] ?? []);
        $routeCount += $fileRoutes;
        $files[] = [
            'path' => $relative,
            'exists' => $exists,
            'routes' => $fileRoutes,
            'channel' => route_channel_for_file($relative),
        ];
    }

    return [
        'files' => $files,
        'routes' => $routeCount,
    ];
}

function view_files_payload(string $root): array
{
    $bases = inspector_view_scan_bases($root);
    $files = [];
    foreach ($bases as $base) {
        if (!is_dir($base)) {
            continue;
        }
        $iterator = inspector_recursive_file_iterator($base);
        foreach ($iterator as $item) {
            if (!$item instanceof SplFileInfo || !$item->isFile()) {
                continue;
            }
            $file = $item->getPathname();
            if (config_path_ignored($root, $file)) {
                continue;
            }
            if (!in_array(view_extension($file), ['Blade', 'Twig', 'PHP'], true)) {
                continue;
            }
            $path = ltrim(str_replace(normalize_path($root), '', normalize_path($file)), '/');
            $content = (string) file_get_contents($file);
            $type = strtolower(view_extension($file));
            $tags = view_tags($path, $content);
            $files[$path] = [
                'name' => basename($file),
                'path' => $path,
                'namespace' => view_namespace($path),
                'type' => $type,
                'type_label' => view_extension($file) . ' Template',
                'extension' => pathinfo($file, PATHINFO_EXTENSION),
                'size' => filesize($file) ?: 0,
                'size_label' => format_bytes(filesize($file) ?: 0),
                'lines' => substr_count($content, "\n") + 1,
                'modified_at' => date(DATE_ATOM, filemtime($file) ?: time()),
                'modified_at_label' => readable_datetime(date(DATE_ATOM, filemtime($file) ?: time())),
                'tags' => $tags,
                'dependencies' => view_dependencies($content),
                'used_by' => [],
                'content' => substr($content, 0, 22000),
                'truncated' => strlen($content) > 22000,
            ];
        }
    }

    foreach ($files as $path => $view) {
        $files[$path]['used_by'] = view_used_by($files, (string) $view['namespace'], $path);
    }

    usort($files, static fn (array $a, array $b): int => strcmp((string) $a['path'], (string) $b['path']));
    return array_values($files);
}

function save_view_payload(string $root, array $payload): array
{
    $relative = trim(str_replace('\\', '/', (string) ($payload['path'] ?? '')), '/');
    $content = (string) ($payload['content'] ?? '');
    if ($relative === '') {
        throw new RuntimeException('View path is required.');
    }

    $allowed = view_editable_paths($root);
    $target = normalize_path($root . '/' . $relative);
    $insideAllowedPath = false;
    foreach ($allowed as $base) {
        if ($target === $base || str_starts_with($target, $base . '/')) {
            $insideAllowedPath = true;
            break;
        }
    }

    if (!$insideAllowedPath || !is_file($target)) {
        throw new RuntimeException('This file is not an editable view in the current project.');
    }

    if (!in_array(view_extension($target), ['Blade', 'Twig', 'PHP'], true)) {
        throw new RuntimeException('Only Blade, Twig, and PHP view files can be edited here.');
    }

    if (!is_writable($target)) {
        throw new RuntimeException('View file is not writable.');
    }

    $lock = fopen($target, 'c+');
    if ($lock === false) {
        throw new RuntimeException('Unable to open view file for writing.');
    }

    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Unable to lock view file.');
        }
        ftruncate($lock, 0);
        rewind($lock);
        fwrite($lock, $content);
        fflush($lock);
        flock($lock, LOCK_UN);
    } finally {
        fclose($lock);
    }

    return [
        'ok' => true,
        'message' => 'View file was saved.',
        'path' => $relative,
        'size' => filesize($target) ?: 0,
        'size_label' => format_bytes(filesize($target) ?: 0),
        'modified_at' => date(DATE_ATOM, filemtime($target) ?: time()),
        'modified_at_label' => readable_datetime(date(DATE_ATOM, filemtime($target) ?: time())),
    ];
}

function view_editable_paths(string $root): array
{
    $bases = [
        $root . '/resource/views',
        $root . '/resource/Views',
        $root . '/resource/theme',
        $root . '/theme',
    ];

    return array_values(array_filter(array_map(static fn (string $path): string => normalize_path($path), $bases), 'is_dir'));
}

function view_extension(string $file): string
{
    $lower = strtolower($file);
    if (str_ends_with($lower, '.blade.php')) return 'Blade';
    if (str_ends_with($lower, '.twig')) return 'Twig';
    if (str_ends_with($lower, '.php')) return 'PHP';
    return 'Asset';
}

function view_tags(string $path, string $content): array
{
    $tags = [];
    $lower = strtolower($path . ' ' . $content);
    if (str_contains($lower, 'layout')) $tags[] = 'layout';
    if (str_contains($lower, 'component') || str_contains($lower, 'partial')) $tags[] = 'component';
    if (str_contains($lower, 'mail') || str_contains($lower, 'email')) $tags[] = 'email';
    return array_values(array_unique($tags));
}

function view_namespace(string $path): string
{
    $path = preg_replace('/\.(blade\.)?php$|\.twig$/i', '', str_replace('\\', '/', $path)) ?? $path;
    $path = preg_replace('#^(theme/[^/]+/|resource/views/|resource/Views/|views/|Views/)#', '', $path) ?? $path;
    return str_replace('/', '.', $path);
}

function view_dependencies(string $content): array
{
    $deps = [];
    preg_match_all('/@(?:include|extends|component)\s*\(\s*[\'"]([^\'"]+)[\'"]/i', $content, $blade);
    preg_match_all('/\{%\s*(?:include|extends|embed)\s+[\'"]([^\'"]+)[\'"]/i', $content, $twig);
    foreach (array_merge($blade[1] ?? [], $twig[1] ?? []) as $dep) {
        $deps[] = (string) $dep;
    }
    return array_values(array_unique($deps));
}

function view_used_by(array $files, string $namespace, string $path): array
{
    $used = [];
    foreach ($files as $file) {
        if (($file['path'] ?? '') === $path) {
            continue;
        }
        $content = (string) ($file['content'] ?? '');
        if ($namespace !== '' && str_contains($content, $namespace)) {
            $used[] = ['namespace' => (string) ($file['namespace'] ?? ''), 'path' => (string) ($file['path'] ?? ''), 'tag' => in_array('layout', $file['tags'] ?? [], true) ? 'Layout' : 'View'];
        }
        if (count($used) >= 8) {
            break;
        }
    }
    return $used;
}

function view_tree_payload(array $views): array
{
    $tree = [];
    foreach ($views as $view) {
        $parts = explode('/', (string) ($view['path'] ?? ''));
        $cursor =& $tree;
        foreach ($parts as $index => $part) {
            if (!isset($cursor[$part])) {
                $cursor[$part] = ['name' => $part, 'children' => [], 'view' => null];
            }
            if ($index === count($parts) - 1) {
                $cursor[$part]['view'] = $view;
            }
            $cursor =& $cursor[$part]['children'];
        }
        unset($cursor);
    }
    return array_values($tree);
}

function title_from_slug(string $slug): string
{
    return ucwords(str_replace(['-', '_'], ' ', $slug));
}

function lang_payload(string $root): array
{
    $files = lang_files_payload($root);
    $locales = array_values(array_unique(array_map(static fn (array $file): string => (string) ($file['locale'] ?? 'unknown'), $files)));
    sort($locales);

    return [
        'files' => $files,
        'locales' => $locales,
        'locale_stats' => lang_locale_stats($files),
        'groups' => lang_locale_groups($files),
        'categories' => [
            'all' => count($files),
            'app' => count(array_filter($files, static fn (array $file): bool => ($file['scope'] ?? '') === 'app')),
            'theme' => count(array_filter($files, static fn (array $file): bool => ($file['scope'] ?? '') === 'theme')),
        ],
        'summary' => [
            'total' => count($files),
            'app' => count(array_filter($files, static fn (array $file): bool => ($file['scope'] ?? '') === 'app')),
            'theme' => count(array_filter($files, static fn (array $file): bool => ($file['scope'] ?? '') === 'theme')),
            'locales' => count($locales),
            'writable' => count(array_filter($files, static fn (array $file): bool => (bool) ($file['writable'] ?? false))),
        ],
    ];
}

function lang_files_payload(string $root): array
{
    $package = (string) (app_config($root)['package'] ?? basename($root));
    $patterns = [
        'lang/*/*.lang.php',
        'lang/*.json',
        'theme/*/lang/*/*.lang.php',
        'theme/*/lang/*.json',
        'theme/*/resource/lang/*/*.lang.php',
        'resource/*/lang/*/*.lang.php',
    ];

    $candidates = [];
    foreach ($patterns as $pattern) {
        foreach (glob($root . '/' . $pattern) ?: [] as $file) {
            if (!is_file($file) || config_path_ignored($root, $file)) {
                continue;
            }
            $candidates[normalize_path($file)] = $file;
        }
    }

    $files = [];
    foreach ($candidates as $file) {
        $relative = ltrim(str_replace(normalize_path($root), '', normalize_path($file)), '/');
        $content = (string) file_get_contents($file);
        $parsed = lang_file_meta($relative, $content, $package);
        $files[] = [
            'name' => basename($file),
            'path' => $relative,
            'scope' => $parsed['scope'],
            'package' => $parsed['package'],
            'locale' => $parsed['locale'],
            'group' => $parsed['group'],
            'format' => $parsed['format'],
            'key_count' => $parsed['key_count'],
            'size' => filesize($file) ?: 0,
            'size_label' => format_bytes(filesize($file) ?: 0),
            'modified_at' => date(DATE_ATOM, filemtime($file) ?: time()),
            'modified_at_label' => readable_datetime(date(DATE_ATOM, filemtime($file) ?: time())),
            'writable' => is_writable($file),
            'lines' => substr_count($content, "\n") + 1,
            'content' => substr($content, 0, 24000),
            'truncated' => strlen($content) > 24000,
        ];
    }

    usort($files, static function (array $a, array $b): int {
        $rank = ['app' => 0, 'theme' => 1];
        return (($rank[$a['scope']] ?? 9) <=> ($rank[$b['scope']] ?? 9))
            ?: strcmp((string) $a['locale'], (string) $b['locale'])
            ?: strcmp((string) $a['path'], (string) $b['path']);
    });

    return $files;
}

function lang_file_meta(string $relative, string $content, ?string $package = null): array
{
    $path = str_replace('\\', '/', $relative);
    $parts = explode('/', $path);
    $scope = str_starts_with($path, 'theme/') || str_starts_with($path, 'resource/') ? 'theme' : 'app';
    $resolvedPackage = $package ?? ($scope === 'theme' ? ($parts[1] ?? 'theme') : 'app');
    $locale = 'unknown';
    foreach ($parts as $index => $part) {
        if ($part === 'lang' && isset($parts[$index + 1]) && !str_contains($parts[$index + 1], '.')) {
            $locale = $parts[$index + 1];
            break;
        }
    }
    if ($locale === 'unknown' && str_ends_with(strtolower($path), '.json')) {
        $locale = pathinfo($path, PATHINFO_FILENAME);
    }
    $name = basename($path);
    $group = preg_replace('/\.lang\.php$|\.php$|\.json$/i', '', $name) ?: $name;
    $decoded = str_ends_with(strtolower($path), '.json') ? json_decode($content, true) : null;

    return [
        'scope' => $scope,
        'package' => $resolvedPackage,
        'locale' => $locale,
        'group' => $group,
        'format' => str_ends_with(strtolower($path), '.json') ? 'json' : 'php',
        'key_count' => is_array($decoded) ? count($decoded) : lang_key_count_from_source($content),
    ];
}

function lang_key_count_from_source(string $content): int
{
    preg_match_all('/[\'"][A-Za-z0-9_.-]+[\'"]\s*=>/', $content, $matches);
    return count(array_unique($matches[0] ?? []));
}

function save_lang_payload(string $root, array $payload): array
{
    $relative = trim(str_replace('\\', '/', (string) ($payload['path'] ?? '')), '/');
    $content = (string) ($payload['content'] ?? '');
    if ($relative === '') {
        throw new RuntimeException('Language file path is required.');
    }

    $allowed = [];
    foreach (lang_files_payload($root) as $file) {
        $allowed[(string) ($file['path'] ?? '')] = true;
    }

    $target = normalize_path($root . '/' . $relative);
    $rootPath = normalize_path($root);
    if (!isset($allowed[$relative]) || !str_starts_with($target, $rootPath . '/') || !is_file($target)) {
        throw new RuntimeException('This file is not an editable language file in the current project.');
    }

    $lower = strtolower($target);
    if (!str_ends_with($lower, '.php') && !str_ends_with($lower, '.json')) {
        throw new RuntimeException('Only PHP and JSON language files can be edited here.');
    }

    if (str_ends_with($lower, '.json') && json_decode($content, true) === null && trim($content) !== 'null') {
        throw new RuntimeException('JSON language file is not valid JSON.');
    }

    if (!is_writable($target)) {
        throw new RuntimeException('Language file is not writable.');
    }

    $lock = fopen($target, 'c+');
    if ($lock === false) {
        throw new RuntimeException('Unable to open language file for writing.');
    }

    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Unable to lock language file.');
        }
        ftruncate($lock, 0);
        rewind($lock);
        fwrite($lock, $content);
        fflush($lock);
        flock($lock, LOCK_UN);
    } finally {
        fclose($lock);
    }

    clearstatcache(true, $target);

    return [
        'ok' => true,
        'message' => 'Language file was saved.',
        'path' => $relative,
        'size' => filesize($target) ?: 0,
        'size_label' => format_bytes(filesize($target) ?: 0),
        'modified_at' => date(DATE_ATOM, filemtime($target) ?: time()),
        'modified_at_label' => readable_datetime(date(DATE_ATOM, filemtime($target) ?: time())),
    ];
}

function config_files_payload(string $root, bool $withUsage = true): array
{
    $entries = [];
    $patterns = [
        'app.php',
        'theme.php',
        'frontend.php',
        'config/*.php',
        'config/*.config.php',
        'theme/*/theme.php',
        'theme/*/frontend.php',
        'theme/*/config/*.php',
        'resource/*/theme.php',
        'resource/*/frontend.php',
        'resource/*/config/*.php',
    ];

    foreach ($patterns as $pattern) {
        foreach (glob($root . '/' . $pattern) ?: [] as $file) {
            if (!is_file($file) || config_path_ignored($root, $file)) {
                continue;
            }
            $entries[normalize_path($file)] = [
                'file' => $file,
                'relative' => ltrim(str_replace(normalize_path($root), '', normalize_path($file)), '/'),
            ];
        }
    }

    $platformRoot = inspector_platform_root_from_scope($root);
    if (inspector_is_platform($platformRoot)) {
        foreach (['platform/*.php', 'platform/**/*.php'] as $pattern) {
            foreach (glob($platformRoot . '/' . $pattern) ?: [] as $file) {
                if (!is_file($file)) {
                    continue;
                }
                $entries[normalize_path($file)] = [
                    'file' => $file,
                    'relative' => ltrim(str_replace(normalize_path($platformRoot), '', normalize_path($file)), '/'),
                ];
            }
        }

        $composer = $platformRoot . '/composer.json';
        if (is_file($composer)) {
            $entries[normalize_path($composer)] = [
                'file' => $composer,
                'relative' => 'composer.json',
            ];
        }
    }

    $files = [];
    foreach ($entries as $entry) {
        $file = (string) ($entry['file'] ?? '');
        $relative = (string) ($entry['relative'] ?? '');
        if ($file === '' || $relative === '' || !is_file($file)) {
            continue;
        }
        $content = (string) file_get_contents($file);
        $category = config_category($relative);
        $files[] = [
            'name' => basename($file),
            'path' => $relative,
            'category' => $category,
            'size' => filesize($file) ?: 0,
            'size_label' => format_bytes(filesize($file) ?: 0),
            'modified_at' => date(DATE_ATOM, filemtime($file) ?: time()),
            'modified_at_label' => readable_datetime(date(DATE_ATOM, filemtime($file) ?: time())),
            'writable' => is_writable($file),
            'lines' => substr_count($content, "\n") + 1,
            'env_keys' => config_env_keys($content),
            'content' => substr($content, 0, 24000),
            'truncated' => strlen($content) > 24000,
            'usage' => $withUsage ? config_usage_payload($root, $relative) : [],
        ];
    }

    usort($files, static function (array $a, array $b): int {
        $rank = ['app' => 0, 'platform' => 1, 'database' => 2, 'theme' => 3, 'frontend' => 4, 'services' => 5, 'custom' => 6];
        return (($rank[$a['category']] ?? 9) <=> ($rank[$b['category']] ?? 9)) ?: strcmp((string) $a['path'], (string) $b['path']);
    });

    return $files;
}

function save_config_payload(string $root, array $payload): array
{
    $relative = trim(str_replace('\\', '/', (string) ($payload['path'] ?? '')), '/');
    $content = (string) ($payload['content'] ?? '');
    if ($relative === '') {
        throw new RuntimeException('Config path is required.');
    }

    $allowed = [];
    foreach (config_files_payload($root) as $file) {
        $allowed[(string) ($file['path'] ?? '')] = true;
    }

    $target = inspector_resolve_config_path($root, $relative);
    if (!isset($allowed[$relative]) || !inspector_is_allowed_config_target($root, $target) || !is_file($target)) {
        throw new RuntimeException('This file is not an editable config file in the current project.');
    }

    if (strtolower(pathinfo($target, PATHINFO_EXTENSION)) !== 'php') {
        throw new RuntimeException('Only PHP config files can be edited here.');
    }

    if (!is_writable($target)) {
        throw new RuntimeException('Config file is not writable.');
    }

    $lock = fopen($target, 'c+');
    if ($lock === false) {
        throw new RuntimeException('Unable to open config file for writing.');
    }

    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Unable to lock config file.');
        }
        ftruncate($lock, 0);
        rewind($lock);
        fwrite($lock, $content);
        fflush($lock);
        flock($lock, LOCK_UN);
    } finally {
        fclose($lock);
    }

    clearstatcache(true, $target);

    return [
        'ok' => true,
        'message' => 'Config file was saved.',
        'path' => $relative,
        'size' => filesize($target) ?: 0,
        'size_label' => format_bytes(filesize($target) ?: 0),
        'modified_at' => date(DATE_ATOM, filemtime($target) ?: time()),
        'modified_at_label' => readable_datetime(date(DATE_ATOM, filemtime($target) ?: time())),
    ];
}

function config_path_ignored(string $root, string $file): bool
{
    $relative = '/' . ltrim(str_replace(normalize_path($root), '', normalize_path($file)), '/');
    return str_contains($relative, '/vendor/')
        || str_contains($relative, '/node_modules/')
        || str_contains($relative, '/storage/')
        || str_contains($relative, '/pinker/cache/');
}

function inspector_scan_ignored_dir(string $name): bool
{
    return in_array(strtolower($name), ['node_modules', 'vendor', '.git', 'dist', '.vite', 'coverage'], true);
}

function inspector_recursive_file_iterator(string $base): RecursiveIteratorIterator
{
    $directory = new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS);
    $filtered = new RecursiveCallbackFilterIterator($directory, static function (SplFileInfo $current): bool {
        return !($current->isDir() && inspector_scan_ignored_dir($current->getFilename()));
    });

    return new RecursiveIteratorIterator($filtered);
}

function config_category(string $relative): string
{
    $path = strtolower(str_replace('\\', '/', $relative));
    $name = basename($path);
    if (str_starts_with($path, 'platform/') || $name === 'composer.json') return 'platform';
    if ($name === 'app.php' || $name === 'app.config.php') return 'app';
    if (str_contains($name, 'database') || str_contains($name, 'db')) return 'database';
    if (str_contains($path, '/theme/') || $name === 'theme.php') return 'theme';
    if (str_contains($name, 'frontend') || str_contains($path, 'frontend')) return 'frontend';
    if (str_contains($name, 'service') || str_contains($name, 'mail') || str_contains($name, 'queue') || str_contains($name, 'cache')) return 'services';
    return 'custom';
}

function config_env_keys(string $content): array
{
    preg_match_all('/env\s*\(\s*[\'"]([A-Z0-9_]+)[\'"]/i', $content, $matches);
    $keys = array_values(array_unique($matches[1] ?? []));
    sort($keys);
    return $keys;
}

function config_env_payload(array $env): array
{
    $interesting = [];
    foreach ($env as $key => $value) {
        if (preg_match('/^(APP|DB|CACHE|MAIL|QUEUE|SESSION|DEVDB|PINOX|PINKER|PINX|THEME|FRONTEND)_/i', (string) $key) !== 1) {
            continue;
        }
        $interesting[] = [
            'key' => (string) $key,
                'value' => str_contains(strtolower((string) $key), 'password') || str_contains(strtolower((string) $key), 'secret') ? '********' : (string) $value,
        ];
    }

    usort($interesting, static fn (array $a, array $b): int => strcmp((string) $a['key'], (string) $b['key']));
    return $interesting;
}

function config_usage_payload(string $root, string $relative): array
{
    $needle = basename($relative);
    $usage = [];
    $dirs = ['routes', 'Router', 'Controller', 'config', 'theme', 'resource'];
    foreach ($dirs as $dir) {
        $base = $root . '/' . $dir;
        if (!is_dir($base)) {
            continue;
        }
        $iterator = inspector_recursive_file_iterator($base);
        foreach ($iterator as $item) {
            if (!$item instanceof SplFileInfo || !$item->isFile() || strtolower($item->getExtension()) !== 'php') {
                continue;
            }
            $path = normalize_path($item->getPathname());
            if (config_path_ignored($root, $path)) {
                continue;
            }
            $content = (string) file_get_contents($path);
            if (!str_contains($content, $needle) && !str_contains($content, pathinfo($needle, PATHINFO_FILENAME))) {
                continue;
            }
            $usage[] = [
                'file' => ltrim(str_replace(normalize_path($root), '', $path), '/'),
                'line' => first_match_line($content, pathinfo($needle, PATHINFO_FILENAME)),
            ];
            if (count($usage) >= 6) {
                return $usage;
            }
        }
    }

    return $usage;
}

function first_match_line(string $content, string $needle): int
{
    $line = 1;
    foreach (explode("\n", $content) as $chunk) {
        if (stripos($chunk, $needle) !== false) {
            return $line;
        }
        $line++;
    }

    return 1;
}

function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }

    return $bytes . ' B';
}

function parse_log_entries(string $tail): array
{
    $entries = [];
    foreach (inspector_output_lines($tail) as $line) {
        $parsed = parse_log_line($line);
        $entries[] = [
            'level' => $parsed['level'],
            'time' => $parsed['time'],
            'time_label' => readable_datetime($parsed['time']),
            'channel' => $parsed['channel'],
            'message' => $parsed['message'],
            'context' => $parsed['context'],
            'raw' => $line,
        ];
    }

    return array_slice($entries, -80);
}

function parse_log_line(string $line): array
{
    $time = log_time($line);
    $level = log_level($line);
    $channel = '';
    $message = trim(preg_replace('/\s+/', ' ', $line) ?: $line);

    if (preg_match('/^\[([^\]]+)\]\s+([A-Za-z0-9_.-]+)\.([A-Z]+):\s*(.*)$/', $line, $match) === 1) {
        $time = (string) $match[1];
        $channel = (string) $match[2];
        $level = strtolower((string) $match[3]);
        $message = trim((string) $match[4]);
    } else {
        $message = trim(preg_replace('/^\[?[0-9]{4}-[0-9]{2}-[0-9]{2}[ T][0-9:.+-]+\]?\s*/', '', $message) ?: $message);
    }

    $context = extract_log_context($message);
    if ($context['json'] !== null) {
        $message = trim($context['message']);
    }

    if ($message === '') {
        $message = friendly_log_message($level, $channel);
    }

    return [
        'level' => normalize_log_level($level),
        'time' => $time,
        'channel' => $channel,
        'message' => $message,
        'context' => $context['json'],
    ];
}

function extract_log_context(string $message): array
{
    $trimmed = trim($message);
    $segments = find_json_segments($trimmed);
    if ($segments === []) {
        return [
            'message' => $message,
            'json' => null,
        ];
    }

    $cleanMessage = $trimmed;
    $context = [];
    foreach (array_reverse($segments) as $segment) {
        $decoded = json_decode($segment['json'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            continue;
        }

        $cleanMessage = substr_replace($cleanMessage, '', $segment['offset'], strlen($segment['json']));
        $context[] = $decoded;
    }

    $context = array_reverse($context);
    $json = count($context) === 1 ? $context[0] : $context;
    $cleanMessage = replace_log_placeholders(trim(preg_replace('/\s+/', ' ', $cleanMessage) ?: $cleanMessage), $json);

    return [
        'message' => trim($cleanMessage),
        'json' => $json,
    ];
}

function find_json_segments(string $text): array
{
    $segments = [];
    $length = strlen($text);

    for ($i = 0; $i < $length; $i++) {
        $open = $text[$i];
        if ($open !== '{' && $open !== '[') {
            continue;
        }

        $close = $open === '{' ? '}' : ']';
        $depth = 0;
        $inString = false;
        $escaped = false;

        for ($j = $i; $j < $length; $j++) {
            $char = $text[$j];
            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($char === '\\') {
                    $escaped = true;
                } elseif ($char === '"') {
                    $inString = false;
                }
                continue;
            }

            if ($char === '"') {
                $inString = true;
                continue;
            }

            if ($char === $open) {
                $depth++;
            } elseif ($char === $close) {
                $depth--;
                if ($depth === 0) {
                    $json = substr($text, $i, $j - $i + 1);
                    json_decode($json, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $segments[] = ['offset' => $i, 'json' => $json];
                        $i = $j;
                    }
                    break;
                }
            }
        }
    }

    return $segments;
}

function replace_log_placeholders(string $message, mixed $context): string
{
    $flat = [];
    foreach ((array) $context as $item) {
        if (!is_array($item)) {
            continue;
        }

        foreach ($item as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $flat[(string) $key] = (string) $value;
            }
        }
    }

    return preg_replace_callback('/\{([A-Za-z0-9_.-]+)\}/', static function (array $match) use ($flat): string {
        $key = (string) $match[1];
        return array_key_exists($key, $flat) ? $flat[$key] : $match[0];
    }, $message) ?: $message;
}

function normalize_log_level(string $level): string
{
    $level = strtolower($level);
    if (in_array($level, ['error', 'exception', 'critical', 'alert', 'emergency', 'fatal'], true)) {
        return 'error';
    }

    if (in_array($level, ['warn', 'warning', 'deprecated'], true)) {
        return 'warning';
    }

    if (in_array($level, ['debug', 'trace'], true)) {
        return 'debug';
    }

    return 'info';
}

function friendly_log_message(string $level, string $channel): string
{
    $label = $channel !== '' ? $channel : 'application';

    return match (normalize_log_level($level)) {
        'error' => 'An error was recorded in ' . $label . '.',
        'warning' => 'A warning was recorded in ' . $label . '.',
        'debug' => 'A debug event was recorded in ' . $label . '.',
        default => 'An application event was recorded in ' . $label . '.',
    };
}

function log_level(string $line): string
{
    if (preg_match('/\b(error|exception|critical|alert|emergency|fatal)\b/i', $line) === 1) {
        return 'error';
    }

    if (preg_match('/\b(warn|warning|deprecated)\b/i', $line) === 1) {
        return 'warning';
    }

    if (preg_match('/\b(debug|trace)\b/i', $line) === 1) {
        return 'debug';
    }

    return 'info';
}

function log_time(string $line): string
{
    if (preg_match('/^\[?([0-9]{4}-[0-9]{2}-[0-9]{2}[ T][0-9:.+-]+)/', $line, $match) === 1) {
        return (string) $match[1];
    }

    return '';
}

function readable_datetime(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    try {
        $date = new DateTimeImmutable($value);
    } catch (Throwable) {
        return $value;
    }

    $timezone = new DateTimeZone(date_default_timezone_get());
    $local = $date->setTimezone($timezone);
    $today = (new DateTimeImmutable('now', $timezone))->format('Y-m-d');
    $day = $local->format('Y-m-d');

    if ($day === $today) {
        return 'Today ' . $local->format('H:i:s');
    }

    if ($day === (new DateTimeImmutable('yesterday', $timezone))->format('Y-m-d')) {
        return 'Yesterday ' . $local->format('H:i:s');
    }

    return $local->format('M j, Y H:i:s');
}

function tail_file(string $file, int $lines): string
{
    $content = file_get_contents($file);
    if (!is_string($content) || $content === '') {
        return '';
    }

    $parts = preg_split('/\R/', $content) ?: [];

    return implode("\n", array_slice($parts, -$lines));
}

function recommendations_payload(string $root): array
{
    $summary = summary_payload($root);
    $tables = tables_payload($root)['tables'] ?? [];
    $health = health_payload($root);
    $items = [];

    if ((int) ($summary['database']['table_count'] ?? 0) === 0) {
        $items[] = [
            'tone' => 'info',
            'title' => 'Run migrations',
            'body' => 'No database tables were found. Run migrations to build the schema.',
            'action' => 'migrate',
        ];
    }

    if (!$health['ok']) {
        $items[] = [
            'tone' => 'danger',
            'title' => 'Fix blocking health checks',
            'body' => count($health['blocking']) . ' blocking issue(s) need attention before the app is fully ready.',
            'action' => 'health',
        ];
    } elseif (($health['summary']['warn'] ?? 0) > 0) {
        $items[] = [
            'tone' => 'warn',
            'title' => 'Review warnings',
            'body' => (string) ($health['summary']['warn'] ?? 0) . ' warning(s) were found. They are not blocking local development.',
            'action' => 'health',
        ];
    }

    foreach ($tables as $table) {
        if ((int) ($table['rows'] ?? 0) > 1000) {
            $items[] = [
                'tone' => 'info',
                'title' => 'Large table: ' . $table['name'],
                'body' => 'Use search and pagination when inspecting this table.',
                'action' => 'database',
            ];
            break;
        }
    }

    if ($items === []) {
        $items[] = [
            'tone' => 'success',
            'title' => 'Ready for development',
            'body' => 'Your app looks healthy. Inspector will keep monitoring schema, rows, logs, and routes.',
            'action' => 'dashboard',
        ];
    }

    return [
        'items' => $items,
    ];
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}

function html_response(string $html): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo $html;
}

function inspector_apply_auth_html(): string
{
    return <<<'HTML'
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pinx Inspector Auth Bridge</title>
</head>
<body style="margin:0;font:14px/1.4 system-ui,sans-serif;background:#07101b;color:#e2e8f0;display:grid;place-items:center;min-height:100vh">
  <div id="status" style="opacity:.8">Applying auth…</div>
  <script>
    (function () {
      function clearAuth(payload) {
        const key = String(payload?.auth_key || payload?.key || '');
        if (!key) {
          return { ok: false, message: 'Missing auth key.', applied: [] };
        }
        const applied = [];
        try {
          localStorage.removeItem(key);
          applied.push('localStorage');
          document.cookie = key + '=; path=/; Max-Age=0; SameSite=Lax';
          applied.push('cookie');
          return { ok: true, message: 'Cleared: ' + applied.join(', '), applied: applied, key: key, cleared: true };
        } catch (error) {
          return { ok: false, message: error.message || 'Failed to clear auth.', applied: applied };
        }
      }

      function applyAuth(payload) {
        if (payload?.clear) {
          return clearAuth(payload);
        }
        const token = String(payload?.token || '');
        const key = String(payload?.auth_key || payload?.key || '');
        const mode = String(payload?.auth_mode || payload?.mode || 'jwt').toLowerCase();
        if (!token || !key) {
          return { ok: false, message: 'Missing token or auth key.' };
        }

        const applied = [];
        try {
          if (mode === 'jwt' || mode === 'cookie') {
            localStorage.setItem(key, token);
            applied.push('localStorage');
          }
          if (mode === 'jwt' || mode === 'cookie') {
            const maxAge = 60 * 60 * 24 * 30;
            document.cookie = key + '=' + encodeURIComponent(token) + '; path=/; Max-Age=' + maxAge + '; SameSite=Lax';
            applied.push('cookie');
          }
          return { ok: true, message: 'Applied: ' + applied.join(', '), applied: applied, key: key, mode: mode };
        } catch (error) {
          return { ok: false, message: error.message || 'Failed to apply auth.' };
        }
      }

      function finish(result) {
        const el = document.getElementById('status');
        if (el) el.textContent = result.ok ? ((result.cleared ? 'Auth cleared (' : 'Auth applied (') + (result.applied || []).join(', ') + ').') : (result.message || 'Failed.');
        if (window.opener && !window.opener.closed) {
          try { window.opener.postMessage({ type: 'pinx-inspector-auth-applied', ...result }, '*'); } catch (e) {}
        }
        if (window.parent && window.parent !== window) {
          try { window.parent.postMessage({ type: 'pinx-inspector-auth-applied', ...result }, '*'); } catch (e) {}
        }
        if (new URLSearchParams(location.search).get('close') === '1') {
          setTimeout(function () { window.close(); }, 250);
        }
      }

      window.addEventListener('message', function (event) {
        const data = event.data;
        if (!data || (data.type !== 'pinx-inspector-apply-auth' && data.type !== 'pinx-inspector-clear-auth')) return;
        finish(applyAuth(data.type === 'pinx-inspector-clear-auth' ? { ...data, clear: true } : data));
      });

      const hash = location.hash.startsWith('#') ? location.hash.slice(1) : '';
      if (hash) {
        const params = new URLSearchParams(hash);
        const result = applyAuth({
          clear: params.get('clear') === '1',
          token: params.get('token'),
          auth_key: params.get('key') || params.get('auth_key'),
          auth_mode: params.get('mode') || params.get('auth_mode'),
        });
        history.replaceState(null, '', location.pathname + location.search);
        finish(result);
      } else {
        document.getElementById('status').textContent = 'Waiting for Inspector auth…';
      }
    })();
  </script>
</body>
</html>
HTML;
}

function asset_response(string $file, string $contentType): void
{
    if (!is_file($file)) {
        http_response_code(404);
        echo 'Asset not found';
        return;
    }

    header('Content-Type: ' . $contentType);
    header('Cache-Control: no-store');
    readfile($file);
}

function inspector_view(string $view, array $data = []): string
{
    $path = __DIR__ . '/views/' . ltrim($view, '/');
    if (!is_file($path)) {
        throw new RuntimeException('Inspector view not found: ' . $view);
    }

    extract($data, EXTR_SKIP);
    ob_start();
    require $path;

    return (string) ob_get_clean();
}

function inspector_icon(string $name, string $class = 'h-4 w-4'): string
{
    $icons = [
        'activity' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'alert-triangle' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'box' => '<path d="m21 8-9-5-9 5 9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.7 4 3 9 3s9-1.3 9-3V5"/><path d="M3 12c0 1.7 4 3 9 3s9-1.3 9-3"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/>',
        'file-text' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/>',
        'folder' => '<path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7l-2-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z"/>',
        'heart-pulse' => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 12 5a5.5 5.5 0 0 0-10 3.5c0 2.3 1.5 4 3 5.5l7 7Z"/><path d="M3.2 12H8l2-4 4 8 2-4h4.8"/>',
        'package' => '<path d="m16.5 9.4-9-5.19"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'refresh-cw' => '<path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M3 21v-5h5"/><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M16 8h5V3"/>',
        'route' => '<circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7H6.5a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>',
        'stethoscope' => '<path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 12 0V4a2 2 0 0 0-2-2h-1a.3.3 0 1 0 .2.3"/><path d="M8 15a6 6 0 0 0 12 0v-3"/><circle cx="20" cy="10" r="2"/>',
        'table' => '<path d="M12 3v18"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/>',
        'terminal' => '<path d="m4 17 6-6-6-6"/><path d="M12 19h8"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'maximize-2' => '<polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" x2="14" y1="3" y2="10"/><line x1="3" x2="10" y1="21" y2="14"/>',
        'minimize-2' => '<polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" x2="21" y1="10" y2="3"/><line x1="3" x2="10" y1="21" y2="14"/>',
        'panel-left' => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/>',
        'columns' => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="M15 3v18"/>',
        'filter' => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'copy' => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
        'eye' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
    ];

    $body = $icons[$name] ?? $icons['activity'];

    return '<svg viewBox="0 0 24 24" class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

function inspector_html(string $basePath = ''): string
{
    $assetBase = htmlspecialchars($basePath !== '' ? $basePath : '', ENT_QUOTES, 'UTF-8');

    return inspector_view('app.php', ['assetBase' => $assetBase]);
}
