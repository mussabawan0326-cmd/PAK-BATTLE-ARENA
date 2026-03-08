<?php
// 1. Error Reporting & Config
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "../config/config.php";
require_once "../includes/functions.php"; 

// 2. Security Check (Using the session key from your staff_dashboard)
if (!isset($_SESSION['staff_id'])) { 
    header("Location: staff_login.php"); 
    exit(); 
}

// 3. Validate Tournament ID
$t_id = isset($_GET['t_id']) ? intval($_GET['t_id']) : 0;
if ($t_id <= 0) { 
    die("Invalid Tournament ID. Please go back to Manage Matches."); 
}

// 4. Fetch Tournament Title
$query = $conn->query("SELECT title FROM tournaments WHERE id = $t_id");
if($query->num_rows == 0) { die("Tournament not found."); }
$tournament = $query->fetch_assoc();

// 5. Handle Form Submission
if (isset($_POST['submit_result'])) {
    $notes = mysqli_real_escape_string($conn, $_POST['result_notes']);
    $file_name = null;

    // Handle Screenshot Upload
    if (isset($_FILES['result_screenshot']) && $_FILES['result_screenshot']['error'] == 0) {
        $target_dir = "../assets/uploads/results/";
        
        // Create directory if it doesn't exist
        if (!file_exists($target_dir)) { 
            mkdir($target_dir, 0777, true); 
        }
        
        $file_ext = strtolower(pathinfo($_FILES["result_screenshot"]["name"], PATHINFO_EXTENSION));
        $allowed_exts = array("jpg", "jpeg", "png");

        if (in_array($file_ext, $allowed_exts)) {
            $file_name = "RESULT_" . $t_id . "_" . time() . "." . $file_ext;
            $target_file = $target_dir . $file_name;

            if (!move_uploaded_file($_FILES["result_screenshot"]["tmp_name"], $target_file)) {
                $file_name = null; // Upload failed
            }
        }
    }

    // Update Database: Set status to 'pending_result' or 'completed'
    // Note: I'm adding 'result_screenshot' and 'result_notes' columns check
    $stmt = $conn->prepare("UPDATE tournaments SET status = 'pending_result', result_screenshot = ?, result_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $file_name, $notes, $t_id);
    
    if ($stmt->execute()) {
        echo "<script>alert('Result submitted successfully for Admin review!'); window.location='manage_matches.php';</script>";
    } else {
        echo "<script>alert('Database Error: Unable to save result.');</script>";
    }
}

// 6. Include Header
require_once "../includes/layout/header.php"; 
?>

<style>
    :root { --staff-accent: #f97316; } /* Orange for result processing */
    body { background: #020617; color: white; }
    .result-card { 
        background: #1e293b; 
        border: 1px solid rgba(249, 115, 22, 0.3); 
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }
    .form-control { 
        background: #0f172a; 
        border: 1px solid #334155; 
        color: white; 
        border-radius: 10px;
    }
    .form-control:focus { 
        background: #0f172a; 
        color: white; 
        border-color: var(--staff-accent); 
        box-shadow: 0 0 10px rgba(249, 115, 22, 0.3); 
    }
    .page-title { font-family: 'Orbitron', sans-serif; color: var(--staff-accent); }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="page-title"><i class="fas fa-trophy me-2"></i> POST MATCH RESULT</h2>
                <a href="manage_matches.php" class="btn btn-outline-light btn-sm"><i class="fas fa-arrow-left me-1"></i> Back</a>
            </div>

            <div class="card result-card p-4 p-lg-5">
                <div class="mb-4">
                    <h4 class="text-white mb-1"><?php echo htmlspecialchars($tournament['title']); ?></h4>
                    <p class="text-muted small">Upload the final match statistics for points calculation.</p>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-4">
                        <label for="result_screenshot" class="form-label text-info"><i class="fas fa-image me-1"></i> Match Screenshot</label>
                        <input class="form-control" type="file" name="result_screenshot" id="result_screenshot" accept="image/*" required>
                        <div class="form-text text-muted">Upload the final screen showing Winner (Booyah) and Kill counts.</div>
                    </div>

                    <div class="mb-4">
                        <label for="result_notes" class="form-label text-info"><i class="fas fa-edit me-1"></i> Winner & Kill Summary</label>
                        <textarea class="form-control" name="result_notes" id="result_notes" rows="6" 
                            placeholder="Enter details like:&#10;1st: PlayerName (12 Kills)&#10;2nd: PlayerName (5 Kills)&#10;3rd: PlayerName (3 Kills)" required></textarea>
                    </div>

                    <div class="d-grid mt-5">
                        <button type="submit" name="submit_result" class="btn btn-lg py-3 fw-bold" 
                                style="background-color: var(--staff-accent); color: white;">
                            <i class="fas fa-paper-plane me-2"></i> SUBMIT TO ADMIN
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="text-center mt-4">
                <p class="text-muted small"><i class="fas fa-info-circle me-1"></i> Note: Once submitted, only the Super Admin can change the results.</p>
            </div>
        </div>
    </div>
</div>

<?php 
// 7. Include Footer
require_once "../includes/layout/footer.php"; 
?>