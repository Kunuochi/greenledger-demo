<?php

class SpeciesController extends CrudController
{
    protected function createModel(): BaseModel { return new Species(); }
    protected function pageName(): string       { return 'species'; }
    protected function label(): string          { return 'Species'; }

    protected function formData(): array
    {
        return ['categoryList' => (new Species())->getCategories()];
    }
}
