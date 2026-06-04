<?php
namespace App\Models; // wait, let's write profile controller under Controllers namespace!
?>
<?php
namespace App\Controllers;

use App\Database;
use App\Models\User;
use App\Helpers\Session;
use App\Helpers\Validator;
use App\Helpers\FileHelper;

/**
 * Employee Directory and User Profiles Controller
 */
class ProfileController {
    
    public function __construct() {
        Session::requireLogin();
    }

    /**
     * Search Employee Directory
     */
    public function directory() {
        $query = Validator::sanitize($_GET['query'] ?? '');
        
        $filters = [];
        if (!empty($_GET['department_id'])) {
            $filters['department_id'] = intval($_GET['department_id']);
        }
        if (!empty($_GET['status'])) {
            $filters['status'] = Validator::sanitize($_GET['status']);
        }

        $users = User::search($query, $filters);
        
        header('Content-Type: application/json');
        echo json_encode($users);
        exit();
    }

    /**
     * Update Logged-in Employee Profile Info
     */
    public function updateProfile() {
        $userId = Session::get('user_id');
        
        $name = Validator::sanitize($_POST['name'] ?? '');
        $phone = Validator::sanitize($_POST['phone'] ?? '');
        $email = Validator::email($_POST['email'] ?? '');

        if (trim($name) === '') {
            $this->respondWithError('Display name is required.');
            return;
        }

        if (!$email) {
            $this->respondWithError('Please provide a valid corporate email.');
            return;
        }

        $db = Database::getInstance();

        // Ensure email isn't in use by another user
        $duplicate = $db->fetch("SELECT id FROM users WHERE email = :email AND id != :id", ['email' => $email, 'id' => $userId]);
        if ($duplicate) {
            $this->respondWithError('Email address is already in use by another employee.');
            return;
        }

        $updateData = [
            'name' => $name,
            'phone' => $phone,
            'email' => $email
        ];

        // Handle Avatar File Upload if any
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadRes = FileHelper::upload($_FILES['profile_photo'], 'avatars');
            if ($uploadRes['success']) {
                $updateData['profile_photo'] = $uploadRes['file_path'];
                Session::set('user_photo', $uploadRes['file_path']);
            } else {
                $this->respondWithError($uploadRes['error']);
                return;
            }
        }

        $db->update('users', $updateData, 'id = :id', ['id' => $userId]);
        
        // Update Session
        Session::set('user_name', $name);
        Session::set('user_email', $email);
        
        Session::logAudit('profile_update', "Updated personal profile information.");

        $this->respondWithSuccess([
            'message' => 'Profile updated successfully!',
            'photo_url' => Session::get('user_photo'),
            'name' => $name
        ]);
    }

    /**
     * Set Online / Offline status manually
     */
    public function updateStatus() {
        $userId = Session::get('user_id');
        $input = Validator::getJsonInput();
        $status = Validator::sanitize($input['status'] ?? 'online');

        $allowed = ['online', 'away', 'busy', 'offline'];
        if (!in_array($status, $allowed)) {
            $this->respondWithError('Invalid status value.');
            return;
        }

        User::updateStatus($userId, $status);
        Session::logAudit('status_change', "Manual status update: $status");

        $this->respondWithSuccess(['status' => 'success', 'current_status' => $status]);
    }

    private function respondWithError($error) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['error' => $error]);
        exit();
    }

    private function respondWithSuccess($data) {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
