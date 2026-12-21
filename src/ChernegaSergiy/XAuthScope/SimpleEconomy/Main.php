<?php

/*
 *
 * __  __    _         _   _       ____
 * \ \/ /   / \  _   _| |_| |__   / ___|  ___ ___  _ __   ___
 *  \  /   / _ \| | | | __| '_ \  \___ \ / __/ _ \| '_ \ / _ \
 *  /  \  / ___ \ |_| | |_| | | |  ___) | (_| (_) | |_) |  __/
 * /_/\_\/_/   \_\__,_|\__|_| |_| |____/ \___\___/| .__/ \___|
 *                                                |_|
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
 *
 */

declare(strict_types=1);

namespace ChernegaSergiy\XAuthScope\SimpleEconomy;

use AxolotlBucketLabs\SimpleEconomy\Main as SimpleEconomyPlugin;
use ChernegaSergiy\XAuth\Presentation\Scope\ScopePlugin;
use ChernegaSergiy\XAuth\Domain\Event\FetchScopesEvent;
use Closure;

final class Main extends ScopePlugin {

    protected function getDefaultScopes(): array {
        return [
            "economy" => "economy",
            "balance" => "economy:balance",
            "position" => "economy:position",
        ];
    }

    protected function resolveScopes(FetchScopesEvent $event): void {
        $simpleEconomy = SimpleEconomyPlugin::getInstance();
        if ($simpleEconomy === null) {
            return;
        }

        $username = $event->getUsername();
        $rank = $simpleEconomy->getPlayerRank($username);
        if ($rank !== null) {
            $this->scopes->set($event, "position", $rank);
        }

        if (!$this->scopes->isRequested($event, "economy") && !$this->scopes->isRequested($event, "balance")) {
            return;
        }

        $money = $simpleEconomy->getMoney($username);
        if ($money !== null) {
            $this->populateBalance($event, $money, $simpleEconomy, $rank);
            return;
        }

        $event->defer(function (Closure $finish) use ($event, $username, $simpleEconomy, $rank): void {
            $simpleEconomy->getMoneyAsync($username, function (?int $balance) use ($event, $simpleEconomy, $rank, $finish): void {
                if ($balance !== null) {
                    $this->populateBalance($event, $balance, $simpleEconomy, $rank);
                }
                $finish();
            });
        });
    }

    private function populateBalance(FetchScopesEvent $event, int $balance, SimpleEconomyPlugin $simpleEconomy, ?int $rank): void {
        if ($this->scopes->isRequested($event, "economy")) {
            $this->scopes->set($event, "economy", [
                "balance" => $balance,
                "formatted" => $simpleEconomy->formatMoney($balance),
                "position" => $rank,
                "currency" => [
                    "symbol" => $simpleEconomy->getFormatter()->getSymbol(),
                ],
            ]);
        }

        $this->scopes->set($event, "balance", $balance);
    }
}
