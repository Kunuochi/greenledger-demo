<?php

class PlantController extends CrudController
{
    protected function createModel(): BaseModel { return new Plant(); }
    protected function pageName(): string       { return 'plant'; }
    protected function label(): string          { return 'Plant'; }

    protected function formData(): array
    {
        return [
            'speciesList'  => (new Species())->getAll(),
            'locationList' => (new Location())->getAll(),
            'categoryList' => (new Species())->getCategories(),
            'statusList'   => Plant::STATUSES,
        ];
    }
}
