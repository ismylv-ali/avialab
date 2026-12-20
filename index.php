<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function database(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = new PDO('sqlite:' . __DIR__ . DIRECTORY_SEPARATOR . 'maintenance.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec((string) file_get_contents(__DIR__ . DIRECTORY_SEPARATOR . 'database.sql'));

    $columns = $pdo->query('PRAGMA table_info(maintenance)')->fetchAll();
    $hasUserId = false;
    foreach ($columns as $column) {
        if ($column['name'] === 'user_id') {
            $hasUserId = true;
            break;
        }
    }
    if (!$hasUserId) {
        $pdo->exec('ALTER TABLE maintenance ADD COLUMN user_id INTEGER REFERENCES users(id) ON DELETE CASCADE');
    }
    $pdo->exec('CREATE INDEX IF NOT EXISTS ix_maintenance_user_due_date ON maintenance (user_id, due_date)');

    return $pdo;
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrfToken(), $submitted)) {
        http_response_code(400);
        exit('Sorğu təsdiqlənmədi. Səhifəni yeniləyib yenidən cəhd edin.');
    }
}

function currentUserId(): ?int
{
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

function renderAuthForm(string $mode, array $errors = [], string $email = ''): void
{
    $isRegister = $mode === 'register';
    $title = $isRegister ? 'Qeydiyyat' : 'Daxil ol';
    $action = $isRegister ? '/register' : '/login';
    renderHeader($title);
    ?>
    <div class="eyebrow">Aviasiya texniki xidməti</div>
    <h1 class="maintenance-title"><?= e($title) ?></h1>
    <p class="maintenance-description"><?= $isRegister ? 'Hesab yaradaraq texniki xidmət qeydlərinizi idarə edin.' : 'Texniki xidmət jurnalına davam etmək üçün hesabınıza daxil olun.' ?></p>

    <form class="maintenance-form auth-form" method="post" action="<?= e($action) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <?php if ($errors !== []): ?>
        <div class="validation-summary-errors"><ul>
          <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul></div>
      <?php endif; ?>
      <div class="form-field">
        <label for="email">E-poçt</label>
        <input id="email" name="email" type="email" value="<?= e($email) ?>" autocomplete="email" maxlength="254" required>
      </div>
      <div class="form-field">
        <label for="password">Şifrə</label>
        <input id="password" name="password" type="password" autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>" minlength="8" maxlength="72" required>
      </div>
      <?php if ($isRegister): ?>
        <div class="form-field">
          <label for="password_confirmation">Şifrəni təkrar daxil edin</label>
          <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
        </div>
      <?php endif; ?>
      <div class="form-buttons">
        <button class="button" type="submit"><?= e($title) ?></button>
      </div>
      <p class="auth-switch">
        <?= $isRegister ? 'Artıq hesabınız var?' : 'Hesabınız yoxdur?' ?>
        <a href="<?= $isRegister ? '/login' : '/register' ?>"><?= $isRegister ? 'Daxil olun' : 'Qeydiyyatdan keçin' ?></a>
      </p>
    </form>
    <?php
    renderFooter();
}

function postString(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}

function renderHeader(string $title): void
{
    $userEmail = isset($_SESSION['user_email']) && is_string($_SESSION['user_email'])
        ? $_SESSION['user_email']
        : null;
    ?>
    <!doctype html>
    <html lang="az">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <meta name="theme-color" content="#f3f5f2">
      <title><?= e($title) ?> | Aviation maintenance</title>
      <link rel="stylesheet" href="/style.css">
    </head>
    <body>
      <div class="maintenance-page">
        <header class="topbar">
          <a class="brand" href="/" aria-label="Aviation units">
            <span class="brand-mark" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none"><path d="M3 13.2 21 5l-6.1 14-2.7-5.3L3 13.2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m12.2 13.7 4.1-4.1" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            </span>
            <span><span class="brand-name">FLIGHT / UNITS</span><span class="brand-caption">Aviasiya texniki xidməti</span></span>
          </a>
          <div class="account-nav">
            <?php if ($userEmail !== null): ?>
              <span class="account-email"><?= e($userEmail) ?></span>
              <form class="logout-form" method="post" action="/logout">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <button type="submit">Çıxış</button>
              </form>
            <?php else: ?>
              <a class="maintenance-link" href="/login">Daxil ol</a>
              <a class="maintenance-link" href="/register">Qeydiyyat</a>
            <?php endif; ?>
            <a class="maintenance-link" href="/">Vahid çeviricisi</a>
          </div>
        </header>
        <main>
    <?php
}

function renderFooter(): void
{
    ?>
        </main>
      </div>
    </body>
    </html>
    <?php
}

function renderForm(array $entry, array $errors = []): void
{
    $isEdit = (int) ($entry['id'] ?? 0) > 0;
    $title = $isEdit ? 'Qeydi redaktə et' : 'Yeni qeyd';
    $action = $isEdit ? '/maintenance/edit/' . (int) $entry['id'] : '/maintenance/create';
    renderHeader($title);
    ?>
    <div class="eyebrow">Texniki xidmət jurnalı</div>
    <h1 class="maintenance-title"><?= e($title) ?></h1>
    <p class="maintenance-description">Təyyarə və texniki iş məlumatlarını daxil edin.</p>

    <form class="maintenance-form" method="post" action="<?= e($action) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <?php if ($errors !== []): ?>
        <div class="validation-summary-errors"><ul>
          <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul></div>
      <?php endif; ?>
      <div class="form-field">
        <label for="aircraft_number">Təyyarə nömrəsi</label>
        <input id="aircraft_number" name="aircraft_number" value="<?= e((string) $entry['aircraft_number']) ?>" autocomplete="off" maxlength="50" required>
      </div>
      <div class="form-field">
        <label for="work_description">İş təsviri</label>
        <textarea id="work_description" name="work_description" maxlength="1000" required><?= e((string) $entry['work_description']) ?></textarea>
      </div>
      <div class="form-field">
        <label for="due_date">Bitmə tarixi</label>
        <input id="due_date" name="due_date" type="date" value="<?= e((string) $entry['due_date']) ?>" required>
      </div>
      <div class="form-field">
        <label for="status">Status</label>
        <select id="status" name="status">
          <?php foreach (['Pending', 'In Progress', 'Done'] as $status): ?>
            <option value="<?= e($status) ?>" <?= $entry['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-buttons">
        <button class="button" type="submit">Yadda saxla</button>
        <a class="button-link button-secondary" href="/maintenance">Ləğv et</a>
      </div>
    </form>
    <?php
    renderFooter();
}

function validateInput(): array
{
    $aircraftNumber = trim((string) ($_POST['aircraft_number'] ?? ''));
    $workDescription = trim((string) ($_POST['work_description'] ?? ''));
    $dueDate = trim((string) ($_POST['due_date'] ?? ''));
    $status = (string) ($_POST['status'] ?? '');
    $errors = [];

    if ($aircraftNumber === '' || mb_strlen($aircraftNumber) > 50) {
        $errors[] = 'Təyyarə nömrəsi tələb olunur və 50 simvoldan uzun ola bilməz.';
    }
    if ($workDescription === '' || mb_strlen($workDescription) > 1000) {
        $errors[] = 'İş təsviri tələb olunur və 1000 simvoldan uzun ola bilməz.';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
    if ($date === false || $date->format('Y-m-d') !== $dueDate) {
        $errors[] = 'Düzgün bitmə tarixi daxil edin.';
    }
    if (!in_array($status, ['Pending', 'In Progress', 'Done'], true)) {
        $errors[] = 'Status düzgün seçilməyib.';
    }

    return [[
        'aircraft_number' => $aircraftNumber,
        'work_description' => $workDescription,
        'due_date' => $dueDate,
        'status' => $status,
    ], $errors];
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/' && $method === 'GET') {
    readfile(__DIR__ . DIRECTORY_SEPARATOR . 'index.html');
    exit;
}

if (($path === '/login' || $path === '/register') && in_array($method, ['GET', 'POST'], true)) {
    $mode = $path === '/register' ? 'register' : 'login';
    if (currentUserId() !== null) {
        redirect('/maintenance');
    }

    if ($method === 'GET') {
        renderAuthForm($mode);
        exit;
    }

    verifyCsrfToken();
    $email = strtolower(postString('email'));
    $password = $_POST['password'] ?? '';
    $errors = [];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $errors[] = 'Düzgün e-poçt ünvanı daxil edin.';
    }
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Şifrə 8-72 simvol arasında olmalıdır.';
    }

    if ($mode === 'register') {
        $confirmation = $_POST['password_confirmation'] ?? '';
        if (!is_string($confirmation) || !is_string($password) || !hash_equals($password, $confirmation)) {
            $errors[] = 'Şifrələr uyğun gəlmir.';
        }
        if ($errors === []) {
            $pdo = database();
            $check = $pdo->prepare('SELECT 1 FROM users WHERE email = :email');
            $check->execute(['email' => $email]);
            if ($check->fetchColumn() !== false) {
                $errors[] = 'Bu e-poçtla hesab artıq mövcuddur.';
            } else {
                $pdo->beginTransaction();
                try {
                    $insert = $pdo->prepare('INSERT INTO users (email, password_hash) VALUES (:email, :password_hash)');
                    $insert->execute(['email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
                    $userId = (int) $pdo->lastInsertId();
                    if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 1) {
                        $claimLegacyRecords = $pdo->prepare('UPDATE maintenance SET user_id = :user_id WHERE user_id IS NULL');
                        $claimLegacyRecords->execute(['user_id' => $userId]);
                    }
                    $pdo->commit();
                    session_regenerate_id(true);
                    unset($_SESSION['csrf_token']);
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['user_email'] = $email;
                    redirect('/maintenance');
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    if (($exception->errorInfo[1] ?? null) === 19) {
                        $errors[] = 'Bu e-poçtla hesab artıq mövcuddur.';
                    } else {
                        throw $exception;
                    }
                }
            }
        }
    } elseif ($errors === []) {
        $statement = database()->prepare('SELECT id, email, password_hash FROM users WHERE email = :email COLLATE NOCASE');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();
        if ($user === false || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'E-poçt və ya şifrə yanlışdır.';
        } else {
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_email'] = $user['email'];
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $rehash = database()->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
                $rehash->execute(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $user['id']]);
            }
            redirect('/maintenance');
        }
    }

    renderAuthForm($mode, $errors, $email);
    exit;
}

