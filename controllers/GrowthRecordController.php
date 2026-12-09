<?php

class GrowthRecordController extends CrudController
{
    protected function createModel(): BaseModel { return new GrowthRecord(); }
    protected function pageName(): string       { return 'growth_record'; }
    protected function label(): string          { return 'Growth record'; }

    protected function formData(): array
    {
        return ['plantList' => (new Plant())->getOptions()];
    }

    // OVERRIDING: save who recorded the measurement (from the login session).
    protected function beforeCreate(BaseModel $model): void
    {
        if ($model instanceof GrowthRecord) {
            $model->setRecordedBy($_SESSION['user_id']);
        }
    }
}
