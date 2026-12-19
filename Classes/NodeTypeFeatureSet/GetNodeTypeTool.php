<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\CR\NodeTypeFeatureSet;

use Neos\ContentRepository\Core\ContentRepository;
use Neos\ContentRepository\Core\NodeType\NodeType;
use Neos\ContentRepository\Core\NodeType\NodeTypeName;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\Domain\MCP\Tool;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\Domain\MCP\Tool\Input;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;
use SJS\Flow\MCP\JsonSchema\StringSchema;
use SJS\Flow\MCP\Domain\MCP\ToolConstructor;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Neos\MCP\FeatureSet\CR\Trait;
use Neos\Flow\Annotations as Flow;


class GetNodeTypeTool extends Tool implements ToolConstructor
{
    use Trait\ContentRepositoryTool;

    public function initialize(ServerContext $serverContext): void
    {
        $this->initializeContentRepositoryArguments($serverContext);
        $this->setArgumentEnum('name', $this->getNodeTypeArgumentValues($serverContext));
    }

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'get_node_type',
            description: 'Returns full configuration for a specific NodeType',
            inputSchema: new ObjectSchema(properties: [
                'name' => (new StringSchema(description: 'The NodeType name, e.g. Neos.Demo:Document'))->required(),
            ]),
            annotations: new Annotations(
                title: 'Get Node Type',
                readOnlyHint: true
            ),
            featureSet: $featureSet
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    public function run(ServerContext $serverContext, array $input): Content
    {
        $contentRepository = $this->getContentRepository($serverContext);

        $nodeTypeName = $this->retrieveNodeTypeName($input);
        $nodeType = $this->getNodeType($contentRepository, $nodeTypeName);

        $fullConfig = $nodeType->getFullConfiguration();

        return Content::structuredWithFallback($fullConfig);
    }

    /**
     * @param array<string,mixed> $input
     */
    public function retrieveNodeTypeName(array $input): NodeTypeName
    {
        $nodeTypeNameAsString = Input::string($input['name'] ?? null, 'name');
        $nodeTypeName = NodeTypeName::fromString($nodeTypeNameAsString);
        return $nodeTypeName;
    }

    public function getNodeType(ContentRepository $contentRepository, NodeTypeName $nodeTypeName): NodeType
    {
        $nodeType = $contentRepository->getNodeTypeManager()->getNodeType($nodeTypeName);
        if ($nodeType === null) {
            throw new \InvalidArgumentException("Could not find NodeType '{$nodeTypeName}'");
        }
        return $nodeType;
    }
}
