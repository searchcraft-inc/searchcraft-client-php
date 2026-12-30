<?php

declare(strict_types=1);

namespace Searchcraft\Api;

use Searchcraft\Exception\SearchcraftException;
use Searchcraft\Validators;

/**
 * Class for interacting with the Searchcraft search endpoints.
 */
class Search extends Base
{
    /**
     * Query modes accepted for string queries.
     *
     * Anything else supplied as `mode` falls back to `fuzzy`.
     *
     * @var string[]
     */
    private const QUERY_MODES = ['fuzzy', 'exact', 'dynamic', 'semantic'];

    /**
     * Occur modes accepted for string queries.
     *
     * @var string[]
     */
    private const OCCUR_MODES = ['should', 'must', 'mustnot'];

    /**
     * Option keys consumed while building the payload rather than copied to
     * the top level of the request verbatim.
     *
     * @var string[]
     */
    private const RESERVED_OPTIONS = [
        'limit',
        'offset',
        'order_by',
        'sort',
        'mode',
        'fields',
        'occur',
    ];

    /**
     * Perform a search query on an index.
     *
     * A string `$query` is wrapped in a single clause of the kind named by
     * `$options['mode']`. An array `$query` is forwarded to the engine
     * verbatim, which is how you reach the multi-clause and non-string query
     * kinds the engine supports: `fuzzy`, `exact`, `dynamic`, `semantic`,
     * `term` (a single unparsed term against one field) and `more-like-this`
     * (whose `ctx` is a document's internal `document_id`). Each clause in a
     * multi-clause query may carry `occur` of `should`, `must`, or
     * `mustnot`.
     *
     * The `occur` and `fields` options describe a single clause, so they
     * apply to string queries only. Supplying either alongside an array
     * query raises a {@see SearchcraftException} rather than being dropped —
     * set them inside the clause itself in that case.
     *
     * Needs a read key. A `semantic` clause (Searchcraft Engine 0.12.0 and
     * later) carries natural language in `ctx` rather than query syntax and
     * needs more:
     *   - the read key must also carry the AI add-on
     *     (`Permissions::PRESET_READ | Permissions::PRESET_AI`); a plain read
     *     key is rejected with a 401;
     *   - the index needs `ai_enabled` and an `ai` block with an
     *     `intent_detection_model`;
     *   - at most one `semantic` clause is allowed, it cannot be `mustnot`,
     *     and `offset + limit` must stay within the engine's result limit.
     * The engine enforces these (a 400 otherwise) and the client does not
     * check them. If the LLM provider fails during intent detection the
     * engine answers 502 rather than falling back to a keyword search. See
     * https://docs.searchcraft.io/api/semantic-search/
     *
     * @param string $indexName The name of the index to search
     * @param string|array $query The search query string or complex query object
     * @param array $options Search options including:
     *   - limit: Maximum number of results to return (default: 20). Values
     *     above {@see \Searchcraft\Validators::MAX_SEARCH_LIMIT} are
     *     rejected client-side.
     *   - offset: Number of results to skip (default: 0)
     *   - order_by: Field to order results by. Ordering by a field means
     *     hits come back with a null score.
     *   - sort: Sort direction "asc" or "desc" (default: "desc")
     *   - mode: "fuzzy" (default), "exact", "dynamic", or "semantic" query
     *     mode for string queries. Ignored when `$query` is an array.
     *     "semantic" was added in Searchcraft Engine 0.12.0.
     *   - occur: "should", "must", or "mustnot" for the built clause.
     *     Applies to string queries only.
     *   - fields: Restricts a string query to specific fields instead of the
     *     index's configured `search_fields`. Accepts a field name, a list
     *     of field names, or a map of field name to boost. Honoured for
     *     `fuzzy` and `term` clauses. Applies to string queries only.
     *   - minimum_number_should_match: Minimum number of optional (`should`)
     *     clauses a document must match. Added in Searchcraft Engine 0.11.0.
     *   - facets: Set to `false` to skip facet counting; the response then
     *     has no `facets` member. Defaults to `true`. Added in Searchcraft
     *     Engine 0.12.0. See
     *     https://docs.searchcraft.io/api/search/#facet-parameters
     *   - facet_depth: Set to `1` to return only the top level of facet
     *     counts, without `children`. The engine accepts no other value (a
     *     400); the client sends it unchecked. Added in Searchcraft Engine
     *     0.12.0.
     *   - time_decay_field: Datetime field used to decay relevance for older
     *     documents, overriding the index's own setting for this query.
     *   - index_weighting: Relevance weight for this index within a
     *     federation search (default: 1.0).
     *
     * Unrecognised options are forwarded to the engine unchanged.
     *
     * @return array Search results. `time_taken` on the response is in
     *               seconds. `facets` is absent when the index has no facet
     *               fields or the request set `facets` to `false`. A search
     *               with a `semantic` clause adds a `semantic` member with
     *               `original_query`, `detected_intent`, `bm25_keywords` and
     *               `intent_cached`; on such a search `count` is the number
     *               of distinct documents in the fused candidate set rather
     *               than every match in the index, and `time_taken` excludes
     *               intent detection.
     * @throws SearchcraftException
     */
    public function query(string $indexName, $query, array $options = []): array
    {
        $this->validatePagination($options);
        $params = $this->buildSearchParams($query, $options);

        return $this->request('POST', "/index/{$indexName}/search", $params);
    }

