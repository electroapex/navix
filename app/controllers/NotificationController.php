<?php

/*
|--------------------------------------------------------------------------
| NOTIFICATION CONTROLLER - topbar bell for every portal
|--------------------------------------------------------------------------
*/

class NotificationController
{
    /** GET notifications/list - latest notifications + unread count. */
    public static function apiList($user, $input)
    {
        return [
            'success' => true,
            'unread'  => NotificationService::countUnread((int) $user['id']),
            'items'   => NotificationService::getForUser((int) $user['id'], 12)
        ];
    }

    /** POST notifications/read - mark all as read. */
    public static function apiRead($user, $input)
    {
        NotificationService::markAllRead((int) $user['id']);

        return ['success' => true, 'message' => 'All caught up.'];
    }
}
