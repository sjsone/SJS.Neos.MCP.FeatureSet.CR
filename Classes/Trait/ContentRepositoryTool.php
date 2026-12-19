<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\CR\Trait;

use SJS\Flow\MCP\Domain\MCP\Tool\Input;
use Neos\ContentRepository\Core\ContentRepository;
use Neos\ContentRepository\Core\NodeType\NodeTypeName;
use Neos\ContentRepository\Core\Projection\ContentGraph\VisibilityConstraints;
use Neos\ContentRepository\Core\SharedModel\Node\NodeAddress;
use Neos\ContentRepository\Core\SharedModel\Workspace\WorkspaceName;
use Neos\ContentRepository\Core\Projection\ContentGraph\Node;
use Neos\ContentRepositoryRegistry\ContentRepositoryRegistry;
use Neos\Neos\Domain\Service\WorkspaceService;
use Neos\Flow\Annotations as Flow;
use Neos\Neos\FrontendRouting\SiteDetection\SiteDetectionResult;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;
use SJS\Neos\MCP\Domain\ValueObject\WorkspaceOperation;
use SJS\Neos\MCP\Service\WorkspaceArgumentService;
use SJS\Neos\MCP\Service\NodeTypeArgumentService;

trait ContentRepositoryTool
{
    #[Flow\Inject]
    protected WorkspaceArgumentService $workspaceArgumentService;

    #[Flow\Inject]
    protected NodeTypeArgumentService $nodeTypeArgumentService;

    public function initialize(ServerContext $serverContext): void
    {
        $this->initializeContentRepositoryArguments($serverContext);
    }

    protected function initializeContentRepositoryArguments(ServerContext $serverContext): void
    {
        $properties = $this->inputSchema instanceof ObjectSchema ? $this->inputSchema->getProperties() : [];
        foreach (['workspace' => WorkspaceOperation::Read, 'targetWorkspace' => WorkspaceOperation::Write] as $argument => $operation) {
            if (!isset($properties[$argument])) {
                continue;
            }
            $site = SiteDetectionResult::fromRequest($serverContext->request->getHttpRequest());
            $workspaces = $this->getContentRepository($serverContext)->findWorkspaces();
            $this->setArgumentEnum($argument, $this->workspaceArgumentService->getNames($serverContext, $site->contentRepositoryId, $workspaces, $operation));
        }
    }

    /** @return list<string> */
    protected function getNodeTypeArgumentValues(ServerContext $serverContext, ?string $baseType = null, bool $includeAbstract = true): array
    {
        return $this->nodeTypeArgumentService->getNames($this->getContentRepository($serverContext)->getNodeTypeManager(), $baseType, $includeAbstract);
    }

    #[Flow\Inject]
    protected WorkspaceService $workspaceService;

    #[Flow\Inject]
    protected ContentRepositoryRegistry $contentRepositoryRegistry;

    protected function getContentRepository(ServerContext $serverContext): ContentRepository
    {
        $httpRequest = $serverContext->request->getHttpRequest();
        $contentRepositoryId = SiteDetectionResult::fromRequest(request: $httpRequest)->contentRepositoryId;
        $contentRepository = $this->contentRepositoryRegistry->get(contentRepositoryId: $contentRepositoryId);

        return $contentRepository;
    }

    protected function getNode(ContentRepository $contentRepository, WorkspaceName $workspaceName, NodeAddress $nodeAddress): Node
    {
        $graph = $contentRepository->getContentGraph(workspaceName: $workspaceName);
        $subGraph = $graph->getSubgraph(dimensionSpacePoint: $nodeAddress->dimensionSpacePoint, visibilityConstraints: VisibilityConstraints::default());
        $node = $subGraph->findNodeById(nodeAggregateId: $nodeAddress->aggregateId);
        if ($node === null) {
            throw new \InvalidArgumentException("Could not get Node with 'workspaceName' and 'nodeAddress'");
        }

        return $node;
    }

    protected function validateNodeAddress(NodeAddress $nodeAddress): void
    {
        $this->validateWorkspaceName(workspaceName: $nodeAddress->workspaceName);
    }

    protected function validateWorkspaceName(WorkspaceName $workspaceName): void
    {
        if ($workspaceName->equals(WorkspaceName::forLive())) {
            throw new \InvalidArgumentException('Updating nodes on Live workspace is currently disabled.');
        }
    }

    /**
     * @param array<string,mixed> $input
     */
    protected function retrieveNodeAddress(array $input): NodeAddress
    {
        $nodeAddressArray = Input::object($input["node_address"] ?? [], "node_address");
        return NodeAddress::fromArray($nodeAddressArray);
    }

    /**
     * @param array<string,mixed> $input
     */
    protected function retrieveNodeTypeName(array $input): NodeTypeName
    {
        $nodeTypeNameString = Input::string($input["node_type_name"] ?? "", "node_type_name");
        return NodeTypeName::fromString($nodeTypeNameString);
    }
}
