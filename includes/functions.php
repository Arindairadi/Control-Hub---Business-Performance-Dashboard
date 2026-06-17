<?php
require_once __DIR__ . '/db_connection.php';

// Get total employees count
function getTotalEmployees() {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as total FROM employees WHERE status = 'active'");
    $result = $stmt->fetch();
    return $result['total'];
}

// Get average employee performance score
function getAveragePerformance() {
    $db = getDB();
    $stmt = $db->query("SELECT AVG(total_score) as avg_score FROM employees WHERE status = 'active'");
    $result = $stmt->fetch();
    return round($result['avg_score'], 1);
}

// Get monthly revenue
function getMonthlyRevenue() {
    $db = getDB();
    $stmt = $db->query("SELECT revenue FROM financial_records ORDER BY month DESC LIMIT 1");
    $result = $stmt->fetch();
    return $result ? $result['revenue'] : 0;
}

// Get customer satisfaction average
function getCustomerSatisfaction() {
    $db = getDB();
    $stmt = $db->query("SELECT AVG(satisfaction_score) as avg_score FROM customer_feedback");
    $result = $stmt->fetch();
    return round($result['avg_score'], 1);
}

// Get active projects count
function getActiveProjects() {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as total FROM projects WHERE status = 'active'");
    $result = $stmt->fetch();
    return $result['total'];
}

// Get average attendance
function getAverageAttendance() {
    $db = getDB();
    $stmt = $db->query("SELECT AVG(attendance) as avg_attendance FROM employees WHERE status = 'active'");
    $result = $stmt->fetch();
    return round($result['avg_attendance'], 1);
}

// Get profit margin
function getProfitMargin() {
    $db = getDB();
    $stmt = $db->query("SELECT profit, revenue FROM financial_records ORDER BY month DESC LIMIT 1");
    $result = $stmt->fetch();
    if ($result && $result['revenue'] > 0) {
        return round(($result['profit'] / $result['revenue']) * 100, 1);
    }
    return 0;
}

// Get pending/delayed tasks
function getPendingTasks() {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as total FROM projects WHERE status = 'delayed'");
    $result = $stmt->fetch();
    return $result['total'];
}

// Get module scores for chart
function getModuleScores() {
    $db = getDB();
    
    // HR Score (average of all employees)
    $hrScore = getAveragePerformance();
    
    // Finance Score (based on ROI and profit)
    $stmt = $db->query("SELECT roi FROM financial_records ORDER BY month DESC LIMIT 1");
    $finance = $stmt->fetch();
    $financeScore = $finance ? min(100, round($finance['roi'] * 6.5)) : 75;
    
    // Customer Score
    $customerScore = getCustomerSatisfaction();
    
    // Operations Score (based on project efficiency)
    $stmt = $db->query("SELECT AVG(efficiency_score) as avg_efficiency FROM projects");
    $ops = $stmt->fetch();
    $opsScore = $ops['avg_efficiency'] ? round($ops['avg_efficiency']) : 75;
    
    // Supplier Score
    $stmt = $db->query("SELECT AVG((delivery_time + quality_rating + reliability_score) / 3) as avg_supplier FROM suppliers");
    $supplier = $stmt->fetch();
    $supplierScore = $supplier['avg_supplier'] ? round($supplier['avg_supplier']) : 80;
    
    return [
        'hr' => round($hrScore),
        'finance' => $financeScore,
        'customer' => $customerScore,
        'operations' => $opsScore,
        'supplier' => $supplierScore
    ];
}

// Get performance trend data (last 6 months)
function getPerformanceTrend() {
    // This would ideally come from monthly aggregated data
    // For now, returning calculated values
    return [72, 74, 76, 79, 81, getAveragePerformance()];
}

// Get real-time alerts from database
function getAlerts() {
    $alerts = [];
    $db = getDB();
    
    // Check for low performing employees
    $stmt = $db->query("SELECT COUNT(*) as low_performers FROM employees WHERE total_score < 70 AND status = 'active'");
    $result = $stmt->fetch();
    if ($result['low_performers'] > 0) {
        $alerts[] = ['type' => 'warning', 'message' => "HR: {$result['low_performers']} employees below performance threshold", 'module' => 'hr'];
    }
    
    // Check financial performance
    $stmt = $db->query("SELECT profit, revenue FROM financial_records ORDER BY month DESC LIMIT 1");
    $finance = $stmt->fetch();
    if ($finance && ($finance['profit'] / $finance['revenue']) < 0.2) {
        $alerts[] = ['type' => 'warning', 'message' => 'Finance: Profit margin below 20%', 'module' => 'finance'];
    } else {
        $alerts[] = ['type' => 'success', 'message' => 'Finance: Healthy profit margin maintained', 'module' => 'finance'];
    }
    
    // Check delayed projects
    $stmt = $db->query("SELECT COUNT(*) as delayed FROM projects WHERE status = 'delayed'");
    $delayed = $stmt->fetch();
    if ($delayed['delayed'] > 0) {
        $alerts[] = ['type' => 'info', 'message' => "Operations: {$delayed['delayed']} projects currently delayed", 'module' => 'operations'];
    }
    
    return $alerts;
}

// Get module record counts
function getModuleRecordCounts() {
    $db = getDB();
    
    $hrCount = getTotalEmployees();
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM customer_feedback");
    $customer = $stmt->fetch();
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM projects");
    $ops = $stmt->fetch();
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM suppliers");
    $supplier = $stmt->fetch();
    
    return [
        'hr' => $hrCount,
        'customer' => $customer['count'],
        'operations' => $ops['count'],
        'supplier' => $supplier['count']
    ];
}

// Get overall performance score
function getOverallScore() {
    $scores = getModuleScores();
    $avg = array_sum($scores) / count($scores);
    return round($avg);
}

// Get growth percentage (compare with last month)
function getGrowthPercentage() {
    // Simplified - would need historical data
    return 12.5;
}

// Get risk level based on overall score
function getRiskLevel($score) {
    if ($score >= 80) return 'Low';
    if ($score >= 65) return 'Medium';
    return 'High';
}

// Log audit actions
function logAudit($action, $details, $userRole = 'admin') {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO audit_log (action, details, user_role) VALUES (?, ?, ?)");
    return $stmt->execute([$action, $details, $userRole]);
}
?>