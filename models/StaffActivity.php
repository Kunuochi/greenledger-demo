<?php

class StaffActivity extends Database
{
    public function record(
        int $userId,
        string $actorName,
        string $sessionKey,
        string $eventType,
        ?string $entityType,
        ?int $entityId,
        string $description
    ): void {
        $sql = 'INSERT INTO staff_activity
                    (user_id, actor_name, session_key, event_type, entity_type, entity_id, description)
                VALUES
                    (:user_id, :actor_name, :session_key, :event_type, :entity_type, :entity_id, :description)';
        $statement = $this->connect()->prepare($sql);
        $statement->execute([
            'user_id' => $userId,
            'actor_name' => $actorName,
            'session_key' => $sessionKey,
            'event_type' => $eventType,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
        ]);
    }

    public function getRecent(): array
    {
        $sql = "WITH session_events AS (
                    SELECT activity_id, actor_name, event_type, description, occurred_at,
                           MIN(occurred_at) FILTER (WHERE event_type = 'login')
                               OVER (PARTITION BY session_key) AS login_at
                    FROM staff_activity
                )
                SELECT actor_name, event_type, description,
                       TO_CHAR(occurred_at AT TIME ZONE 'Asia/Manila',
                               'YYYY-MM-DD HH24:MI:SS') AS occurred_at,
                       CASE WHEN login_at IS NULL THEN NULL
                            ELSE TO_CHAR(login_at AT TIME ZONE 'Asia/Manila',
                                         'YYYY-MM-DD HH24:MI:SS')
                       END AS login_at
                FROM session_events
                ORDER BY occurred_at DESC, activity_id DESC
                LIMIT 100";
        return $this->connect()->query($sql)->fetchAll();
    }

    public function getStudentLogins(): array
    {
        $sql = "SELECT activity.actor_name, users.username,
                       TO_CHAR(activity.occurred_at AT TIME ZONE 'Asia/Manila',
                               'YYYY-MM-DD HH24:MI:SS') AS login_at
                FROM staff_activity AS activity
                INNER JOIN users ON users.user_id = activity.user_id
                WHERE users.role = 'student'
                  AND activity.event_type = 'login'
                ORDER BY activity.occurred_at DESC, activity.activity_id DESC
                LIMIT 100";
        return $this->connect()->query($sql)->fetchAll();
    }
}
