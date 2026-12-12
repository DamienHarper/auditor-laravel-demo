<?php

namespace App\View\Components;

use DH\AuditorLaravel\View\ViewerHelpers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The history of a model told as phrases (<x-auditor::history>), with the technical details for administrators, or an
 * invitation to sign in for the readers that may not see its audits.
 */
class AuditHistory extends Component
{
    public function __construct(
        public ViewerHelpers $auditor,
        public Model $model,
        public string $title,
        public ?int $limit = null,
    ) {}

    public function render(): View
    {
        return view('components.audit-history', [
            'viewable' => $this->auditor->isViewable($this->model),
        ]);
    }
}
