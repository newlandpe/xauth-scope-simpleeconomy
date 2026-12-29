<img src=".github/logo.png" align="right" width="128" alt="XAuth logo">

# XAuthSimpleEconomy

[![Build](https://github.com/newlandpe/xauth-scope-simpleeconomy/actions/workflows/build.yml/badge.svg)](https://github.com/newlandpe/xauth-scope-simpleeconomy/actions/workflows/build.yml)

A PocketMine-MP 5 and Axolotl-PM bridge plugin that exposes [SimpleEconomy](https://github.com/AxolotlBucketLabs/SimpleEconomy) player balances, formatted currency amounts, and leaderboard positions to [xauthd](https://github.com/newlandpe/xauthd) OAuth2 `GET /user` responses through the [XAuth](https://github.com/newlandpe/xauth-pmmp) Plugin Scope Provider API (`FetchScopesEvent`).

Supports both online players (served synchronously via `getMoney()`) and offline players (fetched asynchronously via a single shared `getMoneyAsync()` call per event). Leaderboard positions are read synchronously from the in-memory balance cache via `getPlayerRank()`.

## Requirements

- PocketMine-MP API `5.0.0` (including Axolotl-PM)
- [XAuth](https://github.com/newlandpe/xauth-pmmp) (`FetchScopesEvent`)
- [SimpleEconomy](https://github.com/AxolotlBucketLabs/SimpleEconomy)

## Supported Scopes

| Config Key | Default Scope | Type | Description |
| --- | --- | --- | --- |
| `economy` | `economy` | `object` | Snapshot containing `balance` (`int`), `formatted` (`string`), `position` (`?int`), and `currency` (`{symbol}`). |
| `balance` | `economy:balance` | `int` | Raw player balance as an integer. |
| `position` | `economy:position` | `int` | Player leaderboard rank position from the balance cache. |

If the player has no recorded balance (or is missing from the balance cache for `position`), the corresponding scopes are omitted.

## Configuration

`plugin_data/XAuthSimpleEconomy/config.yml`:

```yaml
# Configure which OAuth2 scopes are exposed by XAuthSimpleEconomy.
scopes:
  economy:
    enabled: true
    name: "economy"
  balance:
    enabled: true
    name: "economy:balance"
  position:
    enabled: true
    name: "economy:position"
```

## Installation

Install the SimpleEconomy scope extension on your server by following these steps:

1. Ensure `XAuth` and `SimpleEconomy` are installed on your server.
2. Place `XAuthSimpleEconomy.phar` into your `plugins/` directory.
3. Restart the server and adjust `plugin_data/XAuthSimpleEconomy/config.yml` if needed.
4. Register the matching scope names in your `xauthd` OAuth2 client configuration.

## Contributing

Contributions are welcome and appreciated! Here's how you can contribute:

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

Please make sure to update tests as appropriate and adhere to the existing coding style.

## License

This project is licensed under the CSSM Unlimited License v2.0 (CSSM-ULv2). Please note that this is a custom license. See the [LICENSE](LICENSE) file for details.
