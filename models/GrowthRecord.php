<?php

// GrowthRecord model: plant measurements for growth monitoring.
class GrowthRecord extends BaseModel
{
    protected string $table      = 'growth_records';
    protected string $primaryKey = 'growth_id';

    private int    $plantId        = 0;
    private int    $recordedBy     = 0;
    private string $measuredOn     = '';
    private string $heightCm       = '';
    private string $stemDiameterCm = '';
    private string $remarks        = '';

    public function getPlantId(): int           { return $this->plantId; }
    public function getRecordedBy(): int        { return $this->recordedBy; }
    public function getMeasuredOn(): string     { return $this->measuredOn; }
    public function getHeightCm(): string       { return $this->heightCm; }
    public function getStemDiameterCm(): string { return $this->stemDiameterCm; }
    public function getRemarks(): string        { return $this->remarks; }

    public function setPlantId(mixed $v): void        { $this->plantId = $this->toId($v); }
    public function setRecordedBy(mixed $v): void     { $this->recordedBy = $this->toId($v); }
    public function setMeasuredOn(mixed $v): void     { $this->measuredOn = $this->clean($v); }
    public function setHeightCm(mixed $v): void       { $this->heightCm = $this->clean($v); }
    public function setStemDiameterCm(mixed $v): void { $this->stemDiameterCm = $this->clean($v); }
    public function setRemarks(mixed $v): void        { $this->remarks = $this->clean($v); }

    // recorded_by is NOT read from the form. The system sets it from the login.
    public function fill(array $input): void
    {
        $this->setPlantId($input['plant_id'] ?? '');
        $this->setMeasuredOn($input['measured_on'] ?? '');
        $this->setHeightCm($input['height_cm'] ?? '');
        $this->setStemDiameterCm($input['stem_diameter_cm'] ?? '');
        $this->setRemarks($input['remarks'] ?? '');
    }

    // OVERRIDING: also keep the original recorder when editing.
    public function load(int $id): bool
    {
        $row = $this->find($id);
        if ($row === null) {
            return false;
        }
        $this->fill($row);
        $this->setRecordedBy($row['recorded_by']);
        $this->setId($id);
        return true;
    }

    public function validate(): array
    {
        $errors = [];

        $plant = $this->plantId ? (new Plant())->find($this->plantId) : null;
        if ($plant === null) {
            $errors[] = 'Please select a plant.';
        }
        if ($this->recordedBy === 0) {
            $errors[] = 'The recorder is missing. Please log in again.';
        }
        if (!$this->isDate($this->measuredOn)) {
            $errors[] = 'Please enter a valid measurement date.';
        } elseif ($this->measuredOn > date('Y-m-d')) {
            $errors[] = 'Measurement date cannot be in the future.';
        } elseif ($plant && $this->measuredOn < $plant['date_planted']) {
            $errors[] = 'Measurement date cannot be earlier than the date planted.';
        }
        if (!$this->isMeasurement($this->heightCm, 5)) {
            $errors[] = 'Height must be above 0, at most 99999.99 cm, with up to 2 decimals.';
        }
        if ($this->stemDiameterCm !== '' && !$this->isMeasurement($this->stemDiameterCm, 4)) {
            $errors[] = 'Stem diameter must be above 0, at most 9999.99 cm, with up to 2 decimals.';
        }
        $this->checkText($errors, $this->remarks, 'Remarks', 255, false);

        return $errors;
    }

    protected function toRow(): array
    {
        return [
            'plant_id'         => $this->plantId,
            'recorded_by'      => $this->recordedBy,
            'measured_on'      => $this->measuredOn,
            'height_cm'        => $this->heightCm,
            'stem_diameter_cm' => $this->stemDiameterCm === '' ? null : $this->stemDiameterCm,
            'remarks'          => $this->remarks === '' ? null : $this->remarks,
        ];
    }

    protected function duplicateMessages(): array
    {
        return ['uq_one_reading_per_day' =>
            'This plant already has a measurement on that date. Edit that record instead.'];
    }

    public function getAll(): array
    {
        $sql = 'SELECT g.growth_id, g.measured_on, g.height_cm, g.stem_diameter_cm, g.remarks,
                       p.tag_code, s.common_name, u.full_name AS recorder_name
                FROM growth_records g
                JOIN plants p  ON p.plant_id   = g.plant_id
                JOIN species s ON s.species_id = p.species_id
                JOIN users u   ON u.user_id    = g.recorded_by
                ORDER BY g.measured_on DESC, p.tag_code';
        return $this->query($sql)->fetchAll();
    }

    // All readings of one plant, oldest first (for the line chart).
    public function getSeries(int $plantId): array
    {
        $sql = 'SELECT measured_on, height_cm, stem_diameter_cm
                FROM growth_records WHERE plant_id = :plant_id ORDER BY measured_on';
        return $this->query($sql, ['plant_id' => $plantId])->fetchAll();
    }

    // The most recently entered readings across the whole campus.
    public function getRecentEntries(int $limit = 5): array
    {
        $sql = "SELECT g.plant_id, p.tag_code, s.common_name, g.measured_on, g.height_cm,
                       u.full_name AS recorder_name,
                       TO_CHAR(g.created_at, 'YYYY-MM-DD HH24:MI') AS entered_at
                FROM growth_records g
                JOIN plants p  ON p.plant_id   = g.plant_id
                JOIN species s ON s.species_id = p.species_id
                JOIN users u   ON u.user_id    = g.recorded_by
                ORDER BY g.created_at DESC, g.growth_id DESC
                LIMIT " . max(1, $limit);
        return $this->query($sql)->fetchAll();
    }
}
