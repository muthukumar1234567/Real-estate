<?php
require_once 'config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Method not allowed', 405);
}

// Check authentication
$user = getAuthUser();
if (!$user) {
    sendError('Authentication required', 401);
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    sendError('Invalid input data');
}

// Validate required fields
$required_fields = ['title', 'property_type', 'price', 'location', 'description'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        sendError("Field '$field' is required");
    }
}

$title = trim($input['title']);
$property_type = $input['property_type'];
$price = floatval($input['price']);
$location = trim($input['location']);
$bedrooms = isset($input['bedrooms']) ? intval($input['bedrooms']) : 0;
$bathrooms = isset($input['bathrooms']) ? intval($input['bathrooms']) : 0;
$area = isset($input['area']) ? intval($input['area']) : 0;
$year_built = isset($input['year_built']) && !empty($input['year_built']) ? intval($input['year_built']) : null;
$description = trim($input['description']);
$features = isset($input['features']) ? trim($input['features']) : null;
$image_url = isset($input['image_url']) ? trim($input['image_url']) : null;

// Validate property type
if (!in_array($property_type, ['sale', 'rent', 'lease'])) {
    sendError('Invalid property type');
}

// Validate price
if ($price <= 0) {
    sendError('Price must be greater than 0');
}

// Validate year built if provided
if ($year_built && ($year_built < 1800 || $year_built > date('Y'))) {
    sendError('Invalid year built');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Insert property
    $query = "INSERT INTO properties (user_id, title, property_type, price, location, bedrooms, bathrooms, area, year_built, description, features, image_url) 
              VALUES (:user_id, :title, :property_type, :price, :location, :bedrooms, :bathrooms, :area, :year_built, :description, :features, :image_url)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user['user_id']);
    $stmt->bindParam(':title', $title);
    $stmt->bindParam(':property_type', $property_type);
    $stmt->bindParam(':price', $price);
    $stmt->bindParam(':location', $location);
    $stmt->bindParam(':bedrooms', $bedrooms);
    $stmt->bindParam(':bathrooms', $bathrooms);
    $stmt->bindParam(':area', $area);
    $stmt->bindParam(':year_built', $year_built);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':features', $features);
    $stmt->bindParam(':image_url', $image_url);
    
    if ($stmt->execute()) {
        $property_id = $db->lastInsertId();
        sendSuccess('Property added successfully', ['property_id' => $property_id]);
    } else {
        sendError('Failed to add property');
    }
    
} catch (Exception $e) {
    error_log("Add property error: " . $e->getMessage());
    sendError('An error occurred while adding property');
}
?>
