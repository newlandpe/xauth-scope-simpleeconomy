<?php

/*
 *
 * This program is free software: you can redistribute and/or modify
 * it under the terms of the CSSM Unlimited License v2.0.
 *
 * This license permits unlimited use, modification, and distribution
 * for any purpose while maintaining authorship attribution.
 *
 * The software is provided "as is" without warranty of any kind.
 *
 * @author Serhii Cherneha
 * @link https://chernega.eu.org/
 *
 */

declare(strict_types=1);

namespace ChernegaSergiy\XAuthScope\SimpleEconomy;

use AxolotlBucketLabs\SimpleEconomy\Main as SimpleEconomyPlugin;
use ChernegaSergiy\XAuth\Domain\Event\FetchScopesEvent;
use Closure;
use pocketmine\event\Listener;

use function count;

final class ScopeListener implements Listener {

    public function __construct(
        private readonly ScopeConfig $config,
    ) {}

    public function onFetchScopes(FetchScopesEvent $event): void {
        $simpleEconomy = SimpleEconomyPlugin::getInstance();
        if ($simpleEconomy === null) {
            return;
        }

        $wantEconomy = $this->config->economyEnabled && $event->hasRequestedScope($this->config->economyScope);
        $wantBalance = $this->config->balanceEnabled && $event->hasRequestedScope($this->config->balanceScope);
        $wantPosition = $this->config->positionEnabled && $event->hasRequestedScope($this->config->positionScope);

        if (!$wantEconomy && !$wantBalance && !$wantPosition) {
            return;
        }

        $username = $event->getUsername();
        $rank = $simpleEconomy->getPlayerRank($username);

        if ($wantPosition && $rank !== null) {
            $event->setScopeValue($this->config->positionScope, $rank);
        }

        if (!$wantEconomy && !$wantBalance) {
            return;
        }

        $money = $simpleEconomy->getMoney($username);
        if ($money !== null) {
            if ($wantEconomy) {
                $event->setScopeValue(
                    $this->config->economyScope,
                    $this->buildEconomyData($money, $simpleEconomy, $rank),
                );
            }
            if ($wantBalance) {
                $event->setScopeValue($this->config->balanceScope, $money);
            }
            return;
        }

        /** @var array<string, "economy"|"balance"> $requestedBalanceScopes */
        $requestedBalanceScopes = [];
        if ($wantEconomy) {
            $requestedBalanceScopes[$this->config->economyScope] = "economy";
        }
        if ($wantBalance) {
            $requestedBalanceScopes[$this->config->balanceScope] = "balance";
        }

        $expected = count($requestedBalanceScopes);
        /** @var array<string, Closure(mixed): void> $callbacks */
        $callbacks = [];
        $started = false;

        $dispatch = function () use ($username, $simpleEconomy, $rank, &$callbacks, &$started): void {
            if ($started) {
                return;
            }
            $started = true;

            $simpleEconomy->getMoneyAsync($username, function (?int $balance) use ($simpleEconomy, $rank, &$callbacks): void {
                if ($balance === null) {
                    foreach ($callbacks as $resolve) {
                        $resolve(null);
                    }
                    return;
                }

                $values = [
                    "economy" => $this->buildEconomyData($balance, $simpleEconomy, $rank),
                    "balance" => $balance,
                ];
                foreach ($callbacks as $kind => $resolve) {
                    $resolve($values[$kind]);
                }
            });
        };

        foreach ($requestedBalanceScopes as $scopeName => $kind) {
            $event->resolveScopeAsync($scopeName, static function (Closure $resolve) use ($kind, $expected, &$callbacks, $dispatch): void {
                $callbacks[$kind] = $resolve;
                if (count($callbacks) === $expected) {
                    $dispatch();
                }
            });
        }
    }

    /**
     * @return array{
     *     balance: int,
     *     formatted: string,
     *     position: ?int,
     *     currency: array{symbol: string}
     * }
     */
    private function buildEconomyData(int $balance, SimpleEconomyPlugin $simpleEconomy, ?int $rank): array {
        return [
            "balance" => $balance,
            "formatted" => $simpleEconomy->formatMoney($balance),
            "position" => $rank,
            "currency" => [
                "symbol" => $simpleEconomy->getFormatter()->getSymbol(),
            ],
        ];
    }
}