    /**
     * Perform a federated search query across multiple indices.
     *
     * Needs a read key created for this federation (with its
     * `federation_name`) that can reach every member index. A `semantic`
     * clause follows the rules described on {@see self::query}, except that
     * the federation itself, never its member indexes, needs `ai_enabled`
     * and an `ai` block with an `intent_detection_model`, and the federation
     * read key must also carry the AI add-on.
     *
     * @param string $federationName The name of the federation to search
     * @param string|array $query The search query string or complex query object
     * @param array $options Same options as {@see self::query}, including
     *                       `facets`, `facet_depth`, and `index_weighting`
     *                       to weight this search against the federation's
     *                       member indexes.
     * @return array Search results from all indices in the federation
     * @throws SearchcraftException
     */
    public function federatedQuery(string $federationName, $query, array $options = []): array
    {
        $this->validatePagination($options);
        $params = $this->buildSearchParams($query, $options);

        return $this->request('POST', "/federation/{$federationName}/search", $params);
    }

    /**
     * Request a streaming AI-generated summary for search results on an index.
     *
     * The engine streams Server-Sent Events (SSE) — an initial `metadata`
     * event with `results_count` and `cached` flags, zero or more `delta`
     * events each containing a `content` chunk of the summary text, and a
     * final `done` event. When the generator errors an `error` event is
     * emitted instead. A search with no results yields a single `delta`
     * carrying the index's empty-state message. The index must have
     * `ai_enabled: true` and an AI configuration with a configured
     * `search_summary` section.
     *
     * Needs a read key that also carries the AI add-on
     * (`Permissions::PRESET_READ | Permissions::PRESET_AI`); a plain read key
     * is rejected with a 401. A query with a `semantic` clause is rejected
     * with a 400. The request is sent with `Accept: text/event-stream`. See
     * https://docs.searchcraft.io/api/search-summaries/
     *
     * Added in Searchcraft Engine 0.10.0.
     *
     * @param string $indexName The name of the index to summarize.
     * @param string|array $query The search query string or a complex query
     *                            object. Strings are wrapped in a single
     *                            clause per `$options['mode']`; arrays are
     *                            forwarded to the engine verbatim.
     * @param array $options Same options as {@see self::query} plus any
     *                       additional payload fields. Unknown keys are
     *                       forwarded to the engine.
     * @param callable|null $onEvent Optional callback invoked for each SSE
     *                               event as it is received. Signature:
     *                               `fn(string $event, mixed $data): void`.
     * @return array List of parsed SSE events. Each event is shaped as
     *               `['event' => string, 'data' => mixed]`, where `data`
     *               is JSON-decoded when the SSE `data:` field parses as
     *               JSON and the raw string otherwise.
     * @throws SearchcraftException When pagination is invalid, on network
     *                              failure, or on an HTTP status >= 400.
     */
    public function searchSummary(
        string $indexName,
        $query,
        array $options = [],
        ?callable $onEvent = null
    ): array {
        $this->validatePagination($options);
        $params = $this->buildSearchParams($query, $options);

        return $this->streamRequest(
            'POST',
            "/index/{$indexName}/search/summary",
            $params,
            $onEvent
        );
    }

