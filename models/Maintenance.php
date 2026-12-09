<?php

// Maintenance model: scheduled and completed maintenance work.
class Maintenance extends BaseModel
{
    public const STATUSES = ['Pending', 'Completed', 'Cancelled'];

    protected string $table      = 'maintenance_records';
    protected string $primaryKey = 'maintenance_id';

    private int    $plantId       = 0;
    private int    $typeId        = 0;
    private int    $assignedTo    = 0;
    private string $scheduledDate = '';
    private string $status        = '';
    private string $completedDate = '';
    private string $notes         = '';

    public function getPlantId(): int          { return $this->plantId; }
    public function getTypeId(): int           { return $this->typeId; }
    public function getAssignedTo(): int       { return $this->assignedTo; }
    public function getScheduledDate(): string { return $this->scheduledDate; }
    public function getStatus(): string        { return $this->status; }
    public function getCompletedDate(): string { return $this->completedDate; }
    public function getNotes(): string         { return $this->notes; }

    public function setPlantId(mixed $v): void       { $this->plantId = $this->toId($v); }
    public function setTypeId(mixed $v): void        { $this->typeId = $this->toId($v); }
    public function setAssignedTo(mixed $v): void    { $this->assignedTo = $this->toId($v); }
    public function setScheduledDate(mixed $v): void { $this->scheduledDate = $this->clean($v); }
    public function setStatus(mixed $v): void        { $this->status = $this->clean($v); }
    public function setCompletedDate(mixed $v): void { $this->completedDate = $this->clean($v); }
    public function setNotes(mixed $v): void         { $this->notes = $this->clean($v); }

    public function fill(array $input): void
    {
        $this->setPlantId($input['plant_id'] ?? '');
        $this->setTypeId($input['type_id'] ?? '');
        $this->setAssignedTo($input['assigned_to'] ?? '');
        $this->setScheduledDate($input['scheduled_date'] ?? '');
        $this->setStatus($input['status'] ?? '');
        $this->setCompletedDate($input['completed_date'] ?? '');
        $this->setNotes($input['notes'] ?? '');
    }

    public function validate(): array
    {
        $errors = [];

        $plant = $this->plantId ? (new Plant())->find($this->plantId) : null;
        if ($plant === null) {
            $errors[] = 'Please select a plant.';
        }
        if ($this->typeId === 0) {
            $errors[] = 'Please select a maintenance type.';
        }
        if ($this->assignedTo === 0) {
            $errors[] = 'Please select the assigned person.';
        }

        if (!$this->isDate($this->scheduledDate)) {
            $errors[] = 'Please enter a valid scheduled date.';
        } elseif ($this->scheduledDate > date('Y-m-d', strtotime('+5 years'))) {
            $errors[] = 'Scheduled date cannot be more than 5 years ahead.';
        } elseif ($plant && $this->scheduledDate < $plant['date_planted']) {
            $errors[] = 'Scheduled date cannot be earlier than the date planted.';
        }

        if (!in_array($this->status, self::STATUSES, true)) {
            $errors[] = 'Please select a valid status.';
        } elseif ($this->status === 'Completed') {
            if (!$this->isDate($this->completedDate)) {
                $errors[] = 'Completed date is required when the status is Completed.';
            } elseif ($this->completedDate > date('Y-m-d')) {
                $errors[] = 'Completed date cannot be in the future.';
            } elseif ($plant && $this->completedDate < $plant['date_planted']) {
                $errors[] = 'Completed date cannot be earlier than the date planted.';
            }
        }

        $this->checkText($errors, $this->notes, 'Notes', 255, false);

        return $errors;
    }

    protected function toRow(): array
    {
        return [
            'plant_id'       => $this->plantId,
            'type_id'        => $this->typeId,
            'assigned_to'    => $this->assignedTo,
            'scheduled_date' => $this->scheduledDate,
            'status'         => $this->status,
            'completed_date' => $this->status === 'Completed' ? $this->completedDate : null,
            'notes'          => $this->notes === '' ? null : $this->notes,
        ];
    }

    public function getAll(): array
    {
        $sql = "SELECT m.maintenance_id, m.scheduled_date, m.status, m.completed_date, m.notes,
                       p.tag_code, s.common_name, t.type_name, u.full_name AS assigned_name,
                       CASE WHEN m.status = 'Pending' AND m.scheduled_date < CURRENT_DATE
                            THEN 1 ELSE 0 END AS is_overdue
                FROM maintenance_records m
                JOIN plants p            ON p.plant_id   = m.plant_id
                JOIN species s           ON s.species_id = p.species_id
                JOIN maintenance_types t ON t.type_id    = m.type_id
                JOIN users u             ON u.user_id    = m.assigned_to
                ORDER BY m.scheduled_date DESC, m.maintenance_id DESC";
        return $this->query($sql)->fetchAll();
    }

    public function getTypes(): array
    {
        return $this->query('SELECT * FROM maintenance_types ORDER BY type_name')->fetchAll();
    }

    public function getStaffActivity(): array
    {
        $sql = "SELECT u.full_name AS assigned_name, p.tag_code, s.common_name, t.type_name,
                       m.scheduled_date, m.status, m.completed_date, m.notes,
                       CASE WHEN m.status = 'Pending' AND m.scheduled_date < CURRENT_DATE
                            THEN 1 ELSE 0 END AS is_overdue
                FROM maintenance_records m
                JOIN users u              ON u.user_id = m.assigned_to
                JOIN plants p             ON p.plant_id = m.plant_id
                JOIN species s            ON s.species_id = p.species_id
                JOIN maintenance_types t  ON t.type_id = m.type_id
                WHERE u.role = 'user'
                ORDER BY m.scheduled_date DESC, m.maintenance_id DESC";
        return $this->query($sql)->fetchAll();
    }

    public function getSummary(): array
    {
        $sql = "SELECT
                  COUNT(*) FILTER (WHERE status = 'Pending') AS pending_maintenance,
                  COUNT(*) FILTER (WHERE status = 'Pending' AND scheduled_date < CURRENT_DATE)
                      AS overdue_maintenance
                FROM maintenance_records";
        return $this->query($sql)->fetch();
    }
}
