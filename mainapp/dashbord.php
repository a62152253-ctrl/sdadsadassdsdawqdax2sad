<?php
// mainapp/dashbord.php - High-fidelity modern, minimalist dashboard for SaaS notes app.

declare(strict_types=1);

require_once __DIR__ . '/../notes/functions/note_security.php';
require_once __DIR__ . '/../db.php';

enforce_login();

$userId = (int)$_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'Użytkownik';
$pdo = getPDO();

// Ensure is_trashed column exists in table (Self-healing migration)
try {
    @$pdo->exec("ALTER TABLE notes ADD COLUMN is_trashed INTEGER DEFAULT 0");
} catch (PDOException $e) {}

// Handle notes trash/restore/delete actions safely
$msgText = '';
$msgType = 'info';

if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $noteIdAction = isset($_GET['note_id']) ? (int)$_GET['note_id'] : 0;

    if ($noteIdAction > 0) {
        // Verify ownership
        $stmtCheck = $pdo->prepare('SELECT id FROM notes WHERE id = :id AND user_id = :uid');
        $stmtCheck->execute([':id' => $noteIdAction, ':uid' => $userId]);
        if ($stmtCheck->fetch()) {
            if ($action === 'trash') {
                $stmt = $pdo->prepare('UPDATE notes SET is_trashed = 1, is_pinned = 0 WHERE id = :id');
                $stmt->execute([':id' => $noteIdAction]);
                header('Location: dashbord.php?msg=trashed');
                exit;
            } elseif ($action === 'restore') {
                $stmt = $pdo->prepare('UPDATE notes SET is_trashed = 0 WHERE id = :id');
                $stmt->execute([':id' => $noteIdAction]);
                header('Location: dashbord.php?filter=trash&msg=restored');
                exit;
            } elseif ($action === 'delete') {
                // Delete version history first
                $stmt = $pdo->prepare('DELETE FROM note_versions WHERE note_id = :nid');
                $stmt->execute([':nid' => $noteIdAction]);
                // Delete actual note
                $stmt = $pdo->prepare('DELETE FROM notes WHERE id = :id');
                $stmt->execute([':id' => $noteIdAction]);
                header('Location: dashbord.php?filter=trash&msg=deleted');
                exit;
            }
        }
    }
}

// Handle notification messages
$msg = $_GET['msg'] ?? '';
if ($msg === 'trashed') {
    $msgText = 'Notatka została przeniesiona do kosza.';
    $msgType = 'success';
} elseif ($msg === 'restored') {
    $msgText = 'Notatka została przywrócona pomyślnie.';
    $msgType = 'success';
} elseif ($msg === 'deleted') {
    $msgText = 'Notatka oraz jej historia zostały usunięte bezpowrotnie.';
    $msgType = 'success';
}

// Handle Change Password Form Submissions
$settingsError = '';
$settingsSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $settingsError = 'Wypełnij wszystkie pola.';
    } elseif (strlen($newPassword) < 6) {
        $settingsError = 'Nowe hasło musi mieć co najmniej 6 znaków.';
    } elseif ($newPassword !== $confirmPassword) {
        $settingsError = 'Nowe hasła nie są identyczne.';
    } else {
        // Retrieve current password hash
        $stmtUser = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
        $stmtUser->execute([':id' => $userId]);
        $userObj = $stmtUser->fetch();

        if ($userObj && password_verify($currentPassword, $userObj['password_hash'])) {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmtUpdate = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $stmtUpdate->execute([':hash' => $newHash, ':id' => $userId]);
            $settingsSuccess = 'Hasło zostało pomyślnie zmienione!';
        } else {
            $settingsError = 'Aktualne hasło jest nieprawidłowe.';
        }
    }
}

// Load user info for Profile view
$stmtUser = $pdo->prepare('SELECT created_at FROM users WHERE id = :id');
$stmtUser->execute([':id' => $userId]);
$userObj = $stmtUser->fetch();
$userCreatedAt = $userObj ? $userObj['created_at'] : 'Brak danych';

// Fetch all notes (both in active state and trashed) to calculate counts and tags
$stmtAll = $pdo->prepare('SELECT id, title, content, updated_at, status, color, is_pinned, is_trashed FROM notes WHERE user_id = :uid');
$stmtAll->execute([':uid' => $userId]);
$allNotes = $stmtAll->fetchAll();

