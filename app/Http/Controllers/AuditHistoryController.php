<?php

namespace App\Http\Controllers;

use DH\Auditor\Exception\InvalidArgumentException;
use DH\Auditor\History\HistoryGrouper;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\Reader;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\RootQuery;
use DH\AuditorLaravel\Viewer\HistoryRows;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * A journal of the whole blog built in the application: one line per action (a transaction, whatever the tables it
 * wrote to), most recent first, told as a phrase with the rows of the viewer.
 */
class AuditHistoryController extends Controller
{
    private const int PAGE_SIZE = 25;

    public function __invoke(Request $request, Reader $reader, HistoryRows $historyRows): View
    {
        // the models whose audits the user may read, by short name ("Post")
        $models = collect($reader->getReadableEntities())->keyBy(fn (string $class): string => class_basename($class));
        $model = $request->string('model')->toString();
        $selected = $models->has($model) ? [$models->get($model)] : $models->values()->all();

        // the audit tables merged into one history, read by whole transactions with an opaque cursor (keyset
        // pagination: a page never shifts while entries are written)
        $query = new RootQuery('', '', array_map(fn (string $class): array => [
            'entity' => $class,
            'query' => $reader->createQuery($class, ['page' => null, 'page_size' => null]),
        ], $selected));
        $after = $request->string('after')->toString();
        try {
            $page = $query->fetchTransactions(self::PAGE_SIZE, $after === '' ? null : $after);
        } catch (InvalidArgumentException) {
            abort(400, 'Invalid cursor.');
        }

        return view('audit-history', [
            'rows' => $historyRows->build(HistoryGrouper::byTransaction($page->entries)),
            'models' => $models->keys()->all(),
            'model' => $models->has($model) ? $model : null,
            'exportEntity' => $models->has($model) ? str_replace('\\', '-', $models->get($model)) : null,
            'olderCursor' => $page->hasMore ? $page->lastCursor : null,
            'isFirstPage' => $after === '',
            'details' => Gate::allows('viewAuditDetails'),
        ]);
    }
}
