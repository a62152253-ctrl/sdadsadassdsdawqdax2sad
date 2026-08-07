<?php
// notes/add_note.php
// Main view and controller for professional notes block editor with modular components.

declare(strict_types=1);

require_once __DIR__ . '/functions/note_security.php';
require_once __DIR__ . '/functions/note_save.php';
require_once __DIR__ . '/functions/note_versions.php';
require_once __DIR__ . '/functions/note_helpers.php';
require_once __DIR__ . '/../db.php';

// Enforce authentication
enforce_login();

$userId = (int)$_SESSION['user_id'];
$pdo = getPDO();

$noteId = isset($_GET['note_id']) ? (int)$_GET['note_id'] : null;
$note = null;
$versions = [];

// Handle Ajax Save/Update Endpoint
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    $postedToken = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($postedToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Nieprawidłowy token CSRF.']);
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $postedNoteId = isset($_POST['note_id']) ? (int)$_POST['note_id'] : null;
        $title = $_POST['title'] ?? '';
        $content = $_POST['content'] ?? '[]';
        $status = $_POST['status'] ?? 'Robocza';
        $color = $_POST['color'] ?? 'blue';
        $isPinned = isset($_POST['is_pinned']) ? (int)$_POST['is_pinned'] : 0;

        $result = save_note($pdo, $userId, $postedNoteId, $title, $content, $status, $color, $isPinned);
        echo json_encode($result);
        exit;
    }

    // Handle specific version restoration action via POST
    if ($action === 'restore_version') {
        $postedNoteId = isset($_POST['note_id']) ? (int)$_POST['note_id'] : 0;
        $versionId = isset($_POST['version_id']) ? (int)$_POST['version_id'] : 0;

        if ($postedNoteId > 0 && $versionId > 0) {
            $ok = restore_note_version($pdo, $postedNoteId, $versionId, $userId);
            echo json_encode(['success' => $ok]);
            exit;
        }
        echo json_encode(['success' => false, 'error' => 'Błędne dane wersji.']);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Nieznana akcja.']);
    exit;
}

// Load note details if edit mode
if ($noteId !== null && $noteId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM notes WHERE id = :id AND user_id = :uid');
    $stmt->execute([':id' => $noteId, ':uid' => $userId]);
    $note = $stmt->fetch();

    if ($note) {
        $versions = get_note_versions($pdo, $noteId);
    }
}

// Fallback to empty default structure for new notes
$title = $note ? $note['title'] : '';
$status = $note ? ($note['status'] ?? 'Robocza') : 'Robocza';
$color = $note ? ($note['color'] ?? 'blue') : 'blue';
$isPinned = $note ? (int)($note['is_pinned'] ?? 0) : 0;
$updatedAt = $note ? $note['updated_at'] : null;

// Parse content blocks and tags safely
$description = '';
$blocksJson = '[]';
$tagsJson = '[]';

if ($note && !empty($note['content'])) {
    $parsed = json_decode($note['content'], true);
    if (is_array($parsed)) {
        $description = $parsed['description'] ?? '';
        $blocksJson = isset($parsed['blocks']) ? json_encode($parsed['blocks']) : '[]';
        $tagsJson = isset($parsed['tags']) ? json_encode($parsed['tags']) : '[]';
    }
}

$csrfToken = get_csrf_token();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= xss_clean($csrfToken) ?>">
    <title><?= $note ? xss_clean($note['title']) : 'Nowa notatka' ?> — NOVA</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Link to modular styles -->
    <link rel="stylesheet" href="assets/add_note.css">
</head>
<body class="theme-<?= xss_clean($color) ?>" data-note-id="<?= $noteId ?>" data-note-color="<?= xss_clean($color) ?>" data-note-pinned="<?= $isPinned ?>">

