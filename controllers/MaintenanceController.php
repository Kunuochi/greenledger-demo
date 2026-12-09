<?php

class MaintenanceController extends CrudController
{
    protected function createModel(): BaseModel { return new Maintenance(); }
    protected function pageName(): string       { return 'maintenance'; }
    protected function label(): string          { return 'Maintenance record'; }

    protected function activityDescription(string $eventType, ?int $id, array $input = []): string
    {
        $description = parent::activityDescription($eventType, $id, $input);
        $status = $input['status'] ?? null;
        if (is_string($status) && in_array($status, Maintenance::STATUSES, true)) {
            $description .= " (status: $status)";
        }
        return $description;
    }

    protected function formData(): array
    {
        return [
            'plantList'  => (new Plant())->getOptions(),
            'typeList'   => (new Maintenance())->getTypes(),
            'userList'   => (new User())->getAll(),
            'statusList' => Maintenance::STATUSES,
        ];
    }
}
