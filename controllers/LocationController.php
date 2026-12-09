<?php

class LocationController extends CrudController
{
    protected function createModel(): BaseModel { return new Location(); }
    protected function pageName(): string       { return 'location'; }
    protected function label(): string          { return 'Location'; }
}
