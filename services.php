<?php
session_start();
$page_title = "Our Services";
include 'includes/header.php';
?>

<main class="main">
    <section class="page-header">
        <div class="container">
            <h1>Our Services</h1>
            <p>Comprehensive educational services for your child's development</p>
        </div>
    </section>

    <section class="services-content">
        <div class="container">
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <h3>Primary Education</h3>
                    <p>Comprehensive primary education program for grades 1-6, focusing on fundamental skills in mathematics, language, science, and social studies.</p>
                    <ul>
                        <li>Interactive learning methods</li>
                        <li>Small class sizes</li>
                        <li>Qualified teachers</li>
                        <li>Regular assessments</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>Secondary Education</h3>
                    <p>Advanced secondary education program for grades 7-10, preparing students for higher education and future careers.</p>
                    <ul>
                        <li>Advanced curriculum</li>
                        <li>Science laboratories</li>
                        <li>College preparation</li>
                        <li>Career guidance</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-laptop"></i>
                    </div>
                    <h3>Computer Education</h3>
                    <p>Modern computer education program to prepare students for the digital age with hands-on learning experiences.</p>
                    <ul>
                        <li>Modern computer lab</li>
                        <li>Programming basics</li>
                        <li>Digital literacy</li>
                        <li>Internet safety</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-flask"></i>
                    </div>
                    <h3>Science Laboratory</h3>
                    <p>Well-equipped science laboratories for physics, chemistry, and biology with modern equipment and safety measures.</p>
                    <ul>
                        <li>Modern equipment</li>
                        <li>Hands-on experiments</li>
                        <li>Safety protocols</li>
                        <li>Research projects</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <h3>Library Services</h3>
                    <p>Comprehensive library with a vast collection of books, digital resources, and quiet study spaces for students.</p>
                    <ul>
                        <li>Extensive book collection</li>
                        <li>Digital resources</li>
                        <li>Study spaces</li>
                        <li>Research assistance</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <h3>Health & Wellness</h3>
                    <p>Comprehensive health and wellness programs including regular health checkups and wellness education.</p>
                    <ul>
                        <li>Regular health checkups</li>
                        <li>First aid services</li>
                        <li>Wellness programs</li>
                        <li>Counseling services</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <h3>Extracurricular Activities</h3>
                    <p>Various extracurricular activities including sports, arts, music, and clubs to develop students' talents and interests.</p>
                    <ul>
                        <li>Sports programs</li>
                        <li>Arts and crafts</li>
                        <li>Music and drama</li>
                        <li>Student clubs</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Parent Engagement</h3>
                    <p>Active parent engagement programs including regular meetings, progress reports, and communication channels.</p>
                    <ul>
                        <li>Parent-teacher meetings</li>
                        <li>Progress reports</li>
                        <li>Parent portal access</li>
                        <li>School events</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>