<?php
namespace App\Controllers;

use App\Database;
use App\Models\Poll;
use App\Models\Conversation;
use App\Helpers\Session;
use App\Helpers\Validator;

/**
 * Poll Interaction Controller
 */
class PollController {
    
    public function __construct() {
        Session::requireLogin();
    }

    /**
     * Create Poll inside Conversation
     */
    public function createPoll() {
        $userId = Session::get('user_id');
        $input = Validator::getJsonInput();

        $convoId = intval($input['conversation_id'] ?? 0);
        $question = Validator::sanitize($input['question'] ?? '');
        $isAnonymous = filter_var($input['is_anonymous'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        
        $options = [];
        if (!empty($input['options'])) {
            $options = array_map('trim', (array)$input['options']);
            $options = array_filter($options); // strip empty options
        }

        if ($convoId <= 0 || !Conversation::isMember($convoId, $userId)) {
            $this->respondWithError('Access denied to conversation.');
            return;
        }

        $errors = Validator::validateRequired($input, ['question']);
        if (!empty($errors)) {
            $this->respondWithError(implode(' ', $errors));
            return;
        }

        if (count($options) < 2) {
            $this->respondWithError('A poll requires at least 2 voting options.');
            return;
        }

        try {
            $pollId = Poll::create($convoId, $question, $userId, $options, $isAnonymous);
            Session::logAudit('poll_create', "Created poll: '$question' in conversation $convoId");
            $this->respondWithSuccess(['poll_id' => $pollId, 'message' => 'Poll created successfully.']);
        } catch (\Exception $e) {
            $this->respondWithError('Error creating poll: ' . $e->getMessage());
        }
    }

    /**
     * Cast vote on a poll option
     */
    public function votePoll() {
        $userId = Session::get('user_id');
        $input = Validator::getJsonInput();

        $pollId = intval($input['poll_id'] ?? 0);
        $optionId = intval($input['option_id'] ?? 0);

        if ($pollId <= 0 || $optionId <= 0) {
            $this->respondWithError('Invalid parameters.');
            return;
        }

        $db = Database::getInstance();
        $poll = $db->fetch("SELECT conversation_id, question FROM polls WHERE id = :id", ['id' => $pollId]);
        
        if (!$poll || !Conversation::isMember($poll['conversation_id'], $userId)) {
            $this->respondWithError('Access denied or poll not found.');
            return;
        }

        if (Poll::vote($pollId, $optionId, $userId)) {
            Session::logAudit('poll_vote', "Voted in poll ID $pollId");
            $this->respondWithSuccess(['message' => 'Vote cast successfully.']);
        } else {
            $this->respondWithError('Error registering vote.');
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
