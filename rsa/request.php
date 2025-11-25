<?php
require_once '../config/config.php';
requireCustomer();

$conn = getDBConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $issue_type = sanitizeInput($_POST['issue_type']);
    $description = sanitizeInput($_POST['description']);
    $location = sanitizeInput($_POST['location']);
    $contact_number = sanitizeInput($_POST['contact_number']);
    
    if (empty($issue_type) || empty($description) || empty($location) || empty($contact_number)) {
        $error = 'Please fill in all fields.';
    } else {
        $ticket_number = generateTicketNumber();
        $user_id = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("INSERT INTO rsa_requests (user_id, ticket_number, issue_type, description, location, contact_number) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $user_id, $ticket_number, $issue_type, $description, $location, $contact_number);
        
        if ($stmt->execute()) {
            logActivity($conn, $user_id, 'rsa_request', "Created RSA request: $ticket_number");
            $success = "RSA request submitted successfully! Your ticket number is: <strong>$ticket_number</strong>";
            
            // Clear form
            $_POST = [];
        } else {
            $error = 'Error submitting request. Please try again.';
        }
    }
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request RSA - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-exclamation-circle"></i> Request Roadside Assistance</h1>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Emergency Roadside Assistance Request</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Issue Type <span class="text-danger">*</span></label>
                                        <select class="form-select" name="issue_type" required>
                                            <option value="">-- Select Issue Type --</option>
                                            <option value="Flat Tire">Flat Tire</option>
                                            <option value="Battery Dead">Battery Dead</option>
                                            <option value="Engine Overheating">Engine Overheating</option>
                                            <option value="Out of Fuel">Out of Fuel</option>
                                            <option value="Locked Out">Locked Out</option>
                                            <option value="Towing Service">Towing Service</option>
                                            <option value="Jump Start">Jump Start</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Description <span class="text-danger">*</span></label>
                                        <textarea class="form-control" name="description" rows="4" required placeholder="Please describe your issue in detail..."></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Location <span class="text-danger">*</span></label>
                                        <textarea class="form-control" name="location" rows="3" required placeholder="Please provide your exact location (address, landmarks, etc.)..."></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="contact_number" value="<?php echo $_SESSION['contact'] ?? ''; ?>" required placeholder="09123456789">
                                    </div>
                                    
                                    <button type="submit" class="btn btn-warning btn-lg">
                                        <i class="fas fa-paper-plane"></i> Submit Request
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-warning">
                                <h5 class="mb-0 text-white"><i class="fas fa-info-circle"></i> Important Information</h5>
                            </div>
                            <div class="card-body">
                            <ul style="color: white;">
                                    <li>Please provide accurate location details</li>
                                    <li>Keep your phone accessible</li>
                                    <li>A technician will be assigned to your request</li>
                                    <li>You can track your request status in "My RSA Requests"</li>
                                    <li>For emergencies, call our hotline: 0912-345-6789</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>

