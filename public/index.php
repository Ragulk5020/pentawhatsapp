<?php
/**
 * Front Controller & Application Entry Point
 */

require_once dirname(__DIR__) . '/config/config.php';

use App\Router;

$router = new Router();

// --- Auth Routes ---
$router->get('/login', 'App\Controllers\AuthController@showLoginForm');
$router->post('/login', 'App\Controllers\AuthController@login');
$router->get('/logout', 'App\Controllers\AuthController@logout');
$router->get('/forgot-password', 'App\Controllers\AuthController@showForgotPasswordForm');
$router->post('/forgot-password', 'App\Controllers\AuthController@handleForgotPassword');
$router->get('/reset-password', 'App\Controllers\AuthController@showResetPasswordForm');
$router->post('/reset-password', 'App\Controllers\AuthController@handleResetPassword');

// --- Main Chat Layout Route ---
$router->get('/', 'App\Controllers\ChatController@index');

// --- API Sync / Status ---
$router->get('/api/sync', 'App\Controllers\ChatController@sync');
$router->post('/api/typing', 'App\Controllers\ChatController@updateTyping');

// --- API Messaging System ---
$router->get('/api/messages/{id}', 'App\Controllers\ChatController@getConversationMessages');
$router->post('/api/messages', 'App\Controllers\ChatController@sendMessage');
$router->post('/api/messages/action', 'App\Controllers\ChatController@messageAction');

// --- API Employee Directory & Profiles ---
$router->get('/api/directory', 'App\Controllers\ProfileController@directory');
$router->post('/api/profile/update', 'App\Controllers\ProfileController@updateProfile');
$router->post('/api/profile/status', 'App\Controllers\ProfileController@updateStatus');

// --- API Groups Module ---
$router->post('/api/groups/create', 'App\Controllers\GroupController@createGroup');
$router->post('/api/groups/members', 'App\Controllers\GroupController@manageMembers');
$router->get('/api/groups/{id}/info', 'App\Controllers\GroupController@getGroupInfo');

// --- API Tasks Module ---
$router->get('/api/tasks', 'App\Controllers\TaskController@getTasks');
$router->post('/api/tasks/create', 'App\Controllers\TaskController@createTask');
$router->post('/api/tasks/status', 'App\Controllers\TaskController@updateStatus');

// --- API Meetings Module ---
$router->get('/api/meetings', 'App\Controllers\MeetingController@getMeetings');
$router->post('/api/meetings/create', 'App\Controllers\MeetingController@createMeeting');
$router->post('/api/meetings/respond', 'App\Controllers\MeetingController@respondMeeting');

// --- API Polls Module ---
$router->post('/api/polls/create', 'App\Controllers\PollController@createPoll');
$router->post('/api/polls/vote', 'App\Controllers\PollController@votePoll');

// --- API Announcements Module ---
$router->get('/api/announcements', 'App\Controllers\AnnouncementController@getAnnouncements');
$router->post('/api/announcements/create', 'App\Controllers\AnnouncementController@createAnnouncement');
$router->post('/api/announcements/view', 'App\Controllers\AnnouncementController@markAsViewed');

// --- API Admin Module ---
$router->get('/api/admin/dashboard', 'App\Controllers\AdminController@dashboard');
$router->post('/api/admin/employee/create', 'App\Controllers\AdminController@createEmployee');
$router->post('/api/admin/employee/edit', 'App\Controllers\AdminController@editEmployee');
$router->post('/api/admin/employee/toggle', 'App\Controllers\AdminController@toggleEmployeeStatus');
$router->post('/api/admin/department/create', 'App\Controllers\AdminController@createDepartment');
$router->post('/api/admin/department/edit', 'App\Controllers\AdminController@editDepartment');
$router->get('/api/admin/audit-logs', 'App\Controllers\AdminController@getAuditLogs');
$router->post('/api/admin/settings', 'App\Controllers\AdminController@updateSettings');

// Dispatch Route
$router->dispatch();
