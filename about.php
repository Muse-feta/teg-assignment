<?php
session_start();
$page_title = "About Us";
include 'includes/header.php';
?>

<main class="main">
    <section class="page-header">
        <div class="container">
            <h1>About Omega School</h1>
            <p>Learn more about our history, mission, and values</p>
        </div>
    </section>

    <section class="about-content">
        <div class="container">
            <div class="about-grid">
                <div class="about-text">
                    <h2>Our Story</h2>
                    <p>Omega Primary and Secondary School has been a cornerstone of education in Addis Ababa, Ethiopia, providing quality education to students from diverse backgrounds. Our commitment to excellence has made us one of the leading educational institutions in the region.</p>
                    
                    <h3>Our Mission</h3>
                    <p>To provide comprehensive, quality education that nurtures intellectual growth, character development, and prepares students for success in their academic and professional endeavors.</p>
                    
                    <h3>Our Vision</h3>
                    <p>To be recognized as the premier educational institution that empowers students to become innovative leaders and responsible global citizens.</p>
                    
                    <h3>Our Values</h3>
                    <ul class="values-list">
                        <li><i class="fas fa-check"></i> Excellence in Education</li>
                        <li><i class="fas fa-check"></i> Integrity and Honesty</li>
                        <li><i class="fas fa-check"></i> Respect and Diversity</li>
                        <li><i class="fas fa-check"></i> Innovation and Creativity</li>
                        <li><i class="fas fa-check"></i> Community Engagement</li>
                    </ul>
                </div>
                <div class="about-image">
                    <img src="https://images.pexels.com/photos/159740/library-la-trobe-study-students-159740.jpeg" alt="School library">
                </div>
            </div>
        </div>
    </section>

    <section class="contact-info">
        <div class="container">
            <h2>Contact Information</h2>
            <div class="contact-grid">
                <div class="contact-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <h3>Location</h3>
                    <p>Addis Ababa, Ethiopia</p>
                </div>
                <div class="contact-item">
                    <i class="fas fa-phone"></i>
                    <h3>Phone</h3>
                    <p>+251113712139</p>
                </div>
                <div class="contact-item">
                    <i class="fas fa-envelope"></i>
                    <h3>Email</h3>
                    <p>info@omega.school</p>
                </div>
                <div class="contact-item">
                    <i class="fas fa-clock"></i>
                    <h3>School Hours</h3>
                    <p>Monday - Friday: 8:00 AM - 4:00 PM</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>