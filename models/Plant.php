<?php

// Plant model: the campus tree and plant inventory.
class Plant extends BaseModel
{
    public const STATUSES = ['Healthy', 'Needs Attention', 'Diseased', 'Removed'];

    protected string $table      = 'plants';
    protected string $primaryKey = 'plant_id';

    private string $tagCode      = '';
    private int    $speciesId    = 0;
    private int    $locationId   = 0;
    private string $datePlanted  = '';
    private string $healthStatus = '';
    private string $remarks      = '';

    // ----- Getters -----
    public function getTagCode(): string      { return $this->tagCode; }
    public function getSpeciesId(): int       { return $this->speciesId; }
    public function getLocationId(): int      { return $this->locationId; }
    public function getDatePlanted(): string  { return $this->datePlanted; }
    public function getHealthStatus(): string { return $this->healthStatus; }
    public function getRemarks(): string      { return $this->remarks; }

    // ----- Setters -----
    public function setTagCode(mixed $v): void      { $this->tagCode = strtoupper($this->clean($v)); }
    public function setSpeciesId(mixed $v): void    { $this->speciesId = $this->toId($v); }
    public function setLocationId(mixed $v): void   { $this->locationId = $this->toId($v); }
    public function setDatePlanted(mixed $v): void  { $this->datePlanted = $this->clean($v); }
    public function setHealthStatus(mixed $v): void { $this->healthStatus = $this->clean($v); }
    public function setRemarks(mixed $v): void      { $this->remarks = $this->clean($v); }

    public function fill(array $input): void
    {
        $this->setTagCode($input['tag_code'] ?? '');
        $this->setSpeciesId($input['species_id'] ?? '');
        $this->setLocationId($input['location_id'] ?? '');
        $this->setDatePlanted($input['date_planted'] ?? '');
        $this->setHealthStatus($input['health_status'] ?? '');
        $this->setRemarks($input['remarks'] ?? '');
    }

    public function validate(): array
    {
        $errors = [];

        if (!preg_match('/^GL-[0-9]{4}$/D', $this->tagCode)) {
            $errors[] = 'Tag code must look like GL-0001.';
        }
        if ($this->speciesId === 0) {
            $errors[] = 'Please select a species.';
        }
        if ($this->locationId === 0) {
            $errors[] = 'Please select a location.';
        }
        if (!$this->isDate($this->datePlanted)) {
            $errors[] = 'Please enter a valid date planted.';
        } elseif ($this->datePlanted > date('Y-m-d')) {
            $errors[] = 'Date planted cannot be in the future.';
        } elseif ($this->getId() !== null) {
            // When editing: the planting date cannot be later than its history.
            $first = $this->getFirstActivityDate($this->getId());
            if ($first !== null && $this->datePlanted > $first) {
                $errors[] = "Date planted cannot be later than $first, "
                          . 'the date of the earliest record for this plant.';
            }
        }
        if (!in_array($this->healthStatus, self::STATUSES, true)) {
            $errors[] = 'Please select a valid health status.';
        }
        $this->checkText($errors, $this->remarks, 'Remarks', 255, false);

        return $errors;
    }

    protected function toRow(): array
    {
        return [
            'tag_code'      => $this->tagCode,
            'species_id'    => $this->speciesId,
            'location_id'   => $this->locationId,
            'date_planted'  => $this->datePlanted,
            'health_status' => $this->healthStatus,
            'remarks'       => $this->remarks === '' ? null : $this->remarks,
        ];
    }

    protected function duplicateMessages(): array
    {
        return ['plants_tag_code_key' => 'That tag code is already used by another plant.'];
    }

    protected function inUseMessage(): string
    {
        return 'This plant has maintenance or growth records, so it cannot be deleted. '
             . 'Edit it and set the status to "Removed" to keep its history, '
             . 'or delete its records first.';
    }

    // Uses the plant_overview database view (JOINs + latest height).
    public function getAll(): array
    {
        return $this->query('SELECT * FROM plant_overview ORDER BY tag_code')->fetchAll();
    }

    // Short list used in drop-down boxes.
    public function getOptions(): array
    {
        $sql = 'SELECT plant_id, tag_code, common_name, date_planted
                FROM plant_overview ORDER BY tag_code';
        return $this->query($sql)->fetchAll();
    }

    // Totals shown on the dashboard.
    public function getSummary(): array
    {
        $sql = "SELECT
                  COUNT(*) FILTER (WHERE health_status <> 'Removed') AS total_plants,
                  COUNT(*) FILTER (WHERE health_status IN ('Needs Attention', 'Diseased'))
                      AS plants_needing_attention
                FROM plants";
        return $this->query($sql)->fetch();
    }

    private function getFirstActivityDate(int $plantId): ?string
    {
        $sql = 'SELECT LEAST(
                  (SELECT MIN(measured_on)    FROM growth_records      WHERE plant_id = :a),
                  (SELECT MIN(scheduled_date) FROM maintenance_records WHERE plant_id = :b),
                  (SELECT MIN(completed_date) FROM maintenance_records WHERE plant_id = :c)
                )';
        $date = $this->query($sql, ['a' => $plantId, 'b' => $plantId, 'c' => $plantId])->fetchColumn();
        return $date ?: null;
    }
}
