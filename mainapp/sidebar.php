<?php
/* mainapp/sidebar.php - Simple navigation sidebar */
?>
<style>
.sidebar {
  position: fixed;
  top: 0;
  left: 0;
  width: 200px;
  height: 100vh;
  background: var(--panel);
  padding: 80px 20px 20px;
  box-sizing: border-box;
  overflow-y: auto;
}
.sidebar a {
  display: block;
  padding: 10px 15px;
  margin-bottom: 8px;
  color: var(--text);
  text-decoration: none;
  border-radius: 6px;
  transition: background var(--transition-fast), color var(--transition-fast);
}
.sidebar a:hover {
  background: var(--card-h);
}
</style>
<div class="sidebar">
    <a href="index.php">Dashboard</a>
    <a href="index.php">Zapisane notatki</a>
</div>
