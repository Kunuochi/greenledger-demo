<?php

// CrudController contains the Create, Read, Update and Delete flow.
// Each module's controller INHERITS it and only describes what is different.
abstract class CrudController extends BaseController
{
    // ----- Each child class answers these (POLYMORPHISM) -----
    abstract protected function createModel(): BaseModel;
    abstract protected function pageName(): string;   // e.g. "plant"
    abstract protected function label(): string;      // e.g. "Plant"

    // Extra data for drop-down boxes. Children override when needed.
    protected function formData(): array
    {
        return [];
    }

    // Runs before a NEW record is saved. Children override when needed.
    protected function beforeCreate(BaseModel $model): void
    {
    }

    protected function activityDescription(string $eventType, ?int $id, array $input = []): string
    {
        $verbs = ['create' => 'Created', 'update' => 'Updated', 'delete' => 'Deleted'];
        $description = ($verbs[$eventType] ?? 'Changed') . ' ' . $this->label();
        return $id === null ? $description : $description . " #$id";
    }

    // READ: list page with the "add" form.
    public function index(): void
    {
        $this->showList();
    }

    // CREATE
    public function store(): void
    {
        $this->requireValidPost($this->pageName());

        $model = $this->createModel();
        $model->fill($_POST);
        $this->beforeCreate($model);
        $errors = $this->saveWithActivity($model, 'create', $_POST);

        if ($errors) {
            $this->showList($errors, $_POST);   // keep what the user typed
            return;
        }
        $this->setFlash('success', $this->label() . ' added successfully.');
        $this->redirect($this->pageName());
    }

    // Shows the edit form.
    public function edit(): void
    {
        $id     = $this->readId($_GET['id'] ?? null);
        $record = $id ? $this->createModel()->find($id) : null;

        if ($record === null) {
            $this->notFound();
        }
        $this->showEdit($id, $record);
    }

    // UPDATE
    public function update(): void
    {
        $this->requireValidPost($this->pageName());

        $id    = $this->readId($_POST['id'] ?? null);
        $model = $this->createModel();

        if (!$id || !$model->load($id)) {
            $this->notFound();
        }
        $model->fill($_POST);
        $errors = $this->saveWithActivity($model, 'update', $_POST);

        if ($errors) {
            $this->showEdit($id, $_POST, $errors);
            return;
        }
        $this->setFlash('success', $this->label() . ' updated successfully.');
        $this->redirect($this->pageName());
    }

    // DELETE (the confirmation is shown by JavaScript before submitting)
    public function destroy(): void
    {
        $this->requireValidPost($this->pageName());

        $id    = $this->readId($_POST['id'] ?? null);
        $model = $this->createModel();

        if (!$id || $model->find($id) === null) {
            $this->notFound();
        }
        $errors = $this->deleteWithActivity($model, $id);

        if ($errors) {
            $this->setFlash('danger', $errors[0]);
        } else {
            $this->setFlash('success', $this->label() . ' deleted successfully.');
        }
        $this->redirect($this->pageName());
    }

    private function saveWithActivity(BaseModel $model, string $eventType, array $input): array
    {
        if (($_SESSION['role'] ?? '') !== 'user') {
            return $model->save();
        }

        $connection = (new Database())->connect();
        $connection->beginTransaction();
        try {
            $errors = $model->save();
            if ($errors) {
                $connection->rollBack();
                return $errors;
            }

            $id = $model->getId();
            $this->recordStaffActivity(
                $eventType,
                $this->pageName(),
                $id,
                $this->activityDescription($eventType, $id, $input)
            );
            $connection->commit();
            return [];
        } catch (Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    private function deleteWithActivity(BaseModel $model, int $id): array
    {
        if (($_SESSION['role'] ?? '') !== 'user') {
            return $model->delete($id);
        }

        $connection = (new Database())->connect();
        $connection->beginTransaction();
        try {
            $errors = $model->delete($id);
            if ($errors) {
                $connection->rollBack();
                return $errors;
            }

            $this->recordStaffActivity(
                'delete',
                $this->pageName(),
                $id,
                $this->activityDescription('delete', $id)
            );
            $connection->commit();
            return [];
        } catch (Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    private function showList(array $errors = [], array $values = []): void
    {
        $this->render($this->pageName() . '_view', $this->formData() + [
            'records' => $this->createModel()->getAll(),
            'errors'  => $errors,
            'values'  => $values,
        ]);
    }

    private function showEdit(int $id, array $values, array $errors = []): void
    {
        $this->render('edit_' . $this->pageName() . '_view', $this->formData() + [
            'id'     => $id,
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    private function notFound(): void
    {
        $this->setFlash('danger', $this->label() . ' record was not found.');
        $this->redirect($this->pageName());
    }
}
