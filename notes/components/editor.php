<!-- notes/components/editor.php -->
<!-- Main Editor Body Section containing blocks and titles -->
<div class="editor-header">
    <div class="page-icon-wrapper">
        <div class="page-icon" id="pageIcon" title="Zmień ikonę">✦</div>
    </div>

    <div class="editor-title-row">
        <textarea id="titleInput" class="title-input" rows="1" placeholder="Tytuł notatki..." spellcheck="true"></textarea>
    </div>

    <input id="descriptionInput" class="description-input" placeholder="Dodaj krótki opis lub podsumowanie..." autocomplete="off">
</div>

<div class="editor-meta">
    <div class="meta-chip" id="charCounterChip">
        <span>🔤</span>
        <span id="charCount">0 znaków</span>
    </div>
    <div class="meta-chip" id="wordCounterChip">
        <span>✍️</span>
        <span id="wordCount">0 słów</span>
    </div>
    <div class="meta-chip" id="lineCounterChip">
        <span>↔</span>
        <span id="lineCount">1 linia</span>
    </div>
    <div class="meta-chip" id="readTimeChip">
        <span>⏱️</span>
        <span id="readTime">Czytanie: 1 min</span>
    </div>
    <div class="meta-chip" id="blockCounterChip">
        <span>↗</span>
        <span id="blockCount">1 blok</span>
    </div>
</div>

<!-- BLOCK WORKSPACE -->
<div id="blocks" class="blocks"></div>
