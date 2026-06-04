<?php
namespace App\Controllers;

use App\Database;
use App\Models\Meeting;
use App\Helpers\Session;
use App\Helpers\Validator;

/**
 * Meetings Scheduler Controller
 */
class MeetingController {
    
    public function __construct() {
        Session::requireLogin();
    }

    /**
     * Get Meetings list for user
     */
    public function getMeetings() {
        $userId = Session::get('user_id');
        $meetings = Meeting::getUserMeetings($userId);
        
        header('Content-Type: application/json');
        echo json_encode($meetings);
        exit();
    }

    /**
     * Schedule a meeting (Managers/Admins only)
     */
    public function createMeeting() {
        $userId = Session::get('user_id');
        $role = Session::get('user_role');

        if ($role !== 'Manager' && $role !== 'Admin') {
            $this->respondWithError('Access denied. Only managers or administrators can schedule meetings.');
            return;
        }

        $input = Validator::getJsonInput();
        $title = Validator::sanitize($input['title'] ?? '');
        $description = Validator::sanitize($input['description'] ?? '');
        $date = Validator::sanitize($input['meeting_date'] ?? '');
        $time = Validator::sanitize($input['meeting_time'] ?? '');
        
        $participantIds = [];
        if (!empty($input['participants'])) {
            $participantIds = array_map('intval', (array)$input['participants']);
        }

        $errors = Validator::validateRequired($input, ['title', 'meeting_date', 'meeting_time']);
        if (!empty($errors)) {
            $this->respondWithError(implode(' ', $errors));
            return;
        }

        if (empty($participantIds)) {
            $this->respondWithError('At least one meeting participant must be invited.');
            return;
        }

        try {
            $meetingId = Meeting::create($title, $description, $date, $time, $userId, $participantIds);
            Session::logAudit('meeting_create', "Scheduled meeting: $title (ID: $meetingId)");
            $this->respondWithSuccess(['meeting_id' => $meetingId, 'message' => 'Meeting scheduled and invitations sent.']);
        } catch (\Exception $e) {
            $this->respondWithError('Error scheduling meeting: ' . $e->getMessage());
        }
    }

    /**
     * Accept / Decline Invitation response
     */
    public function respondMeeting() {
        $userId = Session::get('user_id');
        $input = Validator::getJsonInput();
        
        $meetingId = intval($input['meeting_id'] ?? 0);
        $status = Validator::sanitize($input['status'] ?? '');

        $allowedResponse = ['accepted', 'declined'];
        if ($meetingId <= 0 || !in_array($status, $allowedResponse)) {
            $this->respondWithError('Invalid request parameters.');
            return;
        }

        if (Meeting::respond($meetingId, $userId, $status)) {
            Session::logAudit('meeting_respond', "Responded $status to meeting ID $meetingId");
            $this->respondWithSuccess(['message' => 'Meeting response recorded.']);
        } else {
            $this->respondWithError('Unauthorized or unable to record response.');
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
