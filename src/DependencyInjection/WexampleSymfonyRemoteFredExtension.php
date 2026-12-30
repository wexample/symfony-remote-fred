<?php

namespace Wexample\SymfonyRemoteFred\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteFred\Service\FredClient;

class WexampleSymfonyRemoteFredExtension extends AbstractWexampleSymfonyExtension
{
    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $this->loadConfig(
            __DIR__,
            $container
        );

        $container->getDefinition(FredClient::class)
            ->setArgument('$userAgent', $config['user_agent'])
            ->setArgument('$apiKey', $config['api_key'])
            ->setArgument('$url', $config['url'])
            ->setArgument('$options', ClientOptionsConfigHelper::createDefinition($config['options']));
    }
}
