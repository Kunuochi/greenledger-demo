<?php

// Dashboard and real-time growth monitoring.
class DashboardController extends BaseController
{
    public function index(): void
    {
        $growth = new GrowthRecord();
        $recent = $growth->getRecentEntries(1);
        $staffActivity = ($_SESSION['role'] ?? '') === 'admin'
            ? (new Maintenance())->getStaffActivity()
            : [];
        $staffEvents = ($_SESSION['role'] ?? '') === 'admin'
            ? (new StaffActivity())->getRecent()
            : [];
        $studentLogins = ($_SESSION['role'] ?? '') === 'admin'
            ? (new StaffActivity())->getStudentLogins()
            : [];

        $this->render('dashboard_view', [
            'plantList'       => (new Plant())->getOptions(),
            // Start the chart with the plant that was measured most recently.
            'selectedPlantId' => $recent[0]['plant_id'] ?? 0,
            'staffActivity'   => $staffActivity,
            'staffEvents'     => $staffEvents,
            'studentLogins'   => $studentLogins,
        ]);
    }

    // Sends the latest data as JSON. JavaScript requests it every few seconds.
    public function live(): void
    {
        $plantId = $this->readId($_GET['plant_id'] ?? null);
        $growth  = new GrowthRecord();

        $data = [
            'summary' => (new Plant())->getSummary() + (new Maintenance())->getSummary(),
            'series'  => $plantId ? $growth->getSeries($plantId) : [],
            'recent'  => $growth->getRecentEntries(5),
            'time'    => date('h:i:s A'),
        ];
        if (($_SESSION['role'] ?? '') === 'admin') {
            $data['staffEvents'] = (new StaffActivity())->getRecent();
        }

        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        echo json_encode($data);
    }
}
