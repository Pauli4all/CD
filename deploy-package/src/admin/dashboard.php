<?php
require_once '../config.php';
require_once '../admin_auth.php';

$auth = new AdminAuth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

require_once '../project_manager.php';
$projectManager = new ProjectManager();

// Get project statistics
$totalProjects = $projectManager->countProjectsByStatus();
$ongoingProjects = $projectManager->countProjectsByStatus('ongoing');
$completedProjects = $projectManager->countProjectsByStatus('completed');
$recentProjects = $projectManager->getRecentProjects(5);

// Get all projects for the table (limited to 10 for performance)
$allProjects = $projectManager->getAllProjects();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Auchi Projects</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Button Gradient Styles */
        .btn-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-gradient-primary {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
        }
        
        .btn-gradient-success {
            background: linear-gradient(135deg, #27ae60 0%, #16a085 100%);
        }
        
        .btn-gradient-warning {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        }
        
        .btn-gradient-danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }
        
        .btn-gradient-secondary {
            background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
        }
        
        /* Action Buttons with Gradient */
        .btn-action {
            border: none;
            border-radius: 5px;
            width: 36px;
            height: 36px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            color: white;
        }
        
        .btn-view {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        }
        
        .btn-edit {
            background: linear-gradient(135deg, #f39c12 0%, #d35400 100%);
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        /* Chart Container */
        .chart-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .chart-box {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .chart-box h4 {
            margin-top: 0;
            color: #2c3e50;
            border-bottom: 2px solid #f8f9fa;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        /* Dashboard Stats Cards with Gradient */
        .dashboard-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.2);
        }
        
        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, #3498db, #2ecc71);
        }
        
        .dashboard-card:nth-child(2)::before {
            background: linear-gradient(90deg, #f39c12, #e67e22);
        }
        
        .dashboard-card:nth-child(3)::before {
            background: linear-gradient(90deg, #9b59b6, #8e44ad);
        }
        
        .dashboard-card:nth-child(4)::before {
            background: linear-gradient(90deg, #e74c3c, #c0392b);
        }
        
        /* Topbar Buttons */
        .notification-btn {
            background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            position: relative;
        }
        
        .toggle-sidebar {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        /* Table Header Button */
        .table-header .btn-primary {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .table-header .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.4);
        }
    </style>
</head>
<body class="admin-body">
    <!-- Admin Sidebar -->
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-building"></i> <span>Admin Panel</span></h2>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="nav-link active" style="background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%); color: white;">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="projects.php" class="nav-link" style="background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white;">
                <i class="fas fa-project-diagram"></i>
                <span>Projects</span>
            </a>
            <a href="add-project.php" class="nav-link" style="background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white;">
                <i class="fas fa-plus-circle"></i>
                <span>Add Project</span>
            </a>
            <a href="states.php" class="nav-link" style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); color: white;">
                <i class="fas fa-map"></i>
                <span>States & LGAs</span>
            </a>
            <a href="settings.php" class="nav-link" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); color: white;">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
            <a href="logout.php" class="nav-link" style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white;">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </nav>
        <div class="sidebar-footer">
            <p>© <?php echo date('Y'); ?> Auchi Projects</p>
            <p>v1.0.0</p>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
        <!-- Topbar -->
        <header class="admin-topbar">
            <button class="toggle-sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <div class="topbar-search">
                <input type="text" placeholder="Search projects...">
                <button class="btn-gradient-secondary" style="padding: 8px 15px; border-radius: 0 5px 5px 0;">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            <div class="admin-user">
                <div class="user-notifications">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                </div>
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=Admin&background=3498db&color=fff" alt="Admin">
                    <div class="user-info">
                        <h4>Administrator</h4>
                        <p>Admin</p>
                    </div>
                    <div class="user-dropdown">
                        <button class="dropdown-toggle btn-gradient-secondary" style="padding: 8px; border-radius: 5px;">
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-menu">
                            <a href="profile.php" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white;"><i class="fas fa-user"></i> Profile</a>
                            <a href="settings.php" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); color: white;"><i class="fas fa-cog"></i> Settings</a>
                            <div class="dropdown-divider"></div>
                            <a href="logout.php" style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="admin-content">
            <h1>Dashboard</h1>
            <p>This section Shows All Completed and Ongoing Projects</p>

            <!-- Stats Cards -->
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <div class="card-header">
                        <i class="fa-solid fa-folder-tree"></i>
                        <span class="card-stats"><?php echo $totalProjects; ?></span>
                    </div>
                    <h3 class="card-title">Total Projects</h3>
                </div>
                <div class="dashboard-card">
                    <div class="card-header">
                        <i class="fa-solid fa-spinner"></i>
                        <span class="card-stats"><?php echo $ongoingProjects; ?></span>
                    </div>
                    <h3 class="card-title">Ongoing Projects</h3>
                </div>
                <div class="dashboard-card">
                    <div class="card-header">
                        <i class="fa-solid fa-clipboard-check"></i>
                        <span class="card-stats"><?php echo $completedProjects; ?></span>
                    </div>
                    <h3 class="card-title">Completed Projects</h3>
                </div>
                <div class="dashboard-card">
                    <div class="card-header">
                        <i class="fa-solid fa-user-gear"></i>
                        <span class="card-stats">1</span>
                    </div>
                    <h3 class="card-title">Active Admins</h3>
                </div>
            </div>