if ($path === '/logout' && $method === 'POST') {
    verifyCsrfToken();
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('/');
}

if (str_starts_with($path, '/maintenance') && currentUserId() === null) {
    redirect('/login');
}

if ($path === '/maintenance' && $method === 'GET') {
    $pdo = database();
    $userId = currentUserId();
    $today = (new DateTimeImmutable('today'))->format('Y-m-d');
    $overdueOnly = ($_GET['overdue'] ?? '') === 'true';
    if ($overdueOnly) {
        $statement = $pdo->prepare(
            "SELECT id, aircraft_number, work_description, due_date, status
             FROM maintenance
             WHERE user_id = :user_id AND due_date < :today AND status <> 'Done'
             ORDER BY due_date, aircraft_number"
        );
        $statement->execute(['user_id' => $userId, 'today' => $today]);
    } else {
        $statement = $pdo->prepare(
            'SELECT id, aircraft_number, work_description, due_date, status
             FROM maintenance
             WHERE user_id = :user_id
             ORDER BY due_date, aircraft_number'
        );
        $statement->execute(['user_id' => $userId]);
    }
    $entries = $statement->fetchAll();
    renderHeader('Texniki xidmət jurnalı');
    ?>
    <div class="maintenance-top">
      <div>
        <div class="eyebrow">Aviasiya texniki xidməti</div>
        <h1 class="maintenance-title">Texniki xidmət jurnalı</h1>
        <p class="maintenance-description">Təyyarələr üzrə planlaşdırılmış işləri izləyin.</p>
      </div>
      <a class="button-link" href="/maintenance/create">+ Yeni qeyd</a>
    </div>

    <div class="maintenance-toolbar">
      <span class="section-meta"><?= count($entries) ?> qeyd göstərilir</span>
      <?php if ($overdueOnly): ?>
        <a class="filter-link" href="/maintenance">Bütün qeydləri göstər</a>
      <?php else: ?>
        <a class="filter-link" href="/maintenance?overdue=true">Yalnız vaxtı keçən işlər</a>
      <?php endif; ?>
    </div>

    <div class="table-wrap">
      <table class="maintenance-table">
        <thead><tr><th>Təyyarə</th><th>İş təsviri</th><th>Bitmə tarixi</th><th>Status</th><th>Əməliyyatlar</th></tr></thead>
        <tbody>
          <?php if ($entries === []): ?>
            <tr><td class="empty-state" colspan="5"><?= $overdueOnly ? 'Vaxtı keçmiş tamamlanmamış iş yoxdur.' : 'Hələ texniki xidmət qeydi əlavə edilməyib.' ?></td></tr>
          <?php endif; ?>
          <?php foreach ($entries as $entry):
              $isOverdue = $entry['due_date'] < $today && $entry['status'] !== 'Done';
          ?>
            <tr class="<?= $isOverdue ? 'overdue-row' : '' ?>">
              <td><strong><?= e($entry['aircraft_number']) ?></strong></td>
              <td><?= e($entry['work_description']) ?></td>
              <td><?= e($entry['due_date']) ?><?php if ($isOverdue): ?> <span class="overdue-badge">Vaxtı keçib</span><?php endif; ?></td>
              <td><span class="status-badge <?= $entry['status'] === 'Done' ? 'status-done' : '' ?>"><?= e($entry['status']) ?></span></td>
              <td><div class="row-actions">
                <a class="button button-secondary" href="/maintenance/edit/<?= (int) $entry['id'] ?>">Redaktə</a>
                <?php if ($entry['status'] !== 'Done'): ?>
                  <form method="post" action="/maintenance/done/<?= (int) $entry['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <button class="button" type="submit">Done et</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="/maintenance/delete/<?= (int) $entry['id'] ?>" onsubmit="return confirm('Bu qeydi silmək istədiyinizə əminsiniz?')">
                  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                  <button class="button button-danger" type="submit">Sil</button>
                </form>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
    renderFooter();
    exit;
}

