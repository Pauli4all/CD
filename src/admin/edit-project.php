<?php
// edit_project.php - WITH DIRECT DATABASE UPDATES
require_once '../config.php';
require_once '../admin_auth.php';
require_once '../project_manager.php';

$auth = new AdminAuth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Create database connection
try {
    $db = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Load states directly from database
$stmt = $db->query("SELECT * FROM states ORDER BY name");
$states = $stmt->fetchAll(PDO::FETCH_ASSOC);

$projectId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Load project directly from database
$stmt = $db->prepare("SELECT * FROM projects WHERE id = :id");
$stmt->bindParam(':id', $projectId, PDO::PARAM_INT);
$stmt->execute();
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    header('Location: projects.php');
    exit();
}

// Load LGAs for current state directly from database
$stmt = $db->prepare("SELECT * FROM lgas WHERE state_id = :state_id ORDER BY name");
$stmt->bindParam(':state_id', $project['state_id'], PDO::PARAM_INT);
$stmt->execute();
$currentLgas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$message = '';
$messageType = '';
$uploadDir = '../project_images/';
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxFileSize = 2 * 1024 * 1024;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_project'])) {
        // Update project data directly
        try {
            $stmt = $db->prepare("UPDATE projects SET 
                title = :title, 
                description = :description, 
                state_id = :state_id, 
                lga_id = :lga_id, 
                address = :address, 
                contractor = :contractor, 
                budget = :budget, 
                start_date = :start_date, 
                expected_completion = :expected_completion, 
                status = :status 
                WHERE id = :id");
            
            $stmt->bindParam(':title', $_POST['title'], PDO::PARAM_STR);
            $stmt->bindParam(':description', $_POST['description'], PDO::PARAM_STR);
            $stmt->bindParam(':state_id', $_POST['state_id'], PDO::PARAM_INT);
            $stmt->bindParam(':lga_id', $_POST['lga_id'], PDO::PARAM_INT);
            $stmt->bindParam(':address', $_POST['address'], PDO::PARAM_STR);
            $stmt->bindParam(':contractor', $_POST['contractor'], PDO::PARAM_STR);
            $stmt->bindParam(':budget', $_POST['budget'], PDO::PARAM_STR);
            $stmt->bindParam(':start_date', $_POST['start_date'], PDO::PARAM_STR);
            $stmt->bindParam(':expected_completion', $_POST['expected_completion'], PDO::PARAM_STR);
            $stmt->bindParam(':status', $_POST['status'], PDO::PARAM_STR);
            $stmt->bindParam(':id', $projectId, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $message = 'Project updated successfully!';
                $messageType = 'success';
                
                // Refresh project data
                $stmt = $db->prepare("SELECT * FROM projects WHERE id = :id");
                $stmt->bindParam(':id', $projectId, PDO::PARAM_INT);
                $stmt->execute();
                $project = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $message = 'Error updating project.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            $message = 'Database error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
    
    // Handle image upload
    if (isset($_FILES['project_image']) && $_FILES['project_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['project_image'];
        
        if ($file['error'] === UPLOAD_ERR_OK && $file['size'] <= $maxFileSize) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (in_array($mimeType, $allowedTypes)) {
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                // Generate new filename
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $imageFileName = 'project_' . $projectId . '_' . time() . '.' . $extension;
                $uploadPath = $uploadDir . $imageFileName;
                
                // Store old image filename
                $oldImageFilename = $project['image_url'];
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    // Update image in database directly
                    try {
                        $stmt = $db->prepare("UPDATE projects SET image_url = :image_url WHERE id = :id");
                        $stmt->bindParam(':image_url', $imageFileName, PDO::PARAM_STR);
                        $stmt->bindParam(':id', $projectId, PDO::PARAM_INT);
                        
                        if ($stmt->execute()) {
                            // Delete old image if it exists and is not default
                            if ($oldImageFilename && $oldImageFilename !== 'default-project.jpg') {
                                $oldImagePath = $uploadDir . $oldImageFilename;
                                if (file_exists($oldImagePath) && is_file($oldImagePath)) {
                                    unlink($oldImagePath);
                                }
                            }
                            
                            $message .= ($message ? ' ' : '') . 'Image updated successfully!';
                            $messageType = 'success';
                            
                            // Refresh project data
                            $stmt = $db->prepare("SELECT * FROM projects WHERE id = :id");
                            $stmt->bindParam(':id', $projectId, PDO::PARAM_INT);
                            $stmt->execute();
                            $project = $stmt->fetch(PDO::FETCH_ASSOC);
                        }
                    } catch (PDOException $e) {
                        // Delete uploaded file if database update fails
                        if (file_exists($uploadPath)) {
                            unlink($uploadPath);
                        }
                        $message .= ($message ? ' ' : '') . 'Database error: ' . $e->getMessage();
                        $messageType = 'error';
                    }
                }
            }
        }
    }
    
    // Handle image removal
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == 1) {
        $oldImageFilename = $project['image_url'];
        
        try {
            $stmt = $db->prepare("UPDATE projects SET image_url = :image_url WHERE id = :id");
            $defaultImage = 'default-project.jpg';
            $stmt->bindParam(':image_url', $defaultImage, PDO::PARAM_STR);
            $stmt->bindParam(':id', $projectId, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                // Delete old image if it exists and is not default
                if ($oldImageFilename && $oldImageFilename !== 'default-project.jpg') {
                    $oldImagePath = $uploadDir . $oldImageFilename;
                    if (file_exists($oldImagePath) && is_file($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
                
                $message .= ($message ? ' ' : '') . 'Image removed successfully!';
                $messageType = 'success';
                
                // Refresh project data
                $stmt = $db->prepare("SELECT * FROM projects WHERE id = :id");
                $stmt->bindParam(':id', $projectId, PDO::PARAM_INT);
                $stmt->execute();
                $project = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            $message .= ($message ? ' ' : '') . 'Database error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Refresh LGAs after state might have changed
if (isset($_POST['state_id']) || $project['state_id']) {
    $stateId = isset($_POST['state_id']) ? $_POST['state_id'] : $project['state_id'];
    $stmt = $db->prepare("SELECT * FROM lgas WHERE state_id = :state_id ORDER BY name");
    $stmt->bindParam(':state_id', $stateId, PDO::PARAM_INT);
    $stmt->execute();
    $currentLgas = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Project - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #7209b7;
            --success: #4cc9f0;
            --danger: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --border-radius: 12px;
            --box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
            color: var(--dark);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 25px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border-left: 5px solid var(--primary);
        }

        .header-content h1 {
            font-size: 28px;
            color: var(--dark);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-content h1 i {
            color: var(--primary);
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header-content p {
            color: var(--gray);
            font-size: 15px;
            opacity: 0.8;
        }

        .back-btn {
            padding: 12px 24px;
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }

        .back-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        /* Alert */
        .alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.4s ease-out;
            border-left: 4px solid;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left-color: #4caf50;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border-left-color: #f44336;
        }

        .alert i {
            font-size: 20px;
        }

        /* Form Container */
        .form-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .form-header {
            padding: 25px 30px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .form-header h2 {
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .form-content {
            padding: 30px;
        }

        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 30px;
        }

        @media (max-width: 992px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--dark);
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-label i {
            color: var(--primary);
            width: 20px;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--gray-light);
            border-radius: 10px;
            font-size: 15px;
            transition: var(--transition);
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .form-control::placeholder {
            color: #adb5bd;
        }

        textarea.form-control {
            min-height: 140px;
            resize: vertical;
            line-height: 1.5;
        }

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236c757d' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            background-size: 16px;
            padding-right: 40px;
        }

        /* Image Section */
        .image-section {
            background: #f8f9ff;
            border-radius: 12px;
            padding: 25px;
            border: 2px dashed #d0d7ff;
            margin-bottom: 30px;
        }

        .current-image-container {
            text-align: center;
            margin-bottom: 25px;
        }

        .current-image {
            width: 1200px;
            height: 500px;
            object-fit: cover;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border: 3px solid white;
        }

        .image-info {
            margin-top: 15px;
            font-size: 14px;
            color: var(--gray);
            background: white;
            padding: 10px 15px;
            border-radius: 8px;
            display: inline-block;
        }

        .image-controls {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .file-upload {
            flex: 1;
            min-width: 300px;
        }

        .file-upload-label {
            display: block;
            padding: 18px;
            background: white;
            border: 2px dashed var(--primary);
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .file-upload-label:hover {
            background: #f8f9ff;
            border-color: var(--secondary);
        }

        .file-upload-label i {
            font-size: 28px;
            color: var(--primary);
            margin-bottom: 10px;
            display: block;
        }

        .file-upload-label span {
            display: block;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .file-upload-label small {
            color: var(--gray);
            font-size: 13px;
        }

        .file-upload input[type="file"] {
            display: none;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px 20px;
            background: #fff8e1;
            border: 2px solid #ffeaa7;
            border-radius: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .checkbox-group label {
            cursor: pointer;
            font-weight: 500;
            color: #5d4037;
            margin: 0;
        }

        .checkbox-group label i {
            color: #ff9800;
            margin-right: 8px;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            padding-top: 25px;
            border-top: 2px solid var(--gray-light);
            margin-top: 30px;
        }

        .btn {
            padding: 14px 32px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: var(--transition);
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
        }

        .btn-secondary {
            background: white;
            color: var(--gray);
            border: 2px solid var(--gray-light);
        }

        .btn-secondary:hover {
            background: var(--gray-light);
            transform: translateY(-2px);
        }

        /* Loading States */
        .loading {
            display: none;
            padding: 10px;
            text-align: center;
            color: var(--primary);
            font-weight: 500;
        }

        .loading i {
            margin-right: 8px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .form-content {
                padding: 20px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .image-controls {
                flex-direction: column;
            }
            
            .file-upload {
                min-width: 100%;
            }
        }

        /* Status Colors */
        .status-planning { color: #ff9800; }
        .status-ongoing { color: #2196f3; }
        .status-completed { color: #4caf50; }
        .status-delayed { color: #f44336; }
        .status-cancelled { color: #9e9e9e; }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <h1><i class="fas fa-edit"></i> Edit Project</h1>
                <p>Update project details and information</p>
            </div>
            <a href="projects.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Projects
            </a>
        </div>

        <!-- Alert Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Main Form -->
        <div class="form-container">
            <div class="form-header">
                <h2><i class="fas fa-project-diagram"></i> Project Information</h2>
            </div>
            
            <div class="form-content">
                <form method="POST" enctype="multipart/form-data" id="projectForm">
                    <input type="hidden" name="update_project" value="1">
                    
                    <div class="form-grid">
                        <!-- Project Title -->
                        <div class="form-group">
                            <label class="form-label" for="title">
                                <i class="fas fa-heading"></i> Project Title
                            </label>
                            <input type="text" id="title" name="title" class="form-control" 
                                   value="<?php echo htmlspecialchars($project['title']); ?>" 
                                   placeholder="Enter project title" required>
                        </div>

                        <!-- Status -->
                        <div class="form-group">
                            <label class="form-label" for="status">
                                <i class="fas fa-tasks"></i> Status
                            </label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="planning" <?php echo ($project['status'] == 'planning') ? 'selected' : ''; ?> class="status-planning">Planning</option>
                                <option value="ongoing" <?php echo ($project['status'] == 'ongoing') ? 'selected' : ''; ?> class="status-ongoing">Ongoing</option>
                                <option value="completed" <?php echo ($project['status'] == 'completed') ? 'selected' : ''; ?> class="status-completed">Completed</option>
                                <option value="delayed" <?php echo ($project['status'] == 'delayed') ? 'selected' : ''; ?> class="status-delayed">Delayed</option>
                                <option value="cancelled" <?php echo ($project['status'] == 'cancelled') ? 'selected' : ''; ?> class="status-cancelled">Cancelled</option>
                            </select>
                        </div>

                        <!-- State -->
                        <div class="form-group">
                            <label class="form-label" for="state_id">
                                <i class="fas fa-map-marked-alt"></i> State
                            </label>
                            <select id="state_id" name="state_id" class="form-control" required>
                                <option value="">Select State</option>
                                <?php foreach ($states as $state): ?>
                                    <option value="<?php echo $state['id']; ?>" <?php echo ($state['id'] == $project['state_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($state['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- LGA -->
                        <div class="form-group">
                            <label class="form-label" for="lga_id">
                                <i class="fas fa-map-pin"></i> Local Government Area
                            </label>
                            <select id="lga_id" name="lga_id" class="form-control" required>
                                <option value="">Select LGA</option>
                                <?php foreach ($currentLgas as $lga): ?>
                                    <option value="<?php echo $lga['id']; ?>" <?php echo ($lga['id'] == $project['lga_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($lga['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="loading" id="lgaLoading">
                                <i class="fas fa-spinner"></i> Loading LGAs...
                            </div>
                        </div>

                        <!-- Address -->
                        <div class="form-group full-width">
                            <label class="form-label" for="address">
                                <i class="fas fa-map-marker-alt"></i> Project Address
                            </label>
                            <input type="text" id="address" name="address" class="form-control" 
                                   value="<?php echo htmlspecialchars($project['address']); ?>" 
                                   placeholder="Enter complete project address" required>
                        </div>

                        <!-- Contractor -->
                        <div class="form-group">
                            <label class="form-label" for="contractor">
                                <i class="fas fa-hard-hat"></i> Contractor
                            </label>
                            <input type="text" id="contractor" name="contractor" class="form-control" 
                                   value="<?php echo htmlspecialchars($project['contractor']); ?>" 
                                   placeholder="Contractor name" required>
                        </div>

                        <!-- Budget -->
                        <div class="form-group">
                            <label class="form-label" for="budget">
                                <i class="fas fa-money-bill-wave"></i> Budget (₦)
                            </label>
                            <input type="number" id="budget" name="budget" class="form-control" 
                                   step="0.01" min="0" 
                                   value="<?php echo htmlspecialchars($project['budget']); ?>" 
                                   placeholder="0.00" required>
                        </div>

                        <!-- Dates -->
                        <div class="form-group">
                            <label class="form-label" for="start_date">
                                <i class="fas fa-calendar-plus"></i> Start Date
                            </label>
                            <input type="date" id="start_date" name="start_date" class="form-control" 
                                   value="<?php echo htmlspecialchars($project['start_date']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="expected_completion">
                                <i class="fas fa-calendar-check"></i> Completion Date
                            </label>
                            <input type="date" id="expected_completion" name="expected_completion" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($project['expected_completion']); ?>" required>
                        </div>

                        <!-- Description -->
                        <div class="form-group full-width">
                            <label class="form-label" for="description">
                                <i class="fas fa-align-left"></i> Project Description
                            </label>
                            <textarea id="description" name="description" class="form-control" 
                                      placeholder="Describe the project details, objectives, and scope..." 
                                      rows="5" required><?php echo htmlspecialchars($project['description']); ?></textarea>
                        </div>
                    </div>

                    <!-- Image Section -->
                    <div class="image-section">
                        <h3 style="margin-bottom: 20px; color: var(--dark); display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-images" style="color: var(--primary);"></i> Project Image
                        </h3>
                        
                        <div class="current-image-container">
                            <?php 
                            $imagePath = '../project_images/' . $project['image_url'];
                            if (!empty($project['image_url']) && file_exists($imagePath) && is_file($imagePath)) {
                                $imageSrc = $imagePath;
                            } else {
                                $imageSrc = '../project_images/default-project.jpg';
                            }
                            ?>
                            <img src="<?php echo $imageSrc; ?>" alt="Current Project Image" 
                                 class="current-image" id="currentImage">
                            <div class="image-info">
                                <i class="fas fa-info-circle"></i> 
                                Current: <?php echo htmlspecialchars($project['image_url'] ?: 'default-project.jpg'); ?>
                            </div>
                        </div>

                        <div class="image-controls">
                            <div class="file-upload">
                                <label class="file-upload-label" for="project_image">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <span>Upload New Image</span>
                                    <small>Click to browse or drag & drop</small>
                                    <small>Max size: 2MB • JPG, PNG, GIF, WEBP</small>
                                </label>
                                <input type="file" id="project_image" name="project_image" accept="image/*">
                            </div>

                            <?php if ($project['image_url'] && $project['image_url'] !== 'default-project.jpg'): ?>
                                <div class="checkbox-group">
                                    <input type="checkbox" id="remove_image" name="remove_image" value="1">
                                    <label for="remove_image">
                                        <i class="fas fa-trash-alt"></i> Remove Current Image
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="form-actions">
                        <a href="projects.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Project
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const stateSelect = document.getElementById('state_id');
        const lgaSelect = document.getElementById('lga_id');
        const loadingElement = document.getElementById('lgaLoading');
        
        // Store current LGA ID
        const currentLgaId = <?php echo $project['lga_id']; ?>;
        
        // Fetch LGAs function
        function fetchLGAs(stateId, preserveCurrent = false) {
            if (!stateId) {
                lgaSelect.innerHTML = '<option value="">Select LGA</option>';
                return;
            }
            
            loadingElement.style.display = 'block';
            
            fetch('get_lgas.php?state_id=' + stateId)
                .then(response => response.json())
                .then(lgas => {
                    loadingElement.style.display = 'none';
                    
                    lgaSelect.innerHTML = '<option value="">Select LGA</option>';
                    
                    if (lgas && lgas.length > 0) {
                        lgas.forEach(lga => {
                            const option = document.createElement('option');
                            option.value = lga.id;
                            option.textContent = lga.name;
                            if (preserveCurrent && currentLgaId && lga.id == currentLgaId) {
                                option.selected = true;
                            }
                            lgaSelect.appendChild(option);
                        });
                    }
                })
                .catch(error => {
                    loadingElement.style.display = 'none';
                    console.error('Error:', error);
                });
        }
        
        // Initialize LGAs
        const currentStateId = stateSelect.value;
        if (currentStateId) {
            fetchLGAs(currentStateId, true);
        }
        
        // Update LGAs on state change
        stateSelect.addEventListener('change', function() {
            fetchLGAs(this.value, false);
        });
        
        // Image preview
        document.getElementById('project_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 2 * 1024 * 1024) {
                    alert('File size must be less than 2MB');
                    this.value = '';
                    return;
                }
                
                const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    alert('Only JPG, PNG, GIF, and WEBP images are allowed');
                    this.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('currentImage').src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Remove image checkbox
        const removeCheckbox = document.getElementById('remove_image');
        if (removeCheckbox) {
            removeCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    document.getElementById('currentImage').src = '../project_images/default-project.jpg';
                    document.getElementById('project_image').disabled = true;
                } else {
                    document.getElementById('currentImage').src = '<?php echo $imageSrc; ?>';
                    document.getElementById('project_image').disabled = false;
                }
            });
        }
        
        // Form validation
        document.getElementById('projectForm').addEventListener('submit', function(e) {
            const startDate = new Date(document.getElementById('start_date').value);
            const endDate = new Date(document.getElementById('expected_completion').value);
            
            if (endDate < startDate) {
                e.preventDefault();
                alert('Completion date cannot be before start date!');
                return false;
            }
            
            // Show loading on submit button
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            submitBtn.disabled = true;
            
            return true;
        });
        
        // Format budget on blur
        document.getElementById('budget').addEventListener('blur', function() {
            if (this.value) {
                this.value = parseFloat(this.value).toFixed(2);
            }
        });
        
        // Add animation to form elements
        const formControls = document.querySelectorAll('.form-control');
        formControls.forEach(control => {
            control.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            control.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
    });
    </script>
</body>
</html>