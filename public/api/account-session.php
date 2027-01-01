<?php
declare(strict_types=1);

require_once __DIR__ . '/_json.php';
require_once __DIR__ . '/_website.php';
require_once __DIR__ . '/_account-session.php';

header('Cache-Control: no-store');

// Local testing supports all accounts. Hosted access is HTTPS and admin-only.
if (!ct_account_login_enabled()) {
    ct_json(['error' => 'Login requires HTTPS.'], 403);
}

function ct_logout_cake_counts(int $accountId): array
{
    require_once __DIR__ . '/_db.php';
    $counts = ct_db()->execute_query("
        SELECT COUNT(CASE WHEN created_at >= UTC_DATE() THEN 1 END) AS today,
               COUNT(CASE WHEN created_at >= MAKEDATE(YEAR(UTC_DATE()), 1) THEN 1 END) AS thisYear,
               COUNT(*) AS total
        FROM cakes
        WHERE user_id = ? AND active = 1
    ", [$accountId])->fetch_assoc();

    return array_map('intval', $counts);
}

function ct_account_end_session(): void
{
    ct_login_hint(false);
    $_SESSION = [];
    if (!session_destroy()) {
        throw new RuntimeException('Unable to destroy the account session.');
    }
    setcookie(CT_ACCOUNT_SESSION, '', [
        'expires' => 1,
        'path' => '/api/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// The prerendered frontend only needs to know when to check for a session.
function ct_login_hint(bool $signedIn): void
{
    setcookie('ct_signed_in', $signedIn ? '1' : '', [
        'expires' => $signedIn ? time() + CT_ACCOUNT_SESSION_LIFETIME : 1,
        'path' => '/',
        'secure' => true,
        'samesite' => 'Lax',
    ]);
}

function ct_account_details(mysqli $db, int $id): ?array
{
    $row = $db->execute_query(
        'SELECT username, slug, display_name, coins, country, organization, description, specialization,
                account_type, role, directory_enabled, notify_comments, notify_mailinglist, comment_prefs,
                name_first, name_last, address1, address2, city, state, zip, website
         FROM accounts WHERE ID = ? AND active = 1',
        [$id]
    )->fetch_assoc();
    if (!$row) {
        return null;
    }

    // The local login database can contain just the accounts table.
    $badges = null;
    try {
        $badges = (int)$db->execute_query(
            "SELECT COUNT(*) FROM accounts_badges WHERE account_id = ? AND active = 'Y'",
            [$id]
        )->fetch_row()[0];
    } catch (mysqli_sql_exception $error) {
        if (!in_array($error->getCode(), [1142, 1146], true)) {
            throw $error;
        }
    }

    return [
        'username' => $row['username'],
        'slug' => $row['slug'],
        'displayName' => $row['display_name'],
        'coins' => (int)$row['coins'],
        'badges' => $badges,
        'country' => $row['country'],
        'firstName' => (string)$row['name_first'],
        'lastName' => (string)$row['name_last'],
        'address1' => (string)$row['address1'],
        'address2' => (string)$row['address2'],
        'city' => (string)$row['city'],
        'state' => (string)$row['state'],
        'postalCode' => (string)$row['zip'],
        'organization' => $row['organization'],
        'directoryEnabled' => (bool)$row['directory_enabled'],
        'description' => $row['description'],
        'website' => (string)$row['website'],
        'specialization' => $row['specialization'],
        'premium' => (int)$row['account_type'] === 1,
        'isAdmin' => $row['role'] === 'admin',
        'notifyComments' => (bool)$row['notify_comments'],
        'newsletter' => (bool)$row['notify_mailinglist'],
        'commentPrefs' => (string)$row['comment_prefs'],
    ];
}

function ct_account_payload(?array $account): array
{
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    return [
        'account' => $account,
        'csrfToken' => $_SESSION['csrf_token'],
    ];
}

function ct_profile_changes(mixed $changes): array
{
    // Only these server-defined columns can appear in the UPDATE.
    $fields = [
        'firstName' => ['name_first', 40], 'lastName' => ['name_last', 40],
        'address1' => ['address1', 80], 'address2' => ['address2', 80],
        'postalCode' => ['zip', 10], 'city' => ['city', 30], 'state' => ['state', 2],
        'country' => ['country', 2], 'organization' => ['organization', 70],
        'description' => ['description', 2000],
        'website' => ['website', 250],
    ];
    if (!is_array($changes) || array_diff_key($changes, $fields)) {
        ct_json(['error' => 'Invalid profile fields.'], 400);
    }
    $values = [];
    foreach ($changes as $key => $value) {
        [$column, $limit] = $fields[$key];
        if (!is_string($value) || !preg_match('/\A.{0,' . $limit . '}\z/us', $value) ||
            ($key !== 'description' && preg_match('/\p{Cc}/u', $value)) ||
            ($key === 'country' && $value !== '' && !preg_match('/\A[A-Z]{2}\z/', $value))) {
            ct_json(['error' => 'Check your profile details and field lengths.'], 400);
        }
        $value = trim($value);
        if ($key === 'website' && $value !== '') {
            $value = ct_website_url($value);
            if ($value === null) {
                ct_json(['error' => 'Enter a valid website like https://example.com (up to 250 characters).'], 400);
            }
        }
        $values[$column] = $value;
    }
    return $values;
}

function ct_selected_categories(mysqli $db, mixed $slugs): array
{
    $available = $db->query(
        'SELECT c.slug, c.id FROM categories c
         JOIN category_groups g ON g.id = c.group_id
         WHERE c.active = 1 AND g.active = 1'
    )->fetch_all(MYSQLI_ASSOC);
    $ids = array_column($available, 'id', 'slug');
    if (!is_array($slugs) || !array_is_list($slugs) || count($slugs) > count($ids)) {
        ct_json(['error' => 'Invalid category selection.'], 400);
    }
    $selected = [];
    foreach ($slugs as $slug) {
        if (!is_string($slug) || !isset($ids[$slug]) || isset($selected[$slug])) {
            ct_json(['error' => 'Check your categories and try again.'], 400);
        }
        $selected[$slug] = (int)$ids[$slug];
    }
    return array_values($selected);
}

function ct_update_cake_categories(mysqli $db, int $cakeId, array $selected): void
{
    // Keep inactive assignments and the original timestamps of unchanged tags.
    $current = array_column($db->execute_query(
        'SELECT cc.category_id FROM cake_category cc
         JOIN categories c ON c.id = cc.category_id AND c.active = 1
         JOIN category_groups g ON g.id = c.group_id AND g.active = 1
         WHERE cc.cake_id = ?',
        [$cakeId]
    )->fetch_all(MYSQLI_ASSOC), 'category_id');
    foreach (array_diff($current, $selected) as $id) {
        $db->execute_query('DELETE FROM cake_category WHERE cake_id = ? AND category_id = ?', [$cakeId, $id]);
    }
    foreach (array_diff($selected, $current) as $id) {
        $db->execute_query('INSERT INTO cake_category (cake_id, category_id) VALUES (?, ?)', [$cakeId, $id]);
    }
}

function ct_save_cake(mysqli $db, int $actorId, array $input): array
{
    $creating = $input['action'] === 'createCake';
    if (array_key_exists('active', $input) && !is_bool($input['active'])) {
        ct_json(['error' => 'Choose whether to show the cake publicly.'], 400);
    }
    // Older clients omit visibility. Preserve it when editing.
    $active = isset($input['active']) ? (int)$input['active'] : null;
    $cakeId = $input['cakeId'] ?? null;
    $title = $input['title'] ?? null;
    $description = $input['description'] ?? null;
    if ((!$creating && (!is_int($cakeId) || $cakeId < 1)) || !is_string($title) ||
        !preg_match('/\A[^\p{Cc}]{1,200}\z/u', trim($title)) ||
        !preg_match('/\S/u', $title) ||
        !is_string($description) || !preg_match('/\A.{0,3000}\z/us', $description)) {
        ct_json(['error' => 'Enter a title up to 200 characters and a description up to 3,000 characters.'], 400);
    }

    $categories = array_key_exists('categories', $input)
        ? ct_selected_categories($db, $input['categories']) : null;
    if ($creating) {
        $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-') ?: 'cake';
        // The unique slug index also covers concurrent submissions with the same title.
        for ($attempt = 0; ; $attempt++) {
            $slug = $attempt === 0 ? $base : $base . '-' . bin2hex(random_bytes(4));
            try {
                $db->execute_query(
                    "INSERT INTO cakes
                        (user_id, title, description, slug, active, `date`, created_at, updated_at,
                         last_processed, color1, color2, cat_tags, user_tags)
                     SELECT ID, ?, ?, ?, ?, UTC_DATE(), UTC_TIMESTAMP(), UTC_TIMESTAMP(),
                            UTC_TIMESTAMP(), '', '', '', ''
                     FROM accounts WHERE ID = ? AND active = 1",
                    [trim($title), trim($description), $slug, $active ?? 1, $actorId]
                );
                if ($db->affected_rows !== 1) {
                    ct_json(['error' => 'Please log in again.'], 401);
                }
                break;
            } catch (mysqli_sql_exception $error) {
                if ($error->getCode() !== 1062 || $attempt >= 2) {
                    throw $error;
                }
            }
        }
        if ($categories !== null) {
            ct_update_cake_categories($db, (int)$db->insert_id, $categories);
        }
        return ['saved' => true, 'slug' => $slug];
    }

    $admin = ct_is_admin($db, $actorId);
    $ownedCake = 'cakes c JOIN accounts a ON a.ID = c.user_id';
    $condition = 'c.ID = ? AND (c.user_id = ? OR ? = 1) AND c.active IN (0, 1) AND a.active = 1';
    $where = [$cakeId, $actorId, (int)$admin];
    $summarySql = '';
    $summaryValues = [];
    if (array_key_exists('summary', $input)) {
        if (!$admin) {
            ct_json(['error' => 'Administrator access required.'], 403);
        }
        $summary = $input['summary'];
        if (!is_string($summary) || !preg_match('/\A.{0,600}\z/us', $summary) ||
            preg_match_all('/\S+/u', $summary) >= 100) {
            ct_json(['error' => 'Use fewer than 100 words and at most 600 characters for the summary.'], 400);
        }
        $summarySql = ', c.ct_summary = ?';
        $summaryValues[] = trim($summary) === '' ? null : trim($summary);
    }
    $db->execute_query(
        "UPDATE $ownedCake SET c.title = ?, c.description = ?, c.active = COALESCE(?, c.active),
         c.updated_at = UTC_TIMESTAMP() $summarySql
         WHERE $condition",
        [trim($title), trim($description), $active, ...$summaryValues, ...$where]
    );
    // An identical save can also affect zero rows.
    if (!$db->affected_rows && !$db->execute_query(
        "SELECT 1 FROM $ownedCake WHERE $condition", $where
    )->fetch_row()) {
        ct_json(['error' => 'This cake is unavailable for editing.'], 404);
    }
    if ($categories !== null) {
        ct_update_cake_categories($db, $cakeId, $categories);
    }
    return ['saved' => true];
}

function ct_register_account(mysqli $db, string $username, string $password, mixed $email): int
{
    $email = is_string($email) ? trim($email) : '';
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        ct_json(['error' => 'Enter a valid email address up to 254 characters.'], 400);
    }
    if (!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{2,29}\z/', $username)) {
        ct_json(['error' => 'Use 3–30 letters, numbers, underscores or hyphens. Start with a letter or number.'], 400);
    }
    if (strtolower($username) === 'anonymous') {
        ct_json(['error' => 'Anonymous is reserved for guest comments. Choose another username.'], 400);
    }
    if (!preg_match('/\A.{12,128}\z/us', $password)) {
        ct_json(['error' => 'Use 12–128 characters for your password.'], 400);
    }

    // Legacy columns are required even when a new baker has no profile yet.
    try {
        $db->execute_query(
            "INSERT INTO accounts
                (email, username, display_name, slug, password, country, description, specialization,
                 salt, website, twitter, passcode, IP, creation_date, last_processed,
                 notify_mailinglist, notify_comments)
             VALUES (?, ?, ?, ?, ?, '', '', '', '', '', '', '', '', UTC_TIMESTAMP(),
                     UTC_TIMESTAMP(), 0, 0)",
            [$email, $username, $username, strtolower($username), password_hash($password, PASSWORD_ARGON2ID)]
        );
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1062) {
            throw $error;
        }
        ct_json(['error' => 'That username or email is already in use. Try another or log in.'], 409);
    }
    return (int)$db->insert_id;
}

try {
    switch ($_SERVER['REQUEST_METHOD'] ?? '') {
        case 'GET':
            ct_account_start_session();
            $account = null;
            if (isset($_SESSION['account_id'])) {
                if (($_SESSION['expires_at'] ?? 0) > time()) {
                    require_once __DIR__ . '/_db.php';
                    $account = ct_account_details(ct_db(), $_SESSION['account_id']);
                }
                if ($account === null || (!ct_local_accounts() && !$account['isAdmin'])) {
                    $account = null;
                    $_SESSION = [];
                }
            }
            if (!$account && isset($_COOKIE['ct_signed_in'])) ct_login_hint(false);
            ct_json(ct_account_payload($account));

        case 'POST':
            $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
            if ($contentType !== 'application/json') {
                ct_json(['error' => 'Expected a JSON request.'], 415);
            }

            ct_account_start_session();
            if (!isset($_SESSION['csrf_token']) ||
                !hash_equals($_SESSION['csrf_token'], $_SERVER['HTTP_X_CT_CSRF_TOKEN'] ?? '')) {
                ct_json(['error' => 'Refresh the page and try again.'], 403);
            }

            // Allow multibyte profile text alongside the address fields.
            $body = (string)file_get_contents('php://input', false, null, 0, 16385);
            if (strlen($body) > 16384) {
                ct_json(['error' => 'Request is too large.'], 413);
            }
            $input = json_decode($body, true);
            if (($input['action'] ?? '') === 'logout') {
                $id = ($_SESSION['expires_at'] ?? 0) > time() ? ($_SESSION['account_id'] ?? null) : null;
                ct_account_end_session();
                $counts = null;
                if ($id) {
                    try {
                        $counts = ct_logout_cake_counts($id);
                    } catch (Throwable $e) {
                        error_log('Unable to load logout cake counts: ' . $e->getMessage());
                    }
                }
                ct_json(['account' => null, 'cakeCounts' => $counts]);
            }

            $adminActions = ['setFeatured', 'generateSummary'];
            if (in_array($input['action'] ?? '', ['settings', 'editCake', 'createCake', ...$adminActions], true)) {
                $id = $_SESSION['account_id'] ?? null;
                if (!$id || ($_SESSION['expires_at'] ?? 0) <= time()) {
                    ct_json(['error' => 'Please log in again.'], 401);
                }
                require_once __DIR__ . '/_db.php';
                $db = ct_db();
                if (!ct_local_accounts() && !ct_is_admin($db, $id)) {
                    ct_account_end_session();
                    ct_json(['error' => 'Administrator access required.'], 403);
                }
                if (in_array($input['action'], $adminActions, true)) {
                    session_write_close();
                    require_once __DIR__ . '/_cake-admin.php';
                    ct_json(ct_cake_admin_action($db, $id, $input));
                }
                if ($input['action'] === 'editCake' || $input['action'] === 'createCake') {
                    $db->begin_transaction();
                    try {
                        $result = ct_save_cake($db, $id, $input);
                        $db->commit();
                    } catch (Throwable $error) {
                        $db->rollback();
                        throw $error;
                    }
                    ct_json($result);
                }
                $name = $input['displayName'] ?? null;
                $prefs = $input['commentPrefs'] ?? null;
                if (!is_string($name) || !preg_match('/\A[^\p{Cc}]{1,60}\z/u', trim($name)) ||
                    !is_bool($input['directoryEnabled'] ?? null) ||
                    !is_bool($input['notifyComments'] ?? null) || !is_bool($input['newsletter'] ?? null) ||
                    !is_string($prefs) || !preg_match('/\AP?M?G?O?\z/', $prefs)) {
                    ct_json(['error' => 'Check your display name and preferences.'], 400);
                }
                $changes = ct_profile_changes($input['profile'] ?? []);
                $sql = 'UPDATE accounts SET display_name = ?, directory_enabled = ?, notify_comments = ?, notify_mailinglist = ?,
                        comment_prefs = IF(account_type = 1, ?, comment_prefs)';
                foreach ($changes as $column => $value) {
                    $sql .= in_array($column, ['description', 'website'], true)
                        ? ", $column = IF(account_type = 1, ?, $column)"
                        : ", $column = ?";
                }
                $db->execute_query($sql . ' WHERE ID = ? AND active = 1', [
                    trim($name), (int)$input['directoryEnabled'], (int)$input['notifyComments'], (int)$input['newsletter'], $prefs,
                    ...array_values($changes), $id,
                ]);
                $account = ct_account_details($db, $id);
                if (!$account) {
                    ct_json(['error' => 'Please log in again.'], 401);
                }
                ct_json(ct_account_payload($account));
            }

            $username = $input['username'] ?? null;
            $password = $input['password'] ?? null;
            $action = $input['action'] ?? '';
            if ($action === 'signup' && !ct_local_accounts()) {
                ct_json(['error' => 'Registration is closed.'], 403);
            }
            if (!in_array($action, ['login', 'signup'], true) || !is_string($username) || !is_string($password)) {
                ct_json(['error' => 'Enter your username and password.'], 400);
            }
            $username = trim($username);
            if ($username === '' || $password === '' || strlen($username) > 100 || strlen($password) > 1024) {
                ct_json(['error' => 'Enter a valid username and password.'], 400);
            }

            require_once __DIR__ . '/_db.php';
            $db = ct_db();
            if ($action === 'signup') {
                if (isset($_SESSION['account_id'])) {
                    ct_json(['error' => 'Log out before creating another account.'], 409);
                }
            } else {
                $account = $db->execute_query(
                    "SELECT ID, password FROM accounts WHERE username = ? AND active = 1
                     AND (role = 'admin' OR ? = 1)",
                    [$username, (int)ct_local_accounts()]
                )->fetch_assoc();
                if (!ct_local_accounts()) {
                    ct_limit_admin_login($db, $account ? (int)$account['ID'] : null);
                }
                if ($account === null || !str_starts_with($account['password'], '$argon2id$') ||
                    !password_verify($password, $account['password'])) {
                    ct_json(['error' => 'The username or password is incorrect.'], 401);
                }
                $id = (int)$account['ID'];
            }
            if (!session_regenerate_id(true)) {
                throw new RuntimeException('Unable to renew the account session.');
            }
            $db->begin_transaction();
            try {
                if ($action === 'signup') {
                    $id = ct_register_account($db, $username, $password, $input['email'] ?? null);
                }
                // Claim the daily coin and mark the day in one write, even across devices.
                $db->execute_query(
                    'UPDATE accounts SET coins = coins + 1, last_login = UTC_TIMESTAMP()
                     WHERE ID = ? AND active = 1 AND (last_login IS NULL OR last_login < UTC_DATE())',
                    [$id]
                );
                $awarded = $db->affected_rows === 1;
                if (!$awarded) {
                    $db->execute_query(
                        'UPDATE accounts SET last_login = UTC_TIMESTAMP()
                         WHERE ID = ? AND active = 1 AND last_login >= UTC_DATE()',
                        [$id]
                    );
                }
                $details = ct_account_details($db, $id);
                if ($details === null || (!ct_local_accounts() && !$details['isAdmin'])) {
                    $db->rollback();
                    ct_json(['error' => 'The username or password is incorrect.'], 401);
                }
                $db->commit();
            } catch (Throwable $error) {
                $db->rollback();
                throw $error;
            }
            $_SESSION = [
                'account_id' => $id,
                'expires_at' => time() + CT_ACCOUNT_SESSION_LIFETIME,
            ];
            ct_login_hint(true);
            ct_json(ct_account_payload($details) + ['dailyCoinAwarded' => $awarded]);

        default:
            header('Allow: GET, POST');
            ct_json(['error' => 'Method not allowed.'], 405);
    }
} catch (Throwable $error) {
    error_log('Cake Theater account session failed: ' . get_class($error) . ' (' . $error->getCode() . ')');
    ct_json(['error' => 'Account login is temporarily unavailable.'], 500);
}
