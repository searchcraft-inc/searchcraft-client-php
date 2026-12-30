![Build faster, ship more. The next frontier in developer search tools is here. Searchcraft](./header.png)

# Searchcraft API PHP Client

A [PSR-compatible](https://www.php-fig.org/psr/) PHP client for the Searchcraft API.

[![Test Status](https://github.com/searchcraft-inc/searchcraft-client-php/actions/workflows/tests.yml/badge.svg)](https://github.com/searchcraft-inc/searchcraft-client-php/actions/workflows/tests.yml)

#### [Documentation](https://docs.searchcraft.io?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client) | [Discord](https://discord.com/invite/y3zUHkBk6e) | [FAQ](https://www.searchcraft.io/frequently-asked-questions?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client) | [Issues / Requests](https://github.com/searchcraft-inc/searchcraft-issues) | [Searchcraft Cloud](https://vektron.searchcraft.io?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client) | [Searchcraft Website](https://searchcraft.io?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client)

## Installation

```bash
composer require searchcraft/searchcraft-php
```

You will also need to install a PSR-18 compatible HTTP client, such as [Guzzle](https://github.com/guzzle/guzzle).

```bash
composer require guzzlehttp/guzzle http-interop/http-factory-guzzle:^1.0
```

## Basic Usage

### Initialize the client

The client can be initialized with different types of API keys, depending on your access requirements:

```php
use Searchcraft\Searchcraft;

// Using an admin key (manages indexes, federations and keys)
$searchcraft_full = new Searchcraft('your-admin-key');

// Using a read-only key (search and read operations only)
$searchcraft_reader = new Searchcraft('your-read-key', Searchcraft::KEY_TYPE_READ);

// Using an ingest key (document operations only)
$searchcraft_ingestion = new Searchcraft('your-ingest-key', Searchcraft::KEY_TYPE_INGEST);
```

The client sends the one key it is given on every request, so use a key that
holds the permissions for the operations you call. On Searchcraft Engine
0.12:

- Creating an index needs a super user key, one holding every permission
  (`Permissions::PRESET_SUPER_USER`, 511). An admin key (63) is not enough.
- Deleting an index needs an admin key, and so does replacing or patching an
  index with `ai` or `ai_enabled` settings.
- Replacing (`updateIndex`) or patching (`patchIndex`) an index without AI
  settings works with an ingest key.
- Semantic searches and AI summaries need a read key that also carries the AI
  add-on (`Permissions::PRESET_READ | Permissions::PRESET_AI`). A plain read
  key is rejected with a 401.
- Federation reads, searches and summaries need a read key created for that
  federation; a federation summary needs that key to carry the AI add-on too.
- Tracking measure events needs only a read key.

See [Access Keys](https://docs.searchcraft.io/api/reference/keys/?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client) for the permission
values.

By default, the client connects to `http://localhost:8000`. To use a different endpoint such as a Searchcraft Cloud cluster:

```php
// Replace with your cluster endpoint
$searchcraft = new Searchcraft(
    'your-api-key',
    Searchcraft::KEY_TYPE_ADMIN,
    'https://yourcluster.io'
);
```

### Using PSR-18 HTTP Client

The client uses [PSR-18 HTTP Client discovery](https://github.com/php-http/discovery) to find an available HTTP client. You can also provide your own:

```php
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;

$httpClient = new Client();
$requestFactory = new HttpFactory();
$streamFactory = new HttpFactory();

$searchcraft = new Searchcraft(
    'your-api-key',
    Searchcraft::KEY_TYPE_ADMIN,
    'https://api.searchcraft.io/v1',
    $httpClient,
    $requestFactory,
    $streamFactory
);
```

Searchcraft PHP Client does not include a specific HTTP client in its `require` dependencies but Guzzle is recommended. You will need to install one in order to use the Searchcraft client.

## Search Operations

Search operations require an admin key or read key.

### Basic Search

```php
// Simple search query
$results = $searchcraft->search()->query('my_index', 'search term');

// Search with additional parameters
$results = $searchcraft->search()->query('my_index', 'search term', [
    'limit' => 20,
    'offset' => 0,
    'order_by' => 'price',
    'sort' => 'asc',
    'mode' => 'fuzzy'
]);

// Fuzzy search (default)
$results = $searchcraft->search()->query('my_index', 'search term');

// Explicit fuzzy search
$results = $searchcraft->search()->query('my_index', 'search term', ['mode' => 'fuzzy']);

// Exact search
$results = $searchcraft->search()->query('my_index', 'search term', ['mode' => 'exact']);

// Dynamic search
$results = $searchcraft->search()->query('my_index', 'search term', ['mode' => 'dynamic']);

// Semantic search (Searchcraft Engine 0.12.0 and later; see below)
$results = $searchcraft->search()->query('my_index', 'tom hanks movies', ['mode' => 'semantic']);

```

`time_taken` on the response is reported in seconds. `limit` defaults to 20
and is rejected client-side above 200.

### Scoping a Search to Specific Fields

`fields` restricts a query to particular fields instead of the index's
configured `search_fields`. Pass a field name, a list of names, or a map of
name to boost. The engine honors it for `fuzzy` and `term` clauses.

```php
// Single field
$results = $searchcraft->search()->query('my_index', 'search term', [
    'fields' => 'title'
]);

// Several fields, with per-field boosts
$results = $searchcraft->search()->query('my_index', 'search term', [
    'fields' => ['title' => 2.0, 'body' => 1.0]
]);
```

### Boolean Occurrence

`occur` sets how the clause participates in matching. It is placed beside the
mode key inside the query object for you.

```php
$results = $searchcraft->search()->query('my_index', 'search term', [
    'mode'  => 'exact',
    'occur' => 'must',   // 'should' (default), 'must', or 'mustnot'
]);
```

`occur` and `fields` both describe a single clause, so they apply to string
queries only. Passing either alongside an array query throws a
`SearchcraftException` — set them inside the clause itself in that case.

### Facet Options

Searchcraft Engine 0.12.0 added two options that make facet counting cheaper
or skip it. See [Facet Parameters](https://docs.searchcraft.io/api/search/?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client#facet-parameters).

```php
// Skip facet counting; the response has no `facets` member.
$results = $searchcraft->search()->query('my_index', 'search term', [
    'limit'  => 1,
    'facets' => false,
]);

// Only the top level of facet counts, without `children`. The engine
// accepts only 1 here and answers any other value with a 400.
$results = $searchcraft->search()->query('my_index', 'search term', [
    'facet_depth' => 1,
]);
```

### Semantic Search

A `semantic` clause (Searchcraft Engine 0.12.0 and later) describes what the
user wants in natural language; the engine's intent detection model turns it
into keyword searches against the existing index. It needs:

- a read key that also carries the AI add-on
  (`Permissions::PRESET_READ | Permissions::PRESET_AI`); a plain read key is
  rejected with a 401;
- an index with `ai_enabled` and an `ai` block that sets
  `intent_detection_model` (for a federation search, the federation's own
  `ai_enabled` and `ai`).

At most one `semantic` clause is allowed per query, it cannot be `mustnot`,
and the summary endpoints reject it. The engine checks these rules (a 400
otherwise), and answers 502 if the LLM provider fails during intent
detection. See [Semantic Search](https://docs.searchcraft.io/api/semantic-search/?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client).

```php
// A string query with mode 'semantic' becomes a single semantic clause.
$results = $searchcraft->search()->query('movies', 'tom hanks movies', [
    'mode' => 'semantic',
]);

// Or combine a semantic clause with filters in an array query.
$results = $searchcraft->search()->query('movies', [
    ['semantic' => ['ctx' => 'movies about a man who loses his memory']],
    ['occur' => 'must', 'term' => ['ctx' => '/movies', 'fields' => 'category']],
], ['limit' => 10]);

// The response carries a `semantic` block alongside the hits.
$semantic = $results['data']['semantic'];
// ['original_query' => ..., 'detected_intent' => ..., 'bm25_keywords' => [...], 'intent_cached' => bool]
```

On a semantic search `count` is the number of distinct documents in the fused
candidate set rather than every match in the index, and `time_taken` excludes
intent detection.

### Additional Search Options

```php
$results = $searchcraft->search()->query('my_index', 'search term', [
    // Datetime field used to decay relevance for older documents,
    // overriding the index's own setting for this query.
    'time_decay_field' => 'publishedAt',

    // Relevance weight for this index within a federation search.
    'index_weighting' => 1.5,

    // Ordering by a field means hits come back with a null score.
    'order_by' => 'publishedAt',
    'sort' => 'desc',
]);
```

### Complex Queries

Pass an array instead of a string to build a multi-clause query. It is
forwarded to the engine verbatim, which is how you reach the query kinds that
have no string shorthand. Each clause takes an `occur` of `should`, `must`, or
`mustnot`, and a `fields` selector belongs inside the clause rather than in the
options array.

```php
$results = $searchcraft->search()->query('my_index', [
    ['occur' => 'must', 'fuzzy' => ['ctx' => 'breaking news']],

    // A single unparsed term against one field — useful for programmatic
    // filters.
    ['occur' => 'must', 'term' => ['ctx' => 'published', 'fields' => 'status']],

    ['occur' => 'mustnot', 'exact' => ['ctx' => 'category:opinion']],
]);

// Require at least two of the optional (`should`) clauses to match. The
// minimum cannot exceed the number of `should` clauses in the query.
// `minimum_number_should_match` was added in Searchcraft Engine 0.11.0.
$results = $searchcraft->search()->query('my_index', [
    ['occur' => 'should', 'fuzzy' => ['ctx' => 'election']],
    ['occur' => 'should', 'fuzzy' => ['ctx' => 'senate']],
    ['occur' => 'should', 'fuzzy' => ['ctx' => 'polls']],
], ['minimum_number_should_match' => 2]);

// Find documents similar to a reference document. `ctx` is the internal
// Searchcraft `document_id`, as returned on each search hit.
$results = $searchcraft->search()->query('my_index', [
    'more-like-this' => ['ctx' => '1a2b3c4d']
]);
```

### Federation Search

```php
// Search across all indexes in a federation using federatedQuery
$searchResults = $searchcraft->search()->federatedQuery('my_federation', 'breaking news', [
    'limit' => 20,
    'offset' => 0,
    'mode' => 'fuzzy'
]);

// Federation search with additional options
$searchResults = $searchcraft->search()->federatedQuery('my_federation', 'search term', [
    'limit' => 50,
    'offset' => 10,
    'order_by' => 'publishedAt',
    'sort' => 'desc',
    'occur' => 'should',
    'mode' => 'exact'
]);
```

## Index Operations

Reading indexes needs a read key. Creating an index needs a super user key
(`Permissions::PRESET_SUPER_USER`), and deleting one needs an admin key.
Replacing or patching an index works with an ingest key unless the request
carries `ai` or `ai_enabled`, which needs an admin key (Searchcraft Engine
0.12 and later).

### List Indexes

```php
$indexes = $searchcraft->index()->listIndexes();
```

### Get Index Details

```php
$indexDetails = $searchcraft->index()->getIndex('products');
```

### Create Index

Creating an index needs a super user key, one holding every permission
(`Permissions::PRESET_SUPER_USER`, 511); an admin key (63) is rejected with a
401. The optional `ai` block configures [AI features](https://docs.searchcraft.io/api/schema/?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client#optional-ai-configuration),
including the `intent_detection_model` that enables semantic search
(self-hosted installs only; Searchcraft Cloud configures it for you).

```php
$newIndex = $searchcraft->index()->createIndex('blog', [
    'language' => 'en',
    'search_fields' => ['title', 'content', 'tags'],
    'fields' => [
        'id' => [
            'type' => 'text',
            'required' => true,
            'stored' => true,
            'indexed' => false
        ],
        'title' => [
            'type' => 'text',
            'stored' => true
        ],
        'content' => [
            'type' => 'text',
            'stored' => true
        ],
        'tags' => [
            'type' => 'text',
            'stored' => true,
            'multi' => true
        ],
        'category' => [
            'type' => 'facet',
            'stored' => true
        ],
        'publishedAt' => [
            'type' => 'datetime',
            'fast' => true,
            'stored' => true,
            'indexed' => true
        ],
        // json fields store nested objects and are queried via dotted
        // paths (e.g. metadata.author:tolkien). tokenizer and
        // expand_dots are json-specific options.
        'metadata' => [
            'type' => 'json',
            'stored' => true,
            'indexed' => true,
            'tokenizer' => 'raw',
            'expand_dots' => true
        ]
    ],
    'weight_multipliers' => [
        'title' => 2.0,
        'tags' => 1.0,
        'content' => 0.6
    ],
    // Optional: run an enrichment pipeline over documents before indexing.
    'ingestion' => [
        'enrichment_pipeline' => 'my-pipeline'
    ]
]);
```

### Update Index

Note if you are not adding, removing or changing properties of schema fields will likely want to use the `PATCH` operation instead. An update request will remove existing documents but for patchable updates your index is not emptied. See the [docs](https://docs.searchcraft.io/api/schema/?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client) for details on which properties are patchable.

```php
$updatedIndex = $searchcraft->index()->updateIndex('blog', [
    'language' => 'en',
    'search_fields' => ['title', 'content', 'tags', 'summary'],
    'fields' => [
        'id' => [
            'type' => 'text',
            'required' => true,
            'stored' => true,
            'indexed' => false
        ],
        'title' => [
            'type' => 'text',
            'stored' => true
        ],
        'content' => [
            'type' => 'text',
            'stored' => true
        ],
        'summary' => [
            'type' => 'text',
            'stored' => true
        ],
        'tags' => [
            'type' => 'text',
            'stored' => true,
            'multi' => true
        ],
        'category' => [
            'type' => 'facet',
            'stored' => true
        ],
        'publishedAt' => [
            'type' => 'datetime',
            'fast' => true,
            'stored' => true,
            'indexed' => true
        ]
    ],
    'weight_multipliers' => [
        'title' => 2.0,
        'content' => 1.0,
        'summary' => 1.5
    ]
]);
```

`updateIndex` is a whole-schema replacement, so anything you leave out reverts
to its default. It is also the only way to change `fields` or to clear
`search_fields`, `weight_multipliers` or `language` — `patchIndex` cannot do
either.

Which key to use, on Searchcraft Engine 0.12 and later:

- Without `ai` or `ai_enabled`, use an ingest key: the engine keeps the
  index's stored AI settings. The same replace sent with an admin key removes
  the stored AI configuration.
- With `ai` or `ai_enabled`, use an admin key. The `ai` block you send
  replaces the stored one, and sending only `ai_enabled` removes the stored
  `ai` block, so send the complete `ai` block to keep it. An ingest key's
  replace is accepted, but the AI settings in it are ignored.

### Patch Index

```php
$patchedIndex = $searchcraft->index()->patchIndex('blog', [
    'search_fields' => ['title', 'content', 'tags', 'summary'],
    'weight_multipliers' => [
        'title' => 3.0,
        'content' => 1.0,
        'summary' => 1.5,
        'tags' => 0.8
    ],
    'language' => 'en',
    'time_decay_field' => 'publishedAt',
    'auto_commit_delay' => 2,
    'exclude_stop_words' => true
]);
```

A patch without `ai` or `ai_enabled` works with an ingest key. Including either
needs an admin key; an ingest key's patch is rejected with a 401. `ai`
replaces the whole stored AI block, so include every AI setting you want to
keep, such as `search_summary` when adding `intent_detection_model`:

```php
$searchcraft->index()->patchIndex('blog', [
    'ai_enabled' => true,
    'ai' => [
        'llm_provider' => 'bedrock',
        'llm_region' => 'us-east-1',
        'intent_detection_model' => 'global.anthropic.claude-haiku-4-5-20251001-v1:0',
        'search_summary' => ['model' => 'global.anthropic.claude-haiku-4-5-20251001-v1:0'],
    ],
]);
```

`fields` is not patchable — the engine carries the existing schema over
verbatim and silently ignores a `fields` key here. `search_fields`,
`weight_multipliers` and `language` cannot be cleared either, since the engine
reads an empty value as "leave unchanged". Use `updateIndex` for both.
`time_decay_field` can be cleared by passing an empty string.

### Index Statistics

```php
// Document count for a single index
$stats = $searchcraft->index()->getIndexStats('blog');

// Aggregate statistics for every index the key can reach. The response
// carries index_count, total_document_count, and an indices list mapping
// each index name to its own document_count.
$allStats = $searchcraft->index()->getStats();
```

### Delete Index

Deleting an index needs an admin key.

```php
$result = $searchcraft->index()->deleteIndex('my-index');
```

## Document Operations

Document operations require an admin key or ingest key.

### Add Documents

```php
$result = $searchcraft->index()->addDocuments('products', [
    [
        'id' => '1',
        'name' => 'Smartphone X',
        'price' => 699.99,
        'category' => 'Electronics',
        'brand' => 'BrandName'
    ],
    [
        'id' => '2',
        'name' => 'Laptop Pro',
        'price' => 1299.99,
        'category' => 'Electronics',
        'brand' => 'BrandName'
    ]
]);
```

### Update Documents

```php
$result = $searchcraft->index()->updateDocuments('products', [
    [
        'id' => '1',
        'price' => 649.99,
        'in_stock' => true
    ]
]);
```

### Get Document

```php
$document = $searchcraft->index()->getDocument('products', '1');
```

### Delete Documents

```php
$result = $searchcraft->index()->deleteDocuments('products', ['1', '2']);
```

## Stopword Operations

Stopwords are excluded from indexing and from queries when the index has
`exclude_stop_words` enabled.

```php
// The index's custom stopword list
$stopwords = $searchcraft->stopwords()->getStopwords('blog');

// The engine's built-in defaults for the index's language, as distinct
// from the custom list above
$defaults = $searchcraft->stopwords()->getDefaultStopwords('blog');

$searchcraft->stopwords()->addStopwords('blog', ['whilst', 'thereof']);
$searchcraft->stopwords()->deleteStopwords('blog', ['thereof']);
$searchcraft->stopwords()->deleteAllStopwords('blog');
```

## Federation Operations

Federation operations allow you to manage federations that combine multiple indexes for cross-index search. Creating a federation needs an ingest key; updating or deleting one needs an admin key. Reading a federation (details, indexes, statistics, capabilities), searching it and summarizing it need a read key created for that federation (with its `federation_name`) that can reach every member index.

### List Federations

```php
// List all federations
$federations = $searchcraft->federation()->listFederations();
```

### Get Federation Details

```php
// Get details of a specific federation
$federation = $searchcraft->federation()->getFederation('galaxy_news_federation');
```

### Get Federations by Organization

```php
// Get all federations for a specific organization
$organizationFederations = $searchcraft->federation()->getFederationsByOrganization('4');
```

### List a Federation's Indexes

```php
// The names of the indexes belonging to a federation
$indexNames = $searchcraft->federation()->listFederationIndexes('galaxy_news_federation');
```

### Federation Statistics

```php
// The federation's num_docs total, plus per-index num_docs and space_usage
$stats = $searchcraft->federation()->getFederationStats('galaxy_news_federation');
```

### Create Federation

From Searchcraft Engine 0.12.0 a federation has its own AI settings,
`ai_enabled` and `ai` (the same object as an index's `ai`). Federation
summaries and federated semantic searches use only these, never the member
indexes'. See [Optional AI configuration](https://docs.searchcraft.io/api/federation/?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client#optional-ai-configuration).

```php
// Create a new federation with weighted index configurations
$newFederation = $searchcraft->federation()->createFederation([
    'name' => '4_galaxy_news_test',
    'friendly_name' => 'Galaxy News Test Federation',
    'created_by' => '1',
    'last_modified_by' => '1',
    'organization_id' => '4',
    'index_configurations' => [
        [
            'name' => 'news_articles',
            'weight_multiplier' => 1.0
        ],
        [
            'name' => 'blog_posts',
            'weight_multiplier' => 0.8
        ],
        [
            'name' => 'press_releases',
            'weight_multiplier' => 1.5
        ]
    ]
]);

// A federation with its own AI settings
$aiFederation = $searchcraft->federation()->createFederation([
    'name' => '4_galaxy_news_ai',
    'friendly_name' => 'Galaxy News AI Federation',
    'index_configurations' => [
        ['name' => 'news_articles', 'weight_multiplier' => 1.0],
    ],
    'ai_enabled' => true,
    'ai' => [
        'llm_provider' => 'openai',
        'llm_api_key' => 'your-openai-key',
        'search_summary' => ['model' => 'gpt-4o-mini'],
    ],
]);
```

### Update Federation

```php
// Update an existing federation
$updatedFederation = $searchcraft->federation()->updateFederation('galaxy_news_federation', [
    'friendly_name' => 'Updated Galaxy News Federation',
    'last_modified_by' => '1',
    'organization_id' => '4',
    'index_configurations' => [
        [
            'name' => 'news_articles',
            'weight_multiplier' => 1.2
        ],
        [
            'name' => 'blog_posts',
            'weight_multiplier' => 0.9
        ],
        [
            'name' => 'press_releases',
            'weight_multiplier' => 1.8
        ],
        [
            'name' => 'social_media',
            'weight_multiplier' => 0.6
        ]
    ]
]);
```

`updateFederation` replaces every other field, but keeps the stored
`ai_enabled` and `ai` when you leave them out. Send `ai` to replace the stored
block, or `'ai_enabled' => false` to turn AI features off.

### Delete Federation

```php
// Delete a federation
$result = $searchcraft->federation()->deleteFederation('old_federation');
```

## AI Capabilities

Requires Searchcraft Engine 0.10.0 or later.

### Check AI Capabilities for an Index

```php
// Returns whether AI features are enabled and which pieces
// (LLM provider, model, search summary config, and from Searchcraft Engine
// 0.12.0 semantic search and its intent detection model) are configured.
$capabilities = $searchcraft->index()->getCapabilities('blog');
```

The `ai` object carries `enabled`, `searchSummaryConfigured`,
`llmProviderConfigured`, `llmModelConfigured`, `semanticSearchConfigured` and
`intentDetectionModelConfigured`. Engines before 0.12.0 do not send the last
two.

### Check AI Capabilities for a Federation

Requires Searchcraft Engine 0.12.0 or later, and a read key created for the
federation.

```php
// Same shape as the index capabilities, reporting on the federation's own
// ai_enabled and ai settings, never its member indexes'.
$capabilities = $searchcraft->federation()->getFederationCapabilities('galaxy_news_federation');
```

### Streaming AI Search Summaries

The index must have `ai_enabled: true` and a valid `ai.search_summary`
configuration, and the key must be a read key that also carries the AI add-on
(`Permissions::PRESET_READ | Permissions::PRESET_AI`). The engine streams
Server-Sent Events: one `metadata` event, any number of `delta` events with
`content` chunks, and a final `done` event. `searchSummary()` returns every
parsed event, and you may optionally pass a callback to react to events as
they arrive. A query with a `semantic` clause is rejected with a 400. See
[Search Result Summaries](https://docs.searchcraft.io/api/search-summaries/?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client).

```php
// Collect all events at once
$events = $searchcraft->search()->searchSummary('blog', 'search term', [
    'limit' => 5,
    'mode'  => 'fuzzy',
]);

// Or stream them via a callback
$summaryText = '';
$searchcraft->search()->searchSummary(
    'blog',
    'search term',
    ['limit' => 5],
    function (string $event, $data) use (&$summaryText) {
        if ($event === 'delta' && isset($data['content'])) {
            $summaryText .= $data['content'];
        }
    }
);
```

### Streaming AI Federation Summaries

Requires Searchcraft Engine 0.12.0 or later. `federatedSearchSummary()`
summarizes the merged results of a federated search and works like
`searchSummary()`: same options, events, callback and return value. The
federation itself must have `ai_enabled: true` and an `ai.search_summary`
configuration (member indexes' settings are not used), and the key must be a
read key created for the federation that also carries the AI add-on; a plain
federation read key is rejected with a 401.

```php
$summaryText = '';
$searchcraft->search()->federatedSearchSummary(
    'galaxy_news_federation',
    'election results',
    ['limit' => 5],
    function (string $event, $data) use (&$summaryText) {
        if ($event === 'delta' && isset($data['content'])) {
            $summaryText .= $data['content'];
        }
    }
);
```

## Authentication Operations

### Get Keys for an Index

```php
// Returns all authentication keys scoped to the given index.
$keys = $searchcraft->authentication()->getIndexKeys('blog');
```

### Check a Key's Permissions

The engine stores key permissions as a bitmask rather than a fixed set of
levels. Combine the `Searchcraft\Permissions` constants with the bitwise OR
operator. A key that simply lacks the permission is answered with a 403, which
is reported as `false` rather than raised as an exception.

```php
use Searchcraft\Permissions;

$canReadAnalytics = $searchcraft->authentication()
    ->checkKeyPermissions(Permissions::READ_ANALYTICS);

$canManageContent = $searchcraft->authentication()
    ->checkKeyPermissions(Permissions::MODIFY_DOCUMENTS | Permissions::MODIFY_INDEX);

// Presets are available for the conventional key shapes.
$isAdmin = $searchcraft->authentication()
    ->checkKeyPermissions(Permissions::PRESET_ADMIN);

// Add-ons combine with a level: a read key that can request AI summaries.
$canSummarize = $searchcraft->authentication()
    ->checkKeyPermissions(Permissions::PRESET_READ | Permissions::PRESET_AI);
```

Individual bits: `SEARCH`, `MODIFY_SYNONYMS`, `MODIFY_STOP_WORDS`,
`MODIFY_DOCUMENTS`, `MODIFY_INDEX`, `MODIFY_AUTH`, `LLM_RAG_SUMMARIES`,
`LLM_EXPANDED_KEYWORD_SEARCH`, `READ_ANALYTICS`.

Presets come in two kinds. Levels say what a key can change: `PRESET_READ`
(1), `PRESET_INGEST` (15), `PRESET_ADMIN` (63), `PRESET_SUPER_USER` (511).
Add-ons are features a key can use on top of its level: `PRESET_AI` (64) and
`PRESET_ANALYTICS` (256). Combine them with `|`.

## Measure Operations

The Measure API is primarily used by SDKs and CMS integrations to capture
search usage metrics and retrieve dashboard aggregates.

### Check Whether Analytics Are Enabled

```php
// Unauthenticated — works with or without an API key. Returns
// ['enabled' => bool]; when false, the other measure() endpoints are
// no-ops on the server.
$status = $searchcraft->measure()->getStatus();
if ($status['enabled']) {
    // ... track events / query dashboards
}
```

### Track a Single Event

```php
$searchcraft->measure()->trackEvent([
    'event_name' => 'document_clicked',
    'properties' => [
        'searchcraft_index_names' => ['products'],
        'external_document_id' => 'sku-42',
        'document_position' => 2,
    ],
    'user' => [
        'user_id'   => 'user-123',
        'user_type' => 'authenticated',
    ],
]);
```

### Track a Batch of Events

Pass a list of events; the client sends them wrapped as `{"items": [...]}`,
the shape the engine expects. Tracking events needs only a read key. One event
the key may not record rejects the whole batch, though a failed batch may have
been partly stored.

```php
$searchcraft->measure()->trackBatch([
    [
        'event_name' => 'search_completed',
        'properties' => ['searchcraft_index_names' => ['products']],
        'user'       => ['user_id' => 'user-123'],
    ],
    // ...
]);
```

### Dashboard Metrics

```php
// All three accept the same optional filter set: organization_id,
// application_id, index_names, user_id, user_type, session_id,
// event_name, date_start, date_end, granularity, rpp, page.
$summary    = $searchcraft->measure()->getDashboardSummary(['organization_id' => '4']);
$conversion = $searchcraft->measure()->getDashboardConversion(['date_start' => 1767225600]);
$usage      = $searchcraft->measure()->getDashboardUsage(['granularity' => 'days']);

// index_names may be given as an array; it is sent pipe-delimited.
$summary = $searchcraft->measure()->getDashboardSummary([
    'index_names' => ['products', 'articles'],
    'granularity' => 'weeks',
]);
```

`date_start` and `date_end` are Unix timestamps in seconds. `granularity` is
one of `minutes`, `hours`, `days`, `weeks`, `months`, or `years`.

## Compatibility

| Client version | Searchcraft Engine |
| -------------- | ------------------ |
| 0.9.x          | 0.12.x             |
| 0.8.2          | 0.11.x             |
| 0.8.0 - 0.8.1  | 0.10.x             |
| 0.7.x          | 0.7.9 - 0.9.x      |

## Error Handling

All operations should be wrapped in a try/catch block to handle errors:

```php
use Searchcraft\Exception\SearchcraftException;

try {
    $results = $searchcraft->search()->query('products', 'smartphone');
} catch (SearchcraftException $e) {
    echo 'Error: ' . $e->getMessage();
}
```

## Documentation

For view the rest of the endpoints and operations, please refer to the full [Searchcraft API documentation](https://docs.searchcraft.io?utm_campaign=oss&utm_source=github&utm_medium=searchcraft-php-client).

## To run unit tests

`./vendor/bin/pest`

## License

[Apache 2.0 License](LICENSE)
