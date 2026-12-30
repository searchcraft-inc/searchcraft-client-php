<?php

declare(strict_types=1);

namespace Searchcraft\Api;

use Searchcraft\Exception\SearchcraftException;

/**
 * API client for federation management operations with Searchcraft.
 */
class Federation extends Base
{
    /**
     * List all federations.
     *
     * @return array List of federations
     * @throws SearchcraftException
     */
    public function listFederations(): array
    {
        return $this->request('GET', '/federation');
    }

    /**
     * Get details of a specific federation.
     *
     * Needs a read key created for this federation (with its
     * `federation_name`) that can reach every member index. From Searchcraft
     * Engine 0.12.0 the details include the federation's own `ai_enabled`
     * and `ai` settings; `ai.llm_api_key` is redacted for keys without the
     * MODIFY_DOCUMENTS permission, so a federation read key never sees it.
     *
     * @param string $federationName The name of the federation
     * @return array Federation details
     * @throws SearchcraftException
     */
    public function getFederation(string $federationName): array
    {
        return $this->request('GET', "/federation/{$federationName}");
    }

    /**
     * List all federations for an organization.
     *
     * @param string $organizationId The organization ID
     * @return array List of federations for the organization
     * @throws SearchcraftException
     */
    public function getFederationsByOrganization(string $organizationId): array
    {
        return $this->request('GET', "/federation/organization/{$organizationId}");
    }

    /**
     * List the names of the indexes belonging to a federation.
     *
     * Uses GET /federation/:federation_name/indices.
     *
     * @param string $federationName The name of the federation
     * @return array List of index names in the federation
     * @throws SearchcraftException
     */
    public function listFederationIndexes(string $federationName): array
    {
        return $this->request('GET', "/federation/{$federationName}/indices");
    }

    /**
     * Get document and storage statistics for a federation.
     *
     * Uses GET /federation/:federation_name/stats. The response carries the
     * federation's `num_docs` total alongside an `indices` list giving each
     * member index its own `num_docs` and `space_usage`.
     *
     * @param string $federationName The name of the federation
     * @return array Federation statistics
     * @throws SearchcraftException
     */
    public function getFederationStats(string $federationName): array
    {
        return $this->request('GET', "/federation/{$federationName}/stats");
    }

    /**
     * Get AI capability and configuration status for a federation.
     *
     * Uses GET /federation/:federation_name/capabilities. The response has
     * the same shape as {@see \Searchcraft\Api\Index::getCapabilities}: a
     * top-level `ai` object with `enabled`, `searchSummaryConfigured`,
     * `llmProviderConfigured`, `llmModelConfigured`,
     * `semanticSearchConfigured` and `intentDetectionModelConfigured`. It
     * reports on the federation's own `ai_enabled` and `ai` settings only,
     * never on its member indexes. Use it to check that
     * {@see \Searchcraft\Api\Search::federatedSearchSummary} or a
     * federated `semantic` search is available before calling it.
     *
     * Needs a read key created for this federation (with its
     * `federation_name`) that can reach every member index. See
     * https://docs.searchcraft.io/api/search-summaries/#federation-capabilities-endpoint
     *
     * Added in Searchcraft Engine 0.12.0.
     *
     * @param string $federationName The name of the federation
     * @return array Capability details, decoded from JSON.
     * @throws SearchcraftException On network failure, an invalid JSON
     *                              response, or an HTTP status >= 400.
     */
    public function getFederationCapabilities(string $federationName): array
    {
        return $this->request('GET', "/federation/{$federationName}/capabilities");
    }

    /**
     * Create a new federation.
     *
     * The engine treats this as "create or update". Alongside `name`,
     * `friendly_name`, `organization_id` and `index_configurations`, the
     * configuration accepts the federation's own AI settings (Searchcraft
     * Engine 0.12.0 and later): `ai_enabled` (defaults to `false`) and `ai`,
     * the same object as an index's `ai` configuration, including
     * `intent_detection_model`. Federation summaries and federated
     * `semantic` searches use only these settings, never the member
     * indexes'. See
     * https://docs.searchcraft.io/api/federation/#optional-ai-configuration
     *
     * Needs an ingest key.
     *
     * @param array $federation Federation configuration
     * @return array Created federation details
     * @throws SearchcraftException
     */
    public function createFederation(array $federation): array
    {
        return $this->request('POST', '/federation', $federation);
    }

    /**
     * Update an existing federation.
     *
     * Replaces every field of the federation with the configuration sent,
     * except `ai_enabled` and `ai`, which the engine keeps when they are
     * omitted (Searchcraft Engine 0.12.0 and later). Sending `ai` replaces
     * the stored block, and `ai_enabled: false` turns AI features off. See
     * https://docs.searchcraft.io/api/federation/#optional-ai-configuration
     *
     * Needs an admin key, or a key created for this federation that holds
     * the MODIFY_DOCUMENTS permission. The federation must exist.
     *
     * @param string $federationName The name of the federation to update
     * @param array $federation Updated federation configuration
     * @return array Updated federation details
     * @throws SearchcraftException
     */
    public function updateFederation(string $federationName, array $federation): array
    {
        return $this->request('PUT', "/federation/{$federationName}", $federation);
    }

    /**
     * Delete a federation.
     *
     * @param string $federationName The name of the federation to delete
     * @return array Deletion result
     * @throws SearchcraftException
     */
    public function deleteFederation(string $federationName): array
    {
        return $this->request('DELETE', "/federation/{$federationName}");
    }
}
