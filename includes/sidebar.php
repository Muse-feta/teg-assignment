<?php
function renderSidebar($role) {
    $menus = getSidebarMenus($role);
    echo '<aside class="sidebar">';
    echo '<div class="sidebar-header">';
    echo '<h3><i class="fas fa-user-circle"></i> ' . ucfirst($role) . ' Panel</h3>';
    echo '</div>';
    echo '<nav class="sidebar-nav">';
    echo '<ul>';
    
    foreach ($menus as $menu) {
        if (isset($menu['submenu'])) {
            echo '<li class="has-submenu">';
            echo '<a href="#" class="submenu-toggle">';
            echo '<i class="' . $menu['icon'] . '"></i> ' . $menu['title'];
            echo '<i class="fas fa-chevron-down arrow"></i>';
            echo '</a>';
            echo '<ul class="submenu">';
            foreach ($menu['submenu'] as $submenu) {
                echo '<li><a href="' . $submenu['url'] . '"><i class="' . $submenu['icon'] . '"></i> ' . $submenu['title'] . '</a></li>';
            }
            echo '</ul>';
            echo '</li>';
        } else {
            echo '<li><a href="' . $menu['url'] . '"><i class="' . $menu['icon'] . '"></i> ' . $menu['title'] . '</a></li>';
        }
    }
    
    echo '</ul>';
    echo '</nav>';
    echo '</aside>';
}

function getSidebarMenus($role) {
    switch($role) {
        case 'admin':
            return [
                ['title' => 'Dashboard', 'url' => 'admin_dashboard.php', 'icon' => 'fas fa-tachometer-alt'],
                [
                    'title' => 'Manage Students',
                    'icon' => 'fas fa-user-graduate',
                    'submenu' => [
                        ['title' => 'Add Student', 'url' => 'add_student.php', 'icon' => 'fas fa-plus'],
                        ['title' => 'View Students', 'url' => 'view_students.php', 'icon' => 'fas fa-list']
                    ]
                ],
                [
                    'title' => 'Manage Teachers',
                    'icon' => 'fas fa-chalkboard-teacher',
                    'submenu' => [
                        ['title' => 'Add Teacher', 'url' => 'add_teacher.php', 'icon' => 'fas fa-plus'],
                        ['title' => 'View Teachers', 'url' => 'view_teachers.php', 'icon' => 'fas fa-list']
                    ]
                ],
                [
                    'title' => 'Classes & Subjects',
                    'icon' => 'fas fa-book',
                    'submenu' => [
                        ['title' => 'Manage Classes', 'url' => 'manage_classes.php', 'icon' => 'fas fa-school'],
                        ['title' => 'Manage Subjects', 'url' => 'manage_subjects.php', 'icon' => 'fas fa-book-open']
                    ]
                ],
                [
                    'title' => 'Attendance',
                    'icon' => 'fas fa-calendar-check',
                    'submenu' => [
                        ['title' => 'Student Attendance', 'url' => 'student_attendance.php', 'icon' => 'fas fa-user-check'],
                        ['title' => 'Teacher Attendance', 'url' => 'teacher_attendance.php', 'icon' => 'fas fa-user-tie']
                    ]
                ],
                // [
                //     'title' => 'Fees & Payments',
                //     'icon' => 'fas fa-money-bill-wave',
                //     'submenu' => [
                //         ['title' => 'Fee Structure', 'url' => 'fee_structure.php', 'icon' => 'fas fa-file-invoice-dollar'],
                //         ['title' => 'Payment Records', 'url' => 'payment_records.php', 'icon' => 'fas fa-receipt']
                //     ]
                // ],
                ['title' => 'Announcements', 'url' => 'manage_announcements.php', 'icon' => 'fas fa-bullhorn'],
                // ['title' => 'Reports', 'url' => 'reports.php', 'icon' => 'fas fa-chart-bar'],
                ['title' => 'Logout', 'url' => 'logout.php', 'icon' => 'fas fa-sign-out-alt']
            ];
            
        case 'teacher':
            return [
                ['title' => 'Dashboard', 'url' => 'teacher_dashboard.php', 'icon' => 'fas fa-tachometer-alt'],
                ['title' => 'My Classes', 'url' => 'teacher_classes.php', 'icon' => 'fas fa-users'],
                [
                    'title' => 'Assignments',
                    'icon' => 'fas fa-tasks',
                    'submenu' => [
                        ['title' => 'Create Assignment', 'url' => 'create_assignment.php', 'icon' => 'fas fa-plus'],
                        ['title' => 'View Assignments', 'url' => 'teacher_view_assignments.php', 'icon' => 'fas fa-file-alt']
                    ]
                ],
                [
                    'title' => 'Grades',
                    'icon' => 'fas fa-graduation-cap',
                    'submenu' => [
                        ['title' => 'Enter Grades', 'url' => 'enter_grades.php', 'icon' => 'fas fa-edit'],
                        ['title' => 'View Grades', 'url' => 'teacher_view_grades.php', 'icon' => 'fas fa-eye']
                    ]
                ],
                // ['title' => 'Attendance', 'url' => 'teacher_attendance.php', 'icon' => 'fas fa-calendar-check'],
                ['title' => 'Announcements', 'url' => 'teacher_announcements.php', 'icon' => 'fas fa-bullhorn'],
                ['title' => 'Profile', 'url' => 'teacher_profile.php', 'icon' => 'fas fa-user'],
                ['title' => 'Logout', 'url' => 'logout.php', 'icon' => 'fas fa-sign-out-alt']
            ];
            
        case 'student':
            return [
                ['title' => 'Dashboard', 'url' => 'student_dashboard.php', 'icon' => 'fas fa-tachometer-alt'],
                ['title' => 'My Classes', 'url' => 'student_classes.php', 'icon' => 'fas fa-book'],
                ['title' => 'Assignments', 'url' => 'student_assignments.php', 'icon' => 'fas fa-tasks'],
                ['title' => 'My Results', 'url' => 'student_results.php', 'icon' => 'fas fa-chart-line'],
                // ['title' => 'Attendance', 'url' => 'student_attendance.php', 'icon' => 'fas fa-calendar-check'],
                ['title' => 'Announcements', 'url' => 'student_announcements.php', 'icon' => 'fas fa-bullhorn'],
                ['title' => 'Profile', 'url' => 'student_profile.php', 'icon' => 'fas fa-user'],
                ['title' => 'Logout', 'url' => 'logout.php', 'icon' => 'fas fa-sign-out-alt']
            ];
            
        default:
            return [];
    }
}
?>