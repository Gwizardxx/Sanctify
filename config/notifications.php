<?php

/**
 * --------------------------------------------------------
 * Sanctify Notification Service
 * --------------------------------------------------------
 * Handles:
 * - Success notifications
 * - Error notifications
 * - Warning notifications
 * - Info notifications
 * - Persistent notification history
 */

require_once __DIR__ . '/../includes/helpers.php';

/*
|--------------------------------------------------------------------------
| Notification Types
|--------------------------------------------------------------------------
*/

const NOTIFICATION_SUCCESS = 'success';
const NOTIFICATION_ERROR   = 'error';
const NOTIFICATION_WARNING = 'warning';
const NOTIFICATION_INFO    = 'info';

/*
|--------------------------------------------------------------------------
| Add Notification
|--------------------------------------------------------------------------
*/

function notify(
    string $type,
    string $title,
    string $message
): void {

    $_SESSION['notifications'][] = [

        'id' => uniqid('notify_', true),

        'type' => $type,

        'title' => $title,

        'message' => $message,

        'time' => date('H:i'),

        'created' => time()

    ];

}

/*
|--------------------------------------------------------------------------
| Get Notifications
|--------------------------------------------------------------------------
*/

function getNotifications(): array
{
    return $_SESSION['notifications'] ?? [];
}

/*
|--------------------------------------------------------------------------
| Get Notification Count
|--------------------------------------------------------------------------
*/

function notificationCount(): int
{
    return count(getNotifications());
}

/*
|--------------------------------------------------------------------------
| Clear Notifications
|--------------------------------------------------------------------------
*/

function clearNotifications(): void
{
    unset($_SESSION['notifications']);
}

/*
|--------------------------------------------------------------------------
| Remove Single Notification
|--------------------------------------------------------------------------
*/

function removeNotification(string $id): void
{
    if (!isset($_SESSION['notifications'])) {
        return;
    }

    foreach ($_SESSION['notifications'] as $key => $notification) {

        if ($notification['id'] === $id) {

            unset($_SESSION['notifications'][$key]);

            break;
        }

    }

    $_SESSION['notifications'] =
        array_values($_SESSION['notifications']);
}

/*
|--------------------------------------------------------------------------
| Render Notification Dropdown
|--------------------------------------------------------------------------
*/

function renderNotifications(): string
{

    $notifications = getNotifications();

    if (empty($notifications)) {

        return '
        <div class="notification-empty">
            <p>No notifications.</p>
        </div>';
    }

    $html = '';

    foreach (array_reverse($notifications) as $notification) {

        $html .= '

        <div class="notification-item '.$notification['type'].'">

            <div class="notification-header">

                <strong>'
                .sanitize_output($notification['title']).
                '</strong>

                <span>'
                .sanitize_output($notification['time']).
                '</span>

            </div>

            <div class="notification-message">

                '.sanitize_output($notification['message']).'

            </div>

        </div>';

    }

    return $html;
}