// Calculate summary statistics
$totalNotes = 0;
$pinnedCount = 0;
$roboczeCount = 0;
$gotoweCount = 0;
$allTags = [];

foreach ($allNotes as $n) {
    if ((int)($n['is_trashed'] ?? 0) === 0) {
        $totalNotes++;
        if ((int)($n['is_pinned'] ?? 0) === 1) {
            $pinnedCount++;
        }
        $status = $n['status'] ?? 'Robocza';
        if ($status === 'Robocza') {
            $roboczeCount++;
        } elseif ($status === 'Gotowa') {
            $gotoweCount++;
        }

        // Extract tags from JSON content
        if (!empty($n['content'])) {
            $parsed = json_decode($n['content'], true);
            if (is_array($parsed) && !empty($parsed['tags'])) {
                foreach ($parsed['tags'] as $t) {
                    $tClean = trim((string)$t);
                    if ($tClean !== '') {
                        $allTags[$tClean] = ($allTags[$tClean] ?? 0) + 1;
                    }
                }
            }
        }
    }
}

// Prepare SQL query based on filters and search
$filter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';

$sql = 'SELECT id, title, content, updated_at, status, color, is_pinned FROM notes WHERE user_id = :uid';
$params = [':uid' => $userId];

if ($filter === 'trash') {
    $sql .= ' AND is_trashed = 1';
} else {
    $sql .= ' AND is_trashed = 0';
    if ($filter === 'pinned') {
        $sql .= ' AND is_pinned = 1';
    } elseif ($filter === 'robocza') {
        $sql .= ' AND status = \'Robocza\'';
    } elseif ($filter === 'gotowa') {
        $sql .= ' AND status = \'Gotowa\'';
    } elseif ($filter === 'archiwum') {
        $sql .= ' AND status = \'Archiwum\'';
    }
}