if ($path === '/maintenance/create' && $method === 'GET') {
    renderForm(['id' => 0, 'aircraft_number' => '', 'work_description' => '', 'due_date' => '', 'status' => 'Pending']);
    exit;
}

if ($path === '/maintenance/create' && $method === 'POST') {
    verifyCsrfToken();
    [$entry, $errors] = validateInput();
    if ($errors !== []) {
        renderForm($entry, $errors);
        exit;
    }
    $statement = database()->prepare(
        'INSERT INTO maintenance (user_id, aircraft_number, work_description, due_date, status)
         VALUES (:user_id, :aircraft_number, :work_description, :due_date, :status)'
    );
    $entry['user_id'] = currentUserId();
    $statement->execute($entry);
    redirect('/maintenance');
}

if (preg_match('~^/maintenance/edit/(\d+)$~', $path, $matches) === 1) {
    $id = (int) $matches[1];
    $pdo = database();
    $statement = $pdo->prepare('SELECT id, aircraft_number, work_description, due_date, status FROM maintenance WHERE id = :id AND user_id = :user_id');
    $statement->execute(['id' => $id, 'user_id' => currentUserId()]);
    $existing = $statement->fetch();
    if ($existing === false) {
        http_response_code(404);
        exit('Qeyd tapılmadı.');
    }

    if ($method === 'GET') {
        renderForm($existing);
        exit;
    }
    if ($method === 'POST') {
        verifyCsrfToken();
        [$entry, $errors] = validateInput();
        $entry['id'] = $id;
        if ($errors !== []) {
            renderForm($entry, $errors);
            exit;
        }
        $update = $pdo->prepare(
            'UPDATE maintenance
             SET aircraft_number = :aircraft_number, work_description = :work_description,
                 due_date = :due_date, status = :status
             WHERE id = :id AND user_id = :user_id'
        );
        $entry['user_id'] = currentUserId();
        $update->execute($entry);
        redirect('/maintenance');
    }
}

if (preg_match('~^/maintenance/(delete|done)/(\d+)$~', $path, $matches) === 1 && $method === 'POST') {
    verifyCsrfToken();
    $action = $matches[1];
    $id = (int) $matches[2];
    if ($action === 'delete') {
        $statement = database()->prepare('DELETE FROM maintenance WHERE id = :id AND user_id = :user_id');
    } else {
        $statement = database()->prepare("UPDATE maintenance SET status = 'Done' WHERE id = :id AND user_id = :user_id AND status <> 'Done'");
    }
    $statement->execute(['id' => $id, 'user_id' => currentUserId()]);
    if ($statement->rowCount() === 0) {
        http_response_code(404);
        exit('Qeyd tapılmadı.');
    }
    redirect('/maintenance');
}

http_response_code(404);
echo 'Səhifə tapılmadı.';
