<?php

if (isset($_REQUEST['Submit'])) {
    $rawId = (string)($_REQUEST['id'] ?? '');

    // Only accept positive numeric user IDs
    if (!ctype_digit($rawId) || (int)$rawId < 1) {
        $html .= "<pre>Invalid user ID.</pre>";
    } else {
        $id = (int)$rawId;

        switch ($_DVWA['SQLI_DB']) {
            case MYSQL:
                $db = $GLOBALS["___mysqli_ston"];
                $stmt = mysqli_prepare(
                    $db,
                    "SELECT first_name, last_name FROM users WHERE user_id = ?"
                );
                if (!$stmt) {
                    error_log(mysqli_error($db));
                    $html .= "<pre>Database error.</pre>";
                    break;
                }

                mysqli_stmt_bind_param($stmt, "i", $id);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_bind_result($stmt, $first, $last);
                    while (mysqli_stmt_fetch($stmt)) {
                        $html .= "<pre>ID: {$id}<br />First name: " .
                            htmlspecialchars((string)$first, ENT_QUOTES, 'UTF-8') .
                            "<br />Surname: " .
                            htmlspecialchars((string)$last, ENT_QUOTES, 'UTF-8') .
                            "</pre>";
                    }
                } else {
                    error_log(mysqli_stmt_error($stmt));
                    $html .= "<pre>Database error.</pre>";
                }
                mysqli_stmt_close($stmt);
                break;

            case SQLITE:
                global $sqlite_db_connection;
                try {
                    $stmt = $sqlite_db_connection->prepare(
                        "SELECT first_name, last_name FROM users WHERE user_id = :id"
                    );
                    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
                    $result = $stmt->execute();
                    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
                        $first = htmlspecialchars((string)$row['first_name'], ENT_QUOTES, 'UTF-8');
                        $last = htmlspecialchars((string)$row['last_name'], ENT_QUOTES, 'UTF-8');
                        $html .= "<pre>ID: {$id}<br />First name: {$first}<br />Surname: {$last}</pre>";
                    }
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $html .= "<pre>Database error.</pre>";
                }
                break;
        }
    }
}
?>
