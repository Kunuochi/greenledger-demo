<?php

// Species model: kinds of plants and their category.
class Species extends BaseModel
{
    protected string $table      = 'species';
    protected string $primaryKey = 'species_id';

    private int    $categoryId     = 0;
    private string $commonName     = '';
    private string $scientificName = '';

    public function getCategoryId(): int        { return $this->categoryId; }
    public function getCommonName(): string     { return $this->commonName; }
    public function getScientificName(): string { return $this->scientificName; }

    public function setCategoryId(mixed $v): void     { $this->categoryId = $this->toId($v); }
    public function setCommonName(mixed $v): void     { $this->commonName = $this->clean($v); }
    public function setScientificName(mixed $v): void { $this->scientificName = $this->clean($v); }

    public function fill(array $input): void
    {
        $this->setCategoryId($input['category_id'] ?? '');
        $this->setCommonName($input['common_name'] ?? '');
        $this->setScientificName($input['scientific_name'] ?? '');
    }

    public function validate(): array
    {
        $errors = [];
        if ($this->categoryId === 0) {
            $errors[] = 'Please select a category.';
        }
        $this->checkText($errors, $this->commonName, 'Common name', 100);
        $this->checkText($errors, $this->scientificName, 'Scientific name', 150);
        return $errors;
    }

    protected function toRow(): array
    {
        return [
            'category_id'     => $this->categoryId,
            'common_name'     => $this->commonName,
            'scientific_name' => $this->scientificName,
        ];
    }

    protected function duplicateMessages(): array
    {
        return ['uq_scientific_name' => 'That scientific name is already registered.'];
    }

    protected function inUseMessage(): string
    {
        return 'This species cannot be deleted because plants in the inventory use it.';
    }

    public function getAll(): array
    {
        $sql = 'SELECT s.species_id, s.common_name, s.scientific_name, c.category_name,
                       COUNT(p.plant_id) AS plant_count
                FROM species s
                JOIN categories c ON c.category_id = s.category_id
                LEFT JOIN plants p ON p.species_id = s.species_id
                GROUP BY s.species_id, c.category_name
                ORDER BY s.common_name';
        return $this->query($sql)->fetchAll();
    }

    public function getCategories(): array
    {
        return $this->query('SELECT * FROM categories ORDER BY category_name')->fetchAll();
    }
}