if ($search !== '') {
    $sql .= ' AND (title LIKE :search OR content LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$sql .= ' ORDER BY is_pinned DESC, updated_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notes = $stmt->fetchAll();

// If filtering by Tag, we filter on the PHP side for precision (JSON tags)
if ($filter === 'tag') {
    $targetTag = $_GET['tag'] ?? '';
    $notes = array_filter($notes, function($n) use ($targetTag) {
        if (!empty($n['content'])) {
            $parsed = json_decode($n['content'], true);
            if (is_array($parsed) && !empty($parsed['tags'])) {
                return in_array($targetTag, $parsed['tags'], true);
            }
        }
        return false;
    });
}

// Limit displaying notes to 6 on main page view unless filtered or searching
$displayedNotes = $notes;
$isMainLanding = ($filter === '' && $search === '');
if ($isMainLanding && count($notes) > 6) {
    $displayedNotes = array_slice($notes, 0, 6);
    $showAllLink = true;
} else {
    $showAllLink = false;
}

// Determine view/filter title
$filterName = 'Ostatnio edytowane notatki';
if ($filter === 'all') {
    $filterName = 'Wszystkie notatki';
} elseif ($filter === 'pinned') {
    $filterName = 'Ulubione notatki';
} elseif ($filter === 'trash') {
    $filterName = 'Kosz';
} elseif ($filter === 'robocza') {
    $filterName = 'Wersje robocze';
} elseif ($filter === 'gotowa') {
    $filterName = 'Ukończone notatki';
} elseif ($filter === 'tag') {
    $filterName = 'Kategoria: #' . htmlspecialchars($_GET['tag'] ?? '');
} elseif ($filter === 'settings') {
    $filterName = 'Ustawienia';
} elseif ($filter === 'profile') {
    $filterName = 'Profil użytkownika';
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SaaS Dashboard — NOVA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #0b0c10;
            --surface: #12131a;
            --surface-hover: #191b26;
            --border: rgba(255, 255, 255, 0.08);
            --border-hover: rgba(255, 255, 255, 0.15);
            --text: #ffffff;
            --text-soft: #9aa0a6;
            --text-faint: #5f6368;
            --accent: #7c5cff;
            --accent-soft: rgba(124, 92, 255, 0.12);
            --accent-hover: #6947f5;
            --danger: #ff5a5a;
            --success: #3ecf8e;
            --warning: #fbc02d;
            --radius-sm: 8px;
            --radius-md: 14px;
            --radius-lg: 20px;
            --sidebar-width: 280px;
            --transition: 200ms cubic-bezier(0.4, 0.0, 0.2, 1);
        }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            -webkit-font-smoothing: antialiased;
        }

        /* ── Sidebar Navigation ── */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            padding: 32px 20px;
            position: fixed;
            top: 0; bottom: 0; left: 0;
            z-index: 100;
            transition: transform var(--transition);
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 3px;
            color: var(--text);
            text-decoration: none;
            margin-bottom: 24px;
            padding-left: 12px;
        }

        .sidebar-logo span {
            color: var(--accent);
            filter: drop-shadow(0 0 8px rgba(124,92,255,0.6));
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
            overflow-y: auto;
            flex-grow: 1;
        }

        .sidebar-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            color: var(--text-soft);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all var(--transition);
        }

        .sidebar-item:hover {
            background: var(--accent-soft);
            color: var(--accent);
        }

        .sidebar-item.active {
            background: var(--accent);
            color: #ffffff;
        }

        .sidebar-icon-svg {
            width: 18px;
            height: 18px;
            margin-right: 12px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            flex-shrink: 0;
        }

        .sidebar-label {
            flex-grow: 1;
        }

        .sidebar-badge {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-soft);
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 10px;
        }

        .sidebar-item.active .sidebar-badge {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        .sidebar-divider {
            height: 1px;
            background: var(--border);
            margin: 16px 0;
        }

        .sidebar-footer {
            margin-top: auto;
        }

        .logout-link:hover {
            background: rgba(255, 90, 90, 0.1);
            color: var(--danger);
        }

        /* ── Main Container ── */
        .main-container {
            margin-left: var(--sidebar-width);
            flex-grow: 1;
            padding: 40px 48px;
            max-width: 1400px;
            display: flex;
            flex-direction: column;
            gap: 32px;
        }

        /* ── Header Row ── */
        .dashboard-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
        }

        .user-welcome h1 {
            font-size: clamp(28px, 4vw, 36px);
            font-weight: 800;
            letter-spacing: -1.5px;
            line-height: 1.1;
            margin-bottom: 6px;
        }

        .user-welcome h1 span {
            background: linear-gradient(90deg, #ffffff, #a38dff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .user-welcome p {
            color: var(--text-soft);
            font-size: 14px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .btn-new-note {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--accent);
            color: #ffffff;
            padding: 12px 24px;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: all var(--transition);
            box-shadow: 0 4px 12px rgba(124, 92, 255, 0.3);
        }

        .btn-new-note:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(124, 92, 255, 0.5);
        }

        /* ── Summary Stats Grid ── */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            transition: all var(--transition);
        }

        .stat-card:hover {
            border-color: var(--border-hover);
            transform: translateY(-2px);
        }

        .stat-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--text-soft);
        }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        /* ── Dashboard Content Layout ── */
        .dashboard-content {
            display: flex;
            flex-direction: column;
            gap: 32px;
        }

        /* ── Sections ── */
        .dashboard-section {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .section-header h2 {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .section-link {
            font-size: 13px;
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
        }

        .section-link:hover {
            text-decoration: underline;
        }

        /* ── Notes Grid ── */
        .notes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 16px;
        }

        .note-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 20px;
            text-decoration: none;
            color: var(--text);
            display: flex;
            flex-direction: column;
            gap: 12px;
            position: relative;
            transition: all var(--transition);
        }

        .note-card:hover {
            border-color: var(--border-hover);
            background: var(--surface-hover);
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
        }

        .note-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .note-icon-container {
            width: 36px;
            height: 36px;
            background: var(--accent-soft);
            color: var(--accent);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .note-icon-svg {
            width: 16px;
            height: 16px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .badge-pinned {
            background: #e37400;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 12px;
        }

        .note-title {
            font-size: 15px;
            font-weight: 700;
            line-height: 1.4;
        }

        .note-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: auto;
            border-top: 1px solid var(--border);
            padding-top: 12px;
        }

        .badge-status {
            background: rgba(255, 255, 255, 0.08);
            color: var(--text-soft);
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 8px;
        }

        .note-date {
            font-size: 11px;
            color: var(--text-faint);
        }

        .toast-banner {
            background: #12351f;
            border: 1px solid #1c5230;
            color: #b8f7ca;
            padding: 14px 20px;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 500;
        }

        /* ── Mobile UI ── */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-container {
                margin-left: 0;
                padding: 24px;
            }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR NAVIGATION -->
    <aside class="sidebar">
        <a href="dashbord.php" class="sidebar-logo">
            <span>◆</span> NOVA
        </a>

        <nav class="sidebar-nav">
            <a href="dashbord.php" class="sidebar-item <?= ($filter === '' && !isset($_GET['search'])) ? 'active' : '' ?>">
                <svg class="sidebar-icon-svg" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                <span class="sidebar-label">Strona główna</span>
            </a>

            <a href="dashbord.php?filter=all" class="sidebar-item <?= ($filter === 'all') ? 'active' : '' ?>"><svg class="sidebar-icon-svg" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                <span class="sidebar-label">Wszystkie notatki</span>
                <span class="sidebar-badge"><?= $totalNotes ?></span>
            </a>

            <a href="dashbord.php?filter=pinned" class="sidebar-item <?= ($filter === 'pinned') ? 'active' : '' ?>">
                <svg class="sidebar-icon-svg" style="stroke: #e37400;" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                <span class="sidebar-label">Ulubione notatki</span>
                <?php if ($pinnedCount > 0): ?>
                    <span class="sidebar-badge" style="background: #e37400; color: #fff;"><?= $pinnedCount ?></span>
                <?php endif; ?>
            </a>

            <a href="dashbord.php?filter=trash" class="sidebar-item <?= ($filter === 'trash') ? 'active' : '' ?>">
                <svg class="sidebar-icon-svg" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                <span class="sidebar-label">Kosz</span>
            </a>

            <div class="sidebar-divider"></div>

            <a href="../notes/add_note.php" class="sidebar-item" style="border: 1px dashed var(--border);">
                <svg class="sidebar-icon-svg" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span class="sidebar-label">Utwórz nową notatkę</span>
            </a>

            <a href="dashbord.php?filter=settings" class="sidebar-item <?= ($filter === 'settings') ? 'active' : '' ?>">
                <svg class="sidebar-icon-svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                <span class="sidebar-label">Ustawienia konta</span>
            </a>

            <a href="dashbord.php?filter=profile" class="sidebar-item <?= ($filter === 'profile') ? 'active' : '' ?>">
                <svg class="sidebar-icon-svg" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                <span class="sidebar-label">Profil użytkownika</span>
            </a>

            <div class="sidebar-divider"></div>
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1.5px; color: var(--text-faint); padding: 0 16px 8px;">Kategorie / Tagi</div>
            <?php if (empty($allTags)): ?>
                <div style="font-size: 12px; color: var(--text-faint); padding: 0 16px;">Brak tagów</div>
            <?php else: ?>
                <?php foreach ($allTags as $tag => $count): ?>
                    <a href="dashbord.php?filter=tag&tag=<?= urlencode($tag) ?>" class="sidebar-item <?= ($filter === 'tag' && ($_GET['tag'] ?? '') === $tag) ? 'active' : '' ?>">
                        <span class="sidebar-icon">🏷️</span>
                        <span class="sidebar-label">#<?= htmlspecialchars($tag) ?></span>
                        <span class="sidebar-badge"><?= $count ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="sidebar-divider"></div>

            <a href="../logout.php" class="sidebar-item logout-link">
                <svg class="sidebar-icon-svg" style="stroke: var(--danger);" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                <span class="sidebar-label">Wylogowanie</span>
            </a>
        </nav>
    </aside>

    <!-- MAIN DASHBOARD WRAPPER -->
    <main class="main-container">

        <!-- HEADER -->
        <header class="dashboard-header">
            <div class="user-welcome">
                <h1>Witaj w <span>NOVA</span>, <?= htmlspecialchars($username) ?> 👋</h1>
                <p>Twój nowoczesny, produkcyjny panel osobistego asystenta notatek.</p>
            </div>

            <div class="header-actions">
                <form method="get" action="dashbord.php" style="display: flex; gap: 8px;">
                    <input type="text" name="search" placeholder="Wyszukaj notatki..." value="<?= htmlspecialchars($search) ?>" style="padding: 10px 14px; border-radius: 6px; border: 1px solid var(--border); background: var(--surface); color: white; font-size: 14px; outline: none; width: 220px;">
                    <button type="submit" style="padding: 10px 16px; font-size: 14px; border-radius: 6px; font-weight: 600; width: auto; background: var(--border);">Szukaj</button>
                </form>
                <a href="../notes/add_note.php" class="btn-new-note">
                    ➕ Nowa notatka
                </a>
            </div>
        </header>

        <!-- STATS SECTION -->
        <section class="summary-grid">
            <div class="stat-card">
                <span class="stat-label">Wszystkie Notatki</span>
                <span class="stat-value"><?= $totalNotes ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Przypięte (Ulubione)</span>
                <span class="stat-value" style="color: var(--warning);"><?= $pinnedCount ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Wersje Robocze</span>
                <span class="stat-value" style="color: var(--text-soft);"><?= $roboczeCount ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Ukończone</span>
                <span class="stat-value" style="color: var(--success);"><?= $gotoweCount ?></span>
            </div>
        </section>

        <!-- NOTIFICATION BANNER -->
        <?php if ($msgText): ?>
            <div class="toast-banner">
                <?= htmlspecialchars($msgText) ?>
            </div>
        <?php endif; ?>

        <!-- LAYOUT CONTENT -->
        <div class="dashboard-content">

            <?php if ($filter === 'settings'): ?>
                <!-- SETTINGS VIEW -->
                <section class="dashboard-section" style="max-width: 500px;">
                    <h2>Ustawienia konta / Zmiana hasła</h2>

                    <?php if ($settingsError): ?>
                        <div style="background: rgba(255, 80, 80, 0.1); border: 1px solid rgba(255, 80, 80, 0.2); color: #ffaaaa; padding: 12px; border-radius: 6px; margin: 12px 0; font-size: 14px;">
                            <?= htmlspecialchars($settingsError) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($settingsSuccess): ?>
                        <div style="background: rgba(62, 207, 142, 0.1); border: 1px solid rgba(62, 207, 142, 0.2); color: #8efca5; padding: 12px; border-radius: 6px; margin: 12px 0; font-size: 14px;">
                            <?= htmlspecialchars($settingsSuccess) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="dashbord.php?filter=settings" style="display: flex; flex-direction: column; gap: 16px; margin-top: 16px;">
                        <input type="hidden" name="action" value="change_password">

                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <label style="font-size: 13px; color: var(--text-soft);">Obecne hasło</label>
                            <input type="password" name="current_password" required style="padding: 12px; border-radius: 6px; border: 1px solid var(--border); background: var(--surface); color: white; outline: none;">
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <label style="font-size: 13px; color: var(--text-soft);">Nowe hasło</label>
                            <input type="password" name="new_password" required minlength="6" style="padding: 12px; border-radius: 6px; border: 1px solid var(--border); background: var(--surface); color: white; outline: none;">
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <label style="font-size: 13px; color: var(--text-soft);">Potwierdź nowe hasło</label>
                            <input type="password" name="confirm_password" required minlength="6" style="padding: 12px; border-radius: 6px; border: 1px solid var(--border); background: var(--surface); color: white; outline: none;">
                        </div>

                        <button type="submit" style="padding: 12px; border-radius: 6px; background: var(--accent); color: white; border: none; font-weight: 700; cursor: pointer; width: auto; display: inline-block;">Zapisz nowe hasło</button>
                    </form>
                </section>

            <?php elseif ($filter === 'profile'): ?>
                <!-- PROFILE VIEW -->
                <section class="dashboard-section" style="max-width: 500px;">
                    <h2>Profil użytkownika</h2>

                    <div style="background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 24px; margin-top: 16px; display: flex; flex-direction: column; gap: 16px;">
                        <div style="display: flex; align-items: center; gap: 16px;">
                            <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--accent); display: grid; place-items: center; font-size: 28px; font-weight: bold; color: white;">
                                <?= htmlspecialchars(strtoupper(substr($username, 0, 1))) ?>
                            </div>
                            <div>
                                <h3 style="font-size: 20px; font-weight: 700;"><?= htmlspecialchars($username) ?></h3>
                                <p style="color: var(--text-soft); font-size: 13px;">Zarejestrowany od: <?= date('d.m.Y H:i', strtotime($userCreatedAt)) ?></p>
                            </div>
                        </div>

                        <div style="height: 1px; background: var(--border);"></div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div>
                                <span style="font-size: 13px; color: var(--text-soft);">Rola</span>
                                <p style="font-weight: 600; font-size: 15px; margin-top: 2px;">Administrator (SaaS Pro)</p>
                            </div>
                            <div>
                                <span style="font-size: 13px; color: var(--text-soft);">Status konta</span>
                                <p style="color: var(--success); font-weight: 600; font-size: 15px; margin-top: 2px;">● Aktywne</p>
                            </div>
                        </div>
                    </div>
                </section>

            <?php else: ?>
                <!-- NOTES LIST VIEW (DEFAULT / FILTERS / SEARCH) -->
                <section class="dashboard-section">
                    <div class="section-header">
                        <h2><?= htmlspecialchars($filterName) ?></h2>
                        <?php if ($showAllLink): ?>
                            <a href="dashbord.php?filter=all" class="section-link">Zobacz wszystkie →</a>
                        <?php endif; ?>
                    </div>

                    <div class="notes-grid">
                        <?php if (empty($displayedNotes)): ?>
                            <div class="empty" style="grid-column: 1 / -1; background: var(--surface); border: 1px dashed var(--border); padding: 48px; border-radius: var(--radius-md); text-align: center;">
                                <span style="font-size: 32px;">📝</span>
                                <h3 style="margin: 12px 0 6px;">Brak notatek</h3>
                                <p style="color: var(--text-soft); font-size: 13px; margin-bottom: 16px;">Nie masz jeszcze żadnych notatek w tej kategorii.</p>
                                <a href="../notes/add_note.php" class="btn-new-note" style="padding: 8px 16px; font-size: 13px;">Utwórz pierwszą notatkę</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($displayedNotes as $note): ?>
                                <div onclick="window.location.href='../notes/add_note.php?note_id=<?= (int)$note['id'] ?>'" class="note-card" style="cursor: pointer;">
                                    <div class="note-card-top">
                                        <div class="note-icon-container">
                                            <svg class="note-icon-svg" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                                        </div>
                                        <div style="display: flex; gap: 8px; align-items: center;" onclick="event.stopPropagation();">
                                            <?php if ((int)($note['is_pinned'] ?? 0) === 1): ?>
                                                <span class="badge-pinned">★ PIN</span>
                                            <?php endif; ?>

                                            <?php if ($filter === 'trash'): ?>
                                                <a href="dashbord.php?action=restore&note_id=<?= (int)$note['id'] ?>" title="Przywróć" style="color: var(--success); font-size: 16px; text-decoration: none;">🔄</a>
                                                <a href="dashbord.php?action=delete&note_id=<?= (int)$note['id'] ?>" title="Usuń na zawsze" onclick="return confirm('Czy na pewno chcesz bezpowrotnie usunąć tę notatkę?')" style="color: var(--danger); font-size: 16px; text-decoration: none;">❌</a>
                                            <?php else: ?>
                                                <a href="dashbord.php?action=trash&note_id=<?= (int)$note['id'] ?>" title="Przenieś do kosza" onclick="return confirm('Czy na pewno chcesz przenieść tę notatkę do kosza?')" style="color: var(--danger); font-size: 16px; text-decoration: none;">🗑️</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="note-title"><?= htmlspecialchars($note['title']) ?></div>

                                    <div class="note-footer">
                                        <span class="badge-status"><?= htmlspecialchars($note['status'] ?? 'Robocza') ?></span>
                                        <span class="note-date"><?= date('d.m H:i', strtotime($note['updated_at'])) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

        </div>

    </main>

</body>
</html>
