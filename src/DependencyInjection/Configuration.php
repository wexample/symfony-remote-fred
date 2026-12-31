<?php

namespace Wexample\SymfonyRemoteFred\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteFred\Service\FredClient;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_remote_fred');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('url')->defaultValue(FredClient::DEFAULT_URL)->info('Its API.')->end()
                ->scalarNode('api_key')->defaultValue('%env(default::FRED_API_KEY)%')->info('A free key, asked on fred.stlouisfed.org; empty, FRED reads Unconfigured.')->end()
                ->scalarNode('user_agent')->defaultValue('generic-research-client')->info('Who asks, as the source reads it.')->end()
            ->end()
            ->append(ClientOptionsConfigHelper::createNode(timeout: 60, retries: 3, retryDelay: 5));

        return $treeBuilder;
    }
}
