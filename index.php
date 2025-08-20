<?php
session_start();
$page_title = "Home";
include 'includes/header.php';
?>

<main class="main">
    <section class="hero">
        <div class="hero-content">
            <div class="container">
                <div class="hero-text">
                    <h1>Welcome to Omega Primary and Secondary School</h1>
                    <p>Nurturing minds, building futures. Excellence in education since our establishment.</p>
                    <div class="hero-buttons">
                        <?php if (!isset($_SESSION['user_id'])): ?>
                            <a href="login.php" class="btn btn-primary">Login to Portal</a>
                        <?php else: ?>
                            <a href="<?php echo $_SESSION['role']; ?>_dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                        <?php endif; ?>
                        <a href="about.php" class="btn btn-secondary">Learn More</a>
                    </div>
                </div>
                <div class="hero-image">
                    <img src="https://images.pexels.com/photos/289737/pexels-photo-289737.jpeg" alt="Students learning">
                </div>
            </div>
        </div>
    </section>

    <section class="features">
        <div class="container">
            <h2>Why Choose Omega School?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>Quality Education</h3>
                    <p>We provide comprehensive education from primary to secondary level with experienced teachers and modern teaching methods.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Small Class Sizes</h3>
                    <p>Our small class sizes ensure personalized attention for every student, promoting better learning outcomes.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-laptop"></i>
                    </div>
                    <h3>Modern Facilities</h3>
                    <p>State-of-the-art facilities including computer labs, science laboratories, and digital learning resources.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-medal"></i>
                    </div>
                    <h3>Excellence</h3>
                    <p>We maintain high academic standards and have a proven track record of student success and achievements.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>500+</h3>
                    <p>Students</p>
                </div>
                <div class="stat-item">
                    <h3>50+</h3>
                    <p>Teachers</p>
                </div>
                <div class="stat-item">
                    <h3>10</h3>
                    <p>Grade Levels</p>
                </div>
                <div class="stat-item">
                    <h3>98%</h3>
                    <p>Success Rate</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>