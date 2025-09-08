<?php
session_start();
$username = htmlspecialchars($_SESSION['username'] ?? 'Guest');
$role = $_SESSION['role'] ?? '';
?>

<nav style="background-color:#5cb85c; padding: 10px 20px; display: flex; align-items: center; justify-content: space-between; font-family: 'Nunito', sans-serif;">
  <div style="color: white; font-weight: 700; font-size: 20px;">
    Food Waste Tracker
  </div>

  <div style="display: flex; align-items: center; gap: 15px; color: white; font-weight: 600;">
    <?php if ($username !== 'Guest'): ?>
      <span>Welcome, <?php echo $username; ?> (<?php echo htmlspecialchars($role); ?>)</span>
      <a href="profile.php" style="color: white; text-decoration: none;">Profile</a>
      <a href="logout.php" style="color: white; text-decoration: none;">Logout</a>
    <?php else: ?>
      <a href="register.php" style="color: white; text-decoration: none;">Register</a>
      <a href="login.php" style="color: white; text-decoration: none;">Login</a>
    <?php endif; ?>
    <button id="theme-toggle" title="Toggle Dark Mode" style="background: none; border: none; color: white; cursor: pointer; font-size: 18px;">
      <i class="fas fa-adjust"></i>
    </button>
  </div>
</nav>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
<script>
  const toggle = document.getElementById('theme-toggle');
  toggle.addEventListener('click', () => {
    document.body.classList.toggle('dark-theme');
    if(document.body.classList.contains('dark-theme')) {
      localStorage.setItem('theme', 'dark');
    } else {
      localStorage.setItem('theme', 'light');
    }
  });

  if(localStorage.getItem('theme') === 'dark') {
    document.body.classList.add('dark-theme');
  }
</script>

<style>
  body.dark-theme nav {
    background-color: #444 !important;
  }
</style>
