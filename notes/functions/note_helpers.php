<?php
// notes/functions/note_helpers.php
// Helper functions for various utility operations like text analysis and reading time calculation.

declare(strict_types=1);

/**
 * Counts characters, words, and lines in a given text/content structure.
 */
function analyze_text(string $text): array {
    $cleanText = strip_tags($text);
    $charCount = mb_strlen($cleanText);

    $trimmedText = trim($cleanText);
    $wordCount = $trimmedText !== '' ? count(preg_split('/\s+/', $trimmedText)) : 0;

    $lineCount = count(explode("\n", $cleanText));

    return [
        'characters' => $charCount,
        'words' => $wordCount,
        'lines' => $lineCount
    ];
}

/**
 * Estimates reading time in minutes.
 */
function calculate_reading_time(int $wordCount): int {
    return max(1, (int)ceil($wordCount / 200));
}

/**
 * Formats full timestamp to standard Polish format.
 */
function format_timestamp(?string $timestamp): string {
    if (empty($timestamp)) {
        return date('d.m.Y H:i');
    }
    $time = strtotime($timestamp);
    if ($time === false) {
        return date('d.m.Y H:i');
    }
    return date('d.m.Y H:i', $time);
}
?>
