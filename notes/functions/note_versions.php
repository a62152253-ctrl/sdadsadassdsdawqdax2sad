<?php
// notes/functions/note_versions.php
// Manages version history and automated backup creation for note edits.

declare(strict_types=1);

require_once __DIR__ . '/../../db.php';

/**
 * Trims backup versions to a maximum limit (default: 10) per note.
 */
function cleanup_note_versions(PDO $pdo, int $noteId, int $maxVersions = 10): void {
    try {
        // Retrieve all version IDs for this note ordered by save time descending
        $stmt = $pdo->prepare('SELECT id FROM note_versions WHERE note_id = :note_id ORDER BY saved_at DESC');
        $stmt->execute([':note_id' => $noteId]);
        $versions = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($versions) > $maxVersions) {
            $toKeep = array_slice($versions, 0, $maxVersions);
            $inClause = implode(',', array_map('intval', $toKeep));

            $stmtDel = $pdo->prepare("DELETE FROM note_versions WHERE note_id = :note_id AND id NOT IN ($inClause)");
            $stmtDel->execute([':note_id' => $noteId]);
        }
    } catch (PDOException $e) {
        error_log('Failed to cleanup old versions: ' . $e->getMessage());
    }
}

/**
 * Creates an automated backup version of a note before updates.
 */
function create_note_backup(PDO $pdo, int $noteId): bool {
    try {
        // Fetch current state of note
        $stmt = $pdo->prepare('SELECT title, content, status, color, is_pinned FROM notes WHERE id = :id');
        $stmt->execute([':id' => $noteId]);
        $current = $stmt->fetch();

        if (!$current) {
            return false;
        }

        // Fetch last saved backup version to prevent duplicate/redundant back-ups
        $stmtLast = $pdo->prepare('SELECT title, content, status, color, is_pinned FROM note_versions WHERE note_id = :note_id ORDER BY saved_at DESC LIMIT 1');
        $stmtLast->execute([':note_id' => $noteId]);
        $lastBackup = $stmtLast->fetch();

        if ($lastBackup &&
            $lastBackup['title'] === $current['title'] &&
            $lastBackup['content'] === $current['content'] &&
            $lastBackup['status'] === $current['status'] &&
            $lastBackup['color'] === $current['color'] &&
            (int)$lastBackup['is_pinned'] === (int)($current['is_pinned'] ?? 0)) {
            // Already backed up with identical content; skip duplication.
            return true;
        }

        // Save into note_versions
        $stmtBackup = $pdo->prepare('INSERT INTO note_versions (note_id, title, content, status, color, is_pinned) VALUES (:note_id, :title, :content, :status, :color, :is_pinned)');
        $ok = $stmtBackup->execute([
            ':note_id' => $noteId,
            ':title'   => $current['title'],
            ':content' => $current['content'],
            ':status'  => $current['status'] ?? 'Robocza',
            ':color'   => $current['color'] ?? 'blue',
            ':is_pinned' => (int)($current['is_pinned'] ?? 0)
        ]);

        if ($ok) {
            cleanup_note_versions($pdo, $noteId, 10);
        }
        return $ok;
    } catch (PDOException $e) {
        error_log('Failed to create note backup: ' . $e->getMessage());
        return false;
    }
}

/**
 * Lists all available versions of a given note.
 */
function get_note_versions(PDO $pdo, int $noteId): array {
    try {
        $stmt = $pdo->prepare('SELECT * FROM note_versions WHERE note_id = :note_id ORDER BY saved_at DESC');
        $stmt->execute([':note_id' => $noteId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Failed to fetch note versions: ' . $e->getMessage());
        return [];
    }
}

/**
 * Restores a note to a specific version with strict owner verification.
 */
function restore_note_version(PDO $pdo, int $noteId, int $versionId, int $userId): bool {
    try {
        // 1. Explicitly verify note ownership before reading or modifying
        $stmtCheck = $pdo->prepare('SELECT id FROM notes WHERE id = :id AND user_id = :uid');
        $stmtCheck->execute([':id' => $noteId, ':uid' => $userId]);
        if (!$stmtCheck->fetch()) {
            return false;
        }

        // Fetch specific version
        $stmtVer = $pdo->prepare('SELECT title, content, status, color, is_pinned FROM note_versions WHERE id = :id AND note_id = :note_id');
        $stmtVer->execute([':id' => $versionId, ':note_id' => $noteId]);
        $version = $stmtVer->fetch();

        if (!$version) {
            return false;
        }

        // Before updating, let's create a backup of current state so we don't lose anything
        create_note_backup($pdo, $noteId);

        // Restore
        $stmtUpdate = $pdo->prepare('UPDATE notes SET title = :title, content = :content, status = :status, color = :color, is_pinned = :is_pinned, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :user_id');
        return $stmtUpdate->execute([
            ':title'   => $version['title'],
            ':content' => $version['content'],
            ':status'  => $version['status'],
            ':color'   => $version['color'],
            ':is_pinned' => $version['is_pinned'],
            ':id'      => $noteId,
            ':user_id' => $userId
        ]);
    } catch (PDOException $e) {
        error_log('Failed to restore note version: ' . $e->getMessage());
        return false;
    }
}
?>
