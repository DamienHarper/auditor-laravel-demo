<?php

namespace App\View\Components;

use DH\AuditorLaravel\View\ViewerHelpers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Who changed each attribute of a model last, and when (ViewerHelpers::lastChanges()). For an attribute never changed
 * since, the change is the creation (or the snapshot) of the model. Readers that may not see its audits are invited to
 * sign in.
 */
class LastChanges extends Component
{
    /**
     * @param  list<string>  $fields  attributes of the model
     */
    public function __construct(
        public ViewerHelpers $auditor,
        public Model $model,
        public array $fields,
    ) {}

    public function render(): View
    {
        $viewable = $this->auditor->isViewable($this->model);

        return view('components.last-changes', [
            'viewable' => $viewable,
            'changes' => $viewable ? $this->auditor->lastChanges($this->model, $this->fields) : [],
        ]);
    }
}
