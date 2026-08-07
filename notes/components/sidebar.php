<!-- notes/components/sidebar.php -->
<!-- Simple but styled sidebar navigation component -->
<div class="sidebar">
    <a href="../mainapp/index.php" class="sidebar-item">
        <span class="sidebar-icon">📊</span>
        <span class="sidebar-label">Dashboard</span>
    </a>
    <a href="add_note.php" class="sidebar-item active">
        <span class="sidebar-icon">✦</span>
        <span class="sidebar-label">Nowa notatka</span>
    </a>
    <a href="../mainapp/index.php" class="sidebar-item">
        <span class="sidebar-icon">📁</span>
        <span class="sidebar-label">Moje Notatki</span>
    </a>
    <div class="sidebar-divider"></div>
    <div class="sidebar-footer">
        <a href="../logout.php" class="sidebar-item logout-link">
            <span class="sidebar-icon">🚪</span>
            <span class="sidebar-label">Wyloguj</span>
        </a>
    </div>
</div>
