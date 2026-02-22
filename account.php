<div class="user-info">
    <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['farmer_name'], 0, 2)); ?></div>
    <div>
        <div class="user-name"><?php echo htmlspecialchars($_SESSION['farmer_name']); ?></div>
        <div class="user-farm"><?php echo htmlspecialchars($_SESSION['farm_name']); ?></div>
    </div>
</div>
<a href="logout.php" class="logout-btn">
    <i class="fas fa-sign-out-alt"></i> Logout
</a>
            