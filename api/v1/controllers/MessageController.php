<?php
require_once __DIR__ . '/../services/Response.php';

class MessageController {
    /**
     * GET /api/v1/messages/conversations
     */
    public static function getConversations(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];

        // Find all distinct conversation partners
        $q = mysqli_query($con, "
            SELECT 
                CASE WHEN user_to = '$username' THEN user_from ELSE user_to END AS partner,
                MAX(id) AS latest_msg_id
            FROM messages 
            WHERE (user_to = '$username' OR user_from = '$username') AND deleted = 'no'
            GROUP BY partner
            ORDER BY latest_msg_id DESC
        ");

        $conversations = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $partner = $row['partner'];
            $latestId = (int)$row['latest_msg_id'];

            // Partner profile
            $uQ = mysqli_query($con, "SELECT first_name, last_name, profile_pic FROM users WHERE username='$partner'");
            $uRow = mysqli_fetch_assoc($uQ);
            if (!$uRow) continue;

            // Latest message
            $mQ = mysqli_query($con, "SELECT id, body, date, opened, user_from FROM messages WHERE id='$latestId'");
            $mRow = mysqli_fetch_assoc($mQ);

            // Unread count
            $unreadQ = mysqli_query($con, "SELECT COUNT(*) as unread FROM messages WHERE user_from='$partner' AND user_to='$username' AND opened='no' AND deleted='no'");
            $unreadRow = mysqli_fetch_assoc($unreadQ);
            $unreadCount = (int)($unreadRow['unread'] ?? 0);

            // Typing status within last 5 seconds
            $typQ = mysqli_query($con, "SELECT is_typing, last_updated FROM typing_status WHERE user_from='$partner' AND user_to='$username' LIMIT 1");
            $isTyping = false;
            if ($typRow = mysqli_fetch_assoc($typQ)) {
                if ((int)$typRow['is_typing'] === 1 && (time() - strtotime($typRow['last_updated'])) <= 5) {
                    $isTyping = true;
                }
            }

            $conversations[] = [
                'partner' => [
                    'username' => $partner,
                    'name'     => trim($uRow['first_name'] . ' ' . $uRow['last_name']),
                    'avatar'   => $uRow['profile_pic'] ?? ''
                ],
                'latest_message' => [
                    'id'      => (int)$mRow['id'],
                    'body'    => $mRow['body'],
                    'date'    => $mRow['date'],
                    'is_mine' => ($mRow['user_from'] === $username),
                    'opened'  => ($mRow['opened'] === 'yes')
                ],
                'unread_count'   => $unreadCount,
                'is_typing'      => $isTyping
            ];
        }

