<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\CR\Tests\Unit;

use Neos\Flow\Mvc\ActionRequest;
use Neos\Flow\Security\Account;
use PHPUnit\Framework\TestCase;
use SJS\Flow\MCP\Domain\Connection\Connection;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Neos\MCP\FeatureSet\CR\ContentFeatureSet\FindNodesTool;
use SJS\Neos\MCP\FeatureSet\CR\NodeTypeFeatureSet\GetNodeTypeTool;

final class ToolInputTest extends TestCase
{
    public function testNodeTypeLookupUsesTheAdvertisedNameArgument(): void
    {
        $tool = new GetNodeTypeTool($this->createMock(FeatureSetInterface::class));
        self::assertSame('Neos.Neos:Document', (string) $tool->retrieveNodeTypeName(['name' => 'Neos.Neos:Document']));
    }

    public function testMalformedNodeTypeNamesAreRejected(): void
    {
        $tool = new GetNodeTypeTool($this->createMock(FeatureSetInterface::class));
        $this->expectException(\InvalidArgumentException::class);
        $tool->retrieveNodeTypeName(['name' => ['invalid']]);
    }

    public function testMalformedSearchLimitsAreRejectedBeforeAccessingTheContentGraph(): void
    {
        $tool = new FindNodesTool($this->createMock(FeatureSetInterface::class));
        $context = new ServerContext(new Connection('test', new Account(), 'token'), $this->createMock(ActionRequest::class));
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('limit must be an integer.');
        $tool->run($context, ['searchTerm' => 'test', 'limit' => '20']);
    }
}
