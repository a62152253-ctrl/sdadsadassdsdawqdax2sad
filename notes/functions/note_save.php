<?php
// notes/functions/note_save.php
// Handles CRUD logic and secure backend updates for notes.

declare(strict_types=1);

require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/note_versions.php';

/**
 * Saves or updates a note in the database.
 */
function save_note(PDO $pdo, int $userId, ?int $noteId, string $title, string $content, string $status, string $color, int $isPinned): array {
    // Basic validation
    $title = trim($title);
    if ($title === '') {
        $title = 'Untitled';
    }

    // Safety check on content size (e.g. max 5MB)
    if (strlen($content) > 5 * 1024 * 1024) {
        return ['success' => false, 'error' => 'Tekst jest zbyt długi (maksymalnie 5MB).'];
    }

    try {
        if ($noteId !== null && $noteId > 0) {
            // Check if note exists and belongs to user
            $stmtCheck = $pdo->prepare('SELECT id FROM notes WHERE id = :id AND user_id = :uid');
            $stmtCheck->execute([':id' => $noteId, ':uid' => $userId]);
            if (!$stmtCheck->fetch()) {
                return ['success' => false, 'error' => 'Brak uprawnień lub notatka nie istnieje.'];
            }

            // Perform auto backup before updating
            create_note_backup($pdo, $noteId);

            // Update
            $stmt = $pdo->prepare('UPDATE notes SET title = :title, content = :content, status = :status, color = :color, is_pinned = :isPinned, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :uid');
            $stmt->execute([
                ':title'    => $title,
                ':content'  => $content,
                ':status'   => $status,
                ':color'    => $color,
                ':isPinned' => $isPinned,
                ':id'       => $noteId,
                ':uid'      => $userId
            ]);

            $savedId = $noteId;
        } else {
            // Insert new note
            $stmt = $pdo->prepare('INSERT INTO notes (user_id, title, content, status, color, is_pinned) VALUES (:uid, :title, :content, :status, :color, :isPinned)');
            $stmt->execute([
                ':uid'      => $userId,
                ':title'    => $title,
                ':content'  => $content,
                ':status'   => $status,
                ':color'    => $color,
                ':isPinned' => $isPinned
            ]);

            $savedId = (int)$pdo->lastInsertId();
        }

        return [
            'success' => true,
            'note_id' => $savedId,
            'saved_at' => date('H:i:s'),
            'updated_at_formatted' => date('d.m.Y H:i:s')
        ];
    } catch (PDOException $e) {
        error_log('Error saving note: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Błąd zapisu bazy danych.'];
    }
}
?>
