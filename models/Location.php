<?php

// Location model: places on campus.
class Location extends BaseModel
{
    protected string $table      = 'locations';
    protected string $primaryKey = 'location_id';

    private string $locationName = '';
    private string $description  = '';

    public function getLocationName(): string { return $this->locationName; }
    public function getDescription(): string  { return $this->description; }

    public function setLocationName(mixed $v): void { $this->locationName = $this->clean($v); }
    public function setDescription(mixed $v): void  { $this->description = $this->clean($v); }

    public function fill(array $input): void
    {
        $this->setLocationName($input['location_name'] ?? '');
        $this->setDescription($input['description'] ?? '');
    }

    public function validate(): array
    {
        $errors = [];
        $this->checkText($errors, $this->locationName, 'Location name', 100);
        $this->checkText($errors, $this->description, 'Description', 255, false);
        return $errors;
    }

    protected function toRow(): array
    {
        return [
            'location_name' => $this->locationName,
            'description'   => $this->description === '' ? null : $this->description,
        ];
    }

    protected function duplicateMessages(): array
    {
        return ['uq_location_name' => 'That location name already exists.'];
    }

    protected function inUseMessage(): string
    {
        return 'This location cannot be deleted because plants are assigned to it.';
    }

    public function getAll(): array
    {
        $sql = 'SELECT l.location_id, l.location_name, l.description,
                       COUNT(p.plant_id) AS plant_count
                FROM locations l
                LEFT JOIN plants p ON p.location_id = l.location_id
                GROUP BY l.location_id
                ORDER BY l.location_name';
        return $this->query($sql)->fetchAll();
    }
}