        Response::json($conversations, 200);
    }

    /**
     * GET /api/v1/messages/:username
     */
    public static function getMessages(mysqli $con, string $otherUsername, array $currentUser): void {
        $username = $currentUser['username'];
        $otherUsername = mysqli_real_escape_string($con, $otherUsername);

        $limit = min(100, max(1, (int)($_GET['limit'] ?? 50)));
        $beforeId = isset($_GET['before_id']) ? (int)$_GET['before_id'] : 0;

        $whereBefore = ($beforeId > 0) ? "AND id < $beforeId" : "";

        $q = mysqli_query($con, "
            SELECT * FROM messages 
            WHERE ((user_to='$username' AND user_from='$otherUsername') 
               OR (user_from='$username' AND user_to='$otherUsername')) 
               AND deleted='no' $whereBefore
            ORDER BY id DESC LIMIT $limit
        ");

        $messages = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $messages[] = [
                'id'        => (int)$row['id'],
                'user_from' => $row['user_from'],
                'user_to'   => $row['user_to'],
                'body'      => $row['body'],
                'date'      => $row['date'],
                'opened'    => ($row['opened'] === 'yes'),
                'is_mine'   => ($row['user_from'] === $username)
            ];
        }

        // Mark incoming messages as opened
        mysqli_query($con, "UPDATE messages SET opened='yes' WHERE user_to='$username' AND user_from='$otherUsername' AND opened='no'");

        // Reverse so they are chronological (oldest to newest)
        $messages = array_reverse($messages);

        Response::json($messages, 200);
    }

    /**
     * POST /api/v1/messages/:username
     */
    public static function sendMessage(mysqli $con, string $otherUsername, array $currentUser): void {
        $username = $currentUser['username'];
        $otherUsername = mysqli_real_escape_string($con, $otherUsername);

        $body = Response::getBody();
        $messageText = trim($body['body'] ?? $body['message'] ?? '');

        if (empty($messageText)) {
            Response::error('Message body is required', 422);
        }

        // Verify recipient exists
        $userCheck = mysqli_query($con, "SELECT id FROM users WHERE username='$otherUsername'");
        if (mysqli_num_rows($userCheck) === 0) {
            Response::error('Recipient user does not exist', 404);
        }

        $date = date("Y-m-d H:i:s");
        $stmt = $con->prepare("INSERT INTO messages (user_to, user_from, body, date, opened, viewed, deleted) VALUES (?, ?, ?, ?, 'no', 'no', 'no')");
        $stmt->bind_param("ssss", $otherUsername, $username, $messageText, $date);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        // Clear typing status
        mysqli_query($con, "UPDATE typing_status SET is_typing=0 WHERE user_from='$username' AND user_to='$otherUsername'");

        Response::json([
            'id'        => $newId,
            'user_from' => $username,
            'user_to'   => $otherUsername,
            'body'      => $messageText,
            'date'      => $date,
            'opened'    => false,
            'is_mine'   => true
        ], 201);
    }

    /**
     * POST /api/v1/messages/typing
     */
    public static function setTyping(mysqli $con, array $currentUser): void {
        $body = Response::getBody();
        $userTo = mysqli_real_escape_string($con, trim($body['user_to'] ?? $body['other_user'] ?? ''));
        $isTyping = !empty($body['is_typing']) ? 1 : 0;
        $username = $currentUser['username'];

        if (empty($userTo)) {
            Response::error('user_to is required', 422);
        }

        $now = date("Y-m-d H:i:s");
        $stmt = $con->prepare("
            INSERT INTO typing_status (user_from, user_to, is_typing, last_updated) 
            VALUES (?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE is_typing = VALUES(is_typing), last_updated = VALUES(last_updated)
        ");
        $stmt->bind_param("ssis", $username, $userTo, $isTyping, $now);
        $stmt->execute();
        $stmt->close();

        Response::json(['status' => 'success'], 200);
    }

    /**
     * POST /api/v1/messages/:username/seen
     * Mark all incoming messages from a user as read / seen
     */
    public static function markAsSeen(mysqli $con, string $otherUsername, array $currentUser): void {
        $username = $currentUser['username'];
        $otherUsername = mysqli_real_escape_string($con, $otherUsername);

        mysqli_query($con, "UPDATE messages SET opened='yes' WHERE user_to='$username' AND user_from='$otherUsername' AND opened='no'");
        $affected = mysqli_affected_rows($con);

        Response::json([
            'partner'       => $otherUsername,
            'messages_seen' => $affected,
            'status'        => 'seen'
        ], 200);
    }

    /**
     * DELETE /api/v1/messages/:id
     * Recall / soft-delete a message (sender only)
     */
    public static function deleteMessage(mysqli $con, int $messageId, array $currentUser): void {
        $username = $currentUser['username'];
        $q = mysqli_query($con, "SELECT id, user_from FROM messages WHERE id='$messageId' AND deleted='no'");
        $msg = mysqli_fetch_assoc($q);

        if (!$msg) {
            Response::error('Message not found', 404);
        }

        if ($msg['user_from'] !== $username) {
            Response::error('Forbidden: You can only delete messages sent by you', 403);
        }

        mysqli_query($con, "UPDATE messages SET deleted='yes' WHERE id='$messageId'");

        Response::json([
            'message_id' => $messageId,
            'deleted'    => true,
            'message'    => 'Message deleted successfully'
        ], 200);
    }
}
