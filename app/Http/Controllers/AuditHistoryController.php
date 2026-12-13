<?php

namespace App\Http\Controllers;

use App\Audit\JournalFilters;
use DH\Auditor\Auditor;
use DH\Auditor\History\HistoryGrouper;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\Reader;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\RootQuery;
use DH\AuditorLaravel\Viewer\HistoryRows;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * A journal of the whole blog built in the application: one line per action (a transaction, whatever the tables it
 * wrote to), most recent first, told as a phrase with the rows of the viewer, narrowed by the filters of auditor 5.2
 * (JournalFilters), and the counts of the last 30 days on the same filters.
 */
class AuditHistoryController extends Controller
{
    private const int PAGE_SIZE = 25;

    public function __invoke(Request $request, Reader $reader, HistoryRows $historyRows, Auditor $auditor): View
    {
        // the models whose audits the user may read, keyed as in the URLs of the viewer ("App-Models-Post")
        $models = collect($reader->getReadableEntities())->keyBy(fn (string $class): string => str_replace('\\', '-', $class));
        // getString(): a parameter that is not a string is a bad request (400)
        $model = $request->query->getString('model');
        $selected = $models->has($model) ? [$models->get($model)] : $models->values()->all();
        $filters = JournalFilters::fromQuery($request->query);

        // the audit tables merged into one history, read by whole transactions with an opaque cursor (keyset
        // pagination: a page never shifts while entries are written)
        $after = $request->query->getString('after');
        // days as the audit stores them, in the timezone of the auditor
        $today = new \DateTimeImmutable('today', new \DateTimeZone($auditor->getConfiguration()->timezone));
        $query = new RootQuery('', '', array_map(fn (string $class): array => [
            'entity' => $class,
            'query' => $reader->createQuery($class, ['page' => null, 'page_size' => null, ...$filters->queryOptions()]),
        ], $selected));
        foreach ($filters->filters() as $filter) {
            $query->addFilter($filter);
        }
        abort_if($after !== '' && ! RootQuery::isCursor($after), 400, 'Invalid cursor.');
        $page = $query->fetchTransactions(self::PAGE_SIZE, $after === '' ? null : $after);

        // the same filters, through the core read contract: the activity of the last 30 days, on the first page only
        // (the next pages would count the same actions again)
        $count = $byDay = null;
        if ($after === '' && $selected !== []) {
            $criteria = $filters->criteria($selected, $today->modify('-29 days'));
            $count = $reader->count($criteria);
            $byDay = $reader->countActionsByDay($criteria);
        }

        return view('audit-history', [
            'rows' => $historyRows->build(HistoryGrouper::byTransaction($page->entries)),
            'models' => $models->map(fn (string $class): string => class_basename($class))->all(),
            'model' => $models->has($model) ? $model : null,
            'filters' => $filters,
            'kept' => [...$filters->toQuery(), ...($models->has($model) ? ['model' => $model] : [])],
            'olderCursor' => $page->hasMore ? $page->lastCursor : null,
            'isFirstPage' => $after === '',
            'details' => Gate::allows('viewAuditDetails'),
            'count' => $count,
            'days' => $byDay === null ? null : self::days($byDay, $today),
        ]);
    }

    /**
     * The actions of each of the last 30 days, days without action included, oldest first.
     *
     * @param  array<string, int>  $byDay
     * @return array<string, int>
     */
    private static function days(array $byDay, \DateTimeImmutable $today): array
    {
        $days = [];
        for ($day = $today->modify('-29 days'); $day <= $today; $day = $day->modify('+1 day')) {
            $days[$day->format('Y-m-d')] = $byDay[$day->format('Y-m-d')] ?? 0;
        }

        return $days;
    }
}
