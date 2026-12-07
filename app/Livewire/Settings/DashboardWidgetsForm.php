<?php

namespace App\Livewire\Settings;

use App\Models\DashboardWidgetSetting;
use App\Support\DashboardWidgets;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app')]
class DashboardWidgetsForm extends Component
{
    public array $grid = [];

    public function mount()
    {
        $this->loadGrid();
    }

    protected function loadGrid()
    {
        $widgets = DashboardWidgets::all();
        $roles = Role::where('name', '!=', 'Super Admin')->orderBy('name')->get();

        $existing = DashboardWidgetSetting::all()
            ->groupBy('role_id')
            ->map(fn ($rows) => $rows->pluck('is_visible', 'widget_key'));

        $grid = [];

        foreach ($widgets as $widgetKey => $widgetMeta) {
            foreach ($roles as $role) {
                $grid[$widgetKey][$role->id] = $existing[$role->id][$widgetKey] ?? true;
            }
        }

        $this->grid = $grid;
    }

    public function getWidgetsProperty()
    {
        return DashboardWidgets::all();
    }

    public function getRolesProperty()
    {
        return Role::where('name', '!=', 'Super Admin')->orderBy('name')->get();
    }

    public function save()
    {
        foreach ($this->grid as $widgetKey => $roleValues) {
            foreach ($roleValues as $roleId => $isVisible) {
                DashboardWidgetSetting::updateOrCreate(
                    ['role_id' => $roleId, 'widget_key' => $widgetKey],
                    ['is_visible' => (bool) $isVisible]
                );
            }
        }

        $this->dispatch('toast', message: 'Dashboard widget settings saved.');
    }

    public function render()
    {
        return view('livewire.settings.dashboard-widgets-form');
    }
}