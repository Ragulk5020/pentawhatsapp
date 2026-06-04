<?php
namespace App\Controllers;

use App\Database;
use App\Models\Announcement;
use App\Helpers\Session;
use App\Helpers\Validator;

/**
 * Noticeboard Announcements Controller
 */
class AnnouncementController {
    
    public function __construct() {
        Session::requireLogin();
    }

    /**
     * Get announcements list
     */
    public function getAnnouncements() {
        $userId = Session::get('user_id');
        $announcements = Announcement::getUserAnnouncements($userId);
        
        header('Content-Type: application/json');
        echo json_encode($announcements);
        exit();
    }

    /**
     * Post announcement (Admins & Managers only)
     */
    public function createAnnouncement() {
        $userId = Session::get('user_id');
        $role = Session::get('user_role');

        if ($role !== 'Manager' && $role !== 'Admin') {
            $this->respondWithError('Access denied. Only managers or administrators can create announcements.');
            return;
        }

        $input = Validator::getJsonInput();
        $title = Validator::sanitize($input['title'] ?? '');
        $content = $input['content'] ?? ''; // Keep HTML tags for formatted content
        $type = Validator::sanitize($input['type'] ?? 'company_wide');
        $deptId = !empty($input['department_id']) ? intval($input['department_id']) : null;
        $isPinned = filter_var($input['is_pinned'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        
        $scheduledAt = !empty($input['scheduled_at']) ? Validator::sanitize($input['scheduled_at']) : null;
        $expiresAt = !empty($input['expires_at']) ? Validator::sanitize($input['expires_at']) : null;

        $errors = Validator::validateRequired($input, ['title', 'content']);
        if (!empty($errors)) {
            $this->respondWithError(implode(' ', $errors));
            return;
        }

        // Restrict Managers to post announcements ONLY to their own department (unless Admin)
        if ($role === 'Manager') {
            $myDeptId = Session::get('user_dept_id');
            if ($type === 'company_wide') {
                $this->respondWithError('Access denied. Managers can only post department-specific announcements.');
                return;
            }
            if ($deptId !== $myDeptId) {
                $this->respondWithError('Access denied. You can only post announcements to your assigned department.');
                return;
            }
        }

        try {
            $announcementId = Announcement::create($title, $content, $userId, $type, $deptId, $isPinned, $expiresAt);
            Session::logAudit('announcement_create', "Created announcement: $title (ID: $announcementId)");
            $this->respondWithSuccess(['announcement_id' => $announcementId, 'message' => 'Announcement posted successfully.']);
        } catch (\Exception $e) {
            $this->respondWithError('Error creating announcement: ' . $e->getMessage());
        }
    }

    /**
     * Mark an announcement as read/viewed
     */
    public function markAsViewed() {
        $userId = Session::get('user_id');
        $input = Validator::getJsonInput();
        $announcementId = intval($input['announcement_id'] ?? 0);

        if ($announcementId <= 0) {
            $this->respondWithError('Invalid announcement ID.');
            return;
        }

        if (Announcement::markAsViewed($announcementId, $userId)) {
            $this->respondWithSuccess(['status' => 'success']);
        } else {
            $this->respondWithError('Error recording view.');
        }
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
