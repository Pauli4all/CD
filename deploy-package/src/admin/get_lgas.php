<?php
// get_lgas.php - FINAL VERSION
require_once '../config.php';
require_once '../project_manager.php';

header('Content-Type: application/json');

if (isset($_GET['state_id'])) {
    $state_id = (int)$_GET['state_id'];
    
    if ($state_id <= 0) {
        echo json_encode([]);
        exit();
    }
    
    $projectManager = new ProjectManager();
    $lgas = [];
    
    // Try different method names
    if (method_exists($projectManager, 'getLGAsByState')) {
        $lgas = $projectManager->getLGAsByState($state_id);
    } elseif (method_exists($projectManager, 'getAllLGAs')) {
        $allLgas = $projectManager->getAllLGAs();
        $lgas = array_filter($allLgas, function($lga) use ($state_id) {
            return $lga['state_id'] == $state_id;
        });
        $lgas = array_values($lgas); // Re-index array
    } elseif (method_exists($projectManager, 'getLGAs')) {
        $allLgas = $projectManager->getLGAs();
        $lgas = array_filter($allLgas, function($lga) use ($state_id) {
            return $lga['state_id'] == $state_id;
        });
        $lgas = array_values($lgas); // Re-index array
    }
    
    // If still empty, try to check database directly
    if (empty($lgas)) {
        try {
            $db = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $stmt = $db->prepare("SELECT * FROM lgas WHERE state_id = :state_id ORDER BY name");
            $stmt->bindParam(':state_id', $state_id, PDO::PARAM_INT);
            $stmt->execute();
            $lgas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Log error but return empty array
            error_log("Database error in get_lgas.php: " . $e->getMessage());
        }
    }
    
    echo json_encode($lgas);
} else {
    echo json_encode([]);
}
?>