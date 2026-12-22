<?php

class NotificationService
{
    public static function notify($userId, $title, $message, $link = null)
    {
        if ((int) $userId <= 0) {
            return;
        }

        DaoFactory::getNotificationDao()->insert((int) $userId, $title, $message, $link);
    }

    public static function notifyRole($role, $title, $message, $link = null)
    {
        $userIds = DaoFactory::getUserDao()->findIdsByRole($role);

        foreach ($userIds as $userId) {
            self::notify($userId, $title, $message, $link);
        }
    }

    public static function getForUser($userId, $limit = 20)
    {
        return DaoFactory::getNotificationDao()->findByUser($userId, $limit);
    }

    public static function countUnread($userId)
    {
        return DaoFactory::getNotificationDao()->countUnread($userId);
    }

    public static function markAllRead($userId)
    {
        return DaoFactory::getNotificationDao()->markAllRead($userId);
    }
}
