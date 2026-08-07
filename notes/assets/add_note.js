// notes/assets/add_note.js
// Modern modular JavaScript controller for the rich text block editor with full support for 20+ features.

document.addEventListener("DOMContentLoaded", () => {
    // Initialise elements
    const appContainer = document.getElementById("appContainer");
    const titleInput = document.getElementById("titleInput");
    const descriptionInput = document.getElementById("descriptionInput");
    const blocksElement = document.getElementById("blocks");
    const saveStatus = document.getElementById("saveStatus");
    const saveStatusText = document.getElementById("saveStatusText");
    const autosaveCountdown = document.getElementById("autosaveCountdown");
    const charCount = document.getElementById("charCount");
    const wordCount = document.getElementById("wordCount");
    const lineCount = document.getElementById("lineCount");
    const readTime = document.getElementById("readTime");
    const blockCount = document.getElementById("blockCount");
    const lastEditedTime = document.getElementById("lastEditedTime");
    const tagInput = document.getElementById("tagInput");
    const tagsWrapper = document.getElementById("tagsWrapper");

    const blueThemeBtn = document.getElementById("themeBlue");
    const greenThemeBtn = document.getElementById("themeGreen");
    const redThemeBtn = document.getElementById("themeRed");
    const yellowThemeBtn = document.getElementById("themeYellow");

    const toggleDarkModeBtn = document.getElementById("toggleDarkMode");
    const toggleFullscreenBtn = document.getElementById("toggleFullscreen");

    const pinBtn = document.getElementById("pinBtn");
    const statusSelect = document.getElementById("statusSelect");

    const exitNoteBtn = document.getElementById("exitNoteBtn");

    // Config & state
    let noteId = parseInt(document.body.dataset.noteId || "0");
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const state = {
        title: titleInput.value,
        description: descriptionInput.value,
        icon: "✦",
        blocks: [],
        tags: [],
        color: document.body.dataset.noteColor || "blue",
        status: statusSelect.value || "Robocza",
        isPinned: parseInt(document.body.dataset.notePinned || "0"),
        hasChanges: false,
        autosaveIntervalSec: 30, // Optimized to 30 seconds
        autosaveCountdownSec: 30
    };

    // Queued save and typing debounce mechanism
    let isSaving = false;
    let saveQueued = false;
    let silentSaveNext = false;
    let debounceSaveTimeout = null;

    function queueDebouncedSave() {
        if (debounceSaveTimeout) {
            clearTimeout(debounceSaveTimeout);
        }
        debounceSaveTimeout = setTimeout(() => {
            if (state.hasChanges) {
                saveNoteToServer(true); // debounced silent save
            }
        }, 3000); // 3 seconds of silence
    }

    // Load initial blocks
    try {
        const rawBlocks = document.getElementById("initialBlocksData").textContent;
        state.blocks = JSON.parse(rawBlocks || "[]");
        if (!state.blocks.length) {
            state.blocks = [{ id: createId(), type: "text", content: "" }];
        }
    } catch (e) {
        state.blocks = [{ id: createId(), type: "text", content: "" }];
    }

    // Load initial tags
    try {
        const rawTags = document.getElementById("initialTagsData").textContent;
        state.tags = JSON.parse(rawTags || "[]");
    } catch (e) {
        state.tags = [];
    }

    // Set initial active color theme
    document.body.className = `theme-${state.color}`;
    if (localStorage.getItem("nova_dark_mode") === "true") {
        document.body.classList.add("dark-mode");
    }

    // UI Rendering
    function renderTags() {
        tagsWrapper.innerHTML = "";
        state.tags.forEach(tag => {
            const badge = document.createElement("div");
            badge.className = "tag-badge";
            badge.innerHTML = `<span>#${escapeHtml(tag)}</span><span class="remove-tag" data-tag="${escapeHtml(tag)}">×</span>`;
            tagsWrapper.appendChild(badge);
        });
    }

    function createId() {
        return Date.now().toString(36) + Math.random().toString(36).slice(2, 9);
    }

    function escapeHtml(value) {
        const div = document.createElement("div");
        div.textContent = value ?? "";
        return div.innerHTML;
    }

    function renderBlocks() {
        blocksElement.innerHTML = "";
        state.blocks.forEach(block => {
            blocksElement.appendChild(renderBlock(block));
        });
        updateStats();
    }

    function renderBlock(block) {
        const wrapper = document.createElement("div");
        wrapper.className = `block ${getBlockClass(block)}`;
        wrapper.dataset.blockId = block.id;

        // Controls
        const controls = document.createElement("div");
        controls.className = "block-controls";

        const drag = document.createElement("button");
        drag.className = "block-control";
        drag.textContent = "⋮⋮";
        drag.title = "Zmień kolejność";

        const add = document.createElement("button");
        add.className = "block-control";
        add.textContent = "+";
        add.title = "Dodaj blok";

        controls.appendChild(drag);
        controls.appendChild(add);
        wrapper.appendChild(controls);

        add.addEventListener("click", (e) => {
            e.stopPropagation();
            insertAfter(block.id);
        });

        // Editable area
        const content = createEditable(block);
        wrapper.appendChild(content);

        return wrapper;
    }

    function getBlockClass(block) {
        const map = {
            heading1: "heading-1",
            heading2: "heading-2",
            heading3: "heading-3",
            quote: "quote-block",
            callout: "callout-block"
        };
        return map[block.type] || "";
    }

    function createEditable(block) {
        const element = document.createElement("div");
        element.className = "block-content";
        element.contentEditable = "true";
        element.spellcheck = true;
        element.dataset.placeholder = getPlaceholder(block);
        element.innerHTML = block.content || "";

        element.addEventListener("input", () => {
            block.content = element.innerHTML;
            state.hasChanges = true;
            updateStats();
            queueDebouncedSave();
        });

        element.addEventListener("keydown", (e) => {
            if (e.key === "Enter" && !e.shiftKey) {
                e.preventDefault();
                insertAfter(block.id);
            } else if (e.key === "Backspace" && element.innerText.trim() === "") {
                const index = state.blocks.findIndex(b => b.id === block.id);
                if (index > 0) {
                    e.preventDefault();
                    const prevId = state.blocks[index - 1].id;
                    state.blocks.splice(index, 1);
                    state.hasChanges = true;
                    renderBlocks();
                    focusBlock(prevId);
                    queueDebouncedSave();
                }
            }
        });

        return element;
    }

    function getPlaceholder(block) {
        const map = {
            heading1: "Nagłówek 1",
            heading2: "Nagłówek 2",
            heading3: "Nagłówek 3",
            quote: "Cytat...",
            callout: "Ważna uwaga..."
        };
        return map[block.type] || "Zacznij pisać... (Wpisz / dla menu)";
    }

    function focusBlock(id) {
        requestAnimationFrame(() => {
            const wrapper = document.querySelector(`[data-block-id="${id}"]`);
            if (wrapper) {
                const editable = wrapper.querySelector(".block-content");
                if (editable) {
                    editable.focus();
                    // Put cursor at end
                    const range = document.createRange();
                    range.selectNodeContents(editable);
                    range.collapse(false);
                    const sel = window.getSelection();
                    sel.removeAllRanges();
                    sel.addRange(range);
                }
            }
        });
    }

    function insertAfter(id) {
        const index = state.blocks.findIndex(b => b.id === id);
        const newBlock = { id: createId(), type: "text", content: "" };
        if (index === -1) {
            state.blocks.push(newBlock);
        } else {
            state.blocks.splice(index + 1, 0, newBlock);
        }
        state.hasChanges = true;
        renderBlocks();
        focusBlock(newBlock.id);
        queueDebouncedSave();
    }

    // Stats calculations
    function updateStats() {
        const allText = [
            titleInput.value,
            descriptionInput.value,
            ...state.blocks.map(b => b.content || "")
        ].join(" ").replace(/<[^>]*>/g, " ");

        const charCountNum = allText.length;
        const words = allText.trim() ? allText.trim().split(/\s+/).length : 0;
        const lines = allText.split("\n").length;
        const readingTimeMin = Math.max(1, Math.ceil(words / 200));

        charCount.textContent = `${charCountNum} znaków`;
        wordCount.textContent = `${words} słów`;
        lineCount.textContent = `${lines} ${lines === 1 ? "linia" : "linie"}`;
        readTime.textContent = `Czytanie: ${readingTimeMin} min`;
        blockCount.textContent = `${state.blocks.length} ${state.blocks.length === 1 ? "blok" : "bloki"}`;
    }

    // Server-Side Saving with anti-concurrency lock & queue
    async function saveNoteToServer(isSilent = false) {
        if (isSaving) {
            saveQueued = true;
            if (isSilent) {
                silentSaveNext = true;
            }
            return;
        }
        isSaving = true;

        if (!isSilent) {
            saveStatus.className = "status-indicator saving";
            saveStatusText.textContent = "Zapisywanie...";
        }

        const payload = {
            title: titleInput.value,
            description: descriptionInput.value,
            icon: state.icon,
            blocks: state.blocks,
            tags: state.tags,
            color: state.color,
            status: state.status,
            isPinned: state.isPinned
        };

        const formData = new FormData();
        formData.append("action", "save");
        formData.append("csrf_token", csrfToken);
        formData.append("title", titleInput.value || "Untitled");
        formData.append("content", JSON.stringify(payload));
        formData.append("status", state.status);
        formData.append("color", state.color);
        formData.append("is_pinned", state.isPinned);
        if (noteId > 0) {
            formData.append("note_id", noteId);
        }

        try {
            const response = await fetch("add_note.php", {
                method: "POST",
                body: formData
            });

            if (!response.ok) throw new Error("Network response failed");
            const result = await response.json();

            if (result.success) {
                if (result.note_id) {
                    noteId = result.note_id;
                    // Update URL silently without reload
                    window.history.replaceState(null, "", `/notes/add_note.php?note_id=${noteId}`);
                }
                state.hasChanges = false;
                saveStatus.className = "status-indicator saved";
                saveStatusText.textContent = "Zapisano";
                if (lastEditedTime) {
                    lastEditedTime.textContent = result.updated_at_formatted || "Przed chwilą";
                }
                if (!isSilent) {
                    showToast("Notatka została pomyślnie zapisana!", "success");
                }
            } else {
                throw new Error(result.error || "Save error");
            }
        } catch (e) {
            console.error(e);
            saveStatus.className = "status-indicator error";
            saveStatusText.textContent = "Błąd zapisu";
            if (!isSilent) {
                showToast("Wystąpił błąd podczas zapisywania.", "error");
            }
        } finally {
            isSaving = false;
            if (saveQueued) {
                saveQueued = false;
                const nextSilent = silentSaveNext;
                silentSaveNext = false;
                await saveNoteToServer(nextSilent);
            }
        }
    }

    // Toast Notification System
    function showToast(message, type = "success") {
        const container = document.getElementById("toastContainer");
        const toast = document.createElement("div");
        toast.className = `toast ${type}`;
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(() => {
            toast.style.animation = "none";
            toast.offsetHeight; // trigger reflow
            toast.style.opacity = "0";
            toast.style.transition = "opacity 0.25s ease";
            setTimeout(() => toast.remove(), 250);
        }, 3000);
    }

    // Theme Picker
    const colors = ["blue", "green", "red", "yellow"];
    const themeButtons = {
        blue: blueThemeBtn,
        green: greenThemeBtn,
        red: redThemeBtn,
        yellow: yellowThemeBtn
    };

    colors.forEach(col => {
        const btn = themeButtons[col];
        if (btn) {
            btn.addEventListener("click", () => {
                colors.forEach(c => {
                    document.body.classList.remove(`theme-${c}`);
                    themeButtons[c].classList.remove("active");
                });
                document.body.classList.add(`theme-${col}`);
                btn.classList.add("active");
                state.color = col;
                state.hasChanges = true;
                saveNoteToServer();
            });
        }
    });

    // Dark Mode Toggle
    if (toggleDarkModeBtn) {
        toggleDarkModeBtn.addEventListener("click", () => {
            const isDark = document.body.classList.toggle("dark-mode");
            localStorage.setItem("nova_dark_mode", isDark ? "true" : "false");
            showToast(isDark ? "Włączono Tryb Ciemny" : "Wyłączono Tryb Ciemny");
        });
    }

    // Fullscreen Mode Toggle
    if (toggleFullscreenBtn) {
        toggleFullscreenBtn.addEventListener("click", () => {
            const isFull = appContainer.classList.toggle("fullscreen");
            toggleFullscreenBtn.innerHTML = isFull ? "⛶ Wyjdź z pełnego ekranu" : "⛶ Pełny ekran";
            showToast(isFull ? "Włączono tryb pełnoekranowy" : "Wyłączono tryb pełnoekranowy");
        });
    }

    // Pinned Status Toggle
    if (pinBtn) {
        pinBtn.addEventListener("click", () => {
            state.isPinned = state.isPinned === 1 ? 0 : 1;
            pinBtn.classList.toggle("pinned", state.isPinned === 1);
            pinBtn.innerHTML = state.isPinned === 1 ? "★ Przypięta" : "☆ Przypnij";
            state.hasChanges = true;
            saveNoteToServer();
        });
    }

    // Status select change
    if (statusSelect) {
        statusSelect.addEventListener("change", () => {
            state.status = statusSelect.value;
            state.hasChanges = true;
            saveNoteToServer();
        });
    }

    // Tag management
    if (tagInput) {
        tagInput.addEventListener("keydown", (e) => {
            if (e.key === "Enter" || e.key === ",") {
                e.preventDefault();
                let cleanTag = tagInput.value.replace(/#/g, "").trim().toLowerCase();
                if (cleanTag && !state.tags.includes(cleanTag)) {
                    state.tags.push(cleanTag);
                    renderTags();
                    tagInput.value = "";
                    state.hasChanges = true;
                    saveNoteToServer();
                }
            }
        });

        tagsWrapper.addEventListener("click", (e) => {
            if (e.target.classList.contains("remove-tag")) {
                const tagToRemove = e.target.dataset.tag;
                state.tags = state.tags.filter(t => t !== tagToRemove);
                renderTags();
                state.hasChanges = true;
                saveNoteToServer();
            }
        });
    }

    // Title / Description changes
    titleInput.addEventListener("input", () => {
        state.title = titleInput.value;
        state.hasChanges = true;
        updateStats();
        queueDebouncedSave();
    });

    descriptionInput.addEventListener("input", () => {
        state.description = descriptionInput.value;
        state.hasChanges = true;
        updateStats();
        queueDebouncedSave();
    });

    // Autosave timer
    setInterval(() => {
        state.autosaveCountdownSec--;
        if (state.autosaveCountdownSec <= 0) {
            saveNoteToServer(true); // silent autosave every 30s
            state.autosaveCountdownSec = state.autosaveIntervalSec;
        }
        const mins = Math.floor(state.autosaveCountdownSec / 60);
        const secs = state.autosaveCountdownSec % 60;
        autosaveCountdown.textContent = `${mins.toString().padStart(2, "0")}:${secs.toString().padStart(2, "0")}`;
    }, 1000);

    // Keyboard shortcut (CTRL + S)
    document.addEventListener("keydown", (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "s") {
            e.preventDefault();
            saveNoteToServer();
        }
    });

    // Exit note confirmation & save
    if (exitNoteBtn) {
        exitNoteBtn.addEventListener("click", async (e) => {
            e.preventDefault();
            if (state.hasChanges) {
                const confirmed = confirm("Masz niezapisane zmiany. Czy chcesz zapisać je przed wyjściem?");
                if (confirmed) {
                    await saveNoteToServer();
                }
            }
            window.location.href = "../mainapp/dashbord.php";
        });
    }

    // Protection against text loss on refresh / close
    window.addEventListener("beforeunload", (e) => {
        if (state.hasChanges) {
            const msg = "Masz niezapisane zmiany, które mogą zostać utracone.";
            e.returnValue = msg;
            return msg;
        }
    });

    // Initial load
    renderTags();
    renderBlocks();
});
