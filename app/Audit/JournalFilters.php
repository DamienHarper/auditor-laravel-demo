<?php

namespace App\Audit;

use DH\Auditor\Exception\InvalidArgumentException;
use DH\Auditor\History\BlameOrigin;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\Filter\FieldValueFilter;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\Filter\FilterInterface;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\Filter\ImpersonatorFilter;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\Filter\JsonFilter;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\Filter\NullFilter;
use DH\Auditor\Provider\Eloquent\Persistence\Reader\Query;
use DH\Auditor\Reader\EntryCriteria;
use DH\Auditor\Reader\FieldValue;
use Symfony\Component\HttpFoundation\InputBag;

/**
 * The filters of /history on what an entry records (auditor 5.2): how the change was made (origin), by whom (a guest,
 * someone acting as another user), to which value, from which page (the route name of its extra data).
 *
 * The same filters narrow the journal (filters of the Eloquent reader on the merged audit tables) and its counts
 * (EntryCriteria of the core read contract, AuditStatisticsInterface).
 */
final readonly class JournalFilters
{
    /**
     * Blame origins, as BlameOrigin values, and their labels. A queued job of auditor-laravel is a "system" change:
     * the core only tells the "messenger" context of Symfony, which a Laravel application never records.
     *
     * @var array<string, string>
     */
    public const array ORIGINS = [
        'http' => 'Signed-in users on the web',
        'console' => 'Commands',
        'agent' => 'AI agents',
        'system' => 'Everything else (guests, queued jobs)',
    ];

    /** @var array<string, string> */
    public const array WHO = ['anonymous' => 'Nobody signed in', 'impersonated' => 'Someone acting as another user'];

    private function __construct(
        public ?string $origin = null,
        public ?string $who = null,
        public ?string $field = null,
        public ?string $value = null,
        public ?string $route = null,
    ) {}

    /**
     * Aborts with a 400 on a value the form cannot send, or a field name the filters refuse.
     */
    public static function fromQuery(InputBag $query): self
    {
        // getString(): a parameter that is not a string is a bad request (400); blank means not set, a value is
        // searched as typed (the spaces of a stored text included)
        $read = static fn (string $name, bool $trim = true): ?string => trim($value = $query->getString($name)) === '' ? null : ($trim ? trim($value) : $value);
        $filters = new self($read('origin'), $read('who'), $read('field'), $read('value', false), $read('route'));

        abort_if($filters->origin !== null && ! isset(self::ORIGINS[$filters->origin]), 400, 'Unknown origin.');
        abort_if($filters->who !== null && ! isset(self::WHO[$filters->who]), 400, 'Unknown author filter.');
        abort_if(($filters->field === null) !== ($filters->value === null), 400, 'A value needs its field, a field its value.');
        if ($filters->field !== null && $filters->value !== null) {
            try {
                new FieldValueFilter($filters->field, $filters->value);
            } catch (InvalidArgumentException $exception) {
                abort(400, $exception->getMessage());
            }
        }

        return $filters;
    }

    /**
     * Options of Reader::createQuery().
     *
     * @return array{blame_origin?: string}
     */
    public function queryOptions(): array
    {
        return $this->origin === null ? [] : ['blame_origin' => $this->origin];
    }

    /**
     * Filters of the Eloquent reader, for every audit table of the journal.
     *
     * @return list<FilterInterface>
     */
    public function filters(): array
    {
        $filters = [];
        if ($this->who === 'anonymous') {
            $filters[] = new NullFilter(Query::USER_ID);
        }
        if ($this->who === 'impersonated') {
            $filters[] = new ImpersonatorFilter;
        }
        if ($this->field !== null && $this->value !== null) {
            $filters[] = new FieldValueFilter($this->field, $this->value);
        }
        if ($this->route !== null) {
            $filters[] = new JsonFilter('extra_data', 'route', $this->route, '=', true);
        }

        return $filters;
    }

    /**
     * The same filters, as criteria of the core read contract.
     *
     * @param  list<string>  $entities
     */
    public function criteria(array $entities, ?\DateTimeImmutable $since = null): EntryCriteria
    {
        return new EntryCriteria(
            entities: $entities,
            since: $since,
            origins: $this->origin === null ? [] : [BlameOrigin::from($this->origin)->value],
            anonymous: $this->who === 'anonymous',
            impersonated: $this->who === 'impersonated',
            fieldValues: $this->field !== null && $this->value !== null ? [new FieldValue($this->field, $this->value)] : [],
            extraData: $this->route === null ? [] : ['route' => $this->route],
        );
    }

    /**
     * The filters set, as query parameters (kept from page to page).
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter(['origin' => $this->origin, 'who' => $this->who, 'field' => $this->field, 'value' => $this->value, 'route' => $this->route], static fn (?string $value): bool => $value !== null);
    }
}
