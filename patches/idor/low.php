<?php

if (!defined('DVWA_WEB_PAGE_TO_ROOT')) {
    define('DVWA_WEB_PAGE_TO_ROOT', '../../../');
}

$html = "";
$db = $GLOBALS["___mysqli_ston"];
$currentUserId = 0;
$role = "unknown";

// Derive identity from the authenticated server session, not client cookies.
try {
    $username = dvwaCurrentUser();
    $stmt = mysqli_prepare($db, "SELECT user_id, role FROM users WHERE user = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $currentUserId, $role);
    if (!mysqli_stmt_fetch($stmt)) {
        $currentUserId = 0;
        $role = "unknown";
    }
    mysqli_stmt_close($stmt);
} catch (Throwable $e) {
    error_log("BAC identity lookup failed: " . $e->getMessage());
    $currentUserId = 0;
}

if (isset($_GET['action'], $_GET['user_id'])) {
    $rawId = $_GET['user_id'];
    if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId < 1) {
        $html .= "<p>Invalid user ID.</p>";
    } else {
        $targetId = (int)$rawId;
        if ($currentUserId < 1 || $targetId !== (int)$currentUserId) {
            $html .= "<p>Access denied. You can only view your own profile.</p>";
        } else {
            try {
                $stmt = mysqli_prepare(
                    $db,
                    "SELECT first_name, last_name, user_id, avatar FROM users WHERE user_id = ? LIMIT 1"
                );
                mysqli_stmt_bind_param($stmt, "i", $targetId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $first, $last, $userId, $avatar);
                if (mysqli_stmt_fetch($stmt)) {
                    $first = htmlspecialchars((string)$first, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $last = htmlspecialchars((string)$last, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $avatar = htmlspecialchars((string)$avatar, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $html .= "<div class="profile-info"><h3>User Profile</h3>" .
                        "<p>User ID: {$userId}</p><p>Name: {$first} {$last}</p>" .
                        "<p>Avatar: {$avatar}</p></div>";
                } else {
                    $html .= "<p>Profile not found.</p>";
                }
                mysqli_stmt_close($stmt);
            } catch (Throwable $e) {
                error_log("BAC profile lookup failed: " . $e->getMessage());
                $html .= "<p>Unable to load profile.</p>";
            }
        }
        // Best-effort audit logging: bac_log must already exist.
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $action = "View Profile";
            $logStmt = mysqli_prepare($db,
                "INSERT INTO bac_log (user_id, target_id, ip_address, action) VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($logStmt, "iiss", $currentUserId, $targetId, $ip, $action);
            mysqli_stmt_execute($logStmt);
            mysqli_stmt_close($logStmt);
        } catch (Throwable $e) {
            error_log("BAC audit logging failed: " . $e->getMessage());
        }
    }
}

$safeRole = htmlspecialchars((string)$role, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$html .= "<div class='info-banner'>Current Role: {$safeRole}</div>";
?>