<!-- Recent Projects Table -->
            <div class="admin-table">
                <div class="table-header">
                    <h3>Recent Projects</h3>
                    <a href="add-project.php" class="btn-gradient-success">
                        <i class="fas fa-plus"></i> Add New Project
                    </a>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Project Title</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Start Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($recentProjects) > 0): ?>
                                <?php foreach ($recentProjects as $project): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($project['title']); ?></td>
                                    <td><?php echo htmlspecialchars($project['lga_name'] . ', ' . $project['state_name']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $project['status']; ?>">
                                            <?php echo ucfirst($project['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($project['start_date'] ?? 'now')); ?></td>
                                    <td>
                                        <button class="btn-action btn-view" onclick="viewProject(<?php echo $project['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn-action btn-edit" onclick="editProject(<?php echo $project['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-action btn-delete" onclick="deleteProject(<?php echo $project['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 30px;">
                                        <i class="fas fa-inbox" style="font-size: 3rem; color: #ddd; margin-bottom: 15px;"></i>
                                        <p>No projects found. Add your first project!</p>
                                        <a href="add-project.php" class="btn-gradient-primary">
                                            <i class="fas fa-plus"></i> Add First Project
                                        </a>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Charts Section -->
            <div class="chart-container">
                <!-- Doughnut Chart -->
                <div class="chart-box">
                    <h4><i class="fas fa-chart-pie"></i> Projects Status Distribution</h4>
                    <canvas id="doughnutChart"></canvas>
                </div>
                
                <!-- Bar Chart -->
                <div class="chart-box">
                    <h4><i class="fas fa-chart-bar"></i> Monthly Project Activity</h4>
                    <canvas id="barChart"></canvas>
                </div>
            </div>

            
            
           
        </div>
    </main>

    <script src="../js/admin.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        function viewProject(id) {
            window.location.href = 'view-project.php?id=' + id;
        }
        
        function editProject(id) {
            window.location.href = 'edit-project.php?id=' + id;
        }
        
        function deleteProject(id) {
            if (confirm('Are you sure you want to delete this project?')) {
                window.location.href = 'delete-project.php?id=' + id;
            }
        }
        
        // Initialize Charts
        document.addEventListener('DOMContentLoaded', function() {
            // Doughnut Chart for Project Status
            const doughnutCtx = document.getElementById('doughnutChart').getContext('2d');
            const doughnutChart = new Chart(doughnutCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Ongoing', 'Completed', 'Planned', 'Pending'],
                    datasets: [{
                        data: [
                            <?php echo $ongoingProjects; ?>,
                            <?php echo $completedProjects; ?>,
                            <?php echo $projectManager->countProjectsByStatus('planned') ?? 0; ?>,
                            <?php echo $projectManager->countProjectsByStatus('pending') ?? 0; ?>
                        ],
                        backgroundColor: [
                            'rgba(52, 152, 219, 0.8)',
                            'rgba(46, 204, 113, 0.8)',
                            'rgba(155, 89, 182, 0.8)',
                            'rgba(241, 196, 15, 0.8)'
                        ],
                        borderColor: [
                            'rgba(52, 152, 219, 1)',
                            'rgba(46, 204, 113, 1)',
                            'rgba(155, 89, 182, 1)',
                            'rgba(241, 196, 15, 1)'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'right',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    label += context.parsed + ' projects';
                                    return label;
                                }
                            }
                        }
                    },
                    cutout: '60%'
                }
            });
            
            // Bar Chart for Monthly Activity
            const barCtx = document.getElementById('barChart').getContext('2d');
            const barChart = new Chart(barCtx, {
                type: 'bar',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [{
                        label: 'Projects Started',
                        data: [2, 3, 1, 4, 2, 3],
                        backgroundColor: 'rgba(52, 152, 219, 0.8)',
                        borderColor: 'rgba(52, 152, 219, 1)',
                        borderWidth: 1
                    }, {
                        label: 'Projects Completed',
                        data: [1, 2, 1, 3, 2, 1],
                        backgroundColor: 'rgba(46, 204, 113, 0.8)',
                        borderColor: 'rgba(46, 204, 113, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Monthly Project Activity'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
            
            // Sidebar toggle functionality
            document.querySelector('.toggle-sidebar').addEventListener('click', function() {
                document.querySelector('.admin-sidebar').classList.toggle('collapsed');
                document.querySelector('.admin-main').classList.toggle('expanded');
            });
            
            // User dropdown functionality
            document.querySelector('.dropdown-toggle').addEventListener('click', function() {
                document.querySelector('.dropdown-menu').classList.toggle('show');
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function(event) {
                if (!event.target.closest('.user-dropdown')) {
                    document.querySelector('.dropdown-menu').classList.remove('show');
                }
            });
        });
    </script>
</body>
</html>