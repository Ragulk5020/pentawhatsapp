<?php
namespace App\Controllers;

use App\Database;
use App\Models\User;
use App\Models\Conversation;
use App\Models\Message;
use App\Helpers\Session;
use App\Helpers\Validator;
use App\Helpers\FileHelper;

/**
 * Chat and Sync Controller
 */
class ChatController {
    
    public function __construct() {
        Session::requireLogin();
    }

    /**
     * Display Main Chat Dashboard
     */
    public function index() {
        $userId = Session::get('user_id');
        $user = User::findById($userId);
        
        // Update user status to online when loading dashboard
        User::updateStatus($userId, 'online');
        
        // Retrieve initial conversations & department list
        $conversations = Conversation::getUserConversations($userId);
        
        $db = Database::getInstance();
        $departments = $db->fetchAll("SELECT * FROM departments ORDER BY name ASC");
        
        include ROOT_PATH . '/src/Views/main.php';
    }

    /**
     * API Real-time Sync Endpoint
     */
    public function sync() {
        $userId = Session::get('user_id');
        $db = Database::getInstance();
        
        // Heartbeat update of online status
        User::updateStatus($userId, 'online');

        $activeConvoId = intval($_GET['active_convo_id'] ?? 0);
        $lastMsgId = intval($_GET['last_message_id'] ?? 0);
        
        $response = [];

        // 1. Fetch user notifications
        $notifications = $db->fetchAll("
            SELECT * FROM notifications 
            WHERE user_id = :uid AND is_read = 0 
            ORDER BY id ASC
        ", ['uid' => $userId]);
        
        $response['notifications'] = $notifications;
        
        // Clear notifications after sending to avoid duplicate browser push alerts
        if (!empty($notifications)) {
            $db->query("UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0", ['uid' => $userId]);
        }

        // 2. Fetch recent conversations list for sidebar live-update
        $response['conversations'] = Conversation::getUserConversations($userId);

        // 3. If active conversation is loaded, fetch new messages & typing statuses
        if ($activeConvoId > 0 && Conversation::isMember($activeConvoId, $userId)) {
            // Mark conversation messages as read
            Message::markConversationAsRead($activeConvoId, $userId);

            // Fetch new messages
            $response['new_messages'] = $db->fetchAll("
                SELECT m.*, u.name AS sender_name, u.profile_photo AS sender_photo, u.status AS sender_status,
                       reply.message_text AS reply_text, reply_sender.name AS reply_sender_name,
                       (SELECT GROUP_CONCAT(CONCAT(m_r.user_id, ':', m_r.reaction) SEPARATOR ',') 
                        FROM message_reactions m_r WHERE m_r.message_id = m.id) AS reactions_summary,
                       (SELECT COUNT(*) FROM message_stars ms WHERE ms.message_id = m.id AND ms.user_id = :uid1) AS is_starred,
                       att.id AS attachment_id, att.file_name, att.file_path, att.file_type, att.file_size
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                LEFT JOIN messages reply ON m.reply_to_message_id = reply.id
                LEFT JOIN users reply_sender ON reply.sender_id = reply_sender.id
                LEFT JOIN attachments att ON m.id = att.message_id
                WHERE m.conversation_id = :cid AND m.id > :last_id
                ORDER BY m.id ASC
            ", [
                'uid1' => $userId,
                'cid' => $activeConvoId,
                'last_id' => $lastMsgId
            ]);

            // Fetch typing users (excluding self)
            $response['typing_users'] = $db->fetchAll("
                SELECT u.id, u.name 
                FROM conversation_members cm
                JOIN users u ON cm.user_id = u.id
                WHERE cm.conversation_id = :cid 
                  AND cm.user_id != :uid 
                  AND cm.typing_until > NOW()
            ", ['cid' => $activeConvoId, 'uid' => $userId]);
        }

        // 4. Fetch online status updates of all directory users
        $response['directory_statuses'] = $db->fetchAll("
            SELECT id, name, status, designation, profile_photo 
            FROM users 
            WHERE is_active = 1
        ");

        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }

    /**
     * Send Message Action
     */
    public function sendMessage() {
        $userId = Session::get('user_id');
        $convoId = intval($_POST['conversation_id'] ?? 0);
        $messageText = Validator::sanitize($_POST['message_text'] ?? '');
        $replyToId = !empty($_POST['reply_to_message_id']) ? intval($_POST['reply_to_message_id']) : null;

        if ($convoId <= 0 || !Conversation::isMember($convoId, $userId)) {
            $this->respondWithError('Access denied or invalid conversation.');
            return;
        }

        $attachments = [];
        if (isset($_FILES['file_upload']) && $_FILES['file_upload']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = FileHelper::upload($_FILES['file_upload'], 'chat_' . $convoId);
            if ($uploadResult['success']) {
                $attachments = [
                    'file_name' => $uploadResult['file_name'],
                    'file_path' => $uploadResult['file_path'],
                    'file_type' => $uploadResult['file_type'],
                    'file_size' => $uploadResult['file_size']
                ];
            } else {
                $this->respondWithError($uploadResult['error']);
                return;
            }
        }

        if (trim($messageText) === '' && empty($attachments)) {
            $this->respondWithError('Message content or attachment is required.');
            return;
        }

        try {
            $msgId = Message::send($convoId, $userId, $messageText, $replyToId, $attachments);
            
            // Clear typing state immediately on message send
            Database::getInstance()->update('conversation_members', 
                ['typing_until' => null], 
                'conversation_id = :cid AND user_id = :uid', 
                ['cid' => $convoId, 'uid' => $userId]
            );

            // Log file upload in audit logs if applicable
            if (!empty($attachments)) {
                Session::logAudit('file_upload', "Uploaded file: " . $attachments['file_name'] . " in chat $convoId");
            }

            $this->respondWithSuccess(['message_id' => $msgId]);
        } catch (\Exception $e) {
            $this->respondWithError('System error sending message: ' . $e->getMessage());
        }
    }

    /**
     * Update User Typing Status
     */
    public function updateTyping() {
        $userId = Session::get('user_id');
        $input = Validator::getJsonInput();
        $convoId = intval($input['conversation_id'] ?? 0);
        $isTyping = filter_var($input['is_typing'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($convoId > 0 && Conversation::isMember($convoId, $userId)) {
            $db = Database::getInstance();
            $typingUntil = $isTyping ? date('Y-m-d H:i:s', time() + 4) : null; // Expires in 4 seconds

            $db->update('conversation_members', 
                ['typing_until' => $typingUntil], 
                'conversation_id = :cid AND user_id = :uid', 
                ['cid' => $convoId, 'uid' => $userId]
            );

            $this->respondWithSuccess(['status' => 'updated']);
        } else {
            $this->respondWithError('Invalid request parameters.');
        }
    }

    /**
     * Handle Message Context Actions (Edit, Delete, Star, React)
     */
    public function messageAction() {
        $userId = Session::get('user_id');
        $input = Validator::getJsonInput();
        $action = Validator::sanitize($input['action'] ?? '');
        $messageId = intval($input['message_id'] ?? 0);

        $db = Database::getInstance();
        $msg = $db->fetch("SELECT * FROM messages WHERE id = :id", ['id' => $messageId]);
        if (!$msg || !Conversation::isMember($msg['conversation_id'], $userId)) {
            $this->respondWithError('Access denied or message not found.');
            return;
        }

        switch ($action) {
            case 'star':
                $starred = Message::toggleStar($messageId, $userId);
                $this->respondWithSuccess(['status' => 'success', 'starred' => $starred]);
                break;

            case 'edit':
                $newText = Validator::sanitize($input['message_text'] ?? '');
                if (trim($newText) === '') {
                    $this->respondWithError('Edit text cannot be empty.');
                    return;
                }
                if (Message::edit($messageId, $userId, $newText)) {
                    Session::logAudit('message_edit', "Edited message ID: $messageId");
                    $this->respondWithSuccess(['status' => 'success']);
                } else {
                    $this->respondWithError('Unauthorized or cannot edit message.');
                }
                break;

            case 'delete':
                if (Message::deleteForEveryone($messageId, $userId)) {
                    Session::logAudit('message_delete', "Deleted message ID: $messageId");
                    $this->respondWithSuccess(['status' => 'success']);
                } else {
                    $this->respondWithError('Unauthorized or cannot delete message.');
                }
                break;

            case 'react':
                $reaction = Validator::sanitize($input['reaction'] ?? '');
                $allowed = ['like', 'love', 'laugh', 'appreciate', 'important'];
                if (!in_array($reaction, $allowed)) {
                    $this->respondWithError('Invalid reaction type.');
                    return;
                }
                $status = Message::react($messageId, $userId, $reaction);
                $this->respondWithSuccess(['status' => 'success', 'reaction_status' => $status]);
                break;

            default:
                $this->respondWithError('Unknown message action requested.');
        }
    }

    /**
     * Retrieve complete messages history of a chat
     */
    public function getConversationMessages($params) {
        $userId = Session::get('user_id');
        $convoId = intval($params['id']);

        if (!Conversation::isMember($convoId, $userId)) {
            $this->respondWithError('Access denied to conversation.');
            return;
        }

        // Mark incoming messages read
        Message::markConversationAsRead($convoId, $userId);

        $messages = Message::getConversationMessages($convoId, $userId);
        
        // Fetch Polls in this conversation
        $polls = \App\Models\Poll::getConversationPolls($convoId, $userId);

        $this->respondWithSuccess([
            'messages' => $messages,
            'polls' => $polls
        ]);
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