    /**
     * Request a streaming AI-generated summary of a federated search.
     *
     * Summarizes the merged results of a search across the federation's
     * member indexes. The request body, the SSE events, and the return value
     * are the same as {@see self::searchSummary}; a search with no results
     * yields a single `delta` carrying the federation's empty-state message.
     *
     * The federation itself, never its member indexes, must have
     * `ai_enabled: true` and an `ai` configuration with a `search_summary`
     * section; otherwise the engine answers 400. Needs a read key created
     * for this federation (with its `federation_name`) that can reach every
     * member index and also carries the AI add-on
     * (`Permissions::PRESET_READ | Permissions::PRESET_AI`); a plain
     * federation read key is rejected with a 401. A query with a `semantic`
     * clause is rejected with a 400. The request is sent with
     * `Accept: text/event-stream`. See
     * https://docs.searchcraft.io/api/search-summaries/#federation-search-summary-endpoint
     *
     * Added in Searchcraft Engine 0.12.0.
     *
     * @param string $federationName The name of the federation to summarize.
     * @param string|array $query The search query string or a complex query
     *                            object, as for {@see self::federatedQuery}.
     * @param array $options Same options as {@see self::federatedQuery}.
     *                       Unknown keys are forwarded to the engine.
     * @param callable|null $onEvent Optional callback invoked for each SSE
     *                               event as it is received. Signature:
     *                               `fn(string $event, mixed $data): void`.
     * @return array List of parsed SSE events, shaped as for
     *               {@see self::searchSummary}.
     * @throws SearchcraftException When pagination is invalid, on network
     *                              failure, or on an HTTP status >= 400.
     */
    public function federatedSearchSummary(
        string $federationName,
        $query,
        array $options = [],
        ?callable $onEvent = null
    ): array {
        $this->validatePagination($options);
        $params = $this->buildSearchParams($query, $options);

        return $this->streamRequest(
            'POST',
            "/federation/{$federationName}/search/summary",
            $params,
            $onEvent
        );
    }

    /**
     * Validate pagination options (limit and offset) when supplied.
     *
     * @param array $options The caller-supplied search options array. Only
     *                       the `limit` and `offset` keys are inspected;
     *                       other keys are ignored.
     * @return void
     * @throws SearchcraftException When `limit` or `offset` is present but
     *                              fails its corresponding validator.
     */
    private function validatePagination(array $options): void
    {
        if (isset($options['limit'])) {
            Validators::validateLimit($options['limit']);
        }

        if (isset($options['offset'])) {
            Validators::validateOffset($options['offset']);
        }
    }

    /**
     * Build search parameters from query and options
     *
     * @param string|array $query The search query
     * @param array $options Additional search options
     * @return array The formatted search parameters
     * @throws SearchcraftException When a clause-level option is supplied
     *                              alongside an array query, where it cannot
     *                              be applied.
     */
    private function buildSearchParams($query, array $options = []): array
    {
        $params = [];

        // Handle query parameter
        if (is_string($query)) {
            // Get query mode - fuzzy (default), exact, dynamic, or semantic
            $mode = isset($options['mode']) && in_array($options['mode'], self::QUERY_MODES, true)
                ? $options['mode']
                : 'fuzzy';

            $clause = ['ctx' => $query];

            // `fields` belongs inside the query clause, not at the top level
            // of the request.
            if (isset($options['fields'])) {
                $clause['fields'] = $options['fields'];
            }

            $params['query'] = [
                $mode => $clause
            ];

            // `occur` sits beside the mode key inside the query object, not
            // at the top level of the request.
            if (isset($options['occur'])) {
                if (!in_array($options['occur'], self::OCCUR_MODES, true)) {
                    throw new SearchcraftException(
                        'occur must be one of: ' . implode(', ', self::OCCUR_MODES)
                    );
                }

                $params['query']['occur'] = $options['occur'];
            }
        } elseif (is_array($query)) {
            // An array query is forwarded verbatim, so clause-level options
            // have nowhere to go — they belong inside the clauses themselves.
            foreach (['fields', 'occur'] as $clauseOption) {
                if (isset($options[$clauseOption])) {
                    throw new SearchcraftException(
                        "The '{$clauseOption}' option applies to string queries only; "
                        . "set it inside the query clause when passing an array query"
                    );
                }
            }

            // Complex query object - pass as is
            $params['query'] = $query;
        }

        // Add pagination, sorting and other options
        if (isset($options['limit'])) {
            $params['limit'] = $options['limit'];
        }

        if (isset($options['offset'])) {
            $params['offset'] = $options['offset'];
        }

        if (isset($options['order_by'])) {
            $params['order_by'] = $options['order_by'];
        }

        if (isset($options['sort'])) {
            $params['sort'] = $options['sort'];
        }

        // Add any other options directly to the params
        foreach ($options as $key => $value) {
            if (!in_array($key, self::RESERVED_OPTIONS, true)) {
                $params[$key] = $value;
            }
        }

        return $params;
    }
}