<div class="app-container" id="appContainer">

    <!-- Modular sidebar navigation -->
    <?php require __DIR__ . '/components/sidebar.php'; ?>

    <!-- Main workspace column -->
    <div class="main-content">

        <!-- Top bar controls -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="back-button" id="exitNoteBtn">
                    ← Wyjdź z notatki
                </button>
            </div>

            <div class="topbar-right">

                <!-- Theme Picker -->
                <div class="color-picker-container" title="Wybierz kolor notatki">
                    <span class="color-option color-blue <?= $color === 'blue' ? 'active' : '' ?>" id="themeBlue" data-color="blue"></span>
                    <span class="color-option color-green <?= $color === 'green' ? 'active' : '' ?>" id="themeGreen" data-color="green"></span>
                    <span class="color-option color-red <?= $color === 'red' ? 'active' : '' ?>" id="themeRed" data-color="red"></span>
                    <span class="color-option color-yellow <?= $color === 'yellow' ? 'active' : '' ?>" id="themeYellow" data-color="yellow"></span>
                </div>

                <!-- Quick Status/Pin Options -->
                <div class="note-options-row">
                    <select id="statusSelect" class="status-select" title="Status notatki">
                        <option value="Robocza" <?= $status === 'Robocza' ? 'selected' : '' ?>>Robocza</option>
                        <option value="Gotowa" <?= $status === 'Gotowa' ? 'selected' : '' ?>>Gotowa</option>
                        <option value="Archiwum" <?= $status === 'Archiwum' ? 'selected' : '' ?>>Archiwum</option>
                    </select>

                    <button class="pin-btn <?= $isPinned === 1 ? 'pinned' : '' ?>" id="pinBtn">
                        <?= $isPinned === 1 ? '★ Przypięta' : '☆ Przypnij' ?>
                    </button>
                </div>

                <!-- Fullscreen tool -->
                <button class="fullscreen-btn" id="toggleFullscreen">
                    ⛶ Pełny ekran
                </button>

                <!-- Dark mode tool -->
                <button class="theme-switch-btn" id="toggleDarkMode" title="Tryb ciemny / jasny">
                    🌙
                </button>
            </div>
        </header>

        <!-- Editable page shell -->
        <main class="editor-shell">
            <div class="editor-width">

                <!-- Interactive Tagging area -->
                <div class="tags-container" id="tagsContainer">
                    <div id="tagsWrapper" style="display: flex; flex-wrap: wrap; gap: 6px;"></div>
                    <input type="text" id="tagInput" class="tag-input" placeholder="+ Dodaj tag">
                </div>

                <!-- Modular rich text block editor component -->
                <?php require __DIR__ . '/components/editor.php'; ?>

                <!-- Footer with autosave and statistics -->
                <div class="bottom-info-bar">
                    <!-- Autosave and indicator -->
                    <?php require __DIR__ . '/components/autosave.php'; ?>

                    <!-- Last edited time -->
                    <div class="last-edited">
                        Ostatnia zmiana: <span id="lastEditedTime"><?= format_timestamp($updatedAt) ?></span>
                    </div>
                </div>

            </div>
        </main>

    </div>

    <!-- Version history sidebar -->
    <aside class="versions-panel" id="versionsPanel">
        <div class="versions-header">
            <h3>Historia wersji</h3>
        </div>
        <div class="versions-list">
            <?php if (empty($versions)): ?>
                <div style="font-size: 12px; color: var(--text-faint); padding: 12px; text-align: center;">
                    Brak innych wersji tej notatki.
                </div>
            <?php else: ?>
                <?php foreach ($versions as $idx => $v): ?>
                    <div class="version-item" data-version-id="<?= (int)$v['id'] ?>">
                        <div class="version-meta">Wersja <?= count($versions) - $idx ?></div>
                        <div class="version-title"><?= format_timestamp($v['saved_at']) ?></div>
                        <div class="version-actions">
                            <button class="version-btn restore-btn" onclick="restoreVersion(<?= $noteId ?>, <?= (int)$v['id'] ?>)">Przywróć</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>

</div>

<!-- Modular float formatting toolbar -->
<?php require __DIR__ . '/components/toolbar.php'; ?>

<!-- Modular toast notifications -->
<?php require __DIR__ . '/components/notifications.php'; ?>

<!-- Embed block schema safely for add_note.js to parse -->
<script type="application/json" id="initialBlocksData"><?= $blocksJson ?></script>
<script type="application/json" id="initialTagsData"><?= $tagsJson ?></script>

<!-- Scripts -->
<script src="assets/add_note.js"></script>
<script>
// Logic to restore note versions safely via fetch POST
async function restoreVersion(noteId, versionId) {
    if (!confirm("Czy na pewno chcesz przywrócić tę wersję? Obecna wersja zostanie zachowana w historii.")) {
        return;
    }

    const formData = new FormData();
    formData.append("action", "restore_version");
    formData.append("csrf_token", "<?= $csrfToken ?>");
    formData.append("note_id", noteId);
    formData.append("version_id", versionId);

    try {
        const response = await fetch("add_note.php", {
            method: "POST",
            body: formData
        });
        const res = await response.json();
        if (res.success) {
            window.location.reload();
        } else {
            alert("Błąd podczas przywracania wersji: " + (res.error || "Nieznany błąd"));
        }
    } catch (e) {
        alert("Wystąpił błąd sieci podczas przywracania wersji.");
    }
}
</script>
</body>
</html>
